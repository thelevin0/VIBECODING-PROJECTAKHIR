<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kelola Data</p>
                <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Kelola FAQ</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('faq.index') }}" target="_blank" rel="noopener" class="ui-link inline-flex items-center gap-1 text-sm">
                    Lihat FAQ publik <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
                <x-button :href="route('admin.faqs.create')" size="sm">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah FAQ
                </x-button>
            </div>
        </div>
    </x-slot>

    <x-card :bodyClass="'p-0'">
        {{-- Tabel desktop --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pertanyaan</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-5 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($faqs as $faq)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="max-w-md px-5 py-3.5 text-sm font-medium text-slate-800">{{ $faq->question }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $faq->serviceUnit?->name ?? 'Umum' }}</td>
                            <td class="px-5 py-3.5 text-sm">
                                @if ($faq->is_published)
                                    <x-badge type="resolved" label="Dipublikasikan" size="sm" />
                                @else
                                    <x-badge type="default" label="Draft" size="sm" />
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end text-sm">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('admin.faqs.edit', $faq) }}" class="ui-link text-sm">Ubah</a>
                                    <x-confirm-modal
                                        title="Hapus FAQ"
                                        :description="'Yakin ingin menghapus FAQ “'.$faq->question.'”?'"
                                        :action="route('admin.faqs.destroy', $faq)"
                                        confirmLabel="Hapus">
                                        <x-slot name="trigger">
                                            <button type="button" class="text-sm font-medium text-rose-600 transition-colors duration-150 hover:text-rose-700">Hapus</button>
                                        </x-slot>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8"><x-empty-state title="Belum ada FAQ" description="Tambahkan FAQ pertama untuk memulai." icon="book" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($faqs as $faq)
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-900">{{ $faq->question }}</p>
                        @if ($faq->is_published)
                            <x-badge type="resolved" label="Dipublikasikan" size="sm" />
                        @else
                            <x-badge type="default" label="Draft" size="sm" />
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $faq->serviceUnit?->name ?? 'Umum' }}</p>
                    <div class="mt-3 flex items-center gap-4">
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="ui-link text-sm">Ubah</a>
                        <x-confirm-modal
                            title="Hapus FAQ"
                            :description="'Yakin ingin menghapus FAQ ini?'"
                            :action="route('admin.faqs.destroy', $faq)"
                            confirmLabel="Hapus">
                            <x-slot name="trigger">
                                <button type="button" class="text-sm font-medium text-rose-600">Hapus</button>
                            </x-slot>
                        </x-confirm-modal>
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada FAQ" description="Tambahkan FAQ pertama untuk memulai." icon="book" />
            @endforelse
        </div>
    </x-card>
</x-app-layout>
