<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class AssignTicketRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'staff')),
            ],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'assigned_to' => 'petugas',
            'version' => 'versi tiket',
        ];
    }
}
