<x-app-layout>
    @php
        $typeLabels = [
            'complaint' => 'Pengaduan',
            'help_request' => 'Permintaan Bantuan',
            'suggestion' => 'Saran',
        ];
        $monthLabels = $months->map(fn ($item) => implode('/', array_reverse(explode('-', $item['month']))))->all();
        $monthTotals = $months->pluck('total')->all();
        $unitLabels = $units->pluck('name')->all();
        $unitTotals = $units->pluck('tickets_count')->all();
        $typeChartLabels = $typeCounts->keys()->map(fn ($type) => $typeLabels[$type])->all();
        $typeChartTotals = $typeCounts->values()->all();
    @endphp

    <x-slot name="header">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Admin &middot; Rekapitulasi</p>
            <h2 class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Laporan Rekap Pengaduan</h2>
        </div>
    </x-slot>

    <div class="space-y-6">
        {{-- Filter rentang tanggal --}}
        <x-card title="Rentang Waktu" subtitle="Filter rekap berdasarkan tanggal pembuatan laporan.">
            <form method="GET" action="{{ route('admin.reports.index') }}"
                  class="grid grid-cols-1 gap-4 sm:grid-cols-4 sm:items-end" data-no-loading>
                <x-input label="Dari Tanggal" name="from" type="date" :value="request('from')" />
                <x-input label="Sampai Tanggal" name="to" type="date" :value="request('to')" />
                <div class="flex flex-wrap items-center justify-end gap-3 sm:col-span-2">
                    <a href="{{ route('admin.reports.index') }}" class="text-sm text-slate-500 transition-colors duration-150 hover:text-slate-900">Reset</a>
                    <x-button type="submit">
                        <x-icon name="filter" class="h-4 w-4" />
                        Terapkan Filter
                    </x-button>
                </div>
            </form>
        </x-card>

        {{-- Kartu ringkasan --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <x-stat-card label="Total Laporan" :value="$total" icon="inbox" tone="indigo" />
            <x-stat-card label="Laporan Selesai" :value="$resolvedCount" icon="check" tone="emerald" />
            <x-stat-card label="Rata-rata Waktu Selesai" :value="$averageResolutionHours === null ? '-' : $averageResolutionHours" icon="clock" tone="amber">
                <x-slot name="footer">
                    {{ $averageResolutionHours === null ? '' : 'jam' }}
                </x-slot>
            </x-stat-card>
            <x-stat-card label="Rata-rata Rating" :value="$averageRating === null ? '-' : number_format($averageRating, 2)" icon="star" tone="rose">
                <x-slot name="footer">
                    {{ $ratedCount ? '/ '.$ratedCount.' penilaian' : '' }}
                </x-slot>
            </x-stat-card>
        </div>

        {{-- Grafik --}}
        <p id="chart-note" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Grafik tidak dapat dimuat (Chart.js tidak tersedia). Tabel di bawah tetap menampilkan seluruh data.
        </p>

        <x-card title="Jumlah Laporan per Bulan" subtitle="Tren laporan dari waktu ke waktu.">
            <div class="relative h-64">
                <canvas id="chart-months" data-chart></canvas>
            </div>
        </x-card>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-card title="Jumlah Laporan per Unit" subtitle="Distribusi laporan antar unit layanan.">
                <div class="relative h-64">
                    <canvas id="chart-units" data-chart></canvas>
                </div>
            </x-card>
            <x-card title="Jumlah Laporan per Jenis" subtitle="Perbandingan pengaduan, bantuan, dan saran.">
                <div class="relative h-64">
                    <canvas id="chart-types" data-chart></canvas>
                </div>
            </x-card>
        </div>

        {{-- Tabel rekap --}}
        <div class="grid gap-5 lg:grid-cols-3">
            <x-card :bodyClass="'p-0'" title="Rekap per Unit">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit</th>
                                <th class="px-4 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($units as $unit)
                                <tr class="transition-colors duration-150 hover:bg-slate-50">
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $unit->name }}</td>
                                    <td class="px-4 py-3 text-end text-sm font-semibold text-slate-900">{{ $unit->tickets_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada unit.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card :bodyClass="'p-0'" title="Rekap per Jenis">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jenis</th>
                                <th class="px-4 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($typeCounts as $type => $count)
                                <tr class="transition-colors duration-150 hover:bg-slate-50">
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $typeLabels[$type] }}</td>
                                    <td class="px-4 py-3 text-end text-sm font-semibold text-slate-900">{{ $count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada laporan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card :bodyClass="'p-0'" title="Rekap per Bulan">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-semibold uppercase tracking-wide text-slate-500">Bulan</th>
                                <th class="px-4 py-3 text-end text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($months as $item)
                                <tr class="transition-colors duration-150 hover:bg-slate-50">
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ implode('/', array_reverse(explode('-', $item['month']))) }}</td>
                                    <td class="px-4 py-3 text-end text-sm font-semibold text-slate-900">{{ $item['total'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada laporan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const monthLabels = @json($monthLabels);
            const monthTotals = @json($monthTotals);
            const unitLabels = @json($unitLabels);
            const unitTotals = @json($unitTotals);
            const typeLabels = @json($typeChartLabels);
            const typeTotals = @json($typeChartTotals);

            if (! window.Chart) {
                document.querySelectorAll('[data-chart]').forEach(function (canvas) {
                    canvas.closest('.relative').classList.add('hidden');
                });
                document.getElementById('chart-note').classList.remove('hidden');
                return;
            }

            const baseOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11 } } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#64748b', font: { size: 11 } }, grid: { color: '#f1f5f9' } }
                }
            };

            new Chart(document.getElementById('chart-months'), {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: monthTotals,
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.12)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#4f46e5',
                        pointRadius: 3
                    }]
                },
                options: baseOptions
            });

            new Chart(document.getElementById('chart-units'), {
                type: 'bar',
                data: {
                    labels: unitLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: unitTotals,
                        backgroundColor: '#6366f1',
                        borderRadius: 6,
                        maxBarThickness: 36
                    }]
                },
                options: baseOptions
            });

            new Chart(document.getElementById('chart-types'), {
                type: 'doughnut',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        data: typeTotals,
                        backgroundColor: ['#4f46e5', '#0ea5e9', '#f59e0b'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: '#475569', boxWidth: 12, padding: 16 } }
                    }
                }
            });
        });
    </script>
</x-app-layout>
