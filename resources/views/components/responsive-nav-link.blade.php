@props(['active' => false])

@php
    $classes = $active
        ? 'block w-full rounded-lg border-s-2 border-indigo-500 bg-indigo-50 px-3 py-2.5 text-sm font-medium text-indigo-700'
        : 'block w-full rounded-lg border-s-2 border-transparent px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
