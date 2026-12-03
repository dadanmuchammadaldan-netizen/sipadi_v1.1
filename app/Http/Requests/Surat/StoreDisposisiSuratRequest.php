<?php

namespace App\Http\Requests\Surat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDisposisiSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kepada_ids' => ['nullable', 'array'],
            'kepada_ids.*' => ['integer', 'distinct', 'exists:tb_jabatan_assignment,id'],
            'disposisi_rows' => ['nullable', 'array'],
            'disposisi_rows.*' => ['string'],
            'perintah_id' => ['nullable', 'integer', 'exists:tb_disposisi,id_disposisi'],
            'perintah_disposisi' => ['nullable', 'array'],
            'perintah_disposisi.*' => ['integer', 'distinct', 'exists:tb_disposisi,id_disposisi'],
            'perintah_tembusan_disposisi' => ['nullable', 'array'],
            'perintah_tembusan_disposisi.*' => ['integer', 'distinct', 'exists:tb_disposisi,id_disposisi'],
            'tembusan_disposisi_ids' => ['nullable', 'array'],
            'tembusan_disposisi_ids.*' => ['integer', 'distinct', 'exists:tb_jabatan_assignment,id'],
            'urgensi_disposisi_id' => ['required', 'integer', 'exists:tb_urgensi_disposisi,id_urgensi_disposisi'],
            'workflow_context' => ['nullable', 'string', 'in:surat_masuk,tembusan_surat_masuk,tembusan_disposisi'],
            'parent_disposisi_id' => ['nullable', 'integer'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'lampiran_disposisi' => ['nullable', 'array'],
            'lampiran_disposisi.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:30720'],
        ];
    }

    public function messages(): array
    {
        return [
            'kepada_ids.array' => 'Penerima disposisi tidak valid.',
            'kepada_ids.*.integer' => 'Penerima disposisi tidak valid.',
            'kepada_ids.*.distinct' => 'Penerima disposisi tidak boleh duplikat.',
            'kepada_ids.*.exists' => 'Penerima disposisi yang dipilih tidak valid.',
            'perintah_id.exists' => 'Perintah disposisi yang dipilih tidak valid.',
            'perintah_disposisi.array' => 'Perintah disposisi tidak valid.',
            'perintah_disposisi.*.integer' => 'Perintah disposisi tidak valid.',
            'perintah_disposisi.*.distinct' => 'Perintah disposisi tidak boleh duplikat.',
            'perintah_disposisi.*.exists' => 'Perintah disposisi yang dipilih tidak valid.',
            'perintah_tembusan_disposisi.array' => 'Perintah tembusan disposisi tidak valid.',
            'perintah_tembusan_disposisi.*.integer' => 'Perintah tembusan disposisi tidak valid.',
            'perintah_tembusan_disposisi.*.distinct' => 'Perintah tembusan disposisi tidak boleh duplikat.',
            'perintah_tembusan_disposisi.*.exists' => 'Perintah tembusan disposisi yang dipilih tidak valid.',
            'tembusan_disposisi_ids.*.distinct' => 'Tembusan disposisi tidak boleh duplikat.',
            'tembusan_disposisi_ids.*.exists' => 'Tembusan disposisi yang dipilih tidak valid.',
            'urgensi_disposisi_id.required' => 'Urgensi disposisi wajib dipilih.',
            'urgensi_disposisi_id.exists' => 'Urgensi disposisi yang dipilih tidak valid.',
            'catatan.max' => 'Catatan disposisi maksimal 1000 karakter.',
            'lampiran_disposisi.array' => 'Lampiran disposisi tidak valid.',
            'lampiran_disposisi.*.file' => 'Lampiran disposisi harus berupa file.',
            'lampiran_disposisi.*.mimes' => 'Format file lampiran disposisi harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
            'lampiran_disposisi.*.max' => 'Ukuran setiap lampiran disposisi maksimal 30MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $kepadaIds = collect($this->input('kepada_ids', []))
                ->filter(fn($id): bool => filled($id))
                ->values();
            $tembusanIds = collect($this->input('tembusan_disposisi_ids', []))
                ->filter(fn($id): bool => filled($id))
                ->values();
            $perintahIds = collect($this->input('perintah_disposisi', []))
                ->filter(fn($id): bool => filled($id))
                ->values();
            $perintahTembusanIds = collect($this->input('perintah_tembusan_disposisi', []))
                ->filter(fn($id): bool => filled($id))
                ->values();
            $workflowContext = (string) $this->input('workflow_context', 'surat_masuk');
            $isTembusanFlow = in_array($workflowContext, ['tembusan_surat_masuk', 'tembusan_disposisi'], true);

            if ($kepadaIds->isEmpty() && (! $isTembusanFlow || $tembusanIds->isEmpty())) {
                $validator->errors()->add(
                    'kepada_ids',
                    $isTembusanFlow
                        ? 'Pilih minimal satu penerima disposisi atau penerima tembusan disposisi.'
                        : 'Pilih minimal satu penerima disposisi.'
                );
            }

            if ($kepadaIds->isNotEmpty() && $perintahIds->isEmpty() && ! $this->filled('perintah_id')) {
                $validator->errors()->add(
                    'perintah_disposisi',
                    'Perintah disposisi wajib dipilih jika penerima disposisi utama diisi.'
                );
            }

            if ($tembusanIds->isNotEmpty() && $perintahTembusanIds->isEmpty()) {
                $validator->errors()->add(
                    'perintah_tembusan_disposisi',
                    'Perintah tembusan wajib dipilih jika penerima tembusan diisi.'
                );
            }
        });
    }
}
