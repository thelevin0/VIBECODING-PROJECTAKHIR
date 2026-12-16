# PRD — Helpdesk & Pengaduan Layanan

## Tujuan
Menyediakan satu pintu bagi mahasiswa/pengguna untuk (1) meminta bantuan atas kendala layanan,
(2) mengadukan keluhan kualitas layanan kampus, dan (3) memberi saran, serta memantau
penanganannya secara transparan sampai ada tanggapan resmi dari unit terkait.

## Jenis Laporan (field `type`)
| Type | Arti | Contoh |
|------|------|--------|
| complaint | Pengaduan keluhan kualitas layanan | Pelayanan loket lambat, petugas tidak ramah |
| help_request | Permintaan bantuan / kendala teknis | Tidak bisa login SIAKAD, KRS error |
| suggestion | Saran / masukan | Usul jam layanan diperpanjang |

## Unit Layanan yang Diadukan (tabel `service_units`)
Contoh seed: Akademik, Perpustakaan, Keuangan, **Gedung & Fasilitas**, Sistem Informasi / IT,
Kemahasiswaan, Lainnya. Setiap unit punya teknisi (role `staff`) yang menanganinya.
Pengaduan otomatis diarahkan ke unit yang dipilih pelapor. Taksonomi kerusakan fasilitas
diformalkan lewat kategori **`Kerusakan Gedung & Fasilitas`** dan **`Kerusakan IT & Jaringan`**
(lihat `CategorySeeder`), sehingga kedua skenario Gedung dan IT bisa dipilih pelapor secara eksplisit.

## Peran (Role)
| Role  | Hak Akses |
|-------|-----------|
| guest | Lihat FAQ, kirim pengaduan anonim, lacak status dengan nomor tiket + kode lacak |
| user  | Daftar/login, buat laporan, lihat laporan sendiri, balas komentar, beri rating, baca FAQ |
| staff (teknisi) | Lihat laporan unitnya, ubah status, balas, catatan internal, isi tanggapan resmi (**tidak boleh membuat laporan**) |
| admin | Semua akses staff + kelola user, unit, kategori, FAQ, tugaskan/pindahkan laporan, laporan rekap (**tidak boleh membuat laporan**) |

## Fitur Utama (MVP)
1. Autentikasi (register, login, logout) dengan role user/staff/admin.
2. Buat laporan: jenis, unit layanan, kategori, judul, deskripsi, prioritas, tanggal kejadian,
   lampiran bukti (gambar/PDF maks 2 MB), opsi "kirim sebagai anonim".
3. Nomor tiket otomatis, contoh `HD-20261118-0001`, plus `tracking_code` acak (untuk pelapor anonim).
4. Halaman **Lacak Pengaduan** publik: input nomor tiket + kode lacak, tampil status & timeline.
5. Daftar laporan + filter (jenis, unit, status, prioritas) + pencarian.
6. Detail laporan: komentar, lampiran, timeline riwayat status.
7. Alur status: `open` → `in_progress` → `resolved` → `closed` (atau `rejected` dengan alasan).
8. **Tanggapan resmi / tindak lanjut**: staff mengisi `official_response` saat menandai resolved.
9. Penugasan ke petugas (admin) dan pemindahan antar-unit bila salah tujuan.
10. Dashboard per role: jumlah per status, per jenis, laporan terbaru.
11. Kelola unit layanan, kategori, FAQ, user (admin).
12. FAQ publik.
13. Rating & feedback setelah `resolved`.
14. **Laporan rekap** (admin): jumlah pengaduan per unit, per jenis, per periode (bulan), rata-rata
    waktu penyelesaian, rata-rata rating. Tampil tabel + grafik sederhana.
15. **SLA**: batas waktu per prioritas (`due_at`), indikator "Terlambat" pada tiket aktif, dan halaman
    pemantauan untuk teknisi/admin (termasuk tiket yang akan jatuh tempo).

## Fitur Tambahan (opsional)
- Notifikasi email saat status berubah
- Export rekap ke PDF/Excel

## Aturan Bisnis
- Pembuatan laporan (web dan `POST /api/tickets`) hanya untuk role `user` (pelapor); staff dan admin ditolak `403`.
- User hanya melihat laporan miliknya; staff hanya laporan unitnya; admin semua.
- Pelapor anonim: `user_id` null, identitas tidak ditampilkan ke staff; hanya bisa lacak via kode.
- Laporan `closed` tidak bisa dibalas lagi.
- Status `resolved` wajib mengisi `official_response`; `rejected` wajib mengisi alasan (note).
- Setiap perubahan status tercatat di `ticket_histories`.
- Rating hanya sekali per laporan dan hanya setelah `resolved`.
- Catatan internal (`is_internal`) tidak boleh terlihat oleh pelapor.

## Non-Fungsional
- Responsif, validasi input, proteksi CSRF, hash password, validasi tipe & ukuran file upload.
