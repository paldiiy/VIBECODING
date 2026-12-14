<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transfer', $this->route('ticket')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'assignee_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'admin')
                    ->where('is_active', true),
                Rule::notIn([$this->user()?->id]),
            ],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => 'versi tiket',
            'assignee_id' => 'admin tujuan',
            'reason' => 'alasan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assignee_id.exists' => 'Admin tujuan tidak ditemukan atau tidak aktif.',
            'assignee_id.not_in' => 'Pilih admin lain sebagai tujuan alihkan.',
        ];
    }
}
