<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Laporan Anonim Berhasil Dikirim</h2>
    </x-slot>

    <x-card class="mx-auto max-w-2xl">
        <div class="text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <x-icon name="check" class="h-6 w-6" />
            </div>
            <p class="text-sm leading-relaxed text-slate-600">
                Laporan Anda berhasil dikirim. Karena dikirim secara anonim, identitas Anda tidak disimpan.
                <strong>Simpan kode di bawah ini sekarang</strong> — kode ini hanya ditampilkan sekali.
            </p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Nomor Tiket</p>
                <p class="mt-1.5 text-lg font-semibold tracking-wide text-slate-900">{{ session('ticket_number') }}</p>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wide text-indigo-600">Kode Lacak</p>
                <p class="mt-1.5 text-lg font-semibold tracking-[0.2em] text-indigo-900">{{ session('tracking_code') }}</p>
            </div>
        </div>

        <div class="mt-6 border-t border-slate-200 pt-5 text-center">
            <x-button :href="route('tickets.index')" variant="secondary">Selesai</x-button>
        </div>
    </x-card>
</x-app-layout>
