<?php

namespace Tests\Feature;

use App\Models\Flashcard;
use App\Models\ProcessingJob;
use App\Models\Quiz;
use App\Models\Summary;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Tests for generation endpoints ensuring they:
 * 1. Return JSON for AJAX requests
 * 2. Delete existing content before regenerating
 * 3. Set polling flags correctly
 */
class GenerationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Upload $upload;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        $this->user = User::factory()->create();
        $this->upload = Upload::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
            'generate_summary' => false,
            'generate_flashcards' => false,
            'generate_quiz' => false,
        ]);

        // Create processing job properly linked to this upload
        $processingJob = ProcessingJob::factory()->completed()->make();
        $processingJob->upload_id = $this->upload->id;
        $processingJob->save();

        // Refresh the upload to load the relationship
        $this->upload->refresh();
    }

    // ==========================================
    // FLASHCARD GENERATION
    // ==========================================

    public function test_flashcard_generate_via_ajax_returns_json(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('flashcards.generate', $this->upload), [
                'count' => 15,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }

    public function test_flashcard_generate_deletes_existing_flashcards(): void
    {
        // Create existing flashcards
        Flashcard::factory()->count(5)->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertEquals(5, $this->upload->flashcards()->count());

        $this->actingAs($this->user)
            ->postJson(route('flashcards.generate', $this->upload), [
                'count' => 10,
            ]);

        // Existing flashcards should be deleted
        $this->assertEquals(0, $this->upload->flashcards()->count());
    }

    public function test_flashcard_generate_sets_polling_flag(): void
    {
        $this->assertFalse($this->upload->generate_flashcards);

        $this->actingAs($this->user)
            ->postJson(route('flashcards.generate', $this->upload), [
                'count' => 15,
            ]);

        $this->upload->refresh();
        $this->assertTrue($this->upload->generate_flashcards);
    }

    // ==========================================
    // QUIZ GENERATION
    // ==========================================

    public function test_quiz_generate_via_ajax_returns_json(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.generate', $this->upload), [
                'count' => 10,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }

    public function test_quiz_generate_deletes_existing_quizzes(): void
    {
        // Create existing quiz
        Quiz::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
        ]);

        $this->assertEquals(1, $this->upload->quizzes()->count());

        $this->actingAs($this->user)
            ->postJson(route('quizzes.generate', $this->upload), [
                'count' => 10,
            ]);

        // Existing quiz should be deleted
        $this->assertEquals(0, $this->upload->quizzes()->count());
    }

    public function test_quiz_generate_sets_polling_flag(): void
    {
        $this->assertFalse($this->upload->generate_quiz);

        $this->actingAs($this->user)
            ->postJson(route('quizzes.generate', $this->upload), [
                'count' => 10,
            ]);

        $this->upload->refresh();
        $this->assertTrue($this->upload->generate_quiz);
    }

    // ==========================================
    // SUMMARY GENERATION
    // ==========================================

    public function test_summary_generate_via_ajax_returns_json(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('summaries.store', $this->upload), [
                'type' => 'medium',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }

    public function test_summary_generate_deletes_existing_of_same_type(): void
    {
        // Create existing summary
        Summary::factory()->create([
            'user_id' => $this->user->id,
            'upload_id' => $this->upload->id,
            'type' => 'medium',
        ]);

        $this->assertEquals(1, $this->upload->summaries()->where('type', 'medium')->count());

        $this->actingAs($this->user)
            ->postJson(route('summaries.store', $this->upload), [
                'type' => 'medium',
            ]);

        // Existing summary of same type should be deleted
        $this->assertEquals(0, $this->upload->summaries()->where('type', 'medium')->count());
    }

    public function test_summary_generate_sets_polling_flag(): void
    {
        $this->assertFalse($this->upload->generate_summary);

        $this->actingAs($this->user)
            ->postJson(route('summaries.store', $this->upload), [
                'type' => 'medium',
            ]);

        $this->upload->refresh();
        $this->assertTrue($this->upload->generate_summary);
    }
}
