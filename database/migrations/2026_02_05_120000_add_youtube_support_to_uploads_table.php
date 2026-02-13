<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            // Source type: 'file' (default) or 'youtube'
            $table->string('source_type')->default('file')->after('user_id');

            // YouTube-specific fields
            $table->string('youtube_video_id')->nullable()->after('source_type');
            $table->string('youtube_url')->nullable()->after('youtube_video_id');
            $table->string('youtube_thumbnail_url')->nullable()->after('youtube_url');
            $table->string('youtube_channel')->nullable()->after('youtube_thumbnail_url');
            $table->integer('youtube_duration')->nullable()->after('youtube_channel'); // seconds
            $table->text('content_text')->nullable()->after('metadata'); // Plain text content (for YouTube)

            // Index for quick lookups
            $table->index('source_type');
            $table->index('youtube_video_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->dropIndex(['source_type']);
            $table->dropIndex(['youtube_video_id']);

            $table->dropColumn([
                'source_type',
                'youtube_video_id',
                'youtube_url',
                'youtube_thumbnail_url',
                'youtube_channel',
                'youtube_duration',
                'content_text',
            ]);
        });
    }
};
