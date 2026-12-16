# Helpdesk & Pengaduan Layanan

Aplikasi web satu pintu untuk mengirim **pengaduan**, **permintaan bantuan**, dan **saran** layanan kampus, lalu memantau penanganannya sampai ada tanggapan resmi dari unit terkait. Pelapor boleh mengirim secara anonim dan melacak status hanya dengan **nomor tiket + kode lacak**.

Tugas 4 — Muhammad Raihan (absen 19).

## Fitur Utama

| Peran | Fitur |
|---|---|
| Guest | Landing page, FAQ publik, kirim pengaduan anonim, lacak status + timeline (tanpa catatan internal) |
| User | Register/login, buat laporan + lampiran (**hanya role `user`**), lihat laporan sendiri, komentar, rating & feedback setelah `resolved` |
| Staff (Teknisi) | Panel penanganan unitnya, filter & pencarian, ubah status, tanggapan resmi, catatan internal (**tidak bisa membuat laporan**) |
| Admin | Semua akses teknisi + assign teknisi, pindah unit, CRUD unit/kategori/FAQ/pengguna, dashboard & laporan rekap (**tidak bisa membuat laporan**) |

Ringkasan aturan bisnis:
- Pembuatan laporan (web `POST /tickets` maupun API `POST /api/tickets`) hanya untuk role `user`; staff dan admin mendapat `403`, guest `401`.
- Nomor tiket `HD-YYYYMMDD-0001` dan `tracking_code` 8 karakter acak (ditampilkan **satu kali** saat submit anonim).
- Anonim → `user_id = null`; identitas tidak pernah ditampilkan ke staff/publik.
- Alur status: `open → in_progress → resolved → closed` (atau `rejected` dengan alasan).
- `resolved` wajib `official_response`; `rejected` wajib alasan; setiap perubahan status tercatat di `ticket_histories`.
- **Catatan internal** hanya untuk staff unit terkait/admin, tidak bocor ke pelapor maupun halaman lacak.
- Rating 1–5 + feedback hanya sekali, hanya oleh pelapor, hanya saat `resolved`.
- Laporan `closed` tidak bisa dibalas lagi.
- **Optimistic locking:** setiap update tiket mengirim `version` terakhir; bila sudah kadaluarsa, web menampilkan pesan konflik dan API membalas `409` + data terbaru. Hanya penulis pertama yang menang.
- **SLA:** `due_at` dihitung otomatis (urgent 4 jam, high 8 jam, medium 24 jam, low 72 jam); tiket aktif yang lewat batas ditandai **Terlambat** dan dipantau lewat menu **Pemantauan SLA**.
- **Taksonomi Gedung/IT:** unit `Gedung & Fasilitas` dan `Sistem Informasi / IT` dengan kategori kerusakan eksplisit `Kerusakan Gedung & Fasilitas` dan `Kerusakan IT & Jaringan`.

## Teknologi

- PHP 8.2+, **Laravel 11**, Laravel Breeze (Blade), **Laravel Sanctum** (token REST API)
- **MySQL/MariaDB** (XAMPP), collation `utf8mb4_unicode_ci`
- Tailwind CSS + Alpine.js, Vite
- Chart.js (CDN) untuk grafik rekap
- PHPUnit/SQLite `:memory:` untuk testing

Dokumen pendukung: `docs/01-PRD.md`, `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, `docs/04-TASKS.md`, `docs/05-PRESENTASI.md`, `docs/06-HASIL-AUDIT.md`, dan `docs/07-API.md`.

## Cara Instalasi

Pastikan PHP, Composer, Node.js, dan MySQL/MariaDB (XAMPP) sudah tersedia.

```powershell
# 1. Install dependensi PHP dan JS
composer install
npm install

# 2. Siapkan environment
cp .env.example .env
php artisan key:generate
```

Edit `.env` dan sesuaikan koneksi database XAMPP:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=
DB_COLLATION=utf8mb4_unicode_ci
```

Buat database `helpdesk` di phpMyAdmin, lalu:

```powershell
# 3. Siapkan storage dan isi database
php artisan storage:link
php artisan migrate:fresh --seed

# 4. Build aset frontend
npm run build

# 5. Jalankan aplikasi
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Untuk reset data demo kapan saja:

```powershell
php artisan migrate:fresh --seed
```

> Password akun contoh diambil dari `SEED_PASSWORD` di `.env` (default: `password`). Jangan menaruh kredensial produksi di kode.

## Akun Demo

| Email | Password | Role | Keterangan |
|---|---|---|---|
| `admin@example.com` | `password` | admin | Akses penuh + rekap |
| `petugas@example.com` | `password` | staff | Teknisi unit **Sistem Informasi / IT** |
| `user@example.com` | `password` | user | Pelapor biasa |

## Rute Penting

| Rute | Keterangan |
|---|---|
| `/` | Landing page |
| `/faq` | FAQ publik (hanya yang dipublikasikan) |
| `/report/anonymous`, `/report/anonymous/success` | Form & konfirmasi anonim |
| `/track` | Lacak pengaduan (nomor tiket + kode lacak) |
| `/dashboard`, `/tickets` | Ringkasan & daftar laporan sendiri |
| `/admin/tickets` | Panel penanganan (staff/admin) |
| `/admin/sla` | Pemantauan SLA: terlambat & akan jatuh tempo (staff/admin) |
| `/admin/reports` | Rekap + grafik (admin saja) |
| `/admin/service-units`, `/admin/categories`, `/admin/faqs`, `/admin/users` | Kelola data master (admin saja) |

## REST API (ringkas)

Base URL: `http://127.0.0.1:8000/api`. Login untuk mendapat token, lalu kirim header `Authorization: Bearer <token>` pada endpoint terlindung.

```powershell
curl -X POST http://127.0.0.1:8000/api/login `
  -H "Accept: application/json" -H "Content-Type: application/json" `
  -d '{"email":"petugas@example.com","password":"password"}'
```

Endpoint utama: `GET/POST /api/tickets`, `GET /api/tickets/{id}`, `PATCH /api/tickets/{id}/status`, `POST /api/tickets/{id}/claim`, `PATCH /api/tickets/{id}/assign`, `PATCH /api/tickets/{id}/move`, `POST /api/tickets/{id}/comments`, `GET /api/tickets/{id}/histories`, `GET /api/me`, dan `POST /api/logout`.

Daftar lengkap field, contoh request/response, state machine, dan tabel kode HTTP ada di **`docs/07-API.md`**. Jalankan `php artisan migrate` sekali untuk membuat tabel `personal_access_tokens` Sanctum.

## Testing

```powershell
php artisan test
```

Tes memanggil `$this->withoutVite()` di `setUp()` sehingga tidak membutuhkan build Vite (`npm run build`) maupun folder `public/build`.

Tes mencakup otorisasi per role, isolasi unit staff, anonimitas, validasi status wajib `official_response`/alasan, kerahasiaan catatan internal, sekali rating, larangan balas tiket `closed`, state machine, audit *append-only*, konkurensi optimistic locking, REST API (termasuk `401/403/404/409/422`), SLA, dan taksonomi Gedung/IT. Total 135 tes / 707 assertion.

