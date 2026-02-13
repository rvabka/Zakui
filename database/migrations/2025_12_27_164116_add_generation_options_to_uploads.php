<?php
// filepath: /Users/wiktorstefaniak/Desktop/Summly/database/migrations/2025_12_27_000001_add_generation_options_to_uploads.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->string('ai_title')->nullable()->after('filename');
            $table->json('categories')->nullable()->after('ai_title');
            $table->boolean('generate_summary')->default(false)->after('categories');
            $table->boolean('generate_flashcards')->default(false)->after('generate_summary');
            $table->boolean('generate_quiz')->default(false)->after('generate_flashcards');
        });
    }

    public function down(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->dropColumn([
                'ai_title',
                'categories',
                'generate_summary',
                'generate_flashcards',
                'generate_quiz',
            ]);
        });
    }
};