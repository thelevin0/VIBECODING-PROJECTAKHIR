<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackTicketRequest;
use App\Models\Ticket;
use App\Models\TicketHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function create(): View
    {
        return view('track.create');
    }

    public function show(TrackTicketRequest $request): View|RedirectResponse
    {
        $ticket = Ticket::query()
            ->where('ticket_number', $request->input('ticket_number'))
            ->where('tracking_code', $request->input('tracking_code'))
            ->with(['serviceUnit', 'category'])
            ->first();

        if (! $ticket) {
            return back()
                ->withErrors(['ticket_number' => 'Nomor tiket atau kode lacak tidak ditemukan.'])
                ->withInput();
        }

        // Hanya timeline status yang ditampilkan. Catatan internal, penugasan,
        // dan riwayat pindah unit tidak pernah dipapar ke halaman lacak publik.
        $timeline = $ticket->histories()
            ->whereIn('action', [TicketHistory::ACTION_CREATED, TicketHistory::ACTION_STATUS_CHANGED])
            ->orderBy('created_at')
            ->get();

        return view('track.show', [
            'ticket' => $ticket,
            'timeline' => $timeline,
        ]);
    }
}
