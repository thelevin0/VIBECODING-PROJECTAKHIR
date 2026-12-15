<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Masuk ke Akun Anda</h1>
        <p class="mt-1.5 text-sm text-slate-500">Kelola laporan dan pantau penanganannya.</p>

        <x-auth-session-status class="mt-5" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
            @csrf

            <x-input label="Email" name="email" type="email" :value="old('email')"
                     placeholder="nama@contoh.com" required autofocus autocomplete="username" />
            <x-input label="Kata Sandi" name="password" type="password" required autocomplete="current-password" />

            <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
                <input id="remember_me" type="checkbox" name="remember"
                       class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                Ingat saya
            </label>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="ui-link text-sm">Lupa kata sandi?</a>
                @endif
                <x-button type="submit">Masuk</x-button>
            </div>
        </form>

        <p class="mt-6 border-t border-slate-200 pt-5 text-center text-sm text-slate-500">
            Belum punya akun? <a href="{{ route('register') }}" class="ui-link font-medium">Daftar</a>
        </p>
    </div>
</x-guest-layout>
