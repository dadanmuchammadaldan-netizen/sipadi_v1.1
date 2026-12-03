<?php

namespace App\Http\Requests\LevelJabatan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLevelJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lvjabatan' => ['required', 'string', 'max:255'],
            'kel_lvjabatan' => [
                'required',
                'string',
                Rule::in(['Super Admin', 'Admin', 'BOD', 'BOD-1', 'BOD-2', 'BOD-3', 'BOD-4', '-']),
            ],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
            'squence_lvjabatan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lvjabatan.required' => 'Nama level jabatan wajib diisi.',
            'kel_lvjabatan.required' => 'Kelompok wajib dipilih.',
            'kel_lvjabatan.in' => 'Kelompok yang dipilih tidak valid.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
            'squence_lvjabatan.integer' => 'Urutan harus berupa angka.',
        ];
    }
}
