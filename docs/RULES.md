# RULES

Dokumen ini merangkum **standar kode**, **aturan transaksi/ACID**, dan **konvensi penamaan** untuk proyek **Campus Helpdesk System**. Bersumber dari `AGENTS.md`, `docs/*`, dan pola implementasi di kode.

## 1. Aturan Kerja Umum (dari `AGENTS.md`)

- Baca `docs/01-PRD.md`, `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md` sebelum mengubah kode yang berkaitan dengan domain tersebut.
- Pekerjaan fitur mengikuti urutan/checklist di `docs/04-TASKS.md` (dan pembaruan status dilakukan di sana bila relevan).
- **Jangan** mengubah skema database di luar apa yang tercatat di `docs/02-DATABASE.md` tanpa memperbarui dokumen tersebut.
- Gunakan **migration**, **seeder**, **Form Request** untuk validasi, dan **Policy** untuk otorisasi.
- **Nama tabel/kolom/variabel** memakai **bahasa Inggris**; **teks antarmuka** (UI) memakai **Bahasa Indonesia**.
- Jangan hardcode kredensial; gunakan `.env`.
- Setelah fitur berarti, jalankan `php artisan test` dan jelaskan perubahan secara singkat (praktik yang dianjurkan).
- Pelapor anonim: identitas tidak boleh ditampilkan ke staf; catatan internal tidak boleh bocor ke pelapor/halaman lacak.
- Kode dibuat sederhana dan mudah dijelaskan (konteks tugas kuliah/presentasi).

## 2. Standar Kode (konvensi yang diterapkan)

- **Framework:** Laravel 11 (PHP 8.2+), gaya Laravel standar (PSR-4 autoload sesuai `composer.json`).
- **Validasi:** gunakan **Form Request** (`app/Http/Requests/*`) untuk input HTTP, bukan validasi inline panjang di controller bila memungkinkan.
- **Otorisasi:** gunakan **Policy** (`app/Policies/*`) dan middleware peran (`RoleMiddleware`) sesuai kebutuhan route.
- **Logika bisnis:** taruh aturan yang kompleks/terbagi di **Service** (`app/Services/*`) agar controller ramping (contoh: pembuatan tiket, transisi status, manajemen tiket, audit, SLA).
- **Model:** Eloquent di `app/Models/*` dengan relasi eksplisit; hindari logika bisnis berat yang sebaiknya di service kecuali akses/relasi sederhana.
- **Tampilan:** Blade di `resources/views/*`, Tailwind CSS; Alpine.js digunakan seperlunya untuk interaksi kecil di UI.
- **Bahasa kode vs UI:** identifier/DB/langkah teknis dalam bahasa Inggris; pesan dan label yang ditampilkan ke pengguna dalam **Bahasa Indonesia** (kecuali istilah teknis yang sudah baku).
- **File upload/lampiran:** ikuti validasi yang ada (tipe/ukuran) dan jangan menyimpan kredensial atau path sensitif di repo.

## 3. Aturan Transaksi ACID dan Konsistensi Data

- Operasi yang mengubah beberapa tabel atau harus atomik (mis. perubahan status tiket bersamaan dengan pencatatan histori, atau alur pembuatan tiket yang melibatkan beberapa langkah) harus dijalankan dalam **transaksi database** yang sesuai (`DB::transaction` / pola Eloquent terkait) di lapisan service/controller yang sudah ada, agar **atomicity** terjaga.
- **Optimistic locking** pada `tickets.version`: pembaruan bersyarat menggunakan pola `UPDATE ... WHERE id = ? AND version = ?` dan memeriksa **affected rows**; jika gagal karena versi tidak cocok, perlakukan sebagai **konflik** (jangan menimpa diam-diam).
- **Audit trail** (`ticket_histories`) ditulis sebagai bagian dari alur perubahan yang relevan sesuai implementasi; histori tidak boleh diubah/dihapus melalui aplikasi (append-only oleh desain aplikasi).
- Hindari kondisi race pada alur “siapa yang menang” untuk perubahan status/penugasan dengan selalu mengandalkan mekanisme versi + update kondisional dan penanganan konflik yang sudah ditentukan.

## 4. Konvensi Penamaan (praktik proyek)

- **Tabel dan kolom database:** bahasa Inggris, mengikuti konvensi Laravel (`snake_case`).
- **Migration/Seeder/Factory:** nama file mengikuti konvensi Laravel; isi seeder konsisten dengan dokumentasi dan akun demo yang tercantum di README bila ada.
- **Model:** PascalCase singular (`Ticket`, `ServiceUnit`, `TicketHistory`).
- **Controller:** PascalCase dengan sufiks `Controller` (`TicketController`, `Admin\TicketController`).
- **Form Request:** PascalCase deskriptif (`UpdateTicketStatusRequest`, `StoreTicketRequest`).
- **Policy:** PascalCase + `Policy` (`TicketPolicy`).
- **Service:** PascalCase + `Service` di namespace `App\Services` (`TicketStatusTransitionService`, dll.).
- **Route name:** mengikuti pola yang ada di `routes/web.php` / `routes/api.php` (konsisten dengan `route()` di Blade/controller).
- **Nilai enum/status/type:** gunakan konstanta/definisi di model terkait (`Ticket::STATUSES`, `Ticket::TYPES`, dll.) sebagai sumber kebenaran di aplikasi.

## 5. Pengujian

- Jalankan `php artisan test` untuk verifikasi. Tes fitur berada di `tests/Feature/*` dan unit di `tests/Unit/*` sesuai struktur proyek.
- Perubahan pada aturan bisnis, otorisasi, status, SLA, atau konkurensi sebaiknya disertai atau diverifikasi dengan tes yang relevan.

## 6. Keamanan dan Konfigurasi

- Tidak ada rahasia di repository; semua rahasia/konfigurasi lingkungan melalui `.env`.
- Jangan menurunkan perlindungan CSRF pada route web yang memerlukannya tanpa alasan kuat dan review.
- Validasi tipe dan ukuran file upload sesuai aturan yang sudah ditetapkan. 

