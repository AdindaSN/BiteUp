<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('indikator') && !Schema::hasColumn('indikator', 'status_aktif')) {
            Schema::table('indikator', function (Blueprint $table) {
                $table->boolean('status_aktif')->default(true)->after('bobot');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('indikator') && Schema::hasColumn('indikator', 'status_aktif')) {
            Schema::table('indikator', function (Blueprint $table) {
                $table->dropColumn('status_aktif');
            });
        }
    }
};