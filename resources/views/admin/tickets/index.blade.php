<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Teknisi &amp; Admin</p>
            <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Panel Penanganan Teknisi</h2>
        </div>
    </x-slot>

    <div class="space-y-5">
        <x-card title="Filter Laporan" subtitle="Sempitkan daftar berdasarkan pencarian dan kriteria tertentu.">
            <form method="GET" action="{{ route('admin.tickets.index') }}"
                  class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5" data-no-loading>
                <div class="sm:col-span-2 lg:col-span-2">
                    <x-input label="Pencarian" name="q" type="text" :value="request('q')"
                             placeholder="Nomor tiket, judul, atau deskripsi" />
                </div>
                <x-select label="Jenis" name="type">
                    <option value="">Semua</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>
                            {{ ['complaint' => 'Pengaduan', 'help_request' => 'Permintaan Bantuan', 'suggestion' => 'Saran'][$type] }}
                        </option>
                    @endforeach
                </x-select>
                <x-select label="Unit" name="service_unit_id">
                    <option value="">Semua</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ request('service_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </x-select>
                <x-select label="Status" name="status">
                    <option value="">Semua</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                            {{ ['open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'rejected' => 'Ditolak'][$status] }}
                        </option>
                    @endforeach
                </x-select>
                <x-select label="Prioritas" name="priority">
                    <option value="">Semua</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority }}" {{ request('priority') === $priority ? 'selected' : '' }}>
                            {{ ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'urgent' => 'Mendesak'][$priority] }}
                        </option>
                    @endforeach
                </x-select>
                <div class="flex flex-wrap items-center justify-end gap-3 sm:col-span-2 lg:col-span-5">
                    <a href="{{ route('admin.tickets.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Reset</a>
                    <x-button type="submit">
                        <x-icon name="filter" class="h-4 w-4" />
                        Terapkan Filter
                    </x-button>
                </div>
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
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Prioritas</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Rating</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Teknisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tickets as $ticket)
                            <tr class="transition-colors duration-150 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-indigo-600">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-800">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->title }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-sm"><x-badge :type="$ticket->type" size="sm" /></td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->serviceUnit?->name }}</td>
                                <td class="px-5 py-3.5 text-sm"><x-badge :type="$ticket->priority" size="sm" /></td>
                                <td class="px-5 py-3.5 text-sm">
                                    <x-badge :type="$ticket->status" size="sm" />
                                    <x-sla-badge :ticket="$ticket" class="ml-1" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm text-amber-500">
                                    {{ $ticket->rating ? str_repeat('★', $ticket->rating).' ('.$ticket->rating.'/5)' : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->assignee?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8"><x-empty-state title="Tidak ada laporan" description="Tidak ada laporan yang cocok dengan filter." icon="search" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse ($tickets as $ticket)
                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="block p-4 transition-colors duration-150 hover:bg-slate-50">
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
                            <x-badge :type="$ticket->priority" size="sm" />
                            <span class="text-xs text-slate-600">{{ $ticket->serviceUnit?->name }}</span>
                            @if ($ticket->rating)
                                <span class="text-xs text-amber-500">{{ $ticket->rating }}/5</span>
                            @endif
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Teknisi: {{ $ticket->assignee?->name ?? '-' }}</p>
                    </a>
                @empty
                    <x-empty-state title="Tidak ada laporan" description="Tidak ada laporan yang cocok dengan filter." icon="search" />
                @endforelse
            </div>

            @if ($tickets->hasPages())
                <div class="ui-pagination border-t border-slate-100 px-5 py-4">{{ $tickets->links() }}</div>
            @endif
        </x-card>
    </div>
</x-app-layout>
