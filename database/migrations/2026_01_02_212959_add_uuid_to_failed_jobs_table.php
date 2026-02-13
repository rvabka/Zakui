<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('failed_jobs', function (Blueprint $table) {
            if (!Schema::hasColumn('failed_jobs', 'uuid')) {
                $table->string('uuid')->nullable()->unique()->after('id');
            }
        });

        // Backfill UUID dla istniejących
        DB::table('failed_jobs')
            ->whereNull('uuid')
            ->update(['uuid' => DB::raw('gen_random_uuid()::text')]);

        // Ustaw NOT NULL
        Schema::table('failed_jobs', function (Blueprint $table) {
            $table->string('uuid')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('failed_jobs', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });
    }
};