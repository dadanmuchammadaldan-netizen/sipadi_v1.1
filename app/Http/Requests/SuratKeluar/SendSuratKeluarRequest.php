<?php

namespace App\Http\Requests\SuratKeluar;

use App\Models\SuratKeluar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class SendSuratKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function validateWithSurat(SuratKeluar $surat): void
    {
        $errors = [];

        if (empty($surat->perihal)) {
            $errors['perihal'] = 'Perihal wajib diisi sebelum dikirim.';
        }

        if (empty($surat->isi_surat)) {
            $errors['isi_surat'] = 'Isi Surat wajib diisi sebelum dikirim.';
        }

        if (empty($surat->pemeriksa_id)) {
            $errors['pemeriksa_id'] = 'Pemeriksa wajib dipilih sebelum dikirim.';
        }

        if (empty($surat->penandatangan_id)) {
            $errors['penandatangan_id'] = 'Penandatangan wajib dipilih sebelum dikirim.';
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}
