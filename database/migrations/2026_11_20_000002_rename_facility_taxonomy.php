<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perjelas taksonomi kerusakan Gedung dan IT pada database yang sudah ada.
     * Nama baru sudah dipakai seeder; migrasi ini hanya merename data lama
     * sehingga tidak perlu migrate:fresh saat menjalankan demo.
     */
    public function up(): void
    {
        $this->rename('service_units', 'Fasilitas & Sarana', 'Gedung & Fasilitas',
            'Kerusakan fasilitas gedung: ruang kelas, toilet, listrik, AC, dan kebersihan.');

        $this->rename('categories', 'Fasilitas Kelas', 'Kerusakan Gedung & Fasilitas',
            'Kerusakan meja, kursi, proyektor, AC, toilet, dan instalasi listrik gedung.');

        $this->rename('categories', 'Jaringan & Wi-Fi', 'Kerusakan IT & Jaringan',
            'Gangguan Wi-Fi, internet, komputer, dan perangkat IT kampus.');
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan nama lama agar taxonomy tidak mundur.
    }

    private function rename(string $table, string $from, string $to, string $description): void
    {
        if (DB::table($table)->where('name', $to)->exists()) {
            return;
        }

        DB::table($table)
            ->where('name', $from)
            ->update(['name' => $to, 'description' => $description]);
    }
};
