<x-guest-layout>
    <div class="mx-auto max-w-md text-center">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <x-icon name="check" class="h-6 w-6" />
        </div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Laporan Anonim Berhasil Dikirim</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Simpan kedua kode di bawah ini sekarang. <strong>Kode ini hanya tampil sekali</strong> dan diperlukan untuk melacak laporan.
        </p>

        <div class="mt-6 space-y-3 text-start">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Nomor Tiket</p>
                <p class="mt-1.5 text-lg font-semibold tracking-wide text-slate-900">{{ session('ticket_number') }}</p>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-indigo-600">Kode Lacak</p>
                <p class="mt-1.5 text-lg font-semibold tracking-[0.2em] text-indigo-900">{{ session('tracking_code') }}</p>
            </div>
        </div>

        <div class="mt-6 flex flex-col gap-2 border-t border-slate-200 pt-5 text-sm">
            <a href="{{ route('track') }}" class="ui-link inline-flex items-center justify-center gap-1.5">Lacak status laporan <x-icon name="arrow-right" class="h-4 w-4" /></a>
            <a href="{{ route('anonymous.create') }}" class="text-slate-500 transition-colors duration-150 hover:text-slate-900">Kirim laporan lain</a>
        </div>
    </div>
</x-guest-layout>
