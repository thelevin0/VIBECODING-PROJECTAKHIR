<?php

namespace App\Http\Controllers;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        // Batasi data sesuai peran sebelum menghitung statistik.
        $query = Ticket::query();

        if ($user->isStaff()) {
            $query->where('service_unit_id', $user->service_unit_id);
        } elseif (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentTickets = (clone $query)
            ->with(['serviceUnit', 'category'])
            ->latest()
            ->take(5)
            ->get();

        $typeCounts = $user->isAdmin()
            ? (clone $query)->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type')
            : collect();

        $unitCounts = $user->isAdmin()
            ? ServiceUnit::withCount('tickets')->orderByDesc('tickets_count')->orderBy('name')->get()
            : collect();

        return view('dashboard', [
            'statuses' => Ticket::STATUSES,
            'types' => Ticket::TYPES,
            'statusCounts' => $statusCounts,
            'recentTickets' => $recentTickets,
            'typeCounts' => $typeCounts,
            'unitCounts' => $unitCounts,
            'total' => $statusCounts->sum(),
        ]);
    }
}
