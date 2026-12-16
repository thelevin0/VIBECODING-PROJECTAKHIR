# ARCHITECTURE

Dokumen ini menjelaskan arsitektur aplikasi **Campus Helpdesk System** berdasarkan `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, `docs/05-PRESENTASI.md`, `docs/07-API.md`, dan struktur kode.

## 1. Gambaran Umum (3-Tier)

Secara konseptual aplikasi mengikuti pemisahan **tiga lapis**:

1. **Presentation / Client**
   - **Klien Web (utama):** aplikasi web yang dirender server menggunakan **Blade (Laravel)**, Tailwind CSS, Alpine.js, dan aset yang dibangun dengan Vite. Halaman diakses melalui browser; interaksi form dilakukan dengan **HTTP request ke route web** yang ditangani **controller Laravel** (bukan dengan memanggil REST API dari JavaScript sebagai jalur utama).
   - **Klien API (opsional/terpisah):** klien eksternal dapat menggunakan **REST API JSON** (Sanctum, base `/api`) seperti yang didokumentasikan di `docs/07-API.md`. Jalur ini **tidak** dipakai oleh tampilan Blade bawaan aplikasi.

2. **Application (Business Logic)**
   - **Routing:** `routes/web.php` (web + sesi/Breeze), `routes/api.php` (API JSON, Sanctum), middleware peran (`RoleMiddleware`), serta request terautentikasi.
   - **HTTP layer:** controller di `app/Http/Controllers/*` dan `app/Http/Controllers/Api/*`, **Form Request** untuk validasi, **Policy** (`app/Policies/TicketPolicy.php`, dsb.) untuk otorisasi.
   - **Domain/services:** logika bisnis di `app/Services/*` (mis. pembuatan tiket, transisi status, manajemen assign/move/claim, audit, SLA, generator nomor tiket). State machine status tiket dan aturan konflik diimplementasikan di lapisan service/controller yang sesuai.
   - **Autentikasi:** sesi + Breeze untuk web; token **Laravel Sanctum** untuk API.

3. **Data**
   - **Database relasional** (MySQL/MariaDB di lingkungan pengembangan) melalui **Eloquent ORM** dan migrasi Laravel.
   - Tabel utama meliputi `users`, `service_units`, `categories`, `tickets`, `ticket_comments`, `ticket_attachments`, `ticket_histories`, `faqs`, serta tabel bawaan Laravel/Sanctum sesuai migrasi.

> **Penting (sesuai permintaan dokumentasi):** klien web memakai **Blade lewat controller**, **bukan** memanggil REST API. REST API tersedia sebagai antarmuka terpisah untuk integrasi/klien lain.

## 2. Komponen Utama (peta kode)

- `app/Models/*`: model Eloquent dan relasi (`Ticket`, `User`, `ServiceUnit`, `Category`, `TicketComment`, `TicketAttachment`, `TicketHistory`, `Faq`, dll.).
- `app/Http/Controllers/*`: alur web (tiket user, admin/staf panel, FAQ, track, laporan anonim, dll.).
- `app/Http/Controllers/Api/*`: endpoint JSON (auth token, tiket, histori, komentar sesuai implementasi).
- `app/Services/*`: transisi status (`TicketStatusTransitionService`), manajemen (`TicketManagementService`), audit (`TicketAuditService`), SLA (`SlaService`), pembuatan tiket, nomor tiket.
- `app/Policies/*`: aturan akses (mis. `TicketPolicy`).
- `resources/views/*`: tampilan Blade (layout, tiket, admin, track, FAQ).
- `database/migrations/*`, `database/seeders/*`: skema dan data contoh.

## 3. ERD (deskripsi tekstual, dari `docs/02-DATABASE.md`)

Relasi inti (ringkas):

- **ServiceUnit** 1—N **User** (staf, `service_unit_id` nullable), 1—N **Ticket**, 1—N **Faq** (opsional).
- **User** 1—N **Ticket** sebagai pelapor (`user_id` nullable untuk anonim); 1—N **Ticket** sebagai penugasan (`assigned_to`).
- **Category** 1—N **Ticket**.
- **Ticket** 1—N **TicketComment**, 1—N **TicketAttachment**, 1—N **TicketHistory**.

Entitas utama (field penting, sesuai migrasi/model saat ini):

- **users:** `role` (`user|staff|admin`), `service_unit_id` (untuk staf), standar Breeze (`email_verified_at`, `password`, `remember_token`, dll.), dan dukungan token API Sanctum melalui trait pada model.
- **tickets:** `ticket_number` (unik), `tracking_code` (unik), `type`, `user_id` nullable + `is_anonymous`, data pelapor opsional, `service_unit_id`, `category_id` nullable, `assigned_to` nullable, `status`, **`version`** (optimistic locking), `official_response`, waktu (`responded_at`, `resolved_at`, `due_at`, `incident_date`), rating/feedback, timestamps.
- **ticket_histories:** mencatat aksi/perubahan dengan jejak pelaku dan metadata (termasuk `version`, IP bila diimplementasikan) sesuai migrasi; ditulis sebagai **append-only** oleh service audit.
- **ticket_comments:** termasuk `is_internal` (catatan internal tidak boleh terlihat pelapor/halaman lacak).
- **ticket_attachments:** lampiran terkait tiket/komentar sesuai skema.

Catatan: tabel autentikasi/session/cache/job dan `personal_access_tokens` (Sanctum) mengikuti standar Laravel/migrasi yang ada.

## 4. Aliran Data (contoh)

### 4.1 Klien Web — pembuatan laporan (user/login)

1. Pengguna membuka halaman form (route web) → **controller** menyiapkan data (unit, kategori, dll.) dan merender **Blade**.
2. Submit form (POST) → **Form Request** memvalidasi → controller memanggil **service** (mis. pembuatan tiket, generate nomor/kode lacak, simpan lampiran bila ada) → data ditulis ke **MySQL** (transaksi bila diperlukan) → redirect/halaman sukses (Blade).

### 4.2 Klien Web — ubah status (staf/admin, panel)

1. Halaman detail/panel dimuat controller (dengan policy) → Blade menampilkan form/status dan **`version`** saat ini.
2. Submit → `UpdateTicketStatusRequest` memvalidasi (termasuk aturan state machine yang diterapkan) → controller memanggil **`TicketStatusTransitionService`** → service melakukan update **kondisional** berdasarkan `version`, mencatat histori melalui **`TicketAuditService`** dalam alur transaksi yang sesuai → hasil sukses atau **konflik versi** ditangani controller (pesan ke user, muat data terbaru).

### 4.3 Pelacakan publik

1. `GET /track` menampilkan form (Blade).
2. `POST /track` memvalidasi input → controller mencari tiket berdasarkan nomor + kode lacak → merender hasil (tanpa catatan internal, tanpa identitas pelapor anonim ke publik sesuai aturan).

### 4.4 REST API (opsional)

1. Klien memperoleh token via `POST /api/login` (Sanctum).
2. Request ke `/api/*` dengan `Authorization: Bearer ...` → middleware `auth:sanctum` + policy/controller → response **JSON**. Konflik versi mengembalikan **409** dengan payload yang menyertakan data tiket terbaru sesuai dokumentasi API.

## 5. Alur Optimistic Locking (ringkas)

- Setiap perubahan yang sensitif terhadap konkurensi (mis. perubahan status, assign, move, claim sesuai implementasi) mengharuskan **`version`** dikirim klien.
- Server membandingkan `version` yang dikirim dengan nilai di database dan melakukan **update atomik bersyarat** (contoh pola):  
  `UPDATE tickets SET ..., version = version + 1 WHERE id = ? AND version = ?`  
  lalu memeriksa jumlah baris terpengaruh.
- Jika baris terpengaruh **0** → versi kadaluarsa → **konflik** (web: pesan + reload konteks terbaru; API: **409** + data tiket terbaru).
- Audit (histori) ditulis sejalan dengan perubahan yang berhasil sesuai rancangan service (satu alur transaksi/logis yang konsisten di kode).

## 6. Keamanan dan Otorisasi (ringkas)

- CSRF untuk form web (mekanisme Laravel standar).
- **Policy** membatasi akses tiket/aksi (pelapor hanya miliknya; staf hanya unitnya; admin lebih luas).
- Password di-hash; kredensial tidak di-hardcode (gunakan `.env`).
- Catatan internal (`is_internal`) tidak diekspos ke pelapor maupun halaman lacak publik.

## 7. Diagram (opsional)

Jika diperlukan diagram visual (alur request, ERD gambar), dapat ditambahkan sebagai file terpisah di `docs/` dan dirujuk dari sini; isi dokumen ini adalah deskripsi tekstual yang selaras dengan kode dan dokumen pendukung yang ada. 

