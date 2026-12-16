<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IllegalTicketTransitionException;
use App\Exceptions\StaleTicketException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\MoveTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketManagementService;
use App\Services\TicketStatusTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    /**
     * Staff hanya melihat tiket unitnya; admin melihat semua.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->with(['serviceUnit', 'category', 'assignee'])
            ->when(auth()->user()->isStaff(), fn ($query) => $query->where('service_unit_id', auth()->user()->service_unit_id))
            ->when(request('type'), fn ($query, $value) => $query->where('type', $value))
            ->when(request('service_unit_id'), fn ($query, $value) => $query->where('service_unit_id', $value))
            ->when(request('status'), fn ($query, $value) => $query->where('status', $value))
            ->when(request('priority'), fn ($query, $value) => $query->where('priority', $value))
            ->when(request('q'), function ($query, $value) {
                $query->where(function ($search) use ($value) {
                    $search->where('ticket_number', 'like', "%{$value}%")
                        ->orWhere('title', 'like', "%{$value}%")
                        ->orWhere('description', 'like', "%{$value}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'units' => ServiceUnit::orderBy('name')->get(),
            'types' => Ticket::TYPES,
            'statuses' => Ticket::STATUSES,
            'priorities' => Ticket::PRIORITIES,
        ]);
    }

    /**
     * Menggunakan kembali detail tiket dengan tambahan panel aksi staff/admin.
     */
    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $canSeeInternal = Gate::allows('manageInternalNotes', $ticket);

        return view('tickets.show', [
            'ticket' => $ticket->load(['serviceUnit', 'category', 'attachments']),
            'comments' => $ticket->comments()
                ->with('user')
                ->when(! $canSeeInternal, fn ($query) => $query->where('is_internal', false))
                ->oldest()
                ->get(),
            'timeline' => $ticket->histories()->with('user')->oldest()->get(),
            'canSeeInternal' => $canSeeInternal,
            'canComment' => Gate::allows('comment', $ticket),
            'canRate' => Gate::allows('rate', $ticket),
            'isAdminPanel' => true,
            'statuses' => Ticket::STATUSES,
            'staff' => User::where('role', 'staff')->orderBy('name')->get(),
            'units' => ServiceUnit::orderBy('name')->get(),
        ]);
    }

    public function updateStatus(
        UpdateTicketStatusRequest $request,
        Ticket $ticket,
        TicketStatusTransitionService $transitions
    ): RedirectResponse {
        $this->authorize('changeStatus', $ticket);

        $status = $request->validated('status');

        try {
            $transitions->changeStatus(
                ticket: $ticket,
                toStatus: $status,
                expectedVersion: (int) $request->validated('version'),
                actor: auth()->user(),
                officialResponse: $request->validated('official_response'),
                rejectionReason: $request->validated('rejection_reason'),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        } catch (IllegalTicketTransitionException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        if ($status === $ticket->status) {
            return back()->with('info', 'Status laporan tidak berubah.');
        }

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function assign(
        AssignTicketRequest $request,
        Ticket $ticket,
        TicketManagementService $management
    ): RedirectResponse {
        $this->authorize('assign', $ticket);

        $assignedTo = $request->validated('assigned_to');

        try {
            $management->assign(
                ticket: $ticket,
                expectedVersion: (int) $request->validated('version'),
                assignedTo: $assignedTo === null ? null : (int) $assignedTo,
                actor: auth()->user(),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        }

        return back()->with('success', 'Penugasan petugas berhasil disimpan.');
    }

    public function move(
        MoveTicketRequest $request,
        Ticket $ticket,
        TicketManagementService $management
    ): RedirectResponse {
        $this->authorize('move', $ticket);

        try {
            $management->move(
                ticket: $ticket,
                expectedVersion: (int) $request->validated('version'),
                serviceUnitId: (int) $request->validated('service_unit_id'),
                actor: auth()->user(),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        }

        return back()->with('success', 'Laporan berhasil dipindahkan ke unit lain.');
    }

    /**
     * Redirect memuat ulang tiket dari DB; flash ini memastikan form memakai
     * status & versi terbaru, bukan nilai lama yang dikirim klien.
     */
    private function staleResponse(StaleTicketException $exception): RedirectResponse
    {
        return back()
            ->with('error', 'Tiket sudah diubah petugas lain')
            ->with('stale_ticket_version', $exception->latestTicket()->version)
            ->with('stale_ticket_status', $exception->latestTicket()->status);
    }
}
