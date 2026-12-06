<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class GeminiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-gemini-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'notemaster.gemini.api_key' => self::KEY,
            'notemaster.gemini.model'   => 'gemini-2.5-flash',
        ]);

        Http::preventStrayRequests();
        Sleep::fake();
    }

    public function test_quiz_sends_the_key_as_a_header_and_never_in_the_url(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiText($this->quizJson())]);

        $this->requestQuiz()->assertOk();

        Http::assertSent(fn (Request $request) => $this->keyOnlyInHeader($request));
    }

    public function test_summarize_sends_the_key_as_a_header_and_never_in_the_url(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiText('A summary.')]);

        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertOk();

        Http::assertSent(fn (Request $request) => $this->keyOnlyInHeader($request));
    }

    public function test_quiz_response_format_is_unchanged(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiText(
            "```json\n" . $this->quizJson() . "\n```"
        )]);

        $response = $this->requestQuiz();

        $response->assertOk()->assertJsonCount(5);
        foreach ($response->json() as $question) {
            $this->assertSame(['question', 'options', 'answer'], array_keys($question));
            $this->assertCount(4, $question['options']);
            $this->assertContains($question['answer'], $question['options']);
        }
        // A bare letter answer is still normalised to the full option.
        $this->assertSame('B) Option two', $response->json('1.answer'));
    }

    public function test_gemini_server_error_gives_the_friendly_error_without_leaking_the_key(): void
    {
        Log::spy();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'boom'], 500)]);

        $this->requestQuiz()
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Quiz generation failed. Please try again.']);

        Http::assertSentCount(3); // 1 attempt + 2 retries
        Log::shouldHaveReceived('error')
            ->withArgs(fn ($message) => ! str_contains($message, self::KEY));
    }

    public function test_transient_errors_are_retried(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => 'rate limited'], 429)
            ->push(['error' => 'unavailable'], 503)
            ->push($this->geminiBody($this->quizJson()), 200),
        ]);

        $this->requestQuiz()->assertOk()->assertJsonCount(5);

        Http::assertSentCount(3);
    }

    public function test_client_errors_are_not_retried(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'bad request'], 400)]);

        $this->requestQuiz()->assertStatus(500);

        Http::assertSentCount(1);
    }

    public function test_timeouts_are_not_retried(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection('cURL error 28: Operation timed out after 60000 milliseconds');
        });

        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertStatus(502)
            ->assertJsonStructure(['error']);

        // One attempt and no backoff: worst case is a single 60s timeout.
        $this->assertSame(1, $attempts);
        Sleep::assertNeverSlept();
    }

    public function test_server_errors_retry_with_a_bounded_backoff(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'boom'], 503)]);

        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertStatus(502);

        // 3 attempts with 0.5s + 1s between them: 1.5s of backoff in total.
        Http::assertSentCount(3);
        Sleep::assertSequence([
            Sleep::for(500)->milliseconds(),
            Sleep::for(1000)->milliseconds(),
        ]);
    }

    public function test_slow_server_errors_stop_retrying_at_the_overall_deadline(): void
    {
        $this->freezeTime();
        Sleep::fake(syncWithCarbon: true); // backoff sleeps advance the fake clock

        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            $this->travel(5)->seconds(); // each attempt takes 5s, then fails

            return Http::response(['error' => 'unavailable'], 503);
        });

        $start = now();
        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertStatus(502);

        // Attempt 1 ends at 5s: 5 + 0.5 backoff + 60 timeout = 65.5s <= 70s, so retry.
        // Attempt 2 ends at 10.5s: 10.5 + 1 + 60 = 71.5s > 70s, so stop.
        $this->assertSame(2, $attempts);
        $this->assertLessThanOrEqual(70, $start->diffInSeconds(now()));
    }

    public function test_a_single_slow_attempt_is_not_retried_past_the_deadline(): void
    {
        $this->freezeTime();
        Sleep::fake(syncWithCarbon: true);

        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            $this->travel(55)->seconds(); // a 5xx that arrives just before the timeout

            return Http::response(['error' => 'unavailable'], 500);
        });

        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertStatus(502);

        $this->assertSame(1, $attempts);
        Sleep::assertNeverSlept();
    }

    public function test_php_execution_time_limit_is_extended_to_cover_the_deadline(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiText('A summary.')]);

        try {
            ini_set('max_execution_time', '30');

            $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
                ->assertOk();

            $this->assertSame('90', ini_get('max_execution_time')); // 70s deadline + 20s headroom
        } finally {
            set_time_limit(0);
        }
    }

    public function test_an_unlimited_execution_time_is_left_unlimited(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiText('A summary.')]);
        set_time_limit(0);

        $this->postJson('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertOk();

        $this->assertSame('0', ini_get('max_execution_time'));
    }

    // ── Helpers ───────────────────────────────────────────────────

    private function requestQuiz()
    {
        $user = User::factory()->create();
        $note = Note::create([
            'user_id'          => $user->id,
            'title'            => 'Biology',
            'original_content' => 'Photosynthesis converts light energy into chemical energy.',
        ]);

        return $this->actingAs($user)->postJson("/api/notes/{$note->id}/quiz");
    }

    private function keyOnlyInHeader(Request $request): bool
    {
        return $request->hasHeader('x-goog-api-key', self::KEY)
            && ! str_contains($request->url(), 'key=')
            && ! str_contains($request->url(), self::KEY)
            && str_contains($request->url(), 'models/gemini-2.5-flash:generateContent');
    }

    private function quizJson(): string
    {
        $questions = [];
        for ($i = 1; $i <= 5; $i++) {
            $questions[] = [
                'question' => "Question {$i}?",
                'options'  => ['A) Option one', 'B) Option two', 'C) Option three', 'D) Option four'],
                // Question 2 uses a bare letter to exercise answer normalisation.
                'answer'   => $i === 2 ? 'B' : 'A) Option one',
            ];
        }

        return json_encode($questions);
    }

    private function geminiBody(string $text): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]]];
    }

    private function geminiText(string $text)
    {
        return Http::response($this->geminiBody($text));
    }
}
