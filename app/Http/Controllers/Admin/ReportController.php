<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Rekap seluruh laporan; diakses hanya oleh admin (middleware role:admin).
     */
    public function index(ReportFilterRequest $request): View
    {
        $from = $request->validated('from')
            ? Carbon::parse($request->validated('from'))->startOfDay()
            : null;
        $to = $request->validated('to')
            ? Carbon::parse($request->validated('to'))->endOfDay()
            : null;

        // Agregasi dilakukan dari satu kumpulan data yang sudah difilter
        // agar semua angka di tabel dan grafik konsisten.
        $tickets = Ticket::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to))
            ->get(['service_unit_id', 'type', 'created_at', 'resolved_at', 'rating']);

        $units = ServiceUnit::withCount(['tickets' => function ($query) use ($from, $to) {
            $query->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
        }])
            ->orderByDesc('tickets_count')
            ->orderBy('name')
            ->get();

        $typeCounts = collect(Ticket::TYPES)
            ->mapWithKeys(fn ($type) => [$type => $tickets->where('type', $type)->count()]);

        $perMonth = $tickets->groupBy(fn (Ticket $ticket) => $ticket->created_at->format('Y-m'))
            ->map(fn ($group) => $group->count());

        $months = collect();
        if ($tickets->isNotEmpty()) {
            $cursor = $tickets->min('created_at')->copy()->startOfMonth();
            $last = $tickets->max('created_at')->copy()->startOfMonth();

            while ($cursor->lte($last)) {
                $key = $cursor->format('Y-m');
                $months->push([
                    'month' => $key,
                    'total' => $perMonth->get($key, 0),
                ]);
                $cursor->addMonth();
            }
        }

        $resolved = $tickets->filter(fn (Ticket $ticket) => $ticket->resolved_at !== null);
        $rated = $tickets->filter(fn (Ticket $ticket) => $ticket->rating !== null);

        $averageResolutionHours = $resolved->isNotEmpty()
            ? round($resolved->avg(fn (Ticket $ticket) => $ticket->created_at->diffInMinutes($ticket->resolved_at) / 60), 1)
            : null;

        $averageRating = $rated->isNotEmpty()
            ? round($rated->avg('rating'), 2)
            : null;

        return view('admin.reports.index', [
            'from' => $request->validated('from'),
            'to' => $request->validated('to'),
            'total' => $tickets->count(),
            'units' => $units,
            'typeCounts' => $typeCounts,
            'months' => $months,
            'resolvedCount' => $resolved->count(),
            'ratedCount' => $rated->count(),
            'averageResolutionHours' => $averageResolutionHours,
            'averageRating' => $averageRating,
        ]);
    }
}
