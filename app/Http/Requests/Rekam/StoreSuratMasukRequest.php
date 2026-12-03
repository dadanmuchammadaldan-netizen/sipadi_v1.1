<?php

namespace App\Http\Requests\Rekam;

use App\Models\Karyawan;
use App\Models\JabatanAssignment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class StoreSuratMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof Karyawan) {
            return false;
        }

        if ($this->isBod4RestrictedRekam($user)) {
            return false;
        }

        return $user->loadMissing('lvjabatan')->canAccessRekamSuratMasuk();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sifat_surat' => $this->input('sifat_surat', 'Umum'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nomor_surat' => ['required', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:255'],
            'pengirim' => ['required', 'string', 'max:255'],
            'lampiran' => ['nullable', 'string', 'max:100'],
            'sifat_surat' => ['required', 'string', 'max:50'],
            'tujuan_id' => ['required', 'integer', 'exists:tb_jabatan_assignment,id'],
            'sekretaris_id' => ['required', 'integer', 'exists:tb_jabatan_assignment,id'],
            'tembusan_ids' => ['nullable', 'array'],
            'tembusan_ids.*' => ['integer', 'exists:tb_jabatan_assignment,id'],
            'lampiran_file' => ['nullable', 'array'],
            'lampiran_file.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:30720'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                if (! $this->filled('tujuan_id')) {
                    return;
                }

                $tujuan = JabatanAssignment::query()
                    ->with('jabatan')
                    ->whereKey((int) $this->input('tujuan_id'))
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->first();

                if (! $tujuan || ! $tujuan->jabatan) {
                    return;
                }

                $jabatanBawahanIds = DB::table('tb_hirarki')
                    ->where('id_atas', (int) $tujuan->jabatan_id)
                    ->pluck('id_bawah')
                    ->map(fn($value): int => (int) $value)
                    ->filter(fn(int $value): bool => $value > 0)
                    ->values()
                    ->all();

                if ($jabatanBawahanIds === []) {
                    $validator->errors()->add('sekretaris_id', 'Bawahan dari tujuan surat tidak ditemukan.');

                    return;
                }

                $allowedSekretarisIds = JabatanAssignment::query()
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereIn('jabatan_id', $jabatanBawahanIds)
                    ->whereHas('karyawan.lvjabatan', function ($q): void {
                        $q->where('nama_lvjabatan', 'Sekretaris');
                    })
                    ->pluck('id')
                    ->map(fn($value): int => (int) $value)
                    ->all();

                if (empty($allowedSekretarisIds)) {
                    $validator->errors()->add('sekretaris_id', 'Sekretaris untuk tujuan surat ini tidak ditemukan.');

                    return;
                }

                $sekretarisId = (int) $this->input('sekretaris_id', 0);

                if ($sekretarisId <= 0) {
                    return;
                }

                if (! in_array($sekretarisId, $allowedSekretarisIds, true)) {
                    $validator->errors()->add('sekretaris_id', 'Sekretaris yang dipilih tidak sesuai dengan hirarki Tujuan Surat.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'perihal.required' => 'Perihal wajib diisi.',
            'pengirim.required' => 'Pengirim wajib diisi.',
            'sifat_surat.required' => 'Sifat surat wajib dipilih.',
            'tujuan_id.required' => 'Tujuan surat wajib dipilih.',
            'sekretaris_id.required' => 'Sekretaris wajib dipilih.',
            'sekretaris_id.exists' => 'Sekretaris yang dipilih tidak ditemukan.',
            'lampiran_file.*.mimes' => 'File surat/scan harus berupa PDF, DOC, DOCX, JPG, JPEG, atau PNG.',
            'lampiran_file.*.max' => 'Ukuran file surat/scan maksimal 30MB per file.',
        ];
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();

        if ($user instanceof Karyawan && $this->isBod4RestrictedRekam($user)) {
            throw new HttpResponseException($this->redirectBod4RestrictedRekam());
        }

        throw new AuthorizationException;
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
