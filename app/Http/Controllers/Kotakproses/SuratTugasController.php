<?php

namespace App\Http\Controllers\Kotakproses;

use App\Http\Controllers\Controller;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use App\Models\SuratTugasPemeriksa;
use App\Models\SuratTugasPersonil;
use App\Services\AssignmentSnapshotService;
use App\Services\GenerateNomorSurat;
use App\Services\KopSuratService;
use App\Services\MemoHtmlSanitizer;
use App\Services\StoragePathService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use ZipArchive;

class SuratTugasController extends Controller
{
    public function __construct(private KopSuratService $kopSuratService) {}

    public function draft(): View
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $assignmentId = $this->currentAssignmentId();

        $allowedUserIds = [$userId];
        $allowedAssignmentIds = $assignmentId > 0 ? [$assignmentId] : [];

        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
            if (method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
                $allowedAssignmentIds = array_values(array_unique(array_merge($allowedAssignmentIds, $user->getAtasanAssignmentIdsForSekretaris())));
            }
        }

        $list = SuratTugas::with(['pembuat.jabatan', 'pemeriksa.jabatan', 'penandatangan.jabatan', 'pemeriksaRelasi'])
            ->whereIn('status_surat', [SuratTugas::STATUS_DRAFT, SuratTugas::STATUS_REVISI])
            ->where(function ($query) use ($allowedUserIds, $allowedAssignmentIds) {
                $query->whereIn('pembuat_id', $allowedUserIds)
                    ->orWhereIn('pemeriksa_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_id', $allowedUserIds)
                    ->orWhereHas('pemeriksaRelasi', fn ($q) => $q->whereIn('karyawan_id', $allowedUserIds));
                if (Schema::hasColumn('tb_surat_tugas', 'penandatangan_assignment_id') && ! empty($allowedAssignmentIds)) {
                    $query->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                }
                if (Schema::hasColumn('tb_surat_tugas', 'pemeriksa_assignment_id') && ! empty($allowedAssignmentIds)) {
                    $query->orWhereHas('pemeriksaRelasi', function ($q) use ($allowedAssignmentIds) {
                        $q->whereIn('assignment_id', $allowedAssignmentIds)
                            ->where('status_pemeriksa', SuratTugasPemeriksa::STATUS_PENDING)
                            ->whereRaw(
                                'NOT EXISTS (SELECT 1 FROM tb_surat_tugas_pemeriksa prev WHERE prev.surat_tugas_id = tb_surat_tugas_pemeriksa.surat_tugas_id AND prev.urutan < tb_surat_tugas_pemeriksa.urutan AND prev.status_pemeriksa <> ?)',
                                [SuratTugasPemeriksa::STATUS_APPROVED]
                            );
                    });
                }
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.surattugas.draft', compact('list'));
    }

    public function persetujuan(): View
    {
        $user = Auth::user();
        $allowedActorIds = $this->allowedActorIdsForSecretary($user);
        $assignmentIds = $this->allowedAssignmentIdsForSecretary($user);

        $list = SuratTugas::with(['pembuat.jabatan', 'pemeriksa.jabatan', 'penandatangan.jabatan', 'pemeriksaRelasi'])
            ->where('status_surat', SuratTugas::STATUS_MENUNGGU_PERSETUJUAN)
            ->where(function ($query) use ($allowedActorIds, $assignmentIds) {
                $query->whereHas('pemeriksaRelasi', function ($q) use ($allowedActorIds) {
                    $q->whereIn('karyawan_id', $allowedActorIds)
                        ->where('status_pemeriksa', SuratTugasPemeriksa::STATUS_PENDING)
                        ->whereRaw(
                            'NOT EXISTS (SELECT 1 FROM tb_surat_tugas_pemeriksa prev WHERE prev.surat_tugas_id = tb_surat_tugas_pemeriksa.surat_tugas_id AND prev.urutan < tb_surat_tugas_pemeriksa.urutan AND prev.status_pemeriksa <> ?)',
                            [SuratTugasPemeriksa::STATUS_APPROVED]
                        );
                });

                if (Schema::hasColumn('tb_surat_tugas', 'pemeriksa_assignment_id') && ! empty($assignmentIds)) {
                    $query->orWhereHas('pemeriksaRelasi', fn ($q) => $q->whereIn('assignment_id', $assignmentIds));
                }
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.surattugas.persetujuan', compact('list'));
    }

    public function finalisasi(): View
    {
        $user = Auth::user();
        $allowedActorIds = $this->allowedActorIdsForSecretary($user);
        $assignmentIds = $this->allowedAssignmentIdsForSecretary($user);

        $list = SuratTugas::with(['pembuat.jabatan', 'pemeriksa.jabatan', 'penandatangan.jabatan', 'pemeriksaRelasi'])
            ->where('status_surat', SuratTugas::STATUS_MENUNGGU_TTD)
            ->where(function ($query) use ($allowedActorIds, $assignmentIds) {
                $query->whereIn('penandatangan_id', $allowedActorIds);

                if (Schema::hasColumn('tb_surat_tugas', 'penandatangan_assignment_id') && ! empty($assignmentIds)) {
                    $query->orWhereIn('penandatangan_assignment_id', $assignmentIds);
                }
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.surattugas.finalisasi', compact('list'));
    }

    /**
     * @return list<int>
     */
    private function allowedActorIdsForSecretary(Karyawan $user): array
    {
        $ids = [(int) $user->id_karyawan];

        if ((method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris())) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $ids = array_merge($ids, $user->getAtasanKaryawanIdsForSekretaris());
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * @return list<int>
     */
    private function allowedAssignmentIdsForSecretary(Karyawan $user): array
    {
        $ids = $this->allUserAssignmentIds($user);

        if ((method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris())) {
            if (method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
                $ids = array_merge($ids, $user->getAtasanAssignmentIdsForSekretaris());
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    public function status(Request $request): View
    {
        $user = Auth::user();
        $query = $this->buildSuratTugasStatusQuery($user);
        $this->applySuratTugasStatusFilters($query, $request);

        $list = $query->orderByDesc('created_at')->get();

        return view('kotakproses.surattugas.status', [
            'list' => $list,
            'filterStatus' => trim((string) $request->query('filter_status', '')),
            'filterTanggalDari' => trim((string) $request->query('filter_tanggal_dari', '')),
            'filterTanggalSampai' => trim((string) $request->query('filter_tanggal_sampai', '')),
        ]);
    }

    public function exportStatusExcel(Request $request)
    {
        $user = Auth::user();
        $query = $this->buildSuratTugasStatusQuery($user);
        $this->applySuratTugasStatusFilters($query, $request);

        $rows = $this->mapSuratTugasExcelRows($query->orderByDesc('created_at')->get());

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ArrayExport($rows, ['No', 'Tgl', 'No. Surat Tugas', 'Perihal', 'Penandatangan', 'Status']),
            'status-surat-tugas-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportStatusZip(Request $request, \App\Services\RekapZipService $rekapZipService)
    {
        $user = Auth::user();
        $query = $this->buildSuratTugasStatusQuery($user)->with(['penandatangan.jabatan.kodeJabatan']);
        $this->applySuratTugasStatusFilters($query, $request);
        $items = $query->orderByDesc('created_at')->get();

        $excelRows = $this->mapSuratTugasExcelRows($items);
        $kopSuratService = $this->kopSuratService;

        return $rekapZipService->download(
            $items,
            'Rekap-SuratTugas_'.now()->format('Ymd-His').'.zip',
            '00_Rekap_Indeks_Surat_Tugas.xlsx',
            $excelRows,
            ['No', 'Tgl', 'No. Surat Tugas', 'Perihal', 'Penandatangan', 'Status'],
            static function (SuratTugas $surat) use ($kopSuratService): array {
                $tgl = $surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->format('Y-m-d') : 'tanpa-tanggal';
                $nomor = \App\Services\RekapZipService::sanitizeSegment($surat->nomor_surat ?: ('st-'.$surat->id_surat_tugas), 'st-'.$surat->id_surat_tugas);
                $folder = $tgl.'_'.$nomor;
                $files = [];

                $targetKopDate = $surat->tanggal_surat
                    ?? ((string) $surat->status_surat === SuratTugas::STATUS_SELESAI ? ($surat->updated_at ?? $surat->created_at) : null);
                $kopSurat = $kopSuratService->resolveKopForDate($targetKopDate);
                $pdf = Pdf::loadView('kotakproses.suratkeluar.pdf.cetak_surat', [
                    'surat' => $surat,
                    'kopSurat' => $kopSurat,
                    'signatureMode' => 'blank',
                    'suratTugasMode' => true,
                ])->setPaper('A4', 'portrait');
                $files[] = ['name' => 'Surat_Tugas_'.$nomor.'.pdf', 'content' => $pdf->output()];

                $lampiranList = json_decode((string) ($surat->lampiran ?? '[]'), true);
                if (is_array($lampiranList)) {
                    foreach ($lampiranList as $idx => $lampiran) {
                        $rawPath = is_array($lampiran) ? ($lampiran['path_file'] ?? ($lampiran['path'] ?? '')) : (string) $lampiran;
                        $lampiranPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $rawPath);
                        if ($lampiranPath !== null && is_file($lampiranPath)) {
                            $files[] = ['name' => 'Lampiran_'.($idx + 1).'_'.basename($lampiranPath), 'path' => $lampiranPath];
                        }
                    }
                }

                return ['folder' => $folder, 'files' => $files];
            }
        );
    }

    private function buildSuratTugasStatusQuery($user)
    {
        $userId = $user->id_karyawan;
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();

        return SuratTugas::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
            'pemeriksaRelasi.karyawan.jabatan',
            'pemeriksaRelasi.assignment.jabatan',
            'personil.karyawan.jabatan',
        ])
            ->whereIn('status_surat', [
                SuratTugas::STATUS_DRAFT,
                SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
                SuratTugas::STATUS_MENUNGGU_TTD,
                SuratTugas::STATUS_SELESAI,
                SuratTugas::STATUS_REVISI,
                SuratTugas::STATUS_BATAL,
            ])
            ->when(! $isSuperAdmin, function ($query) use ($userId, $user) {
                $allowedUserIds = [$userId];
                $allowedAssignmentIds = $this->allUserAssignmentIds($user);

                if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
                    if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                        $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
                    }
                    if (method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
                        $allowedAssignmentIds = array_values(array_unique(array_merge($allowedAssignmentIds, $user->getAtasanAssignmentIdsForSekretaris())));
                    }
                }

                $query->where(function ($q) use ($allowedUserIds, $allowedAssignmentIds) {
                    $q->whereIn('pembuat_id', $allowedUserIds)
                        ->orWhereIn('pemeriksa_id', $allowedUserIds)
                        ->orWhereIn('penandatangan_id', $allowedUserIds);

                    if (Schema::hasTable('tb_surat_tugas_pemeriksa')) {
                        $q->orWhereHas('pemeriksaRelasi', function ($relQ) use ($allowedUserIds, $allowedAssignmentIds) {
                            $relQ->whereIn('karyawan_id', $allowedUserIds);

                            if (! empty($allowedAssignmentIds)) {
                                $relQ->orWhere(function ($assignSub) use ($allowedUserIds, $allowedAssignmentIds) {
                                    $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                        ->where(function ($kQ) use ($allowedUserIds) {
                                            $kQ->whereIn('karyawan_id', $allowedUserIds)
                                                ->orWhereNull('karyawan_id');
                                        });
                                });
                            }
                        });
                    }

                    if (Schema::hasColumn('tb_surat_tugas', 'pemeriksa_assignment_id') && ! empty($allowedAssignmentIds)) {
                        $q->orWhereIn('pemeriksa_assignment_id', $allowedAssignmentIds);
                    }

                    if (Schema::hasColumn('tb_surat_tugas', 'penandatangan_assignment_id') && ! empty($allowedAssignmentIds)) {
                        $q->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                    }

                    if (Schema::hasTable('tb_surat_tugas_personil')) {
                        $q->orWhereHas('personil', function ($pQ) use ($allowedUserIds, $allowedAssignmentIds) {
                            $pQ->whereIn('karyawan_id', $allowedUserIds);

                            if (! empty($allowedAssignmentIds)) {
                                $pQ->orWhereIn('assignment_id', $allowedAssignmentIds);
                            }
                        });
                    }
                });
            });
    }

    private function applySuratTugasStatusFilters($query, Request $request): void
    {
        $filterStatus = trim((string) $request->query('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_surat', SuratTugas::STATUS_DRAFT),
                'revisi' => $query->where('status_surat', SuratTugas::STATUS_REVISI),
                'menunggu_persetujuan' => $query->where('status_surat', SuratTugas::STATUS_MENUNGGU_PERSETUJUAN),
                'menunggu_ttd' => $query->where('status_surat', SuratTugas::STATUS_MENUNGGU_TTD),
                'selesai' => $query->where('status_surat', SuratTugas::STATUS_SELESAI),
                'batal' => $query->where('status_surat', SuratTugas::STATUS_BATAL),
                default => null,
            };
        }

        $dari = trim((string) $request->query('filter_tanggal_dari', ''));
        if ($dari !== '') {
            $query->whereDate('tanggal_surat', '>=', $dari);
        }

        $sampai = trim((string) $request->query('filter_tanggal_sampai', ''));
        if ($sampai !== '') {
            $query->whereDate('tanggal_surat', '<=', $sampai);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, SuratTugas>  $items
     * @return array<int, array<int, mixed>>
     */
    private function mapSuratTugasExcelRows($items): array
    {
        return $items->values()->map(static function (SuratTugas $st, int $idx): array {
            return [
                $idx + 1,
                optional($st->tanggal_surat ?? $st->created_at)->format('d-m-Y'),
                $st->nomor_surat ?: '-',
                $st->perihal,
                $st->penandatangan?->nama_karyawan ?: '-',
                strtoupper((string) $st->status_surat),
            ];
        })->all();
    }

    public function canViewSuratTugas(SuratTugas $surat, ?Karyawan $user): bool
    {
        if (! $user) {
            return false;
        }

        return $surat->canBeViewedBy($user, $this->currentAssignmentId());
    }

    public function show(int $id): View
    {
        $user = Auth::user();

        $surat = SuratTugas::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
            'pembuat.currentAssignment.assignmentType',
            'pembuat.currentAssignment.jabatan',
            'pemeriksaAssignment.assignmentType',
            'pemeriksaAssignment.jabatan',
            'pemeriksaRelasi.karyawan.jabatan',
            'pemeriksaRelasi.assignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'personil.karyawan.jabatan',
            'personil.assignment.assignmentType',
            'personil.assignment.jabatan',
        ])
            ->where('id_surat_tugas', $id)
            ->firstOrFail();

        abort_unless($this->canViewSuratTugas($surat, $user), 403);

        $assignmentOptions = $this->assignmentOptions();

        return view('kotakproses.surattugas.show', compact('surat', 'assignmentOptions'));
    }

    public function cetak(int $id)
    {
        $user = Auth::user();

        $surat = SuratTugas::with([
            'pembuat.jabatan',
            'pemeriksaAssignment.assignmentType',
            'pemeriksaAssignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'personil.assignment.assignmentType',
            'personil.assignment.jabatan',
            'personil.karyawan',
            'pemeriksaRelasi',
        ])->where('id_surat_tugas', $id)->firstOrFail();

        abort_unless($this->canViewSuratTugas($surat, $user), 403, 'Anda tidak memiliki akses untuk mencetak surat tugas ini.');

        $targetKopDate = $surat->tanggal_surat
            ?? ((string) $surat->status_surat === SuratTugas::STATUS_SELESAI ? ($surat->updated_at ?? $surat->created_at) : null);
        $kopSurat = $this->kopSuratService->resolveKopForDate($targetKopDate);
        $pdf = Pdf::loadView('kotakproses.suratkeluar.pdf.cetak_surat', [
            'surat' => $surat,
            'kopSurat' => $kopSurat,
            'signatureMode' => 'blank',
            'suratTugasMode' => true,
        ])
            ->setPaper('A4', 'portrait');

        return $pdf->stream('surat-tugas-'.$surat->id_surat_tugas.'.pdf');
    }

    public function editIsi(int $id): View
    {
        $surat = $this->editableSuratTugas($id);

        return view('kotakproses.surattugas.edit-isi', compact('surat'));
    }

    public function updatePerihal(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'perihal' => ['required', 'string', 'max:255'],
        ]);

        $surat->update(['perihal' => MemoHtmlSanitizer::cleanPlainText($validated['perihal'])]);

        return back()->with('success', 'Perihal surat tugas berhasil diperbarui.');
    }

    public function updateIsiSurat(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'isi_surat' => ['nullable', 'string', 'max:100000'],
        ]);

        $sanitizedIsiSurat = MemoHtmlSanitizer::cleanSuratKeluar($validated['isi_surat'] ?? '');

        $surat->update(['isi_surat' => $sanitizedIsiSurat]);

        return back()->with('success', 'Isi surat tugas berhasil diperbarui.');
    }

    public function updateKodeArsip(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'kodearsip_id' => ['required', 'integer', 'exists:tb_kodearsip,id_kodearsip'],
        ]);

        $surat->update(['kodearsip_id' => $validated['kodearsip_id']]);

        return back()->with('success', 'Kode arsip berhasil diperbarui.');
    }

    public function updatePemeriksa(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'pemeriksa_assignment_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_assignment_ids.*' => ['integer', 'exists:tb_jabatan_assignment,id'],
        ]);

        $assignmentOptions = $this->assignmentOptions()->keyBy('id');
        $pemeriksaAssignments = collect($validated['pemeriksa_assignment_ids'])
            ->map(fn (int $id) => $assignmentOptions->get($id))
            ->filter()
            ->unique('id')
            ->values();

        abort_unless($pemeriksaAssignments->isNotEmpty(), 422, 'Assignment pemeriksa tidak valid.');

        $surat->update([
            'pemeriksa_id' => (int) $pemeriksaAssignments->first()->karyawan_id,
            'pemeriksa_assignment_id' => (int) $pemeriksaAssignments->first()->id,
        ]);
        $surat->pemeriksaRelasi()->delete();
        $snapshotService = app(AssignmentSnapshotService::class);
        foreach ($pemeriksaAssignments as $index => $assignment) {
            $snapshot = $snapshotService->createFromAssignment($assignment, 'surat_tugas', (int) $surat->id_surat_tugas, 'surat_tugas', 'pemeriksa');
            SuratTugasPemeriksa::create([
                'surat_tugas_id' => (int) $surat->id_surat_tugas,
                'karyawan_id' => (int) $assignment->karyawan_id,
                'assignment_id' => (int) $assignment->id,
                'urutan' => $index + 1,
                'is_primary' => $index === 0,
                'status_pemeriksa' => SuratTugasPemeriksa::STATUS_PENDING,
            ]);
        }

        return back()->with('success', 'Pemeriksa berhasil diperbarui.');
    }

    public function updatePenandatangan(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'penandatangan_assignment_id' => ['required', 'integer', 'exists:tb_jabatan_assignment,id'],
        ]);

        $assignment = $this->assignmentOptions()->keyBy('id')->get((int) $validated['penandatangan_assignment_id']);

        abort_unless($assignment, 422, 'Assignment penandatangan tidak valid.');

        $surat->update([
            'penandatangan_id' => (int) $assignment->karyawan_id,
            'penandatangan_assignment_id' => (int) $assignment->id,
        ]);

        return back()->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function updateTanggal(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi_surat' => ['nullable', 'string', 'max:255'],
            'tempat_tugas' => ['nullable', 'string', 'max:255'],
        ]);

        $surat->update([
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'lokasi_surat' => $validated['lokasi_surat'] ?? null,
            'tempat_tugas' => $validated['tempat_tugas'] ?? null,
        ]);

        return back()->with('success', 'Tanggal dan tempat tugas berhasil diperbarui.');
    }

    public function updateTembusan(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'tembusan_assignment_ids' => ['nullable', 'array'],
            'tembusan_assignment_ids.*' => ['integer', 'exists:tb_jabatan_assignment,id'],
        ]);

        $assignmentMap = $this->assignmentOptions()->keyBy('id');
        $tembusanLabels = collect($validated['tembusan_assignment_ids'] ?? [])
            ->map(fn (int $assignmentId): ?string => $assignmentMap->get($assignmentId)?->displayJabatanLabel())
            ->filter()
            ->unique()
            ->values()
            ->implode("\n");

        $surat->update([
            'tembusan' => $tembusanLabels !== '' ? $tembusanLabels : null,
        ]);

        return back()->with('success', 'Tembusan surat tugas berhasil diperbarui.');
    }

    public function updateLokasiSurat(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'lokasi_surat' => ['nullable', 'string', 'max:255'],
        ]);

        $surat->update([
            'lokasi_surat' => trim((string) ($validated['lokasi_surat'] ?? '')) ?: null,
        ]);

        return back()->with('success', 'Lokasi surat berhasil diperbarui.');
    }

    public function updatePersonil(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'personil_assignment_ids' => ['required', 'array', 'min:1'],
            'personil_assignment_ids.*' => ['integer', 'exists:tb_jabatan_assignment,id'],
        ]);

        $assignmentMap = $this->assignmentOptions()->keyBy('id');
        $surat->personil()->delete();

        foreach ($validated['personil_assignment_ids'] as $index => $assignmentId) {
            $assignment = $assignmentMap->get((int) $assignmentId);

            if (! $assignment) {
                continue;
            }

            SuratTugasPersonil::create([
                'surat_tugas_id' => $surat->id_surat_tugas,
                'assignment_id' => (int) $assignment->id,
                'karyawan_id' => (int) $assignment->karyawan_id,
                'urutan' => $index + 1,
            ]);
        }

        return back()->with('success', 'Personil yang ditugaskan berhasil diperbarui.');
    }

    public function updateLampiranJumlah(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $validated = $request->validate([
            'lampiran' => ['nullable', 'string', 'max:100'],
        ]);

        $surat->update(['lampiran' => $validated['lampiran'] ?? null]);

        return back()->with('success', 'Jumlah lampiran berhasil diperbarui.');
    }

    public function storeLampiranFile(Request $request, int $id): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $request->validate([
            'lampiran_file' => ['nullable', 'array'],
            'lampiran_file.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:30720'],
        ], [
            'lampiran_file.*.mimes' => 'Format file lampiran harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
            'lampiran_file.*.max' => 'Ukuran setiap lampiran maksimal 30MB.',
        ]);

        if ($request->hasFile('lampiran_file')) {
            $targetDir = StoragePathService::targetSuratTugasAttachmentDirectory((int) $surat->id_surat_tugas);

            foreach ($request->file('lampiran_file', []) as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }

                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $sanitizedBase = preg_replace('/[^a-zA-Z0-9_\-\.\s]/', '', $originalName);
                $sanitizedBase = trim(preg_replace('/\s+/', ' ', $sanitizedBase));
                if ($sanitizedBase === '') {
                    $sanitizedBase = 'lampiran';
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());
                if (! in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'], true)) {
                    $extension = $file->guessExtension() ?: 'bin';
                }

                $filename = $sanitizedBase.'.'.$extension;
                $counter = 1;
                while (Storage::disk('public')->exists($targetDir.'/'.$filename)) {
                    $filename = $sanitizedBase.'_'.$counter.'.'.$extension;
                    $counter++;
                }

                $file->storeAs($targetDir, $filename, 'public');
            }
        }

        return back()->with('success', 'File lampiran berhasil ditambahkan.');
    }

    public function destroyLampiranFile(int $id, string $filename): RedirectResponse
    {
        $surat = $this->editableSuratTugas($id);

        $directories = collect([
            StoragePathService::targetSuratTugasAttachmentDirectory((int) $surat->id_surat_tugas),
            StoragePathService::legacySuratTugasAttachmentDirectory((int) $surat->id_surat_tugas),
        ])->filter()->unique()->values();

        $deleted = false;

        foreach ($directories as $directory) {
            if (! Storage::disk('public')->exists($directory)) {
                continue;
            }

            foreach (Storage::disk('public')->files($directory) as $filePath) {
                if (basename($filePath) !== $filename) {
                    continue;
                }

                Storage::disk('public')->delete($filePath);
                $deleted = true;
                break 2;
            }
        }

        if (! $deleted) {
            return back()->withErrors(['lampiran_file' => 'File lampiran tidak ditemukan.']);
        }

        return back()->with('success', 'File lampiran berhasil dihapus.');
    }

    public function kirim(int $id): RedirectResponse
    {
        $surat = SuratTugas::where('id_surat_tugas', $id)
            ->where('pembuat_id', Auth::user()->id_karyawan)
            ->whereIn('status_surat', [SuratTugas::STATUS_DRAFT, SuratTugas::STATUS_REVISI])
            ->firstOrFail();

        $surat->update([
            'status_surat' => SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
        ]);

        return back()->with('success', 'Surat Tugas berhasil dikirim ke pemeriksa.');
    }

    public function approvePemeriksa(int $id): RedirectResponse
    {
        $userId = Auth::user()->id_karyawan;

        DB::transaction(function () use ($id, $userId) {
            $surat = SuratTugas::where('id_surat_tugas', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($surat->status_surat !== SuratTugas::STATUS_MENUNGGU_PERSETUJUAN) {
                abort(403, 'Surat Tugas tidak berada pada tahap persetujuan.');
            }

            $reviewer = $this->activePemeriksaRow($surat, $userId);
            if (! $reviewer) {
                abort(403, 'Anda tidak memiliki akses untuk menyetujui surat tugas ini.');
            }

            $reviewer->update([
                'status_pemeriksa' => SuratTugasPemeriksa::STATUS_APPROVED,
                'tanggal_keputusan' => now(),
            ]);
            $hasPending = $surat->pemeriksaRelasi()
                ->where('status_pemeriksa', SuratTugasPemeriksa::STATUS_PENDING)
                ->exists();
            $surat->update(['status_surat' => $hasPending ? SuratTugas::STATUS_MENUNGGU_PERSETUJUAN : SuratTugas::STATUS_MENUNGGU_TTD]);
        });

        return redirect()
            ->route('kotakproses.surattugas.status')
            ->with('success', 'Surat Tugas disetujui dan diteruskan ke proses berikutnya.');
    }

    public function approvePenandatangan(int $id): RedirectResponse
    {
        $userId = Auth::user()->id_karyawan;

        $suratPre = SuratTugas::where('id_surat_tugas', $id)->firstOrFail();
        $tanggalSurat = optional($suratPre->tanggal_surat)->format('Y-m-d') ?: now()->format('Y-m-d');
        $lockName = 'sipadi:nomor:surat-tugas:' . $tanggalSurat;

        abort_unless((int) (DB::selectOne('SELECT GET_LOCK(?, 5) AS l', [$lockName])->l ?? 0) === 1, 503, 'Penomoran sedang sibuk, coba lagi.');

        try {
            DB::transaction(function () use ($id, $userId, $tanggalSurat) {
                $surat = SuratTugas::where('id_surat_tugas', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($surat->status_surat !== SuratTugas::STATUS_MENUNGGU_TTD) {
                    abort(403, 'Surat Tugas tidak berada pada tahap finalisasi.');
                }

                if (! $this->matchesPenandatangan($surat, $userId)) {
                    abort(403, 'Anda tidak memiliki akses untuk finalisasi surat tugas ini.');
                }

                $this->assignNomorSuratTugas($surat, $tanggalSurat);
                $surat->update([
                    'status_surat' => SuratTugas::STATUS_SELESAI,
                ]);
                $this->distributeToSuratMasuk($surat);
            });
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        return back()->with('success', 'Surat Tugas berhasil difinalisasi.');
    }

    public function returnKonseptor(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $userId = Auth::user()->id_karyawan;

        DB::transaction(function () use ($id, $userId, $request) {
            $surat = SuratTugas::where('id_surat_tugas', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $canReturnAsPemeriksa =
                $surat->status_surat === SuratTugas::STATUS_MENUNGGU_PERSETUJUAN
                && $this->matchesPemeriksa($surat, $userId);

            $canReturnAsPenandatangan =
                $surat->status_surat === SuratTugas::STATUS_MENUNGGU_TTD
                && $this->matchesPenandatangan($surat, $userId);

            if (! $canReturnAsPemeriksa && ! $canReturnAsPenandatangan) {
                abort(403, 'Anda tidak memiliki akses untuk mengembalikan surat tugas ini.');
            }

            $surat->update([
                'status_surat' => SuratTugas::STATUS_REVISI,
                'alasan_batal' => MemoHtmlSanitizer::cleanPlainText((string) $request->input('catatan')),
            ]);

            if (Schema::hasTable('tb_surat_tugas_pemeriksa')) {
                $surat->pemeriksaRelasi()->update([
                    'status_pemeriksa' => SuratTugasPemeriksa::STATUS_PENDING,
                    'tanggal_keputusan' => null,
                ]);
            }
        });

        return back()->with('success', 'Surat Tugas dikembalikan ke konseptor untuk revisi.');
    }

    public function batalkan(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $userId = (int) Auth::user()->id_karyawan;

        DB::transaction(function () use ($id, $userId, $validated): void {
            $surat = SuratTugas::where('id_surat_tugas', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($surat->status_surat, [
                SuratTugas::STATUS_DRAFT,
                SuratTugas::STATUS_REVISI,
                SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
                SuratTugas::STATUS_MENUNGGU_TTD,
            ], true)) {
                abort(422, 'Surat Tugas sudah tidak dapat dibatalkan melalui jalur pemeriksaan.');
            }

            $isPembuat = (int) $surat->pembuat_id === $userId;
            $isPemeriksa = $this->matchesPemeriksa($surat, $userId);
            $isPenandatangan = $this->matchesPenandatangan($surat, $userId);

            if (! $isPembuat && ! $isPemeriksa && ! $isPenandatangan && ! Auth::user()->isSuperAdmin()) {
                abort(403, 'Anda tidak memiliki akses untuk membatalkan surat tugas ini.');
            }

            $surat->update([
                'status_surat' => SuratTugas::STATUS_BATAL,
                'alasan_batal' => MemoHtmlSanitizer::cleanPlainText((string) $validated['alasan']),
            ]);
        });

        return back()->with('success', 'Surat Tugas berhasil dibatalkan.');
    }

    public function downloadLampiranZip(int $id)
    {
        $surat = SuratTugas::with(['pemeriksaRelasi', 'personil'])
            ->where('id_surat_tugas', $id)
            ->firstOrFail();

        abort_unless(
            $this->canViewSuratTugas($surat, Auth::user()),
            403,
            'Anda tidak memiliki hak akses untuk mengunduh lampiran surat tugas ini.'
        );

        $directories = collect([
            StoragePathService::targetSuratTugasAttachmentDirectory((int) $surat->id_surat_tugas),
            StoragePathService::legacySuratTugasAttachmentDirectory((int) $surat->id_surat_tugas),
        ])->filter()->unique()->values();

        $files = $directories
            ->flatMap(fn (string $directory) => Storage::disk('public')->exists($directory)
                ? Storage::disk('public')->files($directory)
                : [])
            ->unique()
            ->values();

        if ($files->count() <= 3) {
            abort(404, 'Tidak ada ZIP untuk lampiran dengan jumlah file kurang dari atau sama dengan 3.');
        }

        $zipPath = tempnam(storage_path('app'), 'surattugas-lampiran-');
        if ($zipPath === false) {
            abort(500, 'Gagal menyiapkan file ZIP.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'Gagal membuat file ZIP.');
        }

        foreach ($files as $index => $filePath) {
            $absolutePath = Storage::disk('public')->path($filePath);
            if (! is_file($absolutePath)) {
                continue;
            }

            $archiveName = basename($filePath);
            $zip->addFile($absolutePath, $archiveName);
        }

        $zip->close();

        return response()->download($zipPath, 'lampiran-surat-tugas-'.(int) $surat->id_surat_tugas.'.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function currentAssignmentId(): int
    {
        $user = Auth::user();
        $id = (int) ($user?->current_assignment_id ?? 0);

        return $id > 0 && JabatanAssignment::whereKey($id)
            ->where('karyawan_id', $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)->exists() ? $id : 0;
    }

    private function allUserAssignmentIds(?Karyawan $user = null): array
    {
        $user = $user ?? Auth::user();
        if (! $user) {
            return [];
        }

        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->all();

        $currentId = $this->currentAssignmentId();
        if ($currentId > 0) {
            $ids[] = $currentId;
        }

        return array_values(array_unique($ids));
    }

    private function distributeToSuratMasuk(SuratTugas $surat): void
    {
        if (! Schema::hasTable('tb_surat_masuk')
            || ! Schema::hasTable('tb_document_inbox')
            || ! Schema::hasColumn('tb_surat_masuk', 'surat_tugas_id')) {
            return;
        }

        $surat->loadMissing([
            'pembuat',
            'penandatangan.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'penandatanganAssignment.karyawan',
            'personil.assignment.assignmentType',
            'personil.assignment.jabatan',
            'personil.assignment.karyawan',
        ]);

        $tanggalSurat = $surat->tanggal_surat?->toDateString() ?? now()->toDateString();
        $receivedAt = Carbon::parse($tanggalSurat)->startOfDay();
        $pengirim = $surat->penandatanganAssignment?->displayJabatanLabel()
            ?? $surat->penandatangan?->nama_karyawan
            ?? 'Surat Tugas';
        $snapshotService = app(AssignmentSnapshotService::class);

        foreach ($surat->personil as $personil) {
            $assignment = $personil->assignment;
            $karyawan = $assignment?->karyawan ?? $personil->karyawan;

            if (! $assignment && $karyawan) {
                $assignment = $karyawan->activeAssignment ?? $karyawan->currentAssignment;
            }

            if (! $karyawan && $assignment) {
                $karyawan = $assignment->karyawan;
            }

            if (! $karyawan) {
                continue;
            }

            $snapshotPayload = [];
            $snapshotId = null;
            if ($assignment instanceof JabatanAssignment) {
                $snapshot = $snapshotService->createFromAssignment(
                    $assignment,
                    'surat_tugas',
                    (int) $surat->id_surat_tugas,
                    'surat_tugas',
                    'penerima'
                );
                $snapshotPayload = $snapshot->payload_json ?: [];
                $snapshotId = (int) $snapshot->id;
            }

            $suratMasuk = SuratMasuk::query()->firstOrNew([
                'surat_tugas_id' => (int) $surat->id_surat_tugas,
                'tujuan_id' => (int) $karyawan->id_karyawan,
            ]);
            $suratMasuk->fill([
                'asal' => SuratMasuk::ASAL_SURAT_TUGAS,
                'nomor_surat' => $surat->nomor_surat,
                'tanggal_surat' => $tanggalSurat,
                'tanggal_diterima' => $tanggalSurat,
                'perihal' => (string) ($surat->perihal ?: 'Surat Tugas'),
                'pengirim' => $pengirim,
                'lampiran' => $surat->lampiran,
                'sifat_surat' => (string) ($surat->sifat_surat ?: 'Umum'),
                'tujuan_id' => (int) $karyawan->id_karyawan,
                'tujuan_assignment_id' => $assignment ? (int) $assignment->id : null,
                'diinput_oleh' => (int) ($surat->pembuat_id ?: $karyawan->id_karyawan),
                'tujuan_assignment_snapshot_id' => $snapshotId,
                'tujuan_jabatan_id' => $snapshotPayload['jabatan_id_snapshot'] ?? null,
                'tujuan_nama_snapshot' => $snapshotPayload['karyawan_nama_snapshot'] ?? $karyawan->nama_karyawan,
                'tujuan_jabatan_snapshot' => $snapshotPayload['jabatan_nama_snapshot'] ?? $karyawan->jabatan?->nama_jabatan,
                'tujuan_assignment_snapshot' => $snapshotPayload,
                'tujuan_display_label' => $snapshotPayload['display_label'] ?? $assignment?->displayJabatanLabel() ?? $karyawan->nama_karyawan,
                'pengirim_assignment_id' => (int) ($surat->penandatangan_assignment_id ?: 0) ?: null,
                'pengirim_nama_snapshot' => $surat->penandatangan?->nama_karyawan,
                'pengirim_jabatan_snapshot' => \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $surat->penandatangan,
                    assignment: $surat->penandatanganAssignment ?? null,
                    referenceDate: $surat->tanggal_surat ?? $surat->created_at
                ),
                'pengirim_display_label' => $pengirim,
                'tembusan' => $surat->tembusan,
            ]);
            $suratMasuk->save();

            DocumentInbox::query()->updateOrCreate([
                'inbox_type' => DocumentInbox::TYPE_SURAT_MASUK,
                'inbox_role' => DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                'origin_type' => DocumentInbox::TYPE_SURAT_MASUK,
                'origin_id' => (int) $suratMasuk->id_surat_masuk,
            ], [
                'recipient_user_id' => (int) $karyawan->id_karyawan,
                'recipient_assignment_id' => $assignment ? (int) $assignment->id : null,
                'origin_reference' => (string) ($surat->nomor_surat ?: $surat->id_surat_tugas),
                'recipient_assignment_snapshot_id' => $snapshotId,
                'recipient_assignment_snapshot' => $snapshotPayload,
                'display_label' => (string) ($snapshotPayload['display_label'] ?? $assignment?->displayJabatanLabel() ?? $karyawan->nama_karyawan),
                'is_actionable' => true,
                'can_dispose' => true,
                'copy_behavior' => null,
                'status' => DocumentInbox::STATUS_UNREAD,
                'received_at' => $receivedAt,
                'read_at' => null,
            ]);
        }
    }

    /**
     * @return array<int>
     */
    private function allowedCreatorIds(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $userId = (int) $user->id_karyawan;
        $allowedUserIds = [$userId];

        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
        }

        return $allowedUserIds;
    }

    private function editableSuratTugas(int $id): SuratTugas
    {
        $allowedCreatorIds = $this->allowedCreatorIds();

        return SuratTugas::where('id_surat_tugas', $id)
            ->whereIn('pembuat_id', $allowedCreatorIds)
            ->whereIn('status_surat', [
                SuratTugas::STATUS_DRAFT,
                SuratTugas::STATUS_REVISI,
                SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
            ])
            ->firstOrFail();
    }

    private function isEditableStatus(SuratTugas $surat): bool
    {
        return in_array($surat->status_surat, [
            SuratTugas::STATUS_DRAFT,
            SuratTugas::STATUS_REVISI,
            SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
        ], true);
    }

    private function assignNomorSuratTugas(SuratTugas $surat, ?string $tanggalSurat = null): void
    {
        $surat->refresh();
        if (filled($surat->nomor_surat) && $surat->nomor_surat !== 'DRAFT') {
            return;
        }

        $surat->loadMissing([
            'penandatanganAssignment.jabatan.kodeJabatan',
        ]);

        $kodeJabatan = $surat->penandatanganAssignment?->jabatan?->kodeJabatan?->first()?->kode_jabatan;
        if (! GenerateNomorSurat::isValidKodeJabatan($kodeJabatan)) {
            abort(422, 'Nomor surat belum dapat diterbitkan karena kode jabatan penandatangan belum tersedia.');
        }

        $tanggalSurat ??= optional($surat->tanggal_surat)->format('Y-m-d') ?: now()->format('Y-m-d');
        $nomorUrut = $this->nextNomorUrutSuratTugas($tanggalSurat);
        $nomorSurat = GenerateNomorSurat::formatNomor(
            (int) $surat->kodenaskah_id,
            (int) $surat->kodearsip_id,
            (string) $kodeJabatan,
            $tanggalSurat,
            $nomorUrut
        );

        $surat->update([
            'nomor_surat' => $nomorSurat,
            'tanggal_surat' => $tanggalSurat,
        ]);
    }

    private function nextNomorUrutSuratTugas(string $tanggalSurat): int
    {
        $nomorUrutTerakhir = SuratTugas::query()
            ->whereDate('tanggal_surat', $tanggalSurat)
            ->whereNotNull('nomor_surat')
            ->where('nomor_surat', '!=', 'DRAFT')
            ->pluck('nomor_surat')
            ->map(static function (string $nomorSurat): int {
                return (int) (explode('/', $nomorSurat)[0] ?? 0);
            })
            ->max();

        return ((int) $nomorUrutTerakhir) + 1;
    }

    private function assignmentOptions(): \Illuminate\Support\Collection
    {
        return Cache::remember('st_assignment_options_v1', 60, static function () {
            return JabatanAssignment::query()
                ->with(['jabatan', 'karyawan'])
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->get()
                ->filter(fn (JabatanAssignment $assignment): bool => filled($assignment->karyawan?->nama_karyawan))
                ->sortBy(function (JabatanAssignment $assignment): array {
                    $namaJabatan = trim((string) ($assignment->jabatan?->nama_jabatan ?? ''));
                    $namaKaryawan = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));

                    return [
                        ...\App\Support\JabatanOrder::sortKey($namaJabatan, $namaKaryawan),
                        strtolower($namaJabatan),
                        strtolower($namaKaryawan),
                        (int) ($assignment->id ?? 0),
                    ];
                })
                ->values();
        });
    }

    private function matchesPemeriksa(SuratTugas $surat, int $userId): bool
    {
        if ($surat->pemeriksaRelasi()->exists()) {
            return $this->activePemeriksaRow($surat, $userId) !== null;
        }

        $assignmentId = $this->currentAssignmentId();
        $targetAssignmentId = (int) ($surat->pemeriksa_assignment_id ?? 0);

        if ($targetAssignmentId > 0) {
            return $assignmentId > 0 && $targetAssignmentId === $assignmentId;
        }

        return (int) ($surat->pemeriksa_id ?? 0) === $userId;
    }

    private function activePemeriksaRow(SuratTugas $surat, int $userId): ?SuratTugasPemeriksa
    {
        $assignmentId = $this->currentAssignmentId();

        return $surat->pemeriksaRelasi()
            ->where('status_pemeriksa', SuratTugasPemeriksa::STATUS_PENDING)
            ->where(function ($query) use ($userId, $assignmentId) {
                if ($assignmentId > 0) {
                    $query->where('assignment_id', $assignmentId)
                        ->orWhere(function ($q) use ($userId) {
                            $q->whereNull('assignment_id')->where('karyawan_id', $userId);
                        });
                } else {
                    $query->whereNull('assignment_id')->where('karyawan_id', $userId);
                }
            })
            ->whereRaw(
                'NOT EXISTS (SELECT 1 FROM tb_surat_tugas_pemeriksa prev WHERE prev.surat_tugas_id = tb_surat_tugas_pemeriksa.surat_tugas_id AND prev.urutan < tb_surat_tugas_pemeriksa.urutan AND prev.status_pemeriksa <> ?)',
                [SuratTugasPemeriksa::STATUS_APPROVED]
            )
            ->first();
    }

    private function matchesPenandatangan(SuratTugas $surat, int $userId): bool
    {
        $assignmentId = $this->currentAssignmentId();
        $targetAssignmentId = (int) ($surat->penandatangan_assignment_id ?? 0);

        if ($targetAssignmentId > 0) {
            return $assignmentId > 0 && $targetAssignmentId === $assignmentId;
        }

        return (int) ($surat->penandatangan_id ?? 0) === $userId;
    }
}
