# Dokumentasi REST API

Dokumen ini adalah acuan untuk klien API (pelapor/teknisi). Aplikasi web Blade tetap memakai rute `routes/web.php`; dokumentasi ini khusus untuk endpoint JSON di bawah `/api`.

## 1. Umum

| Item | Nilai |
|---|---|
| Base URL | `http://127.0.0.1:8000/api` (saat `php artisan serve`) |
| Format | JSON untuk request dan response. Error juga selalu JSON walaupun header `Accept` lupa dikirim (middleware `ForceJsonResponse`). |
| Autentikasi | Laravel Sanctum, token Bearer. |
| Header wajib setelah login | `Authorization: Bearer <token>`, `Accept: application/json` |
| Header untuk upload lampiran | `Content-Type: multipart/form-data` (tidak perlu `application/json`) |
| Penandaan waktu | ISO-8601 (contoh: `2026-11-19T07:30:00.000000Z`) |
| Pagination | `GET /tickets` mengembalikan 15 tiket per halaman beserta `links` dan `meta`. |

Siapkan tabel token sebelum pertama kali memakai API:

```powershell
php artisan migrate
```

Migrasi `2026_11_19_205343_create_personal_access_tokens_table.php` berasal dari Sanctum. Akun demo yang sama dengan web dapat dipakai: `admin@example.com`, `petugas@example.com`, `user@example.com` dengan password `password` (atau `SEED_PASSWORD` di `.env`).

## 2. Autentikasi

### `POST /login` — publik

```http
POST /api/login
Content-Type: application/json

{
  "email": "petugas@example.com",
  "password": "password"
}
```

Response `200`:

```json
{
  "message": "Berhasil masuk.",
  "token": "1|AbCdEf...",
  "token_type": "Bearer",
  "user": {
    "id": 2,
    "name": "Petugas IT",
    "email": "petugas@example.com",
    "role": "staff",
    "service_unit_id": 5
  }
}
```

Login API **tidak** membuat sesi web; token dibuat hanya untuk API. Simpan `token`, lalu kirim pada setiap request terlindung:

```http
Authorization: Bearer 1|AbCdEf...
Accept: application/json
```

### `GET /me` — butuh token

Response `200`:

```json
{
  "user": {
    "id": 2,
    "name": "Petugas IT",
    "email": "petugas@example.com",
    "role": "staff",
    "service_unit_id": 5
  }
}
```

### `POST /logout` — butuh token

Mencabut token yang sedang dipakai. Response `200`:

```json
{
  "message": "Berhasil keluar. Token dicabut."
}
```

Setelah logout, token yang sama menghasilkan `401`.

## 3. Daftar Endpoint

| Method | Endpoint | Hak akses | Fungsi |
|---|---|---|---|
| `POST` | `/api/login` | Publik | Masuk dan membuat token |
| `POST` | `/api/logout` | Token | Mencabut token saat ini |
| `GET` | `/api/me` | Token | Data pengguna aktif |
| `GET` | `/api/tickets` | Token | Daftar tiket (sesuai role) + filter |
| `POST` | `/api/tickets` | Role `user` saja | Buat tiket baru (staff/admin `403`) |
| `GET` | `/api/tickets/{id}` | Token + policy `view` | Detail tiket |
| `PATCH` | `/api/tickets/{id}/status` | Staff unit / admin | Ubah status (wajib `version`) |
| `POST` | `/api/tickets/{id}/claim` | Staff unit / admin | Ambil tiket yang belum ditugaskan |
| `PATCH` | `/api/tickets/{id}/assign` | Admin | Tugaskan/kosongkan petugas |
| `PATCH` | `/api/tickets/{id}/move` | Admin | Pindahkan tiket ke unit lain |
| `POST` | `/api/tickets/{id}/comments` | Token + policy `comment` | Tambah komentar/catatan internal |
| `GET` | `/api/tickets/{id}/histories` | Token + policy `view` | Riwayat audit tiket |

### Scope daftar tiket

- `user`: hanya tiket miliknya (`user_id = id`).
- `staff`: hanya tiket di `service_unit_id`-nya.
- `admin`: semua tiket.

Filter opsional pada `GET /api/tickets`: `type`, `status`, `priority`, `q` (pencarian nomor tiket/judul), dan `overdue=1` (hanya tiket aktif yang sudah terlambat).

## 4. Contoh Request & Response

### Buat tiket — `POST /api/tickets`

Hanya role `user` (pelapor) yang boleh membuat tiket. Token staff/admin ditolak `403`, dan request tanpa token ditolak `401`.

Boleh JSON, atau `multipart/form-data` bila menyertakan lampiran.

```json
{
  "type": "complaint",
  "service_unit_id": 5,
  "category_id": 2,
  "title": "Wi-Fi lumpuh di ruang B.12",
  "description": "Jaringan Wi-Fi tidak bisa diakses sejak pagi di ruang B.12.",
  "incident_date": "2026-11-19",
  "priority": "high",
  "is_anonymous": false
}
```

Response `201` (kode lacak hanya dikirim **sekali** di response ini):

```json
{
  "tracking_code": "A7K2M9QX",
  "data": {
    "id": 12,
    "ticket_number": "HD-20261119-0012",
    "type": "complaint",
    "title": "Wi-Fi lumpuh di ruang B.12",
    "description": "Jaringan Wi-Fi tidak bisa diakses sejak pagi di ruang B.12.",
    "status": "open",
    "version": 1,
    "priority": "high",
    "service_unit_id": 5,
    "service_unit": "Sistem Informasi / IT",
    "category_id": 2,
    "assigned_to": null,
    "is_anonymous": false,
    "official_response": null,
    "responded_at": null,
    "resolved_at": null,
    "incident_date": "2026-11-19T00:00:00.000000Z",
    "due_at": "2026-11-19T15:30:00.000000Z",
    "is_overdue": false,
    "rating": null,
    "feedback": null,
    "created_at": "2026-11-19T07:30:00.000000Z",
    "updated_at": "2026-11-19T07:30:00.000000Z"
  }
}
```

Aturan lampiran: maksimal 3 file, jenis `jpg`, `jpeg`, `png`, atau `pdf`, maksimal 2 MB per file. Bila `is_anonymous: true`, `user_id` disimpan `null` dan identitas pelapor tidak pernah ditampilkan ke petugas.

### Detail tiket — `GET /api/tickets/12`

Response `200`:

```json
{
  "data": {
    "id": 12,
    "ticket_number": "HD-20261119-0012",
    "status": "open",
    "version": 1,
    "priority": "high",
    "assigned_to": null,
    "official_response": null,
    "due_at": "2026-11-19T15:30:00.000000Z",
    "is_overdue": false
  }
}
```

(contoh ini hanya menampilkan field utama; response asli memuat seluruh field seperti pada contoh `POST /tickets`.)

### State machine status

Transisi mengikuti `Ticket::TRANSITIONS` dan diperiksa oleh `TicketStatusTransitionService`:

| Status saat ini | Boleh menuju |
|---|---|
| `open` | `in_progress`, `rejected` |
| `in_progress` | `resolved`, `rejected` |
| `resolved` | `closed` |
| `closed` | (terminal) |
| `rejected` | (terminal) |

Mengirim status yang sama tidak dianggap perubahan: response `200` dengan pesan `Status laporan tidak berubah.` dan **tidak** menambah baris audit. Transisi yang tidak ada dalam tabel ditolak `422`.

### Ubah status — `PATCH /api/tickets/12/status`

```json
{
  "status": "in_progress",
  "version": 1
}
```

Response `200`:

```json
{
  "message": "Status laporan berhasil diperbarui.",
  "ticket": {
    "id": 12,
    "status": "in_progress",
    "version": 2
  }
}
```

Saat `status = resolved`, field `official_response` wajib diisi (minimal 5 karakter). Saat `status = rejected`, field `rejection_reason` wajib diisi.

### Optimistic locking dan `409 Conflict`

Setiap response tiket menyertakan `version`. Klien **harus** mengirim kembali nilai terakhir yang dibacanya saat mengubah status, mengambil tiket, menugaskan petugas, atau memindahkan unit. Server menjalankan update bersyarat:

```sql
UPDATE tickets SET status = ?, version = version + 1
WHERE id = ? AND version = ?;
```

Bila jumlah baris yang berubah `0`, berarti tiket sudah diubah pihak lain. Server membalas `409` berikut data terbaru agar klien bisa memuat ulang sebelum mencoba lagi:

```json
{
  "message": "Tiket sudah diubah petugas lain.",
  "code": "STALE_TICKET_VERSION",
  "latest_ticket": {
    "id": 12,
    "status": "in_progress",
    "version": 2,
    "assigned_to": null
  }
}
```

Aturan yang sama dipakai oleh web dan API karena keduanya memanggil service yang sama. Hanya penulis pertama yang menang (*first-write-wins*); penulis berikutnya dengan `version` lama ditolak.

### Ambil tiket — `POST /api/tickets/12/claim`

```json
{
  "version": 2
}
```

Response `200`:

```json
{
  "message": "Laporan berhasil diambil.",
  "ticket": {
    "id": 12,
    "assigned_to": 2,
    "version": 3
  }
}
```

Hanya staff pada unit tiket (atau admin) yang boleh mengambil, dan hanya bila tiket belum ditugaskan serta belum `closed`/`rejected`. Aksi ini menulis baris audit `claimed`.

### Tugaskan petugas — `PATCH /api/tickets/12/assign` (admin)

```json
{
  "version": 3,
  "assigned_to": 2
}
```

Kirim `"assigned_to": null` untuk mengosongkan penugasan. `assigned_to` harus merujuk ke pengguna ber-role `staff`. Response `200` memuat `message` dan `ticket`; versi naik dan audit `assigned` ditulis.

### Pindah unit — `PATCH /api/tickets/12/move` (admin)

```json
{
  "version": 4,
  "service_unit_id": 1
}
```

Response `200` memuat `message` dan `ticket`. Bila petugas penangani berasal dari unit lama, `assigned_to` otomatis dikosongkan. Audit `moved` ditulis.

### Komentar — `POST /api/tickets/12/comments`

```json
{
  "body": "Sudah kami cek, modem lantai 2 perlu diganti.",
  "is_internal": false
}
```

Response `201`:

```json
{
  "data": {
    "id": 8,
    "body": "Sudah kami cek, modem lantai 2 perlu diganti.",
    "is_internal": false,
    "user_name": "Petugas IT",
    "created_at": "2026-11-19T08:05:00.000000Z"
  }
}
```

`is_internal: true` hanya boleh untuk staff unit terkait/admin; pelapor akan mendapat `403`. Tiket `closed` tidak bisa dikomentari.

### Riwayat audit — `GET /api/tickets/12/histories`

Response `200` untuk pelapor hanya memuat `created` dan `status_changed` (catatan internal/identitas petugas tidak bocor):

```json
{
  "data": [
    {
      "id": 1,
      "action": "created",
      "from_status": null,
      "to_status": "open",
      "version": 1,
      "note": null,
      "actor_name": null,
      "created_at": "2026-11-19T07:30:00.000000Z"
    }
  ]
}
```

Staff/admin melihat semua aksi (`created`, `status_changed`, `assigned`, `claimed`, `moved`) plus field `ip_address`. Baris audit bersifat append-only: tidak ada endpoint untuk mengubah atau menghapusnya.

## 5. Kode HTTP

| Kode | Arti | Contoh penyebab | Bentuk response |
|---|---|---|---|
| `200` | Berhasil | Login, baca tiket, ubah status/assign/move/claim, logout | `message` dan/atau `data`/`ticket` |
| `201` | Dibuat | `POST /tickets`, `POST /comments` | `data` (+ `tracking_code` saat buat tiket) |
| `401` | Belum terautentikasi | Token tidak ada/sudah dicabut | `{"message": "Unauthenticated."}` |
| `403` | Tidak berhak | Staff membaca tiket unit lain; pelapor membuat catatan internal | `{"message": "..."}` |
| `404` | Tidak ditemukan | `GET /api/tickets/999999` | `{"message": "..."}` |
| `409` | Versi kadaluarsa | Dua teknisi mengirim `version` yang sama | `code: STALE_TICKET_VERSION` + `latest_ticket` |
| `422` | Validasi gagal | Field wajib kosong, transisi status ilegal, file terlalu besar | `{"message": "Validasi gagal.", "errors": {...}}` |

Contoh response `422`:

```json
{
  "message": "Validasi gagal.",
  "errors": {
    "official_response": ["Kolom tanggapan resmi wajib diisi."]
  }
}
```

### SLA di API

Setiap tiket mengirim `due_at` (batas waktu SLA, ISO-8601) dan `is_overdue`. Batas waktu dihitung otomatis saat tiket dibuat: `urgent` 4 jam, `high` 8 jam, `medium` 24 jam, `low` 72 jam. `is_overdue` bernilai `true` hanya untuk tiket aktif (`open`/`in_progress`) yang sudah melewati `due_at`.

```http
GET /api/tickets?overdue=1
Authorization: Bearer 1|AbCdEf...
```

Response `200` berisi hanya tiket yang terlambat, dengan `meta` pagination seperti biasa. Halaman web yang setara ada di `/admin/sla` untuk teknisi/admin.

## 6. Pengujian

Tes API berada di `tests/Feature/Api/`:

- `ApiAuthenticationTest` — login, token, logout, `401`, `422`.
- `ApiTicketTest` — scope per role, buat tiket, `403`, `404`, state machine, validasi, claim, assign/move, komentar, dan filter riwayat.
- `ApiConcurrencyTest` — dua request dengan `version` identik: satu `200`, satu `409`, serta hanya satu baris audit status yang tertulis.
- `SlaTest` — batas waktu per prioritas, `scopeOverdue`/`scopeDueSoon`, halaman pemantauan, serta field `is_overdue` dan filter `overdue=1` di API.

Jalankan dengan:

```powershell
php artisan test --filter=Api
php artisan test
```
