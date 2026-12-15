<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnonymousReportRequest;
use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Services\TicketCreationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnonymousReportController extends Controller
{
    public function create(): View
    {
        return view('anonymous.create', [
            'units' => ServiceUnit::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'types' => Ticket::TYPES,
            'priorities' => Ticket::PRIORITIES,
        ]);
    }

    public function store(StoreAnonymousReportRequest $request, TicketCreationService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['is_anonymous'] = true;
        $data['reporter_name'] = $data['contact_name'] ?? null;
        $data['reporter_email'] = $data['contact_email'] ?? null;

        // Reporter tidak pernah dikirim ke service: user_id tetap null.
        $ticket = $service->create($data, null, $request->file('attachments', []));

        return redirect()->route('anonymous.created')->with([
            'ticket_number' => $ticket->ticket_number,
            'tracking_code' => $ticket->tracking_code,
        ]);
    }

    /**
     * Nomor tiket dan kode lacak hanya tampil sekali lewat flash session.
     */
    public function created(): View|RedirectResponse
    {
        if (! session('ticket_number')) {
            return redirect()->route('anonymous.create');
        }

        return view('anonymous.created');
    }
}
