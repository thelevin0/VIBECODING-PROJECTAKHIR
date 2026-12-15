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
| 1 | Guest | Buka `/` | Landing page, tombol pengaduan & lacak. (Screenshot `01-landing.png`) |
| 2 | Guest | Buka `/faq` | FAQ publik hanya menampilkan yang `is_published = true` |
| 3 | Guest | Isi `/report/anonymous` tanpa login | Form anonim; nama/email kontak opsional. (Screenshot `02-form-anonim.png`) |
| 4 | Sistem | Setelah submit | Halaman sekali-lihat: **nomor tiket + kode lacak**. Simpan/segera screenshot (`03-kode-tiket.png`) |
| 5 | Guest | Buka `/track`, masukkan kode tersebut | Status, tanggapan resmi, timeline. Tidak ada identitas/catatan internal. (Screenshot `04-lacak.png`) |
| 6 | Teknisi | Login `petugas@example.com` → menu **Panel Teknisi** | Hanya tiket unit IT yang tampil. (Screenshot `06-panel-staff.png`) |
| 7 | Staff | Buka tiket baru → ubah status ke `in_progress`, lalu `resolved` | Field tanggapan resmi muncul dinamis; isi, simpan; cek timeline bertambah. (Screenshot `07-ubah-status.png`) |
| 8 | User | Login `user@example.com` → `/tickets` → buka tiket | Lihat tanggapan resmi, isi **Beri Penilaian** 1–5 + feedback. (Screenshot `08-rating.png`) |
| 9 | Staff | Buka lagi detail tiket yang sama | Penilaian pelapor tampil; form rating tidak muncul lagi |
| 10 | Admin | Login `admin@example.com` → `/dashboard` | Kartu status + rekap per jenis & unit. (Screenshot `09-dashboard-admin.png`) |
| 11 | Admin | Menu **Kelola Data → Laporan Rekap** | Grafik + tabel; coba filter tanggal. (Screenshot `10-laporan-rekap.png`) |
| 12 | Admin | Kelola user/unit, coba hapus unit “Akademik” | Muncul pesan penolakan karena masih dipakai laporan/teknisi. (Screenshot `11-kelola-data.png`) |
| 13 | Semua | Buka di HP / viewport ±390 px | Menu responsif, kartu dan tabel tetap terbaca. (Screenshot `12-tampilan-hp.png`) |

> Jika ingin alur rating terlihat lebih jelas, login sebagai `user@example.com` kirim laporan biasa terlebih dahulu, lalu staff menyelesaikannya. Tiket contoh dari seeder juga sudah ada yang berstatus `resolved`.

## 3. Penjelasan Singkat Arsitektur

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

## 4. Tip Sebelum Presentasi

1. Jalankan `php artisan migrate:fresh --seed` agar data contoh bersih dan angka rekap mudah dijelaskan.
2. Jalankan `php artisan test` di depan kelas untuk menunjukkan 132 tes lulus (termasuk aturan bisnis, audit, konkurensi, REST API, SLA, dan taksonomi Gedung/IT).
3. Ingat: kode lacak **hanya tampil sekali** — jangan refresh sebelum screenshots selesai.
4. Jika menunjukkan catatan internal, tunjukkan bahwa staff melihatnya tetapi pelapor dan `/track` tidak.
5. Chart.js butuh koneksi internet saat demo; jika tidak ada, jelaskan fallback tabel tetap tersedia.

## 5. Daftar File Pendukung

- `README.md` — instalasi, akun demo, rute, dan daftar tangkapan layar.
- `docs/screenshots/` — tempat menyimpan `01-landing.png` … `12-tampilan-hp.png` sesuai tabel di README.
- `docs/04-TASKS.md` — checklist pengerjaan langkah 1–15.
- `docs/06-HASIL-AUDIT.md` — hasil audit kesesuaian + catatan tindak lanjut perbaikan.
- `docs/07-API.md` — referensi REST API (endpoint, autentikasi, contoh request/response, kode HTTP).
