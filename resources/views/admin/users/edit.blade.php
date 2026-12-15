<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Ubah Pengguna</h2>
        <p class="mt-1 text-sm text-slate-500">Perbarui data akun dan peran pengguna.</p>
    </x-slot>

    <x-card class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-input label="Nama" name="name" type="text" :value="old('name', $user->name)" required autofocus />
            <x-input label="Email" name="email" type="email" :value="old('email', $user->email)" required />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input label="Password Baru (opsional)" name="password" type="password" autocomplete="new-password"
                         hint="Kosongkan untuk tetap memakai password lama." />
                <x-input label="Konfirmasi Password Baru" name="password_confirmation" type="password" autocomplete="new-password" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select label="Peran" name="role" required>
                    @foreach (['user' => 'Pengguna', 'staff' => 'Teknisi', 'admin' => 'Admin'] as $value => $label)
                        <option value="{{ $value }}" {{ old('role', $user->role) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select label="Unit (wajib untuk teknisi)" name="service_unit_id">
                    <option value="">Pilih unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ old('service_unit_id', $user->service_unit_id) == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-input label="Nomor Telepon (opsional)" name="phone" type="text" :value="old('phone', $user->phone)" />

            <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Batal</a>
                <x-button type="submit">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
