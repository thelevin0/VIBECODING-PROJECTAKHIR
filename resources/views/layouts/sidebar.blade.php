{{-- Sidebar desktop (khusus admin, bisa ditampilkan/disembunyikan) --}}
<aside id="admin-sidebar-desktop" x-show="! sidebarCollapsed"
       class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white shadow-sm lg:flex">
    <div class="flex h-16 items-center gap-2 border-b border-slate-100 px-5">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
            <x-icon name="sparkles" class="h-4 w-4" />
        </span>
        <span class="text-sm font-semibold text-slate-900">Panel Kerja</span>
        <button type="button" x-on:click="toggleSidebarCollapsed()"
                class="ms-auto rounded-lg p-1.5 text-slate-400 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700"
                aria-label="Sembunyikan menu panel">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
    @include('layouts.sidebar-links')
</aside>

{{-- Sidebar mobile: drawer --}}
<div id="admin-sidebar" x-cloak x-show="sidebarOpen"
     x-on:keydown.escape.window="sidebarOpen = false"
     class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu panel">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" x-on:click="sidebarOpen = false"
         x-transition:enter="transition duration-200 ease-out"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition duration-150 ease-in"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"></div>

    <aside class="relative flex h-full w-72 max-w-[85%] flex-col bg-white shadow-xl"
           x-transition:enter="transition duration-200 ease-out"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition duration-150 ease-in"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full">
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-4">
            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                    <x-icon name="sparkles" class="h-4 w-4" />
                </span>
                Panel Kerja
            </span>
            <button type="button" x-on:click="sidebarOpen = false"
                    class="rounded-lg p-2 text-slate-400 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Tutup menu panel">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>
        @include('layouts.sidebar-links')
    </aside>
</div>
