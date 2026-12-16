<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Services\TicketCreationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $this->authorize('viewAny', Ticket::class);

        if (auth()->user()->role !== 'user') {
            return redirect()->route('admin.tickets.index');
        }

        $tickets = Ticket::query()
            ->where('user_id', auth()->id())
            ->with(['serviceUnit', 'category'])
            ->when(request('type'), fn ($query, $type) => $query->where('type', $type))
            ->when(request('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'types' => Ticket::TYPES,
            'statuses' => Ticket::STATUSES,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', [
            'units' => ServiceUnit::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'types' => Ticket::TYPES,
            'priorities' => Ticket::PRIORITIES,
        ]);
    }

    public function store(StoreTicketRequest $request, TicketCreationService $service): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $data = $request->validated();
        $data['is_anonymous'] = $request->boolean('is_anonymous');

        $ticket = $service->create($data, $request->user(), $request->file('attachments', []));

        if ($ticket->is_anonymous) {
            return redirect()->route('tickets.created')->with([
                'ticket_number' => $ticket->ticket_number,
                'tracking_code' => $ticket->tracking_code,
            ]);
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Laporan berhasil dikirim. Nomor tiket dan kode lacak ditampilkan di bawah ini.');
    }

    /**
     * Konfirmasi sekali lihat untuk laporan anonim.
     */
    public function created(): View|RedirectResponse
    {
        if (! session('ticket_number')) {
            return redirect()->route('tickets.index');
        }

        return view('tickets.created');
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $canSeeInternal = Gate::allows('manageInternalNotes', $ticket);

        $comments = $ticket->comments()
            ->with('user')
            ->when(! $canSeeInternal, fn ($query) => $query->where('is_internal', false))
            ->oldest()
            ->get();

        return view('tickets.show', [
            'ticket' => $ticket->load(['serviceUnit', 'category', 'attachments']),
            'comments' => $comments,
            'timeline' => $ticket->histories()->with('user')->oldest()->get(),
            'canSeeInternal' => $canSeeInternal,
            'canComment' => Gate::allows('comment', $ticket),
            'canRate' => Gate::allows('rate', $ticket),
        ]);
    }
}
