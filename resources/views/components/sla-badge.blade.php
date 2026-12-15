@props(['ticket', 'size' => 'sm'])

@if ($ticket->isOverdue())
    @php
        $sizeClass = $size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
    @endphp
    <span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-red-100 font-medium text-red-800 ring-1 ring-inset ring-red-200 '.$sizeClass]) }}>
        Terlambat
    </span>
@endif
