<?php

namespace App\Http\Requests\PerintahDisposisi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePerintahDisposisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $perintahDisposisi = $this->route('perintahDisposisi');

        return [
            'nama_perintah' => [
                'required',
                'string',
                'max:150',
                Rule::unique('tb_disposisi', 'nama_perintah')->ignore($perintahDisposisi?->getKey(), 'id_disposisi'),
            ],
            'status_id' => ['required', 'integer', 'exists:tb_status,id_status'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_perintah.required' => 'Perintah disposisi wajib diisi.',
            'nama_perintah.max' => 'Perintah disposisi maksimal 150 karakter.',
            'nama_perintah.unique' => 'Perintah disposisi sudah digunakan.',
            'status_id.required' => 'Status wajib dipilih.',
            'status_id.exists' => 'Status yang dipilih tidak valid.',
        ];
    }
}
