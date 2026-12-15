@php
    // Setelah konflik versi, pakai data terbaru hasil flash controller, bukan old input yang basi.
    $currentStatus = session('stale_ticket_status', $ticket->status);
    $currentVersion = session('stale_ticket_version', $ticket->version);
@endphp

<x-card title="Aksi Penanganan" subtitle="Kelola status, penugasan, dan unit penangani laporan.">
    {{-- Ubah status --}}
    <form x-data="{ status: '{{ old('status', $currentStatus) }}' }"
          method="POST" action="{{ route('admin.tickets.status', $ticket) }}"
          class="space-y-4 border-b border-slate-100 pb-6">
        @csrf
        @method('PATCH')

        {{-- Versi yang dibaca klien; dikirim balik untuk optimistic locking. --}}
        <input type="hidden" name="version" value="{{ old('version', $currentVersion) }}">

        <x-select label="Ubah Status" name="status" x-model="status" required>
            @foreach ($statuses as $value)
                <option value="{{ $value }}" {{ old('status', $currentStatus) === $value ? 'selected' : '' }}>
                    {{ $statusLabels[$value] }}
                </option>
            @endforeach
        </x-select>

        <div x-show="status === 'resolved'" x-cloak
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0">
            <x-textarea label="Tanggapan Resmi (wajib untuk Selesai)" name="official_response" :rows="3"
                        placeholder="Jelaskan tindak lanjut yang sudah dilakukan">{{ old('official_response', $ticket->official_response) }}</x-textarea>
        </div>

        <div x-show="status === 'rejected'" x-cloak
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0">
            <x-textarea label="Alasan Penolakan (wajib untuk Ditolak)" name="rejection_reason" :rows="3"
                        placeholder="Jelaskan mengapa laporan ditolak">{{ old('rejection_reason') }}</x-textarea>
        </div>

        <x-button type="submit">
            <x-icon name="check" class="h-4 w-4" />
            Simpan Status
        </x-button>
    </form>

    @if (auth()->user()->isAdmin())
        {{-- Tugaskan teknisi --}}
        <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="space-y-4 border-b border-slate-100 py-6">
            @csrf
            @method('PATCH')
            <input type="hidden" name="version" value="{{ old('version', $currentVersion) }}">

            <x-select label="Teknisi Penangani" name="assigned_to">
                <option value="">Belum ditugaskan</option>
                @foreach ($staff as $person)
                    <option value="{{ $person->id }}" {{ old('assigned_to', $ticket->assigned_to) == $person->id ? 'selected' : '' }}>
                        {{ $person->name }}{{ $person->serviceUnit ? ' — '.$person->serviceUnit->name : '' }}
                    </option>
                @endforeach
            </x-select>

            <x-button type="submit" variant="secondary">
                <x-icon name="user" class="h-4 w-4" />
                Simpan Penugasan
            </x-button>
        </form>

        {{-- Pindah unit --}}
        <form method="POST" action="{{ route('admin.tickets.move', $ticket) }}" class="space-y-4 pt-6">
            @csrf
            @method('PATCH')
            <input type="hidden" name="version" value="{{ old('version', $currentVersion) }}">

            <x-select label="Pindahkan ke Unit" name="service_unit_id" required
                      hint="Jika teknisi lama bukan teknisi unit baru, penugasan akan dikosongkan.">
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" {{ old('service_unit_id', $ticket->service_unit_id) == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }}
                    </option>
                @endforeach
            </x-select>

            <x-button type="submit" variant="secondary">
                <x-icon name="arrow-right" class="h-4 w-4" />
                Pindahkan
            </x-button>
        </form>
    @endif
</x-card>
