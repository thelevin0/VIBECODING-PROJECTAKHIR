<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Konfirmasi Kata Sandi</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Ini adalah area terbatas. Konfirmasi kata sandi Anda sebelum melanjutkan.
        </p>

        <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
            @csrf
            <x-input label="Kata Sandi" name="password" type="password" required autocomplete="current-password" />
            <x-button type="submit">Konfirmasi</x-button>
        </form>
    </div>
</x-guest-layout>
