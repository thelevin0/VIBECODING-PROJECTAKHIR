# Skema Database

## users
id, name, email (unique), password, role ENUM('user','staff','admin') default 'user',
service_unit_id (FK service_units, nullable; untuk staff), phone (nullable), timestamps

## service_units
id, name, description (nullable), timestamps

## categories
id, name, description (nullable), timestamps

## tickets
id, ticket_number (unique), tracking_code (unique, 8 karakter acak),
type ENUM('complaint','help_request','suggestion') default 'complaint',
user_id (FK users, nullable → null bila anonim), is_anonymous BOOLEAN default false,
reporter_name (nullable), reporter_email (nullable)  -- opsional untuk anonim yang ingin dihubungi
service_unit_id (FK service_units), category_id (FK categories, nullable),
assigned_to (FK users, nullable),
title, description (text), incident_date (date, nullable),
priority ENUM('low','medium','high','urgent') default 'medium',
status ENUM('open','in_progress','resolved','closed','rejected') default 'open',
version UNSIGNED INT default 1 (optimistic locking; naik tiap perubahan status/claim/assign/move),
official_response (text, nullable), responded_at (nullable),
rating TINYINT nullable (1-5), feedback TEXT nullable,
resolved_at (nullable), due_at (nullable; SLA otomatis per prioritas: urgent 4 jam, high 8 jam, medium 24 jam, low 72 jam), timestamps

## ticket_comments
id, ticket_id (FK), user_id (FK), body (text), is_internal BOOLEAN default false, timestamps

## ticket_attachments
id, ticket_id (FK), comment_id (FK nullable), file_path, original_name, mime_type, size, timestamps

## ticket_histories
id, ticket_id (FK, RESTRICT saat hapus tiket — histori tidak ikut terhapus),
user_id (FK nullable), actor_name (nullable; salinan nama pelaku),
action ENUM-ish string('created','status_changed','assigned','claimed','moved') default 'status_changed',
from_status (nullable), to_status, version (unsigned int, nullable untuk data lama),
note (nullable), ip_address (nullable, varchar 45), timestamps

Catatan: baris audit bersifat append-only. `App\Models\TicketHistory` menolak
`update()`/`delete()` lewat event model maupun query builder Eloquent, dan seluruh
penulisan lewat `App\Services\TicketAuditService`. Di MySQL, migrasi
`2026_12_16_000001_add_immutability_triggers_to_ticket_histories.php` memasang
trigger `ticket_histories_before_update` dan `ticket_histories_before_delete`
yang melempar `SIGNAL SQLSTATE '45000'`, sehingga UPDATE/DELETE langsung lewat
SQL pun ditolak. Trigger dilewati pada driver non-MySQL (SQLite dipakai tes).

## faqs
id, question, answer (text), service_unit_id (FK nullable), is_published BOOLEAN default true, timestamps

## Relasi
- ServiceUnit 1—N User (staff), 1—N Ticket, 1—N Faq
- User 1—N Ticket (pelapor); User 1—N Ticket (assigned_to)
- Category 1—N Ticket
- Ticket 1—N Comment, Attachment, History

## Catatan implementasi (langkah 1-3)
- Tabel bawaan Laravel/Breeze tetap dipakai untuk autentikasi: `password_reset_tokens`,
  `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `migrations`.
- Tabel `personal_access_tokens` ditambahkan oleh Laravel Sanctum (migrasi
  `2026_11_19_205343_create_personal_access_tokens_table.php`) untuk autentikasi REST API.
  Model `User` memakai trait `HasApiTokens`; login API membuat token Bearer, logout mencabutnya.
- `users` juga memiliki `email_verified_at` dan `remember_token` (standar Breeze) di samping
  kolom yang tercantum di atas.
- Koneksi MySQL memakai collation `utf8mb4_unicode_ci` agar kompatibel dengan MariaDB 10.4
  bawaan XAMPP (diset lewat `DB_COLLATION` di `.env`).
- Taksonomi kerusakan memakai unit `Gedung & Fasilitas` dan `Sistem Informasi / IT`, dengan
  kategori `Kerusakan Gedung & Fasilitas` dan `Kerusakan IT & Jaringan`. Migrasi
  `2026_11_20_000002_rename_facility_taxonomy.php` merename nama lama pada database yang sudah ada
  (jumlah unit tetap 7).
- `ticket_histories.from_status` dan `to_status` memakai enum status yang sama dengan `tickets.status`.
