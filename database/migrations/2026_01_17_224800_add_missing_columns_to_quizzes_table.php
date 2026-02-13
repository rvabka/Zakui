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
        Schema::table('quizzes', function (Blueprint $table) {
            $table->integer('time_spent')->nullable()->after('percentage');
            $table->integer('time_limit')->nullable()->after('time_spent');
            $table->boolean('shuffle_questions')->default(false)->after('show_correct_answers');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            $table->text('feedback')->nullable()->after('passing_score');
            $table->json('weak_areas')->nullable()->after('feedback');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn([
                'time_spent',
                'time_limit',
                'shuffle_questions',
                'shuffle_options',
                'feedback',
                'weak_areas',
            ]);
        });
    }
};
