<?php

namespace App\Http\Controllers\Kotakproses;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\SuratMasuk;
use App\Support\Surat\SuratDocumentPresenter;
use App\Services\StoragePathService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SuratMasukController extends Controller
{
    public function status(): View
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $list = SuratMasuk::query()
            ->with([
                'tujuan.jabatan',
                'diinputOleh.jabatan',
                'tembusanSuratMasuk.karyawan.jabatan',
            ])
            ->when(! $user->isSuperAdmin(), function (Builder $query) use ($user): void {
                $query->where(function (Builder $query) use ($user): void {
                    $query->where('diinput_oleh', $user->id_karyawan);

                    if ($user->isSekretaris()) {
                        $atasanIds = $user->getAtasanIdsForSekretaris();
                        $atasanAssignmentIds = $user->getAtasanAssignmentIdsForSekretaris();

                        if ($atasanIds !== []) {
                            $query->orWhereIn('tujuan_id', $atasanIds);
                        }
                        if ($atasanAssignmentIds !== []) {
                            $query->orWhereIn('tujuan_assignment_id', $atasanAssignmentIds);
                        }
                    }
                });
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(function (SuratMasuk $suratMasuk): SuratMasuk {
                $this->decorateSuratMasukReadContext($suratMasuk);

                return $suratMasuk;
            })
            ->values();

        return view('kotakproses.suratmasuk.status', compact('list'));
    }

    public function show(SuratMasuk $suratMasuk): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $isSekretarisPendampingView = $user->isSekretaris()
            && (
                $user->isSekretarisUntukAtasan((int) $suratMasuk->tujuan_id)
                || (
                    filled($suratMasuk->tujuan_assignment_id)
                    && $user->isSekretarisUntukAtasanAssignment((int) $suratMasuk->tujuan_assignment_id)
                )
            );

        $canView = $user->isSuperAdmin()
            || (int) $suratMasuk->diinput_oleh === (int) $user->id_karyawan
            || (int) $suratMasuk->tujuan_id === (int) $user->id_karyawan
            || $isSekretarisPendampingView;

        if (! $canView) {
            return $this->redirectBackWithWarning(
                'kotakproses.suratmasuk.status',
                'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
            );
        }

        $suratMasuk->load([
            'tujuan.jabatan',
            'tujuan.currentAssignment.jabatan',
            'tujuan.currentAssignment.assignmentType',
            'tujuanAssignment.jabatan',
            'tujuanAssignment.assignmentType',
            'diinputOleh.jabatan',
            'suratTugas.pembuat.jabatan',
            'suratTugas.penandatangan.jabatan',
            'suratTugas.penandatanganAssignment.assignmentType',
            'suratTugas.penandatanganAssignment.jabatan',
            'suratTugas.pemeriksa.jabatan',
            'suratTugas.pemeriksaAssignment.assignmentType',
            'suratTugas.pemeriksaAssignment.jabatan',
            'suratTugas.pemeriksaRelasi.karyawan.jabatan',
            'suratTugas.pemeriksaRelasi.assignment.assignmentType',
            'suratTugas.pemeriksaRelasi.assignment.jabatan',
            'suratTugas.personil.assignment.assignmentType',
            'suratTugas.personil.assignment.jabatan',
            'suratTugas.personil.karyawan',
            'suratKeluar.pembuat.jabatan',
            'suratKeluar.penandatangan.jabatan',
            'suratKeluar.penerima',
            'suratKeluar.tembusanSuratKeluar.assignment.assignmentType',
            'suratKeluar.tembusanSuratKeluar.assignment.jabatan',
            'suratKeluar.tembusanSuratKeluar.assignment.karyawan',
            'lampiranFile',
            'tembusanSuratMasuk.karyawan.jabatan',
        ]);

        if (Schema::hasTable('tb_surat_masuk_cc')) {
            $suratMasuk->load('ccSuratMasuk.karyawan.jabatan');
        }

        $this->decorateSuratMasukReadContext($suratMasuk);
        $documentPresentation = (new SuratDocumentPresenter())->forSuratMasuk($suratMasuk);

        return view('surat.masuk.show', [
            'suratMasuk' => $suratMasuk,
            'canCreateDisposisiSurat' => false,
            'hasActiveDisposisiSurat' => false,
            'isFromSuratKeluar' => false,
            'isFromRekamSuratMasuk' => true,
            'isKotakProsesSuratMasukStatus' => true,
            'isSekretarisPendampingView' => $isSekretarisPendampingView,
            'documentPresentation' => $documentPresentation,
        ]);
    }

    public function previewSuratTugasLampiran(SuratMasuk $suratMasuk, string $filename): Response
    {
        abort_unless(
            (string) $suratMasuk->asal === SuratMasuk::ASAL_SURAT_TUGAS
            && filled($suratMasuk->surat_tugas_id),
            404
        );

        /** @var Karyawan|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $activeAssignmentId = (int) (session('active_assignment_id') ?? $user->currentAssignment?->id ?? 0);
        $isRecipientAssignment = filled($suratMasuk->tujuan_assignment_id)
            && (int) $suratMasuk->tujuan_assignment_id === $activeAssignmentId;

        $isSekretaris = $user->isSekretaris() && (
            $user->isSekretarisUntukAtasan((int) $suratMasuk->tujuan_id)
            || (
                filled($suratMasuk->tujuan_assignment_id)
                && $user->isSekretarisUntukAtasanAssignment((int) $suratMasuk->tujuan_assignment_id)
            )
        );

        abort_unless(
            $user->isSuperAdmin()
            || (int) $suratMasuk->tujuan_id === (int) $user->id_karyawan
            || $isRecipientAssignment
            || (int) $suratMasuk->diinput_oleh === (int) $user->id_karyawan
            || $isSekretaris,
            403
        );

        $safeFilename = basename($filename);
        $directories = [
            StoragePathService::targetSuratTugasAttachmentDirectory((int) $suratMasuk->surat_tugas_id),
            StoragePathService::legacySuratTugasAttachmentDirectory((int) $suratMasuk->surat_tugas_id),
        ];

        foreach (array_unique($directories) as $directory) {
            $path = $directory . '/' . $safeFilename;
            if (! Storage::disk('public')->exists($path)) {
                continue;
            }

            $absolutePath = Storage::disk('public')->path($path);
            return response()->file($absolutePath, [
                'Content-Disposition' => 'inline; filename="' . addslashes($safeFilename) . '"',
            ]);
        }

        abort(404, 'File lampiran Surat Tugas tidak ditemukan.');
    }

    private function decorateSuratMasukReadContext(SuratMasuk $suratMasuk): void
    {
        $asal = (string) ($suratMasuk->asal ?? '');

        $suratMasuk->setAttribute('asal_label', match ($asal) {
            SuratMasuk::ASAL_REKAM_SURAT_MASUK => 'Rekam Surat Masuk',
            SuratMasuk::ASAL_SURAT_KELUAR => 'Surat Keluar Internal',
            SuratMasuk::ASAL_SURAT_TUGAS => 'Surat Tugas',
            default => 'Tidak diketahui',
        });

        $suratMasuk->setAttribute('asal_is_internal', in_array($asal, [
            SuratMasuk::ASAL_SURAT_KELUAR,
            SuratMasuk::ASAL_SURAT_TUGAS,
        ], true));
    }
}
