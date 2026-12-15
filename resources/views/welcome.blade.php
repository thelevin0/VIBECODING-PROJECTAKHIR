<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Helpdesk') }} — Helpdesk & Pengaduan Layanan</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-6 lg:px-8">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm">
                            <x-icon name="ticket" class="h-5 w-5" />
                        </span>
                        <span class="text-sm font-semibold text-slate-900 sm:text-base">Helpdesk Layanan</span>
                    </a>
                    <nav class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs sm:gap-5 sm:text-sm" aria-label="Navigasi publik">
                        <a href="{{ route('faq.index') }}" class="text-slate-500 transition-colors duration-150 hover:text-slate-900">FAQ</a>
                        <a href="{{ route('track') }}" class="text-slate-500 transition-colors duration-150 hover:text-slate-900">Lacak Pengaduan</a>
                        @guest
                            <a href="{{ route('login') }}" class="text-slate-500 transition-colors duration-150 hover:text-slate-900">Masuk</a>
                            <x-button :href="route('register')" size="sm" class="px-4 py-2">Daftar</x-button>
                        @endguest
                        @auth
                            <x-button :href="route('dashboard')" size="sm" class="px-4 py-2">Dashboard</x-button>
                        @endauth
                    </nav>
                </div>
            </header>

            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-24">
                    <div class="page-enter grid gap-10 lg:grid-cols-2 lg:items-center lg:gap-16">
                        <div>
                            <p class="mb-4 text-xs font-semibold uppercase tracking-widest text-indigo-600">Satu pintu pengaduan kampus</p>
                            <h1 class="text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                                Sampaikan kendala layanan, pantau sampai selesai.
                            </h1>
                            <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                                Kirim pengaduan, permintaan bantuan, atau saran. Anda boleh mengirim secara anonim
                                dan memantau statusnya kapan saja hanya dengan nomor tiket dan kode lacak.
                            </p>
                            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                <x-button :href="route('anonymous.create')" size="lg" class="w-full sm:w-auto">
                                    <x-icon name="plus" class="h-4 w-4" />
                                    Buat Pengaduan
                                </x-button>
                                <x-button :href="route('track')" variant="secondary" size="lg" class="w-full sm:w-auto">
                                    <x-icon name="search" class="h-4 w-4" />
                                    Lacak Pengaduan
                                </x-button>
                            </div>
                            <p class="mt-5 flex items-center gap-1.5 text-xs text-slate-500">
                                <x-icon name="shield" class="h-4 w-4 text-indigo-500" />
                                Identitas pelapor anonim tidak pernah ditampilkan ke teknisi.
                            </p>
                        </div>

                        <div class="ui-card p-6 sm:p-8">
                            <h2 class="text-base font-semibold text-slate-900">Bagaimana cara kerjanya?</h2>
                            <p class="mt-1 text-sm text-slate-500">Tiga langkah sederhana dari laporan sampai tanggapan resmi.</p>
                            <ol class="mt-7 space-y-7">
                                <li class="flex gap-4">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">1</span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Kirim laporan</p>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Pilih unit layanan, jenis laporan, dan lampirkan bukti jika ada.</p>
                                    </div>
                                </li>
                                <li class="flex gap-4">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">2</span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Simpan kode tiket</p>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Nomor tiket dan kode lacak ditampilkan sekali. Simpan baik-baik.</p>
                                    </div>
                                </li>
                                <li class="flex gap-4">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">3</span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Pantau penanganan</p>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Lihat status, timeline, dan tanggapan resmi dari unit terkait.</p>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </div>

                    <section class="page-enter mx-auto mt-16 max-w-3xl sm:mt-20" aria-labelledby="faq-ringkas">
                        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h2 id="faq-ringkas" class="text-xl font-semibold tracking-tight text-slate-900">Pertanyaan umum</h2>
                                <p class="mt-1 text-sm text-slate-500">Hal yang paling sering ditanyakan pengguna.</p>
                            </div>
                            <a href="{{ route('faq.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 transition-colors duration-150 hover:text-indigo-700">
                                Lihat semua FAQ <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </div>
                        <div class="ui-card divide-y divide-slate-100 px-5 sm:px-6">
                            <details class="group py-4">
                                <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-medium text-slate-900 marker:hidden">
                                    Apakah laporan bisa dikirim tanpa identitas?
                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                                </summary>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">Ya. Pilih pengaduan anonim. Nama dan email kontak bersifat opsional, dan identitas Anda tidak ditampilkan ke teknisi.</p>
                            </details>
                            <details class="group py-4">
                                <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-medium text-slate-900 marker:hidden">
                                    Bagaimana cara melacak status laporan?
                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                                </summary>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">Gunakan halaman Lacak Pengaduan dengan memasukkan nomor tiket dan kode lacak yang Anda terima saat mengirim laporan.</p>
                            </details>
                            <details class="group py-4">
                                <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-medium text-slate-900 marker:hidden">
                                    Apa saja jenis laporan yang bisa dikirim?
                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                                </summary>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">Anda bisa mengirim pengaduan, permintaan bantuan, maupun saran. Semua akan diarahkan ke unit layanan terkait.</p>
                            </details>
                        </div>
                    </section>
                </div>
            </main>

            <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
                Helpdesk &amp; Pengaduan Layanan &middot; Tugas 4 &middot; Muhammad Raihan (19)
            </footer>
        </div>
    </body>
</html>
