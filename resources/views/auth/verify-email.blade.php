<x-guest-layout>
    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Verifikasi Alamat Email</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Terima kasih telah mendaftar. Sebelum mulai, klik tautan verifikasi yang baru kami kirim ke email Anda.
            Jika tidak menerimanya, kami dapat mengirim tautan lain.
        </p>

        @if (session('status') == 'verification-link-sent')
            <div class="mt-5">
                <x-alert type="success" :message="__('A new verification link has been sent to the email address you provided during registration.')" />
            </div>
        @endif

        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-button type="submit">Kirim Ulang Tautan Verifikasi</x-button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Keluar</button>
            </form>
        </div>
    </div>
</x-guest-layout>
