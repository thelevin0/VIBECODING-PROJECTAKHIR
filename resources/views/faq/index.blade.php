<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Pertanyaan yang Sering Diajukan</h1>
        <p class="mt-1.5 text-sm text-slate-500">Informasi seputar pengaduan dan layanan kampus.</p>
    </div>

    <form method="GET" action="{{ route('faq.index') }}" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end" data-no-loading>
        <div class="flex-1 space-y-1.5">
            <x-input-label for="service_unit_id" :value="__('Filter Unit')" />
            <x-select id="service_unit_id" name="service_unit_id" onchange="this.form.submit()">
                <option value="">Semua unit</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" {{ request('service_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                @endforeach
            </x-select>
        </div>
        <x-button variant="secondary" type="submit" class="sm:w-auto">
            <x-icon name="filter" class="h-4 w-4" />
            Filter
        </x-button>
    </form>

    <div class="space-y-3">
        @forelse ($faqs as $faq)
            <div class="fade-in rounded-xl border border-slate-200 bg-white p-4 transition-shadow duration-200 hover:shadow-soft sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-900">{{ $faq->question }}</p>
                    @if ($faq->serviceUnit)
                        <x-badge type="default" :label="$faq->serviceUnit->name" size="sm" />
                    @endif
                </div>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $faq->answer }}</p>
            </div>
        @empty
            <x-empty-state title="Belum ada FAQ" description="Belum ada FAQ yang dipublikasikan." icon="book" />
        @endforelse
    </div>

    <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-200 pt-5">
        <a href="{{ route('anonymous.create') }}" class="ui-link inline-flex items-center gap-1.5 text-sm">Kirim pengaduan anonim <x-icon name="arrow-right" class="h-4 w-4" /></a>
        <a href="{{ route('track') }}" class="ui-link inline-flex items-center gap-1.5 text-sm">Lacak pengaduan <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </div>
</x-guest-layout>
