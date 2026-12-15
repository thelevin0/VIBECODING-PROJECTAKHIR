<x-app-layout>
    @php
        $statusLabels = [
            'open' => 'Menunggu',
            'in_progress' => 'Diproses',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            'rejected' => 'Ditolak',
        ];
        $statusBadges = [
            'open' => 'bg-yellow-100 text-yellow-800',
            'in_progress' => 'bg-blue-100 text-blue-800',
            'resolved' => 'bg-green-100 text-green-800',
            'closed' => 'bg-gray-100 text-gray-800',
            'rejected' => 'bg-red-100 text-red-800',
        ];
        $typeLabels = [
            'complaint' => 'Pengaduan',
            'help_request' => 'Permintaan Bantuan',
            'suggestion' => 'Saran',
        ];
        $isAdmin = auth()->user()->isAdmin();
        $isStaff = auth()->user()->isStaff();
    @endphp

    <x-slot name="header">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Ringkasan</p>
            <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">
                {{ $isAdmin ? 'Dashboard Admin' : ($isStaff ? 'Dashboard Teknisi' : 'Dashboard Saya') }}
            </h2>
        </div>
    </x-slot>

    <div class="space-y-6">
        {{-- Kartu statistik status --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6">
            <x-stat-card label="Total Laporan" :value="$total" icon="inbox" tone="indigo" />
            @foreach ($statuses as $status)
                <div class="ui-card page-enter p-4 sm:p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $statusLabels[$status] }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $statusCounts->get($status, 0) }}</span>
                        <span class="hidden rounded-full px-2 py-1 text-xs font-medium sm:inline {{ $statusBadges[$status] }}">
                            {{ $statusLabels[$status] }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Admin: ringkasan jenis dan unit --}}
        @if ($isAdmin)
            <div class="grid gap-5 lg:grid-cols-2">
                <x-card title="Laporan per Jenis" subtitle="Distribusi laporan berdasarkan jenisnya.">
                    <div class="space-y-4">
                        @foreach ($types as $type)
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="text-slate-600">{{ $typeLabels[$type] }}</span>
                                <span class="font-semibold text-slate-900">{{ $typeCounts->get($type, 0) }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="Laporan per Unit" subtitle="Beban laporan pada setiap unit layanan.">
                    <div class="space-y-4">
                        @forelse ($unitCounts as $unit)
                            <div>
                                <div class="flex items-center justify-between gap-4 text-sm">
                                    <span class="text-slate-600">{{ $unit->name }}</span>
                                    <span class="font-semibold text-slate-900">{{ $unit->tickets_count }}</span>
                                </div>
                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-1.5 rounded-full bg-indigo-500 transition-all duration-300"
                                         style="width: {{ $total > 0 ? round($unit->tickets_count / $total * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada unit layanan.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        @endif

        {{-- Laporan terbaru --}}
        <x-card title="Laporan Terbaru" subtitle="Lima laporan terakhir yang masuk.">
            <x-slot name="header">
                <a href="{{ $isAdmin || $isStaff ? route('admin.tickets.index') : route('tickets.index') }}" class="ui-link inline-flex items-center gap-1 text-sm">
                    Lihat semua <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </x-slot>

            {{-- Tabel desktop --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nomor Tiket</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentTickets as $ticket)
                            <tr class="transition-colors duration-150 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-indigo-600">
                                    <a href="{{ $isAdmin || $isStaff ? route('admin.tickets.show', $ticket) : route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-800">{{ $ticket->title }}</td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->serviceUnit?->name }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium {{ $statusBadges[$ticket->status] }}">{{ $statusLabels[$ticket->status] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $ticket->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8"><x-empty-state title="Belum ada laporan" description="Laporan terbaru akan muncul di sini." icon="inbox" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse ($recentTickets as $ticket)
                    <a href="{{ $isAdmin || $isStaff ? route('admin.tickets.show', $ticket) : route('tickets.show', $ticket) }}" class="block p-4 transition-colors duration-150 hover:bg-slate-50">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-900">{{ $ticket->title }}</p>
                            <span class="rounded-full px-2 py-1 text-xs font-medium {{ $statusBadges[$ticket->status] }}">{{ $statusLabels[$ticket->status] }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $ticket->ticket_number }} &middot; {{ $ticket->created_at->format('d/m/Y') }}</p>
                        <p class="mt-2 text-xs text-slate-600">{{ $ticket->serviceUnit?->name }}</p>
                    </a>
                @empty
                    <x-empty-state title="Belum ada laporan" description="Laporan terbaru akan muncul di sini." icon="inbox" />
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
