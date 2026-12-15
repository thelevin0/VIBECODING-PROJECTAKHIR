@props([
    'title' => null,
    'subtitle' => null,
    'hover' => false,
    'bodyClass' => 'p-5 sm:p-6',
])

<section {{ $attributes->merge(['class' => 'ui-card page-enter'.($hover ? ' ui-card-hover' : '')]) }}>
    @if ($title || isset($header))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($header)
                <div class="shrink-0">{{ $header }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-slate-100 px-5 py-3 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</section>
