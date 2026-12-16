<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur"
        @if ($showAdminSidebar) :class="{ 'lg:pl-64': ! sidebarCollapsed }" @endif>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2">
                @if ($showAdminSidebar)
                    <button type="button" x-on:click="toggleSidebarCollapsed()"
                            class="-ms-2 hidden rounded-lg p-2 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 lg:inline-flex"
                            aria-controls="admin-sidebar-desktop" :aria-expanded="! sidebarCollapsed"
                            aria-label="Tampilkan atau sembunyikan menu panel">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>
                    <button type="button" x-on:click="sidebarOpen = !sidebarOpen"
                            class="-ms-2 rounded-lg p-2 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                            aria-controls="admin-sidebar" :aria-expanded="sidebarOpen ? 'true' : 'false'"
                            aria-label="Buka menu panel">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>
                @endif

                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm">
                        <x-icon name="ticket" class="h-5 w-5" />
                    </span>
                    <span class="truncate text-sm font-semibold text-slate-900 sm:text-base">
                        Helpdesk <span class="hidden sm:inline">Layanan</span>
                    </span>
                </a>
            </div>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-nav-link>
                @can('create', \App\Models\Ticket::class)
                    <x-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')">
                        Laporan Saya
                    </x-nav-link>
                    <x-nav-link :href="route('tickets.create')" :active="request()->routeIs('tickets.create')">
                        Buat Laporan
                    </x-nav-link>
                @endcan
                @if (auth()->user()->isStaff() || auth()->user()->isAdmin())
                    <x-nav-link :href="route('admin.tickets.index')" :active="request()->routeIs('admin.tickets.*')">
                        Panel Teknisi
                    </x-nav-link>
                    <x-nav-link :href="route('admin.sla.index')" :active="request()->routeIs('admin.sla.*')">
                        Pemantauan SLA
                    </x-nav-link>
                @endif
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                @if (auth()->user()->isAdmin())
                    <div class="hidden lg:block">
                        <x-dropdown align="right" width="52">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900">
                                    Kelola Data
                                    <x-icon name="chevron-down" class="h-4 w-4 opacity-60" />
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('admin.reports.index')">Laporan Rekap</x-dropdown-link>
                                <div class="my-1 border-t border-slate-100"></div>
                                <x-dropdown-link :href="route('admin.service-units.index')">Unit Layanan</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.categories.index')">Kategori</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.faqs.index')">FAQ</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.users.index')">Pengguna</x-dropdown-link>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @endif

                <div class="hidden sm:block">
                    <x-dropdown align="right" width="52">
                        <x-slot name="trigger">
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span class="max-w-32 truncate">{{ Auth::user()->name }}</span>
                                <x-icon name="chevron-down" class="h-4 w-4 opacity-60" />
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    Keluar
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>

                @unless (request()->routeIs('admin.*'))
                    <button type="button" x-on:click="navOpen = !navOpen"
                            class="rounded-lg p-2 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 md:hidden"
                            :aria-expanded="navOpen ? 'true' : 'false'" aria-controls="mobile-nav"
                            aria-label="Buka menu navigasi">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>
                @endunless
            </div>
        </div>
    </div>

    @unless (request()->routeIs('admin.*'))
        <div id="mobile-nav" x-cloak x-show="navOpen"
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-150 ease-in"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="border-t border-slate-200 bg-white md:hidden">
            <nav class="space-y-1 px-4 py-3" aria-label="Navigasi seluler">
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-responsive-nav-link>
                @can('create', \App\Models\Ticket::class)
                    <x-responsive-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')">Laporan Saya</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('tickets.create')" :active="request()->routeIs('tickets.create')">Buat Laporan</x-responsive-nav-link>
                @endcan
                @if (auth()->user()->isStaff() || auth()->user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.tickets.index')" :active="request()->routeIs('admin.tickets.*')">Panel Teknisi</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.sla.index')" :active="request()->routeIs('admin.sla.*')">Pemantauan SLA</x-responsive-nav-link>
                @endif
                <div class="my-2 border-t border-slate-100"></div>
                <x-responsive-nav-link :href="route('profile.edit')">Profil</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-responsive-nav-link>
                </form>
            </nav>
        </div>
    @endunless
</header>
