<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Tambah Pengguna</h2>
        <p class="mt-1 text-sm text-slate-500">Buat akun pengguna, teknisi, atau admin baru.</p>
    </x-slot>

    <x-card class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
            @csrf

            <x-input label="Nama" name="name" type="text" :value="old('name')" required autofocus />
            <x-input label="Email" name="email" type="email" :value="old('email')" required />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input label="Password" name="password" type="password" required autocomplete="new-password" />
                <x-input label="Konfirmasi Password" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select label="Peran" name="role" required>
                    @foreach (['user' => 'Pengguna', 'staff' => 'Teknisi', 'admin' => 'Admin'] as $value => $label)
                        <option value="{{ $value }}" {{ old('role', 'user') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select label="Unit (wajib untuk teknisi)" name="service_unit_id">
                    <option value="">Pilih unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ old('service_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-input label="Nomor Telepon (opsional)" name="phone" type="text" :value="old('phone')" />

            <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Batal</a>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
