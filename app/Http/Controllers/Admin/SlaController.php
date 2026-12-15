<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\SlaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Pemantauan SLA untuk teknisi/admin: tiket aktif yang terlambat atau
 * sebentar lagi jatuh tempo.
 */
class SlaController extends Controller
{
    public function index(SlaService $sla): View
    {
        $this->authorize('viewAny', Ticket::class);

        $base = $this->baseQuery();
        $view = request('view') === 'soon' ? 'soon' : 'overdue';

        $tickets = (clone $base)
            ->when($view === 'soon', fn (Builder $query) => $query->dueSoon(), fn (Builder $query) => $query->overdue())
            ->with(['serviceUnit', 'assignee'])
            ->orderBy('due_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.sla.index', [
            'tickets' => $tickets,
            'overdueCount' => (clone $base)->overdue()->count(),
            'soonCount' => (clone $base)->dueSoon()->count(),
            'view' => $view,
            'hours' => $sla->hours(),
        ]);
    }

    private function baseQuery(): Builder
    {
        return Ticket::query()
            ->when(
                auth()->user()->isStaff(),
                fn (Builder $query) => $query->where('service_unit_id', auth()->user()->service_unit_id)
            );
    }
}
