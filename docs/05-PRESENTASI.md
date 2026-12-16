# Panduan Presentasi — Helpdesk & Pengaduan Layanan

Ringkasan singkat untuk memandu demo ±7–10 menit. Detail teknis ada di `01-PRD.md`, `02-DATABASE.md`, dan `03-ROUTES-DAN-HALAMAN.md`.

## 1. Ringkasan Fitur

| Peran | Yang bisa dilakukan |
|---|---|
| **Guest** | Melihat FAQ, mengirim pengaduan anonim, melacak status dengan nomor tiket + kode lacak |
| **User** | Mendaftar/login, membuat laporan dengan lampiran, melihat laporan sendiri, berkomentar, memberi rating & feedback setelah `resolved` |
| **Staff (Teknisi)** | Melihat laporan **unitnya saja**, memfilter/mencari, mengubah status, mengisi tanggapan resmi, dan menulis catatan internal |
| **Admin** | Semua akses teknisi + menugaskan teknisi, memindahkan unit, mengelola unit/kategori/FAQ/pengguna, melihat dashboard & laporan rekap |

Fitur kunci yang menonjol:
- **Anonim + lacak publik**: identitas tidak disimpan sebagai `user_id`, kode lacak hanya tampil sekali, halaman lacak tidak memuat catatan internal.
- **Alur status transparan**: setiap perubahan status masuk `ticket_histories` dan tampil sebagai timeline.
- **Tanggapan resmi wajib**: `resolved` harus punya `official_response`, `rejected` harus punya alasan.
- **Rating sekali**: hanya pelapor, hanya saat `resolved`, tampil di detail user dan panel admin.
- **Rekap + grafik**: jumlah per unit/jenis/bulan, rata-rata waktu selesai, rata-rata rating, dengan filter tanggal dan Chart.js.
- **SLA**: `due_at` dihitung otomatis dari prioritas (4/8/24/72 jam), badge **Terlambat**, dan menu **Pemantauan SLA** untuk teknisi/admin.
- **Taksonomi Gedung/IT**: unit `Gedung & Fasilitas` dan `Sistem Informasi / IT` dengan kategori kerusakan eksplisit `Kerusakan Gedung & Fasilitas` dan `Kerusakan IT & Jaringan`.

## 2. Alur Demo (disarankan)

Siapkan database dengan `php artisan migrate:fresh --seed` dan jalankan `php artisan serve`.

| Langkah | Aktor | Aksi | Yang ditunjukkan |
|---|---|---|---|
| 1 | Guest | Buka `/` | Landing page, tombol pengaduan & lacak. |
| 2 | Guest | Buka `/faq` | FAQ publik hanya menampilkan yang `is_published = true` |
| 3 | Guest | Isi `/report/anonymous` tanpa login | Form anonim; nama/email kontak opsional. |
| 4 | Sistem | Setelah submit | Halaman sekali-lihat: **nomor tiket + kode lacak** (tampil satu kali). |
| 5 | Guest | Buka `/track`, masukkan kode tersebut | Status, tanggapan resmi, timeline. Tidak ada identitas/catatan internal. |
| 6 | Teknisi | Login `petugas@example.com` → menu **Panel Teknisi** | Hanya tiket unit IT yang tampil. |
| 7 | Staff | Buka tiket baru → ubah status ke `in_progress`, lalu `resolved` | Field tanggapan resmi muncul dinamis; isi, simpan; cek timeline bertambah. |
| 8 | User | Login `user@example.com` → `/tickets` → buka tiket | Lihat tanggapan resmi, isi **Beri Penilaian** 1–5 + feedback. |
| 9 | Staff | Buka lagi detail tiket yang sama | Penilaian pelapor tampil; form rating tidak muncul lagi |
| 10 | Admin | Login `admin@example.com` → `/dashboard` | Kartu status + rekap per jenis & unit. |
| 11 | Admin | Menu **Kelola Data → Laporan Rekap** | Grafik + tabel; coba filter tanggal. |
| 12 | Admin | Kelola user/unit, coba hapus unit “Akademik” | Muncul pesan penolakan karena masih dipakai laporan/teknisi. |
| 13 | Semua | Buka di HP / viewport ±390 px | Menu responsif, kartu dan tabel tetap terbaca. |

> Jika ingin alur rating terlihat lebih jelas, login sebagai `user@example.com` kirim laporan biasa terlebih dahulu, lalu staff menyelesaikannya. Tiket contoh dari seeder juga sudah ada yang berstatus `resolved`.

## 3. Demo Edge Case: Race Condition

Demo ini membuktikan inti *Hard Problem*: optimistic locking (`version` + update bersyarat) mencegah *Lost Update Anomaly* saat dua teknisi mengubah tiket yang sama. Siapkan MySQL dan `php artisan serve`, lalu gunakan dua browser/profil berbeda (dua akun teknisi satu unit, atau akun `petugas@example.com` di jendela normal dan incognito) yang sama-sama membuka tiket berstatus `open` yang sama.

1. **Dua browser (staff A dan staff B) membuka tiket `open` yang sama.**
   Kedua browser membuka detail tiket yang sama, misalnya tiket dengan `status = open` dan `version = 1`. Form ubah status di keduanya membawa `version` tersembunyi `1`.
   *Kenapa Lost Update tidak terjadi:* keduanya memegang snapshot versi yang sama, dan `version` akan dipakai server sebagai syarat update (bukan sekadar informasi tampilan), sehingga belum ada perubahan yang saling menimpa.

2. **A mengubah ke `in_progress` (berhasil); B mengirim dengan `version` lama.**
   A memilih `in_progress` lalu menyimpan. Server menjalankan update atomik `UPDATE tickets ... WHERE id = ? AND version = 1`: satu baris berubah, `version` naik menjadi `2`, dan aksi A dicatat di audit. B yang masih mengirim `version = 1` ditolak (0 baris berubah): muncul pesan **"Tiket sudah diubah petugas lain"** dan halaman dimuat ulang dengan data terbaru (`status = in_progress`, `version = 2`).
   *Kenapa Lost Update tidak terjadi:* hanya update pertama yang cocok dengan `version = 1` yang berhasil; update B gagal pada kondisi `WHERE version = ?`, sehingga perubahan A tidak tertimpa. B dipaksa membaca versi terbaru sebelum mencoba lagi (*first-write-wins*). Di REST API, kasus yang sama dibalas `409 Conflict` beserta `latest_ticket`.

3. **Timeline menunjukkan hanya satu perubahan tercatat, lengkap dengan pelaku.**
   Buka lagi detail tiket dan lihat timeline/riwayat: hanya ada satu entri `status_changed` dari `open` ke `in_progress`, lengkap dengan nama pelaku (staff A) dan waktunya; percobaan B tidak menambah baris.
   *Kenapa Lost Update tidak terjadi:* baris audit ditulis dalam transaksi DB yang sama dengan update bersyarat yang berhasil. Karena update B ditolak, tidak ada audit palsu; isi timeline konsisten dengan status dan `version` akhir.

4. **Jalankan `audit-tests/parallel_status_race.sh` dan jelaskan hasil 1x`200` dan 19x`409`.**
   Dengan server dan MySQL berjalan, jalankan skrip dari root proyek:
   ```powershell
   bash audit-tests/parallel_status_race.sh
   ```
   Skrip login Sanctum sebagai `user@example.com` untuk membuat tiket `open` baru (`version = 1`, karena hanya role `user` yang boleh membuat tiket), lalu login sebagai `petugas@example.com` dan mengirim 20 request `PATCH /api/tickets/{id}/status` ke `in_progress` secara paralel dengan `version = 1`. Hasil yang diharapkan: **1x `200`**, **19x `409`**, `0` kode lain, `version` akhir `2`, dan tepat **1** baris `ticket_histories` bertipe `status_changed`, lalu skrip mencetak **PASS**.
   *Kenapa Lost Update tidak terjadi:* di MySQL hanya satu `UPDATE ... WHERE id = ? AND version = 1` yang mengenai baris; 19 request lain melihat *affected rows* = 0 dan ditolak `409`. Update bersyarat yang atomik menghasilkan tepat satu pemenang, bukan dua-duanya menimpa data.

5. **Tunjukkan transisi ilegal `open -> resolved` ditolak (`422`).**
   Siapkan tiket berstatus `open` (tiket baru atau tiket lain yang belum diproses), lalu panggil API dengan `version` yang benar dan `official_response` terisi:
   ```powershell
   curl -X PATCH http://127.0.0.1:8000/api/tickets/{id}/status `
     -H "Authorization: Bearer <token>" -H "Accept: application/json" `
     -H "Content-Type: application/json" `
     -d '{"status":"resolved","version":1,"official_response":"Sudah diperbaiki."}'
   ```
   State machine hanya mengizinkan `open -> in_progress` atau `open -> rejected`, sehingga respons adalah `422` dan status tiket tetap `open` tanpa baris audit baru. (Di panel web, transisi ilegal ditolak validasi dan dikembalikan dengan pesan kesalahan.)
   *Kenapa Lost Update tidak terjadi:* transisi ilegal ditolak sebelum update bersyarat dijalankan, jadi tidak ada penulisan status/versi yang bisa menimpa perubahan lain.

## 4. Penjelasan Singkat Arsitektur

```text
Browser (Blade + Tailwind + Alpine + Chart.js)
        ↓ HTTP
routes/web.php  →  middleware auth / role
        ↓
Form Request (validasi)  →  Controller  →  Policy (otorisasi)
        ↓
Model + Service (nomor tiket, kode lacak, history awal)
        ↓
MySQL (service_units, categories, tickets, comments, attachments, histories, faqs)
```

### Lapisan yang dibahas saat presentasi

- **Routing & middleware** — `routes/web.php` memisahkan rute publik, rute user (`auth`), panel staff/admin (`role:staff,admin`), dan data master/rekap (`role:admin`). Middleware `RoleMiddleware` memblokir peran yang salah. `routes/api.php` menyediakan endpoint JSON terlindung `auth:sanctum`.
- **REST API & konkurensi** — token Sanctum dipakai untuk klien teknisi; setiap perubahan tiket mengirim `version`. Update memakai `WHERE id = ? AND version = ?` + cek *affected rows*, sehingga request kedua dengan versi lama mendapat `409` beserta data terbaru. State machine dan audit memakai service yang sama dengan web.
- **Form Request** — validasi tidak ditaruh di controller: `StoreTicketRequest`, `StoreAnonymousReportRequest`, `UpdateTicketStatusRequest`, `AssignTicketRequest`, `MoveTicketRequest`, `StoreRatingRequest`, dan request CRUD admin.
- **Policy** — `TicketPolicy` menjadi satu sumber aturan: `view`, `changeStatus`, `assign`, `move`, `comment`, `manageInternalNotes`, `rate`. Controller memanggil `$this->authorize(...)` atau `Gate::allows(...)`.
- **Service** — `TicketCreationService` membuat `ticket_number`, `tracking_code`, dan history awal `open` secara konsisten untuk laporan user maupun anonim.
- **Model & relasi** — `ServiceUnit` punya banyak `User`, `Ticket`, `Faq`; `Ticket` punya banyak `TicketComment`, `TicketAttachment`, `TicketHistory`. Kolom `user_id` nullable menandakan pelapor anonim.
- **View** — layout Breeze (`x-app-layout` / `x-guest-layout`), komponen Blade (`x-input-label`, `x-primary-button`, dll). Detail tiket dipakai ulang oleh user dan panel admin; panel aksi disisipkan lewat `@include`.
- **Frontend** — Tailwind untuk responsivitas (`px-4 sm:px-6`, grid `sm:`/`lg:`, tabel `overflow-x-auto`), Alpine untuk field tanggapan dinamis, Chart.js untuk grafik rekap.
- **Testing** — PHPUnit dengan SQLite `:memory:`. Tes fitur dibagi per fitur, plus `BusinessRulesTest.php` yang menguji 8 aturan bisnis utama secara eksplisit.

### Kenapa beberapa keputusan diambil

- **Agregasi rekap di PHP** (bukan `DATE_FORMAT` SQL) supaya tetap jalan di MySQL dan SQLite saat testing.
- **Update rating bersyarat** (`whereNull('rating')`) mencegah dobel rating akibat submit ganda.
- **Hapus unit/kategori dicegah** bila masih dipakai laporan; unit juga dicegah bila masih punya petugas.
- **Chart.js lewat CDN** agar tidak menambah dependensi Node; ada fallback pesan bila CDN tidak tersedia, sementara tabel tetap menampilkan data.

## 5. Tip Sebelum Presentasi

1. Jalankan `php artisan migrate:fresh --seed` agar data contoh bersih dan angka rekap mudah dijelaskan.
2. Jalankan `php artisan test` di depan kelas untuk menunjukkan 135 tes lulus (termasuk aturan bisnis, audit, konkurensi, REST API, SLA, dan taksonomi Gedung/IT).
3. Ingat: kode lacak **hanya tampil sekali** — jangan refresh setelah halaman itu ditampilkan.
4. Jika menunjukkan catatan internal, tunjukkan bahwa staff melihatnya tetapi pelapor dan `/track` tidak.
5. Chart.js butuh koneksi internet saat demo; jika tidak ada, jelaskan fallback tabel tetap tersedia.

## 6. Daftar File Pendukung

- `README.md` — instalasi, akun demo, dan daftar rute penting.
- `docs/04-TASKS.md` — checklist pengerjaan langkah 1–15.
- `docs/06-HASIL-AUDIT.md` — hasil audit kesesuaian + catatan tindak lanjut perbaikan.
- `docs/07-API.md` — referensi REST API (endpoint, autentikasi, contoh request/response, kode HTTP).
