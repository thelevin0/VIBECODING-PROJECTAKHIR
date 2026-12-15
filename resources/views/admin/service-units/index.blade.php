<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kelola Data</p>
                <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Kelola Unit Layanan</h2>
            </div>
            <x-button :href="route('admin.service-units.create')" size="sm">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah Unit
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
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Teknisi</th>
                        <th class="px-5 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($units as $unit)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-sm font-medium text-slate-900">{{ $unit->name }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $unit->description ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $unit->tickets_count }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $unit->users_count }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end text-sm">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('admin.service-units.edit', $unit) }}" class="ui-link text-sm">Ubah</a>
                                    <x-confirm-modal
                                        title="Hapus unit layanan"
                                        :description="'Yakin ingin menghapus unit '.$unit->name.'? Unit yang masih dipakai laporan atau teknisi tidak dapat dihapus.'"
                                        :action="route('admin.service-units.destroy', $unit)"
                                        confirmLabel="Hapus">
                                        <x-slot name="trigger">
                                            <button type="button" class="text-sm font-medium text-rose-600 transition-colors duration-150 hover:text-rose-700">Hapus</button>
                                        </x-slot>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8"><x-empty-state title="Belum ada unit layanan" description="Tambahkan unit layanan pertama untuk memulai." icon="cog" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($units as $unit)
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $unit->name }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $unit->description ?? '-' }}</p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ $unit->tickets_count }} laporan &middot; {{ $unit->users_count }} teknisi</p>
                    <div class="mt-3 flex items-center gap-4">
                        <a href="{{ route('admin.service-units.edit', $unit) }}" class="ui-link text-sm">Ubah</a>
                        <x-confirm-modal
                            title="Hapus unit layanan"
                            :description="'Yakin ingin menghapus unit '.$unit->name.'?'"
                            :action="route('admin.service-units.destroy', $unit)"
                            confirmLabel="Hapus">
                            <x-slot name="trigger">
                                <button type="button" class="text-sm font-medium text-rose-600">Hapus</button>
                            </x-slot>
                        </x-confirm-modal>
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada unit layanan" description="Tambahkan unit layanan pertama untuk memulai." icon="cog" />
            @endforelse
        </div>
    </x-card>
</x-app-layout>
