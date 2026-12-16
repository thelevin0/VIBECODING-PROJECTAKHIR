# REQUIREMENTS

Dokumen ini merangkum **aturan bisnis**, **spesifikasi**, dan **skenario** proyek **Campus Helpdesk System (Helpdesk & Pengaduan Layanan)** berdasarkan dokumen di `docs/` dan implementasi kode yang ada. Sumber utama: `docs/00-KETENTUAN-TUGAS.md`, `docs/01-PRD.md`, `docs/02-DATABASE.md`.

## 1. Konteks dan Skenario Bisnis

- Tugas kuliah (Tema 4). Aplikasi web satu pintu untuk mengirim **pengaduan**, **permintaan bantuan**, dan **saran** layanan kampus, serta memantau penanganan sampai ada **tanggapan resmi** dari unit terkait.
- Pelapor dapat mengirim laporan **secara anonim** dan melacak status hanya dengan **nomor tiket + kode lacak**.
- Petugas/teknisi per **unit layanan** menangani laporan unitnya dan memberikan tanggapan resmi; admin mengelola sistem dan melihat rekap.
- Skenario bisnis (sesuai ketentuan):
  - Pelaporan kerusakan fasilitas (Gedung/IT).
  - Pelacakan status tiket: **Open, In Progress, Resolved** (ditambah status lain yang diimplementasikan: `closed`, `rejected` sesuai alur sistem).
  - Pemantauan **SLA** (batas waktu per prioritas, indikator keterlambatan, tampilan pemantauan).

## 2. Jenis Laporan (`type`)

| Nilai | Arti | Contoh |
|---|---|---|
| `complaint` | Pengaduan keluhan kualitas layanan | Pelayanan lambat, sikap petugas tidak ramah |
| `help_request` | Permintaan bantuan/kendala teknis | Tidak bisa login, KRS error |
| `suggestion` | Saran/masukan | Usul jam layanan diperpanjang |

## 3. Peran dan Hak Akses (ringkas)

| Peran | Hak akses utama |
|---|---|
| **guest** (tanpa login) | Lihat FAQ publik, kirim pengaduan anonim, lacak dengan nomor tiket + kode lacak (`/track`) |
| **user** | Daftar/login, buat laporan (termasuk lampiran), lihat laporan sendiri, komentar, beri rating & feedback setelah `resolved` |
| **staff/teknisi** | Melihat laporan **unitnya saja** (kecuali hak admin), filter/pencarian, ubah status sesuai aturan, isi tanggapan resmi, tulis catatan internal (tidak terlihat pelapor) |
| **admin** | Semua akses teknisi + assign/pindah unit, kelola unit/kategori/FAQ/pengguna, dashboard dan laporan rekap |

Istilah antarmuka pada panel menggunakan **“Teknisi”** untuk peran penanganan di bagian panel (nilai peran sistem tetap `staff` pada data/seeder yang ada).

## 4. Alur dan Aturan Status Tiket

- Alur umum: `open → in_progress → resolved → closed` atau `open/in_progress → rejected` (dengan alasan). **State machine** diterapkan di aplikasi: transisi ilegal ditolak.
- `resolved` **wajib** `official_response`; `rejected` **wajib** alasan (dicatat melalui alur yang ditentukan sistem).
- Setiap perubahan status tercatat di **`ticket_histories`** (audit). Penulisan audit dilakukan dalam konteks yang sama dengan perubahan terkait sesuai implementasi layanan.
- Laporan dengan status **`closed`** tidak dapat dibalas lagi (komentar dinonaktifkan oleh aturan aplikasi).
- Rating **1–5** dan feedback hanya **sekali** per laporan, hanya oleh **pelapor**, dan hanya saat status **`resolved`**.

## 5. Anonimitas dan Pelacakan

- Pelapor anonim: `user_id` bernilai `null`; identitas tidak ditampilkan ke staf/teknisi maupun publik.
- Nomor tiket format contoh `HD-YYYYMMDD-0001`, ditambah `tracking_code` acak (8 karakter) untuk pelacakan publik.
- `tracking_code` **ditampilkan satu kali** saat submit laporan anonim (pada alur web yang ada).
- Halaman lacak (`/track`) **tidak** menampilkan catatan internal.

## 6. SLA

- `due_at` dihitung otomatis saat pembuatan tiket berdasarkan prioritas (konfigurasi aplikasi, mis. urgent 4 jam, high 8 jam, medium 24 jam, low 72 jam — sesuai `config/sla.php` / implementasi saat ini).
- Tiket aktif yang melewati batas waktu ditandai **terlambat**; tersedia tampilan/pemantauan SLA untuk teknisi/admin pada menu yang disediakan aplikasi.

## 7. Optimistic Locking dan Konflik (Hard Problem)

- Setiap tiket memiliki kolom **`version`** (integer). Klien yang mengubah data tiket harus mengirim **`version`** terakhir yang diketahui.
- Pembaruan dilakukan secara **kondisional/atomik** (pola `UPDATE ... WHERE id = ? AND version = ?` dan pemeriksaan baris terpengaruh) agar mencegah *lost update*.
- Jika versi sudah kadaluarsa, permintaan dianggap konflik: pada **klien web** ditampilkan pesan konflik dan data terbaru dimuat ulang sesuai alur aplikasi; pada **REST API** mengembalikan **HTTP 409** beserta data tiket terbaru (sesuai `docs/07-API.md`).

## 8. Audit Trail

- Perubahan penting (termasuk perubahan status, penugasan/pemindahan sesuai implementasi) dicatat di `ticket_histories` dengan informasi pelaku, status lama/baru, versi terkait, waktu, dan catatan/IP bila ada sesuai skema.
- Data audit bersifat **append-only** pada level aplikasi (tidak disediakan operasi ubah/hapus audit melalui aplikasi).

## 9. Taksonomi (contoh implementasi)

- Unit layanan mencakup antara lain **Gedung & Fasilitas** dan **Sistem Informasi / IT** dengan kategori kerusakan eksplisit seperti **Kerusakan Gedung & Fasilitas** dan **Kerusakan IT & Jaringan** (sesuai seeder/migrasi yang ada).

## 10. API (REST) — ringkas

Aplikasi menyediakan **REST API JSON** (Sanctum) untuk operasi yang didokumentasikan di `docs/07-API.md` (login token, tiket, komentar, histori, dsb.). **Catatan:** antarmuka **web** utama menggunakan **Blade yang dirender melalui controller Laravel**, **bukan** dengan memanggil REST API dari frontend browser sebagai jalur utama.

## 11. Batasan Dokumen Ini

Spesifikasi teknis detail (skema tabel lengkap, daftar route, contoh payload API) ada di `docs/02-DATABASE.md`, `docs/03-ROUTES-DAN-HALAMAN.md`, `docs/07-API.md`, dan kode sumber. 

