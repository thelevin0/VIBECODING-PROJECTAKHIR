<nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navigasi panel">
    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>
    <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home">Dashboard</x-sidebar-link>
    @can('create', \App\Models\Ticket::class)
        <x-sidebar-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')" icon="ticket">Laporan Saya</x-sidebar-link>
        <x-sidebar-link :href="route('tickets.create')" :active="request()->routeIs('tickets.create')" icon="plus">Buat Laporan</x-sidebar-link>
    @endcan

    @if (auth()->user()->isStaff() || auth()->user()->isAdmin())
        <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Penanganan</p>
        <x-sidebar-link :href="route('admin.tickets.index')" :active="request()->routeIs('admin.tickets.*')" icon="inbox">Panel Teknisi</x-sidebar-link>
        <x-sidebar-link :href="route('admin.sla.index')" :active="request()->routeIs('admin.sla.*')" icon="clock">Pemantauan SLA</x-sidebar-link>
    @endif

    @if (auth()->user()->isAdmin())
        <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administrasi</p>
        <x-sidebar-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')" icon="chart">Laporan Rekap</x-sidebar-link>
        <x-sidebar-link :href="route('admin.service-units.index')" :active="request()->routeIs('admin.service-units.*')" icon="book">Unit Layanan</x-sidebar-link>
        <x-sidebar-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')" icon="filter">Kategori</x-sidebar-link>
        <x-sidebar-link :href="route('admin.faqs.index')" :active="request()->routeIs('admin.faqs.*')" icon="document">FAQ</x-sidebar-link>
        <x-sidebar-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="users">Pengguna</x-sidebar-link>
    @endif
</nav>

<div class="border-t border-slate-200 px-3 py-4">
    <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')" icon="user">Profil</x-sidebar-link>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <x-sidebar-link :href="route('logout')" icon="logout"
                        onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-sidebar-link>
    </form>
</div>
