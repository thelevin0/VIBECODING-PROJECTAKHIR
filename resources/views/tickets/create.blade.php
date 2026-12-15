<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Buat Laporan Baru</h2>
        <p class="mt-1 text-sm text-slate-500">Laporan akan diarahkan ke unit layanan yang Anda pilih.</p>
    </x-slot>

    <x-card class="mx-auto max-w-3xl">
        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-select label="Jenis Laporan" name="type" required>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" {{ old('type', 'complaint') === $type ? 'selected' : '' }}>
                            {{ ['complaint' => 'Pengaduan', 'help_request' => 'Permintaan Bantuan', 'suggestion' => 'Saran'][$type] }}
                        </option>
                    @endforeach
                </x-select>

                <x-select label="Unit Layanan" name="service_unit_id" required>
                    <option value="">Pilih unit layanan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ old('service_unit_id') == $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select label="Kategori (opsional)" name="category_id">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select label="Prioritas" name="priority" required>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority }}" {{ old('priority', 'medium') === $priority ? 'selected' : '' }}>
                            {{ ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'urgent' => 'Mendesak'][$priority] }}
                        </option>
                    @endforeach
                </x-select>

                <div class="sm:col-span-2">
                    <x-input label="Judul Laporan" name="title" type="text" :value="old('title')"
                             placeholder="Ringkas kendala yang dialami" required autofocus />
                </div>

                <div class="sm:col-span-2">
                    <x-textarea label="Deskripsi" name="description" rows="5"
                                placeholder="Jelaskan kronologi, lokasi, dan dampak kendala" required>{{ old('description') }}</x-textarea>
                </div>

                <x-input label="Tanggal Kejadian (opsional)" name="incident_date" type="date" :value="old('incident_date')" />

                <div class="space-y-1.5">
                    <x-input-label for="attachments" :value="__('Lampiran Bukti (opsional)')" />
                    <input id="attachments" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf"
                           class="ui-input file:me-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-xs text-slate-500">Maksimal 3 file, masing-masing 2 MB (JPG/PNG/PDF).</p>
                    <x-input-error :messages="$errors->get('attachments')" class="mt-1" />
                    <x-input-error :messages="$errors->get('attachments.*')" class="mt-1" />
                </div>
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }}
                       class="mt-0.5 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="text-sm text-slate-700">Kirim sebagai anonim (identitas tidak ditampilkan ke teknisi)</span>
            </label>

            <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-200 pt-5">
                <a href="{{ route('tickets.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Batal</a>
                <x-button type="submit">
                    <x-icon name="upload" class="h-4 w-4" />
                    Kirim Laporan
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
