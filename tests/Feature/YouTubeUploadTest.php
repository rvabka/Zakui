<?php

namespace Tests\Feature;

use App\Jobs\ProcessYouTubeUpload;
use App\Models\Upload;
use App\Models\User;
use App\Services\YouTubeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Mockery;

class YouTubeUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function user_can_submit_youtube_url()
    {
        Queue::fake();

        // Mock YouTubeService
        $this->mock(YouTubeService::class, function ($mock) {
            $mock->shouldReceive('isValidYouTubeUrl')
                ->with('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                ->andReturn(true);

            $mock->shouldReceive('extractVideoId')
                ->with('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                ->andReturn('dQw4w9WgXcQ');

            $mock->shouldReceive('getVideoMetadata')
                ->with('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                ->andReturn([
                    'video_id' => 'dQw4w9WgXcQ',
                    'title' => 'Test Video Title',
                    'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
                    'duration' => 212,
                    'duration_string' => '3:32',
                    'channel' => 'Test Channel',
                ]);
        });

        $response = $this->actingAs($this->user)
            ->post('/uploads/youtube', [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'generate_summary' => true,
                'generate_flashcards' => true,
                'generate_quiz' => false,
                'generate_podcast' => false,
                'summary_type' => 'medium',
                'flashcard_count' => 15,
            ]);

        $response->assertRedirect(route('uploads.index'));

        // Check upload was created
        $this->assertDatabaseHas('uploads', [
            'user_id' => $this->user->id,
            'source_type' => 'youtube',
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => 'pending',
        ]);

        // Check job was dispatched
        Queue::assertPushed(ProcessYouTubeUpload::class, function ($job) {
            return $job->upload->youtube_video_id === 'dQw4w9WgXcQ';
        });
    }

    /** @test */
    public function youtube_url_is_required()
    {
        $response = $this->actingAs($this->user)
            ->post('/uploads/youtube', [
                'generate_summary' => true,
            ]);

        $response->assertSessionHasErrors('youtube_url');
    }

    /** @test */
    public function invalid_youtube_url_is_rejected()
    {
        $this->mock(YouTubeService::class, function ($mock) {
            $mock->shouldReceive('isValidYouTubeUrl')
                ->with('https://not-youtube.com/video')
                ->andReturn(false);
        });

        $response = $this->actingAs($this->user)
            ->post('/uploads/youtube', [
                'youtube_url' => 'https://not-youtube.com/video',
                'generate_summary' => true,
            ]);

        $response->assertSessionHasErrors('youtube_url');
    }

    /** @test */
    public function at_least_one_generation_option_is_required()
    {
        $this->mock(YouTubeService::class, function ($mock) {
            $mock->shouldReceive('isValidYouTubeUrl')
                ->andReturn(true);
        });

        $response = $this->actingAs($this->user)
            ->post('/uploads/youtube', [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'generate_summary' => false,
                'generate_flashcards' => false,
                'generate_quiz' => false,
                'generate_podcast' => false,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function user_cannot_upload_while_processing_another()
    {
        // Create a pending upload
        Upload::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'processing',
        ]);

        $this->mock(YouTubeService::class, function ($mock) {
            $mock->shouldReceive('isValidYouTubeUrl')
                ->andReturn(true);
        });

        $response = $this->actingAs($this->user)
            ->post('/uploads/youtube', [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'generate_summary' => true,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function guest_cannot_upload_youtube()
    {
        $response = $this->post('/uploads/youtube', [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'generate_summary' => true,
        ]);

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function various_youtube_url_formats_are_accepted()
    {
        $urls = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
        ];

        $service = new YouTubeService();

        foreach ($urls as $url) {
            $this->assertTrue(
                $service->isValidYouTubeUrl($url),
                "URL should be valid: {$url}"
            );
            $this->assertEquals(
                'dQw4w9WgXcQ',
                $service->extractVideoId($url),
                "Should extract video ID from: {$url}"
            );
        }
    }

    /** @test */
    public function invalid_urls_are_rejected()
    {
        $urls = [
            'https://vimeo.com/12345',
            'https://dailymotion.com/video/x12345',
            'not-a-url',
            'https://youtube.com',
            'https://www.youtube.com/channel/UC12345',
        ];

        $service = new YouTubeService();

        foreach ($urls as $url) {
            $this->assertFalse(
                $service->isValidYouTubeUrl($url),
                "URL should be invalid: {$url}"
            );
        }
    }
}
