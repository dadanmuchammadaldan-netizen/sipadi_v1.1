<?php

namespace App\Http\Requests\PerintahDisposisi;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePerintahDisposisiStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
