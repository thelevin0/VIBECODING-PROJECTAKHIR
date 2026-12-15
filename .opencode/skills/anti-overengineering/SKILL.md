---
name: Anti Over-Engineering
description: Gunakan sebelum mengubah atau meninjau kode untuk menjaga perubahan tetap minimal, sederhana, dan tepat sesuai permintaan — menghindari abstraksi dan dependency yang tidak perlu.
---

# Anti-Over-Engineering

Diadaptasi dari aturan Cursor `anti-overengineering.mdc` dalam [awesome-cursorrules](https://github.com/PatrickJS/awesome-cursorrules) (CC0-1.0).

## Aturan utama

- Ubah **hanya** yang diminta.
- Pilih solusi **paling sederhana** yang benar.
- Bila ragu, **tanya** sebelum menambah komponen atau mengambil keputusan baru.

## Yang dilarang

- Mengubah kode yang tidak diminta.
- Menambah abstraksi tanpa kebutuhan nyata.
- Mengimpor dependency baru tanpa alasan yang jelas.
- Menulis ulang seluruh file hanya untuk perubahan kecil.
- Menambah penanganan error untuk skenario yang tidak mungkin terjadi.

## Sebelum selesai

1. Periksa daftar file yang berubah: semuanya harus berkaitan dengan permintaan.
2. Cari alternatif yang lebih sederhana; pilih itu bila tersedia.
3. Pastikan tidak ada file atau konfigurasi yang tersentuh tanpa sengaja.
4. Jalankan tes yang relevan (di proyek ini: `php artisan test`) sebelum melaporkan selesai.
