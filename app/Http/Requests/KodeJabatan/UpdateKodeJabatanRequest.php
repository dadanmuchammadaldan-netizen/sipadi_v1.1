<?php

namespace App\Http\Requests\KodeJabatan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKodeJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_jabatan' => ['required', 'string', 'max:255'],
            'pemilik_kode' => ['required', 'integer', 'exists:tb_jabatan,id_jabatan'],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_jabatan.required' => 'Kode jabatan wajib diisi.',
            'pemilik_kode.required' => 'Pemilik kode wajib dipilih.',
            'pemilik_kode.exists' => 'Pemilik kode yang dipilih tidak valid.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
