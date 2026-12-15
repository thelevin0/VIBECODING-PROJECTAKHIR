<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kelola Data</p>
                <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Kelola Kategori</h2>
            </div>
            <x-button :href="route('admin.categories.create')" size="sm">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah Kategori
            </x-button>
        </div>
    </x-slot>

    <x-card :bodyClass="'p-0'">
        {{-- Tabel desktop --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nama</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Deskripsi</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Laporan</th>
                        <th class="px-5 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-sm font-medium text-slate-900">{{ $category->name }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $category->description ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $category->tickets_count }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end text-sm">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="ui-link text-sm">Ubah</a>
                                    <x-confirm-modal
                                        title="Hapus kategori"
                                        :description="'Yakin ingin menghapus kategori '.$category->name.'? Kategori yang masih dipakai laporan tidak dapat dihapus.'"
                                        :action="route('admin.categories.destroy', $category)"
                                        confirmLabel="Hapus">
                                        <x-slot name="trigger">
                                            <button type="button" class="text-sm font-medium text-rose-600 transition-colors duration-150 hover:text-rose-700">Hapus</button>
                                        </x-slot>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8"><x-empty-state title="Belum ada kategori" description="Tambahkan kategori pertama untuk memulai." icon="inbox" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($categories as $category)
                <div class="p-4">
                    <p class="text-sm font-semibold text-slate-900">{{ $category->name }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $category->description ?? '-' }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $category->tickets_count }} laporan</p>
                    <div class="mt-3 flex items-center gap-4">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="ui-link text-sm">Ubah</a>
                        <x-confirm-modal
                            title="Hapus kategori"
                            :description="'Yakin ingin menghapus kategori '.$category->name.'?'"
                            :action="route('admin.categories.destroy', $category)"
                            confirmLabel="Hapus">
                            <x-slot name="trigger">
                                <button type="button" class="text-sm font-medium text-rose-600">Hapus</button>
                            </x-slot>
                        </x-confirm-modal>
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada kategori" description="Tambahkan kategori pertama untuk memulai." icon="inbox" />
            @endforelse
        </div>
    </x-card>
</x-app-layout>
