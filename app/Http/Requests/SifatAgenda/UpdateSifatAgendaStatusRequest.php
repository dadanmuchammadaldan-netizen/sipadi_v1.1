<?php

namespace App\Http\Requests\SifatAgenda;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSifatAgendaStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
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
