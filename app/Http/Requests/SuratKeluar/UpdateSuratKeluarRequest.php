<?php

namespace App\Http\Requests\SuratKeluar;

use App\Models\Karyawan;
use App\Models\JabatanAssignment;
use App\Support\SuratKeluarLampiranUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator as IlluminateValidator;

class UpdateSuratKeluarRequest extends FormRequest
{
    private const INTERNAL_ALL_EMPLOYEE_SHS = 'ALL_EMPLOYEE_SHS';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $orderedIds = $this->normalizePemeriksaIds($this->input('pemeriksa_ids_ordered', []));
        $fallbackIds = $this->normalizePemeriksaIds($this->input('pemeriksa_ids', []));
        $selectedIds = array_values(array_unique(array_merge($orderedIds, $fallbackIds)));

        $this->merge([
            'pemeriksa_id' => $selectedIds[0] ?? $this->input('pemeriksa_id'),
            'pemeriksa_ids' => $selectedIds,
            'pemeriksa_ids_ordered' => $selectedIds,
        ]);
    }

    public function rules(): array
    {
        return [
            'perihal' => ['required', 'string', 'max:255'],
            'lampiran' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'kodenaskah_id' => ['nullable', 'integer'],
            'kodearsip_id' => ['required', 'integer'],
            'sifat_surat' => ['required', 'string'],
            'tujuan_surat' => ['nullable', 'string', 'max:500'],
            'kepada_custom' => ['nullable', 'string', 'max:500'],
            'kepada_internal_custom' => ['nullable', 'string', 'max:500'],
            'kepada_internal' => ['nullable', 'array'],
            'kepada_internal.*' => [function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = trim((string) $value);

                if ($normalized === self::INTERNAL_ALL_EMPLOYEE_SHS) {
                    return;
                }

                if (! ctype_digit($normalized) || ! $this->activeAssignmentExists((int) $normalized)) {
                    $fail('Kepada Internal yang dipilih tidak valid.');
                }
            }],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'format_surat' => ['nullable', 'string'],
            'alamat_tujuan' => ['nullable', 'string', 'max:500'],
            'nama_tempat_tujuan' => ['nullable', 'string', 'max:255'],
            'kota_tujuan' => ['nullable', 'string', 'max:255'],
            'tembusan_ids' => ['nullable', 'array'],
            'tembusan_ids.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->activeAssignmentExists((int) $value)) {
                    $fail('Tembusan yang dipilih tidak valid.');
                }
            }],
            'tembusan_eksternal' => ['nullable', 'string'],
            'tembusan_internal_custom' => ['nullable', 'string', 'max:500'],
            'kode_jabatan_penandatangan' => ['nullable', 'string', 'max:100'],
            'tanggal_otomatis' => ['nullable', 'in:ya,tidak'],
            'penandatangan_lain_id' => ['nullable', 'integer'],
            'isi_surat' => ['nullable', 'string'],
            'pemeriksa_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_ids.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->activeAssignmentExists((int) $value)) {
                    $fail('Pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_ids_ordered' => ['nullable', 'array'],
            'pemeriksa_ids_ordered.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->activeAssignmentExists((int) $value)) {
                    $fail('Urutan pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_id' => ['required', 'integer'],
            'penandatangan_id' => ['required', 'integer'],
            ...SuratKeluarLampiranUpload::multipleFileRules('lampiran_file'),
            'surat_final_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'tombolsubmit' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return array_merge([
            'perihal.required' => 'Perihal wajib diisi.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'kodearsip_id.required' => 'Kode klasifikasi arsip wajib diisi.',
            'sifat_surat.required' => 'Sifat surat wajib diisi.',
            'kepada_custom.required' => 'Tujuan surat wajib diisi.',
            'pemeriksa_ids.required' => 'Pilih minimal satu pemeriksa.',
            'pemeriksa_ids.min' => 'Pilih minimal satu pemeriksa.',
            'pemeriksa_id.required' => 'Pemeriksa wajib dipilih.',
            'penandatangan_id.required' => 'Penandatangan wajib dipilih.',
        ], SuratKeluarLampiranUpload::messages('lampiran_file'));
    }

    public function withValidator(IlluminateValidator $validator): void
    {
        SuratKeluarLampiranUpload::appendTotalSizeValidation(
            $validator,
            $this->file('lampiran_file', []),
            'lampiran_file'
        );
    }

    /**
     * @return array<int, int>
     */
    private function normalizePemeriksaIds(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();
    }

    private function activeAssignmentExists(int $assignmentId): bool
    {
        if ($assignmentId <= 0) {
            return false;
        }

        $assignment = JabatanAssignment::query()
            ->with('karyawan.level')
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        return $assignment instanceof JabatanAssignment
            && $assignment->karyawan instanceof Karyawan
            && ! $assignment->karyawan->isSuperAdmin();
    }
}
