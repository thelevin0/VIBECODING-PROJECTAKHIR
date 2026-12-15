<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Services\TicketStatusTransitionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $status = $this->input('status');
        $ticket = $this->route('ticket');

        // Status yang sama masih diizinkan supaya controller bisa memberi pesan "tidak berubah".
        $allowed = $ticket instanceof Ticket
            ? array_merge([$ticket->status], TicketStatusTransitionService::allowedStatuses($ticket->status))
            : Ticket::STATUSES;

        return [
            'version' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in($allowed)],
            'official_response' => [
                Rule::requiredIf($status === 'resolved'),
                'nullable',
                'string',
                'min:5',
                'max:2000',
            ],
            'rejection_reason' => [
                Rule::requiredIf($status === 'rejected'),
                'nullable',
                'string',
                'min:5',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => 'versi tiket',
            'status' => 'status',
            'official_response' => 'tanggapan resmi',
            'rejection_reason' => 'alasan penolakan',
        ];
    }
}
