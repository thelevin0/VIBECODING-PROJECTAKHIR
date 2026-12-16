<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\IllegalTicketTransitionException;
use App\Exceptions\StaleTicketException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AssignTicketRequest;
use App\Http\Requests\Api\ClaimTicketRequest;
use App\Http\Requests\Api\MoveTicketRequest;
use App\Http\Requests\Api\StoreCommentRequest;
use App\Http\Requests\Api\StoreTicketRequest;
use App\Http\Requests\Api\UpdateTicketStatusRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketCreationService;
use App\Services\TicketManagementService;
use App\Services\TicketStatusTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->with(['serviceUnit', 'category'])
            ->when(auth()->user()->isStaff(), fn ($query) => $query->where('service_unit_id', auth()->user()->service_unit_id))
            ->when(! auth()->user()->isStaff() && ! auth()->user()->isAdmin(), fn ($query) => $query->where('user_id', auth()->id()))
            ->when(request('type'), fn ($query, $value) => $query->where('type', $value))
            ->when(request('status'), fn ($query, $value) => $query->where('status', $value))
            ->when(request('priority'), fn ($query, $value) => $query->where('priority', $value))
            ->when(request()->boolean('overdue'), fn ($query) => $query->overdue())
            ->when(request('q'), function ($query, $value) {
                $query->where(function ($search) use ($value) {
                    $search->where('ticket_number', 'like', "%{$value}%")
                        ->orWhere('title', 'like', "%{$value}%");
                });
            })
            ->latest()
            ->paginate(15);

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request, TicketCreationService $creation): JsonResponse
    {
        $this->authorize('create', Ticket::class);

        $data = $request->validated();
        $isAnonymous = (bool) ($data['is_anonymous'] ?? false);

        $ticket = $creation->create(
            $data,
            $isAnonymous ? null : $request->user(),
            $request->file('attachments', []),
        );

        // Kode lacak hanya dipaparkan sekali, seperti alur anonim di web.
        return (new TicketResource($ticket))
            ->additional(['tracking_code' => $ticket->tracking_code])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        $this->authorize('view', $ticket);

        return new TicketResource($ticket->load(['serviceUnit', 'category']));
    }

    public function updateStatus(
        UpdateTicketStatusRequest $request,
        Ticket $ticket,
        TicketStatusTransitionService $transitions
    ): JsonResponse {
        $this->authorize('changeStatus', $ticket);

        $status = $request->validated('status');

        try {
            $updated = $transitions->changeStatus(
                ticket: $ticket,
                toStatus: $status,
                expectedVersion: (int) $request->validated('version'),
                actor: $request->user(),
                officialResponse: $request->validated('official_response'),
                rejectionReason: $request->validated('rejection_reason'),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        } catch (IllegalTicketTransitionException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        if ($status === $ticket->status) {
            return response()->json([
                'message' => 'Status laporan tidak berubah.',
                'ticket' => new TicketResource($updated),
            ]);
        }

        return response()->json([
            'message' => 'Status laporan berhasil diperbarui.',
            'ticket' => new TicketResource($updated),
        ]);
    }

    public function claim(
        ClaimTicketRequest $request,
        Ticket $ticket,
        TicketManagementService $management
    ): JsonResponse {
        $this->authorize('claim', $ticket);

        try {
            $updated = $management->claim(
                ticket: $ticket,
                expectedVersion: (int) $request->validated('version'),
                actor: $request->user(),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        }

        return response()->json([
            'message' => 'Laporan berhasil diambil.',
            'ticket' => new TicketResource($updated),
        ]);
    }

    public function assign(
        AssignTicketRequest $request,
        Ticket $ticket,
        TicketManagementService $management
    ): JsonResponse {
        $this->authorize('assign', $ticket);

        try {
            $updated = $management->assign(
                ticket: $ticket,
                expectedVersion: (int) $request->validated('version'),
                assignedTo: $request->validated('assigned_to') === null
                    ? null
                    : (int) $request->validated('assigned_to'),
                actor: $request->user(),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        }

        return response()->json([
            'message' => 'Petugas penangani berhasil diperbarui.',
            'ticket' => new TicketResource($updated),
        ]);
    }

    public function move(
        MoveTicketRequest $request,
        Ticket $ticket,
        TicketManagementService $management
    ): JsonResponse {
        $this->authorize('move', $ticket);

        try {
            $updated = $management->move(
                ticket: $ticket,
                expectedVersion: (int) $request->validated('version'),
                serviceUnitId: (int) $request->validated('service_unit_id'),
                actor: $request->user(),
            );
        } catch (StaleTicketException $exception) {
            return $this->staleResponse($exception);
        }

        return response()->json([
            'message' => 'Laporan berhasil dipindahkan ke unit lain.',
            'ticket' => new TicketResource($updated),
        ]);
    }

    public function storeComment(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('comment', $ticket);

        $isInternal = $request->boolean('is_internal');

        if ($isInternal) {
            // Catatan internal hanya untuk staff unit terkait dan admin.
            $this->authorize('manageInternalNotes', $ticket);
        }

        $comment = $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
            'is_internal' => $isInternal,
        ]);

        return (new CommentResource($comment->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    private function staleResponse(StaleTicketException $exception): JsonResponse
    {
        return response()->json([
            'message' => 'Tiket sudah diubah petugas lain.',
            'code' => 'STALE_TICKET_VERSION',
            'latest_ticket' => new TicketResource($exception->latestTicket()),
        ], 409);
    }
}
