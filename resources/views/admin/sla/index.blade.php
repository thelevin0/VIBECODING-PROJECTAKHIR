<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Teknisi &amp; Admin</p>
            <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Pemantauan SLA</h2>
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('admin.sla.index') }}"
               class="rounded-xl border {{ $view === 'overdue' ? 'border-red-300 bg-red-50/70' : 'border-slate-200 bg-white' }} p-5 transition-colors duration-150 hover:border-red-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terlambat</p>
                <p class="mt-2 text-2xl font-semibold text-red-700">{{ $overdueCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Tiket aktif yang sudah melewati batas waktu.</p>
            </a>
            <a href="{{ route('admin.sla.index', ['view' => 'soon']) }}"
               class="rounded-xl border {{ $view === 'soon' ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white' }} p-5 transition-colors duration-150 hover:border-amber-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akan Jatuh Tempo</p>
                <p class="mt-2 text-2xl font-semibold text-amber-700">{{ $soonCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Jatuh tempo dalam {{ config('sla.soon_hours', 24) }} jam ke depan.</p>
            </a>
        </div>

        <x-card title="Aturan Batas Waktu" subtitle="Diterapkan otomatis saat laporan dibuat.">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($hours as $priority => $hour)
                    <div class="flex items-center gap-2 rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                        <x-badge :type="$priority" size="sm" />
                        <span class="text-sm text-slate-700">{{ $hour }} jam</span>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card :bodyClass="'p-0'"
                :title="$view === 'soon' ? 'Laporan Akan Jatuh Tempo' : 'Laporan Terlambat'"
                :subtitle="'Total '.$tickets->total().' laporan'">
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nomor Tiket</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Prioritas</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Batas Waktu</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Keterangan</th>
                            <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Teknisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tickets as $ticket)
                            <tr class="transition-colors duration-150 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-indigo-600">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-800">{{ $ticket->title }}</td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->serviceUnit?->name }}</td>
                                <td class="px-5 py-3.5 text-sm"><x-badge :type="$ticket->priority" size="sm" /></td>
                                <td class="px-5 py-3.5 text-sm"><x-badge :type="$ticket->status" size="sm" /></td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $ticket->due_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3.5 text-sm">
                                    @if ($view === 'soon')
                                        <x-badge type="warning" size="sm" label="Akan jatuh tempo" />
                                    @else
                                        <x-sla-badge :ticket="$ticket" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $ticket->assignee?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8">
                                <x-empty-state title="Tidak ada tiket" description="Tidak ada laporan pada kategori SLA ini." icon="clock" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @forelse ($tickets as $ticket)
                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="block p-4 hover:bg-slate-50">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-900">{{ $ticket->title }}</p>
                            @if ($view === 'soon')
                                <x-badge type="warning" size="sm" label="Akan jatuh tempo" />
                            @else
                                <x-sla-badge :ticket="$ticket" />
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $ticket->ticket_number }} &middot; {{ $ticket->serviceUnit?->name }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <x-badge :type="$ticket->priority" size="sm" />
                            <x-badge :type="$ticket->status" size="sm" />
                            <span class="text-xs text-slate-600">Batas: {{ $ticket->due_at?->format('d/m/Y H:i') }}</span>
                        </div>
                    </a>
                @empty
                    <x-empty-state title="Tidak ada tiket" description="Tidak ada laporan pada kategori SLA ini." icon="clock" />
                @endforelse
            </div>

            @if ($tickets->hasPages())
                <div class="ui-pagination border-t border-slate-100 px-5 py-4">{{ $tickets->links() }}</div>
            @endif
        </x-card>
    </div>
</x-app-layout>
