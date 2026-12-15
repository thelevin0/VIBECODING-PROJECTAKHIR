<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
            <header class="px-4 py-5 sm:px-6">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition-colors duration-150 hover:text-indigo-600">
                    <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
                    Kembali ke beranda
                </a>
            </header>

            <main class="flex flex-1 items-center justify-center px-4 pb-10">
                <div class="page-enter ui-card w-full max-w-2xl p-6 sm:p-8">
                    @foreach (['success' => 'success', 'error' => 'error'] as $key => $type)
                        @if (session($key))
                            <div class="mb-5">
                                <x-alert :type="$type" :message="session($key)" />
                            </div>
                        @endif
                    @endforeach

                    {{ $slot }}
                </div>
            </main>

            <footer class="px-4 py-5 text-center text-xs text-slate-400">
                Helpdesk &amp; Pengaduan Layanan
            </footer>
        </div>
    </body>
</html>
