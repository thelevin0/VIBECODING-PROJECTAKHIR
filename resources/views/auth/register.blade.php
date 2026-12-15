<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Buat Akun Baru</h1>
        <p class="mt-1.5 text-sm text-slate-500">Daftar untuk menyimpan dan memantau laporan Anda.</p>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
            @csrf

            <x-input label="Nama" name="name" type="text" :value="old('name')" required autofocus autocomplete="name" />
            <x-input label="Email" name="email" type="email" :value="old('email')" required autocomplete="username" />
            <x-input label="Kata Sandi" name="password" type="password" required autocomplete="new-password" />
            <x-input label="Konfirmasi Kata Sandi" name="password_confirmation" type="password" required autocomplete="new-password" />

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <a href="{{ route('login') }}" class="ui-link text-sm">Sudah punya akun?</a>
                <x-button type="submit">Daftar</x-button>
            </div>
        </form>
    </div>
</x-guest-layout>
