@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'ui-input disabled:cursor-not-allowed disabled:bg-slate-100']) }}>
