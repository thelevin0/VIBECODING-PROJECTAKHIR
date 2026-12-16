<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Laporan Saya</h2>
                <p class="mt-1 text-sm text-slate-500">Pantau semua laporan yang Anda kirim.</p>
            </div>
            @can('create', \App\Models\Ticket::class)
                <x-button :href="route('tickets.create')" size="sm">
                    <x-icon name="plus" class="h-4 w-4" />
                    Buat Laporan
                </x-button>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-5">
        <x-card :body-class="'p-4 sm:p-5'">
            <form method="GET" action="{{ route('tickets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end" data-no-loading>
                <x-select label="Jenis" name="type">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>
                            {{ ['complaint' => 'Pengaduan', 'help_request' => 'Permintaan Bantuan', 'suggestion' => 'Saran'][$type] }}
                        </option>
                    @endforeach
                </x-select>
                <x-select label="Status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                            {{ ['open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'rejected' => 'Ditolak'][$status] }}
                        </option>
                    @endforeach
                </x-select>
                <x-button variant="secondary" type="submit" class="w-full sm:w-auto">
                    <x-icon name="filter" class="h-4 w-4" />
                    Filter
                </x-button>
            </form>
        </x-card>

        <x-card :bodyClass="'p-0'" title="Daftar Laporan" :subtitle="'Total '. $tickets->total() .' laporan'">
            {{-- Tabel desktop --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nomor Tiket</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jenis</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tickets as $ticket)
                            <tr class="transition-colors duration-150 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-indigo-600">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-800">{{ $ticket->title }}</td>
                                <td class="px-5 py-3.5 text-sm"><x-badge :type="$ticket->type" size="sm" /></td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->serviceUnit?->name }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    <x-badge :type="$ticket->status" size="sm" />
                                    <x-sla-badge :ticket="$ticket" class="ml-1" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $ticket->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8"><x-empty-state title="Belum ada laporan" description="Belum ada laporan yang cocok dengan filter ini." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse ($tickets as $ticket)
                    <a href="{{ route('tickets.show', $ticket) }}" class="block p-4 transition-colors duration-150 hover:bg-slate-50">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-900">{{ $ticket->title }}</p>
                            <div class="flex shrink-0 items-center gap-1">
                                <x-badge :type="$ticket->status" size="sm" />
                                <x-sla-badge :ticket="$ticket" />
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $ticket->ticket_number }} &middot; {{ $ticket->created_at->format('d/m/Y') }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <x-badge :type="$ticket->type" size="sm" />
                            <span class="text-xs text-slate-600">{{ $ticket->serviceUnit?->name }}</span>
                        </div>
                    </a>
                @empty
                    <x-empty-state title="Belum ada laporan" description="Belum ada laporan yang cocok dengan filter ini." />
                @endforelse
            </div>

            @if ($tickets->hasPages())
                <div class="ui-pagination border-t border-slate-100 px-5 py-4">{{ $tickets->links() }}</div>
            @endif
        </x-card>
    </div>
</x-app-layout>
