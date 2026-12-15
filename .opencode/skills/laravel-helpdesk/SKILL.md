---
name: Laravel Helpdesk
description: Pedoman menulis dan mengubah kode Laravel 11 pada proyek helpdesk — gunakan saat mengerjakan migration, model, controller, policy, service, Form Request, view Blade, REST API, atau test di repository ini.
---

# Laravel Helpdesk Coding Rules

Adaptasi dari kumpulan aturan Cursor [awesome-cursorrules](https://github.com/PatrickJS/awesome-cursorrules) (Laravel PHP 8.3, Laravel TALL Stack, Anti-Over-Engineering) untuk proyek ini. Sumber asli dan catatan adaptasi ada di `references/cursor-rules-sources.md`.

## Sebelum mengubah kode

1. Baca `AGENTS.md`, lalu `docs/01-PRD.md`, `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, dan `docs/04-TASKS.md` yang relevan.
2. Kerjakan sesuai urutan checklist di `docs/04-TASKS.md`; centang tugas yang selesai.
3. Jangan mengubah skema database di luar `docs/02-DATABASE.md` tanpa memperbarui dokumen itu.
4. Bila permintaan keluar dari spesifikasi (misalnya upgrade Laravel 12), tanya dulu sebelum bertindak.

## Invarian proyek yang tidak boleh dilanggar

- Role tetap `user`/`staff`/`admin`; di antarmuka, `staff` disebut **Teknisi**. Jangan ganti nilai role atau variabel `$staff`/`isStaff()` hanya karena mengubah label UI.
- Pelapor anonim: `user_id = null`, identitas tidak pernah ditampilkan ke teknisi atau halaman lacak. `tracking_code` hanya tampil sekali saat tiket dibuat.
- Catatan internal (`is_internal`) hanya untuk teknisi unit terkait/admin; jangan pernah tampil di detail user atau `/track`.
- Status mengikuti state machine `Ticket::TRANSITIONS`. Transisi ilegal ditolak; `resolved` wajib `official_response`, `rejected` wajib alasan.
- Setiap perubahan status/claim/assign/move memakai optimistic locking (`version`) dan ditulis lewat `TicketAuditService` dalam transaksi yang sama. Baris audit bersifat *append-only*.
- SLA dihitung otomatis dari prioritas lewat `SlaService` (`config/sla.php`); tiket aktif yang lewat `due_at` ditandai **Terlambat**.
- Teks antarmuka memakai Bahasa Indonesia; nama tabel/kolom/variabel memakai bahasa Inggris.
- Kredensial tidak boleh di-hardcode; gunakan `.env`.

## PHP & Laravel

- Ikuti PSR-12 dan konvensi Laravel: penamaan kelas PascalCase, method camelCase, file kelas sesuai nama kelas; gunakan *typed properties* dan fitur PHP 8.2+ yang sesuai.
- Letakkan validasi di Form Request, otorisasi di Policy/Gate, logika bisnis di Service, bukan di controller. Controller tetap tipis.
- Pakai Eloquent untuk operasi umum, query builder untuk query kompleks; *eager load* relasi dan pakai pagination untuk daftar besar. Simpan perubahan data penting di `DB::transaction`.
- Setiap perubahan skema lewat migration; data contoh lewat seeder. Jangan edit database langsung.
- REST API memakai Sanctum Bearer, `ApiRequest`/`ForceJsonResponse` agar error selalu JSON, dan JSON Resource. Kode HTTP yang dipakai: `401`, `403`, `404`, `409` (stale `version`, sertakan `latest_ticket`), `422`.
- Web dan API harus memanggil service yang sama agar aturan tidak berbeda.
- Tangani exception yang memang diharapkan (misalnya `StaleTicketException`, `IllegalTicketTransitionException`) dengan pesan Bahasa Indonesia yang jelas.

## Frontend: Blade + Alpine.js + Tailwind

- Proyek ini **tidak memakai Livewire**. Bagian Livewire dari aturan TALL asli tidak berlaku; pakai Blade + Alpine.js untuk interaksi kecil (misalnya field tanggapan dinamis).
- Simpan logika Alpine dekat dengan markup yang dikendalikannya (`x-data`, `x-show`, `x-model`), dan jangan taruh logika bisnis di view.
- Pakai komponen Blade yang sudah ada (`x-card`, `x-badge`, `x-select`, `x-input`, dll.) sebelum membuat komponen baru.
- Tailwind: utility classes, layout responsif (`sm:`, `lg:`), tabel dibungkus `overflow-x-auto`; gunakan `src/` dan Vite untuk aset, bukan CDN baru tanpa perlu.
- Gunakan warna/status badge yang sudah konsisten; hindari menambah pustaka UI baru.

## Testing

- Test fitur memakai PHPUnit + SQLite `:memory:` (`phpunit.xml`); jangan mengubahnya ke MySQL.
- Setiap fitur baru harus punya test: otorisasi, validasi, aturan bisnis, dan konflik versi bila relevan.
- Jalankan `php artisan test` setelah tiap perubahan dan pastikan tidak ada regresi.

## Disiplin perubahan

- Ubah hanya yang diminta. Solusi paling sederhana lebih dulu; bila ragu, tanya.
- Jangan menambah abstraksi, dependency, atau penanganan error untuk skenario yang tidak mungkin terjadi.
- Jangan menulis ulang seluruh file untuk perubahan kecil; gunakan edit terarah.
- Sebelum selesai, periksa kembali: hanya file yang diminta yang berubah, tes lulus, dan dokumentasi terkait (`docs/`, `README.md`) diperbarui bila perilaku berubah.
