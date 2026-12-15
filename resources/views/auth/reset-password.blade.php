<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Atur Ulang Kata Sandi</h1>
        <p class="mt-1.5 text-sm text-slate-500">Masukkan kata sandi baru untuk akun Anda.</p>

        <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <x-input label="Email" name="email" type="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input label="Kata Sandi Baru" name="password" type="password" required autocomplete="new-password" />
            <x-input label="Konfirmasi Kata Sandi" name="password_confirmation" type="password" required autocomplete="new-password" />

            <x-button type="submit">Simpan Kata Sandi Baru</x-button>
        </form>
    </div>
</x-guest-layout>
