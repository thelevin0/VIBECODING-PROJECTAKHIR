<x-guest-layout>
    <div class="mx-auto max-w-md">
        <div class="mb-6 flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
            <x-icon name="search" class="h-6 w-6" />
        </div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Lacak Pengaduan</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Masukkan nomor tiket dan kode lacak yang Anda terima saat mengirim laporan.
        </p>

        @if ($errors->any())
            <div class="mt-5">
                <x-alert type="error" :message="$errors->first()" :timeout="0" />
            </div>
        @endif

        <form method="POST" action="{{ route('track.show') }}" class="mt-6 space-y-5">
            @csrf

            <x-input label="Nomor Tiket" name="ticket_number" type="text"
                     :value="old('ticket_number')" placeholder="HD-20261118-0001" required autofocus />
            <x-input label="Kode Lacak" name="tracking_code" type="text"
                     :value="old('tracking_code')" placeholder="AB12CD34" maxlength="8"
                     class="uppercase tracking-[0.2em]" required />

            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <a href="{{ route('anonymous.create') }}" class="ui-link text-sm">Buat laporan baru</a>
                <x-button type="submit">
                    <x-icon name="search" class="h-4 w-4" />
                    Lacak
                </x-button>
            </div>
        </form>
    </div>
</x-guest-layout>
