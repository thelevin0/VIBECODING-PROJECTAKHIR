@props([
    'label' => null,
    'hint' => null,
])

@php
    // `name` sengaja tidak dijadikan prop agar tetap ikut ter-render pada <input>.
    $name = $attributes->get('name');
    $messages = $name ? $errors->get($name) : [];
    $inputClass = 'ui-input'.($messages ? ' border-rose-400 focus:border-rose-500 focus:ring-rose-500' : '');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-input-label for="{{ $name }}" :value="$label" />
    @endif

    <input {{ $attributes->merge(['class' => $inputClass]) }} @if ($messages) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>

    @if ($hint && ! $messages)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($messages)
        <x-input-error :messages="$messages" id="{{ $name }}-error" />
    @endif
</div>
