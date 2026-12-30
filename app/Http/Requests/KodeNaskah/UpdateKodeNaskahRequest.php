<?php

namespace App\Http\Requests\KodeNaskah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKodeNaskahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kodeNaskah = $this->route('kodeNaskah');

        return [
            'kode_naskah' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tb_kodenaskah', 'kode_naskah')->ignore($kodeNaskah?->getKey(), 'id_kodenaskah'),
            ],
            'nama_kodenaskah' => [
                'required',
                'string',
                'max:150',
            ],
            'deskripsi' => ['nullable', 'string'],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
            'allowed_modules' => ['nullable', 'array'],
            'allowed_modules.*' => ['string', Rule::in(array_keys(\App\Models\KodeNaskah\KodeNaskah::REKAM_MODULES))],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_naskah.required' => 'Kode naskah wajib diisi.',
            'kode_naskah.max' => 'Kode naskah maksimal 20 karakter.',
            'kode_naskah.unique' => 'Kode naskah sudah digunakan.',
            'nama_kodenaskah.required' => 'Nama kode naskah wajib diisi.',
            'nama_kodenaskah.max' => 'Nama kode naskah maksimal 150 karakter.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
