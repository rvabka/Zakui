<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Upload $upload;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->upload = Upload::factory()->forUser($this->user)->create();
    }

    // ==========================================
    // QUIZ INDEX TESTS
    // ==========================================

    public function test_user_can_view_quiz_list(): void
    {
        Quiz::factory()->forUser($this->user)->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Index')
                ->has('quizzes.data', 3)
        );
    }

    public function test_user_can_filter_quizzes_by_status(): void
    {
        Quiz::factory()->forUser($this->user)->draft()->create();
        Quiz::factory()->forUser($this->user)->inProgress()->create();
        Quiz::factory()->forUser($this->user)->completed()->count(2)->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.index', ['status' => 'completed']));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Index')
                ->has('quizzes.data', 2)
        );
    }

    public function test_guest_cannot_view_quizzes(): void
    {
        $response = $this->get(route('quizzes.index'));

        $response->assertRedirect(route('login'));
    }

    // ==========================================
    // QUIZ SHOW TESTS
    // ==========================================

    public function test_user_can_view_own_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.show', $quiz));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Show')
                ->has('quiz')
        );
    }

    public function test_user_cannot_view_other_users_quiz(): void
    {
        $otherUser = User::factory()->create();
        $quiz = Quiz::factory()->forUser($otherUser)->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.show', $quiz));

        $response->assertStatus(403);
    }

    // ==========================================
    // QUIZ START TESTS
    // ==========================================

    public function test_user_can_start_draft_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.start', $quiz));

        $response->assertRedirect(route('quizzes.take', $quiz));
        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_user_can_start_draft_quiz_via_ajax(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.start', $quiz));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_starting_already_started_quiz_redirects_gracefully(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        // Non-AJAX request should redirect to take page
        $response = $this->actingAs($this->user)
            ->post(route('quizzes.start', $quiz));

        $response->assertRedirect(route('quizzes.take', $quiz));
    }

    public function test_starting_already_started_quiz_via_ajax_returns_success(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        // AJAX request should return success with message
        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.start', $quiz));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Quiz already in progress',
        ]);
    }

    public function test_starting_completed_quiz_redirects_to_results(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.start', $quiz));

        $response->assertRedirect(route('quizzes.results', $quiz));
    }

    public function test_starting_completed_quiz_via_ajax_returns_success(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.start', $quiz));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Quiz already completed',
        ]);
    }

    public function test_user_cannot_start_other_users_quiz(): void
    {
        $otherUser = User::factory()->create();
        $quiz = Quiz::factory()->forUser($otherUser)->draft()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.start', $quiz));

        $response->assertStatus(403);
    }

    // ==========================================
    // QUIZ TAKE TESTS
    // ==========================================

    public function test_user_can_take_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.take', $quiz));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Take')
                ->has('quiz')
        );

        // Quiz should be automatically started
        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_user_can_continue_in_progress_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.take', $quiz));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Take')
                ->has('quiz')
        );
    }

    // ==========================================
    // QUIZ ANSWER TESTS
    // ==========================================

    public function test_user_can_save_answer(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();
        $questionId = $quiz->questions[0]['id'];

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.answer', $quiz), [
                'question_id' => $questionId,
                'answer' => 2,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertEquals(2, $quiz->user_answers[$questionId]);
    }

    public function test_user_can_save_answer_to_draft_quiz_which_auto_starts(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();
        $questionId = $quiz->questions[0]['id'];

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.answer', $quiz), [
                'question_id' => $questionId,
                'answer' => 1,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertEquals('in_progress', $quiz->status);
        $this->assertEquals(1, $quiz->user_answers[$questionId]);
    }

    public function test_answer_validation_rejects_invalid_answer(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.answer', $quiz), [
                'question_id' => 0,
                'answer' => 5, // Invalid - max is 3
            ]);

        $response->assertStatus(422);
    }

    public function test_answer_validation_requires_question_id(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.answer', $quiz), [
                'answer' => 1,
            ]);

        $response->assertStatus(422);
    }

    // ==========================================
    // QUIZ SUBMIT TESTS
    // ==========================================

    public function test_user_can_submit_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $answers = [];
        foreach ($quiz->questions as $question) {
            $answers[$question['id']] = $question['correct_answer'];
        }

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.submit', $quiz), [
                'answers' => $answers,
            ]);

        $response->assertRedirect();

        $quiz->refresh();
        $this->assertEquals('completed', $quiz->status);
        $this->assertEquals(100, $quiz->percentage);
    }

    public function test_quiz_calculates_score_correctly(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->withQuestions(4)->create();

        // Answer 3 out of 4 correctly
        $answers = [];
        foreach ($quiz->questions as $index => $question) {
            if ($index < 3) {
                $answers[$question['id']] = $question['correct_answer'];
            } else {
                $answers[$question['id']] = ($question['correct_answer'] + 1) % 4;
            }
        }

        $this->actingAs($this->user)
            ->post(route('quizzes.submit', $quiz), ['answers' => $answers]);

        $quiz->refresh();
        $this->assertEquals(3, $quiz->score);
        $this->assertEquals(4, $quiz->max_score);
        $this->assertEquals(75, $quiz->percentage);
    }

    public function test_submit_validation_requires_answers(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.submit', $quiz), []);

        $response->assertSessionHasErrors('answers');
    }

    // ==========================================
    // QUIZ RESET TESTS
    // ==========================================

    public function test_user_can_reset_completed_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.reset', $quiz));

        $response->assertRedirect();

        $quiz->refresh();
        $this->assertEquals('draft', $quiz->status);
        $this->assertNull($quiz->user_answers);
        $this->assertNull($quiz->score);
        $this->assertNull($quiz->percentage);
        $this->assertNull($quiz->started_at);
        $this->assertNull($quiz->completed_at);
    }

    public function test_user_can_reset_quiz_via_ajax(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.reset', $quiz));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertEquals('draft', $quiz->status);
    }

    public function test_user_can_reset_in_progress_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.reset', $quiz));

        $response->assertRedirect();

        $quiz->refresh();
        $this->assertEquals('draft', $quiz->status);
        $this->assertNull($quiz->user_answers);
    }

    public function test_user_cannot_reset_other_users_quiz(): void
    {
        $otherUser = User::factory()->create();
        $quiz = Quiz::factory()->forUser($otherUser)->completed()->create();

        $response = $this->actingAs($this->user)
            ->post(route('quizzes.reset', $quiz));

        $response->assertStatus(403);
    }

    // ==========================================
    // QUIZ RESULTS TESTS
    // ==========================================

    public function test_user_can_view_completed_quiz_results(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.results', $quiz));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Results')
                ->has('quiz')
        );
    }

    public function test_viewing_results_of_incomplete_quiz_redirects(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.results', $quiz));

        $response->assertRedirect(route('quizzes.take', $quiz));
    }

    public function test_viewing_results_of_draft_quiz_redirects(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        $response = $this->actingAs($this->user)
            ->get(route('quizzes.results', $quiz));

        $response->assertRedirect(route('quizzes.take', $quiz));
    }

    // ==========================================
    // QUIZ DELETE TESTS
    // ==========================================

    public function test_user_can_delete_own_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->create();

        $response = $this->actingAs($this->user)
            ->delete(route('quizzes.destroy', $quiz));

        $response->assertRedirect(route('quizzes.index'));
        $this->assertSoftDeleted('quizzes', ['id' => $quiz->id]);
    }

    public function test_user_cannot_delete_other_users_quiz(): void
    {
        $otherUser = User::factory()->create();
        $quiz = Quiz::factory()->forUser($otherUser)->create();

        $response = $this->actingAs($this->user)
            ->delete(route('quizzes.destroy', $quiz));

        $response->assertStatus(403);
    }

    // ==========================================
    // QUIZ QUESTION MANAGEMENT TESTS
    // ==========================================

    public function test_user_can_add_question_to_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->withQuestions(2)->create();

        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.question.add', $quiz), [
                'question' => 'What is 2+2?',
                'options' => ['3', '4', '5', '6'],
                'correct_answer' => 1,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertCount(3, $quiz->questions);
    }

    public function test_user_can_update_quiz_question(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();
        $questionId = $quiz->questions[0]['id'];

        $response = $this->actingAs($this->user)
            ->putJson(route('quizzes.question.update', $quiz), [
                'question_id' => $questionId,
                'question' => 'Updated question?',
                'options' => ['A', 'B', 'C', 'D'],
                'correct_answer' => 2,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertEquals('Updated question?', $quiz->questions[0]['question']);
        $this->assertEquals(2, $quiz->questions[0]['correct_answer']);
    }

    public function test_user_can_delete_quiz_question(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->withQuestions(3)->create();
        $questionId = $quiz->questions[0]['id'];

        $response = $this->actingAs($this->user)
            ->deleteJson(route('quizzes.question.delete', $quiz), [
                'question_id' => $questionId,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $quiz->refresh();
        $this->assertCount(2, $quiz->questions);
    }

    public function test_cannot_delete_last_question_from_quiz(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->withQuestions(1)->create();
        $questionId = $quiz->questions[0]['id'];

        $response = $this->actingAs($this->user)
            ->deleteJson(route('quizzes.question.delete', $quiz), [
                'question_id' => $questionId,
            ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    // ==========================================
    // QUIZ MODEL TESTS
    // ==========================================

    public function test_quiz_calculates_progress_percentage(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->withQuestions(10)->create();
        $quiz->user_answers = [0 => 1, 1 => 2, 2 => 0, 3 => 1, 4 => 2]; // 5 answers

        $this->assertEquals(50.0, $quiz->getProgressPercentage());
    }

    public function test_quiz_determines_pass_fail_correctly(): void
    {
        // Passed quiz
        $passedQuiz = Quiz::factory()->forUpload($this->upload)->create([
            'status' => 'completed',
            'percentage' => 75,
            'passing_score' => 60,
        ]);
        $this->assertTrue($passedQuiz->isPassed());

        // Failed quiz
        $failedQuiz = Quiz::factory()->forUpload($this->upload)->create([
            'status' => 'completed',
            'percentage' => 45,
            'passing_score' => 60,
        ]);
        $this->assertFalse($failedQuiz->isPassed());
    }

    public function test_quiz_generates_appropriate_feedback(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        // Answer all correctly
        $answers = [];
        foreach ($quiz->questions as $question) {
            $answers[$question['id']] = $question['correct_answer'];
        }
        $quiz->user_answers = $answers;
        $quiz->save();

        $quiz->complete();

        $this->assertNotNull($quiz->feedback);
        $this->assertStringContainsString('Doskonale', $quiz->feedback);
    }

    // ==========================================
    // EDGE CASES AND ERROR HANDLING
    // ==========================================

    public function test_completing_already_completed_quiz_throws_exception(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Quiz already completed');

        $quiz->complete();
    }

    public function test_starting_already_started_quiz_throws_exception(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Quiz already started');

        $quiz->start();
    }

    public function test_quiz_with_time_limit_tracks_remaining_time(): void
    {
        $quiz = Quiz::factory()
            ->forUpload($this->upload)
            ->withTimeLimit(30)
            ->create([
                'status' => 'in_progress',
                'started_at' => now(), // Start now so remaining time is exactly 30 minutes
            ]);

        $this->assertTrue($quiz->hasTimeLimit());
        $this->assertNotNull($quiz->getRemainingTime());
        $this->assertLessThanOrEqual(30 * 60, $quiz->getRemainingTime());
        $this->assertGreaterThan(29 * 60, $quiz->getRemainingTime()); // Should be close to 30 minutes
    }

    // ==========================================
    // INERTIA VS PURE AJAX TESTS
    // ==========================================

    public function test_inertia_request_to_start_already_started_quiz_redirects(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->inProgress()->create();

        // Simulate Inertia request with X-Inertia header
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Inertia' => 'true'])
            ->post(route('quizzes.start', $quiz));

        // Should redirect, not return JSON
        $response->assertRedirect(route('quizzes.take', $quiz));
    }

    public function test_inertia_request_to_reset_quiz_redirects(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        // Simulate Inertia request with X-Inertia header
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Inertia' => 'true'])
            ->post(route('quizzes.reset', $quiz));

        // Should redirect back, not return JSON
        $response->assertRedirect();

        $quiz->refresh();
        $this->assertEquals('draft', $quiz->status);
    }

    public function test_pure_ajax_request_to_start_returns_json(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        // Pure AJAX without X-Inertia header
        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.start', $quiz));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure(['success', 'quiz']);
    }

    public function test_pure_ajax_request_to_reset_returns_json(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->completed()->create();

        // Pure AJAX without X-Inertia header
        $response = $this->actingAs($this->user)
            ->postJson(route('quizzes.reset', $quiz));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure(['success', 'quiz']);
    }

    // ==========================================
    // WORKFLOW INTEGRATION TESTS
    // ==========================================

    public function test_full_quiz_workflow(): void
    {
        // Create a quiz
        $quiz = Quiz::factory()
            ->forUpload($this->upload)
            ->draft()
            ->withQuestions(3)
            ->create();

        // Start the quiz (via take page)
        $this->actingAs($this->user)
            ->get(route('quizzes.take', $quiz));

        $quiz->refresh();
        $this->assertEquals('in_progress', $quiz->status);
        $this->assertNotNull($quiz->started_at);

        // Answer all questions via AJAX
        foreach ($quiz->questions as $question) {
            $this->actingAs($this->user)
                ->postJson(route('quizzes.answer', $quiz), [
                    'question_id' => $question['id'],
                    'answer' => $question['correct_answer'],
                ]);
        }

        $quiz->refresh();
        $this->assertCount(3, $quiz->user_answers);

        // Submit the quiz
        $this->actingAs($this->user)
            ->post(route('quizzes.submit', $quiz), [
                'answers' => $quiz->user_answers,
            ]);

        $quiz->refresh();
        $this->assertEquals('completed', $quiz->status);
        $this->assertEquals(100, $quiz->percentage);
        $this->assertNotNull($quiz->completed_at);

        // View results
        $response = $this->actingAs($this->user)
            ->get(route('quizzes.results', $quiz));
        $response->assertStatus(200);

        // Reset the quiz
        $this->actingAs($this->user)
            ->post(route('quizzes.reset', $quiz));

        $quiz->refresh();
        $this->assertEquals('draft', $quiz->status);
        $this->assertNull($quiz->user_answers);
        $this->assertNull($quiz->score);
    }

    public function test_quiz_continuation_after_page_refresh(): void
    {
        $quiz = Quiz::factory()
            ->forUpload($this->upload)
            ->inProgress()
            ->create();

        // User answers some questions
        $this->actingAs($this->user)
            ->postJson(route('quizzes.answer', $quiz), [
                'question_id' => $quiz->questions[0]['id'],
                'answer' => 2,
            ]);

        $quiz->refresh();

        // Simulate page refresh - user visits take page again
        $response = $this->actingAs($this->user)
            ->get(route('quizzes.take', $quiz));

        $response->assertStatus(200);

        // Quiz data should be preserved with the answer
        $response->assertInertia(fn ($page) =>
            $page->component('Quiz/Take')
                ->has('quiz.user_answers')
        );
    }

    public function test_starting_quiz_multiple_times_is_idempotent(): void
    {
        $quiz = Quiz::factory()->forUpload($this->upload)->draft()->create();

        // First start
        $this->actingAs($this->user)
            ->post(route('quizzes.start', $quiz));

        $quiz->refresh();
        $originalStartedAt = $quiz->started_at;

        // Try to start again (via Inertia)
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Inertia' => 'true'])
            ->post(route('quizzes.start', $quiz));

        $response->assertRedirect(route('quizzes.take', $quiz));

        $quiz->refresh();
        // Started at should not change
        $this->assertEquals($originalStartedAt->timestamp, $quiz->started_at->timestamp);
    }
}
