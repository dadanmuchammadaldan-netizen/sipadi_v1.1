<?php

namespace App\Http\Requests\Jabatan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_jabatan' => ['required', 'string', 'max:255'],
            'alias_jabatan' => ['nullable', 'string', 'max:255'],
            'direktorat_id' => ['required', 'integer', 'exists:tb_direktorat,id_direktorat'],
            'lvjabatan_id' => ['required', 'integer', 'exists:tb_lvjabatan,id_lvjabatan'],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_jabatan.required' => 'Nama jabatan wajib diisi.',
            'alias_jabatan.max' => 'Alias jabatan maksimal 255 karakter.',
            'direktorat_id.required' => 'Direktorat wajib dipilih.',
            'direktorat_id.exists' => 'Direktorat yang dipilih tidak valid.',
            'lvjabatan_id.required' => 'Level jabatan wajib dipilih.',
            'lvjabatan_id.exists' => 'Level jabatan yang dipilih tidak valid.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
            'urutan.integer' => 'Urutan harus berupa angka.',
        ];
    }
}
