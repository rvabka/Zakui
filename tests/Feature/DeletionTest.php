<?php

namespace Tests\Feature;

use App\Models\AudioCast;
use App\Models\Flashcard;
use App\Models\ProcessingJob;
use App\Models\Quiz;
use App\Models\Summary;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for deletion endpoints ensuring they:
 * 1. Return JSON for AJAX requests
 * 2. Reset generation flags to prevent auto-regeneration
 */
class DeletionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Upload $upload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->upload = Upload::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
            'generate_summary' => true,
            'generate_flashcards' => true,
            'generate_quiz' => true,
        ]);

        // Create processing job properly linked to this upload
        $processingJob = ProcessingJob::factory()->completed()->make();
        $processingJob->upload_id = $this->upload->id;
        $processingJob->save();
    }

    // ==========================================
    // QUIZ DELETION
    // ==========================================

    public function test_quiz_delete_via_ajax_returns_json(): void
    {
        $quiz = Quiz::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        // Use deleteJson which properly sets Accept header
        $response = $this->actingAs($this->user)
            ->deleteJson(route('quizzes.destroy', $quiz));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Quiz został usunięty.',
        ]);
    }

    public function test_quiz_delete_resets_generation_flag(): void
    {
        $quiz = Quiz::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertTrue($this->upload->generate_quiz);

        $this->actingAs($this->user)
            ->deleteJson(route('quizzes.destroy', $quiz));

        $this->upload->refresh();
        $this->assertFalse($this->upload->generate_quiz);
    }

    // ==========================================
    // SUMMARY DELETION
    // ==========================================

    public function test_summary_delete_via_ajax_returns_json(): void
    {
        $summary = Summary::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('summaries.destroy', $summary));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Streszczenie zostało usunięte.',
        ]);
    }

    public function test_summary_delete_resets_generation_flag(): void
    {
        $summary = Summary::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertTrue($this->upload->generate_summary);

        $this->actingAs($this->user)
            ->deleteJson(route('summaries.destroy', $summary));

        $this->upload->refresh();
        $this->assertFalse($this->upload->generate_summary);
    }

    // ==========================================
    // FLASHCARD DELETION
    // ==========================================

    public function test_flashcard_delete_via_ajax_returns_json(): void
    {
        $flashcard = Flashcard::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('flashcards.destroy', $flashcard));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Fiszka została usunięta.',
        ]);
    }

    public function test_flashcard_delete_resets_generation_flag_when_all_deleted(): void
    {
        $flashcard = Flashcard::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertTrue($this->upload->generate_flashcards);

        $this->actingAs($this->user)
            ->deleteJson(route('flashcards.destroy', $flashcard));

        $this->upload->refresh();
        $this->assertFalse($this->upload->generate_flashcards);
    }

    public function test_flashcard_destroy_all_resets_generation_flag(): void
    {
        Flashcard::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertTrue($this->upload->generate_flashcards);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('flashcards.destroy-all', $this->upload));

        $response->assertStatus(200);

        $this->upload->refresh();
        $this->assertFalse($this->upload->generate_flashcards);
    }

    // ==========================================
    // PODCAST DELETION
    // ==========================================

    public function test_podcast_delete_via_ajax_returns_json(): void
    {
        $podcast = AudioCast::factory()->completed()->create([
            'user_id' => $this->user->id,
            'source_id' => $this->upload->id,
            'source_type' => Upload::class,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('podcasts.destroy', $podcast));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }
}
