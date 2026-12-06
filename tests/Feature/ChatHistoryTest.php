<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class ChatHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Note $note;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'notemaster.gemini.api_key' => 'test-gemini-key-123',
            'notemaster.gemini.model'   => 'gemini-2.5-flash',
        ]);
        Http::preventStrayRequests();
        Sleep::fake();

        $this->user = User::factory()->create();
        $this->note = Note::create([
            'user_id'          => $this->user->id,
            'title'            => 'Biology',
            'original_content' => 'Photosynthesis converts light energy into chemical energy.',
        ]);
    }

    public function test_a_successful_chat_saves_the_question_and_the_answer(): void
    {
        $this->fakeGeminiAnswer('It turns light into chemical energy.');

        $this->ask('What does photosynthesis do?')
            ->assertOk()
            ->assertExactJson(['response' => 'It turns light into chemical energy.']);

        $this->assertSame(
            [
                ['role' => 'user', 'content' => 'What does photosynthesis do?'],
                ['role' => 'assistant', 'content' => 'It turns light into chemical energy.'],
            ],
            $this->savedMessages()
        );
    }

    public function test_a_failed_chat_saves_nothing(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'boom'], 500)]);

        $this->ask('What does photosynthesis do?')->assertStatus(502);

        $this->assertSame(0, Message::count());
    }

    public function test_a_failed_question_is_not_sent_as_context_later(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => 'boom'], 400) // not retried, so one request
            ->push($this->geminiBody('First answer.'))
            ->push($this->geminiBody('Second answer.')),
        ]);

        $this->ask('Question that failed')->assertStatus(502);
        $this->ask('First question')->assertOk();
        $this->ask('Second question')->assertOk();

        // The last prompt contains the earlier answered exchange, but not the failed question.
        $lastPrompt = Http::recorded()->last()[0]->data()['contents'][0]['parts'][0]['text'];
        $this->assertStringContainsString("Student: First question\nAssistant: First answer.", $lastPrompt);
        $this->assertStringNotContainsString('Question that failed', $lastPrompt);

        $this->assertSame(
            ['First question', 'First answer.', 'Second question', 'Second answer.'],
            array_column($this->savedMessages(), 'content')
        );
    }

    // ── Helpers ───────────────────────────────────────────────────

    private function ask(string $question)
    {
        return $this->actingAs($this->user)
            ->postJson("/api/notes/{$this->note->id}/chat", ['question' => $question]);
    }

    private function savedMessages(): array
    {
        return Message::where('note_id', $this->note->id)
            ->orderBy('id')
            ->get(['role', 'content'])
            ->toArray();
    }

    private function fakeGeminiAnswer(string $text): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiBody($text))]);
    }

    private function geminiBody(string $text): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]]];
    }
}
