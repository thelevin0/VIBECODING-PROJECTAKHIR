@props([
    'type' => 'info',
    'message' => null,
    'dismissible' => true,
    'timeout' => 6000,
])

@php
    $styles = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-rose-200 bg-rose-50 text-rose-800',
        'info' => 'border-indigo-200 bg-indigo-50 text-indigo-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    ];
    $icons = [
        'success' => 'check',
        'error' => 'alert',
        'info' => 'information',
        'warning' => 'alert',
    ];
    $style = $styles[$type] ?? $styles['info'];
    $icon = $icons[$type] ?? 'information';
@endphp

<div
    x-cloak
    x-data="{ show: true }"
    x-init="@if ($timeout > 0) setTimeout(() => { show = false }, {{ (int) $timeout }}) @endif"
    x-show="show"
    x-transition:enter="transition duration-200 ease-out"
    x-transition:enter-start="opacity-0 -translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $style }}"
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
>
    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0 opacity-70" />
    <p class="flex-1 leading-relaxed">{{ $message ?? $slot }}</p>

    @if ($dismissible)
        <button type="button" @click="show = false"
                class="-me-1 -mt-1 rounded-md p-1 opacity-60 transition-opacity duration-150 hover:opacity-100 focus:opacity-100"
                aria-label="Tutup notifikasi">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    @endif
</div>
