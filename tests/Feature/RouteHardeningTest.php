<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RouteHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_quiz_route_is_gone(): void
    {
        $user = User::factory()->create();
        $note = Note::create([
            'user_id'          => $user->id,
            'title'            => 'Note',
            'original_content' => 'Some content',
        ]);

        $this->actingAs($user)
            ->get("/api/debug-quiz/{$note->id}")
            ->assertNotFound();
    }

    public function test_debug_auth_route_is_gone(): void
    {
        $this->get('/api/api/debug-auth')->assertNotFound();
    }

    public function test_guest_summarize_is_rate_limited_with_a_json_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'A summary.']]]]],
            ]),
        ]);

        $payload = ['notes' => 'These are my study notes about photosynthesis.'];

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/summarize', $payload)->assertOk();
        }

        // Plain post (no Accept: application/json), like the frontend's fetch calls.
        $response = $this->post('/api/summarize', $payload);

        $response->assertStatus(429)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['error']);
        $this->assertStringContainsString('try again', $response->json('error'));

        Http::assertSentCount(10);
    }
}
