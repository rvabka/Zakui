<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('upload_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('focus_minutes')->default(0);
            $table->integer('break_minutes')->default(0);
            $table->integer('completed_pomodoros')->default(0);
            $table->date('session_date');
            $table->timestamps();

            $table->unique(['user_id', 'upload_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_sessions');
    }
};
