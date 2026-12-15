<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticket_number' => strtoupper(trim((string) $this->input('ticket_number', ''))),
            'tracking_code' => strtoupper(trim((string) $this->input('tracking_code', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_number' => ['required', 'string', 'max:50'],
            'tracking_code' => ['required', 'string', 'size:8', 'regex:/^[A-Z0-9]{8}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ticket_number' => 'nomor tiket',
            'tracking_code' => 'kode lacak',
        ];
    }
}
