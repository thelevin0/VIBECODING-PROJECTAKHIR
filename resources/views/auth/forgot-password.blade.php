<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Lupa Kata Sandi?</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Masukkan alamat email Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>

        <x-auth-session-status class="mt-5" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
            @csrf
            <x-input label="Email" name="email" type="email" :value="old('email')" required autofocus />
            <x-button type="submit">Kirim Tautan Reset</x-button>
        </form>

        <p class="mt-6 border-t border-slate-200 pt-5">
            <a href="{{ route('login') }}" class="ui-link text-sm">Kembali ke halaman masuk</a>
        </p>
    </div>
</x-guest-layout>
