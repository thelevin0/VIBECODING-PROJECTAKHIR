<?php

namespace App\Http\Requests\Api;

class StoreCommentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'body' => 'komentar',
            'is_internal' => 'catatan internal',
        ];
    }
}
