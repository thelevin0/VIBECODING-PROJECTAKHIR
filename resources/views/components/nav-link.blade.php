@props(['active' => false])

@php
    $classes = $active
        ? 'inline-flex h-16 items-center border-b-2 border-indigo-600 px-1 text-sm font-medium text-indigo-700 transition-colors duration-150'
        : 'inline-flex h-16 items-center border-b-2 border-transparent px-1 text-sm font-medium text-slate-500 transition-colors duration-150 hover:border-slate-300 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
