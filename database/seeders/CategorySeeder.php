<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori contoh yang dipakai laporan.
     */
    public function run(): void
    {
        $categories = [
            'Kendala Login' => 'Gagal login ke SIAKAD atau email kampus.',
            'KRS & Registrasi' => 'Pengisian KRS dan registrasi ulang mahasiswa.',
            'Peminjaman Buku' => 'Peminjaman, pengembalian, dan perpanjangan buku.',
            'Pembayaran' => 'Tagihan UKT dan konfirmasi pembayaran.',
            'Kerusakan Gedung & Fasilitas' => 'Kerusakan meja, kursi, proyektor, AC, toilet, dan instalasi listrik gedung.',
            'Kerusakan IT & Jaringan' => 'Gangguan Wi-Fi, internet, komputer, dan perangkat IT kampus.',
            'Lainnya' => 'Kategori umum untuk laporan lainnya.',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
