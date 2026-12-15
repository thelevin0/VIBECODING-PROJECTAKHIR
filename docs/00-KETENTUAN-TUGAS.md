# Ketentuan Resmi Tugas — Tema 4: Helpdesk & Pengaduan Layanan (Campus Helpdesk System)

Dokumen ini menjadi acuan tunggal untuk audit kesesuaian proyek. Sumber: ketentuan tugas yang diberikan pada mahasiswa. Status implementasi dinilai di `docs/06-HASIL-AUDIT.md`.

## 1. Skenario Bisnis

- Pelaporan kerusakan fasilitas (Gedung/IT).
- Pelacakan status tiket (Open, In Progress, Resolved).
- Pemantauan SLA (Service Level Agreement).

## 2. Fitur Wajib

- Klien App untuk Pelapor dan Teknisi.
- REST API dengan state machine tiket.
- Database pengaduan.

## 3. The 30% Hard Problem (bobot penilaian terbesar)

**Fokus:** Race Conditions pada status tiket dan pelacakan jejak audit (audit trail).

**Tantangan:** dua admin/teknisi mencoba mengambil atau mengubah status tiket yang sama secara bersamaan. Siapa yang berhasil?

**Solusi yang dicari:** perlindungan terhadap *Lost Update Anomaly*. Sistem harus mencatat secara atomik (siapa melakukan apa, kapan) dan menolak perubahan jika versi tiket sudah kadaluarsa saat data dikirim.

## 4. Daftar Pemeriksaan Audit

1. Kategori/laporan kerusakan fasilitas Gedung dan IT tersedia.
2. Status tiket Open, In Progress, Resolved, dan transisi yang valid (state machine: transisi ilegal ditolak, misalnya Open langsung ke Resolved).
3. SLA: ada batas waktu per prioritas (`due_at`), indikator tiket terlambat (*overdue*), dan tampilan pemantauan SLA untuk teknisi/admin.
4. REST API (JSON) lengkap: autentikasi (Sanctum/token), CRUD tiket, endpoint ambil tiket (*claim*), ubah status, komentar, dan riwayat audit, dengan kode HTTP yang benar (401, 403, 404, 409, 422).
5. Klien untuk Pelapor dan Teknisi, dengan tampilan dan hak akses berbeda.
6. Optimistic locking: ada kolom `version` di tabel `tickets`, dan setiap update status mengirim `version` yang dibaca klien.
7. Update memakai kondisi atomik (`UPDATE ... WHERE id = ? AND version = ?` lalu cek *affected rows*), bukan baca-lalu-tulis biasa. Bila versi tidak cocok, API mengembalikan **409 Conflict** beserta data tiket terbaru.
8. Audit trail ditulis dalam satu DB *transaction* yang sama dengan perubahan status (siapa, aksi, status lama, status baru, versi, waktu, IP bila ada). Tabel audit tidak boleh bisa diubah atau dihapus lewat aplikasi.
9. Ada test konkurensi yang membuktikan: dua permintaan bersamaan pada tiket yang sama, hanya satu yang berhasil dan satu lagi mendapat 409.
10. Dokumentasi API (daftar endpoint, contoh request/response) tersedia.

## 5. Aturan Audit

- Audit dilakukan dengan membaca kode, migration, route, controller, model, policy, seeder, view, dan test yang ada.
- Hasil audit **tidak boleh** disertai perubahan kode pada tahap pelaporan; perbaikan dilakukan setelah laporan disetujui.
- Setiap temuan wajib mencantumkan bukti berupa path file dan nomor baris.
- Karena poin 6–9 merupakan inti *Hard Problem*, prioritas perbaikan diurutkan dari sana.
