<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'version' => $this->version,
            'note' => $this->note,
            'actor_name' => $this->actor_name ?? $this->user?->name,
            'ip_address' => $this->when(
                $request->user() && ($request->user()->isStaff() || $request->user()->isAdmin()),
                $this->ip_address
            ),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
