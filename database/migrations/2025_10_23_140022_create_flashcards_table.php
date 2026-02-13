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
        Schema::create('flashcards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_id')
            ->constrained()
            ->onDelete('cascade');
            $table->foreignId('user_id')
            ->constrained()
            ->onDelete('cascade');
            $table->text('question');
            $table->text('answer');
            $table->string('category')->nullable();
            $table->enum('difficulty',
            ['easy', 'medium', 'hard'])
            ->default('medium');
            $table->integer('order')->default(0);
            $table->integer('repetitions')->default(0);
            $table->float('easiness_factor', 8)->default(2.5);
            $table->integer('interval_days')->default(0);
            $table->timestamp('next_review_at')->nullable();
            $table->timestamp('last_reviewed_at')->nullable()->after('next_review_at');
            $table->index('last_reviewed_at');
            $table->index('upload_id');
            $table->index('user_id');
            $table->index(['upload_id', 'order']);
            $table->index(['user_id', 'next_review_at']);
            $table->index('category');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flashcards');
    }
};
