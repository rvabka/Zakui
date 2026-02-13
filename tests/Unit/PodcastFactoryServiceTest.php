<?php

namespace Tests\Unit;

use App\Models\AudioCast;
use App\Models\Upload;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\PodcastFactoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PodcastFactoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private PodcastFactoryService $service;
    private $geminiMock;
    private User $user;
    private Upload $upload;

    protected function setUp(): void
    {
        parent::setUp();

        $this->geminiMock = Mockery::mock(GeminiService::class);
        $this->service = new PodcastFactoryService($this->geminiMock);

        $this->user = User::factory()->create();
        $this->upload = Upload::factory()->forUser($this->user)->create([
            'ai_title' => 'Test Document',
            'original_name' => 'test.pdf',
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ==========================================
    // SCRIPT GENERATION TESTS
    // ==========================================

    public function test_generate_script_returns_valid_structure(): void
    {
        $mockResponse = [
            'text' => json_encode([
                [
                    'speaker' => 'A',
                    'text' => 'Cześć! Dzisiaj porozmawiamy o bardzo ciekawym temacie.',
                    'emotion' => 'excited',
                ],
                [
                    'speaker' => 'B',
                    'text' => 'Tak, nie mogę się doczekać! O czym dokładnie?',
                    'emotion' => 'curious',
                ],
                [
                    'speaker' => 'A',
                    'text' => 'Będziemy mówić o sztucznej inteligencji i jej zastosowaniach.',
                    'emotion' => 'neutral',
                ],
            ]),
            'usage' => [
                'total_tokens' => 500,
            ],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->service->generateScript('Test content about AI');

        $this->assertArrayHasKey('script', $result);
        $this->assertArrayHasKey('metadata', $result);
        $this->assertCount(3, $result['script']);
        $this->assertEquals('A', $result['script'][0]['speaker']);
        $this->assertEquals('B', $result['script'][1]['speaker']);
    }

    public function test_generate_script_handles_markdown_code_blocks(): void
    {
        $mockResponse = [
            'text' => "```json\n" . json_encode([
                ['speaker' => 'A', 'text' => 'Hello!', 'emotion' => 'neutral'],
                ['speaker' => 'B', 'text' => 'Hi there!', 'emotion' => 'excited'],
            ]) . "\n```",
            'usage' => ['total_tokens' => 100],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->service->generateScript('Test content');

        $this->assertCount(2, $result['script']);
    }

    public function test_generate_script_validates_segments(): void
    {
        $mockResponse = [
            'text' => json_encode([
                ['speaker' => 'A', 'text' => 'Valid segment', 'emotion' => 'neutral'],
                ['speaker' => 'C', 'text' => 'Invalid speaker'],  // Invalid - speaker must be A or B
                ['speaker' => 'B', 'text' => 'OK'],  // Too short but let's see
                ['speaker' => 'A', 'text' => 'Another valid segment here', 'emotion' => 'excited'],
            ]),
            'usage' => ['total_tokens' => 200],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->service->generateScript('Test content');

        // Only valid segments should be included (speaker A or B, text >= 5 chars)
        $this->assertCount(2, $result['script']);
    }

    public function test_generate_script_normalizes_speaker_to_uppercase(): void
    {
        $mockResponse = [
            'text' => json_encode([
                ['speaker' => 'a', 'text' => 'Lowercase speaker test', 'emotion' => 'neutral'],
                ['speaker' => 'b', 'text' => 'Another lowercase test', 'emotion' => 'neutral'],
            ]),
            'usage' => ['total_tokens' => 100],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->service->generateScript('Test content');

        $this->assertEquals('A', $result['script'][0]['speaker']);
        $this->assertEquals('B', $result['script'][1]['speaker']);
    }

    public function test_generate_script_throws_exception_on_invalid_json(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to parse podcast script');

        $mockResponse = [
            'text' => 'This is not valid JSON at all',
            'usage' => ['total_tokens' => 50],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $this->service->generateScript('Test content');
    }

    public function test_generate_script_throws_exception_on_empty_script(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No valid script segments found');

        $mockResponse = [
            'text' => json_encode([
                ['speaker' => 'C', 'text' => 'Invalid speaker'],  // Invalid
                ['speaker' => 'A', 'text' => 'Hi'],  // Too short
            ]),
            'usage' => ['total_tokens' => 50],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->andReturn($mockResponse);

        $this->service->generateScript('Test content');
    }

    // ==========================================
    // AUDIO CAST CREATION TESTS
    // ==========================================

    public function test_create_from_upload_creates_audio_cast(): void
    {
        $audioCast = $this->service->createFromUpload($this->upload);

        $this->assertInstanceOf(AudioCast::class, $audioCast);
        $this->assertEquals($this->user->id, $audioCast->user_id);
        $this->assertEquals($this->upload->ai_title, $audioCast->title);
        $this->assertEquals($this->upload->id, $audioCast->source_id);
        $this->assertEquals(Upload::class, $audioCast->source_type);
        $this->assertEquals(AudioCast::STATUS_PENDING, $audioCast->status);
    }

    public function test_create_from_upload_uses_filename_when_ai_title_missing(): void
    {
        $uploadWithoutTitle = Upload::factory()->forUser($this->user)->create([
            'ai_title' => null,
            'filename' => 'my-document.pdf',
        ]);

        $audioCast = $this->service->createFromUpload($uploadWithoutTitle);

        $this->assertEquals('my-document.pdf', $audioCast->title);
    }

    // ==========================================
    // DURATION ESTIMATION TESTS
    // ==========================================

    public function test_synthesize_audio_estimates_duration_correctly(): void
    {
        $audioCast = AudioCast::factory()->forUser($this->user)->create();

        // Script with roughly 150 words = ~1 minute
        $script = [
            ['speaker' => 'A', 'text' => str_repeat('word ', 75)],
            ['speaker' => 'B', 'text' => str_repeat('word ', 75)],
        ];

        $result = $this->service->synthesizeAudio($script, $audioCast);

        $this->assertArrayHasKey('duration_seconds', $result);
        $this->assertArrayHasKey('file_path', $result);

        // 150 words / 2.5 wps = 60s, + 10% = 66s
        $this->assertGreaterThan(60, $result['duration_seconds']);
        $this->assertLessThan(80, $result['duration_seconds']);
    }

    // ==========================================
    // INTEGRATION-LIKE TESTS
    // ==========================================

    public function test_full_script_generation_flow(): void
    {
        $sampleContent = <<<TEXT
Sztuczna inteligencja (AI) to dziedzina informatyki zajmująca się tworzeniem
inteligentnych maszyn. Obejmuje uczenie maszynowe, przetwarzanie języka naturalnego
i wizję komputerową. AI ma zastosowania w medycynie, finansach i rozrywce.
TEXT;

        $mockScript = [
            [
                'speaker' => 'A',
                'text' => 'Dzisiaj porozmawiamy o sztucznej inteligencji, fascynującej dziedzinie informatyki.',
                'emotion' => 'excited',
            ],
            [
                'speaker' => 'B',
                'text' => 'To brzmi interesująco! Czym dokładnie zajmuje się AI?',
                'emotion' => 'curious',
            ],
            [
                'speaker' => 'A',
                'text' => 'AI tworzy inteligentne maszyny. Obejmuje uczenie maszynowe i przetwarzanie języka.',
                'emotion' => 'neutral',
            ],
            [
                'speaker' => 'B',
                'text' => 'Gdzie możemy spotkać AI w praktyce?',
                'emotion' => 'curious',
            ],
            [
                'speaker' => 'A',
                'text' => 'Wszędzie! W medycynie, finansach, a nawet w rozrywce.',
                'emotion' => 'excited',
            ],
        ];

        $mockResponse = [
            'text' => json_encode($mockScript),
            'usage' => ['total_tokens' => 300],
        ];

        $this->geminiMock
            ->shouldReceive('generateText')
            ->once()
            ->withArgs(function ($prompt, $options) use ($sampleContent) {
                return str_contains($prompt, $sampleContent)
                    && $options['temperature'] === 0.8
                    && $options['maxTokens'] === 4096;
            })
            ->andReturn($mockResponse);

        $result = $this->service->generateScript($sampleContent);

        $this->assertCount(5, $result['script']);
        $this->assertEquals('A', $result['script'][0]['speaker']);
        $this->assertEquals('B', $result['script'][1]['speaker']);
        $this->assertArrayHasKey('segments_count', $result['metadata']);
        $this->assertEquals(5, $result['metadata']['segments_count']);
    }
}
