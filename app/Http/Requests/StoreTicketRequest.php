<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['judul', 'uraian'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed[$field] = trim($value);
            }
        }

        $this->merge($trimmed);
    }

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOperator() || $user->isOpd());
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = [
            'judul' => ['required', 'string', 'max:255'],
            'uraian' => ['required', 'string'],
        ];

        if ($this->user()->isOperator()) {
            $rules['opd_id'] = ['required', 'integer', 'exists:opds,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi dan tidak boleh hanya berisi spasi.',
            'judul.string' => 'Judul harus berupa teks.',
            'judul.max' => 'Judul maksimal :max karakter.',
            'uraian.required' => 'Uraian wajib diisi dan tidak boleh hanya berisi spasi.',
            'uraian.string' => 'Uraian harus berupa teks.',
            'opd_id.required' => 'Pilih OPD pelapor.',
            'opd_id.integer' => 'OPD pelapor tidak valid.',
            'opd_id.exists' => 'OPD yang dipilih tidak terdaftar.',
        ];
    }
}
