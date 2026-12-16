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
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased"
          x-data="{
              navOpen: false,
              sidebarOpen: false,
              sidebarCollapsed: localStorage.getItem('adminSidebarCollapsed') === '1',
              toggleSidebarCollapsed() {
                  this.sidebarCollapsed = ! this.sidebarCollapsed;
                  localStorage.setItem('adminSidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
              }
          }">
        @php
            $showAdminSidebar = auth()->check()
                && auth()->user()->isAdmin()
                && (request()->routeIs('admin.*') || request()->routeIs('dashboard'));
        @endphp
        <div class="min-h-screen">
            @include('layouts.navigation')

            @if ($showAdminSidebar)
                @include('layouts.sidebar')
            @endif

            <div @if ($showAdminSidebar) :class="{ 'lg:pl-64': ! sidebarCollapsed }" @endif>
                @isset($header)
                    <header class="border-b border-slate-200 bg-white/80 backdrop-blur-sm">
                        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="page-enter mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    @foreach (['success' => 'success', 'error' => 'error', 'info' => 'info'] as $key => $type)
                        @if (session($key))
                            <div class="mb-5">
                                <x-alert :type="$type" :message="session($key)" />
                            </div>
                        @endif
                    @endforeach

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
