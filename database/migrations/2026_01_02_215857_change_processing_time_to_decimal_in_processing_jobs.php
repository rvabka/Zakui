<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table) {
            // Zmień z integer na decimal(8,2) - obsługuje 6.07
            $table->decimal('processing_time', 8, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->integer('processing_time')->nullable()->change();
        });
    }
};