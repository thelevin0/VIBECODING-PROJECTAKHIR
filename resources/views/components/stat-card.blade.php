@props([
    'label' => '',
    'value' => '',
    'icon' => null,
    'tone' => 'indigo',
])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'blue' => 'bg-blue-50 text-blue-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $toneClass = $tones[$tone] ?? $tones['indigo'];
@endphp

<div {{ $attributes->merge(['class' => 'ui-card ui-card-hover page-enter p-5']) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $value }}</p>
            @isset($footer)
                <div class="mt-2 text-xs text-slate-500">{{ $footer }}</div>
            @endisset
        </div>
        @if ($icon)
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
</div>
