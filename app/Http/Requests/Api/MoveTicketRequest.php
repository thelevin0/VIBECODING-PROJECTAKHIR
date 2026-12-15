<?php

namespace App\Http\Requests\Api;

class MoveTicketRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'service_unit_id' => ['required', 'exists:service_units,id'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'service_unit_id' => 'unit layanan',
            'version' => 'versi tiket',
        ];
    }
}
