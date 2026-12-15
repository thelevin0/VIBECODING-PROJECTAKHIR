<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak audit lengkap: aksi, pelaku, versi tiket, dan IP.
     * Histori juga tidak boleh ikut terhapus ketika tiket dihapus.
     */
    public function up(): void
    {
        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->string('action', 40)->default('status_changed')->after('user_id');
            $table->string('actor_name')->nullable()->after('action');
            $table->unsignedInteger('version')->nullable()->after('to_status');
            $table->string('ip_address', 45)->nullable()->after('version');
        });

        DB::table('ticket_histories')->update(['version' => 1]);

        // Pisahkan drop/add FK agar aman di SQLite maupun MySQL.
        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->foreign('ticket_id')->references('id')->on('tickets')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
        });

        Schema::table('ticket_histories', function (Blueprint $table) {
            $table->dropColumn(['action', 'actor_name', 'version', 'ip_address']);
        });
    }
};
