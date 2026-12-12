<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOperator() === true;
    }

    /**
     * @return array<string, array<int, string|object>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Ticket::STATUS_ORDER)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status baru wajib dipilih.',
            'status.string' => 'Status baru tidak valid.',
            'status.in' => 'Status harus salah satu dari Baru, Diproses, atau Selesai.',
        ];
    }

    protected function failedAuthorization(): never
    {
        throw new AuthorizationException('Hanya Operator yang boleh mengubah status tiket.');
    }
}
