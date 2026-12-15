<?php

namespace App\Http\Requests\Api;

class ClaimTicketRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'version' => 'versi tiket',
        ];
    }
}
