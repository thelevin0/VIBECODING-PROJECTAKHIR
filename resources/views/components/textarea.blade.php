@props([
    'label' => null,
    'hint' => null,
    'rows' => 4,
])

@php
    // `name` sengaja tidak dijadikan prop agar tetap ikut ter-render pada <textarea>.
    $name = $attributes->get('name');
    $messages = $name ? $errors->get($name) : [];
    $textareaClass = 'ui-input resize-y'.($messages ? ' border-rose-400 focus:border-rose-500 focus:ring-rose-500' : '');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-input-label for="{{ $name }}" :value="$label" />
    @endif

    <textarea rows="{{ $rows }}" {{ $attributes->merge(['class' => $textareaClass]) }} @if ($messages) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>{{ $slot }}</textarea>

    @if ($hint && ! $messages)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($messages)
        <x-input-error :messages="$messages" id="{{ $name }}-error" />
    @endif
</div>
