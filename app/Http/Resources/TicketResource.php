<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * `version` sengaja selalu dikirim: klien wajib mengirimnya kembali saat
     * mengubah status/assign/claim agar optimistic locking bekerja.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_number' => $this->ticket_number,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'version' => $this->version,
            'priority' => $this->priority,
            'service_unit_id' => $this->service_unit_id,
            'service_unit' => $this->whenLoaded('serviceUnit', fn () => $this->serviceUnit?->name),
            'category_id' => $this->category_id,
            'assigned_to' => $this->assigned_to,
            'is_anonymous' => (bool) $this->is_anonymous,
            'official_response' => $this->official_response,
            'responded_at' => $this->responded_at?->toJSON(),
            'resolved_at' => $this->resolved_at?->toJSON(),
            'incident_date' => $this->incident_date?->toJSON(),
            'due_at' => $this->due_at?->toJSON(),
            'is_overdue' => $this->isOverdue(),
            'rating' => $this->rating,
            'feedback' => $this->feedback,
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}
