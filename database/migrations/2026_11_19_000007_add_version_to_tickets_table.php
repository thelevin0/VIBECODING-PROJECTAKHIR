<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optimistic locking: setiap tiket punya versi yang naik saat status berubah.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('status');
        });

        // Pastikan data lama ikut berisi versi awal, bukan NULL.
        DB::table('tickets')->update(['version' => 1]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
