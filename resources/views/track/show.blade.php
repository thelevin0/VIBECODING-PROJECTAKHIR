<x-guest-layout>
    <div class="mx-auto max-w-xl">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">Hasil Lacak Pengaduan</p>
                <h1 class="mt-2 text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $ticket->title }}</h1>
            </div>
            <x-badge :type="$ticket->status" />
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Nomor Tiket</p>
                <p class="mt-1.5 font-semibold tracking-wide text-slate-900">{{ $ticket->ticket_number }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Status Saat Ini</p>
                <p class="mt-1.5 font-semibold text-slate-900">
                    {{ ['open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'rejected' => 'Ditolak'][$ticket->status] }}
                </p>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-x-6 gap-y-4 border-y border-slate-200 py-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">Jenis</dt>
                <dd class="mt-1 text-slate-800">{{ ['complaint' => 'Pengaduan', 'help_request' => 'Permintaan Bantuan', 'suggestion' => 'Saran'][$ticket->type] }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">Unit Layanan</dt>
                <dd class="mt-1 text-slate-800">{{ $ticket->serviceUnit?->name }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">Prioritas</dt>
                <dd class="mt-1 text-slate-800">{{ ucfirst($ticket->priority) }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">Dibuat</dt>
                <dd class="mt-1 text-slate-800">{{ $ticket->created_at->format('d/m/Y H:i') }}</dd>
            </div>
        </dl>

        @if ($ticket->official_response)
            <div class="mt-6 rounded-xl border border-indigo-200 bg-indigo-50/70 p-5">
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-indigo-700">
                    <x-icon name="message" class="h-4 w-4" />
                    Tanggapan Resmi
                </p>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-indigo-950">{{ $ticket->official_response }}</p>
            </div>
        @endif

        <section class="mt-7" aria-labelledby="timeline-lacak">
            <h2 id="timeline-lacak" class="mb-4 text-sm font-semibold text-slate-900">Timeline Penanganan</h2>
            <ol class="ml-2 space-y-5 border-l border-slate-200 pl-6">
                @forelse ($timeline as $history)
                    <li class="fade-in relative">
                        <span class="absolute -left-[31px] top-1 h-3 w-3 rounded-full border-2 border-white bg-indigo-500 ring-1 ring-indigo-200"></span>
                        <p class="text-sm font-medium text-slate-900">
                            @if ($history->action === 'created')
                                Laporan dibuat
                            @else
                                {{ $history->from_status ? ['open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'rejected' => 'Ditolak'][$history->from_status].' → ' : '' }}{{ ['open' => 'Menunggu', 'in_progress' => 'Diproses', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'rejected' => 'Ditolak'][$history->to_status] }}
                            @endif
                        </p>
                        @if ($history->note)
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $history->note }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-400">{{ $history->created_at->format('d/m/Y H:i') }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada riwayat penanganan.</li>
                @endforelse
            </ol>
        </section>

        <div class="mt-8 border-t border-slate-200 pt-5">
            <a href="{{ route('track') }}" class="ui-link inline-flex items-center gap-1.5 text-sm">
                <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
                Lacak tiket lain
            </a>
        </div>
    </div>
</x-guest-layout>
