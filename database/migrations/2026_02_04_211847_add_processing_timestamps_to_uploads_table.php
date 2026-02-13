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
            // Timestamps to track when generation started (for stuck job detection)
            $table->timestamp('flashcards_processing_at')->nullable()->after('generate_podcast');
            $table->timestamp('summary_processing_at')->nullable()->after('flashcards_processing_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->dropColumn(['flashcards_processing_at', 'summary_processing_at']);
        });
    }
};
