<x-app-layout>
    @php
        $statusLabels = [
            'open' => 'Menunggu',
            'in_progress' => 'Diproses',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            'rejected' => 'Ditolak',
        ];
        $actionLabels = [
            'created' => 'Laporan dibuat',
            'status_changed' => 'Status diubah',
            'assigned' => 'Teknisi ditugaskan',
            'claimed' => 'Laporan diambil teknisi',
            'moved' => 'Unit penangani diubah',
        ];
        $isAdminPanel ??= false;
        $canRate ??= false;
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Detail Laporan</p>
                <h2 class="mt-1 text-lg font-semibold leading-tight text-slate-900 sm:text-xl">{{ $ticket->title }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :type="$ticket->status" />
                <x-badge :type="$ticket->type" size="sm" />
                <x-badge :type="$ticket->priority" size="sm" />
                <x-sla-badge :ticket="$ticket" />
            </div>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan --}}
            <x-card>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Nomor Tiket</p>
                        <p class="mt-1.5 text-base font-semibold tracking-wide text-slate-900">{{ $ticket->ticket_number }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Kode Lacak</p>
                        <p class="mt-1.5 text-base font-semibold tracking-[0.15em] text-slate-900">{{ $ticket->tracking_code }}</p>
                    </div>
                </div>
                <p class="mt-4 flex items-center gap-1.5 text-xs text-slate-500 border-t border-slate-100 pt-4">
                    <x-icon name="information" class="h-4 w-4 text-indigo-500" />
                    Simpan kedua kode di atas untuk memantau laporan.
                </p>

                <div class="mt-6 border-t border-slate-100 pt-6">
                    <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Deskripsi</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $ticket->description }}</p>
                </div>

                @if ($ticket->attachments->isNotEmpty())
                    <div class="mt-6 border-t border-slate-100 pt-6">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Lampiran</p>
                        <ul class="mt-3 space-y-2">
                            @foreach ($ticket->attachments as $attachment)
                                <li>
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->file_path) }}"
                                       target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-indigo-600 transition-colors duration-150 hover:border-indigo-300 hover:bg-indigo-50">
                                        <x-icon name="document" class="h-4 w-4" />
                                        {{ $attachment->original_name }}
                                        <span class="text-xs text-slate-400">({{ number_format($attachment->size / 1024, 0) }} KB)</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-card>

            {{-- Tanggapan resmi --}}
            @if ($ticket->official_response)
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                            <x-icon name="message" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Tanggapan Resmi</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $ticket->official_response }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Penilaian --}}
            @if ($ticket->rating)
                <x-card>
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Penilaian Pelapor</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xl tracking-widest text-amber-500">
                            {{ str_repeat('★', $ticket->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $ticket->rating) }}</span>
                        </span>
                        <x-badge type="warning" :label="$ticket->rating.'/5'" size="sm" />
                    </div>
                    @if ($ticket->feedback)
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $ticket->feedback }}</p>
                    @endif
                </x-card>
            @endif

            @if ($canRate)
                <x-card title="Beri Penilaian" subtitle="Laporan Anda sudah selesai. Penilaian hanya dapat dikirim sekali.">
                    <form method="POST" action="{{ route('tickets.rate', $ticket) }}" class="space-y-5">
                        @csrf
                        <fieldset>
                            <legend class="text-sm font-medium text-slate-700">Penilaian (1 = buruk, 5 = sangat baik)</legend>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach (range(1, 5) as $value)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="{{ $value }}"
                                               {{ old('rating') == $value ? 'checked' : '' }}
                                               class="peer sr-only" />
                                        <span class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-sm font-medium text-slate-700 transition-all duration-150 hover:border-indigo-400 hover:bg-indigo-50 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">
                                            {{ $value }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                        </fieldset>

                        <x-textarea label="Masukan (opsional)" name="feedback" rows="3"
                                    placeholder="Ceritakan pengalaman Anda terhadap penanganan laporan ini">{{ old('feedback') }}</x-textarea>

                        <x-button type="submit">
                            <x-icon name="star" class="h-4 w-4" />
                            Kirim Penilaian
                        </x-button>
                    </form>
                </x-card>
            @endif

            {{-- Timeline --}}
            <x-card title="Timeline Penanganan" subtitle="Riwayat perubahan status laporan.">
                <ol class="ml-2 space-y-5 border-l border-slate-200 pl-6">
                    @forelse ($timeline as $history)
                        <li class="fade-in relative">
                            <span class="absolute -left-[31px] top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-indigo-500 ring-1 ring-indigo-200"></span>
                            <p class="text-sm font-medium text-slate-900">
                                {{ $actionLabels[$history->action] ?? 'Riwayat penanganan' }}
                                @if ($history->action === 'status_changed' || $history->action === 'created')
                                    <span class="font-normal text-slate-500">
                                        {{ $history->from_status ? $statusLabels[$history->from_status].' → ' : '' }}{{ $statusLabels[$history->to_status] }}
                                    </span>
                                @endif
                            </p>
                            @if ($history->note)
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $history->note }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $history->created_at->format('d/m/Y H:i') }}
                                @if ($history->user)
                                    &middot; {{ $history->user->name }}
                                @elseif ($history->actor_name)
                                    &middot; {{ $history->actor_name }}
                                @endif
                                @if ($history->version) &middot; v{{ $history->version }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat penanganan.</li>
                    @endforelse
                </ol>
            </x-card>

            {{-- Diskusi --}}
            <x-card title="Diskusi" subtitle="Tanggapan dan catatan penanganan.">
                <div class="space-y-4">
                    @forelse ($comments as $comment)
                        <div class="fade-in rounded-xl border p-4 {{ $comment->is_internal ? 'border-amber-200 bg-amber-50/80' : 'border-slate-200 bg-slate-50' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                @if ($comment->is_internal)
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-amber-900">Catatan Internal</span>
                                        <x-badge type="warning" label="Internal" size="sm" />
                                    </div>
                                @else
                                    <p class="text-sm font-semibold text-slate-900">{{ $comment->user->name }}</p>
                                @endif
                                <p class="text-xs text-slate-400">{{ $comment->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed {{ $comment->is_internal ? 'text-amber-900' : 'text-slate-700' }}">{{ $comment->body }}</p>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada komentar" icon="message" />
                    @endforelse
                </div>

                @if ($canComment)
                    <form method="POST" action="{{ route('comments.store', $ticket) }}" class="mt-6 space-y-4 border-t border-slate-100 pt-6">
                        @csrf
                        <x-textarea label="Tulis Komentar" name="body" rows="4"
                                    placeholder="Tulis pertanyaan atau tanggapan Anda" required>{{ old('body') }}</x-textarea>

                        @if ($canSeeInternal)
                            <label class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                <input type="checkbox" name="is_internal" value="1" {{ old('is_internal') ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-amber-300 text-amber-600 shadow-sm focus:ring-amber-500">
                                <span class="text-sm text-amber-900">Simpan sebagai catatan internal (hanya teknisi/admin)</span>
                            </label>
                        @endif

                        <x-button type="submit">
                            <x-icon name="message" class="h-4 w-4" />
                            Kirim Komentar
                        </x-button>
                    </form>
                @else
                    <p class="mt-6 border-t border-slate-100 pt-6 text-sm text-slate-500">
                        @if ($ticket->status === 'closed')
                            Laporan sudah ditutup dan tidak dapat dibalas lagi.
                        @else
                            Anda tidak memiliki akses untuk membalas laporan ini.
                        @endif
                    </p>
                @endif
            </x-card>
        </div>

        <aside class="space-y-6">
            <x-card title="Informasi Laporan">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Jenis</dt>
                        <dd class="mt-1 text-slate-800">{{ ['complaint' => 'Pengaduan', 'help_request' => 'Permintaan Bantuan', 'suggestion' => 'Saran'][$ticket->type] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Unit Layanan</dt>
                        <dd class="mt-1 text-slate-800">{{ $ticket->serviceUnit?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Kategori</dt>
                        <dd class="mt-1 text-slate-800">{{ $ticket->category?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Prioritas</dt>
                        <dd class="mt-1"><x-badge :type="$ticket->priority" size="sm" /></dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Tanggal Kejadian</dt>
                        <dd class="mt-1 text-slate-800">{{ $ticket->incident_date?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">Dibuat</dt>
                        <dd class="mt-1 text-slate-800">{{ $ticket->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </x-card>

            @if ($isAdminPanel)
                @include('admin.tickets.actions')
            @endif

            <a href="{{ $isAdminPanel ? route('admin.tickets.index') : route('tickets.index') }}"
               class="ui-link inline-flex items-center gap-1.5 text-sm">
                <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
                Kembali ke daftar laporan
            </a>
        </aside>
    </div>
</x-app-layout>
