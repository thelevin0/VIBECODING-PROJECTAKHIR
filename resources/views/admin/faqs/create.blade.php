<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Tambah FAQ</h2>
        <p class="mt-1 text-sm text-slate-500">Tambahkan pertanyaan umum yang tampil di halaman publik.</p>
    </x-slot>

    <x-card class="mx-auto max-w-3xl">
        <form method="POST" action="{{ route('admin.faqs.store') }}" class="space-y-5">
            @csrf

            <x-input label="Pertanyaan" name="question" type="text" :value="old('question')" required autofocus />
            <x-textarea label="Jawaban" name="answer" :rows="5" required>{{ old('answer') }}</x-textarea>

            <x-select label="Unit Terkait (opsional)" name="service_unit_id">
                <option value="">Umum</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" {{ old('service_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                @endforeach
            </x-select>

            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }}
                       class="mt-0.5 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="text-sm text-slate-700">Tampilkan di halaman FAQ publik</span>
            </label>

            <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.faqs.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Batal</a>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
