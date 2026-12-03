<?php

namespace App\Http\Requests\Surat;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisposisiSuratTanggapanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggapan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggapan.string' => 'Tanggapan disposisi tidak valid.',
            'tanggapan.max' => 'Tanggapan disposisi maksimal 2000 karakter.',
        ];
    }
}
