<?php

namespace App\Http\Requests\Rekam;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator as IlluminateValidator;

class StoreMemorandumRequest extends FormRequest
{
    private const MAX_TOTAL_LAMPIRAN_BYTES = 104857600;

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof Karyawan) {
            return false;
        }

        return ! $this->isBod4RestrictedRekam($user);
    }

    protected function prepareForValidation(): void
    {
        $orderedPemeriksaIds = collect($this->input('pemeriksa_assignment_ids_ordered', []))
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->values();

        $fallbackPemeriksaIds = collect($this->input('pemeriksa_assignment_ids', []))
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->values();

        $pemeriksaIds = ($orderedPemeriksaIds->isNotEmpty() ? $orderedPemeriksaIds : $fallbackPemeriksaIds)
            ->all();

        $this->merge([
            'pemeriksa_assignment_ids' => $pemeriksaIds,
            'pemeriksa_assignment_ids_ordered' => $pemeriksaIds,
        ]);
    }

    public function rules(): array
    {
        return [
            'perihal' => 'required|string|max:255',
            'lampiran' => 'nullable|string|max:255',
            'tanggal_memo' => 'required|date',
            'tanggal_otomatis' => 'nullable|in:ya,tidak',
            'kodenaskah_id' => 'required|integer|exists:tb_kodenaskah,id_kodenaskah',
            'kodearsip_id' => 'required|integer|exists:tb_kodearsip,id_kodearsip',
            'sifat_memo' => 'required|string|max:50',
            'isi_memo' => 'required|string',
            'tujuan_memo_assignment_ids' => 'required|array|min:1',
            'tujuan_memo_assignment_ids.*' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ((string) $value === 'ALL_EMPLOYEE_SHS') {
                        return;
                    }
                    if (! is_numeric($value) || ! JabatanAssignment::where('id', (int) $value)->exists()) {
                        $fail('Tujuan memorandum tidak valid.');
                    }
                },
            ],
            'tujuan_memo_custom' => 'nullable|string|max:255',
            'tembusan_assignment_ids' => 'nullable|array',
            'tembusan_assignment_ids.*' => 'integer|exists:tb_jabatan_assignment,id',
            'pemeriksa_assignment_ids' => 'required|array|min:1',
            'pemeriksa_assignment_ids.*' => 'integer|exists:tb_jabatan_assignment,id',
            'pemeriksa_assignment_ids_ordered' => 'nullable|array',
            'pemeriksa_assignment_ids_ordered.*' => 'integer|exists:tb_jabatan_assignment,id',
            'penandatangan_assignment_id' => 'required|integer|exists:tb_jabatan_assignment,id',
            'lampiran_file' => 'nullable|array',
            'lampiran_file.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,csv,txt,zip|max:30720',
            'tombolsubmit' => 'required|in:draft,kirim',
        ];
    }

    public function withValidator(IlluminateValidator $validator): void
    {
        $validator->after(function (IlluminateValidator $validator): void {
            $pemeriksaIds = collect($this->input('pemeriksa_assignment_ids', []))
                ->map(static fn ($id) => (int) $id)
                ->filter(static fn (int $id) => $id > 0)
                ->values();

            if ($pemeriksaIds->count() !== $pemeriksaIds->unique()->count()) {
                $validator->errors()->add('pemeriksa_assignment_ids', 'Assignment pemeriksa tidak boleh duplikat.');
            }

            $pembuatId = (int) optional($this->user())->id_karyawan;

            $selectedAssignmentIds = collect([
                ...$this->input('tujuan_memo_assignment_ids', []),
                ...$this->input('tembusan_assignment_ids', []),
                ...$this->input('pemeriksa_assignment_ids', []),
                $this->input('penandatangan_assignment_id'),
            ])
                ->filter(static fn ($id) => is_numeric($id) && (int) $id > 0)
                ->map(static fn ($id) => (int) $id)
                ->unique()
                ->values();

            $assignments = JabatanAssignment::query()
                ->with(['assignmentType', 'karyawan', 'jabatan'])
                ->whereIn('id', $selectedAssignmentIds->all())
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->get();

            if ($assignments->count() !== $selectedAssignmentIds->count()) {
                $validator->errors()->add('pemeriksa_assignment_ids', 'Semua pilihan harus berupa assignment jabatan aktif.');
            }

            if ($assignments->contains(function (JabatanAssignment $assignment): bool {
                $karyawan = $assignment->karyawan;
                $jabatan = $assignment->jabatan;
                $assignmentType = $assignment->assignmentType;
                $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

                return ! $karyawan
                    || ! $jabatan
                    || ! $assignmentType
                    || (int) ($karyawan->status_id ?? 0) !== 1
                    || (int) ($jabatan->status_id ?? 0) !== 1
                    || (int) ($assignmentType->id_assignment_type ?? 0) <= 0
                    || blank($assignmentType->code)
                    || $namaJabatan === ''
                    || $namaJabatan === '-'
                    || $karyawan->isSuperAdmin();
            })) {
                $validator->errors()->add('pemeriksa_assignment_ids', 'Assignment yang dipilih belum memiliki metadata jabatan yang lengkap.');
            }

            $creatorAssignmentId = (int) optional($this->user())->current_assignment_id;
            $creatorAssignment = $creatorAssignmentId > 0
                ? JabatanAssignment::query()
                    ->with(['assignmentType', 'karyawan', 'jabatan'])
                    ->whereKey($creatorAssignmentId)
                    ->where('karyawan_id', $pembuatId)
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->first()
                : null;

            if (! $creatorAssignment instanceof JabatanAssignment) {
                $validator->errors()->add(
                    'penandatangan_assignment_id',
                    'Assignment aktif pembuat belum tersedia. Atur penugasan jabatan sebelum merekam memorandum.'
                );
            } elseif (
                ! $creatorAssignment->karyawan
                || ! $creatorAssignment->assignmentType
                || ! $creatorAssignment->jabatan
                || (int) ($creatorAssignment->karyawan->status_id ?? 0) !== 1
                || blank($creatorAssignment->karyawan->nama_karyawan)
                || (int) ($creatorAssignment->jabatan->status_id ?? 0) !== 1
                || blank($creatorAssignment->jabatan->nama_jabatan)
                || (int) ($creatorAssignment->assignmentType->id_assignment_type ?? 0) <= 0
                || blank($creatorAssignment->assignmentType->code)
            ) {
                $validator->errors()->add(
                    'penandatangan_assignment_id',
                    'Assignment aktif pembuat belum memiliki metadata jabatan yang lengkap.'
                );
            }

            $lampiranFiles = collect($this->file('lampiran_file', []))
                ->filter(static fn ($file) => $file && $file->isValid());

            $totalLampiranBytes = $lampiranFiles->sum(static fn ($file) => (int) $file->getSize());

            if ($totalLampiranBytes > self::MAX_TOTAL_LAMPIRAN_BYTES) {
                $validator->errors()->add('lampiran_file', 'Total ukuran seluruh lampiran maksimal 100MB per submit.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'perihal.required' => 'Perihal wajib diisi.',
            'tanggal_memo.required' => 'Tanggal wajib diisi.',
            'tanggal_memo.date' => 'Tanggal memo tidak valid.',
            'kodenaskah_id.required' => 'Jenis Naskah wajib diisi.',
            'kodenaskah_id.exists' => 'Jenis Naskah tidak valid.',
            'kodearsip_id.required' => 'Kode Klasifikasi Arsip wajib diisi.',
            'kodearsip_id.exists' => 'Kode Klasifikasi Arsip tidak valid.',
            'sifat_memo.required' => 'Sifat Memo wajib diisi.',
            'isi_memo.required' => 'Isi Memo wajib diisi.',
            'tujuan_memo_assignment_ids.required' => 'Kepada wajib diisi.',
            'tujuan_memo_assignment_ids.array' => 'Kepada wajib diisi.',
            'tujuan_memo_assignment_ids.min' => 'Kepada wajib diisi.',
            'pemeriksa_assignment_ids.required' => 'Pemeriksa Memo wajib dipilih.',
            'pemeriksa_assignment_ids.min' => 'Pilih minimal satu pemeriksa.',
            'pemeriksa_assignment_ids.*.exists' => 'Pemeriksa Memo tidak valid.',
            'penandatangan_assignment_id.required' => 'Penandatangan Memo wajib dipilih.',
            'penandatangan_assignment_id.exists' => 'Penandatangan Memo tidak valid.',
            'lampiran_file.*.mimes' => 'Format file lampiran harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, CSV, TXT, atau ZIP.',
            'lampiran_file.*.max' => 'Ukuran setiap lampiran maksimal 30MB.',
            'lampiran_file.max_total' => 'Total ukuran seluruh lampiran maksimal 100MB per submit.',
            'tombolsubmit.required' => 'Aksi penyimpanan tidak valid.',
            'tombolsubmit.in' => 'Aksi penyimpanan tidak valid.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $activeTab = $this->determineActiveTab($validator->errors()->keys());

        throw new HttpResponseException(
            redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('memo_active_tab', $activeTab)
        );
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();

        if ($user instanceof Karyawan && $this->isBod4RestrictedRekam($user)) {
            throw new HttpResponseException($this->redirectBod4RestrictedRekam());
        }

        throw new AuthorizationException;
    }

    /**
     * @param  array<int, string>  $errorKeys
     */
    private function determineActiveTab(array $errorKeys): string
    {
        $isiMemoFields = ['isi_memo'];

        foreach ($errorKeys as $errorKey) {
            if (in_array($errorKey, $isiMemoFields, true)) {
                return 'isi1';
            }
        }

        return 'info1';
    }

    private function isBod4RestrictedRekam(Karyawan $user): bool
    {
        return trim((string) optional($user->loadMissing('lvjabatan')->lvjabatan)->nama_lvjabatan) === 'Bod-4';
    }

    private function redirectBod4RestrictedRekam(): \Illuminate\Http\RedirectResponse
    {
        $message = 'Akses Rekam tidak tersedia untuk level Bod-4.';
        $referer = $this->headers->get('referer');
        $currentUrl = $this->fullUrl();
        $applicationUrl = rtrim(url('/'), '/');

        if (
            is_string($referer)
            && $referer !== ''
            && str_starts_with($referer, $applicationUrl)
            && $referer !== $currentUrl
        ) {
            return redirect()->to($referer)->with('warning', $message);
        }

        return redirect()->route('dashboard')->with('warning', $message);
    }
}
