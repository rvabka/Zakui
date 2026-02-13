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
        Schema::create('summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('content');
            $table->json('key_points')->nullable();
            $table->json('important_notes')->nullable();
            $table->text('examples')->nullable();
            $table->integer('word_count')->nullable();
            $table->enum('type', [
                'short',
                'medium',
                'detailed'
            ])->default('medium');
            $table->float('confidence_score', 8)->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('type');
            $table->index('upload_id');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('summaries');
    }
};
