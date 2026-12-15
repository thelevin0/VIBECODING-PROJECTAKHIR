<x-app-layout>
    @php
        $roleLabels = ['user' => 'Pengguna', 'staff' => 'Teknisi', 'admin' => 'Admin'];
        $roleTypes = ['user' => 'default', 'staff' => 'help_request', 'admin' => 'complaint'];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kelola Data</p>
                <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Kelola Pengguna</h2>
            </div>
            <x-button :href="route('admin.users.create')" size="sm">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah Pengguna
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
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Email</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Peran</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                        <th class="px-5 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Telepon</th>
                        <th class="px-5 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-sm font-medium text-slate-900">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="ms-1 text-xs font-normal text-slate-400">(Anda)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-3.5 text-sm"><x-badge :type="$roleTypes[$user->role]" :label="$roleLabels[$user->role]" size="sm" /></td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $user->serviceUnit?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600">{{ $user->phone ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end text-sm">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="ui-link text-sm">Ubah</a>
                                    <x-confirm-modal
                                        title="Hapus pengguna"
                                        :description="'Yakin ingin menghapus pengguna '.$user->name.'? Tindakan ini tidak dapat dibatalkan.'"
                                        :action="route('admin.users.destroy', $user)"
                                        confirmLabel="Hapus">
                                        <x-slot name="trigger">
                                            <button type="button" class="text-sm font-medium text-rose-600 transition-colors duration-150 hover:text-rose-700">Hapus</button>
                                        </x-slot>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8"><x-empty-state title="Belum ada pengguna" description="Tambahkan pengguna pertama untuk memulai." icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($users as $user)
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="text-xs font-normal text-slate-400">(Anda)</span>
                                @endif
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                        <x-badge :type="$roleTypes[$user->role]" :label="$roleLabels[$user->role]" size="sm" />
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ $user->serviceUnit?->name ?? '-' }} &middot; {{ $user->phone ?? '-' }}</p>
                    <div class="mt-3 flex items-center gap-4">
                        <a href="{{ route('admin.users.edit', $user) }}" class="ui-link text-sm">Ubah</a>
                        <x-confirm-modal
                            title="Hapus pengguna"
                            :description="'Yakin ingin menghapus pengguna '.$user->name.'?'"
                            :action="route('admin.users.destroy', $user)"
                            confirmLabel="Hapus">
                            <x-slot name="trigger">
                                <button type="button" class="text-sm font-medium text-rose-600">Hapus</button>
                            </x-slot>
                        </x-confirm-modal>
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada pengguna" description="Tambahkan pengguna pertama untuk memulai." icon="users" />
            @endforelse
        </div>
    </x-card>
</x-app-layout>
