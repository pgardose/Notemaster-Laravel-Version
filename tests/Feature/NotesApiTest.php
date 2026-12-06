<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotesApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $intruder;
    private Note $note;

    protected function setUp(): void
    {
        parent::setUp();

        config(['notemaster.gemini.api_key' => 'test-gemini-key-123']);
        Http::preventStrayRequests();
        Http::fake(); // any Gemini call would be recorded; ownership checks must stop them

        $this->owner    = User::factory()->create();
        $this->intruder = User::factory()->create();
        $this->note     = $this->noteFor($this->owner, 'Biology', 'Photosynthesis converts light energy.');
    }

    // ── Another user's note is refused ────────────────────────────

    public function test_another_users_note_cannot_be_shown(): void
    {
        $this->actingAs($this->intruder)->getJson("/api/notes/{$this->note->id}")
            ->assertForbidden();
    }

    public function test_another_users_note_cannot_be_deleted(): void
    {
        $this->actingAs($this->intruder)->deleteJson("/api/notes/{$this->note->id}")
            ->assertForbidden();

        $this->assertModelExists($this->note);
    }

    public function test_another_users_note_cannot_be_chatted_with(): void
    {
        $this->actingAs($this->intruder)
            ->postJson("/api/notes/{$this->note->id}/chat", ['question' => 'What is this about?'])
            ->assertForbidden();

        $this->assertSame(0, Message::count());
        Http::assertNothingSent();
    }

    public function test_another_users_chat_history_cannot_be_read(): void
    {
        Message::create(['note_id' => $this->note->id, 'role' => 'user', 'content' => 'Private question']);

        $this->actingAs($this->intruder)->getJson("/api/notes/{$this->note->id}/chat")
            ->assertForbidden();
    }

    public function test_another_users_note_cannot_be_quizzed(): void
    {
        $this->actingAs($this->intruder)->postJson("/api/notes/{$this->note->id}/quiz")
            ->assertForbidden();

        Http::assertNothingSent();
    }

    // ── Owners can read and delete their own notes ────────────────

    public function test_owner_can_read_their_note(): void
    {
        $this->actingAs($this->owner)->getJson("/api/notes/{$this->note->id}")
            ->assertOk()
            ->assertJsonPath('id', $this->note->id)
            ->assertJsonPath('title', 'Biology');
    }

    public function test_owner_can_delete_their_note(): void
    {
        $this->actingAs($this->owner)->deleteJson("/api/notes/{$this->note->id}")
            ->assertOk();

        $this->assertModelMissing($this->note);
    }

    // ── Notes list ────────────────────────────────────────────────

    public function test_notes_list_only_contains_the_logged_in_users_notes(): void
    {
        $second = $this->noteFor($this->owner, 'Chemistry', 'Atoms and molecules.');
        $this->noteFor($this->intruder, 'Intruder note', 'Not yours.');

        $ids = collect($this->actingAs($this->owner)->getJson('/api/notes')->assertOk()->json('notes'))
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([$this->note->id, $second->id], $ids);
    }

    public function test_notes_list_is_empty_for_guests(): void
    {
        $this->getJson('/api/notes')->assertOk()->assertExactJson(['notes' => []]);
    }

    public function test_search_filters_the_notes_list(): void
    {
        $this->noteFor($this->owner, 'Chemistry', 'Atoms and molecules.');
        $this->noteFor($this->intruder, 'Intruder photosynthesis', 'Also mentions photosynthesis.');

        $titles = collect($this->actingAs($this->owner)->getJson('/api/notes?search=photosynthesis')
            ->assertOk()->json('notes'))->pluck('title')->all();

        $this->assertSame(['Biology'], $titles);
    }

    // ── Tags on notes ─────────────────────────────────────────────

    public function test_owner_can_attach_and_detach_a_tag(): void
    {
        $tag = Tag::create(['name' => 'exam', 'color' => '#ff0000']);

        $this->actingAs($this->owner)
            ->postJson("/api/notes/{$this->note->id}/tags", ['tag_id' => $tag->id])
            ->assertOk();
        $this->assertTrue($this->note->tags()->whereKey($tag->id)->exists());

        $this->actingAs($this->owner)
            ->deleteJson("/api/notes/{$this->note->id}/tags/{$tag->id}")
            ->assertOk();
        $this->assertFalse($this->note->tags()->whereKey($tag->id)->exists());
    }

    // ── Helpers ───────────────────────────────────────────────────

    private function noteFor(User $user, string $title, string $content): Note
    {
        return Note::create([
            'user_id'          => $user->id,
            'title'            => $title,
            'original_content' => $content,
        ]);
    }
}
