# TASKS

Daftar tugas/ceklist pengerjaan proyek **Campus Helpdesk System**. Sumber kanonik: `docs/04-TASKS.md`. Dokumen ini disalin/dirangkum ke root sesuai kebutuhan deliverable; perbarui kedua tempat hanya jika memang sengaja diselaraskan.

## Checklist Pengerjaan (urut)

- [x] 1. Setup: `composer create-project laravel/laravel helpdesk`, konfigurasi `.env` MySQL
- [x] 2. Install Breeze (Blade) + Tailwind, tambah kolom `role` & `service_unit_id` di users
- [x] 3. Migration + Model + relasi semua tabel (lihat `docs/02-DATABASE.md`)
- [x] 4. Seeder: 3 akun, 7 unit layanan, kategori, 10 laporan contoh (campur 3 jenis), 5 FAQ
- [x] 5. Middleware role + TicketPolicy (user/staff per unit/admin)
- [x] 6. Form laporan sisi user: jenis, unit, upload lampiran, generate ticket_number + tracking_code
- [x] 7. Pengaduan anonim + halaman Lacak Pengaduan publik
- [x] 8. Komentar (termasuk catatan internal) & timeline riwayat status
- [x] 9. Panel staff/admin: daftar, filter, ubah status, tanggapan resmi, assign, pindah unit
- [x] 10. Kelola unit layanan, kategori, FAQ, user (admin)
- [x] 11. Dashboard statistik per role
- [x] 12. Rating & feedback
- [x] 13. Laporan rekap (per unit/jenis/bulan, rata-rata waktu selesai & rating) + grafik
- [x] 14. Testing: aturan bisnis utama (otorisasi, anonim, status wajib isi, rating sekali)
- [x] 15. Rapikan UI, README, siapkan demo & presentasi

## Tindak Lanjut Hasil Audit (`docs/06-HASIL-AUDIT.md`)

- [x] P0-1. Kolom `version`, state machine, update atomik, dan konflik di panel web
- [x] P0-2. Audit trail lengkap/immutable + test konkurensi
- [x] P1-1. REST API JSON + Sanctum + `409` beserta data tiket terbaru
- [x] P1-2. Dokumentasi API (`docs/07-API.md`)
- [x] P2-1. SLA per prioritas + indikator tiket terlambat + halaman pemantauan
- [x] P2-2. Taksonomi eksplisit Gedung/IT (unit + kategori kerusakan)
- [x] P2-3. Istilah "Teknisi" pada antarmuka panel penanganan

## Catatan

- Perintah penting dan akun demo terdapat di `README.md`.
- Dokumen konteks lain: `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md` (root), serta folder `docs/`. 

