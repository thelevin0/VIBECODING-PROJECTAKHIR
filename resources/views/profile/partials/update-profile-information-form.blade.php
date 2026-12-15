<section>
    <header>
        <h3 class="text-base font-semibold text-slate-900">Informasi Profil</h3>
        <p class="mt-1 text-sm text-slate-500">Perbarui nama dan alamat email akun Anda.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <x-input label="Nama" name="name" type="text" :value="old('name', $user->name)" required autofocus autocomplete="name" />
        <x-input label="Email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p>Alamat email Anda belum terverifikasi.
                    <button form="send-verification" class="font-medium underline underline-offset-2">Kirim ulang email verifikasi</button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 font-medium">Tautan verifikasi baru telah dikirim ke email Anda.</p>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5">
            <x-button type="submit">Simpan</x-button>
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="text-sm text-emerald-600">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
