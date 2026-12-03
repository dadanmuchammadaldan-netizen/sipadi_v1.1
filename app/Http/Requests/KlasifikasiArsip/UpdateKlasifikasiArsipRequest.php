<?php

namespace App\Http\Requests\KlasifikasiArsip;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKlasifikasiArsipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $klasifikasiArsip = $this->route('klasifikasiArsip');

        return [
            'kode_arsip' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tb_kodearsip', 'kode_arsip')->ignore($klasifikasiArsip?->getKey(), 'id_kodearsip'),
            ],
            'nama_kodearsip' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_arsip.required' => 'Kode arsip wajib diisi.',
            'kode_arsip.max' => 'Kode arsip maksimal 255 karakter.',
            'kode_arsip.unique' => 'Kode arsip sudah digunakan.',
            'nama_kodearsip.required' => 'Nama klasifikasi arsip wajib diisi.',
            'nama_kodearsip.max' => 'Nama klasifikasi arsip maksimal 255 karakter.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
