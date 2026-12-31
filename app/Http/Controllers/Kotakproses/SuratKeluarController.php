<?php

/**
 * SIPADI ENTERPRISE RELEASE
 * PATCH_ID: 20261104-CUMULATIVE-SSOT-DISPOSISI
 * MODULE: Kotakproses\SuratKeluarController (Anti-Bocor Persetujuan Surat Keluar)
 */

namespace App\Http\Controllers\Kotakproses;

use App\Events\SuratKeluarNotificationUpdated;
use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuratKeluar\SendSuratKeluarRequest;
use App\Http\Requests\SuratKeluar\UpdateSuratKeluarRequest;
use App\Models\DocumentActor;
use App\Models\DocumentInbox;
use App\Models\DocumentRecipient;
use App\Models\FileSurat;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaSuratKeluar;
use App\Models\SuratKeluar;
use App\Models\SuratKeluarCatatan;
use App\Models\SuratKeluarLampiran;
use App\Models\SuratKeluarPemeriksa;
use App\Models\SuratKeluarPenerima;
use App\Models\SuratMasuk;
use App\Models\TembusanSuratKeluar;
use App\Models\TembusanSuratMasuk;
use App\Services\Arsip\ArsipSipadiService;
use App\Services\AssignmentSnapshotService;
use App\Services\DocumentActorService;
use App\Services\FinalDocumentCancellationService;
use App\Services\GenerateNomorAgendaSuratMasuk;
use App\Services\GenerateNomorSurat;
use App\Services\KopSuratService;
use App\Services\MemoHtmlSanitizer;
use App\Services\StoragePathService;
use App\Services\SuratKeluar\SignerAccessService;
use App\Services\SuratKeluar\SuratKeluarCancellationPolicy;
use App\Services\SuratKeluar\SuratKeluarEnterpriseProducer;
use App\Services\SuratKeluarFinalQrService;
use App\Services\SuratKeluarLampiranConverter;
use App\Support\SuratKeluarLampiranUpload;
use App\Support\SuratKeluarOfficialDate;
use App\Support\SuratMasukOfficialDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratKeluarController extends Controller
{
    private const INTERNAL_ALL_EMPLOYEE_SHS = 'ALL_EMPLOYEE_SHS';

    private const INTERNAL_ALL_EMPLOYEE_SHS_LABEL = 'Seluruh Pegawai PT Sang Hyang Seri';

    public function __construct(
        private SuratKeluarLampiranConverter $lampiranConverter,
        private SuratKeluarFinalQrService $finalQrService,
        private KopSuratService $kopSuratService,
        private SuratKeluarEnterpriseProducer $enterpriseProducer,
        private DocumentActorService $documentActorService
    ) {}

    private const EDITABLE_SURAT_STATUSES = [
        SuratKeluar::STATUS_DRAFT,
        SuratKeluar::STATUS_REVISI,
        SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
        SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
        SuratKeluar::STATUS_MENUNGGU_TTD,
    ];

    private const OFFICE_CONVERTIBLE_EXTENSIONS = [
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'odt',
        'ods',
        'odp',
        'rtf',
    ];

    public function draft(): View
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);

        $drafts = SuratKeluar::query()
            ->whereIn('status_surat', [
                SuratKeluar::STATUS_DRAFT,
                SuratKeluar::STATUS_REVISI,
            ])
            ->where(function ($query) use ($allowedActorIds) {
                $query->whereIn('pembuat_id', $allowedActorIds)
                    ->orWhereIn('pemeriksa_id', $allowedActorIds)
                    ->orWhereIn('penandatangan_id', $allowedActorIds);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.suratkeluar.draft', [
            'drafts' => $drafts,
            'pageTitle' => 'Draft Surat Keluar',
            'breadcrumbLabel' => 'Draft',
            'emptyMessage' => 'Belum ada draft surat keluar',
        ]);
    }

    public function revisi(): View
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);

        $revisions = SuratKeluar::query()
            ->where('status_surat', SuratKeluar::STATUS_REVISI)
            ->where(function ($query) use ($allowedActorIds) {
                $query->whereIn('pembuat_id', $allowedActorIds)
                    ->orWhereIn('pemeriksa_id', $allowedActorIds)
                    ->orWhereIn('penandatangan_id', $allowedActorIds);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.suratkeluar.draft', [
            'drafts' => $revisions,
            'pageTitle' => 'Revisi Surat Keluar',
            'breadcrumbLabel' => 'Revisi',
            'emptyMessage' => 'Belum ada revisi surat keluar',
        ]);
    }

    public function persetujuan(): View
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedMonitoringAssignmentIdsForSecretary($user);

        $list = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'pemeriksaRelasi',
            'penandatangan.jabatan',
        ])
            ->where('status_surat', SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN)
            ->where(function ($query) use ($userId, $allowedActorIds, $allowedAssignmentIds) {
                if (Auth::user()->isSekretaris()) {
                    $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                    $allowedAssignmentIds = $this->allowedMonitoringAssignmentIdsForSecretary(Auth::user());
                    if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                        $query->whereHas('pemeriksaRelasi', function ($chainQuery) use ($allowedActorIds, $allowedAssignmentIds) {
                            $chainQuery
                                ->where(function ($sub) use ($allowedActorIds, $allowedAssignmentIds) {
                                    $sub->whereIn('karyawan_id', $allowedActorIds);
                                    if (! empty($allowedAssignmentIds)) {
                                        $sub->orWhere(function ($assignSub) use ($allowedActorIds, $allowedAssignmentIds) {
                                            $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                                ->where(function ($kQ) use ($allowedActorIds) {
                                                    $kQ->whereIn('karyawan_id', $allowedActorIds)
                                                        ->orWhereNull('karyawan_id');
                                                });
                                        });
                                    }
                                })
                                ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING);
                        })->orWhere(function ($legacyQuery) use ($allowedActorIds) {
                            $legacyQuery
                                ->doesntHave('pemeriksaRelasi')
                                ->whereIn('pemeriksa_id', $allowedActorIds);
                        });

                        return;
                    }

                    $query->whereIn('pemeriksa_id', $allowedActorIds);

                    return;
                }

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $query->whereHas('pemeriksaRelasi', function ($chainQuery) use ($userId, $allowedAssignmentIds) {
                        $chainQuery
                            ->where(function ($sub) use ($userId, $allowedAssignmentIds) {
                                $sub->where('karyawan_id', $userId);
                                if (! empty($allowedAssignmentIds)) {
                                    $sub->orWhere(function ($assignSub) use ($userId, $allowedAssignmentIds) {
                                        $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                            ->where(function ($kQ) use ($userId) {
                                                $kQ->where('karyawan_id', $userId)
                                                    ->orWhereNull('karyawan_id');
                                            });
                                    });
                                }
                            })
                            ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING);
                    })->orWhere(function ($legacyQuery) use ($userId) {
                        $legacyQuery
                            ->doesntHave('pemeriksaRelasi')
                            ->where('pemeriksa_id', $userId);
                    });

                    return;
                }

                $query->where('pemeriksa_id', $userId);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.suratkeluar.persetujuan', compact('list'));
    }

    public function show(int $id): View|RedirectResponse
    {
        $showStartedAt = microtime(true);
        $showSqlQueryCount = 0;
        $showSqlTotalMs = 0.0;
        $showReadStatusMs = 0.0;
        $showStatusPemeriksaMs = 0.0;
        $showWorkflowMs = 0.0;
        $showRenderPrepareMs = 0.0;
        $showTrackedStatuses = [
            SuratKeluar::STATUS_DRAFT,
            SuratKeluar::STATUS_REVISI,
        ];
        DB::flushQueryLog();
        DB::enableQueryLog();

        Log::debug('Surat keluar show timing start', [
            'surat_keluar_id' => $id,
            'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
        ]);

        /** @var Karyawan $user */
        $user = Auth::user();

        $relations = [
            'pembuat.jabatan',
            'pembuat.activeAssignment.assignmentType',
            'pembuat.activeAssignment.jabatan',
            'pemeriksa.jabatan',
            'pemeriksa.activeAssignment.assignmentType',
            'pemeriksa.activeAssignment.jabatan',
            'penandatangan.jabatan',
            'penandatangan.activeAssignment.assignmentType',
            'penandatangan.activeAssignment.jabatan',
            'penandatanganLain.jabatan',
            'penandatanganLain.activeAssignment.assignmentType',
            'penandatanganLain.activeAssignment.jabatan',
            'pemeriksaRelasi.karyawan.jabatan',
            'pemeriksaRelasi.karyawan.activeAssignment.assignmentType',
            'pemeriksaRelasi.karyawan.activeAssignment.jabatan',
            'pemeriksaRelasi.assignment.assignmentType',
            'pemeriksaRelasi.assignment.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'tembusanSuratKeluar.karyawan.jabatan',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'tembusanSuratKeluar.karyawan.activeAssignment.assignmentType',
            'tembusanSuratKeluar.karyawan.activeAssignment.jabatan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'kodeNaskah',
            'lampiranFile',
            'suratMasuk',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan.direktorat',
            'documentActors.assignment.jabatan.kodeJabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan.direktorat',
            'documentRecipients.assignment.karyawan',
            'catatan.karyawan.jabatan',
            'catatan.karyawan.currentAssignment.assignmentType',
            'catatan.karyawan.currentAssignment.jabatan',
            'pembatalFinal.jabatan',
            'pembatalFinal.activeAssignment.assignmentType',
            'pembatalFinal.activeAssignment.jabatan',
        ];

        $beforeSuratLoadAt = microtime(true);
        try {
            $surat = SuratKeluar::with($relations)
                ->where('id_surat_keluar', $id)
                ->firstOrFail();
            $afterSuratLoadAt = microtime(true);

            $workflowStartedAt = microtime(true);
            $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);
            $showWorkflowMs = (microtime(true) - $workflowStartedAt) * 1000;
            $isLegacyPemeriksa = $workflowAccess['is_legacy_pemeriksa'];
            $isPembuat = $workflowAccess['is_pembuat'];
            $isPenandatangan = $workflowAccess['is_penandatangan'];
            $isChainReviewer = $workflowAccess['is_chain_reviewer'];
            $isSecretaryForWorkflowActor = $workflowAccess['is_secretary_for_workflow_actor'];
            $canViewDetail = $workflowAccess['can_view_detail'];

            if (! $canViewDetail) {
                return $this->redirectBackWithWarning(
                    'kotakproses.suratkeluar.draft',
                    'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
                );
            }

            $statusPemeriksaStartedAt = microtime(true);
            $statusPemeriksaList = $this->buildSuratKeluarPemeriksaStatusList($surat);
            $assignmentFirstDisplay = $this->buildSuratKeluarAssignmentFirstDisplay($surat);
            $showStatusPemeriksaMs = (microtime(true) - $statusPemeriksaStartedAt) * 1000;

            $isCurrentPemeriksaApproval = $surat->status_surat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
                && (
                    $isLegacyPemeriksa
                    || $isChainReviewer
                );
            $isCurrentPenandatanganApproval = $surat->status_surat === SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN
                && $isPenandatangan;
            $canShowDeleteActions = $isPembuat
                && ! in_array(
                    $surat->status_surat,
                    [
                        SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
                        SuratKeluar::STATUS_SELESAI,
                        SuratKeluar::STATUS_BATAL,
                        SuratKeluar::STATUS_FINAL_DIBATALKAN,
                    ],
                    true
                )
                && ! $isCurrentPemeriksaApproval
                && ! $isCurrentPenandatanganApproval;
            $isSekretarisPendampingView = $user->isSekretaris()
                && ! $isPembuat
                && ! $isLegacyPemeriksa
                && ! $isPenandatangan
                && ! $isChainReviewer
                && $isSecretaryForWorkflowActor;

            $readStatusStartedAt = microtime(true);
            $readStatus = in_array($surat->status_surat, $showTrackedStatuses, true)
                ? [
                    'tujuan_by_id' => [],
                    'tujuan_by_label' => [],
                    'tembusan_by_id' => [],
                ]
                : $this->suratKeluarReadStatus($surat);
            $showReadStatusMs = (microtime(true) - $readStatusStartedAt) * 1000;
            $showRenderPrepareMs = (microtime(true) - $afterSuratLoadAt) * 1000;

            $showQueryLog = DB::getQueryLog();
            $showSqlQueryCount = count($showQueryLog);
            $showSqlTotalMs = collect($showQueryLog)->sum('time');

            Log::debug('Surat keluar show timing finish', [
                'surat_keluar_id' => $id,
                'user_id' => (int) ($user->id_karyawan ?? 0),
                'load_surat_ms' => round(($afterSuratLoadAt - $beforeSuratLoadAt) * 1000, 2),
                'load_relasi_ms' => round(($afterSuratLoadAt - $beforeSuratLoadAt) * 1000, 2),
                'workflow_ms' => round($showWorkflowMs, 2),
                'status_pemeriksa_ms' => round($showStatusPemeriksaMs, 2),
                'read_status_ms' => round($showReadStatusMs, 2),
                'render_prepare_ms' => round($showRenderPrepareMs, 2),
                'show_ms' => round((microtime(true) - $showStartedAt) * 1000, 2),
                'sql_query_count' => $showSqlQueryCount,
                'sql_total_ms' => round($showSqlTotalMs, 2),
                'load_kandidat_ms' => 0,
                'total_ms' => round((microtime(true) - $showStartedAt) * 1000, 2),
            ]);

            $historyDetails = collect();
            $firstSuratMasuk = ($surat->relationLoaded('suratMasuk') ? $surat->suratMasuk->first() : null) ?? $surat->suratMasuk()->first();
            if ($firstSuratMasuk) {
                $historyDetails = app(\App\Services\Surat\DisposisiHistoryService::class)->forSuratMasuk($firstSuratMasuk);
            }
            $hasDisposisiHistory = $historyDetails->isNotEmpty();

            $canEditSurat = ($isPembuat || $isSecretaryForWorkflowActor)
                && ! in_array(
                    $surat->status_surat,
                    [
                        SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
                        SuratKeluar::STATUS_SELESAI,
                        SuratKeluar::STATUS_BATAL,
                        SuratKeluar::STATUS_FINAL_DIBATALKAN,
                    ],
                    true
                );

            if ($canEditSurat) {
                $assignmentCandidateList = $this->suratKeluarActiveAssignmentCandidates();
                $pemeriksaCandidateList = $assignmentCandidateList;
                $penandatanganList = $this->suratKeluarPenandatanganCandidates($assignmentCandidateList);
            } else {
                $assignmentCandidateList = collect();
                $pemeriksaCandidateList = collect();
                $penandatanganList = collect();
            }

            return view('kotakproses.suratkeluar.show', compact(
                'surat',
                'statusPemeriksaList',
                'assignmentFirstDisplay',
                'isSekretarisPendampingView',
                'canShowDeleteActions',
                'readStatus',
                'historyDetails',
                'hasDisposisiHistory',
                'assignmentCandidateList',
                'pemeriksaCandidateList',
                'penandatanganList'
            ));
        } catch (\Throwable $e) {
            report($e);

            $showQueryLog = DB::getQueryLog();
            $showSqlQueryCount = count($showQueryLog);
            $showSqlTotalMs = collect($showQueryLog)->sum('time');

            Log::error('Surat keluar show failed', [
                'surat_keluar_id' => $id,
                'user_id' => (int) ($user->id_karyawan ?? 0),
                'show_ms' => round((microtime(true) - $showStartedAt) * 1000, 2),
                'sql_query_count' => $showSqlQueryCount,
                'sql_total_ms' => round($showSqlTotalMs, 2),
                'exception' => $e->getMessage(),
            ]);

            return redirect()
                ->route('kotakproses.suratkeluar.draft')
                ->with('error', 'Halaman detail surat gagal dibuka. Silakan coba lagi.');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function candidates(Request $request, int $id): JsonResponse
    {
        $startedAt = microtime(true);
        $type = (string) $request->query('type', 'internal');

        /** @var Karyawan $user */
        $user = Auth::user();
        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);

        abort_unless($workflowAccess['can_view_detail'], 403);

        $rows = match ($type) {
            'penandatangan' => $this->suratKeluarPenandatanganCandidates(),
            default => $this->suratKeluarInternalCandidates(),
        };

        $data = $rows->map(function (JabatanAssignment $row) use ($type): array {
            $jabatan = $row->displayJabatanLabel();
            $nama = trim((string) ($row->karyawan?->nama_karyawan ?? ''));
            $sortKey = \App\Support\JabatanOrder::sortKey($jabatan, $nama);
            $item = [
                'id' => (string) $row->id,
                'text' => trim($jabatan.' - '.$nama),
                'search' => trim($jabatan.' '.$nama.' '.($row->karyawan?->nik ?? '')),
                'sort_rank' => $sortKey[0] ?? 0,
                'sort_jabatan' => strtolower(trim((string) ($sortKey[1] ?? ''))),
                'sort_nama' => strtolower(trim((string) ($sortKey[2] ?? ''))),
            ];

            if ($type === 'penandatangan') {
                $item['kode_jabatan_penandatangan'] = (string) (
                    $row->jabatan?->kodeJabatan?->first()?->kode_jabatan ?? ''
                );
            }

            return $item;
        })->values();

        Log::debug('Surat keluar candidates timing finish', [
            'surat_keluar_id' => $id,
            'user_id' => (int) ($user->id_karyawan ?? 0),
            'type' => $type,
            'count' => $data->count(),
            'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * Build compact read-status maps for the detail page without loading all
     * related Surat Masuk, tembusan, and disposition trees into the Blade render.
     *
     * @return array{
     *     tujuan_by_id: array<int,bool>,
     *     tujuan_by_label: array<string,array{id:int,read:bool}>,
     *     tembusan_by_id: array<int,bool>
     * }
     */
    private function suratKeluarReadStatus(SuratKeluar $surat): array
    {
        $suratMasukRows = SuratMasuk::query()
            ->select(['id_surat_masuk', 'tujuan_id', 'dilihat_tujuan_at'])
            ->where('surat_keluar_id', $surat->id_surat_keluar)
            ->get();

        $tujuanById = $suratMasukRows
            ->filter(static fn (SuratMasuk $row): bool => (int) ($row->tujuan_id ?? 0) > 0)
            ->mapWithKeys(static fn (SuratMasuk $row): array => [
                (int) $row->tujuan_id => $row->dilihat_tujuan_at !== null,
            ])
            ->all();

        $tujuanByLabel = [];
        collect($surat->penerima ?? [])
            ->filter(static fn ($penerima): bool => (int) ($penerima->id_karyawan ?? 0) > 0)
            ->each(function ($penerima) use (&$tujuanByLabel, $tujuanById): void {
                $karyawan = $penerima->karyawan ?? null;
                $namaKaryawan = trim((string) ($karyawan?->nama_karyawan ?? $penerima->nama_penerima ?? ''));
                $namaJabatan = trim((string) ($karyawan?->jabatan?->nama_jabatan ?? ''));

                if ($namaKaryawan === '') {
                    return;
                }

                $id = (int) $penerima->id_karyawan;
                $read = (bool) ($tujuanById[$id] ?? false);
                $labels = array_filter([
                    $namaKaryawan,
                    $namaJabatan !== '' ? $namaJabatan.' - '.$namaKaryawan : null,
                    trim((string) ($penerima->nama_penerima ?? '')),
                ]);

                foreach ($labels as $label) {
                    $key = mb_strtolower(trim((string) $label));

                    if ($key !== '') {
                        $tujuanByLabel[$key] = [
                            'id' => $id,
                            'read' => $read,
                        ];
                    }
                }
            });

        $tembusanById = collect($surat->tembusanSuratKeluar ?? [])
            ->filter(static fn ($row): bool => (int) ($row->id_karyawan ?? 0) > 0 && $row->dilihat_tembusan_at !== null)
            ->mapWithKeys(static fn ($row): array => [(int) $row->id_karyawan => true])
            ->all();

        if ($suratMasukRows->isNotEmpty() && Schema::hasTable('tb_tembusan_suratmasuk')) {
            $suratMasukIds = $suratMasukRows
                ->pluck('id_surat_masuk')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values();

            if ($suratMasukIds->isNotEmpty()) {
                DB::table('tb_tembusan_suratmasuk')
                    ->whereIn('id_surat_masuk', $suratMasukIds->all())
                    ->whereNotNull('dilihat_tembusan_at')
                    ->pluck('id_karyawan')
                    ->each(static function ($id) use (&$tembusanById): void {
                        $karyawanId = (int) $id;

                        if ($karyawanId > 0) {
                            $tembusanById[$karyawanId] = true;
                        }
                    });
            }
        }

        return [
            'tujuan_by_id' => $tujuanById,
            'tujuan_by_label' => $tujuanByLabel,
            'tembusan_by_id' => $tembusanById,
        ];
    }

    public function approvePemeriksa(int $id): RedirectResponse
    {
        $userId = Auth::user()->id_karyawan;
        $currentAssignmentId = (int) (Auth::user()->current_assignment_id ?? 0);

        $result = DB::transaction(function () use ($id, $userId, $currentAssignmentId) {
            $surat = SuratKeluar::where('id_surat_keluar', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($surat->status_surat !== SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
                return [
                    'type' => 'stale',
                    'message' => 'Surat ini sudah tidak tersedia untuk diproses atau statusnya telah berubah. Silakan cek daftar terbaru.',
                ];
            }

            if (empty($surat->penandatangan_id)) {
                abort(422, 'Penandatangan belum ditentukan.');
            }

            $hasChainRows = false;

            if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                $hasChainRows = SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->exists();
            }

            if ($hasChainRows) {
                $reviewerQuery = SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar);

                $reviewerRow = null;
                if ($currentAssignmentId > 0) {
                    $reviewerRow = (clone $reviewerQuery)
                        ->where('assignment_id', $currentAssignmentId)
                        ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                        ->first();
                }

                if (! $reviewerRow) {
                    $legacyCandidate = (clone $reviewerQuery)
                        ->whereNull('assignment_id')
                        ->where('karyawan_id', $userId)
                        ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                        ->orderBy('urutan')
                        ->first();

                    if ($legacyCandidate && \App\Services\SuratKeluar\SignerAccessService::canReviewFallback($legacyCandidate->assignment_id, (int) $legacyCandidate->karyawan_id, $userId)) {
                        $reviewerRow = $legacyCandidate;
                    }
                }

                if (! $reviewerRow) {
                    $alreadyApproved = (clone $reviewerQuery)
                        ->where(function ($w) use ($userId, $currentAssignmentId) {
                            if ($currentAssignmentId > 0) {
                                $w->where('assignment_id', $currentAssignmentId);
                            } else {
                                $w->whereNull('assignment_id')->where('karyawan_id', $userId);
                            }
                        })
                        ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_APPROVED)
                        ->exists();

                    if ($alreadyApproved) {
                        return [
                            'type' => 'stale',
                            'message' => 'Surat ini sudah disetujui sebelumnya.',
                        ];
                    }

                    abort(403, 'Anda tidak memiliki akses untuk menyetujui surat ini.');
                }

                if ($reviewerRow->status_pemeriksa !== SuratKeluarPemeriksa::STATUS_PENDING) {
                    return [
                        'type' => 'stale',
                        'message' => 'Surat ini sudah tidak tersedia untuk diproses atau statusnya telah berubah. Silakan cek daftar terbaru.',
                    ];
                }

                $hasIncompletePreviousReviewer = SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->where('urutan', '<', $reviewerRow->urutan)
                    ->where('status_pemeriksa', '<>', SuratKeluarPemeriksa::STATUS_APPROVED)
                    ->exists();

                if ($hasIncompletePreviousReviewer) {
                    return [
                        'type' => 'stale',
                        'message' => 'Surat ini sudah tidak tersedia untuk diproses atau statusnya telah berubah. Silakan cek daftar terbaru.',
                    ];
                }

                $reviewerRow->forceFill([
                    'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_APPROVED,
                    'tanggal_keputusan' => now(),
                ])->save();

                $nextPendingReviewer = SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                    ->orderBy('urutan')
                    ->first();

                if ($nextPendingReviewer) {
                    rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                        userId: (int) $nextPendingReviewer->karyawan_id,
                        title: 'Notifikasi Surat Keluar',
                        message: 'Surat Keluar menunggu persetujuan Anda.',
                        url: route('kotakproses.suratkeluar.persetujuan')
                    )), report: static fn (\Throwable $e) => report($e));

                    return [
                        'type' => 'success',
                        'message' => 'Persetujuan berhasil. Surat diteruskan ke pemeriksa berikutnya.',
                    ];
                }

                $isBackdatedSurat = $this->isBackdatedSuratKeluar($surat);

                // Khusus Surat Keluar Eksternal Non-QR: Terbitkan nomor dan tanggal resmi pada Pemeriksa Terakhir
                if ($surat->isExternalFormat()) {
                    $tanggalSuratEksisting = $surat->tanggal_surat?->toDateString();
                    $finalTanggalSurat = $isBackdatedSurat
                        ? ($tanggalSuratEksisting ?? now()->toDateString())
                        : now()->toDateString();

                    if (empty($surat->nomor_surat) || $surat->nomor_surat === 'DRAFT') {
                        $this->finalizeSuratWithUniqueNomor(
                            $surat,
                            SuratKeluar::STATUS_MENUNGGU_TTD,
                            $finalTanggalSurat,
                            $isBackdatedSurat
                        );
                    } else {
                        // Jika sudah ada nomor sebelumnya (misal pasca revisi konseptor), pertahankan nomor_urut
                        $nomorUrutFinal = filled($surat->nomor_urut)
                            ? (int) $surat->nomor_urut
                            : GenerateNomorSurat::extractNomorUrut((string) $surat->nomor_surat);

                        if ($nomorUrutFinal === null) {
                            throw new RuntimeException('Nomor urut surat tidak dapat dibaca untuk finalisasi tanggal resmi.');
                        }

                        $this->finalizeSuratWithUniqueNomor(
                            $surat,
                            SuratKeluar::STATUS_MENUNGGU_TTD,
                            $finalTanggalSurat,
                            $isBackdatedSurat,
                            $nomorUrutFinal
                        );
                    }
                } else {
                    $approvalPayload = [
                        'status_surat' => SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                    ];

                    if ($isBackdatedSurat) {
                        SuratKeluar::withoutTimestamps(function () use ($surat, $approvalPayload): void {
                            $surat->update($approvalPayload);
                        });
                    } else {
                        $surat->update($approvalPayload);
                    }
                }

                rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                    userId: (int) $surat->penandatangan_id,
                    title: 'Notifikasi Surat Keluar',
                    message: 'Surat Keluar menunggu tanda tangan Anda.',
                    url: route('kotakproses.suratkeluar.finalisasi')
                )), report: static fn (\Throwable $e) => report($e));

                return [
                    'type' => 'success',
                    'message' => 'Persetujuan berhasil. Surat diteruskan ke penandatangan.',
                ];
            }

            $userAssignmentIds = JabatanAssignment::where('karyawan_id', $userId)->pluck('id')->all();
            $isAssignedPemeriksa = (int) $surat->pemeriksa_id === (int) $userId
                || (! empty($userAssignmentIds) && in_array((int) ($surat->pemeriksa_assignment_id ?? 0), $userAssignmentIds, true));

            if (! $isAssignedPemeriksa) {
                abort(403, 'Anda tidak memiliki akses untuk menyetujui surat ini.');
            }

            $isBackdatedSurat = $this->isBackdatedSuratKeluar($surat);

            // Khusus Surat Keluar Eksternal Non-QR: Terbitkan nomor dan tanggal resmi untuk single pemeriksa
            if ($surat->isExternalFormat()) {
                $tanggalSuratEksisting = $surat->tanggal_surat?->toDateString();
                $finalTanggalSurat = $isBackdatedSurat
                    ? ($tanggalSuratEksisting ?? now()->toDateString())
                    : now()->toDateString();

                if (empty($surat->nomor_surat) || $surat->nomor_surat === 'DRAFT') {
                    $this->finalizeSuratWithUniqueNomor(
                        $surat,
                        SuratKeluar::STATUS_MENUNGGU_TTD,
                        $finalTanggalSurat,
                        $isBackdatedSurat
                    );
                } else {
                    $nomorUrutFinal = filled($surat->nomor_urut)
                        ? (int) $surat->nomor_urut
                        : GenerateNomorSurat::extractNomorUrut((string) $surat->nomor_surat);

                    if ($nomorUrutFinal === null) {
                        throw new RuntimeException('Nomor urut surat tidak dapat dibaca untuk finalisasi tanggal resmi.');
                    }

                    $this->finalizeSuratWithUniqueNomor(
                        $surat,
                        SuratKeluar::STATUS_MENUNGGU_TTD,
                        $finalTanggalSurat,
                        $isBackdatedSurat,
                        $nomorUrutFinal
                    );
                }
            } else {
                $approvalPayload = [
                    'status_surat' => SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                ];

                if ($isBackdatedSurat) {
                    SuratKeluar::withoutTimestamps(function () use ($surat, $approvalPayload): void {
                        $surat->update($approvalPayload);
                    });
                } else {
                    $surat->update($approvalPayload);
                }
            }

            rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                userId: (int) $surat->penandatangan_id,
                title: 'Notifikasi Surat Keluar',
                message: 'Surat Keluar menunggu tanda tangan Anda.',
                url: route('kotakproses.suratkeluar.finalisasi')
            )), report: static fn (\Throwable $e) => report($e));

            return [
                'type' => 'success',
                'message' => 'Persetujuan berhasil. Surat diteruskan ke penandatangan.',
            ];

        });

        return redirect()
            ->route('kotakproses.suratkeluar.persetujuan')
            ->with($result['type'] === 'stale' ? 'warning' : 'success', $result['message']);
    }

    public function returnKonseptor(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $userId = Auth::user()->id_karyawan;
        $currentAssignmentId = (int) (Auth::user()->current_assignment_id ?? 0);

        $result = DB::transaction(function () use ($request, $id, $userId, $currentAssignmentId) {
            $surat = SuratKeluar::where('id_surat_keluar', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($surat->status_surat, [
                SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                SuratKeluar::STATUS_MENUNGGU_TTD,
            ], true)) {
                return [
                    'type' => 'stale',
                    'message' => 'Surat ini sudah tidak tersedia untuk dikembalikan atau statusnya telah berubah.',
                ];
            }

            $isPemeriksa = false;
            $activeReviewerRow = null;

            if ($surat->status_surat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $hasChainRows = SuratKeluarPemeriksa::query()
                        ->where('surat_keluar_id', $surat->id_surat_keluar)
                        ->exists();

                    if ($hasChainRows) {
                        $activeReviewerQuery = SuratKeluarPemeriksa::query()
                            ->where('surat_keluar_id', $surat->id_surat_keluar);

                        $activeReviewerRow = null;
                        if ($currentAssignmentId > 0) {
                            $activeReviewerRow = (clone $activeReviewerQuery)
                                ->where('assignment_id', $currentAssignmentId)
                                ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                                ->first();
                        }

                        if (! $activeReviewerRow) {
                            $legacyCandidate = (clone $activeReviewerQuery)
                                ->whereNull('assignment_id')
                                ->where('karyawan_id', $userId)
                                ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                                ->orderBy('urutan')
                                ->first();

                            if ($legacyCandidate && \App\Services\SuratKeluar\SignerAccessService::canReviewFallback($legacyCandidate->assignment_id, (int) $legacyCandidate->karyawan_id, $userId)) {
                                $activeReviewerRow = $legacyCandidate;
                            }
                        }

                        if (! $activeReviewerRow) {
                            abort(403, 'Anda tidak memiliki akses untuk mengembalikan surat ini.');
                        }

                        if ($activeReviewerRow->status_pemeriksa !== SuratKeluarPemeriksa::STATUS_PENDING) {
                            return [
                                'type' => 'stale',
                                'message' => 'Surat ini sudah tidak tersedia untuk dikembalikan atau statusnya telah berubah.',
                            ];
                        }

                        $hasIncompletePreviousReviewer = SuratKeluarPemeriksa::query()
                            ->where('surat_keluar_id', $surat->id_surat_keluar)
                            ->where('urutan', '<', $activeReviewerRow->urutan)
                            ->where('status_pemeriksa', '<>', SuratKeluarPemeriksa::STATUS_APPROVED)
                            ->exists();

                        if ($hasIncompletePreviousReviewer) {
                            return [
                                'type' => 'stale',
                                'message' => 'Surat ini sudah tidak tersedia untuk dikembalikan atau statusnya telah berubah.',
                            ];
                        }

                        $isPemeriksa = true;
                    } else {
                        $isPemeriksa = (int) $surat->pemeriksa_id === (int) $userId;
                    }
                } else {
                    $isPemeriksa = (int) $surat->pemeriksa_id === (int) $userId;
                }
            }

            $targetSignerAssignmentId = (int) ($surat->penandatangan_assignment_id ?? 0);
            $isCurrentActive = $currentAssignmentId > 0 && JabatanAssignment::whereKey($currentAssignmentId)
                ->where('karyawan_id', $userId)
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->exists();

            $isPenandatangan = in_array($surat->status_surat, [
                SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                SuratKeluar::STATUS_MENUNGGU_TTD,
            ], true) && SignerAccessService::canSign(
                $targetSignerAssignmentId,
                $currentAssignmentId,
                $isCurrentActive,
                (int) $surat->penandatangan_id,
                (int) $userId
            );

            if (! $isPemeriksa && ! $isPenandatangan) {
                abort(403, 'Anda tidak memiliki akses untuk mengembalikan surat ini.');
            }

            $payload = [
                'status_surat' => SuratKeluar::STATUS_REVISI,
            ];

            $cleanCatatan = MemoHtmlSanitizer::cleanPlainText((string) $request->input('catatan'));

            if (Schema::hasColumn('tb_surat_keluar', 'catatan_pemeriksa')) {
                $payload['catatan_pemeriksa'] = $cleanCatatan;
            }

            $surat->update($payload);

            // Reset seluruh pemeriksa ke status pending (belum selesai periksa) baik dikembalikan oleh pemeriksa maupun penandatangan
            if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->update([
                        'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_PENDING,
                        'catatan_pemeriksa' => null,
                        'tanggal_keputusan' => null,
                        'updated_at' => now(),
                    ]);
            }

            SuratKeluarCatatan::create([
                'surat_keluar_id' => $surat->id_surat_keluar,
                'user_id' => $userId,
                'catatan' => $cleanCatatan,
                'jenis' => 'revisi',
                'visibility' => 'approval',
            ]);

            rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                userId: (int) $surat->pembuat_id,
                title: 'Notifikasi Surat Keluar',
                message: 'Surat Keluar dikembalikan untuk direvisi.',
                url: route('kotakproses.suratkeluar.revisi')
            )), report: static fn (\Throwable $e) => report($e));

            return [
                'type' => 'success',
                'message' => 'Surat dikembalikan ke Pembuat untuk revisi.',
            ];
        });

        return redirect()
            ->route('kotakproses.suratkeluar.status')
            ->with($result['type'] === 'stale' ? 'warning' : 'success', $result['message']);
    }

    public function uploadSigned(Request $request, int $id): RedirectResponse
    {
        $request->validate(
            SuratKeluarLampiranUpload::singleFileRules('file_signed', true),
            SuratKeluarLampiranUpload::messages('file_signed')
        );

        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $canAccess = $this->isSuperAdmin($user)
            || (int) ($surat->pembuat_id ?? 0) === $userId
            || (int) ($surat->pemeriksa_id ?? 0) === $userId
            || (int) ($surat->penandatangan_id ?? 0) === $userId;

        abort_unless($canAccess, 403);

        $isExternal = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

        if (! in_array($surat->status_surat, [SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, SuratKeluar::STATUS_SELESAI], true) || ! $isExternal) {
            abort(403, 'Surat tidak memenuhi syarat untuk unggah TTD asli.');
        }

        if (empty($surat->nomor_surat)) {
            abort(422, 'Nomor surat belum tersedia.');
        }

        /** @var UploadedFile $file */
        $file = $request->file('file_signed');

        $surat->loadMissing('kodeArsip');
        $targetDirectory = StoragePathService::targetSuratKeluarWetSignatureDirectoryForSurat($surat);
        $originalName = $file->getClientOriginalName();
        $fileSize = (int) $file->getSize();
        $extension = (string) $file->getClientOriginalExtension();
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeBaseName = Str::slug($baseName, '-') ?: 'ttd-basah';
        $safeExtension = strtolower($extension);
        $storedFilename = $safeBaseName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6));

        if ($safeExtension !== '') {
            $storedFilename .= '.'.$safeExtension;
        }

        $storedPath = Storage::disk('public')->putFileAs($targetDirectory, $file, $storedFilename);

        if (! $storedPath) {
            return back()->with('error', 'File TTD basah gagal diunggah.');
        }

        // Upload TTD basah hanya menjadi arsip lampiran; status selesai tetap mengikuti approval QR penandatangan.
        $surat->lampiranFile()->create([
            'nama_file' => $originalName,
            'path_file' => $storedPath,
            'tipe_file' => $extension,
            'ukuran_file' => $fileSize,
            'uploaded_by' => $userId,
        ]);

        return back()->with('success', 'File TTD basah berhasil diunggah ke lampiran surat.');
    }

    public function previewSigned(int $id)
    {
        $user = Auth::user();

        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);
        $canAccess = $this->isSuperAdmin($user)
            || $workflowAccess['can_view_detail'];

        abort_unless($canAccess, 403);

        $isExternal = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

        if (! in_array($surat->status_surat, [SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, SuratKeluar::STATUS_SELESAI], true) || ! $isExternal) {
            abort(403, 'Surat tidak memenuhi syarat untuk melihat file TTD asli.');
        }

        $signedPreviewPath = $this->resolveWetSignedPreviewRelativePath($surat);

        if ($signedPreviewPath === null) {
            return response()->view('kotakproses.suratkeluar.preview-signed-missing', [
                'surat' => $surat,
                'message' => 'File arsip TTD basah belum tersedia.',
            ]);
        }

        $absolutePath = StoragePathService::resolveExistingAbsolutePath($signedPreviewPath);

        if ($absolutePath === null) {
            return response()->view('kotakproses.suratkeluar.preview-signed-missing', [
                'surat' => $surat,
                'message' => 'File arsip TTD basah tidak ditemukan. Silakan upload ulang file arsip.',
            ]);
        }

        return response()->file($absolutePath, [
            'Content-Disposition' => 'inline; filename="'.addslashes(basename($absolutePath)).'"',
        ]);
    }

    public function uploadSignedForm(int $id): View
    {
        $user = Auth::user();

        $surat = SuratKeluar::with([
            'pembuat.jabatan',
            'penandatangan.jabatan',
            'lampiranFile',
        ])
            ->where('id_surat_keluar', $id)
            ->firstOrFail();

        $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);
        $canAccess = $this->isSuperAdmin($user)
            || $workflowAccess['can_view_detail'];

        abort_unless($canAccess, 403);

        $isExternal = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

        if (! in_array($surat->status_surat, [SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, SuratKeluar::STATUS_SELESAI], true) || ! $isExternal) {
            abort(403, 'Surat tidak memenuhi syarat untuk unggah TTD asli.');
        }

        $signedPreviewPath = $this->resolveWetSignedPreviewRelativePath($surat);
        $signedFileExists = $signedPreviewPath !== null
            && StoragePathService::resolveExistingAbsolutePath($signedPreviewPath) !== null;

        $signedFileState = $signedPreviewPath === null ? 'empty' : 'missing';

        $signedFileMessage = $signedFileState === 'empty'
            ? 'File arsip TTD basah belum tersedia.'
            : 'File arsip TTD basah tidak ditemukan. Silakan upload ulang file PDF.';

        $signedFilePreviewUrl = $signedFileExists
            ? route('suratkeluar.signed.preview', $surat->id_surat_keluar)
            : null;

        return view('kotakproses.suratkeluar.upload-signed', compact(
            'surat',
            'signedFileState',
            'signedFileExists',
            'signedFileMessage',
            'signedFilePreviewUrl'
        ));
    }

    private function isSuperAdmin(Karyawan $user): bool
    {
        static $hasTable = null;
        if ($hasTable === null) {
            $hasTable = Schema::hasTable('tb_level');
        }

        if (! $hasTable) {
            return false;
        }

        return $user->isSuperAdmin();
    }

    private function suratKeluarPenandatanganCandidates($activeCandidates = null)
    {
        $candidates = $activeCandidates ?? $this->suratKeluarActiveAssignmentCandidates();

        return $candidates
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligiblePenandatanganAssignment($row))
            ->values();
    }

    private function suratKeluarInternalCandidates()
    {
        return $this->suratKeluarActiveAssignmentCandidates();
    }

    private function suratKeluarActiveAssignmentCandidates()
    {
        return \Illuminate\Support\Facades\Cache::remember('sk_active_assignment_candidates_v1', 60, function () {
            return JabatanAssignment::query()
                ->with([
                    'assignmentType',
                    'jabatan.kodeJabatan',
                    'jabatan.direktorat',
                    'karyawan.level',
                ])
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereHas('karyawan', function ($query): void {
                    $query->where('status_id', 1);
                })
                ->whereHas('jabatan', function ($query) {
                    $query
                        ->where('status_id', 1)
                        ->where('nama_jabatan', '!=', 'Non aktif')
                        ->whereRaw("LOWER(REPLACE(nama_jabatan, ' ', '')) != ?", ['superadmin']);
                })
                ->get()
                ->reject(fn (JabatanAssignment $row): bool => $row->karyawan ? $this->isSuperAdmin($row->karyawan) : true)
                ->sortBy(function (JabatanAssignment $row): array {
                    $namaJabatan = trim((string) ($row->jabatan?->nama_jabatan ?? ''));
                    $namaKaryawan = trim((string) ($row->karyawan?->nama_karyawan ?? ''));

                    return [
                        ...\App\Support\JabatanOrder::sortKey($namaJabatan, $namaKaryawan),
                        strtolower($namaJabatan),
                        strtolower($namaKaryawan),
                        (int) ($row->id ?? 0),
                    ];
                })
                ->values();
        });
    }

    private function isEligiblePenandatanganSuratKeluar(Karyawan $karyawan): bool
    {
        if ((int) ($karyawan->status_id ?? 0) !== 1) {
            return false;
        }

        if ($this->isSuperAdmin($karyawan)) {
            return false;
        }

        $jabatan = $karyawan->jabatan;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return false;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        $kodeJabatan = $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        return $kodeJabatan !== null;
    }

    private function isEligiblePenandatanganAssignment(JabatanAssignment $assignment): bool
    {
        $karyawan = $assignment->karyawan;

        if (! $karyawan instanceof Karyawan || (int) ($karyawan->status_id ?? 0) !== 1) {
            return false;
        }

        if ($this->isSuperAdmin($karyawan)) {
            return false;
        }

        $jabatan = $assignment->jabatan;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return false;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        return $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan)) !== null;
    }

    public function edit(int $id): View
    {
        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();

        $this->ensureCreatorMayEditSuratKeluar($surat);

        abort_unless(
            in_array($surat->status_surat, self::EDITABLE_SURAT_STATUSES, true),
            404
        );

        $user = Auth::user();
        $kodeNaskah = KodeNaskah::where('kode_naskah', 'SKL')->firstOrFail();
        $kodeArsip = KodeArsip::where('status_id', 1)->orderBy('kode_arsip')->get();
        $karyawan = $this->suratKeluarInternalCandidates();
        $penandatanganKaryawanList = $this->suratKeluarPenandatanganCandidates();
        $tembusanKaryawanList = $this->suratKeluarInternalCandidates();
        $activeAssignment = $user instanceof Karyawan
            ? $this->currentActiveAssignment($user)
            : null;
        $kuotaSuratKeluar = $activeAssignment instanceof JabatanAssignment
            ? (int) (KuotaSuratKeluar::query()
                ->where('jabatan_id', (int) $activeAssignment->jabatan_id)
                ->value('kuota') ?? 0)
            : 0;

        return view('rekam.suratkeluar.create', compact(
            'user',
            'kuotaSuratKeluar',
            'kodeNaskah',
            'kodeArsip',
            'karyawan',
            'penandatanganKaryawanList',
            'tembusanKaryawanList',
            'surat'
        ));
    }

    public function update(UpdateSuratKeluarRequest $request, int $id)
    {
        $startedAt = microtime(true);
        $validateCompletedAt = microtime(true);
        $sanitizeCompletedAt = $validateCompletedAt;
        $dbSaveMs = 0.0;
        $relationSyncMs = 0.0;
        $attachmentMs = 0.0;
        $redirectPrepareMs = 0.0;

        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
        $wasRevisi = $surat->status_surat === SuratKeluar::STATUS_REVISI;

        $this->ensureCreatorMayEditSuratKeluar($surat);

        abort_unless(
            in_array($surat->status_surat, self::EDITABLE_SURAT_STATUSES, true),
            404
        );

        $statusSurat = $request->input('tombolsubmit') === 'kirim'
            ? SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            : (in_array($surat->status_surat, [
                SuratKeluar::STATUS_REVISI,
                SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                SuratKeluar::STATUS_MENUNGGU_TTD,
            ], true)
                ? $surat->status_surat
                : SuratKeluar::STATUS_DRAFT);
        $selectedPemeriksaIds = $this->resolveSelectedPemeriksaIds(
            $request->input('pemeriksa_ids_ordered', []),
            $request->input('pemeriksa_ids', []),
            $request->input('pemeriksa_id')
        );
        $selectedPemeriksaAssignmentIds = $selectedPemeriksaIds;
        $selectedPemeriksaAssignments = $this->activeAssignmentsInInputOrder($selectedPemeriksaAssignmentIds->all());
        $selectedPemeriksaKaryawanIds = $selectedPemeriksaAssignments
            ->pluck('karyawan_id')
            ->map(static fn ($id): int => (int) $id)
            ->values();
        $surat->loadMissing('pembuat.jabatan');

        if ($selectedPemeriksaAssignmentIds->isEmpty()) {
            return back()
                ->withErrors(['pemeriksa_ids' => 'Pilih minimal satu pemeriksa.'])
                ->withInput();
        }

        $validateCompletedAt = microtime(true);
        $sanitizedIsiSurat = $this->normalizeSubmittedIsiSurat($request->input('isi_surat', ''));
        $sanitizeCompletedAt = microtime(true);
        $wasBackdate = $this->isBackdatedSuratKeluar($surat);
        $willBackdate = $wasBackdate
            ? true
            : ($request->has('tanggal_otomatis') && (string) $request->input('tanggal_otomatis') === 'tidak');
        $backdatePelaku = Auth::user();
        $backdateQuotaJabatanId = null;

        if ($willBackdate && ! Schema::hasColumn('tb_surat_keluar', 'is_backdate')) {
            throw ValidationException::withMessages([
                'tanggal_surat' => 'Kolom backdate Surat Keluar belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
        }

        if ($willBackdate && ! $wasBackdate) {
            if (! $backdatePelaku instanceof Karyawan) {
                throw ValidationException::withMessages([
                    'tanggal_surat' => 'Pengguna tidak valid untuk memakai kuota backdate.',
                ]);
            }

            $backdateQuotaJabatanId = $this->backdateQuotaJabatanId($backdatePelaku->loadMissing('currentAssignment'));
        }

        DB::transaction(function () use ($request, $surat, $statusSurat, $selectedPemeriksaAssignmentIds, $selectedPemeriksaKaryawanIds, $sanitizedIsiSurat, $wasBackdate, $willBackdate, $backdatePelaku, $backdateQuotaJabatanId, &$dbSaveMs, &$relationSyncMs, &$attachmentMs) {
            $formatSurat = $this->normalizeFormatSurat($request->input('format_surat'));
            $formatSurat = $formatSurat ?? $surat->format_surat ?? 'internal';
            $penandatanganAssignmentId = (int) $request->input('penandatangan_id');
            $penandatanganAssignment = $this->activeAssignment($penandatanganAssignmentId);
            $penandatanganId = (int) $penandatanganAssignment->karyawan_id;
            $kodeJabatanPenandatangan = $this->resolveKodeJabatanPenandatangan(
                $penandatanganAssignmentId,
                $request->input('kode_jabatan_penandatangan')
            );

            $selectedKepadaInternal = collect($request->input('kepada_internal', []))
                ->map(static fn ($value): string => trim((string) $value))
                ->filter()
                ->unique()
                ->values();

            $hasAllEmployeeShs = $selectedKepadaInternal->contains(self::INTERNAL_ALL_EMPLOYEE_SHS);

            $tujuanInternalAssignmentIds = $selectedKepadaInternal
                ->reject(static fn (string $value): bool => $value === self::INTERNAL_ALL_EMPLOYEE_SHS)
                ->map(static fn ($id) => (int) $id)
                ->filter(static fn (int $id) => $id > 0)
                ->unique()
                ->values();

            $tujuanInternalAssignments = $this->activeAssignmentsInInputOrder($tujuanInternalAssignmentIds->all());
            if ($formatSurat !== 'external') {
                $tujuanInternalAssignments = $tujuanInternalAssignments->sortBy(function ($assignment): array {
                    return \App\Support\JabatanOrder::sortKey(
                        $assignment->displayJabatanLabel(),
                        $assignment->karyawan?->nama_karyawan
                    );
                })->values();
                $tujuanInternalAssignmentIds = $tujuanInternalAssignments->pluck('id')->values();
            }
            $tujuanInternalKaryawans = $this->karyawansFromAssignments($tujuanInternalAssignments);

            $tujuanInternalCustomItems = $this->splitTextareaLines($request->input('kepada_internal_custom'));
            $tujuanEksternalItems = $this->splitLines($request->input('tujuan_surat') ?? $request->input('kepada_custom'));
            $tembusanInternalCustomItems = $this->splitTextareaLines($request->input('tembusan_internal_custom'));
            $tujuanManualItems = $formatSurat === 'external'
                ? $tujuanEksternalItems
                : $this->uniqueTextItems(array_merge(
                    $hasAllEmployeeShs ? [self::INTERNAL_ALL_EMPLOYEE_SHS_LABEL] : [],
                    $tujuanInternalCustomItems
                ));
            $tujuanInternalLabels = $this->uniqueTextItems(array_merge(
                $hasAllEmployeeShs ? [self::INTERNAL_ALL_EMPLOYEE_SHS_LABEL] : [],
                $tujuanInternalKaryawans->pluck('nama_karyawan')->all(),
                $tujuanInternalCustomItems
            ));
            $tujuanSurat = $formatSurat === 'external'
                ? $this->buildJoinedValue(array_merge($tujuanInternalKaryawans->pluck('nama_karyawan')->all(), $tujuanEksternalItems))
                : $this->buildMultilineValue($tujuanInternalLabels);

            $hasExistingOfficialNumber = filled($surat->nomor_surat) && $surat->nomor_surat !== 'DRAFT';

            $dbStartedAt = microtime(true);
            $payload = [
                'perihal' => $request->string('perihal'),
                'lampiran' => $request->string('lampiran')->toString(),
                'tanggal_surat' => $hasExistingOfficialNumber && $surat->tanggal_surat
                    ? $surat->tanggal_surat->toDateString()
                    : $request->date('tanggal_surat')->toDateString(),
                'kodenaskah_id' => (int) $request->input('kodenaskah_id', $surat->kodenaskah_id),
                'kodearsip_id' => (int) $request->input('kodearsip_id'),
                'sifat_surat' => $request->string('sifat_surat'),
                'tujuan_surat' => $tujuanSurat,
                'lokasi' => $request->input('lokasi'),
                'format_surat' => $formatSurat,
                'alamat_tujuan' => $request->input('alamat_tujuan'),
                'nama_tempat_tujuan' => $request->input('nama_tempat_tujuan'),
                'kota_tujuan' => $request->input('kota_tujuan'),
                'kode_jabatan_penandatangan' => $kodeJabatanPenandatangan,
                'penandatangan_lain_id' => $request->input('penandatangan_lain_id'),
                'isi_surat' => $sanitizedIsiSurat,
                'nomor_urut' => $hasExistingOfficialNumber ? $surat->nomor_urut : null,
                'pemeriksa_id' => $selectedPemeriksaKaryawanIds->first(),
                'penandatangan_id' => $penandatanganId,
                'status_surat' => $statusSurat,
            ];

            if ($hasExistingOfficialNumber) {
                $payload['nomor_surat'] = $surat->nomor_surat;
            }

            if (Schema::hasColumn('tb_surat_keluar', 'pemeriksa_ids')) {
                $payload['pemeriksa_ids'] = $selectedPemeriksaKaryawanIds->all();
            }

            if (Schema::hasColumn('tb_surat_keluar', 'is_backdate')) {
                $payload['is_backdate'] = $willBackdate;
            }

            if ($willBackdate) {
                SuratKeluar::withoutTimestamps(function () use ($surat, $payload): void {
                    $surat->update($payload);
                });

                $backdatedCreatedAt = SuratMasukOfficialDate::resolveCreatedAtForPersistedDate($payload['tanggal_surat']);
                $surat->forceFill([
                    'created_at' => $backdatedCreatedAt,
                    'updated_at' => $backdatedCreatedAt,
                ])->saveQuietly();
            } else {
                $surat->update($payload);
            }

            if ($willBackdate && ! $wasBackdate && $backdatePelaku instanceof Karyawan) {
                $this->consumeSuratKeluarBackdateQuota(
                    (int) $backdateQuotaJabatanId,
                    $backdatePelaku,
                    $surat
                );
            }

            $dbSaveMs += (microtime(true) - $dbStartedAt) * 1000;

            if ($request->hasFile('surat_final_file')) {
                $attachmentStartedAt = microtime(true);
                $file = $request->file('surat_final_file');
                if ($file && $file->isValid()) {
                    $storedPath = $file->storeAs(
                        StoragePathService::targetSuratKeluarFinalDirectory($surat->id_surat_keluar),
                        $file->getClientOriginalName(),
                        'public'
                    );

                    FileSurat::create([
                        'surat_keluar_id' => $surat->id_surat_keluar,
                        'jenis_file' => 'final_upload',
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $storedPath,
                        'mime_type' => $file->getClientMimeType(),
                        'ukuran_file' => (int) $file->getSize(),
                        'created_by' => Auth::user()->id_karyawan,
                    ]);
                }
                $attachmentMs += (microtime(true) - $attachmentStartedAt) * 1000;
            }

            if ($request->hasFile('lampiran_file')) {
                $attachmentStartedAt = microtime(true);
                $this->storeLampiranUploads(
                    $surat,
                    $request->file('lampiran_file', []),
                    (int) Auth::user()->id_karyawan
                );
                $attachmentMs += (microtime(true) - $attachmentStartedAt) * 1000;
            }

            $relationSyncStartedAt = microtime(true);
            $tembusanAssignmentIds = collect($request->input('tembusan_ids', []))
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->unique()
                ->values();
            $this->syncPenerimaRows($surat, $tujuanInternalAssignments, $tujuanManualItems);
            $this->syncTembusan(
                $surat,
                $tembusanAssignmentIds->all()
            );

            if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                $this->syncSuratKeluarPemeriksaRelations($surat, $selectedPemeriksaAssignmentIds->all());
            }

            $this->enterpriseProducer->syncDraftFoundation(
                $surat,
                $surat->pembuat ?? Auth::user(),
                $selectedPemeriksaAssignmentIds->all(),
                $penandatanganAssignmentId,
                $tujuanInternalAssignmentIds->all(),
                $tujuanManualItems,
                $tembusanAssignmentIds->all(),
                array_merge(
                    $tembusanInternalCustomItems,
                    $this->splitLines($request->input('tembusan_eksternal'))
                )
            );
            $relationSyncMs += (microtime(true) - $relationSyncStartedAt) * 1000;
        });

        if ($statusSurat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
            rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                userId: (int) $surat->pemeriksa_id,
                title: 'Notifikasi Surat Keluar',
                message: 'Surat Keluar menunggu persetujuan Anda.',
                url: route('kotakproses.suratkeluar.persetujuan')
            )), report: static fn (\Throwable $e) => report($e));

            $redirectRoute = $wasRevisi

                ? 'kotakproses.suratkeluar.status'
                : 'kotakproses.suratkeluar.persetujuan';

            $redirectStartedAt = microtime(true);
            $response = redirect()
                ->route($redirectRoute)
                ->with('success', 'Surat Keluar berhasil dikirim.');
            $redirectPrepareMs = (microtime(true) - $redirectStartedAt) * 1000;

            Log::info('surat_keluar.detail_update_timing', [
                'surat_keluar_id' => (int) $surat->id_surat_keluar,
                'status' => 'success',
                'submit_action' => 'kirim',
                'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
                'sanitize_ms' => round(($sanitizeCompletedAt - $validateCompletedAt) * 1000, 2),
                'db_save_ms' => round($dbSaveMs, 2),
                'relation_sync_ms' => round($relationSyncMs, 2),
                'attachment_ms' => round($attachmentMs, 2),
                'redirect_prepare_ms' => round($redirectPrepareMs, 2),
                'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ]);

            return $response;
        }

        $redirectStartedAt = microtime(true);
        $response = redirect()
            ->route('kotakproses.suratkeluar.show', $surat->id_surat_keluar)
            ->with('success', 'Draft Surat Keluar berhasil diperbarui.');
        $redirectPrepareMs = (microtime(true) - $redirectStartedAt) * 1000;

        Log::info('surat_keluar.detail_update_timing', [
            'surat_keluar_id' => (int) $surat->id_surat_keluar,
            'status' => 'success',
            'submit_action' => 'draft',
            'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
            'sanitize_ms' => round(($sanitizeCompletedAt - $validateCompletedAt) * 1000, 2),
            'db_save_ms' => round($dbSaveMs, 2),
            'relation_sync_ms' => round($relationSyncMs, 2),
            'attachment_ms' => round($attachmentMs, 2),
            'redirect_prepare_ms' => round($redirectPrepareMs, 2),
            'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return $response;
    }

    public function kirim(SendSuratKeluarRequest $request, int $id)
    {
        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
        $surat = SuratKeluar::where('id_surat_keluar', $id)
            ->whereIn('pembuat_id', $allowedCreatorIds)
            ->firstOrFail();

        if (! in_array($surat->status_surat, [
            SuratKeluar::STATUS_DRAFT,
            SuratKeluar::STATUS_REVISI,
        ], true)) {
            return redirect()
                ->route('kotakproses.suratkeluar.status')
                ->with('info', 'Surat sudah dikirim atau sedang diproses.');
        }

        $request->validateWithSurat($surat);

        if (! GenerateNomorSurat::isValidKodeJabatan($surat->kode_jabatan_penandatangan)) {
            return redirect()
                ->route('kotakproses.suratkeluar.show', $surat->id_surat_keluar)
                ->with('warning', 'Surat belum dapat dikirim karena Kode Jabatan Penandatangan belum tersedia. Silakan pilih penandatangan yang memiliki kode jabatan atau lengkapi master kode jabatan terlebih dahulu.')
                ->withInput();
        }

        $wasRevisi = $surat->status_surat === SuratKeluar::STATUS_REVISI;

        DB::transaction(function () use ($surat) {
            $surat->update([
                'status_surat' => SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
            ]);

            if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->update([
                        'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_PENDING,
                        'tanggal_keputusan' => null,
                    ]);
            }
        });

        $firstReviewerId = (int) $surat->pemeriksa_id;

        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            $firstReviewerId = (int) (SuratKeluarPemeriksa::query()
                ->where('surat_keluar_id', $surat->id_surat_keluar)
                ->orderBy('urutan')
                ->value('karyawan_id') ?? $firstReviewerId);
        }

        rescue(static fn () => event(new SuratKeluarNotificationUpdated(
            userId: $firstReviewerId,
            title: 'Notifikasi Surat Keluar',
            message: 'Surat Keluar menunggu persetujuan Anda.',
            url: route('kotakproses.suratkeluar.persetujuan')
        )), report: static fn (\Throwable $e) => report($e));

        return redirect()
            ->route('kotakproses.suratkeluar.status')
            ->with('success', 'Surat Keluar berhasil dikirim.');
    }

    public function batalkan(Request $request, int $id, SuratKeluarCancellationPolicy $cancellationPolicy): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($id, $validated, $cancellationPolicy): void {
            $surat = SuratKeluar::with('pemeriksaRelasi')
                ->where('id_surat_keluar', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($surat->status_surat, [
                SuratKeluar::STATUS_SELESAI,
                SuratKeluar::STATUS_FINAL_DIBATALKAN,
                SuratKeluar::STATUS_DIBATALKAN,
                'batal',
                'dibatalkan',
            ], true)) {
                abort(422, 'Surat sudah tidak dapat dibatalkan melalui jalur pemeriksaan.');
            }

            if (! $cancellationPolicy->canCancel($surat, Auth::user())) {
                abort(403, 'Anda tidak memiliki akses untuk membatalkan surat ini.');
            }

            $payload = [
                'status_surat' => SuratKeluar::STATUS_DIBATALKAN,
                'alasan_batal' => MemoHtmlSanitizer::cleanPlainText((string) $validated['alasan']),
            ];

            if (Schema::hasColumn($surat->getTable(), 'dibatalkan_oleh')) {
                $payload['dibatalkan_oleh'] = (int) Auth::user()->id_karyawan;
            }

            if (Schema::hasColumn($surat->getTable(), 'dibatalkan_pada')) {
                $payload['dibatalkan_pada'] = now();
            }

            $surat->update($payload);
        });

        return redirect()
            ->back()
            ->with('success', 'Surat Keluar berhasil dibatalkan.');
    }

    public function batalkanFinal(Request $request, int $id, FinalDocumentCancellationService $finalCancellationService): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $surat = SuratKeluar::with(['pembatalFinal', 'pembuat', 'penandatangan'])
            ->where('id_surat_keluar', $id)
            ->firstOrFail();

        $cancelled = $finalCancellationService->cancelSuratKeluar(
            $surat,
            Auth::user(),
            trim((string) $validated['alasan_pembatalan'])
        );

        $actorName = (string) (Auth::user()->nama_karyawan ?? 'Pengguna');
        $reason = trim((string) $validated['alasan_pembatalan']);
        $audienceIds = collect([(int) $cancelled->pembuat_id, (int) $cancelled->penandatangan_id])
            ->filter(static fn (int $userId): bool => $userId > 0)
            ->unique()
            ->values();

        foreach ($audienceIds as $targetUserId) {
            rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                userId: $targetUserId,
                title: 'Dokumen Surat Keluar DIBATALKAN',
                message: 'Dokumen final dibatalkan oleh '.$actorName.'. Alasan: '.$reason,
                url: route('kotakproses.suratkeluar.show', $cancelled->id_surat_keluar)
            )), report: static fn (\Throwable $e) => report($e));
        }

        return redirect()
            ->route('kotakproses.suratkeluar.show', $cancelled->id_surat_keluar)
            ->with('success', 'Dokumen final Surat Keluar berhasil dibatalkan.');
    }

    public function finalisasi(): View
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedMonitoringAssignmentIdsForSecretary($user);

        $list = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
        ])
            ->whereIn('status_surat', [
                SuratKeluar::STATUS_MENUNGGU_TTD,
                SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
                SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
            ])
            ->where(function ($query) use ($allowedActorIds, $allowedAssignmentIds) {
                if (Schema::hasColumn('tb_surat_keluar', 'penandatangan_assignment_id')) {
                    $query->whereIn('penandatangan_assignment_id', $allowedAssignmentIds)
                        ->orWhereIn('penandatangan_id', $allowedActorIds);

                    return;
                }

                $query->whereIn('penandatangan_id', $allowedActorIds);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('kotakproses.suratkeluar.finalisasi', compact('list'));
    }

    public function approvePenandatangan(int $id): RedirectResponse
    {
        $userId = Auth::user()->id_karyawan;
        $currentAssignmentId = (int) (Auth::user()->current_assignment_id ?? 0);
        $warningMessage = null;
        try {
            $warningMessage = DB::transaction(function () use ($id, $userId, $currentAssignmentId) {
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($surat->status_surat, [SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN, SuratKeluar::STATUS_MENUNGGU_TTD], true)) {
                    return 'Naskah ditarik kembali ke tahap pemeriksaan karena terdapat perubahan oleh Konseptor. Dokumen sedang diperbarui.';
                }

                $targetAssignmentId = (int) ($surat->penandatangan_assignment_id ?? 0);
                $isCurrentActive = $currentAssignmentId > 0 && JabatanAssignment::whereKey($currentAssignmentId)
                    ->where('karyawan_id', $userId)
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->exists();

                $isSigner = SignerAccessService::canSign(
                    $targetAssignmentId,
                    $currentAssignmentId,
                    $isCurrentActive,
                    (int) $surat->penandatangan_id,
                    (int) $userId
                );

                if (! $isSigner) {
                    abort(403, 'Anda tidak memiliki akses untuk menandatangani surat ini.');
                }

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $hasUnapprovedReviewer = SuratKeluarPemeriksa::query()
                        ->where('surat_keluar_id', $surat->id_surat_keluar)
                        ->where('status_pemeriksa', '<>', SuratKeluarPemeriksa::STATUS_APPROVED)
                        ->exists();

                    if ($hasUnapprovedReviewer) {
                        if ($surat->status_surat !== SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
                            $surat->update(['status_surat' => SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN]);
                        }

                        return 'Naskah ditarik kembali ke tahap pemeriksaan karena terdapat perubahan oleh Konseptor. Dokumen sedang diperbarui.';
                    }
                }

                if (blank($surat->kodenaskah_id)) {
                    throw new RuntimeException('Kode naskah surat belum dipilih.');
                }

                if (blank($surat->kodearsip_id)) {
                    throw new RuntimeException('Kode arsip surat belum dipilih.');
                }

                if (blank($surat->penandatangan_id) || blank($surat->penandatangan)) {
                    throw new RuntimeException('Penandatangan surat belum valid.');
                }

                $penandatanganJabatanId = $surat->penandatangan->jabatan_id ?? null;

                if (blank($penandatanganJabatanId)) {
                    throw new RuntimeException('Jabatan penandatangan belum tersedia.');
                }

                if (! KodeNaskah::query()->whereKey($surat->kodenaskah_id)->exists()) {
                    throw new RuntimeException('Master kode naskah tidak ditemukan.');
                }

                if (! KodeArsip::query()->whereKey($surat->kodearsip_id)->exists()) {
                    throw new RuntimeException('Master kode arsip tidak ditemukan.');
                }

                if (! GenerateNomorSurat::isValidKodeJabatan($surat->kode_jabatan_penandatangan)) {
                    return 'Nomor surat tidak dapat diterbitkan karena kode jabatan penandatangan belum tersedia. Silakan lengkapi master kode jabatan terlebih dahulu.';
                }

                $nextStatus = SuratKeluar::STATUS_SELESAI;
                $tanggalSuratEksisting = $surat->tanggal_surat?->toDateString();
                $isBackdatedSurat = $this->isBackdatedSuratKeluar($surat);
                $finalTanggalSurat = $isBackdatedSurat
                    ? ($tanggalSuratEksisting ?? now()->toDateString())
                    : now()->toDateString();

                // Jika surat eksternal non-QR sudah memiliki nomor dan tanggal resmi dari pemeriksa terakhir:
                if ($surat->isExternalFormat() && filled($surat->nomor_surat) && $surat->nomor_surat !== 'DRAFT') {
                    $finalizePayload = [
                        'status_surat' => $nextStatus,
                    ];

                    $this->updateSuratForFinalization($surat, $finalizePayload, $isBackdatedSurat);
                } elseif (empty($surat->nomor_surat) || $surat->nomor_surat === 'DRAFT') {
                    $this->finalizeSuratWithUniqueNomor(
                        $surat,
                        $nextStatus,
                        $finalTanggalSurat,
                        $isBackdatedSurat
                    );
                } else {
                    $nomorUrutFinal = filled($surat->nomor_urut)
                        ? (int) $surat->nomor_urut
                        : GenerateNomorSurat::extractNomorUrut((string) $surat->nomor_surat);

                    if ($nomorUrutFinal === null) {
                        throw new RuntimeException('Nomor urut surat tidak dapat dibaca untuk finalisasi tanggal resmi.');
                    }

                    $this->finalizeSuratWithUniqueNomor(
                        $surat,
                        $nextStatus,
                        $finalTanggalSurat,
                        $isBackdatedSurat,
                        $nomorUrutFinal
                    );
                }

                if ($surat->status_surat === SuratKeluar::STATUS_SELESAI) {
                    $suratIdForQr = (int) $surat->id_surat_keluar;
                    $finalQrService = $this->finalQrService;
                    dispatch(static function () use ($suratIdForQr, $userId, $finalQrService): void {
                        $suratForQr = SuratKeluar::find($suratIdForQr);
                        if ($suratForQr) {
                            $finalQrService->generate($suratForQr, $userId);
                        }
                    })->afterResponse();
                    $this->syncInternalSuratKeluarToSuratMasuk($surat, $userId);
                }

                return null;
            });
        } catch (\Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }

            if ($e instanceof RuntimeException) {
                return back()->with('error', $e->getMessage());
            }

            report($e);

            return back()->with('error', 'Finalisasi gagal diproses. Data surat belum siap.');
        }

        if ($warningMessage !== null) {
            return redirect()
                ->route('kotakproses.suratkeluar.show', $id)
                ->with('warning', $warningMessage);
        }

        $surat = SuratKeluar::find($id);
        if ($surat) {
            rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                userId: (int) $surat->pembuat_id,
                title: 'Notifikasi Surat Keluar',
                message: 'Surat Keluar telah selesai ditandatangani.',
                url: route('kotakproses.suratkeluar.status', ['stage' => 'selesai'])
            )), report: static fn (\Throwable $e) => report($e));

            try {
                app(ArsipSipadiService::class)->archiveSuratKeluar((int) $surat->id_surat_keluar, (int) $userId);
            } catch (\Throwable $archiveException) {
                Log::error('Auto archive Surat Keluar failed', [
                    'surat_keluar_id' => (int) $surat->id_surat_keluar,
                    'actor_id' => (int) $userId,
                    'format_surat' => (string) ($surat->format_surat ?? ''),
                    'error_message' => $archiveException->getMessage(),
                    'trace' => $archiveException->getTraceAsString(),
                ]);
            }
        }

        return redirect()
            ->route('kotakproses.suratkeluar.status', ['stage' => SuratKeluar::STATUS_SELESAI])
            ->with('success', 'Surat berhasil ditandatangani.');

    }

    public function status(): View|\Illuminate\Http\JsonResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeStage = $this->resolveStatusStageFromRequest(request());

        if (request()->ajax()) {
            return response()->json($this->buildStatusData(request(), $user, $activeStage));
        }

        $formatWorkflowAssignmentJabatan = static function ($karyawan): string {
            $assignment = $karyawan?->currentAssignment ?? $karyawan?->activeAssignment ?? null;

            if ($assignment instanceof \App\Models\JabatanAssignment) {
                return $assignment->displayJabatanLabel();
            }

            return trim((string) ($karyawan?->jabatan?->alias_jabatan
                ?? $karyawan?->jabatan?->nama_jabatan
                ?? '-')) ?: '-';
        };

        $query = $this->statusQuery((int) $user->id_karyawan, $user, $activeStage)
            ->orderByDesc('created_at')
            ->orderByDesc('id_surat_keluar');

        $this->applySuratKeluarStatusFilters($query, request());

        $rows = $query->get()
            ->map(fn (SuratKeluar $row) => $this->formatStatusRow($row, $formatWorkflowAssignmentJabatan))
            ->values()
            ->all();

        return view('kotakproses.suratkeluar.status', [
            'activeStage' => $activeStage,
            'initialRows' => $rows,
            'recordsTotal' => count($rows),
            'recordsFiltered' => count($rows),
            'filterStatus' => trim((string) request()->query('filter_status', '')),
            'filterTanggalDari' => trim((string) request()->query('filter_tanggal_dari', '')),
            'filterTanggalSampai' => trim((string) request()->query('filter_tanggal_sampai', '')),
        ]);
    }

    private function buildStatusData(Request $request, Karyawan $user, ?string $activeStage): array
    {
        $baseQuery = $this->statusQuery((int) $user->id_karyawan, $user, $activeStage);
        $recordsTotal = (clone $baseQuery)->count();

        $query = clone $baseQuery;

        // Filter Status
        $filterStatus = trim((string) $request->input('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_surat', SuratKeluar::STATUS_DRAFT),
                'revisi' => $query->whereIn('status_surat', [SuratKeluar::STATUS_REVISI, 'revisi_konseptor', 'revisi_ttd']),
                'menunggu_persetujuan' => $query->whereIn('status_surat', [SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim']),
                'menunggu_ttd' => $query->whereIn('status_surat', [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN]),
                'selesai' => $query->where('status_surat', SuratKeluar::STATUS_SELESAI),
                'batal' => $query->whereIn('status_surat', [SuratKeluar::STATUS_BATAL, SuratKeluar::STATUS_FINAL_DIBATALKAN]),
                default => $query->where('status_surat', $filterStatus),
            };
        }

        // Filter Tanggal
        $filterPeriod = trim((string) $request->input('filter_period', ''));
        if ($filterPeriod === 'today') {
            $query->whereDate('created_at', now()->toDateString());
        } elseif ($filterPeriod === '7_days') {
            $query->whereBetween('created_at', [now()->subDays(6)->toDateString(), now()->toDateString()]);
        } elseif ($filterPeriod === '30_days') {
            $query->whereBetween('created_at', [now()->subDays(29)->toDateString(), now()->toDateString()]);
        } elseif ($filterPeriod === 'this_month') {
            $query->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month);
        } elseif ($filterPeriod === 'last_month') {
            $lastMonth = now()->subMonth();
            $query->whereYear('created_at', $lastMonth->year)
                ->whereMonth('created_at', $lastMonth->month);
        } elseif ($filterPeriod === 'custom') {
            $start = $request->input('filter_date_start');
            $end = $request->input('filter_date_end');
            if ($start && $end && $start <= $end) {
                $query->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59']);
            } elseif ($start) {
                $query->where('created_at', '>=', $start.' 00:00:00');
            } elseif ($end) {
                $query->where('created_at', '<=', $end.' 23:59:59');
            }
        }

        // Search (Global search input)
        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        if ($searchValue !== '') {
            $query->where(function ($w) use ($searchValue): void {
                $w->where('nomor_surat', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhereHas('pembuat', function ($pw) use ($searchValue): void {
                        $pw->where('nama_karyawan', 'like', "%{$searchValue}%");
                    });
            });
        }

        $recordsFiltered = (clone $query)->count();

        // Order
        $orderColumnIndex = (int) data_get($request->input('order'), '0.column', 0);
        $orderDir = strtolower((string) data_get($request->input('order'), '0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($orderColumnIndex) {
            1 => $query->orderBy('nomor_surat', $orderDir),
            2 => $query->orderBy('perihal', $orderDir),
            4 => $query->orderBy('status_surat', $orderDir),
            default => $query->orderBy('created_at', $orderDir)->orderBy('id_surat_keluar', $orderDir),
        };

        // Pagination
        $start = max(0, (int) $request->input('start', 0));
        $length = max(10, min(100, (int) $request->input('length', 10)));

        $formatWorkflowAssignmentJabatan = static function ($karyawan): string {
            $assignment = $karyawan?->currentAssignment ?? $karyawan?->activeAssignment ?? null;

            if ($assignment instanceof \App\Models\JabatanAssignment) {
                return $assignment->displayJabatanLabel();
            }

            return trim((string) ($karyawan?->jabatan?->alias_jabatan
                ?? $karyawan?->jabatan?->nama_jabatan
                ?? '-')) ?: '-';
        };

        $data = $query->skip($start)->take($length)->get()->map(function (SuratKeluar $row) use ($formatWorkflowAssignmentJabatan) {
            return $this->formatStatusRow($row, $formatWorkflowAssignmentJabatan);
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    private function formatStatusRow(SuratKeluar $row, callable $formatWorkflowAssignmentJabatan): array
    {
        $effectiveStatus = $row->workflowStatus();
        $tanggalTampil = $row->created_at;

        $isCancelled = in_array(strtolower((string) $effectiveStatus), [
            strtolower(SuratKeluar::STATUS_BATAL),
            strtolower(SuratKeluar::STATUS_FINAL_DIBATALKAN),
            'batal',
            'dibatalkan',
        ], true) || in_array(strtolower((string) $row->status_surat), [
            strtolower(SuratKeluar::STATUS_BATAL),
            strtolower(SuratKeluar::STATUS_FINAL_DIBATALKAN),
            'batal',
            'dibatalkan',
        ], true);

        $pemeriksaStatus = match ($effectiveStatus) {
            'menunggu_persetujuan' => 'Menunggu',
            'revisi_konseptor', 'revisi' => 'Revisi',
            'menunggu_penandatangan', 'menunggu_ttd', 'selesai' => 'Disetujui',
            'dibatalkan', 'batal' => 'DIBATALKAN',
            default => $isCancelled ? 'DIBATALKAN' : '-',
        };

        $ttdStatus = match ($effectiveStatus) {
            'menunggu_penandatangan', 'menunggu_ttd' => 'Menunggu',
            'selesai' => 'Selesai',
            'dibatalkan', 'batal' => 'DIBATALKAN',
            default => $isCancelled ? 'DIBATALKAN' : '-',
        };

        $badge = match ($effectiveStatus) {
            SuratKeluar::STATUS_DRAFT => ['Draft', 'badge-secondary'],
            SuratKeluar::STATUS_REVISI => ['Revisi', 'badge-danger'],
            SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => ['Menunggu Persetujuan', 'badge-info'],
            SuratKeluar::STATUS_MENUNGGU_TTD => ['Menunggu TTD', 'badge-primary'],
            SuratKeluar::STATUS_SELESAI => ['Selesai', 'badge-success'],
            SuratKeluar::STATUS_FINAL_DIBATALKAN, 'dibatalkan', SuratKeluar::STATUS_BATAL, 'batal' => ['DIBATALKAN', 'badge-danger'],
            default => $isCancelled ? ['DIBATALKAN', 'badge-danger'] : [$effectiveStatus ?: '-', 'badge-light'],
        };

        $tujuanSuratItems = $this->buildStatusTujuanSuratItems($row);

        // 1. Kolom Tanggal
        $tglCol = $tanggalTampil
            ? '<span class="suratkeluar-date-stack">'.e($tanggalTampil->format('d-m-Y')).'</span>'
            : '-';

        // 2. Kolom Nomor Surat
        if (in_array($row->status_surat, [SuratKeluar::STATUS_DRAFT, SuratKeluar::STATUS_REVISI], true)) {
            $previewNomor = \App\Services\PreviewNomorSurat::make(
                (int) $row->kodenaskah_id,
                (int) $row->kodearsip_id,
                $row->penandatangan_id ? (int) $row->penandatangan_id : null,
                $row->tanggal_surat?->toDateString() ?? ($row->created_at?->toDateString() ?? now()->toDateString()),
                $row->nomor_urut ? (int) $row->nomor_urut : null,
                true,
            );
            $nomorCol = '<div class="suratkeluar-status-meta text-muted small">'.$previewNomor.'</div>'
                .'<div class="suratkeluar-status-meta text-danger small">No. surat didapat setelah penandatangan menyetujui</div>';
        } else {
            $nomorCol = '<span>'.e($row->nomor_surat ?? '-').'</span>';
        }

        if ($isCancelled) {
            $nomorCol .= '<br><span class="badge badge-danger mt-1">DIBATALKAN</span>';
        }

        // 3. Kolom Perihal
        $perihalCol = '<span class="suratkeluar-status-subject">'.e($row->perihal ?? '-').'</span>'
            .'<span class="d-none">'.e($row->pembuat?->nama_karyawan ?? '').'</span>';

        // 4. Kolom Tujuan Surat
        if ($tujuanSuratItems->isEmpty()) {
            $tujuanCol = '<span class="text-muted">-</span>';
        } elseif ($tujuanSuratItems->count() === 1) {
            $tujuanCol = '<div class="suratkeluar-status-tujuan-text">'.e($tujuanSuratItems->first()).'</div>';
        } else {
            $tujuanCol = '<ul class="suratkeluar-status-tujuan-list">';
            foreach ($tujuanSuratItems as $tujuanSurat) {
                $tujuanCol .= '<li>'.e($tujuanSurat).'</li>';
            }
            $tujuanCol .= '</ul>';
        }

        // 5. Kolom Status
        $pemeriksaJabatan = \Illuminate\Support\Str::limit($formatWorkflowAssignmentJabatan($row->pemeriksa), 30);
        $ttdJabatan = \Illuminate\Support\Str::limit($formatWorkflowAssignmentJabatan($row->penandatangan), 30);

        $statusCol = '<span class="badge '.$badge[1].' mb-1">'.e($badge[0]).'</span>'
            .'<div class="suratkeluar-status-meta text-muted mt-1">'
            .'<div><strong>Pemeriksa:</strong> <strong>'.e($pemeriksaStatus).'</strong></div>'
            .'<div class="text-muted small">'.e($row->pemeriksa?->nama_karyawan ?? '-').' ('.e($pemeriksaJabatan).')</div>'
            .'<div class="mt-1"><strong>TTD:</strong> <strong>'.e($ttdStatus).'</strong></div>'
            .'<div class="text-muted small">'.e($row->penandatangan?->nama_karyawan ?? '-').' ('.e($ttdJabatan).')</div>'
            .'</div>';

        // 6. Kolom Aksi
        $actionCol = '<div class="suratkeluar-action-stack">'
            .'<a href="'.route('kotakproses.suratkeluar.show', $row->id_surat_keluar).'?workflow=status" class="btn btn-info btn-sm" title="Detail Surat Keluar">'
            .'<i class="fas fa-file-alt"></i>'
            .'</a>';

        if ($effectiveStatus === SuratKeluar::STATUS_SELESAI) {
            $actionCol .= '<a href="'.route('kotakproses.suratkeluar.cetak', $row->id_surat_keluar).'" target="_blank" class="btn btn-success btn-sm" title="Download PDF">'
                .'<i class="fas fa-download"></i>'
                .'</a>';
        }
        $actionCol .= '</div>';

        return [
            'tanggal' => $tglCol,
            'nomor_surat' => $nomorCol,
            'perihal' => $perihalCol,
            'tujuan_surat' => $tujuanCol,
            'status' => $statusCol,
            'action' => $actionCol,
            'DT_RowAttr' => [
                'data-status' => $effectiveStatus,
                'data-date' => $tanggalTampil?->format('Y-m-d') ?? '',
            ],
        ];
    }

    public function exportStatusExcel(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeStage = $this->resolveStatusStageFromRequest($request);

        $query = $this->statusQuery((int) $user->id_karyawan, $user, $activeStage)
            ->orderByDesc('created_at');

        $this->applySuratKeluarStatusFilters($query, $request);

        $rows = $query->get()
            ->values()
            ->map(fn (SuratKeluar $row, int $index): array => $this->buildStatusExportRow($row, $index))
            ->all();

        return Excel::download(
            new ArrayExport($rows, ['No', 'Tgl', 'No. Surat', 'Perihal', 'Tujuan Surat', 'Status']),
            'status-surat-keluar-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportStatusZip(Request $request, \App\Services\RekapZipService $rekapZipService)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeStage = $this->resolveStatusStageFromRequest($request);

        $query = $this->statusQuery((int) $user->id_karyawan, $user, $activeStage)
            ->with(['fileSurat', 'lampiranFile', 'penandatangan.jabatan.kodeJabatan'])
            ->orderByDesc('created_at');

        $this->applySuratKeluarStatusFilters($query, $request);
        $items = $query->get();

        $excelRows = $items->values()
            ->map(fn (SuratKeluar $row, int $index): array => $this->buildStatusExportRow($row, $index))
            ->all();

        return $rekapZipService->download(
            $items,
            'Rekap-SuratKeluar_'.now()->format('Ymd-His').'.zip',
            '00_Rekap_Indeks_Surat_Keluar.xlsx',
            $excelRows,
            ['No', 'Tgl', 'No. Surat', 'Perihal', 'Tujuan Surat', 'Status'],
            static function (SuratKeluar $surat): array {
                $kodeJabatan = \App\Services\RekapZipService::extractKodeJabatan(
                    $surat->penandatangan?->jabatan,
                    'UMUM'
                );
                $tgl = $surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->format('Y-m-d') : 'tanpa-tanggal';
                $nomor = \App\Services\RekapZipService::sanitizeSegment($surat->nomor_surat ?: ('sk-'.$surat->id_surat_keluar), 'sk-'.$surat->id_surat_keluar);
                $folder = $kodeJabatan.'/'.$tgl.'_'.$nomor;
                $files = [];

                $finalFile = $surat->fileSurat->firstWhere('jenis_file', 'final') ?? $surat->fileSurat->first();
                $finalPath = $finalFile ? \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $finalFile->path_file) : null;
                if ($finalPath !== null && is_file($finalPath)) {
                    $files[] = ['name' => 'Surat_Keluar_'.$nomor.'.pdf', 'path' => $finalPath];
                } else {
                    $kopSurat = \App\Models\KopSurat::where('is_active', true)->first();
                    $signatureMode = '';
                    $pdf = Pdf::loadView('kotakproses.suratkeluar.pdf.cetak_surat', compact('surat', 'signatureMode', 'kopSurat'))->setPaper('A4', 'portrait');
                    $files[] = ['name' => 'Surat_Keluar_'.$nomor.'.pdf', 'content' => $pdf->output()];
                }

                foreach (($surat->lampiranFile ?? collect()) as $idx => $lampiran) {
                    $lampiranPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $lampiran->path_file);
                    if ($lampiranPath !== null && is_file($lampiranPath)) {
                        $files[] = ['name' => 'Lampiran_'.($idx + 1).'_'.basename((string) ($lampiran->nama_file ?: $lampiranPath)), 'path' => $lampiranPath];
                    }
                }

                return ['folder' => $folder, 'files' => $files];
            }
        );
    }

    private function applySuratKeluarStatusFilters($query, Request $request): void
    {
        $filterStatus = trim((string) $request->query('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_surat', SuratKeluar::STATUS_DRAFT),
                'revisi' => $query->whereIn('status_surat', [SuratKeluar::STATUS_REVISI, 'revisi_konseptor', 'revisi_ttd']),
                'menunggu_persetujuan' => $query->whereIn('status_surat', [SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim']),
                'menunggu_ttd' => $query->whereIn('status_surat', [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI]),
                'selesai' => $query->where('status_surat', SuratKeluar::STATUS_SELESAI),
                'batal' => $query->whereIn('status_surat', [SuratKeluar::STATUS_BATAL, SuratKeluar::STATUS_FINAL_DIBATALKAN]),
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

    private function resolveStatusStageFromRequest(Request $request): ?string
    {
        $requestedStage = $request->query('stage');
        $stage = $requestedStage === SuratKeluar::STATUS_MENUNGGU_TTD_ASLI
            ? SuratKeluar::STATUS_MENUNGGU_TTD
            : $requestedStage;

        $allowedStages = [
            SuratKeluar::STATUS_DRAFT,
            SuratKeluar::STATUS_REVISI,
            SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
            SuratKeluar::STATUS_MENUNGGU_TTD,
            SuratKeluar::STATUS_SELESAI,
            SuratKeluar::STATUS_BATAL,
        ];

        return in_array($stage, $allowedStages, true) ? $stage : null;
    }

    private function statusQuery(int $userId, Karyawan $user, ?string $activeStage)
    {
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedMonitoringAssignmentIdsForSecretary($user);

        $query = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'pemeriksa.currentAssignment.assignmentType',
            'pemeriksa.currentAssignment.jabatan',
            'penandatangan.jabatan',
            'penandatangan.currentAssignment.assignmentType',
            'penandatangan.currentAssignment.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.assignment.assignmentType',
            'penerima.assignment.jabatan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
        ])
            ->where(function ($query) use ($userId, $user, $allowedActorIds, $allowedAssignmentIds, $activeStage) {
                if ($this->isSuperAdmin($user)) {
                    return;
                }

                $hasPenandatanganAssignment = Schema::hasColumn('tb_surat_keluar', 'penandatangan_assignment_id');

                if ($user->isSekretaris()) {
                    if ($activeStage === SuratKeluar::STATUS_DRAFT) {
                        $query->where('pembuat_id', $userId);

                        return;
                    }

                    $atasanActorIds = array_values(array_diff($allowedActorIds, [$userId]));

                    $query->where(function ($selfQuery) use ($userId, $allowedAssignmentIds, $hasPenandatanganAssignment) {
                        $selfQuery->where('pembuat_id', $userId)
                            ->orWhere('pemeriksa_id', $userId)
                            ->orWhere('penandatangan_id', $userId);

                        if ($hasPenandatanganAssignment && ! empty($allowedAssignmentIds)) {
                            $selfQuery->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                        }

                        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                            $selfQuery->orWhereHas('pemeriksaRelasi', function ($chainQuery) use ($userId, $allowedAssignmentIds) {
                                $chainQuery->where(function ($sub) use ($userId, $allowedAssignmentIds) {
                                    $sub->where('karyawan_id', $userId);
                                    if (! empty($allowedAssignmentIds)) {
                                        $sub->orWhere(function ($assignSub) use ($userId, $allowedAssignmentIds) {
                                            $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                                ->where(function ($kQ) use ($userId) {
                                                    $kQ->where('karyawan_id', $userId)
                                                        ->orWhereNull('karyawan_id');
                                                });
                                        });
                                    }
                                });
                            });
                        }
                    });

                    if (! empty($atasanActorIds)) {
                        $query->orWhere(function ($atasanQuery) use ($atasanActorIds, $allowedAssignmentIds, $hasPenandatanganAssignment) {
                            $atasanQuery->where('status_surat', '<>', SuratKeluar::STATUS_DRAFT)
                                ->where(function ($actorQuery) use ($atasanActorIds, $allowedAssignmentIds, $hasPenandatanganAssignment) {
                                    $actorQuery->whereIn('pembuat_id', $atasanActorIds)
                                        ->orWhereIn('pemeriksa_id', $atasanActorIds)
                                        ->orWhereIn('penandatangan_id', $atasanActorIds);

                                    if ($hasPenandatanganAssignment && ! empty($allowedAssignmentIds)) {
                                        $actorQuery->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                                    }

                                    if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                                        $actorQuery->orWhereHas('pemeriksaRelasi', function ($chainQuery) use ($atasanActorIds, $allowedAssignmentIds) {
                                            $chainQuery->where(function ($sub) use ($atasanActorIds, $allowedAssignmentIds) {
                                                $sub->whereIn('karyawan_id', $atasanActorIds);
                                                if (! empty($allowedAssignmentIds)) {
                                                    $sub->orWhere(function ($assignSub) use ($atasanActorIds, $allowedAssignmentIds) {
                                                        $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                                            ->where(function ($kQ) use ($atasanActorIds) {
                                                                $kQ->whereIn('karyawan_id', $atasanActorIds)
                                                                    ->orWhereNull('karyawan_id');
                                                            });
                                                    });
                                                }
                                            });
                                        });
                                    }
                                });
                        });
                    }

                    return;
                }

                $query->where(function ($q) use ($userId, $allowedAssignmentIds, $hasPenandatanganAssignment) {
                    $q->where('pembuat_id', $userId)
                        ->orWhere('pemeriksa_id', $userId)
                        ->orWhere('penandatangan_id', $userId);

                    if ($hasPenandatanganAssignment && ! empty($allowedAssignmentIds)) {
                        $q->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                    }

                    if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                        $q->orWhereHas('pemeriksaRelasi', function ($chainQuery) use ($userId, $allowedAssignmentIds) {
                            $chainQuery->where(function ($sub) use ($userId, $allowedAssignmentIds) {
                                $sub->where('karyawan_id', $userId);
                                if (! empty($allowedAssignmentIds)) {
                                    $sub->orWhere(function ($assignSub) use ($userId, $allowedAssignmentIds) {
                                        $assignSub->whereIn('assignment_id', $allowedAssignmentIds)
                                            ->where(function ($kQ) use ($userId) {
                                                $kQ->where('karyawan_id', $userId)
                                                    ->orWhereNull('karyawan_id');
                                            });
                                    });
                                }
                            });
                        });
                    }
                });
            });

        if ($activeStage === SuratKeluar::STATUS_SELESAI) {
            $query->where('status_surat', SuratKeluar::STATUS_SELESAI);
        } elseif ($activeStage === SuratKeluar::STATUS_MENUNGGU_TTD) {
            $query->whereIn('status_surat', [
                SuratKeluar::STATUS_MENUNGGU_TTD,
                SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
                SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
            ]);
        } elseif ($activeStage !== null) {
            $query->where('status_surat', $activeStage);
        }

        return $query;
    }

    private function buildStatusExportRow(SuratKeluar $row, int $index): array
    {
        $effectiveStatus = $row->workflowStatus();
        $tanggalTampil = $row->created_at;

        $tujuanSuratItems = $this->buildStatusTujuanSuratItems($row);

        $statusLabel = match ($effectiveStatus) {
            SuratKeluar::STATUS_DRAFT => 'Draft',
            SuratKeluar::STATUS_REVISI => 'Revisi',
            SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
            SuratKeluar::STATUS_MENUNGGU_TTD => 'Menunggu TTD',
            SuratKeluar::STATUS_SELESAI => 'Selesai',
            SuratKeluar::STATUS_BATAL => 'Batal',
            SuratKeluar::STATUS_FINAL_DIBATALKAN => 'DIBATALKAN',
            default => (string) ($effectiveStatus ?: '-'),
        };

        return [
            $index + 1,
            $tanggalTampil?->format('d-m-Y') ?? '-',
            $this->buildStatusSuratNomorLabel($row),
            trim((string) ($row->perihal ?? '-')),
            $tujuanSuratItems->isNotEmpty() ? $tujuanSuratItems->implode('; ') : '-',
            $statusLabel,
        ];
    }

    /**
     * Use the canonical assignment recipients first so PLH and other
     * assignment-specific labels are not replaced by the employee's active
     * job title from the legacy recipient table.
     */
    private function buildStatusTujuanSuratItems(SuratKeluar $row): \Illuminate\Support\Collection
    {
        $canonicalRecipients = collect($row->documentRecipients ?? [])
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->where('recipient_role', DocumentRecipient::ROLE_DOCUMENT_RECIPIENT)
            ->sortBy('sequence')
            ->values();

        $recipients = $canonicalRecipients->isNotEmpty()
            ? $canonicalRecipients
            : collect($row->penerima ?? []);

        $items = $recipients
            ->map(function ($recipient): string {
                $snapshot = is_array($recipient->assignment_snapshot ?? null)
                    ? $recipient->assignment_snapshot
                    : [];
                $isAssignment = ($recipient->recipient_type ?? null) === DocumentRecipient::TYPE_ASSIGNMENT
                    || ($recipient->jenis_penerima ?? null) === 'internal';

                if (! $isAssignment) {
                    return trim((string) (
                        $recipient->display_label
                        ?? $recipient->manual_label
                        ?? $recipient->nama_penerima
                        ?? ''
                    ));
                }

                $jabatan = trim((string) (
                    $recipient->display_label
                    ?? $snapshot['display_label']
                    ?? $recipient->assignment?->displayJabatanLabel()
                    ?? $recipient->jabatan_snapshot
                    ?? $recipient->karyawan?->jabatan?->alias_jabatan
                    ?? $recipient->karyawan?->jabatan?->nama_jabatan
                    ?? '-'
                ));
                $nama = trim((string) (
                    $snapshot['karyawan_nama_snapshot']
                    ?? $recipient->nama_snapshot
                    ?? $recipient->assignment?->karyawan?->nama_karyawan
                    ?? $recipient->karyawan?->nama_karyawan
                    ?? $recipient->nama_penerima
                    ?? ''
                ));

                return trim($jabatan.' - '.$nama, ' -');
            })
            ->filter(static fn ($item): bool => trim((string) $item) !== '')
            ->values();

        if ($items->isEmpty()) {
            return collect(preg_split('/\r\n|\r|\n|(?<=[^0-9]),\s*(?=[0-9]+\.\s*)/', (string) ($row->tujuan_surat ?? '')) ?: [])
                ->map(static fn ($item): string => trim(preg_replace('/^\d+[\.\)]\s*/', '', trim((string) $item))))
                ->filter(static fn ($item): bool => trim((string) $item) !== '')
                ->values();
        }

        return $items->map(static fn ($item): string => trim(preg_replace('/^\d+[\.\)]\s*/', '', trim((string) $item))));
    }

    private function buildStatusSuratNomorLabel(SuratKeluar $row): string
    {
        if (in_array($row->status_surat, [SuratKeluar::STATUS_DRAFT, SuratKeluar::STATUS_REVISI], true)) {
            return trim(strip_tags((string) \App\Services\PreviewNomorSurat::make(
                (int) $row->kodenaskah_id,
                (int) $row->kodearsip_id,
                $row->penandatangan_id ? (int) $row->penandatangan_id : null,
                $row->tanggal_surat?->toDateString() ?? ($row->created_at?->toDateString() ?? now()->toDateString()),
                $row->nomor_urut ? (int) $row->nomor_urut : null,
                true,
            )));
        }

        return trim((string) ($row->nomor_surat ?? '-'));
    }

    /**
     * @return array<int>
     */
    private function allowedMonitoringActorIdsForSecretary(Karyawan $user): array
    {
        $allowedIds = [(int) $user->id_karyawan];

        if ($user->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanIdsForSekretaris());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    /**
     * Assignment First monitoring scope for sekretaris:
     * current sekretaris assignment -> tb_hirarki.id_bawah -> id_atas -> active assignments.
     *
     * @return array<int>
     */
    private function allowedMonitoringAssignmentIdsForSecretary(Karyawan $user): array
    {
        $allowedIds = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $allowedIds[] = (int) $user->current_assignment_id;
        }

        if ($user->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanAssignmentIdsForSekretaris());
        }

        // Inherit Plh/Plt assignments for user's (or superior's) active definitive jabatan
        $definitiveJabatanIds = JabatanAssignment::query()
            ->whereIn('id', $allowedIds)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->where('assignment_type_id', 1) // Definitif
            ->pluck('jabatan_id')
            ->filter()
            ->unique()
            ->all();

        if (! empty($definitiveJabatanIds)) {
            $plhIds = JabatanAssignment::query()
                ->whereIn('jabatan_id', $definitiveJabatanIds)
                ->whereIn('assignment_type_id', [2, 3]) // Plh, Plt
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $allowedIds = array_merge($allowedIds, $plhIds);
        }

        return array_values(array_unique(array_filter(array_map('intval', $allowedIds))));
    }

    private function isNomorSuratDuplicate(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        if ($driverCode === 1062) {
            return true;
        }

        if ($sqlState === '23000' && str_contains(strtolower($message), 'nomor_surat')) {
            return true;
        }

        return $sqlState === '23000' && str_contains(strtolower($message), 'unique');
    }

    private function finalizeSuratWithUniqueNomor(
        SuratKeluar $surat,
        string $nextStatus,
        string $tanggalSurat,
        bool $isBackdatedSurat,
        ?int $preferredNomorUrut = null
    ): void {
        $kodeJabatan = (string) $surat->kode_jabatan_penandatangan;
        $nextUrutForScope = GenerateNomorSurat::nextUrutForScope($kodeJabatan, $tanggalSurat);
        $attemptUrut = [];

        if ($preferredNomorUrut !== null && $preferredNomorUrut > 0) {
            $attemptUrut[] = $preferredNomorUrut;
        }

        $baseUrut = max($nextUrutForScope, ($preferredNomorUrut ?? 0) + 1);
        $maxAttempts = 10;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $attemptUrut[] = $baseUrut + $attempt;
        }

        foreach (array_values(array_unique($attemptUrut)) as $nomorUrut) {
            $nomorSurat = GenerateNomorSurat::formatNomor(
                (int) $surat->kodenaskah_id,
                (int) $surat->kodearsip_id,
                $kodeJabatan,
                $tanggalSurat,
                $nomorUrut
            );

            try {
                $this->updateSuratForFinalization($surat, [
                    'status_surat' => $nextStatus,
                    'nomor_urut' => $nomorUrut,
                    'nomor_surat' => $nomorSurat,
                    'tanggal_surat' => $tanggalSurat,
                ], $isBackdatedSurat);

                Log::info('Nomor Surat Keluar diterbitkan', [
                    'id_surat' => (int) $surat->id_surat_keluar,
                    'nomor_surat' => (string) $nomorSurat,
                    'nomor_urut' => (int) $nomorUrut,
                    'tanggal_surat' => (string) $tanggalSurat,
                    'kodenaskah_id' => (int) $surat->kodenaskah_id,
                    'kodearsip_id' => (int) $surat->kodearsip_id,
                    'kode_jabatan_penandatangan' => $kodeJabatan,
                ]);

                return;
            } catch (QueryException $e) {
                if (! $this->isNomorSuratDuplicate($e)) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Gagal menerbitkan nomor surat karena duplikasi nomor.');
    }

    /**
     * @param  array<string, mixed>  $finalizePayload
     */
    private function updateSuratForFinalization(
        SuratKeluar $surat,
        array $finalizePayload,
        bool $isBackdatedSurat
    ): void {
        if ($isBackdatedSurat) {
            SuratKeluar::withoutTimestamps(function () use ($surat, $finalizePayload): void {
                $surat->update($finalizePayload);
            });

            return;
        }

        $surat->update($finalizePayload);
    }

    private function isBackdatedSuratKeluar(SuratKeluar $surat): bool
    {
        if (! Schema::hasColumn('tb_surat_keluar', 'is_backdate')) {
            return false;
        }

        return (bool) ($surat->is_backdate ?? false);
    }

    private function syncInternalSuratKeluarToSuratMasuk(SuratKeluar $surat, int $aktorId): void
    {
        $this->ensureLegacyRecipientsHaveCanonicalFoundation($surat);

        $isExternal = $surat->isExternalFormat();
        $isBackdatedSurat = $this->isBackdatedSuratKeluar($surat);

        $documentRecipients = DocumentRecipient::query()
            ->with(['assignment.assignmentType', 'assignment.jabatan.kodeJabatan', 'assignment.karyawan'])
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('recipient_type', DocumentRecipient::TYPE_ASSIGNMENT)
            ->orderBy('sequence')
            ->get();

        $tujuanRecipients = $documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->where('recipient_role', DocumentRecipient::ROLE_DOCUMENT_RECIPIENT)
            ->values();

        $tembusanRecipients = $documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->where('recipient_role', DocumentRecipient::ROLE_DOCUMENT_CC)
            ->values();

        $broadcastInboxService = app(\App\Services\Surat\BroadcastInboxService::class);
        $isBroadcastAll = $broadcastInboxService->isBroadcastTarget($surat->tujuan_surat);

        // Surat Keluar External tidak membuat inbox untuk Kepada. Hanya
        // tembusan internal yang didistribusikan sebagai Tembusan Surat Masuk,
        // KECUALI jika tujuan surat adalah Broadcast 'Seluruh Pegawai PT Sang Hyang Seri'.
        if ($isExternal && $tembusanRecipients->isEmpty() && ! $isBroadcastAll) {
            return;
        }

        if (! $isExternal
            && $tujuanRecipients->isEmpty()
            && $tembusanRecipients->isEmpty()
            && ! $isBroadcastAll
        ) {
            // A custom-only destination remains an archive document. It has no
            // internal inbox distribution and must not be forced into an assignment.
            return;
        }

        $tanggalSurat = $surat->tanggal_surat?->toDateString() ?? now()->toDateString();
        $suratMasukCreatedAt = SuratMasukOfficialDate::resolveCreatedAtForPersistedDate($tanggalSurat);
        $signerActor = $this->canonicalActor($surat, DocumentActor::ROLE_SIGNER);
        // Legacy documents may predate canonical creator actors. Creator data
        // is optional for distribution; signer remains the required sender.
        $creatorActor = $this->canonicalActorOrNull($surat, DocumentActor::ROLE_CREATOR);
        $pengirim = $signerActor->display_label;
        $diinputOleh = (int) ($surat->pembuat_id ?? $aktorId);
        $kodeJabatanPenandatangan = $surat->kode_jabatan_penandatangan;
        $now = now();

        $firstSuratMasuk = null;

        if ($isExternal
            || $isBroadcastAll
            || ($tujuanRecipients->isEmpty() && $tembusanRecipients->isNotEmpty())
        ) {
            // Gunakan satu anchor tanpa tujuan utama agar tembusan tetap muncul
            // di menu Tembusan Surat Masuk tanpa mengirim Kepada ke inbox (atau mendistribusikan ke seluruh pegawai jika broadcast).
            $suratMasukPayload = [
                'asal' => SuratMasuk::ASAL_SURAT_KELUAR,
                'nomor_surat' => $surat->nomor_surat,
                'tanggal_surat' => $tanggalSurat,
                'tanggal_diterima' => $tanggalSurat,
                'perihal' => (string) ($surat->perihal ?? '-'),
                'pengirim' => $pengirim,
                'lampiran' => $surat->lampiran,
                'sifat_surat' => (string) ($surat->sifat_surat ?? 'Umum'),
                'diinput_oleh' => $diinputOleh,
                'is_broadcast' => $isBroadcastAll ? 1 : 0,
                'tujuan_id' => null,
                'tujuan_assignment_id' => null,
                'tujuan_display_label' => $isBroadcastAll ? \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES : $surat->tujuan_surat,
                ...$this->suratMasukActorPayload($signerActor, $creatorActor),
            ];

            if (Schema::hasColumn('tb_surat_masuk', 'is_backdate')) {
                $suratMasukPayload['is_backdate'] = $isBackdatedSurat;
            }

            $firstSuratMasuk = $this->updateOrCreateSuratMasukFromSuratKeluar(
                [
                    'surat_keluar_id' => $surat->id_surat_keluar,
                    'tujuan_id' => null,
                ],
                $suratMasukPayload,
                $isBackdatedSurat
            );
            $firstSuratMasukWasJustCreated = $firstSuratMasuk->wasRecentlyCreated;

            if ($firstSuratMasuk->wasRecentlyCreated) {
                $firstSuratMasuk->forceFill([
                    'created_at' => $suratMasukCreatedAt,
                    'updated_at' => $suratMasukCreatedAt,
                    'tanggal_diterima' => $tanggalSurat,
                ])->saveQuietly();
            }

            if ($isBroadcastAll && $firstSuratMasuk) {
                $broadcastInboxService->distributeBroadcastSuratMasuk($firstSuratMasuk, $firstSuratMasuk->created_at);
            }

            if (blank($firstSuratMasuk->nomor_agenda)) {
                $tembusanKaryawanPertama = $this->karyawanFromAssignment($tembusanRecipients->first()?->assignment);

                if ($tembusanKaryawanPertama) {
                    try {
                        $generatedNomor = GenerateNomorAgendaSuratMasuk::generate(
                            $tembusanKaryawanPertama,
                            $firstSuratMasuk->created_at ?? $now,
                            $kodeJabatanPenandatangan
                        );

                        if ($firstSuratMasukWasJustCreated) {
                            SuratMasuk::withoutTimestamps(function () use ($firstSuratMasuk, $generatedNomor, $suratMasukCreatedAt): void {
                                $firstSuratMasuk->forceFill([
                                    'nomor_agenda' => $generatedNomor,
                                    'created_at' => $suratMasukCreatedAt,
                                    'updated_at' => $suratMasukCreatedAt,
                                ])->saveQuietly();
                            });
                        } else {
                            $firstSuratMasuk->forceFill(['nomor_agenda' => $generatedNomor])->save();
                        }
                    } catch (\Throwable $e) {
                        // Kode jabatan belum dikonfigurasi atau error lain.
                        // Biarkan nomor_agenda null ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â jangan batalkan seluruh proses fan-out.
                        report($e);
                    }
                }
            }
        } else {
            foreach ($tujuanRecipients as $recipient) {
                $assignment = $recipient->assignment;
                $tujuanKaryawan = $this->karyawanFromAssignment($assignment);

                if (! $assignment instanceof JabatanAssignment || ! $tujuanKaryawan instanceof Karyawan) {
                    throw new RuntimeException('Distribusi Surat Keluar membutuhkan assignment recipient lengkap.');
                }

                $suratMasukPayload = [
                    'asal' => SuratMasuk::ASAL_SURAT_KELUAR,
                    'nomor_surat' => $surat->nomor_surat,
                    'tanggal_surat' => $tanggalSurat,
                    'tanggal_diterima' => $tanggalSurat,
                    'perihal' => (string) ($surat->perihal ?? '-'),
                    'pengirim' => $pengirim,
                    'lampiran' => $surat->lampiran,
                    'sifat_surat' => (string) ($surat->sifat_surat ?? 'Umum'),
                    'tujuan_id' => (int) $tujuanKaryawan->id_karyawan,
                    'diinput_oleh' => $diinputOleh,
                    ...$this->suratMasukRecipientPayload($recipient),
                    ...$this->suratMasukActorPayload($signerActor, $creatorActor),
                ];

                if (Schema::hasColumn('tb_surat_masuk', 'is_backdate')) {
                    $suratMasukPayload['is_backdate'] = $isBackdatedSurat;
                }

                $suratMasuk = $this->updateOrCreateSuratMasukFromSuratKeluar(
                    [
                        'surat_keluar_id' => $surat->id_surat_keluar,
                        'tujuan_assignment_id' => (int) $recipient->assignment_id,
                    ],
                    $suratMasukPayload,
                    $isBackdatedSurat
                );
                $suratMasukWasJustCreated = $suratMasuk->wasRecentlyCreated;

                if ($suratMasuk->wasRecentlyCreated) {
                    $suratMasuk->forceFill([
                        'created_at' => $suratMasukCreatedAt,
                        'updated_at' => $suratMasukCreatedAt,
                        'tanggal_diterima' => $tanggalSurat,
                    ])->saveQuietly();
                }

                if (! $firstSuratMasuk) {
                    $firstSuratMasuk = $suratMasuk;
                }

                // Generate nomor agenda hanya jika belum ada (record baru atau belum pernah di-generate)
                if (blank($suratMasuk->nomor_agenda)) {
                    if ($tujuanKaryawan) {
                        try {
                            $generatedNomor = GenerateNomorAgendaSuratMasuk::generate(
                                $tujuanKaryawan,
                                $suratMasuk->created_at ?? $now,
                                $kodeJabatanPenandatangan
                            );

                            if ($suratMasukWasJustCreated) {
                                SuratMasuk::withoutTimestamps(function () use ($suratMasuk, $generatedNomor, $suratMasukCreatedAt): void {
                                    $suratMasuk->forceFill([
                                        'nomor_agenda' => $generatedNomor,
                                        'created_at' => $suratMasukCreatedAt,
                                        'updated_at' => $suratMasukCreatedAt,
                                    ])->saveQuietly();
                                });
                            } else {
                                $suratMasuk->forceFill(['nomor_agenda' => $generatedNomor])->save();
                            }
                        } catch (\Throwable $e) {
                            // Kode jabatan belum dikonfigurasi atau error lain.
                            // Biarkan nomor_agenda null ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â jangan batalkan seluruh proses fan-out.
                            report($e);
                        }
                    }
                }

                $this->syncDocumentInboxForSuratMasuk($suratMasuk, $recipient, DocumentInbox::TYPE_SURAT_MASUK);
            }
        }

        if ($firstSuratMasuk && $tembusanRecipients->isNotEmpty() && Schema::hasTable('tb_tembusan_suratmasuk')) {
            foreach ($tembusanRecipients as $recipient) {
                $assignment = $recipient->assignment;
                $tembusanKaryawan = $this->karyawanFromAssignment($assignment);

                if (! $assignment instanceof JabatanAssignment || ! $tembusanKaryawan instanceof Karyawan) {
                    throw new RuntimeException('Distribusi Tembusan Surat Masuk membutuhkan assignment recipient lengkap.');
                }

                $tembusanSuratMasuk = $this->updateOrCreateTembusanSuratMasukFromSuratKeluar(
                    [
                        'id_surat_masuk' => $firstSuratMasuk->id_surat_masuk,
                        'assignment_id' => (int) $recipient->assignment_id,
                    ],
                    [
                        'asal' => 'surat_keluar',
                        'id_karyawan' => (int) $tembusanKaryawan->id_karyawan,
                        'assignment_snapshot_id' => $recipient->assignment_snapshot_id,
                        'jabatan_id' => (int) ($assignment->jabatan_id ?? 0) ?: null,
                        'nama_snapshot' => $recipient->assignment_snapshot['karyawan_nama_snapshot'] ?? null,
                        'jabatan_snapshot' => $recipient->assignment_snapshot['jabatan_nama_snapshot'] ?? null,
                        'assignment_snapshot' => $recipient->assignment_snapshot,
                        'display_label' => $recipient->display_label,
                    ],
                    $isBackdatedSurat
                );

                if ($isBackdatedSurat && $tembusanSuratMasuk->wasRecentlyCreated) {
                    $tembusanSuratMasuk->forceFill([
                        'created_at' => $suratMasukCreatedAt,
                        'updated_at' => $suratMasukCreatedAt,
                    ])->saveQuietly();
                }

                $this->syncDocumentInboxForSuratMasuk($firstSuratMasuk, $recipient, DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK);
            }
        }
    }

    /**
     * Compatibility bridge for records created before canonical recipients
     * were persisted. Distribution still consumes only canonical rows.
     */
    private function ensureLegacyRecipientsHaveCanonicalFoundation(SuratKeluar $surat): void
    {
        $this->ensureLegacySignerHasCanonicalFoundation($surat);

        $documentId = (int) $surat->id_surat_keluar;
        $documentType = 'surat_keluar';

        $kepadaExists = DocumentRecipient::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->exists();

        if (! $kepadaExists) {
            $legacyKepada = $surat->penerima()->get();
            $assignmentIds = $legacyKepada
                ->filter(fn ($row): bool => filled($row->assignment_id))
                ->pluck('assignment_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
            $manualLabels = $legacyKepada
                ->filter(fn ($row): bool => blank($row->assignment_id))
                ->map(fn ($row): string => trim((string) ($row->manual_label ?? $row->display_label ?? $row->nama_penerima ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($assignmentIds !== [] || $manualLabels !== []) {
                $this->enterpriseProducer->syncRecipients($surat, $assignmentIds, $manualLabels);
            }
        }

        $tembusanExists = DocumentRecipient::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->exists();

        if (! $tembusanExists) {
            $legacyTembusan = $surat->tembusanSuratKeluar()->get();
            $assignmentIds = $legacyTembusan
                ->filter(fn ($row): bool => filled($row->assignment_id))
                ->pluck('assignment_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
            $manualLabels = collect([
                $surat->tembusan_internal,
                $surat->tembusan_eksternal,
            ])->flatMap(fn ($value) => preg_split('/\r\n|\r|\n/', trim((string) $value)) ?: [])
                ->map(fn ($label): string => trim($label))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($assignmentIds !== [] || $manualLabels !== []) {
                $this->enterpriseProducer->syncCc($surat, $assignmentIds, $manualLabels);
            }
        }
    }

    /** Bridge only the legacy signer; creator remains governed by its own actor foundation. */
    private function ensureLegacySignerHasCanonicalFoundation(SuratKeluar $surat): void
    {
        $existingSigner = DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', DocumentActor::ROLE_SIGNER)
            ->exists();

        if ($existingSigner) {
            return;
        }

        $signerId = (int) ($surat->penandatangan_id ?? 0);
        if ($signerId <= 0) {
            throw new RuntimeException('Legacy signer tidak tersedia untuk compatibility bridge.');
        }

        $signer = Karyawan::query()->with('currentAssignment')->find($signerId);
        $assignmentId = (int) ($signer?->current_assignment_id ?? 0);
        if (! $signer instanceof Karyawan || $assignmentId <= 0) {
            throw new RuntimeException('Assignment aktif legacy signer tidak tersedia.');
        }

        $assignment = $this->activeAssignment($assignmentId);
        if ((int) $assignment->karyawan_id !== $signerId) {
            throw new RuntimeException('Assignment legacy signer tidak sesuai dengan penandatangan surat.');
        }

        $this->documentActorService->record(
            'surat_keluar',
            (int) $surat->id_surat_keluar,
            DocumentActor::ROLE_SIGNER,
            $assignment,
            1
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function updateOrCreateSuratMasukFromSuratKeluar(
        array $attributes,
        array $values,
        bool $isBackdatedSurat
    ): SuratMasuk {
        if ($isBackdatedSurat) {
            return SuratMasuk::withoutTimestamps(
                fn (): SuratMasuk => SuratMasuk::query()->updateOrCreate($attributes, $values)
            );
        }

        return SuratMasuk::query()->updateOrCreate($attributes, $values);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function updateOrCreateTembusanSuratMasukFromSuratKeluar(
        array $attributes,
        array $values,
        bool $isBackdatedSurat
    ): TembusanSuratMasuk {
        if ($isBackdatedSurat) {
            return TembusanSuratMasuk::withoutTimestamps(
                fn (): TembusanSuratMasuk => TembusanSuratMasuk::query()->updateOrCreate($attributes, $values)
            );
        }

        return TembusanSuratMasuk::query()->updateOrCreate($attributes, $values);
    }

    private function canonicalActor(SuratKeluar $surat, string $actorRole): DocumentActor
    {
        $actor = DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', $actorRole)
            ->orderBy('actor_sequence')
            ->first();

        if (! $actor instanceof DocumentActor || (int) ($actor->assignment_id ?? 0) <= 0 || ! is_array($actor->assignment_snapshot)) {
            throw new RuntimeException("Distribusi Surat Keluar membutuhkan canonical actor {$actorRole}.");
        }

        return $actor;
    }

    private function canonicalActorOrNull(SuratKeluar $surat, string $actorRole): ?DocumentActor
    {
        $actor = DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', $actorRole)
            ->orderBy('actor_sequence')
            ->first();

        return $actor instanceof DocumentActor
            && (int) ($actor->assignment_id ?? 0) > 0
            && is_array($actor->assignment_snapshot)
            ? $actor
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function suratMasukRecipientPayload(DocumentRecipient $recipient): array
    {
        $snapshot = $recipient->assignment_snapshot ?? [];

        return [
            'tujuan_assignment_id' => (int) $recipient->assignment_id,
            'tujuan_assignment_snapshot_id' => $recipient->assignment_snapshot_id,
            'tujuan_jabatan_id' => $snapshot['jabatan_id_snapshot'] ?? null,
            'tujuan_nama_snapshot' => $snapshot['karyawan_nama_snapshot'] ?? null,
            'tujuan_jabatan_snapshot' => $snapshot['jabatan_nama_snapshot'] ?? null,
            'tujuan_assignment_snapshot' => $snapshot,
            'tujuan_display_label' => $recipient->display_label,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function suratMasukActorPayload(DocumentActor $signerActor, ?DocumentActor $creatorActor): array
    {
        $signerSnapshot = $signerActor->assignment_snapshot ?? [];
        $creatorSnapshot = $creatorActor?->assignment_snapshot ?? [];

        return [
            'pengirim_assignment_id' => (int) $signerActor->assignment_id,
            'pengirim_nama_snapshot' => $signerSnapshot['karyawan_nama_snapshot'] ?? null,
            'pengirim_jabatan_snapshot' => $signerSnapshot['jabatan_nama_snapshot'] ?? null,
            'pengirim_assignment_snapshot' => $signerSnapshot,
            'pengirim_display_label' => $signerActor->display_label,
            'diinput_assignment_id' => $creatorActor?->assignment_id,
            'diinput_nama_snapshot' => $creatorSnapshot['karyawan_nama_snapshot'] ?? null,
            'diinput_jabatan_snapshot' => $creatorSnapshot['jabatan_nama_snapshot'] ?? null,
            'diinput_assignment_snapshot' => $creatorActor ? $creatorSnapshot : null,
        ];
    }

    private function syncDocumentInboxForSuratMasuk(
        SuratMasuk $suratMasuk,
        DocumentRecipient $recipient,
        string $inboxType
    ): void {
        $inboxRole = $inboxType === DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK
            ? DocumentInbox::ROLE_SURAT_MASUK_CC
            : DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT;

        DocumentInbox::query()->updateOrCreate([
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => (int) $suratMasuk->id_surat_masuk,
            'recipient_assignment_id' => (int) $recipient->assignment_id,
        ], [
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => (int) $suratMasuk->id_surat_masuk,
            'origin_reference' => (string) ($suratMasuk->nomor_surat ?: $suratMasuk->id_surat_masuk),
            'recipient_assignment_id' => (int) $recipient->assignment_id,
            'recipient_assignment_snapshot_id' => $recipient->assignment_snapshot_id,
            'recipient_assignment_snapshot' => $recipient->assignment_snapshot,
            'document_recipient_id' => (int) $recipient->id,
            'display_label' => $recipient->display_label,
            'is_actionable' => true,
            'can_dispose' => true,
            'copy_behavior' => $inboxType === DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK
                ? DocumentInbox::COPY_BEHAVIOR_ARCHIVE_COPY
                : null,
            'status' => DocumentInbox::STATUS_UNREAD,
            'received_at' => $suratMasuk->created_at ?? now(),
            'read_at' => null,
        ]);
    }

    private function buildInternalPengirimLabel(SuratKeluar $surat): string
    {
        $suratRefDate = $surat->tanggal_surat ?? $surat->created_at;
        $penandatanganJabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $surat->penandatangan,
            assignment: $surat->penandatanganAssignment ?? null,
            snapshotLabel: $surat->penandatangan_jabatan_snapshot ?? null,
            referenceDate: $suratRefDate
        );
        $penandatanganNama = trim((string) ($surat->penandatangan?->nama_karyawan ?? ''));

        if (($penandatanganJabatan !== '' && $penandatanganJabatan !== '-') || $penandatanganNama !== '') {
            return trim($penandatanganJabatan.' - '.$penandatanganNama, ' -');
        }

        $pembuatJabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $surat->pembuat,
            assignment: $surat->pembuatAssignment ?? null,
            snapshotLabel: $surat->pembuat_jabatan_snapshot ?? null,
            referenceDate: $suratRefDate
        );
        $pembuatNama = trim((string) ($surat->pembuat?->nama_karyawan ?? ''));

        if (($pembuatJabatan !== '' && $pembuatJabatan !== '-') || $pembuatNama !== '') {
            return trim($pembuatJabatan.' - '.$pembuatNama, ' -');
        }

        return 'Internal';
    }

    public function cetak(Request $request, int $id)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $download = $request->boolean('download');
        $signatureMode = trim((string) $request->query('signature', ''));
        $forceRegenerateForTesting = $request->boolean('regenerate')
            && $this->canForceRegenerateSuratKeluarPdfForTesting($user);

        $surat = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
            'penandatangan.activeQr',
            'pemeriksaRelasi.karyawan.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'lampiranFile',
            'penerima',
            'tembusanKaryawan.jabatan',
            'tembusanSuratKeluar.karyawan.jabatan',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'fileSurat',
        ])->where('id_surat_keluar', $id)->firstOrFail();

        $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);

        if (! $workflowAccess['can_view_detail']) {
            return $this->redirectBackWithWarning(
                'surat.keluar',
                'Anda tidak memiliki akses ke halaman ini. Silakan hubungi admin.'
            );
        }

        $workflowStatus = method_exists($surat, 'workflowStatus')
            ? $surat->workflowStatus()
            : (string) $surat->status_surat;
        $forceBlankSignature = in_array($signatureMode, ['blank', 'tanpa_qr'], true);

        if (! $forceBlankSignature) {
            $signatureMode = '';
        }

        $surat = $this->reconcileCompletedSuratKeluarCetakData($surat);

        $isCancelledFinalDocument = (string) $surat->status_surat === SuratKeluar::STATUS_FINAL_DIBATALKAN;
        $skipStoredFinalQrForThisRequest = ($forceRegenerateForTesting && ! $forceBlankSignature) || $isCancelledFinalDocument;

        $finalQrRelativePath = $skipStoredFinalQrForThisRequest || $forceBlankSignature
            ? null
            : $this->finalQrService->resolveGeneratedFinalQrRelativePath($surat);
        $hasFinalQrRecord = $forceBlankSignature
            ? false
            : $this->finalQrService->hasGeneratedFinalQrRecord($surat);
        $shouldRegenerateFinalQr = ! $forceBlankSignature
            && (string) $surat->status_surat === SuratKeluar::STATUS_SELESAI
            && (
                $forceRegenerateForTesting
                || $this->shouldRegenerateStoredFinalQrForCetak($surat)
            );

        if (
            ! $forceBlankSignature
            && ($skipStoredFinalQrForThisRequest || $finalQrRelativePath === null || $shouldRegenerateFinalQr)
            && (string) $surat->status_surat === SuratKeluar::STATUS_SELESAI
        ) {
            try {
                if ($forceRegenerateForTesting) {
                    Log::info('Force regenerating Surat Keluar PDF for testing request.', [
                        'surat_keluar_id' => (int) $surat->id_surat_keluar,
                        'nomor_surat' => (string) ($surat->nomor_surat ?? ''),
                        'user_id' => (int) ($user->id_karyawan ?? 0),
                    ]);
                } elseif ($shouldRegenerateFinalQr) {
                    Log::warning('Regenerating stale Surat Keluar final QR PDF before serving print.', [
                        'surat_keluar_id' => (int) $surat->id_surat_keluar,
                        'nomor_surat' => (string) ($surat->nomor_surat ?? ''),
                    ]);
                } elseif ($hasFinalQrRecord) {
                    Log::warning('Self-healing missing Surat Keluar final QR file from existing record.', [
                        'surat_keluar_id' => (int) $surat->id_surat_keluar,
                    ]);
                }

                $this->finalQrService->generate(
                    $surat,
                    (int) $user->id_karyawan,
                    $forceRegenerateForTesting || $hasFinalQrRecord || $shouldRegenerateFinalQr
                );
                $surat->load('fileSurat');
                $finalQrRelativePath = $this->finalQrService->resolveGeneratedFinalQrRelativePath($surat);
            } catch (\Throwable $e) {
                Log::error('Gagal generate final QR PDF surat keluar.', [
                    'surat_id' => (int) $surat->id_surat_keluar,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                report($e);
            }
        }

        if (! $forceBlankSignature && ! $skipStoredFinalQrForThisRequest && $finalQrRelativePath !== null && (string) $surat->status_surat === SuratKeluar::STATUS_SELESAI) {
            $absolutePath = StoragePathService::resolveExistingAbsolutePath($finalQrRelativePath);

            if ($absolutePath !== null) {
                Log::debug('Serving Surat Keluar final QR PDF.', [
                    'surat_keluar_id' => (int) $surat->id_surat_keluar,
                    'relative_path' => $finalQrRelativePath,
                    'absolute_path' => $absolutePath,
                ]);

                $filename = basename($absolutePath);

                return response()->file($absolutePath, [
                    'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.addslashes($filename).'"',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'X-SIPADI-PDF-Source' => 'final_qr',
                ]);
            }
        }

        if (! $forceBlankSignature && $hasFinalQrRecord) {
            Log::warning('Falling back to rendered Surat Keluar PDF even though final QR record exists.', [
                'surat_keluar_id' => (int) $surat->id_surat_keluar,
            ]);
        }

        $targetKopDate = $this->resolveKopDateForSuratKeluar($surat);
        $kopSurat = $this->kopSuratService->resolveKopForDate($targetKopDate);

        $pdf = Pdf::loadView('kotakproses.suratkeluar.pdf.cetak_surat', compact('surat', 'signatureMode', 'kopSurat'))
            ->setPaper('A4', 'portrait');

        $filename = "surat-keluar-{$surat->id_surat_keluar}.pdf";

        return $download
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    private function canForceRegenerateSuratKeluarPdfForTesting(Karyawan $user): bool
    {
        return $this->isSuperAdmin($user) || config('app.debug') || app()->environment('local');
    }

    private function reconcileCompletedSuratKeluarCetakData(SuratKeluar $surat): SuratKeluar
    {
        if ((string) $surat->status_surat !== SuratKeluar::STATUS_SELESAI) {
            return $surat;
        }

        $officialTanggal = $this->resolveCetakOfficialTanggalSurat($surat);

        if ($officialTanggal === null) {
            return $surat;
        }

        $officialTanggalString = $officialTanggal->toDateString();
        $updates = [];
        $needsNomorReconciliation = false;

        if ($surat->tanggal_surat?->toDateString() !== $officialTanggalString) {
            $updates['tanggal_surat'] = $officialTanggalString;
        }

        $nomorUrut = filled($surat->nomor_urut)
            ? (int) $surat->nomor_urut
            : GenerateNomorSurat::extractNomorUrut((string) $surat->nomor_surat);

        if (
            $nomorUrut !== null
            && filled($surat->kodenaskah_id)
            && filled($surat->kodearsip_id)
            && filled($surat->kode_jabatan_penandatangan)
            && GenerateNomorSurat::isValidKodeJabatan((string) $surat->kode_jabatan_penandatangan)
        ) {
            try {
                $expectedNomorSurat = GenerateNomorSurat::formatNomor(
                    (int) $surat->kodenaskah_id,
                    (int) $surat->kodearsip_id,
                    (string) $surat->kode_jabatan_penandatangan,
                    $officialTanggalString,
                    $nomorUrut
                );

                if ((string) ($surat->nomor_surat ?? '') !== $expectedNomorSurat) {
                    $needsNomorReconciliation = true;
                }
            } catch (\Throwable $e) {
                Log::error('Gagal generate final QR PDF surat keluar.', [
                    'surat_id' => (int) $surat->id_surat_keluar,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                report($e);
            }
        }

        if ($updates === [] && ! $needsNomorReconciliation) {
            return $surat;
        }

        $isBackdatedSurat = $this->isBackdatedSuratKeluar($surat);

        if ($needsNomorReconciliation && $nomorUrut !== null) {
            $this->finalizeSuratWithUniqueNomor(
                $surat,
                (string) $surat->status_surat,
                $officialTanggalString,
                $isBackdatedSurat,
                $nomorUrut
            );
        } elseif ($updates !== []) {
            if ($isBackdatedSurat) {
                SuratKeluar::withoutTimestamps(function () use ($surat, $updates): void {
                    $surat->forceFill($updates)->save();
                });
            } else {
                $surat->forceFill($updates)->save();
            }
        }

        return $surat->fresh([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
            'penandatangan.activeQr',
            'pemeriksaRelasi.karyawan.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'lampiranFile',
            'penerima',
            'tembusanKaryawan.jabatan',
            'tembusanSuratKeluar.karyawan.jabatan',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'fileSurat',
        ]);
    }

    private function resolveCetakOfficialTanggalSurat(SuratKeluar $surat): ?\Carbon\Carbon
    {
        $workflowTanggal = SuratKeluarOfficialDate::resolveOfficialTanggalSurat($surat);
        $tanggalSurat = $surat->tanggal_surat?->copy();
        $updatedAt = $surat->updated_at?->copy();
        $createdAt = $surat->created_at?->copy();

        if ($this->isBackdatedSuratKeluar($surat) && $tanggalSurat !== null) {
            return $tanggalSurat;
        }

        if ($workflowTanggal !== null && $tanggalSurat !== null) {
            return $tanggalSurat;
        }

        if ($workflowTanggal !== null) {
            return $workflowTanggal;
        }

        if ($tanggalSurat !== null) {
            return $tanggalSurat;
        }

        if ($updatedAt !== null) {
            return $updatedAt;
        }

        return $createdAt;
    }

    private function resolveKopDateForSuratKeluar(SuratKeluar $surat): ?\Carbon\CarbonInterface
    {
        if ($surat->tanggal_surat !== null) {
            return $surat->tanggal_surat;
        }

        if ((string) $surat->status_surat === SuratKeluar::STATUS_SELESAI) {
            return $this->resolveCetakOfficialTanggalSurat($surat) ?? $surat->updated_at ?? $surat->created_at;
        }

        return null;
    }

    private function shouldRegenerateStoredFinalQrForCetak(SuratKeluar $surat): bool
    {
        // K6: Dokumen final yang sudah berstatus SELESAI tidak boleh dirender ulang
        // secara otomatis karena perbedaan nama/signature kop atau updated_at.
        // Jika file fisik hilang dari disk, $finalQrRelativePath === null akan memicu self-healing secara otomatis.
        return false;
    }

    private function hasNewerSuratKeluarPdfRenderAssetThan(\Carbon\CarbonInterface $timestamp, ?SuratKeluar $surat = null): bool
    {
        $latestRenderAssetUpdatedAt = $this->latestSuratKeluarPdfRenderAssetUpdatedAt($surat);

        return $latestRenderAssetUpdatedAt !== null && $latestRenderAssetUpdatedAt->gt($timestamp);
    }

    private function latestSuratKeluarPdfRenderAssetUpdatedAt(?SuratKeluar $surat = null): ?\Illuminate\Support\Carbon
    {
        $paths = [
            resource_path('views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php'),
            app_path('Services/MemoHtmlSanitizer.php'),
        ];

        $targetDate = $surat ? $this->resolveKopDateForSuratKeluar($surat) : null;
        $activeKop = $targetDate !== null
            ? $this->kopSuratService->resolveKopForDate($targetDate)
            : $this->kopSuratService->resolveActiveKop();
        $activeKopPath = (string) ($activeKop['absolute_path'] ?? '');

        if ($activeKopPath !== '') {
            $paths[] = $activeKopPath;
        }

        $latestTimestamp = null;

        foreach ($paths as $path) {
            if (! is_string($path) || $path === '' || ! is_file($path)) {
                continue;
            }

            $modifiedAt = @filemtime($path);

            if ($modifiedAt === false) {
                continue;
            }

            $latestTimestamp = $latestTimestamp === null
                ? $modifiedAt
                : max($latestTimestamp, $modifiedAt);
        }

        return $latestTimestamp !== null
            ? \Illuminate\Support\Carbon::createFromTimestamp($latestTimestamp)
            : null;
    }

    private function buildExpectedFinalQrFilenameForCetak(SuratKeluar $surat): string
    {
        $nomorSurat = trim((string) ($surat->nomor_surat ?? ''));
        $kopSignature = $this->currentSuratKeluarKopFilenameSignature($surat);

        if ($nomorSurat === '' || strtoupper($nomorSurat) === 'DRAFT') {
            return 'surat-keluar-'.(int) $surat->id_surat_keluar.'-final-qr-'.$kopSignature.'.pdf';
        }

        $filename = str_replace('/', '-', $nomorSurat);
        $filename = preg_replace('/[^A-Za-z0-9.\-]+/', '-', $filename) ?? '';
        $filename = preg_replace('/-+/', '-', $filename) ?? '';
        $filename = trim($filename, '-.');

        if ($filename === '') {
            return 'surat-keluar-'.(int) $surat->id_surat_keluar.'-final-qr-'.$kopSignature.'.pdf';
        }

        return $filename.'-'.$kopSignature.'.pdf';
    }

    private function currentSuratKeluarKopFilenameSignature(?SuratKeluar $surat = null): string
    {
        $targetDate = $surat ? $this->resolveKopDateForSuratKeluar($surat) : null;
        $activeKop = $targetDate !== null
            ? $this->kopSuratService->resolveKopForDate($targetDate)
            : $this->kopSuratService->resolveActiveKop();

        if (($activeKop['is_default'] ?? false) === true) {
            return 'kop-default';
        }

        $kopId = (int) ($activeKop['id'] ?? 0);

        if ($kopId > 0) {
            return 'kop-'.$kopId;
        }

        $relativePath = trim((string) ($activeKop['relative_path'] ?? ''));

        return $relativePath !== ''
            ? 'kop-'.substr(md5($relativePath), 0, 8)
            : 'kop-default';
    }

    public function editIsi(int $id): View
    {
        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
        $surat = SuratKeluar::where('id_surat_keluar', $id)
            ->whereIn('pembuat_id', $allowedCreatorIds)
            ->firstOrFail();
        $this->ensureCreatorMayEditSuratKeluar($surat);

        return view('suratkeluar.edit_isi', compact('surat'));
    }

    public function updateIsi(Request $request, int $id): RedirectResponse
    {
        $startedAt = microtime(true);
        $request->validate([
            'isi_surat' => ['nullable', 'string'],
        ]);
        $validateCompletedAt = microtime(true);

        $result = DB::transaction(function () use ($request, $id): array {
            $sanitizeStartedAt = microtime(true);
            $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
            $surat = SuratKeluar::where('id_surat_keluar', $id)
                ->whereIn('pembuat_id', $allowedCreatorIds)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCreatorMayEditSuratKeluar($surat);

            if ($this->isSuratKeluarIsiReadOnly($surat, skipFinalArtifactChecksForNonFinal: true)) {
                throw new HttpResponseException(
                    back()->with('error', 'Isi surat tidak dapat diubah karena surat sudah ditandatangani/final.')
                );
            }

            $oldIsiSurat = (string) ($surat->isi_surat ?? '');
            $newIsiSuratSanitized = $this->normalizeSubmittedIsiSurat($request->input('isi_surat', ''));
            $oldIsiSuratComparable = $oldIsiSurat === $newIsiSuratSanitized
                ? $oldIsiSurat
                : $this->normalizeStoredIsiSurat($oldIsiSurat);
            $sanitizeCompletedAt = microtime(true);
            $oldHash = hash('sha256', $oldIsiSuratComparable);
            $newHash = hash('sha256', $newIsiSuratSanitized);
            $changed = ! hash_equals($oldHash, $newHash);

            $saveStartedAt = microtime(true);
            Log::info('Surat keluar isi update audit', [
                'surat_keluar_id' => (int) $surat->id_surat_keluar,
                'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                'old_hash' => $oldHash,
                'new_hash' => $newHash,
                'changed' => $changed,
                'sanitize_ms' => round(($sanitizeCompletedAt - $sanitizeStartedAt) * 1000, 2),
            ]);

            if (! $changed) {
                return [
                    'changed' => false,
                    'verified' => true,
                    'sanitize_ms' => ($sanitizeCompletedAt - $sanitizeStartedAt) * 1000,
                    'db_save_ms' => 0.0,
                ];
            }

            $surat->forceFill([
                'isi_surat' => $newIsiSuratSanitized,
            ])->save();

            return [
                'changed' => true,
                'verified' => true,
                'sanitize_ms' => ($sanitizeCompletedAt - $sanitizeStartedAt) * 1000,
                'db_save_ms' => (microtime(true) - $saveStartedAt) * 1000,
            ];
        });

        if (! $result['changed']) {
            $response = redirect()
                ->route('kotakproses.suratkeluar.show', $id)
                ->with('info', 'Tidak ada perubahan pada isi surat.');
            Log::info('surat_keluar.update_isi_timing', [
                'surat_keluar_id' => $id,
                'status' => 'no_change',
                'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
                'sanitize_ms' => round($result['sanitize_ms'] ?? 0, 2),
                'db_save_ms' => round($result['db_save_ms'] ?? 0, 2),
                'relation_sync_ms' => 0,
                'attachment_ms' => 0,
                'redirect_prepare_ms' => 0,
                'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ]);

            return $response;
        }

        if (! $result['verified']) {
            return redirect()
                ->route('suratkeluar.edit.isi', $id)
                ->withInput()
                ->with('error', 'Isi surat gagal diperbarui. Silakan coba lagi.');
        }

        $response = redirect()
            ->route('kotakproses.suratkeluar.show', $id)
            ->with('success', 'Isi surat berhasil diperbarui.');
        Log::info('surat_keluar.update_isi_timing', [
            'surat_keluar_id' => $id,
            'status' => 'success',
            'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
            'sanitize_ms' => round($result['sanitize_ms'] ?? 0, 2),
            'db_save_ms' => round($result['db_save_ms'] ?? 0, 2),
            'relation_sync_ms' => 0,
            'attachment_ms' => 0,
            'redirect_prepare_ms' => 0,
            'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return $response;
    }

    private function normalizeFormatSurat(?string $format): ?string
    {
        if (! $format) {
            return null;
        }

        if ($format === 'Surat kepada External' || $format === 'Surat kepada Eksternal') {
            return 'external';
        }

        if ($format === 'Surat kepada Internal') {
            return 'internal';
        }

        if (in_array($format, ['internal', 'external'], true)) {
            return $format;
        }

        return null;
    }

    public function updateTujuan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'tujuan_internal' => ['nullable', 'array'],
            'tujuan_internal.*' => [function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = trim((string) $value);

                if ($normalized === self::INTERNAL_ALL_EMPLOYEE_SHS) {
                    return;
                }

                if (str_starts_with($normalized, 'custom:')) {
                    $customText = trim(substr($normalized, 7));
                    if ($customText === '') {
                        $fail('Nama tujuan custom tidak boleh kosong.');
                    } elseif (mb_strlen($customText) > 2000) {
                        $fail('Nama tujuan custom maksimal 2000 karakter.');
                    }

                    return;
                }

                if (! ctype_digit($normalized)) {
                    if (mb_strlen($normalized) > 2000) {
                        $fail('Nama tujuan custom maksimal 2000 karakter.');
                    }

                    return;
                }

                if (! $this->assignmentOptionExists((int) $normalized)) {
                    $fail('Tujuan Internal yang dipilih tidak valid.');
                }
            }],
            'tujuan_eksternal' => ['nullable', 'string', 'max:2000'],
            'tujuan_internal_custom' => ['nullable', 'string', 'max:2000'],
            'tujuan_surat' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Tujuan surat gagal diperbarui.');
        }

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->ensureCreatorMayEditSuratKeluar($surat);
                $isExternal = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

                $selectedTujuanInternal = collect($request->input('tujuan_internal', []))
                    ->map(static fn ($value): string => trim((string) $value))
                    ->filter()
                    ->unique()
                    ->values();

                $hasAllEmployeeShs = $selectedTujuanInternal->contains(self::INTERNAL_ALL_EMPLOYEE_SHS);

                $tujuanInternalAssignmentIds = $selectedTujuanInternal
                    ->reject(static fn (string $value): bool => $value === self::INTERNAL_ALL_EMPLOYEE_SHS)
                    ->filter(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
                    ->map(static fn ($id) => (int) $id)
                    ->filter(static fn (int $id) => $id > 0)
                    ->unique()
                    ->values();

                $customFromTujuanInternal = $selectedTujuanInternal
                    ->reject(static fn (string $value): bool => $value === self::INTERNAL_ALL_EMPLOYEE_SHS || (ctype_digit($value) && ! str_starts_with($value, 'custom:')))
                    ->map(static function (string $value): string {
                        return str_starts_with($value, 'custom:') ? trim(substr($value, 7)) : trim($value);
                    })
                    ->filter()
                    ->values()
                    ->all();

                $tujuanInternalCustomItems = $this->uniqueTextItems(array_merge(
                    $this->splitTextareaLines($request->input('tujuan_internal_custom')),
                    $customFromTujuanInternal
                ));
                $tujuanEksternalItems = $isExternal
                    ? $this->uniqueTextItems(array_merge(
                        $this->splitLines($request->input('tujuan_eksternal')),
                        $customFromTujuanInternal
                    ))
                    : [];

                if ($isExternal && $tujuanInternalAssignmentIds->isEmpty() && empty($tujuanEksternalItems) && $request->filled('tujuan_surat')) {
                    $tujuanEksternalItems = $this->splitLines($request->input('tujuan_surat'));
                }

                $internalAssignments = $this->activeAssignmentsInInputOrder($tujuanInternalAssignmentIds->all());
                if (! $isExternal) {
                    $internalAssignments = $internalAssignments->sortBy(function ($assignment): array {
                        return \App\Support\JabatanOrder::sortKey(
                            $assignment->displayJabatanLabel(),
                            $assignment->karyawan?->nama_karyawan
                        );
                    })->values();
                    $tujuanInternalAssignmentIds = $internalAssignments->pluck('id')->values();
                }
                $internalKaryawan = $this->karyawansFromAssignments($internalAssignments);

                $tujuanItems = $isExternal
                    ? array_merge($internalKaryawan->pluck('nama_karyawan')->all(), $tujuanEksternalItems)
                    : $this->uniqueTextItems(array_merge(
                        $hasAllEmployeeShs ? [self::INTERNAL_ALL_EMPLOYEE_SHS_LABEL] : [],
                        $internalKaryawan->pluck('nama_karyawan')->all(),
                        $tujuanInternalCustomItems
                    ));
                $tujuanManualItems = $isExternal
                    ? $tujuanEksternalItems
                    : $this->uniqueTextItems(array_merge(
                        $hasAllEmployeeShs ? [self::INTERNAL_ALL_EMPLOYEE_SHS_LABEL] : [],
                        $tujuanInternalCustomItems
                    ));

                $this->syncPenerimaRows($surat, $internalAssignments, $tujuanManualItems);

                $this->enterpriseProducer->syncRecipients(
                    $surat,
                    $tujuanInternalAssignmentIds->all(),
                    $tujuanManualItems
                );

                $surat->update([
                    'tujuan_surat' => $isExternal
                        ? $this->buildJoinedValue($tujuanItems)
                        : $this->buildMultilineValue($tujuanItems),
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Tujuan surat gagal diperbarui.');
        }

        return back()->with('success', 'Tujuan surat berhasil diperbarui.');
    }

    public function updateTujuanUrutan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'order_type' => ['nullable', 'string', 'in:document_recipient,penerima,text'],
            'order_ids' => ['nullable', 'array'],
            'order_ids.*' => ['integer'],
            'order_texts' => ['nullable', 'array'],
            'order_texts.*' => ['string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Urutan tujuan surat gagal diperbarui.');
        }

        try {
            $changed = DB::transaction(function () use ($request, $id): bool {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureCreatorMayEditSuratKeluar($surat);

                if (! in_array((string) $surat->status_surat, [
                    SuratKeluar::STATUS_DRAFT,
                    SuratKeluar::STATUS_REVISI,
                ], true)) {
                    throw new HttpResponseException(
                        back()->with('warning', 'Urutan tujuan hanya dapat diubah pada status Draft dan Revisi.')
                    );
                }

                $isExternal = in_array(
                    $surat->format_surat,
                    ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
                    true
                );

                $orderType = (string) $request->input('order_type', 'text');
                $orderIds = collect($request->input('order_ids', []))
                    ->map(static fn ($orderId): int => (int) $orderId)
                    ->filter(static fn (int $orderId): bool => $orderId > 0)
                    ->values();
                $orderTexts = collect($request->input('order_texts', []))
                    ->map(static fn ($txt): string => trim((string) $txt))
                    ->filter(static fn (string $txt): bool => $txt !== '')
                    ->values();

                if ($orderIds->isEmpty() && $orderTexts->isEmpty()) {
                    return false;
                }

                $docId = (int) $surat->id_surat_keluar;
                $docRecipients = DocumentRecipient::query()
                    ->where('document_type', 'surat_keluar')
                    ->where('document_id', $docId)
                    ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                    ->lockForUpdate()
                    ->get();

                $currentPenerima = SuratKeluarPenerima::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->lockForUpdate()
                    ->get();

                // 1. If document_recipients are present and ordered
                if ($orderType === 'document_recipient' && $docRecipients->isNotEmpty() && $orderIds->isNotEmpty()) {
                    $docRecipientsById = $docRecipients->keyBy('id');
                    $orderedDocRecipients = $orderIds
                        ->map(static fn (int $orderId) => $docRecipientsById->get($orderId))
                        ->filter()
                        ->values();

                    if ($orderedDocRecipients->isNotEmpty()) {
                        // Two-phase update to prevent unique constraint violation (tdr_document_role_sequence_unique) on sequence swap
                        foreach ($orderedDocRecipients as $index => $docRec) {
                            DB::table('tb_document_recipients')
                                ->where('id', $docRec->id)
                                ->update(['sequence' => 10000 + $index + 1]);
                        }
                        foreach ($orderedDocRecipients as $index => $docRec) {
                            DB::table('tb_document_recipients')
                                ->where('id', $docRec->id)
                                ->update(['sequence' => $index + 1]);
                        }

                        // Align tb_penerima_surat_keluar to match document recipients order (both assignment & manual)
                        if ($currentPenerima->isNotEmpty()) {
                            $remainingPenerima = $currentPenerima->all();
                            $reorderedPenerima = [];

                            foreach ($orderedDocRecipients as $docRec) {
                                $foundIndex = null;
                                foreach ($remainingPenerima as $idx => $p) {
                                    $karyawanId = (int) ($docRec->assignment?->karyawan_id ?? 0);
                                    if ($karyawanId > 0 && (int) $p->id_karyawan === $karyawanId) {
                                        $foundIndex = $idx;
                                        break;
                                    }
                                    if ($docRec->assignment_id && (int) ($p->assignment_id ?? 0) === (int) $docRec->assignment_id) {
                                        $foundIndex = $idx;
                                        break;
                                    }
                                    $label = trim((string) ($docRec->manual_label ?? $docRec->display_label ?? ''));
                                    if ($label !== '') {
                                        $pNama = trim((string) ($p->nama_penerima ?? ''));
                                        $pManual = trim((string) ($p->manual_label ?? ''));
                                        $pDisplay = trim((string) ($p->display_label ?? ''));
                                        if (mb_strtolower($pNama) === mb_strtolower($label)
                                            || mb_strtolower($pManual) === mb_strtolower($label)
                                            || mb_strtolower($pDisplay) === mb_strtolower($label)) {
                                            $foundIndex = $idx;
                                            break;
                                        }
                                    }
                                }
                                if ($foundIndex !== null) {
                                    $reorderedPenerima[] = $remainingPenerima[$foundIndex];
                                    array_splice($remainingPenerima, $foundIndex, 1);
                                }
                            }
                            $reorderedPenerima = array_merge($reorderedPenerima, $remainingPenerima);

                            if (! empty($reorderedPenerima)) {
                                $surat->penerima()->delete();
                                foreach ($reorderedPenerima as $row) {
                                    $attributes = $row->toArray();
                                    unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);
                                    $surat->penerima()->create($attributes);
                                }
                            }
                        }
                    }
                } elseif ($orderType === 'penerima' && $currentPenerima->isNotEmpty() && $orderIds->isNotEmpty()) {
                    $penerimaById = $currentPenerima->keyBy('id');
                    $orderedPenerima = $orderIds
                        ->map(static fn (int $orderId) => $penerimaById->get($orderId))
                        ->filter()
                        ->values();

                    if ($orderedPenerima->isNotEmpty()) {
                        $surat->penerima()->delete();
                        foreach ($orderedPenerima as $row) {
                            $attributes = $row->toArray();
                            unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);
                            $surat->penerima()->create($attributes);
                        }

                        // Also align DocumentRecipient sequences if any exist
                        if ($docRecipients->isNotEmpty()) {
                            $remainingDocRec = $docRecipients->all();
                            $seq = 1;
                            foreach ($orderedPenerima as $p) {
                                foreach ($remainingDocRec as $idx => $dr) {
                                    $karyawanId = (int) ($dr->assignment?->karyawan_id ?? 0);
                                    $match = false;
                                    if ($karyawanId > 0 && (int) $p->id_karyawan === $karyawanId) {
                                        $match = true;
                                    } elseif ($dr->assignment_id && (int) ($p->assignment_id ?? 0) === (int) $dr->assignment_id) {
                                        $match = true;
                                    } else {
                                        $drLabel = mb_strtolower(trim((string) ($dr->manual_label ?? $dr->display_label ?? '')));
                                        $pLabel = mb_strtolower(trim((string) ($p->nama_penerima ?? $p->manual_label ?? $p->display_label ?? '')));
                                        if ($drLabel !== '' && $drLabel === $pLabel) {
                                            $match = true;
                                        }
                                    }
                                    if ($match) {
                                        DB::table('tb_document_recipients')
                                            ->where('id', $dr->id)
                                            ->update(['sequence' => $seq++]);
                                        array_splice($remainingDocRec, $idx, 1);
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }

                // 2. Update tb_surat_keluar.tujuan_surat text
                if ($orderTexts->isNotEmpty()) {
                    $surat->update([
                        'tujuan_surat' => $isExternal
                            ? $this->buildJoinedValue($orderTexts->all())
                            : $this->buildMultilineValue($orderTexts->all()),
                    ]);
                }

                return true;
            });
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Urutan tujuan surat gagal diperbarui.');
        }

        return back()->with('success', 'Urutan tujuan surat berhasil diperbarui.');
    }

    public function updateTembusan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'tembusan_ids' => ['nullable', 'array'],
            'tembusan_ids.*' => [function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = trim((string) $value);

                if (str_starts_with($normalized, 'custom:')) {
                    $customText = trim(substr($normalized, 7));
                    if ($customText === '') {
                        $fail('Nama tembusan custom tidak boleh kosong.');
                    } elseif (mb_strlen($customText) > 2000) {
                        $fail('Nama tembusan custom maksimal 2000 karakter.');
                    }

                    return;
                }

                if (! ctype_digit($normalized)) {
                    if (mb_strlen($normalized) > 2000) {
                        $fail('Nama tembusan custom maksimal 2000 karakter.');
                    }

                    return;
                }

                if (! $this->assignmentOptionExists((int) $normalized)) {
                    $fail('Tembusan yang dipilih tidak valid.');
                }
            }],
            'tembusan_eksternal' => ['nullable', 'string'],
            'tembusan_internal_custom' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Tembusan surat gagal diperbarui.');
        }

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->ensureCreatorMayEditSuratKeluar($surat);

                $selectedTembusan = collect($request->input('tembusan_ids', []))
                    ->map(static fn ($value): string => trim((string) $value))
                    ->filter()
                    ->unique()
                    ->values();

                $tembusanAssignmentIds = $selectedTembusan
                    ->filter(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
                    ->map(static fn ($id): int => (int) $id)
                    ->filter(static fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values();

                if (! in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true)) {
                    $tembusanAssignments = $this->activeAssignmentsInInputOrder($tembusanAssignmentIds->all());
                    $tembusanAssignments = $tembusanAssignments->sortBy(function ($assignment): array {
                        return \App\Support\JabatanOrder::sortKey(
                            $assignment->displayJabatanLabel(),
                            $assignment->karyawan?->nama_karyawan
                        );
                    })->values();
                    $tembusanAssignmentIds = $tembusanAssignments->pluck('id')->values();
                }

                $customFromTembusan = $selectedTembusan
                    ->reject(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
                    ->map(static function (string $value): string {
                        return str_starts_with($value, 'custom:') ? trim(substr($value, 7)) : trim($value);
                    })
                    ->filter()
                    ->values()
                    ->all();

                $customSeen = [];
                $tembusanInternalCustomItems = [];
                foreach (array_merge(
                    $customFromTembusan,
                    $this->splitTextareaLines($request->input('tembusan_internal_custom'))
                ) as $item) {
                    $cleanItem = trim((string) $item);
                    $key = mb_strtolower(preg_replace('/\s+/', ' ', $cleanItem));
                    if ($cleanItem === '' || isset($customSeen[$key])) {
                        continue;
                    }
                    $customSeen[$key] = true;
                    $tembusanInternalCustomItems[] = $cleanItem;
                }

                $suratUpdatePayload = [];
                if (Schema::hasColumn('tb_surat_keluar', 'tembusan_internal')) {
                    $suratUpdatePayload['tembusan_internal'] = ! empty($tembusanInternalCustomItems)
                        ? implode("\n", $tembusanInternalCustomItems)
                        : null;
                }
                if (Schema::hasColumn('tb_surat_keluar', 'tembusan_eksternal')) {
                    $suratUpdatePayload['tembusan_eksternal'] = ! empty($request->input('tembusan_eksternal'))
                        ? trim((string) $request->input('tembusan_eksternal'))
                        : null;
                }
                if (! empty($suratUpdatePayload)) {
                    $surat->update($suratUpdatePayload);
                }

                $this->syncTembusan($surat, $tembusanAssignmentIds->all());

                $this->enterpriseProducer->syncCc(
                    $surat,
                    $tembusanAssignmentIds->all(),
                    array_merge(
                        $tembusanInternalCustomItems,
                        $this->splitLines($request->input('tembusan_eksternal'))
                    )
                );
            });
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Tembusan surat gagal diperbarui.');
        }

        return back()->with('success', 'Tembusan surat berhasil diperbarui.');
    }

    public function updateTembusanUrutan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'order_type' => ['nullable', 'string', 'in:document_recipient,tembusan_item,text'],
            'order_ids' => ['nullable', 'array'],
            'order_ids.*' => ['integer'],
            'order_texts' => ['nullable', 'array'],
            'order_texts.*' => ['string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Urutan tembusan surat gagal diperbarui.');
        }

        try {
            $changed = DB::transaction(function () use ($request, $id): bool {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureCreatorMayEditSuratKeluar($surat);

                if (! in_array((string) $surat->status_surat, [
                    SuratKeluar::STATUS_DRAFT,
                    SuratKeluar::STATUS_REVISI,
                ], true)) {
                    throw new HttpResponseException(
                        back()->with('warning', 'Urutan tembusan hanya dapat diubah pada status Draft dan Revisi.')
                    );
                }

                $isExternal = in_array(
                    $surat->format_surat,
                    ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
                    true
                );

                $orderType = (string) $request->input('order_type', 'text');
                $orderIds = collect($request->input('order_ids', []))
                    ->map(static fn ($orderId): int => (int) $orderId)
                    ->filter(static fn (int $orderId): bool => $orderId > 0)
                    ->values();
                $orderTexts = collect($request->input('order_texts', []))
                    ->map(static fn ($txt): string => trim((string) $txt))
                    ->filter(static fn (string $txt): bool => $txt !== '')
                    ->values();

                if ($orderIds->isEmpty() && $orderTexts->isEmpty()) {
                    return false;
                }

                $docId = (int) $surat->id_surat_keluar;
                $docRecipients = DocumentRecipient::query()
                    ->where('document_type', 'surat_keluar')
                    ->where('document_id', $docId)
                    ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                    ->lockForUpdate()
                    ->get();

                $currentTembusan = TembusanSuratKeluar::query()
                    ->where('id_surat_keluar', $surat->id_surat_keluar)
                    ->lockForUpdate()
                    ->get();

                // 1. If document_recipients exist for tembusan
                if ($orderType === 'document_recipient' && $docRecipients->isNotEmpty() && $orderIds->isNotEmpty()) {
                    $docRecipientsById = $docRecipients->keyBy('id');
                    $orderedDocRecipients = $orderIds
                        ->map(static fn (int $orderId) => $docRecipientsById->get($orderId))
                        ->filter()
                        ->values();

                    if ($orderedDocRecipients->isNotEmpty()) {
                        // Two-phase update to prevent unique constraint violation (tdr_document_role_sequence_unique) on sequence swap
                        foreach ($orderedDocRecipients as $index => $docRec) {
                            DB::table('tb_document_recipients')
                                ->where('id', $docRec->id)
                                ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                                ->update(['sequence' => 10000 + $index + 1]);
                        }
                        foreach ($orderedDocRecipients as $index => $docRec) {
                            DB::table('tb_document_recipients')
                                ->where('id', $docRec->id)
                                ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                                ->update(['sequence' => $index + 1]);
                        }

                        // Align tb_tembusan_suratkeluar to match document recipients order
                        if ($currentTembusan->isNotEmpty()) {
                            $remainingTembusan = $currentTembusan->all();
                            $reorderedTembusan = [];

                            foreach ($orderedDocRecipients as $docRec) {
                                $foundIndex = null;
                                foreach ($remainingTembusan as $idx => $t) {
                                    $karyawanId = (int) ($docRec->assignment?->karyawan_id ?? 0);
                                    if ($karyawanId > 0 && (int) $t->id_karyawan === $karyawanId) {
                                        $foundIndex = $idx;
                                        break;
                                    }
                                    if ($docRec->assignment_id && (int) ($t->assignment_id ?? 0) === (int) $docRec->assignment_id) {
                                        $foundIndex = $idx;
                                        break;
                                    }
                                }
                                if ($foundIndex !== null) {
                                    $reorderedTembusan[] = $remainingTembusan[$foundIndex];
                                    array_splice($remainingTembusan, $foundIndex, 1);
                                }
                            }
                            $reorderedTembusan = array_merge($reorderedTembusan, $remainingTembusan);

                            if (! empty($reorderedTembusan)) {
                                TembusanSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->delete();
                                foreach ($reorderedTembusan as $row) {
                                    $attributes = $row->toArray();
                                    unset($attributes['id_tembusan_suratkeluar'], $attributes['created_at'], $attributes['updated_at']);
                                    TembusanSuratKeluar::create($attributes);
                                }
                            }
                        }
                    }
                } elseif ($orderType === 'tembusan_item' && $currentTembusan->isNotEmpty() && $orderIds->isNotEmpty()) {
                    $tembusanById = $currentTembusan->keyBy('id_tembusan_suratkeluar');
                    $orderedTembusan = $orderIds
                        ->map(static fn (int $orderId) => $tembusanById->get($orderId))
                        ->filter()
                        ->values();

                    if ($orderedTembusan->isNotEmpty()) {
                        TembusanSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->delete();
                        foreach ($orderedTembusan as $row) {
                            $attributes = $row->toArray();
                            unset($attributes['id_tembusan_suratkeluar'], $attributes['created_at'], $attributes['updated_at']);
                            TembusanSuratKeluar::create($attributes);
                        }

                        if ($docRecipients->isNotEmpty()) {
                            $remainingDocRec = $docRecipients->all();
                            $matchedDocRecIds = [];
                            foreach ($orderedTembusan as $t) {
                                foreach ($remainingDocRec as $idx => $dr) {
                                    $karyawanId = (int) ($dr->assignment?->karyawan_id ?? 0);
                                    if ($karyawanId > 0 && (int) $t->id_karyawan === $karyawanId) {
                                        $matchedDocRecIds[] = $dr->id;
                                        array_splice($remainingDocRec, $idx, 1);
                                        break;
                                    }
                                }
                            }
                            foreach ($matchedDocRecIds as $idx => $drId) {
                                DB::table('tb_document_recipients')
                                    ->where('id', $drId)
                                    ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                                    ->update(['sequence' => 10000 + $idx + 1]);
                            }
                            foreach ($matchedDocRecIds as $idx => $drId) {
                                DB::table('tb_document_recipients')
                                    ->where('id', $drId)
                                    ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                                    ->update(['sequence' => $idx + 1]);
                            }
                        }
                    }
                }

                // 2. Update multiline tembusan texts if appropriate
                if ($orderTexts->isNotEmpty()) {
                    if ($isExternal && Schema::hasColumn('tb_surat_keluar', 'tembusan_eksternal')) {
                        $extLines = $orderTexts->filter(static fn (string $line): bool => \App\Support\JabatanOrder::rankJabatan($line) >= 9000)->values();
                        if ($extLines->isNotEmpty()) {
                            $surat->update(['tembusan_eksternal' => implode("\n", $extLines->all())]);
                        }
                    } elseif (! $isExternal && Schema::hasColumn('tb_surat_keluar', 'tembusan_internal')) {
                        $customLines = $orderTexts->filter(static fn (string $line): bool => \App\Support\JabatanOrder::rankJabatan($line) >= 9000)->values();
                        if ($customLines->isNotEmpty()) {
                            $surat->update(['tembusan_internal' => implode("\n", $customLines->all())]);
                        }
                    }
                }

                return true;
            });
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Urutan tembusan surat gagal diperbarui.');
        }

        return back()->with('success', 'Urutan tembusan surat berhasil diperbarui.');
    }

    public function updateSifat(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'sifat_surat' => ['required', 'in:Umum,Rahasia'],
        ]);

        $this->updateDraftSurat($id, [
            'sifat_surat' => $request->input('sifat_surat'),
        ]);

        return back()->with('success', 'Sifat surat berhasil diperbarui.');
    }

    public function updatePerihal(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'perihal' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Perihal surat gagal diperbarui.');
        }

        try {
            $this->updateDraftSurat($id, [
                'perihal' => $request->input('perihal'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Perihal surat gagal diperbarui.');
        }

        return back()->with('success', 'Perihal surat berhasil diperbarui.');
    }

    public function updatePemeriksa(Request $request, int $id): RedirectResponse
    {
        $startedAt = microtime(true);
        $updatePemeriksaMs = 0.0;
        $redirectMs = 0.0;
        $sqlQueryCount = 0;
        $sqlTotalMs = 0.0;
        DB::flushQueryLog();
        DB::enableQueryLog();

        $validator = Validator::make($request->all(), [
            'pemeriksa_ids' => ['nullable', 'array', 'min:1'],
            'pemeriksa_ids.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_ids_ordered' => ['nullable', 'array'],
            'pemeriksa_ids_ordered.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Urutan pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_id' => ['nullable', 'integer'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Pemeriksa gagal diperbarui.');
        }

        $validated = $validator->validated();

        $rawRequestedPemeriksaIds = $this->rawRequestedPemeriksaIds(
            $validated['pemeriksa_ids_ordered'] ?? [],
            $validated['pemeriksa_ids'] ?? [],
            $validated['pemeriksa_id'] ?? null
        );

        $duplicatePemeriksaIds = $rawRequestedPemeriksaIds
            ->countBy()
            ->filter(static fn (int $count): bool => $count > 1)
            ->keys()
            ->values();

        if ($duplicatePemeriksaIds->isNotEmpty()) {
            DB::disableQueryLog();
            DB::flushQueryLog();

            return back()
                ->withErrors(['pemeriksa_ids' => 'Pemeriksa duplikat tidak diperbolehkan.'])
                ->withInput()
                ->with('error', 'Pemeriksa gagal diperbarui.');
        }

        $selectedPemeriksaAssignmentIds = $rawRequestedPemeriksaIds
            ->map(static fn ($pemeriksaId): int => (int) $pemeriksaId)
            ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
            ->values();

        if ($selectedPemeriksaAssignmentIds->isEmpty()) {
            return back()
                ->withErrors(['pemeriksa_ids' => 'Pilih minimal satu pemeriksa.'])
                ->withInput()
                ->with('error', 'Pemeriksa gagal diperbarui.');
        }

        try {
            $updateStartedAt = microtime(true);
            $changed = DB::transaction(function () use ($id, $selectedPemeriksaAssignmentIds): bool {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->ensureCreatorMayEditSuratKeluar($surat);
                $surat->loadMissing('pembuat.jabatan');

                $orderedPemeriksaAssignmentIds = $selectedPemeriksaAssignmentIds->values();
                $orderedPemeriksaKaryawanIds = $this->activeAssignmentsInInputOrder($orderedPemeriksaAssignmentIds->all())
                    ->pluck('karyawan_id')
                    ->map(static fn ($id): int => (int) $id)
                    ->values();

                $currentPemeriksaIds = $this->currentPemeriksaIdsFromDatabase($surat);

                if ($currentPemeriksaIds->values()->all() === $orderedPemeriksaAssignmentIds->values()->all()) {
                    return false;
                }

                $payload = [
                    'pemeriksa_id' => $orderedPemeriksaKaryawanIds->first(),
                ];

                if (Schema::hasColumn('tb_surat_keluar', 'pemeriksa_ids')) {
                    $payload['pemeriksa_ids'] = $orderedPemeriksaKaryawanIds->all();
                }

                if (in_array((string) $surat->status_surat, [
                    SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                    SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                    SuratKeluar::STATUS_MENUNGGU_TTD,
                ], true)) {
                    $payload['status_surat'] = SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN;
                }

                $surat->update($payload);

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $this->syncSuratKeluarPemeriksaRelations($surat, $orderedPemeriksaAssignmentIds->all());
                }

                $this->enterpriseProducer->syncActors(
                    $surat,
                    $surat->pembuat ?? Auth::user(),
                    $orderedPemeriksaAssignmentIds->all(),
                    $this->currentSignerAssignmentId($surat)
                );

                if ($orderedPemeriksaKaryawanIds->isNotEmpty()) {
                    rescue(static fn () => event(new SuratKeluarNotificationUpdated(
                        userId: (int) $orderedPemeriksaKaryawanIds->first(),
                        title: 'Notifikasi Surat Keluar',
                        message: 'Surat Keluar menunggu persetujuan Anda.',
                        url: route('kotakproses.suratkeluar.persetujuan')
                    )), report: static fn (\Throwable $e) => report($e));
                }

                return true;
            });
            $updatePemeriksaMs = (microtime(true) - $updateStartedAt) * 1000;
            $queryLog = DB::getQueryLog();
            $sqlQueryCount = count($queryLog);
            $sqlTotalMs = collect($queryLog)->sum('time');
        } catch (\Throwable $e) {
            report($e);

            $queryLog = DB::getQueryLog();
            $sqlQueryCount = count($queryLog);
            $sqlTotalMs = collect($queryLog)->sum('time');

            Log::error('surat_keluar.update_pemeriksa_failed', [
                'surat_keluar_id' => $id,
                'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                'update_pemeriksa_ms' => round($updatePemeriksaMs, 2),
                'redirect_ms' => round($redirectMs, 2),
                'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
                'sql_query_count' => $sqlQueryCount,
                'sql_total_ms' => round($sqlTotalMs, 2),
                'exception' => $e->getMessage(),
            ]);
            DB::disableQueryLog();
            DB::flushQueryLog();

            return back()
                ->withInput()
                ->with('error', 'Pemeriksa gagal diperbarui.');
        }

        if (! $changed) {
            $redirectStartedAt = microtime(true);
            $response = back()->with('info', 'Tidak ada perubahan pemeriksa.');
            $redirectMs = (microtime(true) - $redirectStartedAt) * 1000;

            Log::info('surat_keluar.update_pemeriksa_timing', [
                'surat_keluar_id' => $id,
                'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                'result' => 'no_change',
                'update_pemeriksa_ms' => round($updatePemeriksaMs, 2),
                'redirect_ms' => round($redirectMs, 2),
                'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
                'sql_query_count' => $sqlQueryCount,
                'sql_total_ms' => round($sqlTotalMs, 2),
            ]);
            DB::disableQueryLog();
            DB::flushQueryLog();

            return $response;
        }

        $redirectStartedAt = microtime(true);
        $response = back()->with('success', 'Pemeriksa berhasil diperbarui.');
        $redirectMs = (microtime(true) - $redirectStartedAt) * 1000;

        Log::info('surat_keluar.update_pemeriksa_timing', [
            'surat_keluar_id' => $id,
            'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
            'result' => 'updated',
            'update_pemeriksa_ms' => round($updatePemeriksaMs, 2),
            'redirect_ms' => round($redirectMs, 2),
            'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            'sql_query_count' => $sqlQueryCount,
            'sql_total_ms' => round($sqlTotalMs, 2),
        ]);
        DB::disableQueryLog();
        DB::flushQueryLog();

        return $response;
    }

    public function updatePemeriksaUrutan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'pemeriksa_order_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_order_ids.*' => ['integer'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        $requestedIds = collect($validator->validated()['pemeriksa_order_ids'] ?? [])
            ->map(static fn ($pemeriksaId): int => (int) $pemeriksaId)
            ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
            ->values();

        if ($requestedIds->isEmpty() || $requestedIds->unique()->count() !== $requestedIds->count()) {
            return back()
                ->withErrors(['pemeriksa_order_ids' => 'Urutan pemeriksa tidak valid.'])
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        try {
            $changed = DB::transaction(function () use ($id, $requestedIds): bool {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureCreatorMayEditSuratKeluar($surat);

                if (! in_array((string) $surat->status_surat, [
                    SuratKeluar::STATUS_DRAFT,
                    SuratKeluar::STATUS_REVISI,
                    SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                    SuratKeluar::STATUS_MENUNGGU_TTD,
                ], true)) {
                    throw new HttpResponseException(
                        back()->with('warning', 'Urutan pemeriksa hanya dapat diubah sampai tahap finalisasi.')
                    );
                }

                $currentRows = SuratKeluarPemeriksa::query()
                    ->where('surat_keluar_id', $surat->id_surat_keluar)
                    ->lockForUpdate()
                    ->orderBy('urutan')
                    ->get(['id', 'karyawan_id', 'urutan']);

                if ($currentRows->isEmpty()) {
                    throw ValidationException::withMessages([
                        'pemeriksa_order_ids' => 'Data pemeriksa belum tersedia di database.',
                    ]);
                }

                $currentIds = $currentRows
                    ->pluck('karyawan_id')
                    ->map(static fn ($pemeriksaId): int => (int) $pemeriksaId)
                    ->values();

                if (collect($currentIds->all())->sort()->values()->all() !== collect($requestedIds->all())->sort()->values()->all()) {
                    throw ValidationException::withMessages([
                        'pemeriksa_order_ids' => 'Daftar pemeriksa tidak boleh diubah dari modal urutan.',
                    ]);
                }

                $currentOrder = $currentIds->all();
                $newOrder = $requestedIds->values()->all();

                if ($currentOrder === $newOrder) {
                    return false;
                }

                $rowsByPemeriksaId = $currentRows->keyBy(static fn (SuratKeluarPemeriksa $row): int => (int) $row->karyawan_id);
                $temporaryOffset = $currentRows->count() + 1;

                foreach ($newOrder as $index => $pemeriksaId) {
                    $row = $rowsByPemeriksaId->get($pemeriksaId);

                    DB::table('tb_surat_keluar_pemeriksa')
                        ->where('id', $row->id)
                        ->update(['urutan' => $temporaryOffset + $index]);
                }

                foreach ($newOrder as $index => $pemeriksaId) {
                    $row = $rowsByPemeriksaId->get($pemeriksaId);

                    DB::table('tb_surat_keluar_pemeriksa')
                        ->where('id', $row->id)
                        ->update([
                            'urutan' => $index + 1,
                            'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_PENDING,
                            'catatan_pemeriksa' => null,
                            'tanggal_keputusan' => null,
                            'updated_at' => now(),
                        ]);
                }

                if (in_array((string) $surat->status_surat, [
                    SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                    SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
                    SuratKeluar::STATUS_MENUNGGU_TTD,
                ], true)) {
                    $surat->update([
                        'pemeriksa_id' => $newOrder[0] ?? $surat->pemeriksa_id,
                        'status_surat' => SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                    ]);
                }

                $surat->loadMissing('pembuat');

                $this->enterpriseProducer->syncActors(
                    $surat,
                    $surat->pembuat ?? Auth::user(),
                    $this->reviewerAssignmentIdsForKaryawanOrder($surat, $newOrder),
                    $this->currentSignerAssignmentId($surat)
                );

                return true;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        if (! $changed) {
            return back()->with('info', 'Tidak ada perubahan urutan pemeriksa.');
        }

        return back()->with('success', 'Urutan pemeriksa berhasil diperbarui.');
    }

    public function updatePenandatangan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'penandatangan_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Penandatangan yang dipilih tidak valid.');
                }
            }],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Penandatangan gagal diperbarui.');
        }

        $validated = $validator->validated();

        $warningMessage = null;

        try {
            DB::transaction(function () use ($id, $validated, &$warningMessage): void {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $surat = SuratKeluar::where('id_surat_keluar', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->ensureCreatorMayEditSuratKeluar($surat);

                $penandatanganAssignmentId = (int) $validated['penandatangan_id'];
                $penandatanganAssignment = $this->activeAssignment($penandatanganAssignmentId);
                $penandatanganId = (int) $penandatanganAssignment->karyawan_id;
                $kodeJabatanPenandatangan = $this->resolveKodeJabatanPenandatangan(
                    $penandatanganAssignmentId,
                    null
                );

                if (! GenerateNomorSurat::isValidKodeJabatan($kodeJabatanPenandatangan)) {
                    $warningMessage = 'Surat belum dapat diperbarui karena Kode Jabatan Penandatangan belum tersedia. Silakan pilih penandatangan yang memiliki kode jabatan atau lengkapi master kode jabatan terlebih dahulu.';

                    return;
                }

                $surat->update([
                    'penandatangan_id' => $penandatanganId,
                    'kode_jabatan_penandatangan' => $kodeJabatanPenandatangan,
                ]);

                $surat->loadMissing('pembuat');

                $this->enterpriseProducer->syncActors(
                    $surat,
                    $surat->pembuat ?? Auth::user(),
                    $this->currentReviewerAssignmentIds($surat),
                    $penandatanganAssignmentId
                );
            });
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Penandatangan gagal diperbarui.');
        }

        if ($warningMessage !== null) {
            return back()
                ->with('error', $warningMessage)
                ->withInput();
        }

        return back()->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function updateKodenaskah(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'kodenaskah_id' => ['nullable', 'integer'],
            'format_surat' => ['nullable', 'string'],
        ]);

        if ($request->filled('format_surat')) {
            $formatSurat = $this->normalizeFormatSurat($request->input('format_surat'));

            if ($formatSurat) {
                $this->updateDraftSurat($id, [
                    'format_surat' => $formatSurat,
                ]);

                return back()->with('success', 'Template format surat berhasil diperbarui.');
            }
        }

        if ($request->filled('kodenaskah_id')) {
            $this->updateDraftSurat($id, [
                'kodenaskah_id' => (int) $request->input('kodenaskah_id'),
            ]);

            return back()->with('success', 'Template format surat berhasil diperbarui.');
        }

        return back()->withErrors(['format_surat' => 'Format surat tidak valid.']);
    }

    private function resolveKodeJabatanPenandatangan(int $penandatanganId, ?string $fallback): ?string
    {
        if (! Schema::hasTable('tb_jabatan') || ! Schema::hasTable('tb_kodejabatan')) {
            return $fallback;
        }

        $penandatangan = JabatanAssignment::query()
            ->with('jabatan.kodeJabatan')
            ->whereKey($penandatanganId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        $kodeJabatan = $penandatangan?->jabatan?->kodeJabatan?->first()?->kode_jabatan;

        return $kodeJabatan ?: $fallback;
    }

    private function assignmentOptionExists(int $assignmentId): bool
    {
        if ($assignmentId <= 0 || ! Schema::hasTable('tb_jabatan_assignment')) {
            return false;
        }

        $assignment = JabatanAssignment::query()
            ->with('karyawan.level')
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        return $assignment instanceof JabatanAssignment
            && $assignment->karyawan instanceof Karyawan
            && ! $this->isSuperAdmin($assignment->karyawan);
    }

    private function currentActiveAssignment(Karyawan $karyawan): ?JabatanAssignment
    {
        $assignment = $karyawan->relationLoaded('currentAssignment')
            ? $karyawan->currentAssignment
            : $karyawan->currentAssignment()
                ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
                ->first();

        if (! $assignment instanceof JabatanAssignment) {
            return null;
        }

        return (string) $assignment->status === JabatanAssignment::STATUS_AKTIF
            ? $assignment
            : null;
    }

    private function backdateQuotaJabatanId(Karyawan $karyawan): int
    {
        $assignment = $this->currentActiveAssignment($karyawan);

        if (! $assignment instanceof JabatanAssignment || (int) ($assignment->jabatan_id ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'tanggal_surat' => 'Kuota backdate harus memakai assignment jabatan aktif.',
            ]);
        }

        return (int) $assignment->jabatan_id;
    }

    private function consumeSuratKeluarBackdateQuota(
        int $jabatanId,
        Karyawan $pelaku,
        SuratKeluar $surat
    ): void {
        $kuota = KuotaSuratKeluar::where('jabatan_id', $jabatanId)
            ->lockForUpdate()
            ->first();

        if (! $kuota || (int) $kuota->kuota <= 0) {
            throw ValidationException::withMessages([
                'tanggal_surat' => 'Kuota backdate tidak tersedia.',
            ]);
        }

        $kuotaSebelum = (int) $kuota->kuota;
        $kuota->decrement('kuota');
        $kuotaSesudah = (int) $kuota->fresh()->kuota;

        if ($kuotaSebelum <= $kuotaSesudah) {
            return;
        }

        HistoryKuotaBackdate::create([
            'modul' => 'surat_keluar',
            'aksi' => 'pakai',
            'jabatan_id' => $jabatanId,
            'kuota_sebelum' => $kuotaSebelum,
            'jumlah_perubahan' => -1,
            'kuota_sesudah' => $kuotaSesudah,
            'pelaku_id' => $pelaku->id_karyawan,
            'nomor_dokumen' => $surat->nomor_surat ?? null,
            'perihal' => $surat->perihal ?? null,
            'penandatangan_id' => $surat->penandatangan_id ?? null,
            'penandatangan_nama' => null,
            'keterangan' => 'Pemakaian kuota backdate surat keluar',
        ]);
    }

    private function activeAssignment(int $assignmentId): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Assignment aktif tidak ditemukan.',
            ]);
        }

        return $assignment;
    }

    private function activeAssignmentsInInputOrder(array $assignmentIds)
    {
        $ids = collect($assignmentIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $assignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
            ->whereIn('id', $ids->all())
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        if ($assignments->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Semua pilihan harus berupa assignment aktif yang valid.',
            ]);
        }

        return $ids
            ->map(static fn (int $id) => $assignments->get($id))
            ->values();
    }

    private function karyawansFromAssignments($assignments)
    {
        return collect($assignments)
            ->map(function (JabatanAssignment $assignment): ?Karyawan {
                $karyawan = $assignment->karyawan;

                if (! $karyawan instanceof Karyawan) {
                    return null;
                }

                if ($assignment->relationLoaded('jabatan') && $assignment->jabatan) {
                    $karyawan->setRelation('jabatan', $assignment->jabatan);
                    $karyawan->forceFill([
                        'jabatan_id' => $assignment->jabatan_id,
                    ]);
                }

                return $karyawan;
            })
            ->filter()
            ->values();
    }

    private function karyawanFromAssignment(?JabatanAssignment $assignment): ?Karyawan
    {
        if (! $assignment instanceof JabatanAssignment) {
            return null;
        }

        $karyawan = $assignment->karyawan;

        if (! $karyawan instanceof Karyawan) {
            return null;
        }

        if ($assignment->relationLoaded('jabatan') && $assignment->jabatan) {
            $karyawan->setRelation('jabatan', $assignment->jabatan);
            $karyawan->forceFill([
                'jabatan_id' => $assignment->jabatan_id,
            ]);
        }

        return $karyawan;
    }

    private function currentSignerAssignmentId(SuratKeluar $surat): int
    {
        $assignmentId = (int) DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', DocumentActor::ROLE_SIGNER)
            ->orderBy('actor_sequence')
            ->value('assignment_id');

        if ($assignmentId <= 0) {
            $assignmentId = (int) ($surat->penandatangan_assignment_id ?? 0);
        }

        if ($assignmentId <= 0 && (int) ($surat->penandatangan_id ?? 0) > 0) {
            $assignmentId = (int) JabatanAssignment::where('karyawan_id', (int) $surat->penandatangan_id)
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->value('id');
        }

        if ($assignmentId <= 0) {
            throw ValidationException::withMessages([
                'penandatangan_id' => 'Assignment penandatangan canonical belum tersedia. Simpan ulang dokumen melalui form utama terlebih dahulu.',
            ]);
        }

        return $assignmentId;
    }

    /**
     * @return array<int, int>
     */
    private function currentReviewerAssignmentIds(SuratKeluar $surat): array
    {
        $assignmentIds = DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', DocumentActor::ROLE_REVIEWER)
            ->orderBy('actor_sequence')
            ->pluck('assignment_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($assignmentIds === []) {
            throw ValidationException::withMessages([
                'pemeriksa_ids' => 'Assignment pemeriksa canonical belum tersedia. Simpan ulang dokumen melalui form utama terlebih dahulu.',
            ]);
        }

        return $assignmentIds;
    }

    /**
     * @param  array<int, int>  $karyawanOrder
     * @return array<int, int>
     */
    private function reviewerAssignmentIdsForKaryawanOrder(SuratKeluar $surat, array $karyawanOrder): array
    {
        $reviewerActors = DocumentActor::query()
            ->with('assignment')
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', DocumentActor::ROLE_REVIEWER)
            ->get();

        $assignmentIdByKaryawanId = $reviewerActors
            ->mapWithKeys(function (DocumentActor $actor): array {
                $assignment = $actor->assignment;

                if (! $assignment instanceof JabatanAssignment) {
                    return [];
                }

                return [(int) $assignment->karyawan_id => (int) $actor->assignment_id];
            });

        $orderedAssignmentIds = collect($karyawanOrder)
            ->map(static fn ($karyawanId): int => (int) $karyawanId)
            ->filter(static fn (int $karyawanId): bool => $karyawanId > 0)
            ->map(static fn (int $karyawanId) => $assignmentIdByKaryawanId->get($karyawanId))
            ->filter(static fn ($assignmentId): bool => (int) $assignmentId > 0)
            ->map(static fn ($assignmentId): int => (int) $assignmentId)
            ->values()
            ->all();

        if (count($orderedAssignmentIds) !== count($karyawanOrder)) {
            throw ValidationException::withMessages([
                'pemeriksa_order_ids' => 'Assignment pemeriksa canonical tidak lengkap. Simpan ulang dokumen melalui form utama terlebih dahulu.',
            ]);
        }

        return $orderedAssignmentIds;
    }

    public function updatePenandatanganLain(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'penandatangan_lain_id' => ['nullable', 'integer'],
        ]);

        $this->updateDraftSurat($id, [
            'penandatangan_lain_id' => $request->filled('penandatangan_lain_id')
                ? (int) $request->input('penandatangan_lain_id')
                : null,
        ]);

        return back()->with('success', 'Penandatangan lain berhasil diperbarui.');
    }

    public function updateAlamatTujuan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'alamat_tujuan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Alamat tujuan gagal diperbarui.');
        }

        try {
            $this->updateDraftSurat($id, [
                'alamat_tujuan' => $request->input('alamat_tujuan'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Alamat tujuan gagal diperbarui.');
        }

        return back()->with('success', 'Alamat tujuan berhasil diperbarui.');
    }

    public function updateNamaTempatTujuan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'nama_tempat_tujuan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Nama tempat tujuan gagal diperbarui.');
        }

        try {
            $this->updateDraftSurat($id, [
                'nama_tempat_tujuan' => $request->input('nama_tempat_tujuan'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Nama tempat tujuan gagal diperbarui.');
        }

        return back()->with('success', 'Nama tempat tujuan berhasil diperbarui.');
    }

    public function updateKotaTujuan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'kota_tujuan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Kota tujuan gagal diperbarui.');
        }

        try {
            $this->updateDraftSurat($id, [
                'kota_tujuan' => $request->input('kota_tujuan'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Kota tujuan gagal diperbarui.');
        }

        return back()->with('success', 'Kota tujuan berhasil diperbarui.');
    }

    public function storeCatatan(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
            'jenis' => ['nullable', 'string', 'in:catatan_penerima,balasan_revisi'],
        ]);

        $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();

        if ($surat->status_surat === SuratKeluar::STATUS_SELESAI) {
            abort(403, 'Surat sudah final. Catatan tidak dapat ditambahkan.');
        }

        $userId = Auth::user()->id_karyawan;
        $jenisCatatan = (string) $request->input('jenis', 'catatan_penerima');

        $isPembuat = (int) $surat->pembuat_id === (int) $userId;
        $isPemeriksa = (int) $surat->pemeriksa_id === (int) $userId;
        $isPenandatangan = (int) $surat->penandatangan_id === (int) $userId;

        if ($jenisCatatan === 'balasan_revisi') {
            abort_unless(
                $isPembuat && $surat->status_surat === SuratKeluar::STATUS_REVISI,
                403,
                'Anda tidak memiliki akses untuk membalas catatan revisi pada surat ini.'
            );
        } elseif (! $isPembuat && ! $isPemeriksa && ! $isPenandatangan) {
            abort(403, 'Anda tidak memiliki akses untuk menambahkan catatan.');
        }

        SuratKeluarCatatan::create([
            'surat_keluar_id' => $surat->id_surat_keluar,
            'user_id' => $userId,
            'catatan' => $request->input('catatan'),
            'jenis' => $jenisCatatan,
            'visibility' => $jenisCatatan === 'balasan_revisi' ? 'approval' : 'penerima',
        ]);

        return back()->with(
            'success',
            $jenisCatatan === 'balasan_revisi'
                ? 'Balasan catatan revisi berhasil ditambahkan.'
                : 'Catatan untuk penerima berhasil ditambahkan.'
        );
    }

    private function splitLines(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $items = preg_split('/[\r\n,;]+/', $value) ?: [];

        return array_values(array_filter(array_map('trim', $items), static function ($item) {
            return $item !== '';
        }));
    }

    private function splitTextareaLines(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $items = preg_split('/\r\n|\r|\n/', $value) ?: [];

        return $this->uniqueTextItems($items);
    }

    private function normalizeSubmittedIsiSurat(?string $value): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($value);
    }

    private function normalizeStoredIsiSurat(?string $value): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($value);
    }

    private function updateDraftSurat(int $id, array $payload): void
    {
        DB::transaction(function () use ($id, $payload) {
            $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
            $surat = SuratKeluar::where('id_surat_keluar', $id)
                ->whereIn('pembuat_id', $allowedCreatorIds)
                ->lockForUpdate()
                ->firstOrFail();

            $isiSuratWillChange = array_key_exists('isi_surat', $payload)
                && (string) ($surat->isi_surat ?? '') !== (string) ($payload['isi_surat'] ?? '');

            if ($isiSuratWillChange && $this->isSuratKeluarIsiReadOnly($surat)) {
                throw new HttpResponseException(
                    back()->with('error', 'Isi surat tidak dapat diubah karena surat sudah ditandatangani/final.')
                );
            }

            $this->ensureCreatorMayEditSuratKeluar($surat);

            $surat->update($payload);

            if ($isiSuratWillChange) {
                $this->finalQrService->invalidateGeneratedFinalQr($surat);
            }
        });
    }

    private function ensureCreatorMayEditSuratKeluar(SuratKeluar $surat): void
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary($user);
        $isCreatorOrSecretary = in_array((int) $surat->pembuat_id, $allowedCreatorIds, true);

        if ($isCreatorOrSecretary) {
            if ($this->isSuratKeluarReadOnlyAfterSigned($surat)) {
                throw new HttpResponseException(
                    back()->with('warning', 'Surat sudah ditandatangani atau final sehingga tidak dapat diubah lagi.')
                );
            }

            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk mengubah surat ini.');
    }

    private function isSuratKeluarReadOnlyAfterSigned(SuratKeluar $surat): bool
    {
        return in_array($surat->status_surat, [
            SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
            SuratKeluar::STATUS_SELESAI,
            SuratKeluar::STATUS_BATAL,
            SuratKeluar::STATUS_FINAL_DIBATALKAN,
        ], true);
    }

    private function isSuratKeluarIsiReadOnly(SuratKeluar $surat, bool $skipFinalArtifactChecksForNonFinal = false): bool
    {
        if (in_array($surat->status_surat, [
            SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
            SuratKeluar::STATUS_SELESAI,
            SuratKeluar::STATUS_BATAL,
        ], true)) {
            return true;
        }

        if ($skipFinalArtifactChecksForNonFinal) {
            return false;
        }

        return $this->finalQrService->hasGeneratedFinalQrRecord($surat)
            || $this->resolveWetSignedPreviewRelativePath($surat) !== null;
    }

    private function resolveWetSignedPreviewRelativePath(SuratKeluar $surat): ?string
    {
        $wetSignedPrefix = StoragePathService::targetSuratKeluarWetSignatureDirectory().'/';

        $latestWetSignedLampiran = $surat->lampiranFile()
            ->where('path_file', 'like', $wetSignedPrefix.'%')
            ->latest('id')
            ->first();

        if ($latestWetSignedLampiran && filled($latestWetSignedLampiran->path_file)) {
            return (string) $latestWetSignedLampiran->path_file;
        }

        if (filled($surat->file_signed)) {
            return (string) $surat->file_signed;
        }

        return null;
    }

    /**
     * Build a display-ready list of pemeriksa for the status section.
     *
     * @return array<int, array{
     *     nomor:int,
     *     jabatan:string,
     *     nama:string,
     *     status:?string,
     *     badge_class:string,
     *     status_icon_class:string,
     *     status_icon_title:string
     * }>
     */
    private function buildSuratKeluarPemeriksaStatusList(SuratKeluar $surat): array
    {
        $isSuratCancelled = in_array((string) $surat->status_surat, [
            SuratKeluar::STATUS_BATAL,
            SuratKeluar::STATUS_FINAL_DIBATALKAN,
            'batal',
        ], true);

        if (Schema::hasTable('tb_surat_keluar_pemeriksa') && $surat->relationLoaded('pemeriksaRelasi')) {
            $rows = $surat->pemeriksaRelasi
                ->sortBy('urutan')
                ->values();

            if ($rows->isNotEmpty()) {
                return $rows->map(function (SuratKeluarPemeriksa $pemeriksa, int $index) use ($rows, $surat, $isSuratCancelled): array {
                    $hasIncompletePreviousReviewer = $rows
                        ->where('urutan', '<', $pemeriksa->urutan)
                        ->contains(static fn (SuratKeluarPemeriksa $prev): bool => $prev->status_pemeriksa !== SuratKeluarPemeriksa::STATUS_APPROVED);

                    $statusLabel = match ($pemeriksa->status_pemeriksa) {
                        SuratKeluarPemeriksa::STATUS_APPROVED => 'Disetujui',
                        SuratKeluarPemeriksa::STATUS_REJECTED => 'Dikembalikan',
                        SuratKeluarPemeriksa::STATUS_PENDING => $isSuratCancelled
                            ? 'Tidak Diproses'
                            : ($hasIncompletePreviousReviewer ? 'Menunggu Giliran' : 'Menunggu Persetujuan'),
                        default => ucfirst((string) $pemeriksa->status_pemeriksa),
                    };

                    $badgeClass = match ($pemeriksa->status_pemeriksa) {
                        SuratKeluarPemeriksa::STATUS_APPROVED => 'badge-success',
                        SuratKeluarPemeriksa::STATUS_REJECTED => 'badge-danger',
                        SuratKeluarPemeriksa::STATUS_PENDING => $isSuratCancelled
                            ? 'badge-secondary'
                            : ($hasIncompletePreviousReviewer ? 'badge-secondary' : 'badge-info'),
                        default => 'badge-light',
                    };

                    [$statusIconClass, $statusIconTitle] = match ($pemeriksa->status_pemeriksa) {
                        SuratKeluarPemeriksa::STATUS_APPROVED => ['fa-eye text-success', 'Sudah disetujui'],
                        SuratKeluarPemeriksa::STATUS_REJECTED => ['fa-eye-slash text-danger', 'Dikembalikan'],
                        SuratKeluarPemeriksa::STATUS_PENDING => $isSuratCancelled
                            ? ['fa-ban text-muted', 'Dibatalkan (surat dibatalkan)']
                            : ($hasIncompletePreviousReviewer
                                ? ['fa-eye-slash text-muted', 'Menunggu giliran']
                                : ['fa-eye text-info', 'Sedang menunggu persetujuan']),
                        default => ['fa-eye text-muted', 'Status pemeriksa'],
                    };

                    $assignmentCandidate = $pemeriksa->assignment;
                    if ($assignmentCandidate instanceof JabatanAssignment && (int) ($assignmentCandidate->karyawan_id ?? 0) !== (int) ($pemeriksa->karyawan_id ?? 0)) {
                        $assignmentCandidate = null;
                    }

                    $jabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                        karyawan: $pemeriksa->karyawan,
                        assignment: $assignmentCandidate ?? $pemeriksa->karyawan?->activeAssignment ?? null,
                        snapshotLabel: $pemeriksa->jabatan_snapshot,
                        referenceDate: $surat->tanggal_surat ?? $surat->created_at
                    );

                    $namaLabel = trim((string) ($pemeriksa->nama_snapshot ?: ($pemeriksa->karyawan?->nama_karyawan ?? '-'))) ?: '-';

                    return [
                        'nomor' => $index + 1,
                        'jabatan' => $jabatanLabel,
                        'nama' => $namaLabel,
                        'status' => $statusLabel,
                        'badge_class' => $badgeClass,
                        'status_icon_class' => $statusIconClass,
                        'status_icon_title' => $statusIconTitle,
                    ];
                })->all();
            }
        }

        $statusPemeriksaIds = collect($surat->pemeriksa_ids ?? [])
            ->map(static fn ($pemeriksaId) => (int) $pemeriksaId)
            ->filter(static fn (int $pemeriksaId) => $pemeriksaId > 0)
            ->unique()
            ->values();

        if ($statusPemeriksaIds->isEmpty() && filled($surat->pemeriksa_id)) {
            $statusPemeriksaIds = collect([(int) $surat->pemeriksa_id]);
        }

        $statusPemeriksaMap = Karyawan::query()
            ->with(['jabatan', 'activeAssignment.assignmentType', 'activeAssignment.jabatan'])
            ->whereIn('id_karyawan', $statusPemeriksaIds->all())
            ->get()
            ->keyBy('id_karyawan');

        return $statusPemeriksaIds
            ->values()
            ->map(function (int $pemeriksaId, int $index) use ($statusPemeriksaMap, $surat, $isSuratCancelled): array {
                $pemeriksa = $statusPemeriksaMap->get($pemeriksaId) ?? ((int) ($surat->pemeriksa_id ?? 0) === $pemeriksaId ? $surat->pemeriksa : null);

                $statusLabel = null;
                $badgeClass = 'badge-light';
                $statusIconClass = 'fa-eye text-muted';
                $statusIconTitle = 'Status pemeriksa';

                if ($isSuratCancelled) {
                    $statusLabel = 'Tidak Diproses';
                    $badgeClass = 'badge-secondary';
                    $statusIconClass = 'fa-ban text-muted';
                    $statusIconTitle = 'Dibatalkan (surat dibatalkan)';
                } elseif ($surat->status_surat === SuratKeluar::STATUS_DRAFT) {
                    $statusLabel = 'Menunggu Persetujuan';
                    $badgeClass = 'badge-info';
                    $statusIconClass = 'fa-eye text-info';
                    $statusIconTitle = 'Sedang menunggu persetujuan';
                }

                return [
                    'nomor' => $index + 1,
                    'jabatan' => $this->displayJabatanForKaryawan($pemeriksa, $surat->tanggal_surat ?? $surat->created_at),
                    'nama' => $pemeriksa?->nama_karyawan ?? '-',
                    'status' => $statusLabel,
                    'badge_class' => $badgeClass,
                    'status_icon_class' => $statusIconClass,
                    'status_icon_title' => $statusIconTitle,
                ];
            })
            ->all();
    }

    private function displayJabatanForKaryawan(?Karyawan $karyawan, $referenceDate = null): string
    {
        if (! $karyawan instanceof Karyawan) {
            return '-';
        }

        return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $karyawan,
            assignment: $karyawan->activeAssignment ?? null,
            referenceDate: $referenceDate
        );
    }

    private function displayJabatanForAssignment(?JabatanAssignment $assignment): string
    {
        if (! $assignment instanceof JabatanAssignment) {
            return '-';
        }

        return $assignment->displayJabatanLabel();
    }

    /**
     * @return array{
     *     actors: array<string, string>,
     *     recipients: array{kepada: array<int, string>, tembusan: array<int, string>, kepada_by_source: array<int, string>, tembusan_by_source: array<int, string>}
     * }
     */
    private function buildSuratKeluarAssignmentFirstDisplay(SuratKeluar $surat): array
    {
        $actors = DocumentActor::query()
            ->with(['assignment.assignmentType', 'assignment.jabatan', 'assignment.karyawan'])
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->orderBy('actor_sequence')
            ->get()
            ->mapWithKeys(function (DocumentActor $actor): array {
                return [(string) $actor->actor_role => $this->displayPersonForAssignment($actor->assignment)];
            })
            ->all();

        $refDate = $surat->tanggal_surat ?? $surat->created_at;

        if (empty($actors[DocumentActor::ROLE_CREATOR]) || $actors[DocumentActor::ROLE_CREATOR] === '-') {
            $pembuatKaryawan = $surat->pembuat ?? null;
            if ($pembuatKaryawan) {
                $jabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $pembuatKaryawan,
                    assignment: $pembuatKaryawan->activeAssignment ?? null,
                    referenceDate: $refDate
                );
                $nama = trim((string) ($pembuatKaryawan->nama_karyawan ?? '-')) ?: '-';
                $actors[DocumentActor::ROLE_CREATOR] = trim($jabatanLabel.' - '.$nama);
            }
        }

        if (empty($actors[DocumentActor::ROLE_SIGNER]) || $actors[DocumentActor::ROLE_SIGNER] === '-') {
            $signerKaryawan = $surat->penandatangan ?? null;
            if ($signerKaryawan) {
                $jabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $signerKaryawan,
                    assignment: $surat->penandatanganAssignment ?? $signerKaryawan->activeAssignment ?? null,
                    referenceDate: $refDate
                );
                $nama = trim((string) ($signerKaryawan->nama_karyawan ?? '-')) ?: '-';
                $actors[DocumentActor::ROLE_SIGNER] = trim($jabatanLabel.' - '.$nama);
            }
        }

        $recipients = DocumentRecipient::query()
            ->with(['assignment.assignmentType', 'assignment.jabatan', 'assignment.karyawan'])
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->orderBy('sequence')
            ->get();

        $formatRecipient = function (DocumentRecipient $recipient): string {
            if ($recipient->recipient_type === DocumentRecipient::TYPE_MANUAL) {
                return trim((string) ($recipient->manual_label ?: $recipient->display_label));
            }

            return $this->displayPersonForAssignment($recipient->assignment);
        };

        return [
            'actors' => $actors,
            'recipients' => [
                'kepada' => $recipients
                    ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                    ->map($formatRecipient)
                    ->filter(static fn (string $label): bool => $label !== '')
                    ->values()
                    ->all(),
                'tembusan' => $recipients
                    ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                    ->map($formatRecipient)
                    ->filter(static fn (string $label): bool => $label !== '')
                    ->values()
                    ->all(),
                'kepada_by_source' => $recipients
                    ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                    ->filter(static fn (DocumentRecipient $recipient): bool => (int) ($recipient->source_id ?? 0) > 0)
                    ->mapWithKeys(fn (DocumentRecipient $recipient): array => [(int) $recipient->source_id => $formatRecipient($recipient)])
                    ->all(),
                'tembusan_by_source' => $recipients
                    ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                    ->filter(static fn (DocumentRecipient $recipient): bool => (int) ($recipient->source_id ?? 0) > 0)
                    ->mapWithKeys(fn (DocumentRecipient $recipient): array => [(int) $recipient->source_id => $formatRecipient($recipient)])
                    ->all(),
            ],
        ];
    }

    private function displayPersonForAssignment(?JabatanAssignment $assignment): string
    {
        if (! $assignment instanceof JabatanAssignment) {
            return '-';
        }

        $jabatan = $assignment->displayJabatanLabel();
        $nama = trim((string) ($assignment->karyawan?->nama_karyawan ?? '-')) ?: '-';

        return trim($jabatan.' - '.$nama);
    }

    /**
     * Sync the multi-pemeriksa relation table with the selected ids.
     *
     * @param  array<int, int>  $selectedPemeriksaIds
     */
    private function syncSuratKeluarPemeriksaRelations(SuratKeluar $surat, array $selectedPemeriksaAssignmentIds): void
    {
        if (! Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            return;
        }

        $normalizedIds = collect($selectedPemeriksaAssignmentIds)
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values();

        SuratKeluarPemeriksa::query()
            ->where('surat_keluar_id', $surat->id_surat_keluar)
            ->delete();

        if ($normalizedIds->isEmpty()) {
            return;
        }

        $snapshotService = app(AssignmentSnapshotService::class);
        $assignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereIn('id', $normalizedIds->all())
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        foreach ($normalizedIds->values() as $index => $assignmentId) {
            $assignment = $assignments->get($assignmentId);

            if (! $assignment instanceof JabatanAssignment) {
                throw new \RuntimeException('Producer pemeriksa Surat Keluar membutuhkan assignment aktif yang valid.');
            }

            $snapshot = $snapshotService->createFromAssignment($assignment, 'surat_keluar', (int) $surat->id_surat_keluar, 'surat_keluar', 'pemeriksa');

            $row = [
                'surat_keluar_id' => $surat->id_surat_keluar,
                'karyawan_id' => (int) $assignment->karyawan_id,
                'assignment_id' => (int) $assignment->id,
                'urutan' => $index + 1,
                'is_primary' => $index === 0,
                'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_PENDING,
                'catatan_pemeriksa' => null,
                'tanggal_keputusan' => null,
            ];

            if (Schema::hasColumn('tb_surat_keluar_pemeriksa', 'nama_snapshot')) {
                $row['nama_snapshot'] = $snapshot->karyawan_nama_snapshot;
            }

            if (Schema::hasColumn('tb_surat_keluar_pemeriksa', 'jabatan_snapshot')) {
                $row['jabatan_snapshot'] = $snapshot->display_label;
            }

            if (Schema::hasColumn('tb_surat_keluar_pemeriksa', 'assignment_snapshot')) {
                $row['assignment_snapshot'] = $snapshot->payload_json;
            }

            if (Schema::hasColumn('tb_surat_keluar_pemeriksa', 'jabatan_id')) {
                $row['jabatan_id'] = $snapshot->jabatan_id_snapshot;
            }

            SuratKeluarPemeriksa::query()->create($row);
        }
    }

    /**
     * @param  array<int, mixed>  $orderedPemeriksaIds
     * @param  array<int, mixed>  $fallbackPemeriksaIds
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function resolveSelectedPemeriksaIds(
        array $orderedPemeriksaIds,
        array $fallbackPemeriksaIds,
        mixed $singlePemeriksaId = null
    ): \Illuminate\Support\Collection {
        $candidateIds = collect($orderedPemeriksaIds)
            ->merge($fallbackPemeriksaIds)
            ->merge($singlePemeriksaId !== null ? [$singlePemeriksaId] : [])
            ->map(static fn ($pemeriksaId) => (int) $pemeriksaId)
            ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
            ->unique()
            ->values();

        if ($candidateIds->isEmpty()) {
            return collect();
        }

        return $candidateIds;
    }

    /**
     * @return \Illuminate\Support\Collection<int, int|string>
     */
    private function rawRequestedPemeriksaIds(
        array $orderedPemeriksaIds,
        array $fallbackPemeriksaIds,
        mixed $singlePemeriksaId = null
    ): \Illuminate\Support\Collection {
        $primarySource = ! empty($orderedPemeriksaIds)
            ? $orderedPemeriksaIds
            : (! empty($fallbackPemeriksaIds)
                ? $fallbackPemeriksaIds
                : ($singlePemeriksaId !== null ? [$singlePemeriksaId] : []));

        return collect($primarySource)
            ->map(static fn ($pemeriksaId) => is_string($pemeriksaId) ? trim($pemeriksaId) : $pemeriksaId)
            ->filter(static fn ($pemeriksaId): bool => $pemeriksaId !== null && $pemeriksaId !== '');
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function currentPemeriksaIdsFromDatabase(SuratKeluar $surat): \Illuminate\Support\Collection
    {
        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            $chainIds = SuratKeluarPemeriksa::query()
                ->where('surat_keluar_id', $surat->id_surat_keluar)
                ->orderBy('urutan')
                ->pluck('assignment_id');

            if ($chainIds->isNotEmpty()) {
                return $chainIds
                    ->map(static fn ($pemeriksaId): int => (int) $pemeriksaId)
                    ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
                    ->values();
            }
        }

        if (Schema::hasColumn('tb_surat_keluar', 'pemeriksa_ids')) {
            $fieldIds = collect($surat->pemeriksa_ids ?? [])
                ->map(static fn ($pemeriksaId): int => (int) $pemeriksaId)
                ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
                ->values();

            if ($fieldIds->isNotEmpty()) {
                return $fieldIds;
            }
        }

        return collect([(int) ($surat->pemeriksa_id ?? 0)])
            ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
            ->values();
    }

    private function suratKeluarNomorUrutExists(
        string $tanggalSurat,
        string $kodeJabatanPenandatangan,
        int $nomorUrut,
        ?int $ignoreSuratId = null
    ): bool {
        $query = SuratKeluar::query()
            ->whereDate('tanggal_surat', $tanggalSurat)
            ->where('kode_jabatan_penandatangan', $kodeJabatanPenandatangan)
            ->where('nomor_urut', $nomorUrut);

        if ($ignoreSuratId !== null) {
            $query->where('id_surat_keluar', '!=', $ignoreSuratId);
        }

        return $query->exists();
    }

    private function syncPenerimaRows(SuratKeluar $surat, iterable $internalAssignments, array $externalItems): void
    {
        $surat->penerima()->delete();

        $hasKaryawanColumn = Schema::hasColumn('tb_penerima_surat_keluar', 'id_karyawan');

        $savedKaryawanIds = [];

        foreach ($internalAssignments as $assignment) {
            if (! $assignment instanceof JabatanAssignment) {
                continue;
            }

            $karyawan = $assignment->karyawan;
            $karyawanId = (int) ($karyawan?->id_karyawan ?? 0);

            if ($karyawanId > 0 && in_array($karyawanId, $savedKaryawanIds, true)) {
                continue;
            }

            $displayLabel = $assignment->displayJabatanLabel();

            $payload = [
                'nama_penerima' => trim((string) ($karyawan?->nama_karyawan ?? '')),
                'jenis_penerima' => 'internal',
            ];

            if ($hasKaryawanColumn) {
                $payload['id_karyawan'] = $karyawanId;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'assignment_id')) {
                $payload['assignment_id'] = (int) $assignment->id;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'recipient_type')) {
                $payload['recipient_type'] = 'assignment';
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'display_label')) {
                $payload['display_label'] = $displayLabel;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'nama_snapshot')) {
                $payload['nama_snapshot'] = trim((string) ($karyawan?->nama_karyawan ?? ''));
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'jabatan_snapshot')) {
                $payload['jabatan_snapshot'] = $displayLabel;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'assignment_snapshot')) {
                $payload['assignment_snapshot'] = [
                    'assignment_id' => (int) $assignment->id,
                    'karyawan_id_snapshot' => (int) ($assignment->karyawan_id ?? 0),
                    'karyawan_nama_snapshot' => trim((string) ($karyawan?->nama_karyawan ?? '')),
                    'jabatan_id_snapshot' => (int) ($assignment->jabatan_id ?? 0),
                    'jabatan_nama_snapshot' => $displayLabel,
                    'assignment_type_id_snapshot' => (int) ($assignment->assignment_type_id ?? 0),
                    'display_label' => $displayLabel,
                ];
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'jabatan_id')) {
                $payload['jabatan_id'] = (int) ($assignment->jabatan_id ?? 0);
            }

            $surat->penerima()->create($payload);

            if ($karyawanId > 0) {
                $savedKaryawanIds[] = $karyawanId;
            }
        }

        foreach ($externalItems as $item) {
            $item = trim((string) $item);

            if ($item === '') {
                continue;
            }

            $payload = [
                'nama_penerima' => $item,
                'jenis_penerima' => $surat->isExternalFormat() ? 'external' : 'internal',
            ];

            if ($hasKaryawanColumn) {
                $payload['id_karyawan'] = null;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'recipient_type')) {
                $payload['recipient_type'] = 'manual';
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'manual_label')) {
                $payload['manual_label'] = $item;
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'display_label')) {
                $payload['display_label'] = $item;
            }

            $surat->penerima()->create($payload);
        }
    }

    private function syncTembusan(SuratKeluar $surat, array $tembusanAssignmentIds): void
    {
        $normalizedIds = collect($tembusanAssignmentIds)
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($surat->isExternalFormat()) {
            $pembuatAssignmentId = (int) ($surat->pembuat_assignment_id ?? 0);

            if ($pembuatAssignmentId > 0) {
                $normalizedIds = $normalizedIds
                    ->reject(static fn (int $id) => $id === $pembuatAssignmentId)
                    ->values();
            }
        }

        TembusanSuratKeluar::query()
            ->where('id_surat_keluar', $surat->id_surat_keluar)
            ->delete();

        if ($normalizedIds->isEmpty()) {
            return;
        }

        $assignments = $this->activeAssignmentsInInputOrder($normalizedIds->all());

        $hasAssignmentId = Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_id');
        $hasRecipientType = Schema::hasColumn('tb_tembusan_suratkeluar', 'recipient_type');
        $hasDisplayLabel = Schema::hasColumn('tb_tembusan_suratkeluar', 'display_label');
        $hasNamaSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'nama_snapshot');
        $hasJabatanSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'jabatan_snapshot');
        $hasAssignmentSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_snapshot');
        $hasJabatanId = Schema::hasColumn('tb_tembusan_suratkeluar', 'jabatan_id');

        $savedKaryawanIds = [];
        $rowsToInsert = [];

        foreach ($assignments->values() as $assignment) {
            $karyawanId = (int) $assignment->karyawan_id;
            if ($karyawanId <= 0 || in_array($karyawanId, $savedKaryawanIds, true)) {
                continue;
            }

            $row = [
                'id_surat_keluar' => $surat->id_surat_keluar,
                'id_karyawan' => $karyawanId,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($hasAssignmentId) {
                $row['assignment_id'] = (int) $assignment->id;
            }

            if ($hasRecipientType) {
                $row['recipient_type'] = 'assignment';
            }

            if ($hasDisplayLabel) {
                $row['display_label'] = $this->displayPersonForAssignment($assignment);
            }

            if ($hasNamaSnapshot) {
                $row['nama_snapshot'] = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));
            }

            if ($hasJabatanSnapshot) {
                $row['jabatan_snapshot'] = $assignment->displayJabatanLabel();
            }

            if ($hasAssignmentSnapshot) {
                $row['assignment_snapshot'] = json_encode([
                    'assignment_id' => (int) $assignment->id,
                    'karyawan_id_snapshot' => (int) $assignment->karyawan_id,
                    'karyawan_nama_snapshot' => trim((string) ($assignment->karyawan?->nama_karyawan ?? '')),
                    'jabatan_id_snapshot' => (int) $assignment->jabatan_id,
                    'jabatan_nama_snapshot' => trim((string) ($assignment->jabatan?->nama_jabatan ?? '')),
                    'assignment_type_id_snapshot' => (int) ($assignment->assignmentType?->id_assignment_type ?? 0),
                    'assignment_type_code_snapshot' => trim((string) ($assignment->assignmentType?->code ?? '')),
                    'assignment_type_name_snapshot' => trim((string) ($assignment->assignmentType?->display_name ?? '')),
                    'display_label' => $assignment->displayJabatanLabel(),
                ], JSON_UNESCAPED_UNICODE);
            }

            if ($hasJabatanId) {
                $row['jabatan_id'] = (int) $assignment->jabatan_id;
            }

            $rowsToInsert[] = $row;
            $savedKaryawanIds[] = $karyawanId;
        }

        if (! empty($rowsToInsert)) {
            TembusanSuratKeluar::query()->insert($rowsToInsert);
        }
    }

    private function buildJoinedValue(array $items): ?string
    {
        $items = $this->uniqueTextItems($items);

        if (empty($items)) {
            return null;
        }

        return implode(', ', $items);
    }

    private function buildMultilineValue(array $items): ?string
    {
        $items = $this->uniqueTextItems($items);

        if (empty($items)) {
            return null;
        }

        return implode("\n", $items);
    }

    private function uniqueTextItems(array $items): array
    {
        $normalized = [];
        $results = [];

        foreach ($items as $item) {
            $item = trim((string) $item);

            if ($item === '') {
                continue;
            }

            $key = mb_strtolower($item);

            if (isset($normalized[$key])) {
                continue;
            }

            $normalized[$key] = true;
            $results[] = $item;
        }

        return array_values($results);
    }

    public function updateLampiranJumlah(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'lampiran' => ['nullable', 'string', 'max:100'],
        ]);

        $this->updateDraftSurat($id, [
            'lampiran' => $request->input('lampiran'),
        ]);

        return back()->with('success', 'Jumlah lampiran berhasil diperbarui.');
    }

    public function storeLampiranFile(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate(
            SuratKeluarLampiranUpload::multipleFileRules('lampiran_file'),
            SuratKeluarLampiranUpload::messages('lampiran_file')
        );

        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
        $surat = SuratKeluar::where('id_surat_keluar', $id)
            ->whereIn('pembuat_id', $allowedCreatorIds)
            ->firstOrFail();
        $this->ensureCreatorMayEditSuratKeluar($surat);

        $existingLampiranBytes = (int) $surat->lampiranFile()->sum('ukuran_file');
        $incomingLampiranBytes = SuratKeluarLampiranUpload::calculateTotalBytes(
            $request->file('lampiran_file', [])
        );

        if (($existingLampiranBytes + $incomingLampiranBytes) > SuratKeluarLampiranUpload::MAX_TOTAL_BYTES) {
            throw ValidationException::withMessages([
                'lampiran_file' => 'Total ukuran seluruh lampiran pada surat ini maksimal 100MB.',
            ]);
        }

        if ($request->hasFile('lampiran_file')) {
            $this->storeLampiranUploads(
                $surat,
                $request->file('lampiran_file', []),
                (int) Auth::user()->id_karyawan
            );
        }

        if ($request->expectsJson()) {
            $surat->load('lampiranFile');

            return response()->json([
                'success' => true,
                'message' => 'File lampiran berhasil ditambahkan.',
                'lampiran_files' => $this->serializeLampiranFilesForResponse($surat),
            ]);
        }

        return redirect()
            ->to(route('kotakproses.suratkeluar.show', $id).'#tab-isi-surat')
            ->with('success', 'File lampiran berhasil ditambahkan.');
    }

    public function destroyLampiranFile(Request $request, int $id, int $lampiranId): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($id, $lampiranId): void {
            $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
            $surat = SuratKeluar::where('id_surat_keluar', $id)
                ->whereIn('pembuat_id', $allowedCreatorIds)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureCreatorMayEditSuratKeluar($surat);

            $lampiran = $surat->lampiranFile()
                ->where('id', $lampiranId)
                ->firstOrFail();

            foreach (StoragePathService::candidateRelativePaths($lampiran->path_file) as $candidatePath) {
                if (Storage::disk('public')->exists($candidatePath)) {
                    Storage::disk('public')->delete($candidatePath);
                }
            }

            $lampiran->delete();
        });

        if ($request->expectsJson()) {
            $surat = SuratKeluar::where('id_surat_keluar', $id)->firstOrFail();
            $surat->load('lampiranFile');

            return response()->json([
                'success' => true,
                'message' => 'Lampiran berhasil dihapus.',
                'lampiran_files' => $this->serializeLampiranFilesForResponse($surat),
            ]);
        }

        return redirect()
            ->to(route('kotakproses.suratkeluar.show', $id).'#tab-isi-surat')
            ->with('success', 'Lampiran berhasil dihapus.');
    }

    private function serializeLampiranFilesForResponse(SuratKeluar $surat): array
    {
        return $surat->lampiranFile
            ->values()
            ->map(function ($file) use ($surat): array {
                return [
                    'id' => $file->id,
                    'nama_file' => $file->nama_file ?? basename((string) $file->path_file),
                    'ukuran_file' => (int) ($file->ukuran_file ?? 0),
                    'preview_url' => route('kotakproses.suratkeluar.lampiran.preview', [
                        $surat->id_surat_keluar,
                        $file->id,
                    ]),
                    'destroy_url' => route('kotakproses.suratkeluar.lampiran.destroy', [
                        $surat->id_surat_keluar,
                        $file->id,
                    ]),
                ];
            })
            ->all();
    }

    public function previewLampiran(Request $request, int $id, int $lampiranId)
    {
        [$surat, $lampiran] = $this->resolveSuratAndLampiranForWorkflow($id, $lampiranId);

        $filename = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file)));
        if ($filename === '') {
            $filename = 'lampiran-surat-keluar';
        }

        $absolutePath = $this->resolvePublicDiskAbsolutePath($lampiran->path_file);
        $fileExists = $absolutePath !== null && is_file($absolutePath);

        if (! $fileExists) {
            $fileSizeFormatted = $lampiran->ukuran_file && $lampiran->ukuran_file > 0
                ? number_format($lampiran->ukuran_file / 1024, 1).' KB'
                : '-';

            return view('surat.masuk.preview-lampiran', [
                'suratId' => $id,
                'filename' => $filename,
                'downloadUrl' => route('kotakproses.suratkeluar.lampiran.download', [$id, $lampiranId]),
                'fileBytesUrl' => route('kotakproses.suratkeluar.lampiran.preview', [$id, $lampiranId]).'?raw=1',
                'isPdf' => str_ends_with(strtolower($filename), '.pdf'),
                'isImage' => in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'backUrl' => route('kotakproses.suratkeluar.show', $id),
                'fileExists' => false,
                'relativePath' => $lampiran->path_file,
                'fileSizeFormatted' => $fileSizeFormatted,
            ]);
        }

        if ($request->boolean('raw')) {
            $dir = dirname($absolutePath);
            $filenameWithoutExt = pathinfo($absolutePath, PATHINFO_FILENAME);
            $pdfFilename = $filenameWithoutExt.'.pdf';
            $absolutePdfPath = $dir.DIRECTORY_SEPARATOR.$pdfFilename;

            $convertedRelative = \App\Services\StoragePathService::targetSuratKeluarConvertedRelativePath((int) $lampiranId);
            $officialConvertedPath = storage_path('app/public/'.ltrim($convertedRelative, '/'));

            if (file_exists($officialConvertedPath) && filesize($officialConvertedPath) > 0) {
                $absolutePdfPath = $officialConvertedPath;
            }

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $officeExts = self::OFFICE_CONVERTIBLE_EXTENSIONS;

            if (in_array($ext, $officeExts, true) && file_exists($absolutePdfPath)) {
                return response()->file($absolutePdfPath, [
                    'Content-Disposition' => 'inline; filename="'.addslashes($pdfFilename).'"',
                ]);
            }

            return response()->file($absolutePath, [
                'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
            ]);
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $officeExts = self::OFFICE_CONVERTIBLE_EXTENSIONS;

        if (in_array($ext, $officeExts, true)) {
            $dir = dirname($absolutePath);
            $filenameWithoutExt = pathinfo($absolutePath, PATHINFO_FILENAME);
            $pdfFilename = $filenameWithoutExt.'.pdf';
            $absolutePdfPath = $dir.DIRECTORY_SEPARATOR.$pdfFilename;

            $convertedRelative = \App\Services\StoragePathService::targetSuratKeluarConvertedRelativePath((int) $lampiranId);
            $officialConvertedPath = storage_path('app/public/'.ltrim($convertedRelative, '/'));

            if (file_exists($officialConvertedPath) && filesize($officialConvertedPath) > 0) {
                $absolutePdfPath = $officialConvertedPath;
            }

            if (! file_exists($absolutePdfPath) || filesize($absolutePdfPath) === 0) {
                $converterBinary = (new \Symfony\Component\Process\ExecutableFinder)->find('soffice')
                    ?? (new \Symfony\Component\Process\ExecutableFinder)->find('libreoffice')
                    ?? 'soffice';

                $process = new \Symfony\Component\Process\Process([
                    $converterBinary,
                    '--headless',
                    '--convert-to',
                    'pdf',
                    '--outdir',
                    $dir,
                    $absolutePath,
                ]);
                $process->setTimeout(120);
                $process->run();

                for ($i = 0; $i < 50; $i++) {
                    clearstatcache(true, $absolutePdfPath);
                    if (file_exists($absolutePdfPath) && filesize($absolutePdfPath) > 0) {
                        break;
                    }
                    usleep(100000);
                }
            }

            if (file_exists($absolutePdfPath) && filesize($absolutePdfPath) > 0) {
                $isPdf = true;
                $isImage = false;
                $fileBytesUrl = route('kotakproses.suratkeluar.lampiran.preview', [$id, $lampiranId]).'?raw=1';
            } else {
                $isPdf = false;
                $isImage = false;
                $fileBytesUrl = route('kotakproses.suratkeluar.lampiran.download', [$id, $lampiranId]);
            }

            $downloadUrl = route('kotakproses.suratkeluar.lampiran.download', [$id, $lampiranId]);
            $backUrl = route('kotakproses.suratkeluar.show', $id);

            return view('surat.masuk.preview-lampiran', [
                'suratId' => $id,
                'filename' => $filename,
                'downloadUrl' => $downloadUrl,
                'fileBytesUrl' => $fileBytesUrl,
                'isPdf' => $isPdf,
                'isImage' => $isImage,
                'backUrl' => $backUrl,
            ]);
        }

        $isPdf = $ext === 'pdf';
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png'], true);
        $fileBytesUrl = route('kotakproses.suratkeluar.lampiran.preview', [$id, $lampiranId]).'?raw=1';
        $downloadUrl = route('kotakproses.suratkeluar.lampiran.download', [$id, $lampiranId]);
        $backUrl = route('kotakproses.suratkeluar.show', $id);

        return view('surat.masuk.preview-lampiran', [
            'suratId' => $id,
            'filename' => $filename,
            'downloadUrl' => $downloadUrl,
            'fileBytesUrl' => $fileBytesUrl,
            'isPdf' => $isPdf,
            'isImage' => $isImage,
            'backUrl' => $backUrl,
        ]);
    }

    public function previewLampiranFile(Request $request, int $id, int $lampiranId): BinaryFileResponse
    {
        [$surat, $lampiran] = $this->resolveSuratAndLampiranForWorkflow($id, $lampiranId);

        $relativePath = $request->boolean('converted')
            ? $this->resolveReadyConvertedRelativePath($lampiran->id)
            : $lampiran->path_file;

        $absolutePath = $this->resolvePublicDiskAbsolutePath($relativePath);

        $inlineFilename = $request->boolean('converted')
            ? pathinfo((string) ($lampiran->nama_file ?: 'lampiran'), PATHINFO_FILENAME).'.pdf'
            : (string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file));

        if (trim($inlineFilename) === '') {
            $inlineFilename = 'lampiran';
        }

        if ($absolutePath === null || ! is_file($absolutePath)) {
            abort(404, 'File fisik asli dokumen tersimpan di server produksi.');
        }

        return response()->file($absolutePath, [
            'Content-Disposition' => 'inline; filename="'.addslashes($inlineFilename).'"',
        ]);
    }

    public function downloadLampiran(int $id, int $lampiranId): BinaryFileResponse
    {
        [$surat, $lampiran] = $this->resolveSuratAndLampiranForWorkflow($id, $lampiranId);

        $absolutePath = $this->resolvePublicDiskAbsolutePath($lampiran->path_file);

        $downloadName = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file)));

        if ($downloadName === '') {
            $downloadName = 'lampiran';
        }

        if ($absolutePath === null || ! is_file($absolutePath)) {
            abort(404, 'File fisik asli dokumen tersimpan di server produksi.');
        }

        return response()->download($absolutePath, $downloadName);
    }

    private function resolveExistingConvertedRelativePath(int $lampiranId): ?string
    {
        $convertedRelativePath = StoragePathService::targetSuratKeluarConvertedRelativePath($lampiranId);
        $absolutePath = $this->resolvePublicDiskAbsolutePath($convertedRelativePath);

        if ($absolutePath === null || ! is_file($absolutePath)) {
            return null;
        }

        return $convertedRelativePath;
    }

    private function resolveReadyConvertedRelativePath(int $lampiranId): ?string
    {
        $convertedRelativePath = StoragePathService::targetSuratKeluarConvertedRelativePath($lampiranId);
        $absolutePath = $this->resolvePublicDiskAbsolutePath($convertedRelativePath);

        if ($absolutePath !== null && $this->isPreviewFileReady($absolutePath)) {
            return $convertedRelativePath;
        }

        return null;
    }

    private function attemptConvertToPdf(SuratKeluarLampiran $lampiran, int $lampiranId): ?string
    {
        if (! $this->lampiranConverter->tryConvertOfficeToPdf($lampiran)) {
            return null;
        }

        $convertedRelativePath = StoragePathService::targetSuratKeluarConvertedRelativePath($lampiranId);
        $absolutePath = $this->resolvePublicDiskAbsolutePath($convertedRelativePath);

        if ($absolutePath === null || ! $this->isPreviewFileReady($absolutePath)) {
            return null;
        }

        return $convertedRelativePath;
    }

    private function isPreviewFileReady(string $absolutePath): bool
    {
        return is_file($absolutePath)
            && is_readable($absolutePath)
            && filesize($absolutePath) > 0;
    }

    public function convertLampiranToPdf(Request $request, int $id, int $lampiranId): RedirectResponse
    {
        return redirect()->route('kotakproses.suratkeluar.lampiran.preview', [$id, $lampiranId]);
    }

    /**
     * @param  iterable<int, UploadedFile|null>  $files
     */
    private function storeLampiranUploads(SuratKeluar $surat, iterable $files, int $uploadedBy): void
    {
        $surat->loadMissing('kodeArsip');
        $targetDirectory = StoragePathService::targetSuratKeluarLampiranDirectoryForSurat($surat);

        foreach ($files as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $fileSize = (int) $file->getSize();
            $extension = (string) $file->getClientOriginalExtension();
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $safeBaseName = Str::slug($baseName, '-') ?: 'lampiran';
            $safeExtension = strtolower($extension);
            $storedFilename = $safeBaseName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6));

            if ($safeExtension !== '') {
                $storedFilename .= '.'.$safeExtension;
            }

            $storedPath = Storage::disk('public')->putFileAs($targetDirectory, $file, $storedFilename);

            if (! $storedPath) {
                continue;
            }

            $lampiran = $surat->lampiranFile()->create([
                'nama_file' => $originalName,
                'path_file' => $storedPath,
                'tipe_file' => $extension,
                'ukuran_file' => $fileSize,
                'uploaded_by' => $uploadedBy,
            ]);

            $this->lampiranConverter->tryConvertOfficeToPdf($lampiran);
        }
    }

    private function resolvePublicDiskAbsolutePath(?string $relativePath): ?string
    {
        $normalizedPath = ltrim((string) $relativePath, '/');

        if ($normalizedPath === '') {
            return null;
        }

        $existing = StoragePathService::resolveExistingAbsolutePath($normalizedPath);
        if ($existing !== null && is_file($existing)) {
            return $existing;
        }

        return storage_path('app/public/'.$normalizedPath);
    }

    /**
     * @return array{0: SuratKeluar, 1: SuratKeluarLampiran}
     */
    private function resolveSuratAndLampiranForWorkflow(int $id, int $lampiranId): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $surat = SuratKeluar::query()
            ->where('id_surat_keluar', $id)
            ->firstOrFail();

        /*
         Keep lampiran access aligned with the detail page guard.
         Valid read-only actors must not hit 403 on lampiran when they can
         already open the related Surat Keluar detail.
        */
        $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);
        $canView = (bool) ($workflowAccess['can_view_detail'] ?? false);

        if (! $canView && $user) {
            $userId = (int) ($user->id_karyawan ?? 0);
            $superiorUserIds = method_exists($user, 'isSekretaris') && $user->isSekretaris()
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedActorIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

            if (
                (method_exists($user, 'hasAdminPrivileges') && $user->hasAdminPrivileges())
                || in_array((int) $surat->pembuat_id, $allowedActorIds, true)
                || in_array((int) $surat->penandatangan_id, $allowedActorIds, true)
                || in_array((int) $surat->pemeriksa_id, $allowedActorIds, true)
            ) {
                $canView = true;
            }
        }

        abort_unless($canView, 403);

        $lampiran = SuratKeluarLampiran::query()
            ->where('id', $lampiranId)
            ->where('surat_keluar_id', $surat->id_surat_keluar)
            ->firstOrFail();

        return [$surat, $lampiran];
    }

    /**
     * @return array{
     *   can_view_detail: bool,
     *   is_pembuat: bool,
     *   is_legacy_pemeriksa: bool,
     *   is_penandatangan: bool,
     *   is_chain_reviewer: bool,
     *   is_secretary_for_workflow_actor: bool
     * }
     */
    private function suratKeluarWorkflowAccess(SuratKeluar $surat, Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedMonitoringAssignmentIdsForSecretary($user);
        $isSuperAdmin = $this->isSuperAdmin($user);
        $userName = mb_strtolower(trim((string) $user->nama_karyawan));
        $isLegacyPemeriksa = (int) ($surat->pemeriksa_id ?? 0) === $userId;
        $isPembuat = (int) ($surat->pembuat_id ?? 0) === $userId;
        $isPenandatangan = (int) ($surat->penandatangan_id ?? 0) === $userId;
        $isChainReviewer = false;
        $isSecretaryForWorkflowActor = false;
        $isPenerimaUtama = false;
        $isTembusan = false;
        $isDisposisiMasukRecipient = false;
        $isDisposisiKeluarCreator = false;
        $isSecretaryForDisposisiMasukRecipient = false;
        $isSecretaryForDisposisiKeluarCreator = false;

        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            $surat->loadMissing('pemeriksaRelasi');
            $isChainReviewer = $surat->pemeriksaRelasi
                ->contains(static fn (SuratKeluarPemeriksa $row): bool => (int) $row->karyawan_id === $userId);
        }

        if ($user->isSekretaris()) {
            $isSecretaryForWorkflowActor =
                in_array((int) ($surat->pembuat_id ?? 0), $allowedActorIds, true)
                || in_array((int) ($surat->pemeriksa_id ?? 0), $allowedActorIds, true)
                || in_array((int) ($surat->penandatangan_id ?? 0), $allowedActorIds, true)
                || (
                    Schema::hasTable('tb_surat_keluar_pemeriksa')
                    && $surat->pemeriksaRelasi->contains(
                        static fn (SuratKeluarPemeriksa $row): bool => in_array((int) $row->karyawan_id, $allowedActorIds, true)
                            || (
                                in_array((int) $row->assignment_id, $allowedAssignmentIds, true)
                                && (empty($row->karyawan_id) || in_array((int) $row->karyawan_id, $allowedActorIds, true))
                            )
                    )
                );
        }

        $surat->loadMissing([
            'penerima',
            'tembusanKaryawan',
        ]);

        $isPenerimaUtama = $surat->penerima->contains(function ($penerima) use ($userName, $allowedActorIds, $allowedAssignmentIds): bool {
            if ((string) ($penerima->jenis_penerima ?? '') === 'internal') {
                if (mb_strtolower(trim((string) ($penerima->nama_penerima ?? ''))) === $userName) {
                    return true;
                }
                if (filled($penerima->id_karyawan) && in_array((int) $penerima->id_karyawan, $allowedActorIds, true)) {
                    return true;
                }
                if (filled($penerima->assignment_id) && in_array((int) $penerima->assignment_id, $allowedAssignmentIds, true)) {
                    return true;
                }
            }

            return false;
        });

        $isTembusan = false;
        if (Schema::hasTable('tb_tembusan_suratkeluar')) {
            $isTembusan = DB::table('tb_tembusan_suratkeluar')
                ->where('id_surat_keluar', $surat->id_surat_keluar)
                ->where(function ($tQ) use ($allowedActorIds, $allowedAssignmentIds): void {
                    $tQ->whereIn('id_karyawan', $allowedActorIds);
                    if (! empty($allowedAssignmentIds) && Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_id')) {
                        $tQ->orWhereIn('assignment_id', $allowedAssignmentIds);
                    }
                })
                ->exists();
        } else {
            $isTembusan = $surat->tembusanKaryawan->contains(
                static fn (Karyawan $tembusan): bool => in_array((int) $tembusan->id_karyawan, $allowedActorIds, true)
            );
        }

        $isAssignmentActor = false;
        if (! empty($allowedAssignmentIds) && Schema::hasTable('tb_document_actors')) {
            $isAssignmentActor = DB::table('tb_document_actors')
                ->where('document_type', 'surat_keluar')
                ->where('document_id', $surat->id_surat_keluar)
                ->whereIn('assignment_id', $allowedAssignmentIds)
                ->exists();
        }

        $hasDirectAccess = $isSuperAdmin
            || $isPembuat
            || $isLegacyPemeriksa
            || $isPenandatangan
            || $isChainReviewer
            || $isSecretaryForWorkflowActor
            || $isAssignmentActor
            || $isPenerimaUtama
            || $isTembusan;

        if (! $hasDirectAccess) {
            $suratMasukIds = SuratMasuk::query()
                ->where('surat_keluar_id', $surat->id_surat_keluar)
                ->pluck('id_surat_masuk')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values();

            if ($suratMasukIds->isNotEmpty() && Schema::hasTable('tb_disposisi_suratmasuk')) {
                $isDisposisiKeluarCreator = DB::table('tb_disposisi_suratmasuk')
                    ->whereIn('surat_masuk_id', $suratMasukIds->all())
                    ->where('dibuat_oleh', $userId)
                    ->exists();

                if (Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
                    $isDisposisiMasukRecipient = DB::table('tb_disposisi_suratmasuk_detail as detail')
                        ->join(
                            'tb_disposisi_suratmasuk as disposisi',
                            'detail.disposisi_suratmasuk_id',
                            '=',
                            'disposisi.id_disposisi_suratmasuk'
                        )
                        ->whereIn('disposisi.surat_masuk_id', $suratMasukIds->all())
                        ->where('detail.kepada_id', $userId)
                        ->exists();
                }

                if ($user->isSekretaris()) {
                    $secretaryActorIds = collect($allowedActorIds)
                        ->map(static fn ($id): int => (int) $id)
                        ->filter(static fn (int $id): bool => $id > 0)
                        ->reject(static fn (int $id): bool => $id === $userId)
                        ->values();

                    if ($secretaryActorIds->isNotEmpty()) {
                        $isSecretaryForDisposisiKeluarCreator = DB::table('tb_disposisi_suratmasuk')
                            ->whereIn('surat_masuk_id', $suratMasukIds->all())
                            ->whereIn('dibuat_oleh', $secretaryActorIds->all())
                            ->exists();

                        if (Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
                            $isSecretaryForDisposisiMasukRecipient = DB::table('tb_disposisi_suratmasuk_detail as detail')
                                ->join(
                                    'tb_disposisi_suratmasuk as disposisi',
                                    'detail.disposisi_suratmasuk_id',
                                    '=',
                                    'disposisi.id_disposisi_suratmasuk'
                                )
                                ->whereIn('disposisi.surat_masuk_id', $suratMasukIds->all())
                                ->whereIn('detail.kepada_id', $secretaryActorIds->all())
                                ->exists();
                        }
                    }
                }
            }

            if (! $hasDirectAccess && $suratMasukIds->isNotEmpty() && Schema::hasTable('tb_tembusan_disposisi_suratmasuk')) {
                $isTembusanDisposisiRecipient = DB::table('tb_tembusan_disposisi_suratmasuk as tdisp')
                    ->join('tb_disposisi_suratmasuk as disposisi', 'tdisp.disposisi_suratmasuk_id', '=', 'disposisi.id_disposisi_suratmasuk')
                    ->whereIn('disposisi.surat_masuk_id', $suratMasukIds->all())
                    ->whereIn('tdisp.id_karyawan', $allowedActorIds)
                    ->exists();
            }

            if (! $hasDirectAccess && $suratMasukIds->isNotEmpty() && Schema::hasTable('tb_tembusan_suratmasuk')) {
                $isTembusanSuratMasuk = DB::table('tb_tembusan_suratmasuk')
                    ->whereIn('id_surat_masuk', $suratMasukIds->all())
                    ->where(function ($tQ) use ($allowedActorIds, $allowedAssignmentIds): void {
                        $tQ->whereIn('id_karyawan', $allowedActorIds);
                        if (! empty($allowedAssignmentIds)) {
                            $tQ->orWhereIn('assignment_id', $allowedAssignmentIds);
                        }
                    })
                    ->exists();
                if ($isTembusanSuratMasuk) {
                    $isTembusan = true;
                }
            }

            if (! $hasDirectAccess && $suratMasukIds->isNotEmpty()) {
                $isSuratMasukRecipient = SuratMasuk::query()
                    ->whereIn('id_surat_masuk', $suratMasukIds->all())
                    ->where(function ($smQ) use ($allowedActorIds, $allowedAssignmentIds): void {
                        $smQ->whereIn('tujuan_id', $allowedActorIds);
                        if (! empty($allowedAssignmentIds)) {
                            $smQ->orWhereIn('tujuan_assignment_id', $allowedAssignmentIds);
                        }
                        if (Schema::hasTable('tb_document_inbox')) {
                            $smQ->orWhereExists(function ($inbQ) use ($allowedAssignmentIds): void {
                                $inbQ->selectRaw('1')
                                    ->from('tb_document_inbox')
                                    ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
                                    ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                                    ->whereIn('tb_document_inbox.recipient_assignment_id', $allowedAssignmentIds);
                            });
                        }
                    })
                    ->exists();
                if ($isSuratMasukRecipient) {
                    $isPenerimaUtama = true;
                }
            }
        }

        return [
            /*
            SIPADI LOCK

            Detail Surat Keluar dan Cetak Surat Keluar
            harus memakai policy actor yang konsisten.

            Jangan mempersempit akses cetak
            tanpa mengaudit akses detail terlebih dahulu.

            Ref:
            Audit Forbidden Cetak Surat 2026-06
            */
            /*
             SIPADI LOCK

             Actor Disposisi yang sah melihat detail disposisi dan dokumen surat
             terkait tidak boleh terkena Forbidden saat klik Cetak Surat.

             Jika policy cetak surat diubah, audit juga:
             - canViewDisposisiSuratDetail()
             - canViewDisposisiSuratKeluarOutbox()

             Ref:
             Audit Forbidden Cetak Surat Grup Surat 2026-06
            */
            /*
             SIPADI LOCK

             Sekretaris monitoring actor disposisi yang sah melihat detail
             Disposisi Masuk/Keluar juga harus bisa cetak surat internal
             yang tampil pada detail tersebut.

             Jangan membuka akses global untuk semua sekretaris.
             Akses sekretaris harus mengikuti actor dokumen yang didampingi.

             Ref:
             Audit Forbidden Cetak Surat Sekretaris 2026-06
            */
            'can_view_detail' => $isSuperAdmin
                || $isPembuat
                || $isLegacyPemeriksa
                || $isPenandatangan
                || $isChainReviewer
                || $isSecretaryForWorkflowActor
                || $isAssignmentActor
                || $isPenerimaUtama
                || $isTembusan
                || $isDisposisiMasukRecipient
                || $isDisposisiKeluarCreator
                || $isSecretaryForDisposisiMasukRecipient
                || $isSecretaryForDisposisiKeluarCreator
                || ($isTembusanDisposisiRecipient ?? false),
            'is_pembuat' => $isPembuat,
            'is_legacy_pemeriksa' => $isLegacyPemeriksa,
            'is_penandatangan' => $isPenandatangan,
            'is_chain_reviewer' => $isChainReviewer,
            'is_secretary_for_workflow_actor' => $isSecretaryForWorkflowActor,
        ];
    }
}
