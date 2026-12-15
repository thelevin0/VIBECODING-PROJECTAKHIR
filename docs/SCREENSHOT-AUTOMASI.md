# Screenshot Otomatis untuk Demo

Skrip `scripts/screenshot.mjs` mengambil 12 screenshot yang tercantum di `README.md` dan `docs/screenshots/README.md` menggunakan Playwright.

## 1. Prasyarat

- Node.js 18 atau lebih baru. Cek dengan:

  ```powershell
  node -v
  ```

- Server Laravel sudah berjalan:

  ```powershell
  php artisan serve
  ```

- Database sudah bersih dan terisi data contoh:

  ```powershell
  php artisan migrate:fresh --seed
  ```

> Skrip **menambah 2 laporan demo**: satu laporan anonim untuk `03-kode-tiket.png`, dan satu laporan dari `user@example.com` yang lalu diselesaikan teknisi untuk `08-rating.png`. Jalankan setelah `migrate:fresh --seed` agar angka rekap tetap rapi.

## 2. Install Playwright

Perintah ini **tidak mengubah `package.json` dan `package-lock.json`**:

```powershell
npm install --no-save --package-lock=false playwright
npx playwright install chromium
```

Kalau unduhan Chromium gagal dengan `ECONNRESET`, **langkah `npx playwright install chromium` bisa dilewati**. Skrip otomatis memakai Microsoft Edge atau Google Chrome yang sudah terpasang di Windows.

> `npm install` tetap tidak mengubah `package.json` / `package-lock.json`. Pesan `changed 13 packages` hanya berarti isi folder `node_modules` diperbarui.

## 3. Jalankan

Dari folder proyek:

```powershell
node scripts/screenshot.mjs
```

Kalau alamatnya bukan `127.0.0.1:8000`:

```powershell
$env:BASE_URL = "http://192.168.1.7:8000"
node scripts/screenshot.mjs
```

Atau satu baris:

```powershell
BASE_URL=http://192.168.1.7:8000 node scripts/screenshot.mjs
```

Untuk memilih browser yang sudah terpasang secara eksplisit:

```powershell
$env:CHANNEL = "msedge"   # atau "chrome"
node scripts/screenshot.mjs
```

Kalau `CHANNEL` tidak diisi, skrip mencari otomatis `msedge.exe` lalu `chrome.exe` di path Windows standar, baru jatuh ke Chromium Playwright.

Kalau password seeder diubah lewat `SEED_PASSWORD`:

```powershell
$env:SEED_PASSWORD = "password-baru"
node scripts/screenshot.mjs
```

## 4. Hasil

File tersimpan di `docs/screenshots/`:

```text
01-landing.png          07-ubah-status.png
02-form-anonim.png      08-rating.png
03-kode-tiket.png       09-dashboard-admin.png
04-lacak.png            10-laporan-rekap.png
05-dashboard-user.png   11-kelola-data.png
06-panel-staff.png      12-tampilan-hp.png
```

Skrip memakai viewport ±1280 px, kecuali `12-tampilan-hp.png` yang memakai ±390 px. Semua screenshot diambil dengan `fullPage: true`.

## 5. Masalah umum

| Pesan | Solusi |
|---|---|
| `Cannot find module 'playwright'` | Ulangi `npm install --no-save --package-lock=false playwright` |
| `ECONNRESET` saat `npx playwright install chromium` | Unduhan 207 MB terputus. Pakai Edge/Chrome yang sudah ada: `$env:CHANNEL = "msedge"` lalu jalankan skrip, atau ulangi unduhan saat jaringan stabil. |
| `Executable doesn't exist` / browser tidak ditemukan | Set `$env:CHANNEL = "msedge"` / `"chrome"`, atau jalankan `npx playwright install chromium` |
| Timeout saat membuka halaman | Pastikan `php artisan serve` aktif dan `BASE_URL` sesuai |
| `Gagal membaca kode tiket` | Jalankan ulang setelah `php artisan migrate:fresh --seed` |
| Halaman kosong/asset tidak ber-load | Jalankan `npm run build` sekali, lalu ulangi sk |

## 6. Catatan

- `04-lacak.png` memakai tiket resolved dari seeder, sehingga tanggapan resmi dan timeline tetap terlihat.
- `08-rating.png` diambil **sebelum** tombol **Kirim Penilaian** ditekan, sehingga form penilaiannya tampil.
- Tidak ada endpoint API yang dipanggil; seluruh alur memakai antarmuka web yang sama seperti saat presentasi.
