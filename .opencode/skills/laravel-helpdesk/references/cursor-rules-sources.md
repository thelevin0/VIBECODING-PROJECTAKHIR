# Sumber aturan Cursor yang diadaptasi

Skill ini berasal dari <https://github.com/PatrickJS/awesome-cursorrules> (lisensi CC0-1.0). Berikut aturan yang dipakai dan penyesuaiannya untuk proyek helpdesk.

| Aturan Cursor asli | URL | Penyesuaian di proyek ini |
|---|---|---|
| Laravel (PHP 8.3) | `rules/laravel-php-83-cursorrules-prompt-file.mdc` | Proyek memakai **Laravel 11 / PHP 8.2+**, bukan paket Spatie. Bagian *package development* tidak dipakai; yang diambil: PSR-12, penamaan konsisten, typed properties, dependency injection, testing, dan dokumentasi. |
| Laravel (TALL Stack) | `rules/laravel-tall-stack-best-practices-cursorrules-prom.mdc` | Proyek memakai **Blade + Alpine.js + Tailwind**, **tanpa Livewire** dan tanpa Luvi UI. Bagian Livewire, Laravel Mix, dan API versioning tidak diterapkan apa adanya. |
| Anti-Over-Engineering | `rules/anti-overengineering.mdc` | Diadaptasi menjadi bagian "Disiplin perubahan" dan skill terpisah `anti-overengineering`. |

Prinsip yang tetap dipertahankan dari ketiga sumber:

1. Ikuti konvensi framework dan struktur direktori yang sudah ada.
2. Validasi Form Request, otorisasi Policy, logika bisnis di Service.
3. Eloquent/query builder, migration/seeder, transaksi database, eager loading, pagination.
4. JS kecil dekat markup, Tailwind utility classes, desain responsif.
5. Uji dengan PHPUnit; jalankan tes sebelum selesai.
6. Ubah hanya yang diminta; solusi sederhana lebih dulu; tanya bila ragu.

Aturan tambahan yang **khusus proyek ini** (tidak berasal dari repo Cursor) ada di `SKILL.md` bagian "Invarian proyek" dan berasal dari `AGENTS.md` serta `docs/00-KETENTUAN-TUGAS.md`.
