<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketCreationService
{
    public function __construct(
        private TicketNumberGenerator $numbers,
        private TicketAuditService $audit,
        private SlaService $sla,
    ) {}

    /**
     * Dipakai form user maupun form anonim (langkah 7).
     * Pelapor anonim tidak pernah disimpan sebagai user_id.
     */
    public function create(array $data, ?User $reporter, array $files = []): Ticket
    {
        return DB::transaction(function () use ($data, $reporter, $files) {
            $isAnonymous = (bool) ($data['is_anonymous'] ?? false);

            $ticket = Ticket::create([
                'ticket_number' => $this->numbers->generate(),
                'tracking_code' => $this->numbers->trackingCode(),
                'type' => $data['type'],
                'user_id' => $isAnonymous ? null : $reporter?->id,
                'is_anonymous' => $isAnonymous,
                'reporter_name' => $data['reporter_name'] ?? null,
                'reporter_email' => $data['reporter_email'] ?? null,
                'service_unit_id' => $data['service_unit_id'],
                'category_id' => $data['category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'incident_date' => $data['incident_date'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'open',
                // SLA dihitung otomatis dari prioritas; form tidak menerima due_at.
                'due_at' => $data['due_at'] ?? $this->sla->dueAt(
                    $data['priority'] ?? 'medium',
                    ($data['created_at'] ?? null) ? Carbon::parse($data['created_at']) : null,
                ),
            ]);

            $this->audit->record(
                ticket: $ticket,
                action: TicketHistory::ACTION_CREATED,
                fromStatus: null,
                toStatus: 'open',
                note: 'Laporan dibuat.',
                // Pelapor anonim tidak pernah meninggalkan identitas di audit.
                actor: $isAnonymous ? null : $reporter,
            );

            foreach ($files as $file) {
                $this->attach($ticket, $file);
            }

            return $ticket;
        });
    }

    private function attach(Ticket $ticket, UploadedFile $file): void
    {
        $path = $file->store('tickets', 'public');

        TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => null,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }
}
