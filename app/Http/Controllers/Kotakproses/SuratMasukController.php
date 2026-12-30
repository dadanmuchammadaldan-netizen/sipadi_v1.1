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
    public function status(\Illuminate\Http\Request $request): View
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = $this->buildSuratMasukStatusQuery($user);
        $this->applySuratMasukStatusFilters($query, $request);

        $list = $query->orderByDesc('created_at')
            ->get()
            ->map(function (SuratMasuk $suratMasuk): SuratMasuk {
                $this->decorateSuratMasukReadContext($suratMasuk);

                return $suratMasuk;
            })
            ->values();

        return view('kotakproses.suratmasuk.status', [
            'list' => $list,
            'filterTanggalDari' => trim((string) $request->query('filter_tanggal_dari', '')),
            'filterTanggalSampai' => trim((string) $request->query('filter_tanggal_sampai', '')),
        ]);
    }

    public function exportStatusExcel(\Illuminate\Http\Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $query = $this->buildSuratMasukStatusQuery($user);
        $this->applySuratMasukStatusFilters($query, $request);

        $rows = $this->mapSuratMasukExcelRows($query->orderByDesc('created_at')->get());

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ArrayExport($rows, ['No', 'Tanggal', 'Nomor Agenda', 'Nomor Surat', 'Perihal', 'Tujuan']),
            'status-surat-masuk-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportStatusZip(\Illuminate\Http\Request $request, \App\Services\RekapZipService $rekapZipService)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $query = $this->buildSuratMasukStatusQuery($user)->with('lampiranFile');
        $this->applySuratMasukStatusFilters($query, $request);
        $items = $query->orderByDesc('created_at')->get();

        $excelRows = $this->mapSuratMasukExcelRows($items);

        return $rekapZipService->download(
            $items,
            'Rekap-SuratMasuk_'.now()->format('Ymd-His').'.zip',
            '00_Rekap_Indeks_Surat_Masuk.xlsx',
            $excelRows,
            ['No', 'Tanggal', 'Nomor Agenda', 'Nomor Surat', 'Perihal', 'Tujuan'],
            static function (SuratMasuk $suratMasuk): array {
                $tgl = $suratMasuk->tanggal_surat ? \Carbon\Carbon::parse($suratMasuk->tanggal_surat)->format('Y-m-d') : 'tanpa-tanggal';
                $nomor = \App\Services\RekapZipService::sanitizeSegment($suratMasuk->nomor_agenda ?: ($suratMasuk->nomor_surat ?: 'sm-'.$suratMasuk->id_surat_masuk), 'sm-'.$suratMasuk->id_surat_masuk);
                $folder = $tgl.'_'.$nomor;
                $files = [];

                if (! empty($suratMasuk->file_surat)) {
                    $mainPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $suratMasuk->file_surat);
                    if ($mainPath !== null && is_file($mainPath)) {
                        $files[] = ['name' => 'Surat_Masuk_'.$nomor.'.'.pathinfo($mainPath, PATHINFO_EXTENSION), 'path' => $mainPath];
                    }
                }

                foreach (($suratMasuk->lampiranFile ?? collect()) as $idx => $lampiran) {
                    $lampiranPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) ($lampiran->path_file ?? ''));
                    if ($lampiranPath !== null && is_file($lampiranPath)) {
                        $files[] = ['name' => 'Lampiran_'.($idx + 1).'_'.basename((string) ($lampiran->nama_file ?: $lampiranPath)), 'path' => $lampiranPath];
                    }
                }

                return ['folder' => $folder, 'files' => $files];
            }
        );
    }

    private function buildSuratMasukStatusQuery(Karyawan $user): Builder
    {
        return SuratMasuk::query()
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
            });
    }

    private function applySuratMasukStatusFilters(Builder $query, \Illuminate\Http\Request $request): void
    {
        $dari = trim((string) $request->query('filter_tanggal_dari', ''));
        if ($dari !== '') {
            $query->whereDate('tanggal_surat', '>=', $dari);
        }

        $sampai = trim((string) $request->query('filter_tanggal_sampai', ''));
        if ($sampai !== '') {
            $query->whereDate('tanggal_surat', '<=', $sampai);
        }
    }

    private function mapSuratMasukExcelRows($items): array
    {
        return $items->values()->map(static function (SuratMasuk $sm, int $idx): array {
            return [
                $idx + 1,
                $sm->tanggal_surat ? \Carbon\Carbon::parse($sm->tanggal_surat)->format('d-m-Y') : '-',
                $sm->nomor_agenda ?: '-',
                $sm->nomor_surat ?: '-',
                $sm->perihal ?: '-',
                $sm->tujuan?->nama_karyawan ?: '-',
            ];
        })->all();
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
