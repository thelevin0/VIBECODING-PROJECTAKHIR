/**
 * Screenshot otomatis untuk docs/screenshots/.
 *
 * Jalankan setelah server Laravel aktif dan database sudah di-seed:
 *   node scripts/screenshot.mjs [baseUrl]
 *
 * Contoh:
 *   node scripts/screenshot.mjs
 *   BASE_URL=http://192.168.1.7:8000 node scripts/screenshot.mjs
 *   CHANNEL=msedge node scripts/screenshot.mjs
 */

import { access, mkdir } from 'node:fs/promises';
import path from 'node:path';

let chromium;
try {
  ({ chromium } = await import('playwright'));
} catch {
  console.error(
    'Playwright belum terinstall. Jalankan:\n' +
    '  npm install --no-save --package-lock=false playwright\n' +
    '  npx playwright install chromium'
  );
  process.exit(1);
}

const baseUrl = (process.env.BASE_URL || process.argv[2] || 'http://127.0.0.1:8000')
  .replace(/\/+$/, '');
const password = process.env.SEED_PASSWORD || 'password';
const outDir = path.resolve('docs/screenshots');
const desktopViewport = { width: 1280, height: 900 };
const mobileViewport = { width: 390, height: 844 };
const requestedChannel = (process.env.CHANNEL || '').toLowerCase();
const browserCandidates = [
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
  'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
];

await mkdir(outDir, { recursive: true });

async function exists(filePath) {
  try {
    await access(filePath);
    return true;
  } catch {
    return false;
  }
}

async function launchBrowser() {
  if (requestedChannel && requestedChannel !== 'chromium') {
    console.log(`Memakai channel: ${requestedChannel}`);
    return chromium.launch({ headless: true, channel: requestedChannel });
  }

  for (const executablePath of browserCandidates) {
    if (await exists(executablePath)) {
      console.log(`Memakai browser: ${executablePath}`);
      return chromium.launch({ headless: true, executablePath });
    }
  }

  console.log('Memakai Chromium bawaan Playwright...');
  return chromium.launch({ headless: true });
}

function urlFor(pathname) {
  return new URL(pathname, `${baseUrl}/`).href;
}

async function open(page, pathname, readyText) {
  await page.goto(urlFor(pathname), { waitUntil: 'domcontentloaded' });
  if (readyText) {
    await page.getByText(readyText, { exact: false }).first().waitFor({ timeout: 15_000 });
  }
}

async function shot(page, fileName) {
  await page.screenshot({ path: path.join(outDir, fileName), fullPage: true });
  console.log(`✓ ${fileName}`);
}

async function valueBelow(page, label) {
  return (await page.getByText(label, { exact: true }).locator('..').locator('p').last().innerText()).trim();
}

async function readTicketCodes(page) {
  const ticketNumber = await valueBelow(page, 'Nomor Tiket');
  const trackingCode = await valueBelow(page, 'Kode Lacak');

  if (!/^HD-\d{8}-\d{4}$/.test(ticketNumber) || !/^[A-Z0-9]{8}$/.test(trackingCode)) {
    throw new Error(`Gagal membaca kode tiket. Dapat: ${ticketNumber} / ${trackingCode}`);
  }

  return { ticketNumber, trackingCode };
}

async function login(browser, email) {
  const context = await browser.newContext({ viewport: desktopViewport });
  const page = await context.newPage();

  await open(page, '/login', 'Masuk ke Akun Anda');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Kata Sandi').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 15_000 });
  await page.getByText('Dashboard', { exact: false }).first().waitFor({ timeout: 15_000 });

  return { context, page };
}

async function fillTicketForm(page, { unit, category, title, description }) {
  await page.getByLabel('Unit Layanan').selectOption({ label: unit });
  if (category) {
    await page.getByLabel('Kategori (opsional)').selectOption({ label: category });
  }
  await page.getByLabel('Prioritas').selectOption('medium');
  await page.getByLabel('Judul Laporan').fill(title);
  await page.getByLabel('Deskripsi').fill(description);
}

async function changeStatus(page, pathname, status, officialResponse) {
  await open(page, pathname, 'Aksi Penanganan');
  await page.getByLabel('Ubah Status').selectOption(status);

  if (status === 'resolved') {
    await page.getByLabel(/Tanggapan Resmi/).fill(officialResponse);
  }

  await Promise.all([
    page.waitForResponse((response) =>
      response.url().includes('/status') && response.request().method() === 'POST'),
    page.getByRole('button', { name: 'Simpan Status' }).click(),
  ]);

  await open(page, pathname, 'Aksi Penanganan');
}

async function createAndResolveTicket(userPage, staffPage) {
  await open(userPage, '/tickets/create', 'Buat Laporan Baru');
  await fillTicketForm(userPage, {
    unit: 'Sistem Informasi / IT',
    category: 'Kerusakan IT & Jaringan',
    title: 'Screenshot demo penilaian pelapor',
    description: 'Laporan contoh untuk menampilkan form penilaian setelah laporan selesai.',
  });
  await userPage.getByRole('button', { name: 'Kirim Laporan' }).click();
  await userPage.getByText('Laporan Anonim Berhasil Dikirim').waitFor({ timeout: 15_000 });

  const { ticketNumber } = await readTicketCodes(userPage);

  await open(userPage, '/tickets', 'Daftar Laporan');
  const row = userPage.locator('table tbody tr', { hasText: ticketNumber }).first();
  const href = await row.locator('a').first().getAttribute('href');
  if (!href) {
    throw new Error(`Tidak menemukan tautan untuk tiket ${ticketNumber}`);
  }

  const userPath = new URL(href, `${baseUrl}/`).pathname;
  const adminPath = userPath.replace(/^\/tickets\//, '/admin/tickets/');

  await changeStatus(staffPage, adminPath, 'in_progress');
  await changeStatus(staffPage, adminPath, 'resolved', 'Sudah diperbaiki dan diverifikasi oleh teknisi.');

  return userPath;
}

let browser;
try {
  browser = await launchBrowser();
} catch (error) {
  console.error(
    'Gagal meluncurkan browser.\n' +
    'Coba pakai Edge/Chrome yang sudah terpasang:\n' +
    '  $env:CHANNEL = "msedge"\n' +
    '  node scripts/screenshot.mjs\n' +
    'Atau unduh Chromium: npx playwright install chromium\n' +
    `Detail: ${error.message}`
  );
  process.exit(1);
}

const contexts = [];

try {
  console.log(`Base URL: ${baseUrl}`);

  // Halaman publik.
  const guestContext = await browser.newContext({ viewport: desktopViewport });
  contexts.push(guestContext);
  const guest = await guestContext.newPage();

  await open(guest, '/', 'Buat Pengaduan');
  await shot(guest, '01-landing.png');

  await open(guest, '/report/anonymous', 'Kirim Pengaduan Anonim');
  await shot(guest, '02-form-anonim.png');

  await fillTicketForm(guest, {
    unit: 'Sistem Informasi / IT',
    category: 'Kerusakan IT & Jaringan',
    title: 'Screenshot demo pengaduan anonim',
    description: 'Laporan contoh untuk menampilkan nomor tiket dan kode lacak sekali lihat.',
  });
  await guest.getByRole('button', { name: 'Kirim Laporan' }).click();
  await guest.getByText('Laporan Anonim Berhasil Dikirim').waitFor({ timeout: 15_000 });
  await shot(guest, '03-kode-tiket.png');

  // Admin: dashboard, rekap, kelola data, dan tiket resolved sebagai sumber 04.
  const admin = await login(browser, 'admin@example.com');
  contexts.push(admin.context);

  await open(admin.page, '/dashboard', 'Dashboard');
  await shot(admin.page, '09-dashboard-admin.png');

  await open(admin.page, '/admin/reports', 'Laporan Rekap Pengaduan');
  await shot(admin.page, '10-laporan-rekap.png');

  await open(admin.page, '/admin/service-units', 'Kelola Unit Layanan');
  await shot(admin.page, '11-kelola-data.png');

  await open(admin.page, '/admin/tickets?status=resolved', 'Daftar Laporan');
  await admin.page.locator('table tbody a').first().click();
  await admin.page.getByText('Detail Laporan', { exact: false }).first().waitFor({ timeout: 15_000 });
  const tracked = await readTicketCodes(admin.page);

  // Lacak tiket yang sudah punya tanggapan resmi dan timeline.
  await open(guest, '/track', 'Lacak Pengaduan');
  await guest.getByLabel('Nomor Tiket').fill(tracked.ticketNumber);
  await guest.getByLabel('Kode Lacak').fill(tracked.trackingCode);
  await guest.getByRole('button', { name: 'Lacak' }).click();
  await guest.getByText('Hasil Lacak Pengaduan').waitFor({ timeout: 15_000 });
  await shot(guest, '04-lacak.png');

  // User: dashboard.
  const user = await login(browser, 'user@example.com');
  contexts.push(user.context);
  await open(user.page, '/dashboard', 'Dashboard');
  await shot(user.page, '05-dashboard-user.png');

  // Teknisi: panel dan form status.
  const staff = await login(browser, 'petugas@example.com');
  contexts.push(staff.context);

  await open(staff.page, '/admin/tickets', 'Panel Penanganan Teknisi');
  await shot(staff.page, '06-panel-staff.png');

  await staff.page.locator('table tbody a').first().click();
  await staff.page.getByLabel('Ubah Status').selectOption('resolved');
  await staff.page.getByText('Tanggapan Resmi (wajib untuk Selesai)').waitFor({ timeout: 10_000 });
  await shot(staff.page, '07-ubah-status.png');

  // Form rating: buat tiket user, selesaikan teknisi, lalu buka sebagai pelapor.
  const ratingPath = await createAndResolveTicket(user.page, staff.page);
  await open(user.page, ratingPath, 'Beri Penilaian');
  await shot(user.page, '08-rating.png');

  // Tampilan mobile.
  const mobileContext = await browser.newContext({
    viewport: mobileViewport,
    deviceScaleFactor: 1,
    isMobile: true,
    hasTouch: true,
  });
  contexts.push(mobileContext);
  const mobilePage = await mobileContext.newPage();
  await open(mobilePage, '/', 'Buat Pengaduan');
  await shot(mobilePage, '12-tampilan-hp.png');

  console.log('\nSelesai. 12 screenshot tersimpan di docs/screenshots/.');
} finally {
  for (const context of contexts) {
    await context.close().catch(() => {});
  }
  await browser.close();
}
