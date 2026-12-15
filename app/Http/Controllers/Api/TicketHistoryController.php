<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketHistoryResource;
use App\Models\Ticket;
use App\Models\TicketHistory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;

class TicketHistoryController extends Controller
{
    /**
     * Pelapor hanya melihat jejak status; staff/admin melihat seluruh audit
     * termasuk assign/claim/move dan alamat IP.
     */
    public function index(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->authorize('view', $ticket);

        $user = $request->user();
        $isHandler = $user->isStaff() || $user->isAdmin();

        $histories = $ticket->histories()
            ->with('user')
            ->when(! $isHandler, fn ($query) => $query->whereIn('action', [
                TicketHistory::ACTION_CREATED,
                TicketHistory::ACTION_STATUS_CHANGED,
            ]))
            ->orderBy('created_at')
            ->get();

        return TicketHistoryResource::collection($histories);
    }
}
