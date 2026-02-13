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
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_id')
                ->constrained()
                ->onDelete('cascade');
            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('questions');
            $table->json('user_answers')->nullable();
            $table->integer('score')->nullable();
            $table->integer('max_score')->nullable();
            $table->float('percentage', 5)->nullable();
            $table->enum('status', [
                'draft',
                'in_progress',
                'completed',
                'abandoned'
            ])->default('draft');
            $table->boolean('show_correct_answers')->default(true);
            $table->integer('passing_score')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->index('upload_id');
            $table->index('user_id');
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'completed_at']);
            $table->index('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
