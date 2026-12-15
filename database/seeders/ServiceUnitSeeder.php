<?php

namespace Database\Seeders;

use App\Models\ServiceUnit;
use Illuminate\Database\Seeder;

class ServiceUnitSeeder extends Seeder
{
    /**
     * Data 7 unit layanan sesuai docs/01-PRD.md.
     */
    public function run(): void
    {
        $units = [
            'Akademik' => 'Layanan akademik, KRS, dan registrasi mahasiswa.',
            'Perpustakaan' => 'Peminjaman buku, akses jurnal, dan fasilitas perpustakaan.',
            'Keuangan' => 'Pembayaran UKT, tagihan, dan penggantian biaya.',
            'Gedung & Fasilitas' => 'Kerusakan fasilitas gedung: ruang kelas, toilet, listrik, AC, dan kebersihan.',
            'Sistem Informasi / IT' => 'SIAKAD, email kampus, Wi-Fi, dan kerusakan perangkat IT/jaringan.',
            'Kemahasiswaan' => 'Organisasi mahasiswa, beasiswa, dan kegiatan kemahasiswaan.',
            'Lainnya' => 'Layanan yang tidak termasuk dalam unit di atas.',
        ];

        foreach ($units as $name => $description) {
            ServiceUnit::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
