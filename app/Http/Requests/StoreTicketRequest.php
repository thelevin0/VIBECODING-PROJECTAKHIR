<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', Ticket::TYPES)],
            'service_unit_id' => ['required', 'exists:service_units,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'priority' => ['required', 'in:'.implode(',', Ticket::PRIORITIES)],
            'is_anonymous' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'service_unit_id' => 'unit layanan',
            'category_id' => 'kategori',
            'incident_date' => 'tanggal kejadian',
            'attachments.*' => 'lampiran',
        ];
    }
}
