# Laporan Re-Audit V2 - Tema 4: Campus Helpdesk System

**Tanggal re-audit:** 2025-12-15
**Acuan:** Ketentuan Final Project "Vibe Coding: Orchestrating the Future" (Tema 4: Campus Helpdesk System) dan `docs/00-KETENTUAN-TUGAS.md`
**Baseline audit lama:** `docs/06-HASIL-AUDIT.md` (tertanggal 19 November 2026; snapshot sebelum perbaikan + catatan tindak lanjut 19 November 2026)
**Mode:** Baca, uji, laporkan. **Tidak ada kode aplikasi yang diubah.** Skrip uji baru disimpan di `audit-tests/`.

## 1. Ringkasan Eksekutif

### Baseline (audit lama `docs/06-HASIL-AUDIT.md`)

| Status | Jumlah | Poin |
|---|---:|---|
| Sesuai | 1 | 5 |
| Sebagian | 4 | 1, 2, 3, 8 |
| Belum | 5 | 4, 6, 7, 9, 10 |

Verdict lama (snapshot sebelum perbaikan): **BELUM LAYAK** - inti Hard Problem (poin 6-9) belum terpenuhi.

Catatan tindak lanjut pada dokumen lama menyatakan semua poin 1-10 sudah diperbaiki dan verifikasi terakhir `php artisan test` = 132 tes, 702 assertion, lulus.

### Hasil Re-Audit (kode aktual sekarang)

| Area | Status |
|---|---|
| Skenario bisnis Gedung/IT | [OK] Sesuai |
| State machine tiket | [OK] Sesuai |
| SLA (`due_at`, overdue, monitoring) | [OK] Sesuai |
| REST API + Sanctum + kode HTTP | [OK] Sesuai (dengan catatan temuan medium) |
| Klien Pelapor & Teknisi (web) + pemisahan hak akses | [OK] Sesuai |
| Optimistic locking (`version`) | [OK] Sesuai |
| Atomic conditional update + 409 | [OK] Sesuai |
| Audit trail atomik & immutable | [OK] Sesuai |
| Test konkurensi (PHPUnit + stress test nyata) | [OK] Sesuai |
| Dokumentasi API | [OK] Sesuai |
| Dokumen konteks root (`REQUIREMENTS/ARCHITECTURE/RULES/TASKS.md`) | [X] Tidak lengkap (TIDAK DITEMUKAN di root) |

**Skor kepatuhan ketentuan teknis inti (10 poin audit): 10/10 Sesuai.**
**Skor kelengkapan deliverable/dokumen konteks root: 1/4 dokumen wajib root ditemukan** (hanya `README.md`; `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md`, `TASKS.md` TIDAK DITEMUKAN di root. Padanan ada di `docs/`).

### Verdict

**LAYAK DIKUMPULKAN / LAYAK DIDEMOKAN** untuk aspek fungsional Hard Problem (race condition, atomic audit, 409, state machine, SLA, API).

**Dengan catatan:** repo belum memenuhi secara literal persyaratan "Dokumen konteks di root: REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md" (file-file ini tidak ada di root; padanan kontennya ada di `docs/`). Ada 2 temuan Medium yang sebaiknya disebut saat demo (edge case no-op versi basi, dan throttling login API).

Bukti verifikasi:
- `php artisan test` (2025-12-15): **132 tests, 702 assertions, 0 failures** (131 deprecated karena `PDO::MYSQL_ATTR_SSL_CA` di PHP 8.5, 1 passed bersih). Ringkasan akhir: `Tests: 131 deprecated, 1 passed (702 assertions) Duration: 11.32s`.
- Stress test paralel nyata: `php audit-tests/concurrency_stress_test.php` dan `php audit-tests/concurrency_stress_test2.php` (hasil dicatat di bagian 5).

## 2. Tabel Perbandingan Temuan Lama (Baseline `docs/06-HASIL-AUDIT.md`)

| # | Temuan lama (snapshot) | Status sekarang | Bukti verifikasi |
|---|---|---|---|
| 1 | Kategori/kerusakan Gedung & IT hanya tersirat (Sebagian) | **SUDAH DIPERBAIKI** | `database/seeders/ServiceUnitSeeder.php:19-20` berisi `Gedung & Fasilitas` dan `Sistem Informasi / IT`. `database/seeders/CategorySeeder.php:20-21` berisi `Kerusakan Gedung & Fasilitas` dan `Kerusakan IT & Jaringan`. Migrasi rename ada: `database/migrations/2026_11_20_000002_rename_facility_taxonomy.php:16-25`. Tes: `tests/Feature/SeederTest.php:64-80` lulus. |
| 2 | State machine tidak ada; `open -> resolved` diterima (Sebagian) | **SUDAH DIPERBAIKI** | `app/Models/Ticket.php:23-29` mendefinisikan `TRANSITIONS` (open->in_progress/rejected, in_progress->resolved/rejected, resolved->closed, closed/rejected terminal). `app/Services/TicketStatusTransitionService.php:42-44,125-135` menolak transisi ilegal. `app/Http/Requests/UpdateTicketStatusRequest.php:23-31` membatasi status ke transisi yang diizinkan + status saat ini. Tes: `tests/Feature/AdminTicketTest.php:177-221` menolak `open->resolved`, `resolved->open`, `closed->in_progress`, `rejected->in_progress` dan memastikan tidak ada histori. |
| 3 | SLA tidak diterapkan (`due_at` null, tidak ada indikator/monitoring) (Sebagian) | **SUDAH DIPERBAIKI** | `config/sla.php:9-19` batas jam per prioritas (low 72, medium 24, high 8, urgent 4) dan `soon_hours 24`. `app/Services/SlaService.php:12-27` menghitung `dueAt()`. `app/Services/TicketCreationService.php:44-47` mengisi `due_at` otomatis saat buat tiket. `app/Models/Ticket.php:129-151` punya `isOverdue()`, `scopeOverdue()`, `scopeDueSoon()`. `app/Http/Controllers/Admin/SlaController.php:19-45` + `routes/web.php:54` menyediakan `/admin/sla`. View: `resources/views/admin/sla/index.blade.php:1-87`, badge: `resources/views/components/sla-badge.blade.php:1-9`. Tes SLA lulus (`tests/Feature/SlaTest.php`, 5 tes). |
| 4 | REST API tidak ada, tanpa Sanctum, tanpa 401/409/422 JSON (Belum) | **SUDAH DIPERBAIKI** | `routes/api.php:1-23` endpoint API. `bootstrap/app.php:12,21-23` mendaftarkan routing api dan `ForceJsonResponse`. `composer.json:10` ada `laravel/sanctum`. Controller: `app/Http/Controllers/Api/TicketController.php`, `Api/AuthController.php`, `Api/TicketHistoryController.php`. 401: `tests/Feature/Api/ApiAuthenticationTest.php:19-22`. 403: `tests/Feature/Api/ApiTicketTest.php:135-147`. 404: `tests/Feature/Api/ApiTicketTest.php:227-233`. 409: `tests/Feature/Api/ApiConcurrencyTest.php:68-75`. 422: `tests/Feature/Api/ApiAuthenticationTest.php:61-70`, `tests/Feature/Api/ApiTicketTest.php:192-212`. |
| 5 | Klien Pelapor & Teknisi terpisah di web (Sesuai) | **SUDAH DIPERBAIKI / DIPERTAHANKAN** (lebih baik) | Pemisahan web: `routes/web.php:38-72`, `app/Http/Middleware/RoleMiddleware.php:16-28`, `app/Policies/TicketPolicy.php:21-102`. Istilah UI "Teknisi": `resources/views/admin/tickets/actions.blade.php:54-64`, `resources/views/layouts/sidebar-links.blade.php:10-11`, `resources/views/admin/users/create.blade.php:49`, `resources/views/dashboard.blade.php:86-89`. API memisahkan role via policy + scope query (`app/Http/Controllers/Api/TicketController.php:32-35`). |
| 6 | Kolom `version` belum ada, tidak dikirim (Belum) | **SUDAH DIPERBAIKI** | Migrasi: `database/migrations/2026_11_19_000007_add_version_to_tickets_table.php:14-27` menambah `version` unsigned int default 1 + backfill. Model: `app/Models/Ticket.php:34-37,55,71`. Form web mengirim version: `resources/views/admin/tickets/actions.blade.php:16,49,70`. API request mewajibkan version: `app/Http/Requests/Api/UpdateTicketStatusRequest.php:23`, `Api/ClaimTicketRequest.php:10`, `Api/AssignTicketRequest.php:17`, `Api/MoveTicketRequest.php:11`. Resource: `app/Http/Resources/TicketResource.php:23`. |
| 7 | Update non-atomik, tidak ada 409 (Belum) | **SUDAH DIPERBAIKI** | Status update atomik: `app/Services/TicketStatusTransitionService.php:82-110` (`WHERE id=? AND version=?`, cek `$affected === 0`, throw `StaleTicketException`). Claim/assign/move atomik: `app/Services/TicketManagementService.php:99-128`. 409 API: `app/Http/Controllers/Api/TicketController.php:221-228`. Web stale handling: `app/Http/Controllers/Admin/TicketController.php:182-188`. Tes stale: `tests/Feature/AdminTicketTest.php:224-260`, `tests/Feature/Api/ApiConcurrencyTest.php:54-77`. |
| 8 | Audit trail belum lengkap/immutable (Sebagian) | **SUDAH DIPERBAIKI** | Kolom audit lengkap: `database/migrations/2026_11_19_000008_improve_ticket_histories_audit.php:16-21,31` (action, actor_name, version, ip_address, FK restrictOnDelete). Model immutable: `app/Models/TicketHistory.php:39-48` melempar `ImmutableAuditException`. Service satu-satunya penulis: `app/Services/TicketAuditService.php:16-45` (actor, actor_name, action, from/to, version, note, ip). Audit ditulis di transaksi yang sama: `TicketStatusTransitionService.php:81-115`, `TicketManagementService.php:100-121`. Tes: `tests/Feature/AuditTrailTest.php` (5 tes) lulus. |
| 9 | Tidak ada test konkurensi (Belum) | **SUDAH DIPERBAIKI** | `tests/Feature/TicketConcurrencyTest.php:22-76` (web, 2 request same version => 1 sukses 1 stale, 1 audit row). `tests/Feature/Api/ApiConcurrencyTest.php:20-84` (API, 200 vs 409 + `latest_ticket`). Stress test paralel nyata (10 proses OS) dijalankan: `audit-tests/concurrency_stress_test2.php` => 1 sukses, 9 STALE, 1 audit row. |
| 10 | Dokumentasi API tidak ada (Belum) | **SUDAH DIPERBAIKI** | `docs/07-API.md` berisi base URL, auth Sanctum, daftar endpoint, contoh request/response, state machine, contoh 409 dengan `latest_ticket`, tabel kode HTTP, dan catatan pengujian. README merujuk ke `docs/07-API.md` (`README.md:8,71,98-106`). |

**Catatan status "REGRESI":** Tidak ditemukan regresi pada temuan 1-10.

## 3. Temuan Baru

### Critical
**Tidak ditemukan temuan Critical baru pada fungsional Hard Problem.** Mekanisme optimistic locking, atomic conditional update, audit atomik, dan 409 terbukti oleh kode dan uji.

### High

**H1. Dokumen konteks root yang diwajibkan ketentuan tidak ada (REQUIREMENTS/ARCHITECTURE/RULES/TASKS).**
- Lokasi/bukti: root repo berisi `README.md`, `AGENTS.md`, `docs/*` tetapi **TIDAK DITEMUKAN** file `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md`, `TASKS.md` di root (pemeriksaan `Get-ChildItem` root). Padanan konten ada di `docs/01-PRD.md`, `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, `docs/04-TASKS.md`, namun nama/lokasi tidak sesuai instruksi deliverable.
- Dampak: asesor yang mengecek deliverable secara literal dapat menilai dokumen konteks tidak lengkap.
- Saran perbaikan (contoh, jangan diterapkan sekarang):

```md
<!-- REQUIREMENTS.md (contoh) -->
# Requirements
Sumber kanonik: docs/00-KETENTUAN-TUGAS.md dan docs/01-PRD.md
Ringkas skenario bisnis, aktor, fitur wajib, Hard Problem, dan acceptance criteria.
```

```md
<!-- ARCHITECTURE.md (contoh) -->
# Architecture
Sumber kanonik: docs/02-DATABASE.md, docs/03-ROUTES-DAN-HALAMAN.md
Jelaskan 3-tier: Blade/API client -> Laravel Controller/Service/Policy -> MySQL.
Jelaskan alur optimistic locking + audit transaction.
```

### Medium

**M1. Request no-op (status sama) melewati pengecekan versi / bisa mengembalikan "tidak berubah" meski versi basi.**
- Lokasi: `app/Http/Controllers/Admin/TicketController.php:105-109` (web) dan `app/Http/Controllers/Api/TicketController.php:105-110` (API) mengembalikan sukses/info ketika status sama *sebelum* memanggil service; `app/Services/TicketStatusTransitionService.php:35-40` juga early-return saat status sama sebelum cek versi/transisi atomik.
- Dampak: klien yang membawa `version` basi tetapi mengirim status yang kebetulan sama dengan status terbaru mendapat respons sukses/"tidak berubah" (bukan 409). Ini tidak mengubah data dan tidak merusak audit (terbukti Test G: version tetap 2, audit tetap 1), tetapi kontrak "versi kadaluarsa ditolak" menjadi tidak konsisten untuk kasus no-op.
- Bukti uji: `audit-tests/concurrency_stress_test.php` Test G => `no_op_returned=yes stale_raised=no final_status=in_progress final_version=2 RESULT=OBSERVED`.
- Saran perbaikan (contoh):

```php
// di service, sebelum early-return no-op:
if ($fromStatus === $toStatus) {
    if ($ticket->version !== $expectedVersion) {
        throw new StaleTicketException(Ticket::findOrFail($ticket->id));
    }
    return $ticket;
}
```

**M2. Endpoint login API tidak memiliki rate limiting eksplisit.**
- Lokasi: `routes/api.php:8` (`Route::post('/login', ...)` tanpa `throttle`). Bandingkan web track yang sudah diberi throttle: `routes/web.php:31-34` (`throttle:track`). Login web memakai limiter `login` (`app/Providers/FortifyServiceProvider.php:47-49`), tetapi API login custom tidak memakai limiter.
- Dampak: brute-force credential pada endpoint API lebih mudah. Bukan bug fungsional Hard Problem, tapi kelemahan keamanan API.
- Saran perbaikan (contoh):

```php
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
```

**M3. Respons 403 API untuk kegagalan policy bergantung pada exception handler default, tanpa format JSON kustom yang seragam.**
- Lokasi: controller API memanggil `$this->authorize(...)` (contoh `app/Http/Controllers/Api/TicketController.php:30,78,97`) yang melempar `AuthorizationException`; `bootstrap/app.php:25-27` tidak mengkustomisasi render 403. `ForceJsonResponse` (`app/Http/Middleware/ForceJsonResponse.php:19-24`) memaksa `Accept: application/json` sehingga Laravel umumnya merespons JSON, tetapi bentuk pesannya default framework, bukan kontrak eksplisit proyek.
- Dampak: format error 403 bisa berubah antar versi Laravel / berbeda dengan gaya error lain yang sudah distandarkan (`message`, `errors`, `code`).
- Saran perbaikan (contoh):

```php
$exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) {
    if ($request->is('api/*')) {
        return response()->json(['message' => $e->getMessage() ?: 'Forbidden.'], 403);
    }
});
```

### Low

**L1. Inkonsistensi istilah atribut validasi "versi tiket" vs "versi laporan".**
- Lokasi: `app/Http/Requests/UpdateTicketStatusRequest.php:59` memakai `versi tiket`; `app/Http/Requests/AssignTicketRequest.php:35` dan `app/Http/Requests/MoveTicketRequest.php:29` memakai `versi laporan`. API konsisten memakai `versi tiket` (`app/Http/Requests/Api/AssignTicketRequest.php:25`, `Api/MoveTicketRequest.php:19`, `Api/ClaimTicketRequest.php:17`).
- Dampak: pesan validasi minor tidak konsisten.
- Saran: samakan ke satu istilah.

**L2. Admin masih bisa assign/move tiket berstatus terminal (`closed`/`rejected`) karena policy/service tidak membatasi.**
- Lokasi: `app/Policies/TicketPolicy.php:67-75` (`assign`/`move` hanya cek admin). `app/Services/TicketManagementService.php:17-75` tidak memblokir status terminal. Bandingkan `claim` yang sudah diblokir pada status terminal (`TicketPolicy.php:58-62`).
- Dampak: admin dapat memodifikasi assignment/unit pada tiket yang sudah final (versi naik, audit tercatat). Bukan pelanggaran Hard Problem, tapi longgar secara aturan bisnis.
- Saran: tolak assign/move bila `in_array($ticket->status, ['closed','rejected'], true)`.

**L3. PHPUnit concurrency test bersifat deterministik (sekuensial, same-version) bukan true parallel HTTP load.**
- Lokasi: `tests/Feature/TicketConcurrencyTest.php:47-73` dan `tests/Feature/Api/ApiConcurrencyTest.php:49-82` mengirim request secara berurutan dengan versi sama (bukan dua request HTTP simultan ke server berjalan).
- Dampak: Membuktikan invariant locking secara logis, tetapi bukan bukti race pada level socket/HTTP paralel. (Saya melengkapi dengan stress test proses paralel OS di `audit-tests/`.)
- Saran: pertahankan test deterministik sebagai regression guard, dan sertakan skrip paralel/proses terpisah untuk demo.

**L4. Test suite berjalan dengan deprecation warning PHP 8.5 (`PDO::MYSQL_ATTR_SSL_CA`).**
- Lokasi/bukti: output `php artisan test` (2025-12-15) menampilkan 131 deprecation bertipe "Constant PDO::MYSQL_ATTR_SSL_CA is deprecated since 8.5, use Pdo\Mysql::ATTR_SSL_CA" namun semua tes tetap lulus (132 tes, 702 assertion).
- Dampak: noise pada CI/log; bukan kegagalan fungsional aplikasi.
- Saran: pin PHP versi yang didukung project atau update dependency/config yang memicu konstanta deprecated.

## 4. Tabel Checklist Ketentuan (PDF/Brief)

| # | Ketentuan | Status | Bukti |
|---|---|---:|---|
| 1 | Skenario: pelaporan kerusakan fasilitas (Gedung/IT) | [OK] | Unit seeder: `database/seeders/ServiceUnitSeeder.php:19-20` (`Gedung & Fasilitas`, `Sistem Informasi / IT`). Kategori: `database/seeders/CategorySeeder.php:20-21` (`Kerusakan Gedung & Fasilitas`, `Kerusakan IT & Jaringan`). Form tiket memuat unit/kategori: `app/Http/Controllers/TicketController.php` + view `resources/views/tickets/create.blade.php` (dropdown service_unit/category). |
| 2 | Skenario: status tiket (Open, In Progress, Resolved) | [OK] | Enum/status: `app/Models/Ticket.php:19` (`open,in_progress,resolved,closed,rejected`). Migration: `database/migrations/2026_11_19_000002_create_tickets_table.php:30`. Transisi dibatasi: `app/Models/Ticket.php:23-29`, `app/Services/TicketStatusTransitionService.php:42-44,125-135`. |
| 3 | Skenario: pemantauan SLA | [OK] | `config/sla.php:9-19`. `app/Services/SlaService.php:12-27`. `app/Services/TicketCreationService.php:44-47` set `due_at`. `app/Models/Ticket.php:129-151` overdue/dueSoon. Controller/view: `app/Http/Controllers/Admin/SlaController.php:19-45`, `resources/views/admin/sla/index.blade.php`. Badge: `resources/views/components/sla-badge.blade.php`. |
| 4 | Fitur wajib: Klien App untuk Pelapor & Teknisi | [OK] | Pelapor (web): `routes/web.php:38-50` (`/tickets`, create, store, show, comment, rate). Teknisi/admin panel: `routes/web.php:52-72` (`/admin/*`, middleware `role:staff,admin`). API untuk klien: `routes/api.php:8-22`. Role/policy: `app/Http/Middleware/RoleMiddleware.php`, `app/Policies/TicketPolicy.php`. |
| 5 | Fitur wajib: REST API state machine tiket | [OK] | `routes/api.php:14-17` (`PATCH /tickets/{ticket}/status`, `claim`, `assign`, `move`). State machine di service/request: `app/Services/TicketStatusTransitionService.php`, `app/Http/Requests/Api/UpdateTicketStatusRequest.php:23-35`. 409 stale: `app/Http/Controllers/Api/TicketController.php:221-228`. 422 transisi ilegal: `app/Http/Controllers/Api/TicketController.php:125-127`. |
| 6 | Fitur wajib: Database pengaduan | [OK] | Migrations: `database/migrations/2026_11_19_000001-000006_*` (users, service_units, categories, tickets, comments, attachments, histories, faqs) + perbaikan `000007-000008`, `2026_11_20_*`. Models/relations: `app/Models/Ticket.php`, `TicketHistory.php`, `TicketComment.php`, `ServiceUnit.php`, `Category.php`. |
| 7 | Arsitektur 3-Tier: Client (UI/validasi/state) | [OK] | Blade views: `resources/views/tickets/*`, `resources/views/admin/*`, `resources/views/track/*`. Form state/version hidden: `resources/views/admin/tickets/actions.blade.php:16,49,70`. Frontend validation/UX: request rules + Alpine (`actions.blade.php:9-46`). API client contract: `docs/07-API.md`. |
| 8 | Arsitektur 3-Tier: MVC REST API (controller/model/aturan bisnis/keamanan) | [OK] | Controller: `app/Http/Controllers/Api/*`, `app/Http/Controllers/Admin/*`. Business rules: `app/Services/TicketStatusTransitionService.php`, `TicketManagementService.php`, `TicketAuditService.php`, `SlaService.php`. Security: Sanctum (`composer.json:10`, `routes/api.php:10`), Policy (`app/Policies/TicketPolicy.php`), FormRequest validation (`app/Http/Requests/*`), middleware `ForceJsonResponse`/`RoleMiddleware`. |
| 9 | Arsitektur 3-Tier: Relational DB (integritas, transaksi ACID, query optimal) | [OK] | FK/constraints: migrations tickets/comments/histories (`constrained`, `restrictOnDelete`, `nullOnDelete`). Transaksi: `TicketStatusTransitionService.php:81`, `TicketManagementService.php:100`, `TicketCreationService.php:27`, `TicketNumberGenerator.php:19`. Atomic condition: `TicketStatusTransitionService.php:85-99`, `TicketManagementService.php:104-107`. Index: `tickets` index `status,service_unit_id` (`2026_11_19_000002_create_tickets_table.php:39`). |
| 10 | Hard Problem: proteksi Lost Update (optimistic/pessimistic/conditional update) | [OK] | Optimistic lock version column: `2026_11_19_000007_add_version_to_tickets_table.php:16-22`. Conditional update: `TicketStatusTransitionService.php:85-92` dan `TicketManagementService.php:104-107` (`where version = expected`). Affected rows dicek; stale -> exception. |
| 11 | Hard Problem: audit trail atomik (siapa/apa/kapan) dalam transaksi yang sama | [OK] | `TicketStatusTransitionService.php:81-115` (update + `audit->record` dalam satu `DB::transaction`). `TicketManagementService.php:100-121`. Audit fields: `TicketAuditService.php:25-36` (user_id, actor_name, action, from/to, version, note, ip_address, timestamps). |
| 12 | Hard Problem: penolakan jika versi kadaluarsa (409 / conflict) | [OK] | API: `app/Http/Controllers/Api/TicketController.php:221-228` returns 409 + `code=STALE_TICKET_VERSION` + `latest_ticket`. Web: `app/Http/Controllers/Admin/TicketController.php:182-188` menampilkan error + data terbaru. Test: `tests/Feature/Api/ApiConcurrencyTest.php:68-75`. |
| 13 | Hard Problem: tanpa deadlock | [OK] | Tidak ada `lockForUpdate` pada update status/claim/assign/move (hanya dipakai untuk generator nomor tiket: `app/Services/TicketNumberGenerator.php:21-25`). Pola yang dipakai adalah single-row conditional `UPDATE ... WHERE id=? AND version=?` (atomik, non-blocking) sehingga tidak ada siklus lock. |
| 14 | Dokumen konteks root: REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md | [X] | **TIDAK DITEMUKAN** di root. Yang ada: `README.md`, `AGENTS.md`, `docs/00-07*.md`. Padanan konten: `docs/01-PRD.md` (requirements), `docs/02-DATABASE.md`+`docs/03-ROUTES-DAN-HALAMAN.md` (arsitektur), `AGENTS.md` (rules), `docs/04-TASKS.md` (tasks). |
| 15 | Dokumen konsisten dengan kode | [!] Sebagian | Umumnya konsisten (routes/API/status/SLA/audit sesuai). Inkonsistensi: (a) root doc names/locations tidak sesuai ketentuan (temuan H1); (b) `docs/07-API.md` menyebut "dua teknisi" pada contoh 409, cocok; (c) minor istilah atribut validasi `versi tiket` vs `versi laporan` (L1). |
| 16 | Deliverable: repo bersih dan terdokumentasi | [!] Sebagian | Ada README, docs, API doc, test suite. Namun ada artefak lokal/dev (`.env`, `.phpunit.result.cache`, `vendor/`, `node_modules/`, `public/build/` ada di workspace) - normal untuk workspace lokal tapi perlu dipastikan `.gitignore` menutup saat submit repo. `.gitignore` ada. Dokumen root wajib tidak lengkap (H1). |
| 17 | Lolos tes 30% Hard Problem | [OK] | PHPUnit: 132 pass, 702 assertions. Concurrency tests lulus: `tests/Feature/TicketConcurrencyTest.php`, `tests/Feature/Api/ApiConcurrencyTest.php`. Stress test OS-parallel: `audit-tests/concurrency_stress_test2.php` PASS (10 proses, 1 sukses, 9 stale, 1 audit row). |
| 18 | Siap demo Edge Case (bukan hanya happy path) | [OK] | Edge case ter-cover: transisi ilegal (`AdminTicketTest.php:177-221`), stale version (`AdminTicketTest.php:224-260`), 409 API (`ApiConcurrencyTest.php`), audit immutable (`AuditTrailTest.php:98-134`), anonim tak bocor identitas (`AuditTrailTest.php:61-83`), SLA overdue. Lihat bagian 7 untuk skrip demo. |

## 5. Hasil Uji Konkurensi

### 5.1 PHPUnit (existing, dijalankan ulang)

Perintah:

```powershell
php artisan test
```

Hasil ringkasan (2025-12-15):
- `Tests: 131 deprecated, 1 passed (702 assertions)`
- `Duration: 11.32s`
- `0 failures, 0 errors`

Tes konkurensi yang relevan (semua PASS):
- `tests/Feature/TicketConcurrencyTest.php` - `two requests reading the same version only one succeeds` (PASS)
- `tests/Feature/Api/ApiConcurrencyTest.php` - `two api requests with the same version return 200 and 409` (PASS)
- `tests/Feature/AdminTicketTest.php` - `stale version is rejected and latest data is reloaded` (PASS)
- `tests/Feature/AuditTrailTest.php` - audit atomic/immutable/anonim (5 tes PASS)

### 5.2 Stress test proses paralel OS (skrip baru)

Skrip: `audit-tests/concurrency_stress_test.php` dan `audit-tests/concurrency_stress_test2.php`.
Metode: bootstrap Laravel ke SQLite file sementara (`sys_get_temp_dir()`), `migrate:fresh`, lalu menjalankan worker PHP terpisah via `proc_open` (proses OS paralel nyata). DB sementara dihapus setelah selesai. Tidak menyentuh `.env` / DB dev.

Perintah:

```powershell
php audit-tests/concurrency_stress_test.php
php audit-tests/concurrency_stress_test2.php
```

#### Hasil `concurrency_stress_test.php`

```
=== A. 2 sequential requests, same stale version (different targets) ===
  success=1 conflict=1 other=0
  final_status=in_progress final_version=2
  status_changed_audit_rows=1
  RESULT=PASS

=== B. 1 winner + 9 stale-version attempts (10 total) ===
  success=1 conflict=9 other=0
  final_status=in_progress final_version=2
  status_changed_audit_rows=1
  RESULT=PASS

=== C. 10 parallel OS processes, same version (proc_open, mixed targets) ===
  success=5 conflict=0 other=5
  final_status=in_progress final_version=2
  status_changed_audit_rows=1
  RESULT=FAIL (DESAIN TES SALAH - lihat catatan)

=== D. 2 parallel processes racing to CLAIM same ticket ===
  success=1 conflict=1 other=0
  final_status=open final_version=2 assigned_to=2
  claimed_audit_rows=1
  RESULT=PASS
  worker outputs: STALE,SUCCESS

=== E. Illegal transition open->resolved rejected ===
  rejected=yes reason=Transisi status open ke resolved tidak diizinkan.
  final_status=open final_version=1
  status_changed_audit_rows=0
  RESULT=PASS

=== F. Stale version rejected with latest ticket info ===
  stale=yes latest_version=2 latest_status=in_progress
  final_status=in_progress final_version=2
  RESULT=PASS

=== G. Same-status no-op with STALE version (edge case) ===
  no_op_returned=yes stale_raised=no err=
  final_status=in_progress final_version=2
  NOTE: no-op returns success without version check; stale write attempts are still blocked by tests A-D.
  RESULT=OBSERVED
```

Catatan Test C: 5 worker yang menargetkan `rejected` gagal dengan `InvalidArgumentException: Alasan penolakan wajib diisi.` karena skrip worker tidak mengirim `rejection_reason` (kesalahan desain skrip uji, bukan bug aplikasi). 5 worker yang menargetkan `in_progress` melaporkan SUCCESS, tetapi final state hanya version=2 + 1 audit row; ini konsisten dengan perilaku no-op pada status yang sama (Test G) setelah satu worker pertama menang commit. Untuk bukti paralel yang bersih, lihat C2.

#### Hasil `concurrency_stress_test2.php` (koreksi, 10 proses paralel claim)

```
=== C2. 10 parallel OS processes racing to CLAIM same ticket (version=1) ===
  success=1 conflict=9 other=0
  final_status=open final_version=2 assigned_to=2
  claimed_audit_rows=1
  RESULT=PASS
  worker outputs: STALE,STALE,SUCCESS,STALE,STALE,STALE,STALE,STALE,STALE,STALE
```

### 5.3 Ringkasan bukti konkurensi

| Skenario | Bukti | Hasil |
|---|---|---|
| 2 request web, versi sama | `TicketConcurrencyTest` | 1 sukses, 1 stale, version akhir 2, 1 audit row |
| 2 request API, versi sama | `ApiConcurrencyTest` | 1 HTTP 200, 1 HTTP 409 + `latest_ticket`, 1 audit row |
| 2 proses OS paralel, claim | `concurrency_stress_test.php` Test D | 1 SUCCESS, 1 STALE, version 2, 1 audit row |
| 10 proses OS paralel, claim | `concurrency_stress_test2.php` Test C2 | 1 SUCCESS, 9 STALE, version 2, 1 audit row |
| 1 winner + 9 stale sekuensial | `concurrency_stress_test.php` Test B | 1 sukses, 9 conflict, 1 audit row |
| Stale version membawa data terbaru | `AdminTicketTest` + Test F | PASS (latest version/status dikembalikan) |
| Transisi ilegal `open->resolved` | `AdminTicketTest` + Test E | ditolak, status tetap open, 0 audit row |
| No-op + versi basi (edge case) | Test G | no-op accepted (observed), data tidak berubah |

Kesimpulan: **invariant Hard Problem terpenuhi** - untuk operasi yang benar-benar mengubah state, hanya 1 writer menang; sisanya ditolak (stale/409); audit row status berubah hanya 1. Edge case no-op+stale-version dicatat sebagai temuan M1 (tidak merusak data/audit).

## 6. Konsistensi Dokumen Markdown vs Kode

| Dokumen | Klaim utama | Status vs kode | Catatan |
|---|---|---:|---|
| `README.md` | Laravel 11, Sanctum, status flow, SLA, audit, 132 tes/702 assertion | [OK] Umumnya konsisten | `composer.json` menunjukkan laravel/framework ^11 dan sanctum ^4. `routes/api.php` sesuai. Jumlah tes terverifikasi 132/702. README menyebut `docs/07-API.md` (ada). |
| `docs/00-KETENTUAN-TUGAS.md` | 10 poin audit + Hard Problem | [OK] Konsisten sebagai acuan | Semua poin teknis 1-10 kini terpenuhi di kode. |
| `docs/01-PRD.md` | Role, alur status, anon, SLA, rating, laporan | [OK] Konsisten | Status/role/anon/SLA/rating sesuai implementasi. `type` tiket 3 nilai sesuai (`app/Models/Ticket.php:15`). |
| `docs/02-DATABASE.md` | Tabel, kolom version, audit append-only, SLA | [OK] Konsisten | Kolom `version` ada (`000007`), audit punya action/actor_name/version/ip (`000008`), `due_at` ada. `TicketHistory` immutable by model (`TicketHistory.php:39-48`). Catatan DB menyebut "RESTRICT on delete" sesuai migrasi. |
| `docs/03-ROUTES-DAN-HALAMAN.md` | Rute publik/user/admin | [OK] Konsisten | Cocok dengan `routes/web.php`. Route API tambahan ada di `routes/api.php` (didokumentasikan di `docs/07-API.md`, bukan di 03). |
| `docs/04-TASKS.md` | Checklist selesai termasuk tindak lanjut audit | [OK] Konsisten | Item yang ditandai [x] sesuai bukti kode/tes. |
| `docs/05-PRESENTASI.md` | Skenario demo, arsitektur, angka tes 132/702 | [OK] Umumnya konsisten | Klaim 132 tes/702 assertion sesuai aktual. Klaim atomic update/state machine/SLA sesuai. |
| `docs/06-HASIL-AUDIT.md` | Snapshot lama + catatan tindak lanjut | [OK] Sebagai arsip | Dokumen lama memang menyatakan "snapshot sebelum perbaikan" dan menyertakan catatan tindak lanjut yang sudah sesuai kondisi sekarang. Tidak ditemukan regresi terhadap klaim tindak lanjut. |
| `docs/07-API.md` | Endpoint, contoh, 409, state machine | [OK] Konsisten | Endpoint cocok dengan `routes/api.php`. Contoh 409 cocok dengan `Api/TicketController.php:221-228`. State machine cocok dengan `Ticket::TRANSITIONS`. Login throttle tidak disebut (dan memang tidak ada - temuan M2). |
| `AGENTS.md` (root) | Aturan kerja proyek | [OK] Konsisten | Tidak bertentangan dengan kode. |
| `REQUIREMENTS.md` (root) | Diwajibkan ketentuan | [X] TIDAK DITEMUKAN | Padanan: `docs/00-KETENTUAN-TUGAS.md`, `docs/01-PRD.md`. |
| `ARCHITECTURE.md` (root) | Diwajibkan ketentuan | [X] TIDAK DITEMUKAN | Padanan: `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, `docs/05-PRESENTASI.md` bagian arsitektur. |
| `RULES.md` (root) | Diwajibkan ketentuan | [X] TIDAK DITEMUKAN | Padanan parsial: `AGENTS.md`. |
| `TASKS.md` (root) | Diwajibkan ketentuan | [X] TIDAK DITEMUKAN | Padanan: `docs/04-TASKS.md`. |

Temuan inkonsistensi minor:
- Istilah atribut validasi: `versi tiket` vs `versi laporan` (L1).
- Dokumen ketentuan minta nama file root tertentu; repo memakai struktur `docs/` + `AGENTS.md`.

## 7. Skrip Demo Presentasi (Edge Case)

Durasi target 7-10 menit. Fokus Hard Problem.

### Persiapan
```powershell
php artisan migrate:fresh --seed
php artisan serve
php artisan test
```
Login demo: `admin@example.com` / `petugas@example.com` / `user@example.com` (password `password`).

### Demo A - Happy path singkat (1 menit)
1. Login sebagai user, buat tiket kategori "Kerusakan IT & Jaringan" / unit "Sistem Informasi / IT".
2. Tunjukkan tiket masuk dengan status `Open`, `version=1`, `due_at` otomatis terisi, badge SLA.

### Demo B - State machine / transisi ilegal (1 menit)
1. Login sebagai petugas (teknisi IT).
2. Buka tiket Open, coba ubah langsung ke `Resolved` (jika UI memfilter opsi, tunjukkan via API).
3. API contoh:

```powershell
curl.exe -X POST http://127.0.0.1:8000/api/login -H "Accept: application/json" -d "email=petugas@example.com" -d "password=password"
# simpan TOKEN
curl.exe -X PATCH http://127.0.0.1:8000/api/tickets/1/status -H "Accept: application/json" -H "Authorization: Bearer TOKEN" -d "status=resolved" -d "version=1" -d "official_response=tes"
```
Ekspektasi: `422` "Transisi status ... tidak diizinkan." / validasi state machine.

### Demo C - Hard Problem race condition (3 menit, inti)
1. Buka tiket yang sama di dua browser (Teknisi A dan Teknisi B/admin), keduanya lihat version yang sama.
2. Teknis A ubah Open -> In Progress, submit. Sukses.
3. Teknis B (masih pegang version lama) submit perubahan. UI menampilkan error "Tiket sudah diubah petugas lain" dan memuat status/versi terbaru.
4. Tunjukkan history/audit: hanya 1 baris perubahan status.
5. Versi API (dua terminal):

```powershell
# Terminal 1 (menang)
curl.exe -X PATCH http://127.0.0.1:8000/api/tickets/1/status -H "Accept: application/json" -H "Authorization: Bearer TOKEN_A" -d "status=in_progress" -d "version=1"

# Terminal 2 (kalah, versi basi)
curl.exe -X PATCH http://127.0.0.1:8000/api/tickets/1/status -H "Accept: application/json" -H "Authorization: Bearer TOKEN_B" -d "status=resolved" -d "version=1" -d "official_response=Sudah ditangani"
```
Ekspektasi terminal 2: HTTP `409` dengan `code: STALE_TICKET_VERSION` dan `latest_ticket`.

### Demo D - Audit trail (1 menit)
1. Panggil `GET /api/tickets/{id}/histories` dengan token teknisi/admin.
2. Tunjukkan field: action, from_status, to_status, version, actor_name, ip_address, created_at.
3. Jelaskan: audit ditulis dalam transaksi yang sama dengan update; row audit immutable (tidak ada endpoint update/delete; model menolak).

### Demo E - SLA monitoring (1 menit)
1. Login admin, buka `/admin/sla`.
2. Tunjukkan tab Terlambat / Akan Jatuh Tempo, badge due_at, scope per unit untuk staff.

### Demo F - Edge case keamanan/isolation (1 menit)
1. Login sebagai staff unit A, coba akses tiket unit B via URL/API -> 403.
2. Akses endpoint tanpa token -> 401.
3. Lacak tiket anonim via `/track`: tampil status/timeline publik, tanpa catatan internal.

### Bukti otomatis (opsional saat demo)
```powershell
php artisan test --filter=TicketConcurrencyTest
php artisan test --filter=ApiConcurrencyTest
php audit-tests/concurrency_stress_test2.php
```

## 8. Prioritas Sisa Perbaikan (Maksimal 5)

| Prioritas | Item | Kenapa | Effort |
|---:|---|---|---|
| 1 | Tambahkan dokumen root `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md`, `TASKS.md` (atau stub yang menunjuk `docs/`) | Memenuhi deliverable literal ketentuan; mencegah audit administratif gagal. | Rendah |
| 2 | Jadikan pengecekan versi berlaku juga untuk no-op (status sama) di service/controller | Menutup edge case kontrak stale-version (M1) tanpa mengubah perilaku data; mencegah klien basi menerima false-positive "ok". | Rendah |
| 3 | Tambahkan throttle pada `POST /api/login` (mis. `throttle:login`) | Menutup risiko brute-force API (M2). | Rendah |
| 4 | Standarkan respons 403 JSON untuk AuthorizationException di API | Konsistensi kontrak error API (M3), memudahkan klien. | Rendah |
| 5 | Batasi assign/move untuk tiket terminal + rapikan istilah validasi versi | Menjaga aturan bisnis lebih ketat (L2) dan konsistensi pesan (L1). | Rendah |

## Lampiran A - Bukti Lingkungan Uji

- Tanggal uji: 2025-12-15
- PHP: 8.5.5 (berdasarkan output environment/tools; PHPUnit juga berjalan di environment ini)
- Laravel: 11.x (`composer.json`: `laravel/framework:^11`, aktual terpasang di workspace)
- DB test: SQLite in-memory (`phpunit.xml` memaksa `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`)
- Perintah utama:
  - `php artisan test` => 132 tests, 702 assertions, 0 failures (131 deprecation PDO MySQL SSL const)
  - `php audit-tests/concurrency_stress_test.php` => PASS (A,B,D,E,F), Test C desain skrip salah (lihat 5.2), Test G observed
  - `php audit-tests/concurrency_stress_test2.php` => PASS (10 proses paralel claim: 1 sukses, 9 stale)

## Lampiran B - Catatan Cakupan Audit

- Kode aplikasi **tidak diubah**.
- File baru yang dibuat oleh audit ini: `AUDIT_REPORT_V2.md`, `audit-tests/concurrency_stress_test.php`, `audit-tests/_concurrency_worker.php`, `audit-tests/concurrency_stress_test2.php`.
- `AUDIT_REPORT.md` tidak ditemukan di root pada saat audit; baseline memakai `docs/06-HASIL-AUDIT.md`.
- Pencarian "versi/version" di form admin mengonfirmasi hidden input version ada (`resources/views/admin/tickets/actions.blade.php:16,49,70`).
- Pencarian route/controller delete/update untuk ticket_histories: **TIDAK DITEMUKAN** (tidak ada route/resource history di web; API history hanya `index`).
