<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Tambah Unit Layanan</h2>
        <p class="mt-1 text-sm text-slate-500">Buat unit layanan baru untuk menerima laporan.</p>
    </x-slot>

    <x-card class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('admin.service-units.store') }}" class="space-y-5">
            @csrf

            <x-input label="Nama Unit" name="name" type="text" :value="old('name')" placeholder="Contoh: Akademik" required autofocus />
            <x-textarea label="Deskripsi (opsional)" name="description" :rows="3" placeholder="Jelaskan lingkup layanan unit ini">{{ old('description') }}</x-textarea>

            <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.service-units.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Batal</a>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
