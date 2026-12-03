<?php

namespace App\Http\Requests\SifatAgenda;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSifatAgendaRequest extends FormRequest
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
            'nama_sifatagenda' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tb_sifatagenda', 'nama_sifatagenda')->ignore(
                    $this->route('sifatAgenda')->id_sifatagenda,
                    'id_sifatagenda'
                ),
            ],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_sifatagenda.required' => 'Nama sifat agenda wajib diisi.',
            'nama_sifatagenda.max' => 'Nama sifat agenda maksimal 255 karakter.',
            'nama_sifatagenda.unique' => 'Nama sifat agenda sudah digunakan.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
