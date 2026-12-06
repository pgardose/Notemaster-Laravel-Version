<?php

namespace Tests\Feature;

use App\Exceptions\AiServiceException;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class AiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    private const FRIENDLY = 'The AI service is having trouble right now. Please try again in a moment.';
    private const NOT_CONFIGURED = 'AI features are unavailable because the AI service is not configured. Please contact the site administrator.';
    private const UPSTREAM_DETAIL = 'internal upstream detail 42';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'notemaster.gemini.api_key' => 'test-gemini-key-123',
            'notemaster.gemini.model'   => 'gemini-2.5-flash',
        ]);

        Http::preventStrayRequests();
        Sleep::fake();
        Exceptions::fake();
    }

    public function test_summarize_gemini_error_returns_a_friendly_message_and_logs_the_detail(): void
    {
        $this->fakeGeminiFailure();

        // Plain post (no Accept: application/json), like the frontend's fetch calls.
        $response = $this->post('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.']);

        $response->assertStatus(502)->assertExactJson(['error' => self::FRIENDLY]);
        $this->assertStringNotContainsString(self::UPSTREAM_DETAIL, $response->getContent());
        $this->assertUpstreamDetailWasReported();
    }

    public function test_guest_chat_gemini_error_returns_a_friendly_message_and_logs_the_detail(): void
    {
        $this->fakeGeminiFailure();

        $response = $this->post('/api/guest-chat', [
            'question'  => 'What is photosynthesis?',
            'note_text' => 'Photosynthesis turns light into energy.',
        ]);

        $response->assertStatus(502)->assertExactJson(['error' => self::FRIENDLY]);
        $this->assertStringNotContainsString(self::UPSTREAM_DETAIL, $response->getContent());
        $this->assertUpstreamDetailWasReported();
    }

    public function test_note_chat_gemini_error_returns_a_friendly_message_and_logs_the_detail(): void
    {
        $this->fakeGeminiFailure();
        [$user, $note] = $this->userWithNote();

        $response = $this->actingAs($user)->post("/api/notes/{$note->id}/chat", [
            'question' => 'What is photosynthesis?',
        ]);

        $response->assertStatus(502)->assertExactJson(['error' => self::FRIENDLY]);
        $this->assertUpstreamDetailWasReported();
    }

    public function test_missing_api_key_returns_a_clear_json_error_everywhere(): void
    {
        config(['notemaster.gemini.api_key' => null]);
        Http::fake();
        [$user, $note] = $this->userWithNote();

        $this->post('/api/summarize', ['notes' => 'Photosynthesis turns light into energy.'])
            ->assertStatus(503)->assertExactJson(['error' => self::NOT_CONFIGURED]);

        $this->post('/api/guest-chat', ['question' => 'Why?', 'note_text' => 'Some notes.'])
            ->assertStatus(503)->assertExactJson(['error' => self::NOT_CONFIGURED]);

        $this->actingAs($user)->post("/api/notes/{$note->id}/chat", ['question' => 'Why?'])
            ->assertStatus(503)->assertExactJson(['error' => self::NOT_CONFIGURED]);

        $this->actingAs($user)->post("/api/notes/{$note->id}/quiz")
            ->assertStatus(503)->assertExactJson(['error' => self::NOT_CONFIGURED]);

        Http::assertNothingSent();
    }

    // ── Helpers ───────────────────────────────────────────────────

    private function fakeGeminiFailure(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
            ['error' => ['message' => self::UPSTREAM_DETAIL]], 500
        )]);
    }

    private function assertUpstreamDetailWasReported(): void
    {
        Exceptions::assertReported(fn (AiServiceException $e) =>
            str_contains($e->getMessage(), '500')
            && str_contains($e->getMessage(), self::UPSTREAM_DETAIL)
            && ! str_contains($e->getMessage(), 'test-gemini-key-123')
        );
    }

    private function userWithNote(): array
    {
        $user = User::factory()->create();
        $note = Note::create([
            'user_id'          => $user->id,
            'title'            => 'Biology',
            'original_content' => 'Photosynthesis converts light energy into chemical energy.',
        ]);

        return [$user, $note];
    }
}
