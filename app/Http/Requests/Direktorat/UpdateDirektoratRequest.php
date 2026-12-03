<?php

namespace App\Http\Requests\Direktorat;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDirektoratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_direktorat' => ['required', 'string', 'max:45'],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
            'squence_direktorat' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_direktorat.required' => 'Nama direktorat wajib diisi.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
            'squence_direktorat.integer' => 'Urutan harus berupa angka.',
        ];
    }
}
