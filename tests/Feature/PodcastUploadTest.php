<?php

namespace Tests\Feature;

use App\Jobs\GeneratePodcastJob;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PodcastUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Storage::fake('uploads');
    }

    // ==========================================
    // TEST A: Upload with podcast checkbox CHECKED
    // ==========================================

    public function test_upload_with_podcast_checkbox_checked_dispatches_job(): void
    {
        Queue::fake();

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($this->user)
            ->post(route('uploads.store'), [
                'files' => [$file],
                'generate_summary' => true,
                'generate_flashcards' => false,
                'generate_quiz' => false,
                'generate_podcast' => true,
                'summary_type' => 'medium',
                'flashcard_count' => 15,
                'quiz_question_count' => 10,
            ]);

        $response->assertRedirect(route('uploads.index'));

        // Assert upload was created with generate_podcast = true
        $this->assertDatabaseHas('uploads', [
            'user_id' => $this->user->id,
            'generate_podcast' => true,
        ]);

        // Assert GeneratePodcastJob was pushed to the queue
        Queue::assertPushed(GeneratePodcastJob::class, function ($job) {
            return $job->upload->user_id === $this->user->id;
        });
    }

    // ==========================================
    // TEST B: Upload with podcast checkbox UNCHECKED
    // ==========================================

    public function test_upload_with_podcast_checkbox_unchecked_does_not_dispatch_job(): void
    {
        Queue::fake();

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($this->user)
            ->post(route('uploads.store'), [
                'files' => [$file],
                'generate_summary' => true,
                'generate_flashcards' => true,
                'generate_quiz' => false,
                'generate_podcast' => false,
                'summary_type' => 'medium',
                'flashcard_count' => 15,
                'quiz_question_count' => 10,
            ]);

        $response->assertRedirect(route('uploads.index'));

        // Assert upload was created with generate_podcast = false
        $this->assertDatabaseHas('uploads', [
            'user_id' => $this->user->id,
            'generate_podcast' => false,
        ]);

        // Assert GeneratePodcastJob was NOT pushed to the queue
        Queue::assertNotPushed(GeneratePodcastJob::class);
    }

    // ==========================================
    // TEST C: Upload stores podcast preference in database
    // ==========================================

    public function test_upload_stores_podcast_preference_correctly(): void
    {
        Queue::fake();

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $this->actingAs($this->user)
            ->post(route('uploads.store'), [
                'files' => [$file],
                'generate_summary' => true,
                'generate_flashcards' => true,
                'generate_quiz' => true,
                'generate_podcast' => true,
                'summary_type' => 'detailed',
                'flashcard_count' => 25,
                'quiz_question_count' => 15,
            ]);

        $upload = Upload::where('user_id', $this->user->id)->first();

        $this->assertTrue($upload->generate_summary);
        $this->assertTrue($upload->generate_flashcards);
        $this->assertTrue($upload->generate_quiz);
        $this->assertTrue($upload->generate_podcast);
    }

    // ==========================================
    // TEST D: Multiple file upload with podcast
    // ==========================================

    public function test_multiple_file_upload_with_podcast_dispatches_job_for_each(): void
    {
        Queue::fake();

        $files = [
            UploadedFile::fake()->create('document1.pdf', 1024, 'application/pdf'),
            UploadedFile::fake()->create('document2.pdf', 1024, 'application/pdf'),
        ];

        $response = $this->actingAs($this->user)
            ->post(route('uploads.store'), [
                'files' => $files,
                'generate_summary' => true,
                'generate_flashcards' => false,
                'generate_quiz' => false,
                'generate_podcast' => true,
                'summary_type' => 'medium',
                'flashcard_count' => 15,
                'quiz_question_count' => 10,
            ]);

        $response->assertRedirect(route('uploads.index'));

        // Assert 2 uploads created
        $this->assertEquals(2, Upload::where('user_id', $this->user->id)->count());

        // Assert GeneratePodcastJob was pushed twice (once for each file)
        Queue::assertPushed(GeneratePodcastJob::class, 2);
    }

    // ==========================================
    // TEST E: Podcast job has correct delay
    // ==========================================

    public function test_podcast_job_is_dispatched_with_delay(): void
    {
        Queue::fake();

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $this->actingAs($this->user)
            ->post(route('uploads.store'), [
                'files' => [$file],
                'generate_summary' => true,
                'generate_flashcards' => false,
                'generate_quiz' => false,
                'generate_podcast' => true,
                'summary_type' => 'medium',
                'flashcard_count' => 15,
                'quiz_question_count' => 10,
            ]);

        // Assert job was pushed with some delay
        Queue::assertPushed(GeneratePodcastJob::class, function ($job) {
            // Job should have a delay (we set 10 seconds in controller)
            return $job->delay !== null;
        });
    }
}
