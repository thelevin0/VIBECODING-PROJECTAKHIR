@props([
    'type' => 'default',
    'label' => null,
    'size' => 'md',
])

@php
    $styles = [
        // Status
        'open' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'in_progress' => 'bg-yellow-100 text-yellow-800 ring-yellow-200',
        'resolved' => 'bg-green-100 text-green-800 ring-green-200',
        'closed' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'rejected' => 'bg-red-100 text-red-800 ring-red-200',
        // Prioritas
        'low' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'medium' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'high' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'urgent' => 'bg-red-100 text-red-800 ring-red-200',
        // Jenis laporan
        'complaint' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'help_request' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'suggestion' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'warning' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'default' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];

    $labels = [
        'open' => 'Menunggu',
        'in_progress' => 'Diproses',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',
        'rejected' => 'Ditolak',
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'urgent' => 'Mendesak',
        'complaint' => 'Pengaduan',
        'help_request' => 'Permintaan Bantuan',
        'suggestion' => 'Saran',
    ];

    $style = $styles[$type] ?? $styles['default'];
    $sizeClass = $size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
    $text = $label ?? ($labels[$type] ?? (string) $slot);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full font-medium ring-1 ring-inset '.$style.' '.$sizeClass]) }}>
    {{ $text }}
</span>
