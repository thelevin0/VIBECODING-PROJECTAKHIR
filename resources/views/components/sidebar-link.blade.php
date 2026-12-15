@props(['active' => false, 'icon' => 'circle'])

@php
    $classes = $active
        ? 'flex items-center gap-3 rounded-lg bg-indigo-50 px-3 py-2.5 text-sm font-medium text-indigo-700'
        : 'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    <x-icon :name="$icon" class="h-[18px] w-[18px] shrink-0" />
    <span>{{ $slot }}</span>
</a>
