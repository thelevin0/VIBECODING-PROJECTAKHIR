<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\ServiceUnit;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Lima FAQ untuk halaman publik.
     */
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'Bagaimana cara melacak status pengaduan saya?',
                'answer' => 'Gunakan menu Lacak Pengaduan, lalu masukkan nomor tiket dan kode lacak yang diberikan saat laporan dibuat.',
                'unit' => null,
            ],
            [
                'question' => 'Bagaimana cara mengajukan perubahan KRS?',
                'answer' => 'Ajukan permintaan melalui laporan dengan unit Akademik dan kategori KRS & Registrasi, lengkapi judul serta deskripsi kendala.',
                'unit' => 'Akademik',
            ],
            [
                'question' => 'Wi-Fi kampus tidak tersambung, apa yang harus saya lakukan?',
                'answer' => 'Kirim laporan ke unit Sistem Informasi / IT dengan kategori Kerusakan IT & Jaringan, sertakan lokasi dan waktu kejadian. Untuk kerusakan fisik ruangan, pilih unit Gedung & Fasilitas dengan kategori Kerusakan Gedung & Fasilitas.',
                'unit' => 'Sistem Informasi / IT',
            ],
            [
                'question' => 'Berapa lama konfirmasi pembayaran UKT diproses?',
                'answer' => 'Konfirmasi pembayaran biasanya diproses maksimal 2 hari kerja setelah bukti pembayaran diterima unit Keuangan.',
                'unit' => 'Keuangan',
            ],
            [
                'question' => 'Bagaimana cara memperpanjang masa pinjaman buku?',
                'answer' => 'Perpanjangan dapat diminta lewat laporan ke unit Perpustakaan atau langsung melalui portal perpustakaan sebelum tanggal jatuh tempo.',
                'unit' => 'Perpustakaan',
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::firstOrCreate(
                ['question' => $faq['question']],
                [
                    'answer' => $faq['answer'],
                    'service_unit_id' => $faq['unit']
                        ? ServiceUnit::where('name', $faq['unit'])->firstOrFail()->id
                        : null,
                    'is_published' => true,
                ]
            );
        }
    }
}
