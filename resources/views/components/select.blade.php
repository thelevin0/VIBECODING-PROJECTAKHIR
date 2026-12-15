@props([
    'label' => null,
    'hint' => null,
])

@php
    // `name` sengaja tidak dijadikan prop agar tetap ikut ter-render pada <select>.
    $name = $attributes->get('name');
    $messages = $name ? $errors->get($name) : [];
    $selectClass = 'ui-input pr-10'.($messages ? ' border-rose-400 focus:border-rose-500 focus:ring-rose-500' : '');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-input-label for="{{ $name }}" :value="$label" />
    @endif

    <select {{ $attributes->merge(['class' => $selectClass]) }} @if ($messages) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
        {{ $slot }}
    </select>

    @if ($hint && ! $messages)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($messages)
        <x-input-error :messages="$messages" id="{{ $name }}-error" />
    @endif
</div>
