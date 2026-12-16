# AGENTS.md — Helpdesk & Pengaduan Layanan

## Konteks Proyek
Tugas kuliah (Tugas 4): aplikasi web **Helpdesk dan Pengaduan Layanan**.
Pembuat: Muhammad Raihan (absen 19).
Pengguna dapat mengirim laporan (pengaduan / permintaan bantuan / saran), termasuk anonim.
Petugas per unit layanan menanganinya dan memberi tanggapan resmi; admin mengelola sistem dan melihat rekap.

## Tech Stack (ubah bila dosen menentukan lain)
- Backend: Laravel 11 (PHP 8.2+)
- Database: MySQL (via XAMPP/Laragon)
- Frontend: Blade + Tailwind CSS (+ Alpine.js bila perlu)
- Auth: Laravel Breeze
- Testing: PHPUnit / Pest

## Aturan Kerja untuk AI
1. Baca `docs/01-PRD.md`, `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md` sebelum membuat kode.
2. Kerjakan sesuai urutan di `docs/04-TASKS.md`; centang tugas yang selesai.
3. Jangan mengubah skema database di luar `docs/02-DATABASE.md` tanpa memperbarui dokumen itu.
4. Gunakan migration, seeder, Form Request untuk validasi, dan Policy untuk otorisasi.
5. Nama tabel/kolom/variabel memakai bahasa Inggris; teks antarmuka memakai Bahasa Indonesia.
6. Jangan hardcode kredensial; gunakan `.env`.
7. Setelah tiap fitur, jalankan `php artisan test` dan jelaskan singkat apa yang diubah.
8. Pelapor anonim: jangan pernah menampilkan identitas ke staff; catatan internal tidak boleh bocor ke pelapor/halaman lacak.
9. Kode sederhana dan mudah dijelaskan (ini tugas kuliah, perlu dipresentasikan).

## Perintah Penting
- `php artisan serve` — jalankan server
- `php artisan migrate:fresh --seed` — reset database + data contoh
- `npm run dev` — compile aset
- `php artisan test` — jalankan tes

## Akun Seeder
- admin@example.com / password (role: admin)
- petugas@example.com / password (role: staff)
- user@example.com / password (role: user)
