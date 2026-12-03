<?php

/**
 * SIPADI ENTERPRISE RELEASE
 * PATCH_ID: 20261104-CUMULATIVE-SSOT-DISPOSISI
 * MODULE: Surat\DisposisiController (Dual-Resolution Disposisi Masuk Scope)
 */

namespace App\Http\Controllers\Surat;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Surat\StoreDisposisiSuratRequest;
use App\Http\Requests\Surat\StoreDisposisiSuratTanggapanRequest;
use App\Models\DisposisiSuratMasuk;
use App\Models\DisposisiSuratMasukDetail;
use App\Models\DisposisiSuratMasukLampiran;
use App\Models\DocumentActor;
use App\Models\DocumentInbox;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratMasukCc;
use App\Models\TembusanDisposisiSuratMasuk;
use App\Models\UrgensiDisposisi;
use App\Services\Arsip\ArsipSipadiService;
use App\Services\AssignmentSnapshotService;
use App\Services\StoragePathService;
use App\Services\Surat\DisposisiHistoryService;
use App\Services\Surat\StoredSuratFileService;
use App\Support\DatePeriodFilterHelper;
use App\Support\Surat\SuratDocumentPresenter;
use App\Support\SuratMasukOfficialDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class DisposisiController extends Controller
{
    public function masuk(Request $request): View|Response|\Illuminate\Http\JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->masukDataTablesJson($request);
        }

        $user = Auth::user();
        $hasAvailableKepada = ! $user->isSuperAdmin() && $this->allowedKepadaList($user)->isNotEmpty();
        $initialData = $this->buildMasukData($request, false);

        return response()
            ->view('surat.disposisi.masuk.index', [
                'hasAvailableKepada' => $hasAvailableKepada,
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function masukDataTablesJson(Request $request): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->buildMasukData($request));
    }

    public function buildMasukData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();
        $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;
        $activeAssignmentIds = $this->activeAssignmentIds($user);
        $allowedRecipientIds = $this->allowedMonitoringRecipientAssignmentIdsForSecretary($user);
        $allowedUserIds = $this->allowedMonitoringRecipientKaryawanIdsForSecretary($user);

        $baseQuery = DisposisiSuratMasukDetail::query()
            ->whereHas('disposisiSuratMasuk', function ($disposisiQuery): void {
                $disposisiQuery->whereIn('workflow_context', [
                    DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK,
                ]);
            });

        if (! $isSuperAdmin) {
            $inboxDetailIds = $this->documentInboxOriginIds(
                DocumentInbox::TYPE_DISPOSISI_MASUK,
                DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
                $allowedRecipientIds
            );

            $baseQuery->where(function ($sub) use ($inboxDetailIds, $allowedRecipientIds, $allowedUserIds, $hasActiveAssignment): void {
                if (! empty($inboxDetailIds)) {
                    $sub->whereIn('id_disposisi_suratmasuk_detail', $inboxDetailIds);
                }

                if (! empty($allowedRecipientIds)) {
                    $sub->orWhereIn('kepada_assignment_id', $allowedRecipientIds);
                }

                if (! empty($allowedUserIds)) {
                    if ($hasActiveAssignment) {
                        $sub->orWhere(function ($fallbackQ) use ($allowedUserIds): void {
                            $fallbackQ->whereNull('kepada_assignment_id')
                                ->whereIn('kepada_id', $allowedUserIds);
                        });
                    } else {
                        $sub->orWhereIn('kepada_id', $allowedUserIds);
                    }
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count('id_disposisi_suratmasuk_detail');

        $filteredQuery = clone $baseQuery;

        // Date period filtering on tb_disposisi_suratmasuk_detail.tanggal
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate  = trim((string) $request->input('start_date', ''));
        $endDate    = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_disposisi_suratmasuk_detail.tanggal', $datePeriod, $startDate, $endDate);

        // Search filtering
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function (Builder $q) use ($searchValue): void {
                $q->where('tb_disposisi_suratmasuk_detail.kepada_nama_snapshot', 'like', "%{$searchValue}%")
                    ->orWhere('tb_disposisi_suratmasuk_detail.kepada_jabatan_snapshot', 'like', "%{$searchValue}%")
                    ->orWhereHas('kepada', function (Builder $k) use ($searchValue): void {
                        $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('disposisiSuratMasuk', function (Builder $d) use ($searchValue): void {
                        $d->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_suratmasuk.assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"])
                            ->orWhereHas('pembuat', function (Builder $p) use ($searchValue): void {
                                $p->where('nama_karyawan', 'like', "%{$searchValue}%")
                                    ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                            })
                            ->orWhereHas('suratMasuk', function (Builder $sm) use ($searchValue): void {
                                $sm->where('nomor_surat', 'like', "%{$searchValue}%")
                                    ->orWhere('nomor_agenda', 'like', "%{$searchValue}%")
                                    ->orWhere('perihal', 'like', "%{$searchValue}%");
                            });
                    });
            });
        }

        // Action filtering
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $filterParts = explode(':', $actionFilter);
            $filterType  = $filterParts[0] ?? '';
            $filterValue = $filterParts[1] ?? '';

            $hasFollowUpCondition = function ($sub): void {
                $sub->selectRaw('1')
                    ->from('tb_disposisi_suratmasuk as d_child')
                    ->join('tb_disposisi_suratmasuk as d_parent', 'd_parent.id_disposisi_suratmasuk', '=', 'tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id')
                    ->whereColumn('d_child.surat_masuk_id', 'd_parent.surat_masuk_id')
                    ->where('d_child.status', 'aktif')
                    ->where('d_child.workflow_context', DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                    ->whereColumn('d_child.id_disposisi_suratmasuk', '!=', 'tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id')
                    ->where(function ($actorMatch): void {
                        $actorMatch->whereColumn('d_child.assignment_id', 'tb_disposisi_suratmasuk_detail.kepada_assignment_id')
                            ->orWhereColumn('d_child.dibuat_oleh', 'tb_disposisi_suratmasuk_detail.kepada_id');
                    });
            };

            if ($filterType === 'read') {
                if ($filterValue === 'unread') {
                    $filteredQuery->where('tb_disposisi_suratmasuk_detail.status_detail', 'didisposisi')
                        ->whereNotExists($hasFollowUpCondition);
                } else {
                    $filteredQuery->where(function ($readQuery) use ($hasFollowUpCondition): void {
                        $readQuery->where('tb_disposisi_suratmasuk_detail.status_detail', '!=', 'didisposisi')
                            ->orWhereExists($hasFollowUpCondition);
                    });
                }
            } elseif ($filterType === 'disposition') {
                $hasTanggapanCondition = function ($sub): void {
                    $sub->whereNotNull('tb_disposisi_suratmasuk_detail.tanggapan')
                        ->where('tb_disposisi_suratmasuk_detail.tanggapan', '!=', '');
                };

                $hasDescendantsCondition = function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('tb_hirarki as h')
                        ->whereColumn('h.id_atas', 'tb_disposisi_suratmasuk_detail.kepada_jabatan_id');
                };

                if ($filterValue === 'done') {
                    $filteredQuery->where(function ($doneQuery) use ($hasFollowUpCondition, $hasTanggapanCondition): void {
                        $doneQuery->whereExists($hasFollowUpCondition)
                            ->orWhere($hasTanggapanCondition);
                    });
                } elseif ($filterValue === 'not-needed') {
                    $filteredQuery->whereNotExists($hasFollowUpCondition)
                        ->where(function ($noTanggapan): void {
                            $noTanggapan->whereNull('tb_disposisi_suratmasuk_detail.tanggapan')
                                ->orWhere('tb_disposisi_suratmasuk_detail.tanggapan', '');
                        })
                        ->whereNotExists($hasDescendantsCondition);
                } elseif ($filterValue === 'undone') {
                    $filteredQuery->whereNotExists($hasFollowUpCondition)
                        ->where(function ($noTanggapan): void {
                            $noTanggapan->whereNull('tb_disposisi_suratmasuk_detail.tanggapan')
                                ->orWhere('tb_disposisi_suratmasuk_detail.tanggapan', '');
                        })
                        ->whereExists($hasDescendantsCondition);
                }
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count('id_disposisi_suratmasuk_detail');

        $prioritySql = "CASE
            WHEN tb_disposisi_suratmasuk_detail.status_detail = 'didisposisi'
             AND (tb_disposisi_suratmasuk_detail.tanggapan IS NULL OR tb_disposisi_suratmasuk_detail.tanggapan = '')
             AND NOT EXISTS (
                 SELECT 1 FROM tb_disposisi_suratmasuk AS d_child
                 JOIN tb_disposisi_suratmasuk AS d_parent ON d_parent.id_disposisi_suratmasuk = tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id
                 WHERE d_child.surat_masuk_id = d_parent.surat_masuk_id
                   AND d_child.status = 'aktif'
                   AND d_child.workflow_context = '" . DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK . "'
                   AND d_child.id_disposisi_suratmasuk != tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id
                   AND (
                       d_child.assignment_id = tb_disposisi_suratmasuk_detail.kepada_assignment_id
                       OR d_child.dibuat_oleh = tb_disposisi_suratmasuk_detail.kepada_id
                   )
             )
            THEN 1
            ELSE 2
        END";

        $filteredQuery->select('tb_disposisi_suratmasuk_detail.*')
            ->selectRaw("({$prioritySql}) AS priority_group");

        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        $start  = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $pageQuery = $filteredQuery
            ->with([
                'kepada.currentAssignment.jabatan',
                'kepada.currentAssignment.assignmentType',
                'kepada.jabatan',
                'kepadaAssignment.jabatan',
                'kepadaAssignment.assignmentType',
                'perintah',
                'disposisiSuratMasuk' => function ($query): void {
                    $query->withCount([
                        'detail as penerima_count',
                        'tembusanDisposisiSuratMasuk as tembusan_count',
                    ])->with([
                        'assignment.jabatan',
                        'assignment.assignmentType',
                        'pembuat.currentAssignment.jabatan',
                        'pembuat.currentAssignment.assignmentType',
                        'pembuat.jabatan',
                        'detail.kepada.currentAssignment.jabatan',
                        'detail.kepada.currentAssignment.assignmentType',
                        'detail.kepada.jabatan',
                        'detail.kepadaAssignment.jabatan',
                        'detail.kepadaAssignment.assignmentType',
                        'suratMasuk.tujuan.jabatan',
                        'suratMasuk.diinputOleh.jabatan',
                        'suratMasuk.disposisiSuratMasuk.detail',
                    ]);
                },
            ])
            ->orderBy('priority_group', 'asc')
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id_disposisi_suratmasuk_detail');

        if ($paginate) {
            $pageQuery->skip($start)->take($length);
        }

        $page = $pageQuery->get();

        $hasAvailableKepada = ! $isSuperAdmin && $this->allowedKepadaList($user)->isNotEmpty();

        $rows = $page->map(function (DisposisiSuratMasukDetail $detail) use ($user, $hasAvailableKepada, $activeAssignmentIds): array {
            $detail = $this->decorateMasukDetail($detail);
            $detail->setAttribute(
                'is_direct_recipient',
                ! $user->isSuperAdmin()
                    && (
                        in_array((int) ($detail->kepada_assignment_id ?? $detail->kepada?->current_assignment_id ?? 0), $activeAssignmentIds, true)
                        || (empty($detail->kepada_assignment_id) && (int) $detail->kepada_id === (int) $user->id_karyawan)
                    )
            );
            $detail->setAttribute(
                'butuh_tindak_lanjut',
                $this->assignmentHasDescendantJabatan((int) ($detail->kepada_jabatan_id ?? 0))
            );

            $suratMasuk = $detail->disposisiSuratMasuk?->suratMasuk;
            $pembuatLabel = $detail->disposisiSuratMasuk?->getAttribute('pembuat_label') ?? '-';
            $isUnread = $detail->status_detail === 'didisposisi';
            $sudahDisposisi = (bool) $detail->getAttribute('sudah_membuat_disposisi_lanjutan');
            $butuhTindakLanjut = (bool) $detail->getAttribute('butuh_tindak_lanjut');
            $isRead = ($detail->status_detail !== 'didisposisi') || $sudahDisposisi;
            $canCreateDisposisi = $suratMasuk
                && ! ($user->isSuperAdmin() ?? false)
                && (bool) $detail->getAttribute('is_direct_recipient')
                && ! $sudahDisposisi;
            $tidakPerluTindakLanjut = !$butuhTindakLanjut;

            $tgl = $detail->tanggal;
            $tglStr = $tgl ? $tgl->format('d-m-Y') : '-';

            $eyeClass = $isRead ? 'btn-success' : 'btn-danger';
            $statusLihat = $isRead ? 'Sudah dilihat' : 'Belum dilihat';

            if ($sudahDisposisi) {
                $replyBtn = '<button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#modalDisposisiSudahDitindaklanjuti" title="Sudah didisposisi"><i class="fas fa-share-square"></i></button>';
            } elseif ($canCreateDisposisi) {
                if ($hasAvailableKepada) {
                    $replyBtn = '<a href="' . route('surat.disposisi.masuk.create', ['suratMasuk' => $suratMasuk->id_surat_masuk, 'parent_disposisi_id' => $detail->disposisi_suratmasuk_id]) . '" class="btn btn-sm ' . (! $isRead ? 'btn-danger' : ($butuhTindakLanjut ? 'btn-danger' : 'btn-secondary')) . '" title="Buat disposisi"><i class="fas fa-share-square"></i></a>';
                } else {
                    $replyBtn = '<button type="button" class="btn btn-sm ' . (! $isRead ? 'btn-danger' : ($butuhTindakLanjut ? 'btn-danger' : 'btn-secondary')) . '" data-toggle="modal" data-target="#modalNoDisposisiTarget" title="Tidak ada tujuan disposisi"><i class="fas fa-share-square"></i></button>';
                }
            } else {
                $isDirectRecipient = (bool) $detail->getAttribute('is_direct_recipient');
                $btnClass = $isDirectRecipient ? ($sudahDisposisi ? 'btn-success' : 'btn-danger') : ($sudahDisposisi ? 'btn-success' : 'btn-danger');
                $replyBtn = '<a href="' . route('surat.disposisi.masuk.show', $detail->id_disposisi_suratmasuk_detail) . '" class="btn btn-sm ' . $btnClass . '" title="Lihat status disposisi"><i class="fas fa-share-square"></i></a>';
            }

            // Kepada column: assignment jabatan label
            $recipientLabel = $detail->getAttribute('kepada_label') ?: $this->disposisiRecipientLabel($detail);
            $kepadaHtml = '<div class="disposisi-masuk-recipient-text" title="' . e($recipientLabel) . '">' . e($recipientLabel) . '</div>';

            $actionHtml = '<div class="disposisi-masuk-action-group">'
                . '<a href="' . route('surat.disposisi.masuk.show', $detail->id_disposisi_suratmasuk_detail) . '" class="btn btn-sm ' . $eyeClass . '" title="' . e($statusLihat) . '"><i class="fas fa-eye"></i></a>'
                . $replyBtn
                . '<a href="' . route('surat.disposisi.masuk.download.pdf', $detail->id_disposisi_suratmasuk_detail) . '" class="btn btn-sm btn-outline-primary" title="Download PDF"><i class="fas fa-download"></i></a>'
                . '</div>';

            $dispositionStatus = $sudahDisposisi ? 'done' : ($tidakPerluTindakLanjut ? 'not-needed' : 'undone');

            $rawDate = $tgl ? $tgl->format('Y-m-d') : '';

            return [
                'date'             => $tglStr,
                'date_order'       => $rawDate,
                'date_raw'         => $rawDate,
                'number'           => e($suratMasuk?->nomor_surat ?? '-'),
                'subject'          => '<div title="' . e($suratMasuk?->perihal ?? '-') . '">' . e($suratMasuk?->perihal ?? '-') . '</div>',
                'from'             => '<div>' . e($pembuatLabel) . '</div>',
                'to'               => $kepadaHtml,
                'action'           => $actionHtml,
                'read_status'      => $isUnread ? 'unread' : 'read',
                'disposition_status' => $dispositionStatus,
                'DT_RowAttr'       => [
                    'data-read-status' => $isUnread ? 'unread' : 'read',
                    'data-disposition-status' => $dispositionStatus,
                    'data-date' => $rawDate,
                ],
            ];
        })->values();

        return [
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows->values()->all(),
        ];
    }

    public function exportMasukExcel()
    {
        $disposisiMasuk = $this->masukRows();
        $rows = $disposisiMasuk->map(fn ($row) => [
            optional($row->tanggal)->format('d/m/Y') ?? '-',
            $row->disposisiSuratMasuk?->suratMasuk?->nomor_surat ?? '-',
            $row->disposisiSuratMasuk?->suratMasuk?->perihal ?? '-',
            $row->disposisiSuratMasuk?->pembuat_label ?? '-',
            $row->kepada_label ?? '-',
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Surat', 'Perihal', 'Dari', 'Kepada']), 'disposisi_surat_masuk_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportMasukPdf(): Response
    {
        $disposisiMasuk = $this->masukRows();
        $pdf = Pdf::loadView('surat.disposisi.masuk.export-pdf', compact('disposisiMasuk'))->setPaper('A4', 'landscape');

        return $pdf->stream('disposisi_surat_masuk.pdf');
    }

    public function downloadMasukPdf(DisposisiSuratMasukDetail $disposisiSuratDetail)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $disposisiSuratDetail->load([
            'kepada.jabatan',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.suratMasuk',
        ]);

        abort_unless($this->canViewDisposisiSuratDetail($disposisiSuratDetail, $user), 403);

        $pdf = Pdf::loadView('surat.disposisi.masuk.export-pdf', [
            'disposisiMasuk' => collect([$disposisiSuratDetail]),
        ])->setPaper('A4', 'landscape');

        return $pdf->download('disposisi_surat_masuk_'.$disposisiSuratDetail->id_disposisi_suratmasuk_detail.'.pdf');
    }

    public function keluar(Request $request): View|Response|\Illuminate\Http\JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->keluarDataTablesJson($request);
        }

        $initialData = $this->buildKeluarData($request, false);

        return response()
            ->view('surat.disposisi.keluar.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function keluarDataTablesJson(Request $request): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->buildKeluarData($request));
    }

    public function buildKeluarData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();
        $allowedCreatorAssignmentIds = $this->allowedMonitoringCreatorAssignmentIdsForSecretary($user);
        $allowedCreatorKaryawanIds = $this->allowedMonitoringCreatorKaryawanIdsForSecretary($user);

        $baseQuery = DisposisiSuratMasuk::query()
            ->whereIn('workflow_context', $this->disposisiKeluarWorkflowContexts());

        if (! $isSuperAdmin) {
            $baseQuery->where(function (Builder $sub) use ($allowedCreatorAssignmentIds, $allowedCreatorKaryawanIds): void {
                if (! empty($allowedCreatorAssignmentIds)) {
                    $sub->whereIn('assignment_id', $allowedCreatorAssignmentIds)
                        ->orWhereIn(
                            DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"),
                            $allowedCreatorAssignmentIds
                        );
                }

                if (! empty($allowedCreatorKaryawanIds)) {
                    $sub->orWhereIn('dibuat_oleh', $allowedCreatorKaryawanIds);
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count('id_disposisi_suratmasuk');

        $filteredQuery = clone $baseQuery;

        // Date period filtering on tanggal_mulai
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate  = trim((string) $request->input('start_date', ''));
        $endDate    = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_disposisi_suratmasuk.tanggal_mulai', $datePeriod, $startDate, $endDate);

        // Search filtering
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function (Builder $q) use ($searchValue): void {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_suratmasuk.assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"])
                    ->orWhereHas('pembuat', function (Builder $p) use ($searchValue): void {
                        $p->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('suratMasuk', function (Builder $sm) use ($searchValue): void {
                        $sm->where('nomor_surat', 'like', "%{$searchValue}%")
                            ->orWhere('nomor_agenda', 'like', "%{$searchValue}%")
                            ->orWhere('perihal', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('detail', function (Builder $d) use ($searchValue): void {
                        $d->where('kepada_nama_snapshot', 'like', "%{$searchValue}%")
                            ->orWhere('kepada_jabatan_snapshot', 'like', "%{$searchValue}%")
                            ->orWhereHas('kepada', fn ($k) => $k->where('nama_karyawan', 'like', "%{$searchValue}%"));
                    });
            });
        }

        // Action filtering
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $hasUnreadRecipientCondition = function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('tb_disposisi_suratmasuk_detail as d_unread')
                    ->whereColumn('d_unread.disposisi_suratmasuk_id', 'tb_disposisi_suratmasuk.id_disposisi_suratmasuk')
                    ->where('d_unread.status_detail', 'didisposisi');
            };

            $hasDetailRecipientsCondition = function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('tb_disposisi_suratmasuk_detail as d_exist')
                    ->whereColumn('d_exist.disposisi_suratmasuk_id', 'tb_disposisi_suratmasuk.id_disposisi_suratmasuk');
            };

            if ($actionFilter === 'read:read') {
                $filteredQuery->whereExists($hasDetailRecipientsCondition)
                    ->whereNotExists($hasUnreadRecipientCondition);
            } elseif ($actionFilter === 'read:unread') {
                $filteredQuery->whereExists($hasUnreadRecipientCondition);
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count('id_disposisi_suratmasuk');
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        $start  = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $pageQuery = $filteredQuery
            ->withCount(['tembusanDisposisiSuratMasuk as tembusan_count'])
            ->with([
                'assignment.jabatan',
                'assignment.assignmentType',
                'pembuat.currentAssignment.jabatan',
                'pembuat.currentAssignment.assignmentType',
                'pembuat.jabatan',
                'suratMasuk.tujuan.jabatan',
                'suratMasuk.diinputOleh.jabatan',
                'suratMasuk.disposisiSuratMasuk',
                'detail.kepada.currentAssignment.jabatan',
                'detail.kepada.currentAssignment.assignmentType',
                'detail.kepada.jabatan',
                'detail.kepadaAssignment.jabatan',
                'detail.kepadaAssignment.assignmentType',
                'detail.perintah',
                'tembusanDisposisiSuratMasuk.assignment.jabatan',
                'tembusanDisposisiSuratMasuk.assignment.assignmentType',
                'tembusanDisposisiSuratMasuk.karyawan.currentAssignment.jabatan',
                'tembusanDisposisiSuratMasuk.karyawan.currentAssignment.assignmentType',
                'tembusanDisposisiSuratMasuk.karyawan.jabatan',
                'tembusanDisposisiSuratMasuk.perintah',
            ])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('created_at');

        if ($paginate) {
            $pageQuery->skip($start)->take($length);
        }

        $page = $pageQuery->get();

        $page->each(function (DisposisiSuratMasuk $disposisi): void {
            $disposisi->setAttribute('pembuat_label', $this->disposisiCreatorLabel($disposisi));
            $disposisi->detail?->each(function (DisposisiSuratMasukDetail $detail): void {
                $detail->setAttribute('kepada_label', $this->disposisiRecipientLabel($detail));
                $detail->setAttribute(
                    'butuh_tindak_lanjut',
                    $this->assignmentHasDescendantJabatan((int) ($detail->kepada_jabatan_id ?? 0))
                );
            });
            $disposisi->tembusanDisposisiSuratMasuk?->each(function (TembusanDisposisiSuratMasuk $tembusan): void {
                $tembusan->setAttribute('assignment_label', $this->tembusanAssignmentLabel($tembusan));
            });
        });

        $rows = $page->map(function (DisposisiSuratMasuk $disposisi): array {
            $suratMasuk = $disposisi->suratMasuk;
            $pembuatLabel = $disposisi->getAttribute('pembuat_label') ?? '-';
            $detailRecipients = $disposisi->detail ?? collect();
            $tembusanRecipients = $disposisi->tembusanDisposisiSuratMasuk ?? collect();
            $hasDetailRecipients = $detailRecipients->isNotEmpty();
            $penerimaItems = $hasDetailRecipients ? $detailRecipients : $tembusanRecipients;
            $jumlahPenerima = $penerimaItems->count();
            $jumlahBelumDilihat = $hasDetailRecipients
                ? $detailRecipients->filter(fn ($d) => $d->status_detail === 'didisposisi')->count()
                : $tembusanRecipients->filter(fn ($t) => ! $t->dilihat_at)->count();
            $semuaSudahDilihat = $jumlahPenerima > 0 && $jumlahBelumDilihat === 0;

            $tgl = $disposisi->tanggal_mulai;
            $tanggalRowOrder = $tgl ? $tgl->format('Y-m-d H:i:s') : '';
            $tanggalRowLabel = $tgl ? $tgl->format('d-m-Y') : '-';

            $detailTarget = $detailRecipients->sortBy('id_disposisi_suratmasuk_detail')->first();
            if ($detailTarget) {
                $detailActionUrl = route('surat.disposisi.keluar.show', $detailTarget->id_disposisi_suratmasuk_detail);
                $historyActionUrl = route('surat.disposisi.history', [
                    'disposisiSuratDetail' => $detailTarget->id_disposisi_suratmasuk_detail,
                    'source' => 'keluar',
                ]);
            } else {
                $detailActionUrl = route('surat.disposisi.keluar.header.show', $disposisi->id_disposisi_suratmasuk);
                $historyActionUrl = $detailActionUrl;
            }

            $semuaSudahSelesai = false;
            if ($hasDetailRecipients) {
                $semuaSudahSelesai = $jumlahPenerima > 0 && $detailRecipients->every(function ($detail): bool {
                    return $detail->status_detail !== 'didisposisi';
                });
            } else {
                $semuaSudahSelesai = $jumlahPenerima > 0 && $jumlahBelumDilihat === 0;
            }

            $statusLabel = $semuaSudahDilihat ? 'Selesai' : 'Belum Dibaca';
            $statusClass = $semuaSudahDilihat ? 'is-done' : 'is-cancelled';

            $eyeIndicatorClass = $semuaSudahDilihat ? 'is-active' : 'is-cancelled';
            $eyeTitle = $semuaSudahDilihat ? 'Lihat detail disposisi' : 'Lihat dan tandai dibaca';
            $eyeBtn = '<a href="' . $detailActionUrl . '" class="btn btn-sm disposisi-keluar-indicator ' . $eyeIndicatorClass . '" title="' . e($eyeTitle) . '" aria-label="' . e($eyeTitle) . '"><i class="fas fa-eye"></i></a>';
            $historyBtn = '<a href="' . $historyActionUrl . '" class="btn btn-sm disposisi-keluar-indicator ' . $eyeIndicatorClass . '" title="Lihat riwayat disposisi" aria-label="Lihat riwayat disposisi"><i class="fas fa-share-square"></i></a>';
            $printBtn = '<a href="' . route('surat.disposisi.keluar.download.pdf', $disposisi->id_disposisi_suratmasuk) . '" class="btn btn-sm btn-outline-primary disposisi-keluar-detail-button" title="Unduh PDF surat" aria-label="Unduh PDF surat" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="disposisi-keluar-action-icons justify-content-center">' . $eyeBtn . $historyBtn . $printBtn . '</div>';

            $recipientLabels = ($disposisi->detail ?? collect())
                ->map(fn ($detail) => $detail->getAttribute('kepada_label') ?: $this->disposisiRecipientLabel($detail))
                ->filter(fn ($l) => filled($l) && $l !== '-')
                ->values();

            if ($recipientLabels->isEmpty()) {
                $recipientLabels = ($disposisi->tembusanDisposisiSuratMasuk ?? collect())
                    ->map(fn ($tembusan) => $tembusan->getAttribute('assignment_label') ?: $this->tembusanAssignmentLabel($tembusan))
                    ->filter(fn ($l) => filled($l) && $l !== '-')
                    ->values();
            }

            if ($recipientLabels->isNotEmpty()) {
                $count = $recipientLabels->count();
                if ($count > 1) {
                    $visibleLabels = $recipientLabels->take(3);
                    $recipientItems = $visibleLabels->map(fn ($r) => '<li>' . e($r) . '</li>')->implode('');
                    $recipientHtml = '<ol class="disposisi-keluar-recipient-list mb-0 pl-3">' . $recipientItems . '</ol>';
                    if ($count > 3) {
                        $recipientHtml .= '<span class="text-muted font-italic mt-1 d-block">+' . ($count - 3) . ' lainnya</span>';
                    }
                } else {
                    $recipientHtml = e($recipientLabels->first());
                }
            } else {
                $recipientHtml = '<span class="disposisi-keluar-recipient-text text-muted">Belum ada tujuan</span>';
            }

            $perihal = $suratMasuk?->perihal ?? '-';
            $perihalRingkas = \Illuminate\Support\Str::limit($perihal, 50);

            $dateHtml = '<span class="disposisi-keluar-date-text">' . e($tanggalRowLabel) . '</span>';
            $fromHtml = '<span class="disposisi-keluar-number-text disposisi-keluar-sender-stack" title="' . e($pembuatLabel) . '"><span class="disposisi-keluar-sender-jabatan">' . e($pembuatLabel) . '</span></span>';
            $subjectHtml = '<div class="disposisi-keluar-subject-text disposisi-keluar-text-clamp-3" title="' . e($perihal) . '">' . e($perihalRingkas) . '</div>';
            $statusHtml = '<span class="disposisi-keluar-status-badge ' . $statusClass . '">' . $statusLabel . '</span>';

            $rawDate = $tgl ? $tgl->format('Y-m-d') : '';

            return [
                'date'               => $dateHtml,
                'date_order'         => $rawDate,
                'date_raw'           => $rawDate,
                'number'             => e($suratMasuk?->nomor_surat ?? '-'),
                'subject'            => $subjectHtml,
                'from'               => $fromHtml,
                'to'                 => $recipientHtml,
                'recipient'          => $recipientHtml,
                'status'             => $statusHtml,
                'action'             => $actionHtml,
                'read_status'        => $semuaSudahDilihat ? 'read' : 'unread',
                'disposition_status' => $semuaSudahSelesai ? 'done' : 'undone',
                'DT_RowAttr'         => [
                    'data-read-status' => $semuaSudahDilihat ? 'read' : 'unread',
                    'data-disposition-status' => $semuaSudahSelesai ? 'done' : 'undone',
                    'data-date' => $rawDate,
                ],
            ];
        })->values();

        return [
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows->values()->all(),
        ];
    }

    public function exportKeluarExcel()
    {
        $disposisiKeluar = $this->keluarRows();
        $rows = $disposisiKeluar->flatMap(function ($d) {
            $pembuatLabel = $d->pembuat_label ?? $this->disposisiCreatorLabel($d);
            $tanggal = optional($d->tanggal_mulai)->format('d/m/Y') ?? '-';
            $nomorSurat = $d->suratMasuk?->nomor_surat ?? '-';
            $perihal = $d->suratMasuk?->perihal ?? '-';

            if ($d->detail->isEmpty()) {
                return [[
                    $tanggal,
                    $pembuatLabel,
                    $perihal,
                    'Belum ada penerima',
                    'Belum Dibaca',
                ]];
            }

            return $d->detail->map(function ($detail) use ($tanggal, $pembuatLabel, $perihal): array {
                $isRead = $detail->status_detail !== 'didisposisi';
                $recipientLabel = $detail->kepada_label ?? $this->disposisiRecipientLabel($detail);

                return [
                    $tanggal,
                    $pembuatLabel,
                    $perihal,
                    $recipientLabel,
                    $isRead ? 'Selesai' : 'Belum Dibaca',
                ];
            })->all();
        })->values()->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Dari', 'Perihal', 'Kepada', 'Status']), 'disposisi_surat_keluar_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportKeluarPdf(): Response
    {
        $disposisiKeluar = $this->keluarRows();
        $pdf = Pdf::loadView('surat.disposisi.keluar.export-pdf', compact('disposisiKeluar'))->setPaper('A4', 'landscape');

        return $pdf->stream('disposisi_surat_keluar.pdf');
    }

    public function downloadKeluarPdf(DisposisiSuratMasuk $disposisiSurat): Response
    {
        $disposisi = $this->keluarRows()
            ->first(fn (DisposisiSuratMasuk $item): bool => (int) $item->getKey() === (int) $disposisiSurat->getKey());

        abort_unless($disposisi, 404);

        return app(StoredSuratFileService::class)->downloadDisposisiFiles($disposisi);
    }

    public function showKeluarHeader(
        Request $request,
        DisposisiSuratMasuk $disposisiSurat
    ): View|RedirectResponse {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedCreatorAssignmentIds = $this->allowedMonitoringCreatorAssignmentIdsForSecretary($user);
        $allowedCreatorKaryawanIds = $this->allowedMonitoringCreatorKaryawanIdsForSecretary($user);

        $creatorAssignmentId = (int) ($disposisiSurat->assignment_id ?? 0);
        $creatorKaryawanId = (int) ($disposisiSurat->dibuat_oleh ?? 0);
        $snapshotAssignmentId = (int) data_get($disposisiSurat->assignment_snapshot, 'assignment_id', 0);

        abort_unless(
            $user->isSuperAdmin()
                || ($creatorAssignmentId > 0 && in_array($creatorAssignmentId, $allowedCreatorAssignmentIds, true))
                || ($creatorKaryawanId > 0 && in_array($creatorKaryawanId, $allowedCreatorKaryawanIds, true))
                || ($snapshotAssignmentId > 0 && in_array($snapshotAssignmentId, $allowedCreatorAssignmentIds, true)),
            403
        );

        $detail = $disposisiSurat->detail()
            ->orderBy('id_disposisi_suratmasuk_detail')
            ->first();

        if (! $detail) {
            $detail = new DisposisiSuratMasukDetail;
            $detail->forceFill([
                'disposisi_suratmasuk_id' => (int) $disposisiSurat->id_disposisi_suratmasuk,
                'status_detail' => 'didisposisi',
                'tanggal' => $disposisiSurat->tanggal_mulai?->toDateString(),
                'created_at' => $disposisiSurat->created_at,
                'updated_at' => $disposisiSurat->updated_at,
            ]);
            $detail->setRelation('disposisiSuratMasuk', $disposisiSurat);
        }

        $request->query->set('source', 'keluar');

        return $this->show($request, $detail);
    }

    private function masukRows(): Collection
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedRecipientIds = $this->allowedMonitoringRecipientAssignmentIdsForSecretary($user);
        $allowedUserIds = $this->allowedMonitoringRecipientKaryawanIdsForSecretary($user);

        $query = DisposisiSuratMasukDetail::query()
            ->with([
                'kepada.currentAssignment.jabatan',
                'kepada.currentAssignment.assignmentType',
                'kepada.jabatan',
                'kepadaAssignment.jabatan',
                'kepadaAssignment.assignmentType',
                'perintah',
                'disposisiSuratMasuk' => function ($query): void {
                    $query->withCount([
                        'detail as penerima_count',
                        'tembusanDisposisiSuratMasuk as tembusan_count',
                    ])->with([
                        'assignment.jabatan',
                        'assignment.assignmentType',
                        'pembuat.currentAssignment.jabatan',
                        'pembuat.currentAssignment.assignmentType',
                        'pembuat.jabatan',
                        'detail.kepada.currentAssignment.jabatan',
                        'detail.kepada.currentAssignment.assignmentType',
                        'detail.kepada.jabatan',
                        'detail.kepadaAssignment.jabatan',
                        'detail.kepadaAssignment.assignmentType',
                        'suratMasuk.tujuan.jabatan',
                        'suratMasuk.diinputOleh.jabatan',
                        'suratMasuk.disposisiSuratMasuk.detail',
                    ]);
                },
            ])
            ->orderByDesc('tanggal');

        if (! $user->isSuperAdmin()) {
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;
            $inboxDetailIds = $this->documentInboxOriginIds(
                DocumentInbox::TYPE_DISPOSISI_MASUK,
                DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
                $allowedRecipientIds
            );

            $query->where(function ($sub) use ($inboxDetailIds, $allowedRecipientIds, $allowedUserIds, $hasActiveAssignment): void {
                if (! empty($inboxDetailIds)) {
                    $sub->whereIn('id_disposisi_suratmasuk_detail', $inboxDetailIds);
                }

                if (! empty($allowedRecipientIds)) {
                    $sub->orWhereIn('kepada_assignment_id', $allowedRecipientIds);
                }

                if (! empty($allowedUserIds)) {
                    if ($hasActiveAssignment) {
                        $sub->orWhere(function ($fallbackQ) use ($allowedUserIds): void {
                            $fallbackQ->whereNull('kepada_assignment_id')
                                ->whereIn('kepada_id', $allowedUserIds);
                        });
                    } else {
                        $sub->orWhereIn('kepada_id', $allowedUserIds);
                    }
                }
            });
        }

        return $query
            ->whereHas('disposisiSuratMasuk', function ($disposisiQuery): void {
                $disposisiQuery->whereIn('workflow_context', [DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK]);
            })
            ->get()
            ->map(function (DisposisiSuratMasukDetail $detail) use ($user): DisposisiSuratMasukDetail {
                $detail = $this->decorateMasukDetail($detail);
                $detail->setAttribute(
                    'is_direct_recipient',
                    ! $user->isSuperAdmin()
                        && (
                            (int) $detail->kepada_id === (int) $user->id_karyawan
                            || in_array((int) ($detail->kepada_assignment_id ?? $detail->kepada?->current_assignment_id ?? 0), $this->activeAssignmentIds($user), true)
                        )
                );
                $detail->setAttribute(
                    'butuh_tindak_lanjut',
                    $this->assignmentHasDescendantJabatan((int) ($detail->kepada_jabatan_id ?? 0))
                );

                return $detail;
            })
            ->sort(fn (DisposisiSuratMasukDetail $left, DisposisiSuratMasukDetail $right): int => $this->compareMasukDetailPriority($left, $right))
            ->values();
    }

    private function keluarRows(): Collection
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedCreatorAssignmentIds = $this->allowedMonitoringCreatorAssignmentIdsForSecretary($user);
        $allowedCreatorKaryawanIds = $this->allowedMonitoringCreatorKaryawanIdsForSecretary($user);

        $query = DisposisiSuratMasuk::query()
            ->withCount([
                'tembusanDisposisiSuratMasuk as tembusan_count',
            ])
            ->with([
                'assignment.jabatan',
                'assignment.assignmentType',
                'pembuat.currentAssignment.jabatan',
                'pembuat.currentAssignment.assignmentType',
                'pembuat.jabatan',
                'suratMasuk.tujuan.jabatan',
                'suratMasuk.diinputOleh.jabatan',
                'suratMasuk.disposisiSuratMasuk',
                'detail.kepada.currentAssignment.jabatan',
                'detail.kepada.currentAssignment.assignmentType',
                'detail.kepada.jabatan',
                'detail.kepadaAssignment.jabatan',
                'detail.kepadaAssignment.assignmentType',
                'detail.perintah',
                'tembusanDisposisiSuratMasuk.assignment.jabatan',
                'tembusanDisposisiSuratMasuk.assignment.assignmentType',
                'tembusanDisposisiSuratMasuk.karyawan.currentAssignment.jabatan',
                'tembusanDisposisiSuratMasuk.karyawan.currentAssignment.assignmentType',
                'tembusanDisposisiSuratMasuk.karyawan.jabatan',
                'tembusanDisposisiSuratMasuk.perintah',
            ])
            ->orderByDesc('tanggal_mulai');
        if (! $user->isSuperAdmin()) {
            $query->where(function ($sub) use ($allowedCreatorAssignmentIds, $allowedCreatorKaryawanIds): void {
                if (! empty($allowedCreatorAssignmentIds)) {
                    $sub->whereIn('assignment_id', $allowedCreatorAssignmentIds)
                        ->orWhereIn(
                            DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"),
                            $allowedCreatorAssignmentIds
                        );
                }

                if (! empty($allowedCreatorKaryawanIds)) {
                    $sub->orWhereIn('dibuat_oleh', $allowedCreatorKaryawanIds);
                }
            });
        }

        return $query
            ->whereIn('workflow_context', $this->disposisiKeluarWorkflowContexts())
            ->get()
            ->each(function (DisposisiSuratMasuk $disposisi): void {
                $disposisi->setAttribute('pembuat_label', $this->disposisiCreatorLabel($disposisi));
                $disposisi->detail?->each(function (DisposisiSuratMasukDetail $detail): void {
                    $detail->setAttribute('kepada_label', $this->disposisiRecipientLabel($detail));
                });
                $disposisi->tembusanDisposisiSuratMasuk?->each(function (TembusanDisposisiSuratMasuk $tembusan): void {
                    $tembusan->setAttribute('assignment_label', $this->tembusanAssignmentLabel($tembusan));
                });
            });
    }

    public function show(Request $request, DisposisiSuratMasukDetail $disposisiSuratDetail): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $routeName = (string) ($request->route()?->getName() ?? '');
        $isKeluarContext = $request->query('source') === 'keluar'
            || $routeName === 'surat.disposisi.keluar.show';

        $disposisiSuratDetail->load([
            'kepada.currentAssignment.jabatan',
            'kepada.jabatan',
            'kepadaAssignment.jabatan',
            'perintah',
            'disposisiSuratMasuk.assignment.jabatan',
            'disposisiSuratMasuk.pembuat.currentAssignment.jabatan',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.urgensiDisposisi',
            'disposisiSuratMasuk.detail.kepada.currentAssignment.jabatan',
            'disposisiSuratMasuk.detail.kepada.jabatan',
            'disposisiSuratMasuk.detail.kepadaAssignment.jabatan',
            'disposisiSuratMasuk.detail.perintah',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.assignment.jabatan',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.karyawan.currentAssignment.jabatan',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.karyawan.jabatan',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.perintah',
            'disposisiSuratMasuk.suratMasuk.tujuan.jabatan',
            'disposisiSuratMasuk.suratMasuk.diinputOleh.jabatan',
            'disposisiSuratMasuk.suratMasuk.lampiranFile',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.lampiranFile',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.assignmentType',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.karyawan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.personil.assignment',
            'disposisiSuratMasuk.suratMasuk.suratTugas.personil.karyawan.currentAssignment.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.personil.karyawan.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.pemeriksaRelasi.assignment',
            'disposisiSuratMasuk.suratMasuk.suratTugas.pemeriksaRelasi.karyawan.currentAssignment.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.pemeriksaRelasi.karyawan.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.penandatanganAssignment',
            'disposisiSuratMasuk.suratMasuk.suratTugas.penandatangan.currentAssignment.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratTugas.penandatangan.jabatan',
        ]);

        $this->decorateMasukDetail($disposisiSuratDetail);

        $disposisiSurat = $disposisiSuratDetail->disposisiSuratMasuk;
        if ($disposisiSurat) {
            $disposisiSurat->setAttribute('pembuat_label', $this->disposisiCreatorLabel($disposisiSurat));
            $disposisiSurat->detail?->each(function (DisposisiSuratMasukDetail $detail): void {
                $detail->setAttribute('kepada_label', $this->disposisiRecipientLabel($detail));
            });
            $disposisiSurat->tembusanDisposisiSuratMasuk?->each(function (TembusanDisposisiSuratMasuk $tembusan): void {
                $tembusan->setAttribute('assignment_label', $this->tembusanAssignmentLabel($tembusan));
            });
        }

        $suratMasuk = $disposisiSuratDetail->disposisiSuratMasuk?->suratMasuk;
        $documentPresentation = $suratMasuk
            ? (new SuratDocumentPresenter)->forSuratMasuk($suratMasuk)
            : null;

        if ($suratMasuk) {
            $asal = (string) ($suratMasuk->asal ?? '');

            $suratMasuk->setAttribute('asal_label', match ($asal) {
                SuratMasuk::ASAL_REKAM_SURAT_MASUK => 'Rekam Surat Masuk',
                SuratMasuk::ASAL_SURAT_KELUAR => 'Surat Keluar Internal',
                default => 'Tidak diketahui',
            });

            $suratMasuk->setAttribute('asal_is_internal', $asal === SuratMasuk::ASAL_SURAT_KELUAR);
        }

        // Saat dibuka dari modul keluar (outbox), akses detail dibatasi ke pembuat/pengirim atau superadmin.
        if ($isKeluarContext) {
            if (! $this->canViewDisposisiSuratKeluarOutbox($disposisiSuratDetail, $user)) {
                return $this->redirectBackWithWarning(
                    'surat.disposisi.keluar',
                    'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
                );
            }
        } else {
            if (! $this->canViewDisposisiSuratDetail($disposisiSuratDetail, $user)) {
                return $this->redirectBackWithWarning(
                    'surat.disposisi.masuk',
                    'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
                );
            }
        }

        $isSecretaryMonitoringDisposition = $this->isSecretaryMonitoringDisposition($disposisiSuratDetail, $user);
        $isSecretaryMonitoringDispositionOutbox = $this->isSecretaryMonitoringDispositionOutbox($disposisiSuratDetail, $user);

        // Business rule:
        // - direct disposition recipient may mark their own row as read
        // - secretary monitoring a superior's disposition is read-only and must not mark the superior as read
        $this->markDisposisiAsViewed($disposisiSuratDetail, $user);
        $this->decorateMasukDetail($disposisiSuratDetail);

        $canCreateDisposisiSurat = $suratMasuk
            && $this->canCreateDisposisiForSuratMasuk($suratMasuk, $user)
            && ! $user->isSuperAdmin()
            && ! $isSecretaryMonitoringDisposition;
        $hasAvailableKepada = $canCreateDisposisiSurat
            ? $this->allowedKepadaList($user)->isNotEmpty()
            : false;
        $isDetailRecipient = ! $isSecretaryMonitoringDisposition
            && ! $user->isSuperAdmin()
            && (
                (int) $disposisiSuratDetail->kepada_id === (int) $user->id_karyawan
                || in_array((int) ($disposisiSuratDetail->kepada_assignment_id ?? $disposisiSuratDetail->kepada?->current_assignment_id ?? 0), $this->activeAssignmentIds($user), true)
            );
        $historyDetails = $this->collectHistoryDisposisiForSuratMasuk($suratMasuk);

        return view($isKeluarContext ? 'surat.disposisi.keluar.show' : 'surat.disposisi.masuk.show', [
            'detail' => $disposisiSuratDetail,
            'historyDetails' => $historyDetails,
            'canCreateDisposisiSurat' => $canCreateDisposisiSurat,
            'hasAvailableKepada' => $hasAvailableKepada,
            'isDetailRecipient' => $isDetailRecipient,
            'isSecretaryMonitoringDisposition' => $isSecretaryMonitoringDisposition,
            'isSecretaryMonitoringDispositionOutbox' => $isSecretaryMonitoringDispositionOutbox,
            'documentPresentation' => $documentPresentation,
        ]);
    }

    public function history(Request $request, DisposisiSuratMasukDetail $disposisiSuratDetail): Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isKeluarContext = $request->query('source') === 'keluar';

        $disposisiSuratDetail->load([
            'kepada.jabatan',
            'perintah',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.detail.kepada.jabatan',
            'disposisiSuratMasuk.detail.perintah',
            'disposisiSuratMasuk.suratMasuk.tujuan.jabatan',
            'disposisiSuratMasuk.suratMasuk.diinputOleh.jabatan',
        ]);

        $suratMasuk = $disposisiSuratDetail->disposisiSuratMasuk?->suratMasuk;
        if ($suratMasuk) {
            $suratMasuk->loadMissing([
                'disposisiSuratMasuk.pembuat.jabatan',
                'disposisiSuratMasuk.detail.kepada.jabatan',
                'disposisiSuratMasuk.detail.perintah',
            ]);
        }

        $history = $this->collectHistoryDisposisiForSuratMasuk($suratMasuk);

        $historyAccessSource = $history->isNotEmpty() ? $history : collect([$disposisiSuratDetail]);
        $canViewHistory = $this->canViewCompleteDisposisiHistory($suratMasuk, $user)
            || $historyAccessSource->contains(function (DisposisiSuratMasukDetail $historyDetail) use ($isKeluarContext, $user): bool {
                return $isKeluarContext
                    ? $this->canViewDisposisiSuratKeluarOutbox($historyDetail, $user)
                    : $this->canViewDisposisiSuratDetail($historyDetail, $user);
            });

        abort_unless($canViewHistory, 403);

        $pdf = Pdf::loadView('surat.pdf.history-disposisi', compact(
            'disposisiSuratDetail',
            'history',
            'suratMasuk',
            'isKeluarContext',
        ))->setPaper('A4', 'portrait');

        $filename = $isKeluarContext
            ? 'history_disposisi_surat_keluar_'.$disposisiSuratDetail->id_disposisi_suratmasuk_detail.'.pdf'
            : 'history_disposisi_surat_masuk_'.$disposisiSuratDetail->id_disposisi_suratmasuk_detail.'.pdf';

        return $pdf->stream($filename);
    }

    public function historyModal(Request $request, DisposisiSuratMasukDetail $disposisiSuratDetail): Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isKeluarContext = $request->query('source') === 'keluar';

        $disposisiSuratDetail->load([
            'kepada.jabatan',
            'perintah',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.detail.kepada.jabatan',
            'disposisiSuratMasuk.detail.perintah',
            'disposisiSuratMasuk.suratMasuk.tujuan.jabatan',
            'disposisiSuratMasuk.suratMasuk.diinputOleh.jabatan',
        ]);

        $suratMasuk = $disposisiSuratDetail->disposisiSuratMasuk?->suratMasuk;
        if ($suratMasuk) {
            $suratMasuk->loadMissing([
                'disposisiSuratMasuk.pembuat.jabatan',
                'disposisiSuratMasuk.detail.kepada.jabatan',
                'disposisiSuratMasuk.detail.perintah',
            ]);
        }

        $history = $this->collectHistoryDisposisiForSuratMasuk($suratMasuk);

        $historyAccessSource = $history->isNotEmpty() ? $history : collect([$disposisiSuratDetail]);
        $canViewHistory = $this->canViewCompleteDisposisiHistory($suratMasuk, $user)
            || $historyAccessSource->contains(function (DisposisiSuratMasukDetail $historyDetail) use ($isKeluarContext, $user): bool {
                return $isKeluarContext
                    ? $this->canViewDisposisiSuratKeluarOutbox($historyDetail, $user)
                    : $this->canViewDisposisiSuratDetail($historyDetail, $user);
            });

        abort_unless($canViewHistory, 403);

        return response()->view('surat.disposisi.modals.modal-history-disposisi-body', [
            'historyDetails' => $history,
            'detail' => $disposisiSuratDetail,
            'suratMasuk' => $suratMasuk,
            'isDisposisiKeluarView' => $isKeluarContext,
        ]);
    }

    /**
     * @return Collection<int, DisposisiSuratMasukDetail>
     */
    private function collectHistoryDisposisiForSuratMasuk(?SuratMasuk $suratMasuk): Collection
    {
        return app(DisposisiHistoryService::class)->forSuratMasuk($suratMasuk);
    }

    private function canViewCompleteDisposisiHistory(?SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! $suratMasuk || $user->isSuperAdmin()) {
            return (bool) $suratMasuk && $user->isSuperAdmin();
        }

        $visibleAssignmentIds = collect($this->assignmentAccessIdsForSecretary($user));
        if ($visibleAssignmentIds->isEmpty()) {
            return false;
        }

        $suratMasukRows = filled($suratMasuk->surat_keluar_id)
            ? SuratMasuk::query()
                ->where('surat_keluar_id', $suratMasuk->surat_keluar_id)
                ->get()
            : collect([$suratMasuk]);

        $suratMasukIds = $suratMasukRows
            ->pluck('id_surat_masuk')
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        $documentAssignmentIds = $suratMasukRows
            ->flatMap(fn (SuratMasuk $row): array => [
                $row->pengirim_assignment_id,
                $row->tujuan_assignment_id,
                $row->diinput_assignment_id,
            ])
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        $disposisiList = DisposisiSuratMasuk::query()
            ->with(['detail', 'tembusanDisposisiSuratMasuk'])
            ->whereIn('surat_masuk_id', $suratMasukIds->all())
            ->get();

        $disposisiAssignmentIds = $disposisiList
            ->flatMap(function (DisposisiSuratMasuk $disposisi): Collection {
                return collect([$disposisi->assignment_id])
                    ->concat(collect($disposisi->detail ?? [])->pluck('kepada_assignment_id'))
                    ->concat(collect($disposisi->tembusanDisposisiSuratMasuk ?? [])->pluck('assignment_id'));
            })
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        if (Schema::hasTable('tb_document_actors')) {
            $documentAssignmentIds = $documentAssignmentIds->merge(
                DocumentActor::query()
                    ->where('document_type', 'surat_keluar')
                    ->whereIn('document_id', $suratMasukRows->pluck('surat_keluar_id')->filter()->all())
                    ->pluck('assignment_id')
            );
        }

        if (Schema::hasTable('tb_document_recipients')) {
            $documentAssignmentIds = $documentAssignmentIds->merge(
                DocumentRecipient::query()
                    ->where('document_type', 'surat_keluar')
                    ->whereIn('document_id', $suratMasukRows->pluck('surat_keluar_id')->filter()->all())
                    ->pluck('assignment_id')
            );
        }

        return $visibleAssignmentIds
            ->intersect($documentAssignmentIds->merge($disposisiAssignmentIds))
            ->isNotEmpty();
    }

    public function storeTanggapan(
        StoreDisposisiSuratTanggapanRequest $request,
        DisposisiSuratMasukDetail $disposisiSuratDetail,
    ): RedirectResponse {
        /** @var Karyawan $user */
        $user = Auth::user();

        $isDirectRecipient = in_array(
            (int) ($disposisiSuratDetail->kepada_assignment_id ?? 0),
            $this->activeAssignmentIds($user),
            true
        );
        $isTembusanRecipient = $this->canRespondTembusanDisposisi($disposisiSuratDetail, $user);

        abort_unless($isDirectRecipient || $isTembusanRecipient, 403);

        $disposisiSuratDetail->loadMissing('disposisiSuratMasuk.suratMasuk.suratKeluar');
        $suratMasuk = $disposisiSuratDetail->disposisiSuratMasuk?->suratMasuk;
        abort_if(
            $suratMasuk && $this->isLinkedSuratKeluarFinalCancelled($suratMasuk),
            403,
            'Dokumen final sudah dibatalkan sehingga tidak dapat ditindaklanjuti.'
        );

        $isUpdate = filled($disposisiSuratDetail->tanggapan);
        $tanggapan = trim((string) ($request->validated('tanggapan') ?? ''));

        $tanggapanTimestamp = now();
        $disposisiSuratDetail->forceFill([
            'tanggapan' => $tanggapan !== '' ? $tanggapan : null,
            'ditanggapi_pada' => $tanggapan !== '' ? $tanggapanTimestamp : null,
            'status_detail' => 'dibaca',
        ])->save();

        $this->markDocumentInboxRead(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            (int) $disposisiSuratDetail->id_disposisi_suratmasuk_detail,
            $this->activeAssignmentIds($user),
            $tanggapanTimestamp
        );

        $redirectUrl = $request->input('context') === 'tembusan_disposisi'
            ? route('surat.tembusan.disposisi.show', $disposisiSuratDetail)
            : route('surat.disposisi.masuk.show', $disposisiSuratDetail);

        return redirect()
            ->to($redirectUrl)
            ->with('success', $isUpdate
                ? 'Tanggapan disposisi berhasil diperbarui.'
                : 'Tanggapan disposisi berhasil disimpan.');
    }

    private function canRespondTembusanDisposisi(
        DisposisiSuratMasukDetail $detail,
        Karyawan $user
    ): bool {
        if ($user->isSuperAdmin() || ! Schema::hasTable('tb_document_inbox')) {
            return false;
        }

        $assignmentIds = $this->activeAssignmentIds($user);
        if ($assignmentIds === []) {
            return false;
        }

        return DocumentInbox::query()
            ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
            ->where('inbox_role', DocumentInbox::ROLE_DISPOSITION_CC)
            ->where('origin_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
            ->where('origin_id', (int) ($detail->disposisi_suratmasuk_id ?? 0))
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->exists();
    }

    public function create(Request $request, SuratMasuk $suratMasuk): View|RedirectResponse
    {
        $user = Auth::user();
        $workflowContext = $this->normalizeWorkflowContext($request->input('workflow_context'));
        $parentDisposisiId = (int) $request->input('parent_disposisi_id', 0);
        $user = $workflowContext === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK
            ? $this->authorizeDisposisiCreator($suratMasuk)
            : $this->authorizeTembusanDisposisiCreator($suratMasuk, $workflowContext, $parentDisposisiId);
        $backUrl = $this->resolveCreateDisposisiBackUrl($request, $suratMasuk);

        $request->session()->put(
            $this->createDisposisiBackUrlSessionKey($suratMasuk),
            $backUrl
        );

        $suratMasuk->load(['tujuan.jabatan', 'diinputOleh.jabatan']);
        $documentPresentation = (new SuratDocumentPresenter)->forSuratMasuk($suratMasuk);
        $kepadaLabels = collect(data_get($documentPresentation, 'fields.kepada', []))
            ->filter(fn ($label): bool => filled($label))
            ->values();

        $karyawanList = $this->allowedKepadaList($user);
        $tembusanDisposisiList = $this->tembusanDisposisiList($user);
        if ($karyawanList->isEmpty() && $tembusanDisposisiList->isEmpty()) {
            return redirect()
                ->to($backUrl)
                ->with('warning', 'Anda tercatat sebagai aktor sah penerima dokumen ini, namun saat ini tidak memiliki bawahan/penerima disposisi yang tersedia di dalam sistem.');
        }

        // tb_disposisi adalah master perintah disposisi lintas transaksi.
        $perintahList = PerintahDisposisi::query()
            ->orderBy('nama_perintah')
            ->get();

        $urgensiDisposisiList = UrgensiDisposisi::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_urgensi')
            ->get();

        if ($urgensiDisposisiList->where('nama_urgensi', 'Umum')->isEmpty()) {
            UrgensiDisposisi::query()->updateOrCreate(
                ['kode' => 'UMUM'],
                ['nama_urgensi' => 'Umum', 'urutan' => 1, 'aktif' => true]
            );

            $urgensiDisposisiList = UrgensiDisposisi::query()
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('nama_urgensi')
                ->get();
        }

        return view('surat.disposisi.masuk.create', compact(
            'backUrl',
            'suratMasuk',
            'karyawanList',
            'tembusanDisposisiList',
            'perintahList',
            'urgensiDisposisiList',
            'workflowContext',
            'parentDisposisiId',
            'kepadaLabels',
        ));
    }

    public function store(StoreDisposisiSuratRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $workflowContext = $this->normalizeWorkflowContext($request->input('workflow_context'));
        $parentDisposisiId = (int) $request->input('parent_disposisi_id', 0);
        $user = $workflowContext === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK
            ? $this->authorizeDisposisiCreator($suratMasuk)
            : $this->authorizeTembusanDisposisiCreator($suratMasuk, $workflowContext, $parentDisposisiId);

        $validated = $request->validated();

        $disposisiRows = collect($validated['disposisi_rows'] ?? [])
            ->map(function ($row): ?array {
                $decoded = json_decode((string) $row, true);
                if (! is_array($decoded)) {
                    return null;
                }

                $recipientId = (int) ($decoded['recipient_id'] ?? 0);
                $commandIds = collect($decoded['command_ids'] ?? [])
                    ->map(fn ($id): int => (int) $id)
                    ->filter(fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values()
                    ->all();
                $urgencyId = (int) ($decoded['urgency_id'] ?? 0);

                return $recipientId > 0 && $commandIds !== [] && $urgencyId > 0
                    ? [
                        'recipient_id' => $recipientId,
                        'command_ids' => $commandIds,
                        'urgency_id' => $urgencyId,
                    ]
                    : null;
            })
            ->filter()
            ->values();
        if ($disposisiRows->isEmpty()) {
            $fallbackRecipientIds = collect($validated['kepada_ids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values();
            $fallbackCommandIds = collect($validated['perintah_disposisi'] ?? [])
                ->when($request->filled('perintah_id'), fn (Collection $ids) => $ids->prepend($request->input('perintah_id')))
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();

            $disposisiRows = $fallbackRecipientIds
                ->map(fn (int $recipientId): array => [
                    'recipient_id' => $recipientId,
                    'command_ids' => $fallbackCommandIds,
                    'urgency_id' => (int) ($validated['urgensi_disposisi_id'] ?? 0),
                ])
                ->filter(fn (array $row): bool => $row['command_ids'] !== [])
                ->values();
        }
        $kepadaAssignmentIds = $disposisiRows
            ->pluck('recipient_id')
            ->unique()
            ->values()
            ->all();

        $tembusanAssignmentIds = collect($validated['tembusan_disposisi_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $allowedKepadaIds = $this->allowedKepadaList($user)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $invalidKepadaIds = array_values(array_diff($kepadaAssignmentIds, $allowedKepadaIds));

        if (! empty($invalidKepadaIds)) {
            throw ValidationException::withMessages([
                'kepada_ids' => 'Penerima disposisi harus sesuai hirarki yang diizinkan.',
            ]);
        }

        $invalidTembusanIds = array_values(array_diff($tembusanAssignmentIds, $allowedKepadaIds));

        if (! empty($invalidTembusanIds)) {
            throw ValidationException::withMessages([
                'tembusan_disposisi_ids' => 'Penerima tembusan disposisi harus sesuai hirarki yang diizinkan.',
            ]);
        }

        $perintahPayload = $this->resolvePerintahDisposisiPayload($request, 'perintah_disposisi', ! empty($kepadaAssignmentIds));
        $perintahPayloadByIds = $this->resolvePerintahPayloadByIds($disposisiRows->pluck('command_ids')->flatten()->unique()->values()->all());
        $perintahTembusanPayload = $this->resolvePerintahDisposisiPayload(
            $request,
            'perintah_tembusan_disposisi',
            collect($validated['tembusan_disposisi_ids'] ?? [])->isNotEmpty()
        );
        $urgensiDisposisi = UrgensiDisposisi::query()
            ->where('aktif', true)
            ->whereKey((int) $validated['urgensi_disposisi_id'])
            ->first();

        if (! $urgensiDisposisi) {
            throw ValidationException::withMessages([
                'urgensi_disposisi_id' => 'Urgensi disposisi yang dipilih tidak aktif.',
            ]);
        }
        $urgensiByIds = UrgensiDisposisi::query()
            ->where('aktif', true)
            ->whereIn('id_urgensi_disposisi', $disposisiRows->pluck('urgency_id')->unique()->all())
            ->get()
            ->keyBy(fn (UrgensiDisposisi $urgensi): int => (int) $urgensi->id_urgensi_disposisi);
        if ($urgensiByIds->count() !== $disposisiRows->pluck('urgency_id')->unique()->count()) {
            throw ValidationException::withMessages([
                'urgensi_disposisi_id' => 'Urgensi pada salah satu penerima tidak aktif.',
            ]);
        }

        $lampiranFiles = collect($request->file('lampiran_disposisi', []))
            ->filter();

        DB::transaction(function () use ($suratMasuk, $user, $validated, $disposisiRows, $kepadaAssignmentIds, $perintahPayload, $perintahPayloadByIds, $perintahTembusanPayload, $urgensiDisposisi, $urgensiByIds, $lampiranFiles, $workflowContext, $parentDisposisiId): void {
            $transactionTimestamp = SuratMasukOfficialDate::resolveDisposisiTransactionTimestamp($suratMasuk);
            $tanggalTransaksi = $transactionTimestamp->toDateString();
            $snapshotService = app(AssignmentSnapshotService::class);
            $creatorAssignment = $this->currentAssignment($user) ?? $this->activeAssignment((int) ($user->current_assignment_id ?? 0), 'pembuat disposisi');
            $creatorKaryawan = $this->karyawanFromAssignment($creatorAssignment);
            $isExternalSuratMasuk = (string) ($suratMasuk->asal ?? '') === SuratMasuk::ASAL_REKAM_SURAT_MASUK;
            $archiveDispositionFiles = [];
            $creatorSnapshot = $snapshotService->createFromAssignment($creatorAssignment, 'disposisi_surat_masuk', (int) $suratMasuk->id_surat_masuk, 'disposisi_surat_masuk', 'pembuat');
            $creatorPayload = $creatorSnapshot->payload_json ?? [];

            $disposisiSuratMasuk = DisposisiSuratMasuk::create([
                'surat_masuk_id' => $suratMasuk->id_surat_masuk,
                'dibuat_oleh' => (int) $creatorKaryawan->id_karyawan,
                'assignment_id' => (int) $creatorAssignment->id,
                'assignment_snapshot' => $creatorPayload,
                'urgensi_disposisi_id' => (int) $urgensiDisposisi->id_urgensi_disposisi,
                'workflow_context' => $workflowContext,
                'parent_disposisi_id' => $parentDisposisiId > 0 ? $parentDisposisiId : null,
                'tanggal_mulai' => $tanggalTransaksi,
                'status' => 'aktif',
            ]);

            $disposisiSuratMasuk->forceFill([
                'created_at' => $transactionTimestamp,
                'updated_at' => $transactionTimestamp,
            ])->saveQuietly();

            $this->markRecipientIncomingDisposisiAsRead($suratMasuk, $user, $creatorAssignment, $transactionTimestamp);

            $detailSuratMasuk = $disposisiSuratMasuk->detail()->createMany(
                $disposisiRows
                    ->map(function (array $row) use ($snapshotService, $suratMasuk, $tanggalTransaksi, $perintahPayloadByIds, $validated, $urgensiByIds): array {
                        $assignmentId = (int) $row['recipient_id'];
                        $commandIds = $row['command_ids'];
                        $urgency = $urgensiByIds->get((int) $row['urgency_id']);
                        $commandPayload = $this->buildPerintahPayloadFromIds(
                            $commandIds,
                            $perintahPayloadByIds,
                            trim((string) ($validated['catatan'] ?? ''))
                        );
                        $assignment = $this->activeAssignment($assignmentId, 'penerima disposisi');
                        $karyawan = $this->karyawanFromAssignment($assignment);
                        $snapshot = $snapshotService->createFromAssignment($assignment, 'disposisi_surat_masuk', (int) $suratMasuk->id_surat_masuk, 'disposisi_surat_masuk', 'penerima');
                        $payload = $snapshot->payload_json ?? [];

                        return [
                            'kepada_id' => (int) $karyawan->id_karyawan,
                            'kepada_assignment_id' => (int) $assignment->id,
                            'kepada_jabatan_id' => $payload['jabatan_id_snapshot'] ?? null,
                            'kepada_nama_snapshot' => $payload['karyawan_nama_snapshot'] ?? null,
                            'kepada_jabatan_snapshot' => $payload['jabatan_nama_snapshot'] ?? null,
                            'kepada_assignment_snapshot' => $payload,
                            'perintah_id' => $commandPayload['primary_id'],
                            'catatan' => (string) json_encode([
                                'sipadi_disposisi_surat' => true,
                                'perintah_ids' => $commandPayload['snapshot_payload']['perintah_ids'],
                                'perintah_labels' => $commandPayload['snapshot_payload']['perintah_labels'],
                                'urgency_id' => (int) $urgency->id_urgensi_disposisi,
                                'urgency_label' => trim((string) $urgency->nama_urgensi),
                                'catatan' => trim((string) ($validated['catatan'] ?? '')),
                            ], JSON_UNESCAPED_UNICODE),
                            'tanggal' => $tanggalTransaksi,
                            'status_detail' => 'didisposisi',
                        ];
                    })
                    ->all()
            );

            $detailSuratMasuk->each(function (DisposisiSuratMasukDetail $detail) use ($transactionTimestamp, $disposisiSuratMasuk, $workflowContext, $perintahPayloadByIds, $perintahPayload): void {
                $detail->forceFill([
                    'created_at' => $transactionTimestamp,
                    'updated_at' => $transactionTimestamp,
                ])->saveQuietly();

                if ($workflowContext === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK) {
                    $this->createDocumentInbox(
                        $disposisiSuratMasuk,
                        $detail,
                        (int) $detail->kepada_assignment_id,
                        $detail->kepada_assignment_snapshot ?? [],
                        DocumentInbox::TYPE_DISPOSISI_MASUK,
                        DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
                        true,
                        true
                    );

                    return;
                }

                $tembusanMatch = [
                    'disposisi_suratmasuk_id' => (int) $disposisiSuratMasuk->id_disposisi_suratmasuk,
                ];
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                    $tembusanMatch['assignment_id'] = (int) $detail->kepada_assignment_id;
                } else {
                    $tembusanMatch['id_karyawan'] = (int) $detail->kepada_id;
                }

                $tembusanValues = [
                    'id_karyawan' => (int) $detail->kepada_id,
                    'perintah_id' => $perintahPayload['primary_id'],
                    'perintah_snapshot' => $perintahPayload['snapshot_payload'],
                ];
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                    $tembusanValues['assignment_id'] = (int) $detail->kepada_assignment_id;
                }
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'jabatan_id')) {
                    $tembusanValues['jabatan_id'] = $detail->kepada_jabatan_id;
                }
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'nama_snapshot')) {
                    $tembusanValues['nama_snapshot'] = $detail->kepada_nama_snapshot;
                }
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'jabatan_snapshot')) {
                    $tembusanValues['jabatan_snapshot'] = $detail->kepada_jabatan_snapshot;
                }
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_snapshot')) {
                    $tembusanValues['assignment_snapshot'] = $detail->kepada_assignment_snapshot ?? [];
                }

                $tembusanSuratMasuk = TembusanDisposisiSuratMasuk::updateOrCreate($tembusanMatch, $tembusanValues);
                $tembusanSuratMasuk->forceFill([
                    'created_at' => $transactionTimestamp,
                    'updated_at' => $transactionTimestamp,
                ])->saveQuietly();

                $this->createDocumentInbox(
                    $disposisiSuratMasuk,
                    null,
                    (int) $detail->kepada_assignment_id,
                    $detail->kepada_assignment_snapshot ?? [],
                    DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
                    DocumentInbox::ROLE_DISPOSITION_CC,
                    true,
                    true
                );
            });

            if (Schema::hasTable('tb_tembusan_disposisi_suratmasuk')) {
                collect($validated['tembusan_disposisi_ids'] ?? [])
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->reject(fn (int $id) => in_array($id, $kepadaAssignmentIds, true))
                    ->unique()
                    ->values()
                    ->each(function (int $assignmentId) use ($disposisiSuratMasuk, $transactionTimestamp, $snapshotService, $suratMasuk, $perintahTembusanPayload): void {
                        $assignment = $this->activeAssignment($assignmentId, 'tembusan disposisi');
                        $karyawan = $this->karyawanFromAssignment($assignment);
                        $snapshot = $snapshotService->createFromAssignment($assignment, 'disposisi_surat_masuk', (int) $suratMasuk->id_surat_masuk, 'disposisi_surat_masuk', 'tembusan');
                        $payload = $snapshot->payload_json ?? [];

                        $tembusanMatch = [
                            'disposisi_suratmasuk_id' => $disposisiSuratMasuk->id_disposisi_suratmasuk,
                        ];
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                            $tembusanMatch['assignment_id'] = (int) $assignment->id;
                        } else {
                            $tembusanMatch['id_karyawan'] = (int) $karyawan->id_karyawan;
                        }

                        $tembusanValues = [
                            'id_karyawan' => (int) $karyawan->id_karyawan,
                            'perintah_id' => $perintahTembusanPayload['primary_id'],
                            'perintah_snapshot' => $perintahTembusanPayload['snapshot_payload'],
                        ];
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                            $tembusanValues['assignment_id'] = (int) $assignment->id;
                        }
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'jabatan_id')) {
                            $tembusanValues['jabatan_id'] = $payload['jabatan_id_snapshot'] ?? null;
                        }
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'nama_snapshot')) {
                            $tembusanValues['nama_snapshot'] = $payload['karyawan_nama_snapshot'] ?? null;
                        }
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'jabatan_snapshot')) {
                            $tembusanValues['jabatan_snapshot'] = $payload['jabatan_nama_snapshot'] ?? null;
                        }
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_snapshot')) {
                            $tembusanValues['assignment_snapshot'] = $payload;
                        }

                        $tembusanDisposisi = TembusanDisposisiSuratMasuk::firstOrCreate($tembusanMatch, $tembusanValues);
                        $tembusanDisposisi->forceFill([
                            'created_at' => $transactionTimestamp,
                            'updated_at' => $transactionTimestamp,
                        ])->saveQuietly();

                        $this->createDocumentInbox(
                            $disposisiSuratMasuk,
                            null,
                            (int) $assignment->id,
                            $payload,
                            DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
                            DocumentInbox::ROLE_DISPOSITION_CC,
                            false,
                            false,
                            DocumentInbox::COPY_BEHAVIOR_TERMINAL_INFORMATION
                        );
                    });
            }

            if ($lampiranFiles->isNotEmpty() && Schema::hasTable('tb_disposisi_suratmasuk_lampiran')) {
                if ($isExternalSuratMasuk) {
                    $targetDirectory = StoragePathService::targetExternalSuratMasukDisposisiDirectory(
                        $suratMasuk,
                        (int) $disposisiSuratMasuk->id_disposisi_suratmasuk
                    );
                } else {
                    $suratMasuk->loadMissing('suratKeluar.kodeArsip');
                    $suratKeluar = $suratMasuk->suratKeluar;

                    if (! $suratKeluar instanceof SuratKeluar) {
                        throw ValidationException::withMessages([
                            'lampiran_disposisi' => 'Lampiran disposisi membutuhkan origin Surat Keluar yang valid.',
                        ]);
                    }

                    $targetDirectory = StoragePathService::targetSuratKeluarDisposisiDirectory(
                        $suratKeluar,
                        (int) $disposisiSuratMasuk->id_disposisi_suratmasuk
                    );
                }

                $lampiranSequence = 0;

                $lampiranFiles->each(function ($file) use ($targetDirectory, $disposisiSuratMasuk, $user, $transactionTimestamp, $suratMasuk, $isExternalSuratMasuk, &$lampiranSequence, &$archiveDispositionFiles): void {
                    if (! $file || ! $file->isValid()) {
                        return;
                    }

                    $lampiranSequence++;
                    $originalName = trim((string) $file->getClientOriginalName());
                    $safeName = $isExternalSuratMasuk
                        ? StoragePathService::targetExternalSuratMasukDisposisiAttachmentFilename(
                            $suratMasuk,
                            $originalName
                        )
                        : now()->format('YmdHis').'-'.str_replace(' ', '-', $originalName);
                    $storedPath = $file->storeAs($targetDirectory, $safeName, 'public');

                    $lampiran = DisposisiSuratMasukLampiran::query()->create([
                        'disposisi_suratmasuk_id' => (int) $disposisiSuratMasuk->id_disposisi_suratmasuk,
                        'nama_file' => $originalName !== '' ? $originalName : basename((string) $storedPath),
                        'path_file' => $storedPath,
                        'mime_type' => $file->getClientMimeType(),
                        'ukuran_file' => (int) $file->getSize(),
                        'created_by' => (int) ($user->id_karyawan ?? 0),
                        'created_at' => $transactionTimestamp,
                        'updated_at' => $transactionTimestamp,
                    ]);

                    if ($isExternalSuratMasuk) {
                        $archiveDispositionFiles[] = [
                            'file_role' => 'disp_attachment',
                            'original_filename' => $originalName !== '' ? $originalName : basename((string) $storedPath),
                            'file_path' => $storedPath,
                            'mime_type' => $file->getClientMimeType(),
                            'file_size' => (int) $file->getSize(),
                            'source_table' => 'tb_disposisi_suratmasuk_lampiran',
                            'source_file_id' => (int) $lampiran->getKey(),
                        ];
                    }
                });
            }

            if ($isExternalSuratMasuk) {
                $targetDirectory = StoragePathService::targetExternalSuratMasukDisposisiDirectory(
                    $suratMasuk,
                    (int) $disposisiSuratMasuk->id_disposisi_suratmasuk
                );
                $suratMasuk->loadMissing('tujuan.jabatan', 'diinputOleh.jabatan');
                $history = $this->collectHistoryDisposisiForSuratMasuk($suratMasuk);
                $historyDetail = $history->first() ?? $detailSuratMasuk->first();

                $historyFilename = StoragePathService::targetExternalSuratMasukDisposisiHistoryFilename(
                    $suratMasuk
                );
                $historyPath = $targetDirectory.'/'.$historyFilename;
                $historyPdf = Pdf::loadView('surat.pdf.history-disposisi', [
                    'disposisiSuratDetail' => $historyDetail,
                    'history' => $history,
                    'suratMasuk' => $suratMasuk,
                    'isKeluarContext' => false,
                ])->setPaper('A4', 'portrait');

                if (! Storage::disk('public')->put($historyPath, $historyPdf->output())) {
                    throw new \RuntimeException('Riwayat disposisi tidak dapat disimpan.');
                }

                $archiveDispositionFiles[] = [
                    'file_role' => 'disp_history',
                    'original_filename' => $historyFilename,
                    'file_path' => $historyPath,
                    'mime_type' => 'application/pdf',
                    'file_size' => Storage::disk('public')->size($historyPath),
                    'source_table' => 'generated_disposisi_suratmasuk_history',
                    'source_file_id' => (int) $disposisiSuratMasuk->id_disposisi_suratmasuk,
                ];

                app(ArsipSipadiService::class)->appendExternalSuratMasukDispositionFiles(
                    (int) $suratMasuk->id_surat_masuk,
                    $archiveDispositionFiles
                );
            }
        });

        return redirect()
            ->route('surat.disposisi.keluar')
            ->with('success', 'Disposisi berhasil dibuat dan diteruskan sesuai tujuan.');
    }

    private function resolvePerintahDisposisiPayload(
        Request $request,
        string $inputName = 'perintah_disposisi',
        bool $required = true
    ): array {
        $perintahIds = collect($request->input($inputName, []))
            ->when($inputName === 'perintah_disposisi' && $request->filled('perintah_id'), fn (Collection $ids) => $ids->prepend($request->input('perintah_id')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $perintahList = PerintahDisposisi::query()
            ->whereIn('id_disposisi', $perintahIds->all())
            ->orderBy('nama_perintah')
            ->get();

        $validIds = $perintahList
            ->pluck('id_disposisi')
            ->map(fn ($id) => (int) $id)
            ->all();

        $orderedValidIds = $perintahIds
            ->filter(fn (int $id) => in_array($id, $validIds, true))
            ->values();

        if ($orderedValidIds->isEmpty() && ! $required) {
            return [
                'primary_id' => null,
                'catatan_payload' => null,
                'snapshot_payload' => null,
            ];
        }

        if ($orderedValidIds->isEmpty()) {
            throw ValidationException::withMessages([
                'perintah_disposisi' => 'Perintah disposisi wajib dipilih.',
            ]);
        }

        $labelsById = $perintahList->mapWithKeys(function (PerintahDisposisi $perintah) {
            return [(int) $perintah->id_disposisi => trim(mb_substr((string) $perintah->nama_perintah, 0, 150))];
        });

        $perintahLabels = $orderedValidIds
            ->map(fn (int $id) => (string) ($labelsById[$id] ?? ''))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'primary_id' => (int) $orderedValidIds->first(),
            'catatan_payload' => (string) json_encode([
                'sipadi_disposisi_surat' => true,
                'perintah_ids' => $orderedValidIds->all(),
                'perintah_labels' => $perintahLabels,
                'catatan' => trim((string) $request->input('catatan')),
            ], JSON_UNESCAPED_UNICODE),
            'snapshot_payload' => [
                'perintah_ids' => $orderedValidIds->all(),
                'perintah_labels' => $perintahLabels,
            ],
        ];
    }

    private function resolvePerintahPayloadByIds(array $perintahIds): array
    {
        $ids = collect($perintahIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return PerintahDisposisi::query()
            ->whereIn('id_disposisi', $ids->all())
            ->get()
            ->mapWithKeys(function (PerintahDisposisi $perintah): array {
                return [
                    (int) $perintah->id_disposisi => [
                        'id' => (int) $perintah->id_disposisi,
                        'label' => trim(mb_substr((string) $perintah->nama_perintah, 0, 150)),
                    ],
                ];
            })
            ->all();
    }

    private function buildPerintahPayloadFromIds(array $perintahIds, array $perintahPayloadByIds, string $catatan = ''): array
    {
        $items = collect($perintahIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => isset($perintahPayloadByIds[$id]))
            ->unique()
            ->map(fn (int $id): array => $perintahPayloadByIds[$id])
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'perintah_disposisi' => 'Perintah disposisi wajib dipilih.',
            ]);
        }

        $ids = $items->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $labels = $items->pluck('label')->filter()->values()->all();

        return [
            'primary_id' => $ids[0],
            'catatan_payload' => (string) json_encode([
                'sipadi_disposisi_surat' => true,
                'perintah_ids' => $ids,
                'perintah_labels' => $labels,
                'catatan' => $catatan,
            ], JSON_UNESCAPED_UNICODE),
            'snapshot_payload' => [
                'perintah_ids' => $ids,
                'perintah_labels' => $labels,
            ],
        ];
    }

    private function authorizeDisposisiCreator(SuratMasuk $suratMasuk): Karyawan
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $isAllowed = $this->canCreateDisposisiForSuratMasuk($suratMasuk, $user);

        abort_unless($isAllowed, 403, 'Anda tidak memiliki akses untuk membuat disposisi surat ini.');

        return $user;
    }

    private function normalizeWorkflowContext(?string $context): string
    {
        return in_array($context, [
            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
        ], true) ? $context : DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK;
    }

    private function disposisiKeluarWorkflowContexts(): array
    {
        return [
            DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK,
            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
        ];
    }

    private function authorizeTembusanDisposisiCreator(
        SuratMasuk $suratMasuk,
        string $workflowContext,
        int $parentDisposisiId = 0
    ): Karyawan {
        /** @var Karyawan $user */
        $user = Auth::user();

        abort_unless(
            $this->canCreateTembusanDisposisi($suratMasuk, $user, $workflowContext, $parentDisposisiId),
            403,
            'Anda tidak memiliki akses untuk membuat tindak lanjut tembusan disposisi ini.'
        );

        return $user;
    }

    private function canCreateTembusanDisposisi(
        SuratMasuk $suratMasuk,
        Karyawan $user,
        string $workflowContext,
        int $parentDisposisiId = 0
    ): bool {
        if ($user->isSuperAdmin()) {
            return false;
        }

        $assignmentIds = $this->activeAssignmentIds($user);
        $activeJabatanIds = $this->activeJabatanIds($user);

        if ($assignmentIds === [] && ! filled($user->id_karyawan)) {
            return false;
        }

        if ($workflowContext === DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK) {
            $isTembusanRecipient = $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_CC,
                (int) $suratMasuk->id_surat_masuk,
                $assignmentIds
            ) || (Schema::hasTable('tb_surat_masuk_cc') && (
                $suratMasuk->relationLoaded('ccSuratMasuk')
                    ? $suratMasuk->ccSuratMasuk->contains(fn ($cc) => in_array((int) ($cc->assignment_id ?? 0), $assignmentIds, true) || (int) ($cc->karyawan_id ?? 0) === (int) $user->id_karyawan)
                    : SuratMasukCc::where('surat_masuk_id', $suratMasuk->id_surat_masuk)->where(fn ($q) => $q->whereIn('assignment_id', $assignmentIds)->orWhere('karyawan_id', $user->id_karyawan))->exists()
            )) || (Schema::hasTable('tb_tembusan_suratmasuk') && (
                $suratMasuk->relationLoaded('tembusanSuratMasuk')
                    ? $suratMasuk->tembusanSuratMasuk->contains(fn ($tsm) => (int) ($tsm->id_karyawan ?? 0) === (int) $user->id_karyawan || in_array((int) ($tsm->assignment_id ?? 0), $assignmentIds, true) || ($activeJabatanIds !== [] && in_array((int) ($tsm->jabatan_id ?? 0), $activeJabatanIds, true)))
                    : $suratMasuk->tembusanSuratMasuk()->where(function ($q) use ($assignmentIds, $user, $activeJabatanIds): void {
                        $q->where('id_karyawan', $user->id_karyawan);
                        if ($assignmentIds !== []) {
                            $q->orWhereIn('assignment_id', $assignmentIds);
                        }
                        if ($activeJabatanIds !== []) {
                            $q->orWhereIn('jabatan_id', $activeJabatanIds);
                        }
                    })->exists()
            ));

            if (! $isTembusanRecipient) {
                return false;
            }

            return ! DisposisiSuratMasuk::query()
                ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                ->where('workflow_context', DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK)
                ->where(function ($q) use ($assignmentIds, $user): void {
                    if ($assignmentIds !== []) {
                        $q->whereIn('assignment_id', $assignmentIds);
                    }
                    $q->orWhere('dibuat_oleh', $user->id_karyawan);
                })
                ->where('status', 'aktif')
                ->exists();
        }

        if ($parentDisposisiId <= 0) {
            return false;
        }

        $isTembusanDisposisiRecipient = $this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
            DocumentInbox::ROLE_DISPOSITION_CC,
            $parentDisposisiId,
            $assignmentIds
        ) || (Schema::hasTable('tb_tembusan_disposisi_suratmasuk') && TembusanDisposisiSuratMasuk::query()
            ->where('disposisi_suratmasuk_id', $parentDisposisiId)
            ->where(function ($q) use ($assignmentIds, $user, $activeJabatanIds): void {
                $q->where('id_karyawan', $user->id_karyawan);
                if ($assignmentIds !== []) {
                    $q->orWhereIn('assignment_id', $assignmentIds);
                }
                if ($activeJabatanIds !== []) {
                    $q->orWhereIn('jabatan_id', $activeJabatanIds);
                }
            })
            ->exists()
        );

        if (! $isTembusanDisposisiRecipient) {
            return false;
        }

        return DisposisiSuratMasuk::query()
            ->whereKey($parentDisposisiId)
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->whereIn('workflow_context', [
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
            ])
            ->where('status', 'aktif')
            ->exists()
            && ! DisposisiSuratMasuk::query()
                ->where('parent_disposisi_id', $parentDisposisiId)
                ->where(function ($q) use ($assignmentIds, $user): void {
                    if ($assignmentIds !== []) {
                        $q->whereIn('assignment_id', $assignmentIds);
                    }
                    $q->orWhere('dibuat_oleh', $user->id_karyawan);
                })
                ->where('status', 'aktif')
                ->exists();
    }

    private function canCreateDisposisiForSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ($this->isLinkedSuratKeluarFinalCancelled($suratMasuk)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $activeAssignmentIds = $this->activeAssignmentIds($user);
        $activeJabatanIds = $this->activeJabatanIds($user);

        if ($this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
            (int) $suratMasuk->id_surat_masuk,
            $activeAssignmentIds
        )) {
            return true;
        }

        if (in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $activeAssignmentIds, true)
            || (int) ($suratMasuk->tujuan_id ?? 0) === (int) $user->id_karyawan
            || ($activeJabatanIds !== [] && in_array((int) ($suratMasuk->tujuan_jabatan_id ?? 0), $activeJabatanIds, true))) {
            return true;
        }

        $isDirectTembusanRecipient = $this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_CC,
            (int) $suratMasuk->id_surat_masuk,
            $activeAssignmentIds
        ) || (Schema::hasTable('tb_surat_masuk_cc') && (
            $suratMasuk->relationLoaded('ccSuratMasuk')
                ? $suratMasuk->ccSuratMasuk->contains(fn ($cc) => in_array((int) ($cc->assignment_id ?? 0), $activeAssignmentIds, true) || (int) ($cc->karyawan_id ?? 0) === (int) $user->id_karyawan)
                : SuratMasukCc::where('surat_masuk_id', $suratMasuk->id_surat_masuk)->where(fn ($q) => $q->whereIn('assignment_id', $activeAssignmentIds)->orWhere('karyawan_id', $user->id_karyawan))->exists()
        )) || (Schema::hasTable('tb_tembusan_suratmasuk') && (
            $suratMasuk->relationLoaded('tembusanSuratMasuk')
                ? $suratMasuk->tembusanSuratMasuk->contains(fn ($tsm) => (int) ($tsm->id_karyawan ?? 0) === (int) $user->id_karyawan || in_array((int) ($tsm->assignment_id ?? 0), $activeAssignmentIds, true) || ($activeJabatanIds !== [] && in_array((int) ($tsm->jabatan_id ?? 0), $activeJabatanIds, true)))
                : $suratMasuk->tembusanSuratMasuk()->where(function ($q) use ($activeAssignmentIds, $user, $activeJabatanIds): void {
                    $q->where('id_karyawan', $user->id_karyawan);
                    if ($activeAssignmentIds !== []) {
                        $q->orWhereIn('assignment_id', $activeAssignmentIds);
                    }
                    if ($activeJabatanIds !== []) {
                        $q->orWhereIn('jabatan_id', $activeJabatanIds);
                    }
                })->exists()
        ));

        if ($isDirectTembusanRecipient) {
            return true;
        }

        $inboxDetailIds = $this->documentInboxOriginIds(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            $activeAssignmentIds
        );

        return DisposisiSuratMasukDetail::query()
            ->where(function ($sub) use ($activeAssignmentIds, $user, $inboxDetailIds, $activeJabatanIds): void {
                if ($inboxDetailIds !== []) {
                    $sub->whereIn('id_disposisi_suratmasuk_detail', $inboxDetailIds);
                }
                if ($activeAssignmentIds !== []) {
                    $sub->orWhereIn('kepada_assignment_id', $activeAssignmentIds);
                }
                if ($activeJabatanIds !== []) {
                    $sub->orWhereIn('kepada_jabatan_id', $activeJabatanIds);
                }
                $sub->orWhere('kepada_id', (int) $user->id_karyawan);
            })
            ->whereHas('disposisiSuratMasuk', function ($query) use ($suratMasuk): void {
                $query->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                    ->where('status', 'aktif');
            })
            ->exists();
    }

    private function directSecretaryAssignmentIds(Karyawan $user): array
    {
        return array_values(array_diff(
            $this->assignmentAccessIdsForSecretary($user),
            $this->activeAssignmentIds($user)
        ));
    }

    private function isLinkedSuratKeluarFinalCancelled(SuratMasuk $suratMasuk): bool
    {
        $suratKeluarId = (int) ($suratMasuk->surat_keluar_id ?? 0);

        if ($suratKeluarId <= 0) {
            return false;
        }

        if ($suratMasuk->relationLoaded('suratKeluar')) {
            return (string) ($suratMasuk->suratKeluar?->status_surat ?? '') === SuratKeluar::STATUS_FINAL_DIBATALKAN;
        }

        return SuratKeluar::query()
            ->whereKey($suratKeluarId)
            ->where('status_surat', SuratKeluar::STATUS_FINAL_DIBATALKAN)
            ->exists();
    }

    private function isCcAdminForSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_surat_masuk_cc')) {
            return false;
        }

        if ($suratMasuk->relationLoaded('ccSuratMasuk')) {
            return $suratMasuk->ccSuratMasuk->contains(
                fn (SuratMasukCc $ccSuratMasuk) => in_array((int) ($ccSuratMasuk->assignment_id ?? 0), $this->activeAssignmentIds($user), true)
            );
        }

        return SuratMasukCc::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->whereIn('assignment_id', $this->activeAssignmentIds($user))
            ->exists();
    }

    private function redirectCcAdminCannotCreateDisposisi(SuratMasuk $suratMasuk): RedirectResponse
    {
        return redirect()
            ->route('surat.masuk.show', $suratMasuk)
            ->with('error', 'CC Admin hanya menerima salinan/pengingat dan tidak berwenang membuat disposisi surat ini.');
    }

    private function createDisposisiBackUrlSessionKey(SuratMasuk $suratMasuk): string
    {
        return 'surat_disposisi_masuk.back_url.'.$suratMasuk->id_surat_masuk;
    }

    private function resolveCreateDisposisiBackUrl(Request $request, SuratMasuk $suratMasuk): string
    {
        $defaultBackUrl = route('surat.disposisi.masuk');
        $sessionKey = $this->createDisposisiBackUrlSessionKey($suratMasuk);

        $candidates = [
            (string) $request->query('return_url', ''),
            (string) url()->previous(),
            (string) $request->session()->get($sessionKey, ''),
            (string) $request->session()->get('url.intended', ''),
        ];

        foreach ($candidates as $index => $candidate) {
            if ($this->isSafeCreateDisposisiBackUrl($candidate, $suratMasuk)) {
                if ($index > 0 && $this->isSuratMasukShowBackUrl($candidate, $suratMasuk)) {
                    continue;
                }

                return $candidate;
            }
        }

        return $defaultBackUrl;
    }

    private function isSafeCreateDisposisiBackUrl(string $url, SuratMasuk $suratMasuk): bool
    {
        $path = $this->extractInternalPath($url);

        if ($path === null) {
            return false;
        }

        $createPath = $this->extractInternalPath(route('surat.disposisi.masuk.create', $suratMasuk));
        $disposisiMasukPath = $this->extractInternalPath(route('surat.disposisi.masuk'));

        return $path !== null
            && $path !== $createPath
            && $path !== $disposisiMasukPath;
    }

    private function isSuratMasukShowBackUrl(string $url, SuratMasuk $suratMasuk): bool
    {
        $path = $this->extractInternalPath($url);
        $suratMasukPath = $this->extractInternalPath(route('surat.masuk.show', $suratMasuk));

        return $path !== null && $suratMasukPath !== null && $path === $suratMasukPath;
    }

    private function extractInternalPath(string $url): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $appUrl = rtrim(url('/'), '/');

        if (str_starts_with($url, '/')) {
            $path = parse_url($url, PHP_URL_PATH) ?: $url;

            return rtrim((string) $path, '/') ?: '/';
        }

        if (! str_starts_with($url, $appUrl.'/') && $url !== $appUrl) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return '/';
        }

        return rtrim($path, '/') ?: '/';
    }

    private function abortIfActiveDisposisiExists(SuratMasuk $suratMasuk, Karyawan $user): void
    {
        // Assignment First: active disposisi ownership is the creator assignment.
        $exists = $this->hasActiveDisposisiForUser($suratMasuk, $user);

        abort_if($exists, 409, 'Disposisi surat aktif sudah pernah dibuat oleh Anda.');
    }

    private function hasActiveDisposisiForUser(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        return DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->whereIn('assignment_id', $this->activeAssignmentIds($user))
            ->where('status', 'aktif')
            ->exists();
    }

    private function allowedKepadaList(Karyawan $user): Collection
    {
        $activeAssignmentIds = $this->activeAssignmentIds($user);

        $assignmentQuery = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan', 'karyawan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan')
            ->whereNotIn('id', $activeAssignmentIds);

        if ($user->isSuperAdmin()) {
            return $assignmentQuery
                ->get()
                ->sortBy(fn (JabatanAssignment $assignment): array => $this->disposisiAssignmentSortKey($assignment))
                ->values();
        }

        if (! Schema::hasTable('tb_hirarki')) {
            return collect();
        }

        $bawahanIds = $this->descendantJabatanIdsForActiveAssignment($user);

        if (empty($bawahanIds)) {
            return collect();
        }

        return $assignmentQuery
            ->whereIn('jabatan_id', $bawahanIds)
            ->get()
            ->sortBy(fn (JabatanAssignment $assignment): array => $this->disposisiAssignmentSortKey($assignment))
            ->values();
    }

    private function tembusanDisposisiList(Karyawan $user): Collection
    {
        return $this->allowedKepadaList($user);
    }

    private function currentAssignment(Karyawan $user): ?JabatanAssignment
    {
        $assignmentId = (int) ($user->current_assignment_id ?? 0);

        if ($assignmentId > 0) {
            $assignment = $user->relationLoaded('currentAssignment')
                ? $user->currentAssignment
                : $user->currentAssignment()->with(['assignmentType', 'jabatan', 'karyawan'])->first();

            if ($assignment instanceof JabatanAssignment && $assignment->status === JabatanAssignment::STATUS_AKTIF) {
                return $assignment;
            }
        }

        return $user->resolveActiveJabatanAssignment();
    }

    /**
     * @return array<int>
     */
    private function activeAssignmentIds(Karyawan $user): array
    {
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        if ($currentAssignmentId > 0) {
            return [$currentAssignmentId];
        }

        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->all();

        return array_values(array_unique($ids));
    }

    private function activeJabatanIds(Karyawan $user): array
    {
        $activeAssignmentIds = $this->activeAssignmentIds($user);
        $jabatanIds = JabatanAssignment::query()
            ->whereIn('id', $activeAssignmentIds)
            ->pluck('jabatan_id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->all();

        if (filled($user->id_jabatan)) {
            $jabatanIds[] = (int) $user->id_jabatan;
        }

        return array_values(array_unique($jabatanIds));
    }

    private function activeAssignment(int $assignmentId, string $context): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw ValidationException::withMessages([
                'assignment_id' => "Assignment aktif untuk {$context} tidak ditemukan.",
            ]);
        }

        $this->karyawanFromAssignment($assignment);

        return $assignment;
    }

    /**
     * @param  array<int>  $assignmentIds
     * @return array<int>
     */
    private function documentInboxOriginIds(string $inboxType, string $inboxRole, array $assignmentIds): array
    {
        $assignmentIds = array_values(array_filter(array_map('intval', $assignmentIds), fn (int $id): bool => $id > 0));

        if ($assignmentIds === [] || ! Schema::hasTable('tb_document_inbox')) {
            return [];
        }

        return DocumentInbox::query()
            ->where('inbox_type', $inboxType)
            ->where('inbox_role', $inboxRole)
            ->where('origin_type', $inboxType)
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->pluck('origin_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int>  $assignmentIds
     */
    private function hasDocumentInboxAccess(string $inboxType, string $inboxRole, int $originId, array $assignmentIds): bool
    {
        $assignmentIds = array_values(array_filter(array_map('intval', $assignmentIds), fn (int $id): bool => $id > 0));

        if ($originId <= 0 || $assignmentIds === [] || ! Schema::hasTable('tb_document_inbox')) {
            return false;
        }

        return DocumentInbox::query()
            ->where('inbox_type', $inboxType)
            ->where('inbox_role', $inboxRole)
            ->where('origin_type', $inboxType)
            ->where('origin_id', $originId)
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->exists();
    }

    private function karyawanFromAssignment(?JabatanAssignment $assignment): Karyawan
    {
        if (! $assignment instanceof JabatanAssignment || ! $assignment->karyawan instanceof Karyawan) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Assignment aktif wajib memiliki karyawan pemegang jabatan.',
            ]);
        }

        return $assignment->karyawan;
    }

    /**
     * @param  array<string, mixed>  $snapshotPayload
     */
    private function createDocumentInbox(
        DisposisiSuratMasuk $disposisiSuratMasuk,
        ?DisposisiSuratMasukDetail $detail,
        int $assignmentId,
        array $snapshotPayload,
        string $inboxType,
        string $inboxRole,
        bool $isActionable,
        bool $canDispose,
        ?string $copyBehavior = null
    ): void {
        DocumentInbox::query()->updateOrCreate([
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => $detail instanceof DisposisiSuratMasukDetail
                ? (int) $detail->id_disposisi_suratmasuk_detail
                : (int) $disposisiSuratMasuk->id_disposisi_suratmasuk,
            'recipient_assignment_id' => $assignmentId,
        ], [
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => $detail instanceof DisposisiSuratMasukDetail
                ? (int) $detail->id_disposisi_suratmasuk_detail
                : (int) $disposisiSuratMasuk->id_disposisi_suratmasuk,
            'origin_reference' => (string) $disposisiSuratMasuk->id_disposisi_suratmasuk,
            'recipient_assignment_id' => $assignmentId,
            'recipient_assignment_snapshot_id' => null,
            'recipient_assignment_snapshot' => $snapshotPayload,
            'document_recipient_id' => null,
            'display_label' => (string) ($snapshotPayload['display_label'] ?? '-'),
            'is_actionable' => $isActionable,
            'can_dispose' => $canDispose,
            'copy_behavior' => $copyBehavior,
            'status' => DocumentInbox::STATUS_UNREAD,
            'received_at' => $disposisiSuratMasuk->created_at ?? now(),
            'read_at' => null,
        ]);
    }

    /**
     * @return array<int>
     */
    private function descendantJabatanIdsForActiveAssignment(Karyawan $user): array
    {
        $activeAssignment = $this->currentAssignment($user);
        $sourceJabatanId = (int) ($activeAssignment?->jabatan_id ?? 0);

        $jabatanIds = [];
        if ($sourceJabatanId > 0) {
            $jabatanIds[] = $sourceJabatanId;
        }

        if ($jabatanIds === []) {
            $jabatanIds = JabatanAssignment::query()
                ->whereIn('id', $this->activeAssignmentIds($user))
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->pluck('jabatan_id')
                ->map(fn ($value): int => (int) $value)
                ->filter(fn (int $value): bool => $value > 0)
                ->unique()
                ->values()
                ->all();
        }

        if ($jabatanIds === []) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($jabatanIds), '?'));
            $rows = DB::select('
                WITH RECURSIVE tree AS (
                    SELECT id_bawah
                    FROM tb_hirarki
                    WHERE id_atas IN ('.$placeholders.')
                    UNION ALL
                    SELECT h.id_bawah
                    FROM tb_hirarki h
                    JOIN tree t ON h.id_atas = t.id_bawah
                )
                SELECT DISTINCT id_bawah
                FROM tree
            ', $jabatanIds);
        } catch (\Throwable $exception) {
            report($exception);

            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($row): int => (int) $row->id_bawah, $rows),
            fn (int $id): bool => $id > 0
        )));
    }

    /**
     * @return array{0:int,1:string,2:string}
     */
    private function disposisiAssignmentSortKey(JabatanAssignment $assignment): array
    {
        $namaJabatan = trim((string) ($assignment->jabatan?->nama_jabatan ?? ''));
        $namaJabatanLower = strtolower($namaJabatan);

        $rank = match (true) {
            str_contains($namaJabatanLower, 'direktur utama') => 10,
            str_contains($namaJabatanLower, 'direktur operasi dan komersial') => 20,
            str_contains($namaJabatanLower, 'direktur') => 30,
            str_starts_with($namaJabatanLower, 'vp') || str_contains($namaJabatanLower, ' vice president') || str_contains($namaJabatanLower, 'vice president') => 40,
            str_starts_with($namaJabatanLower, 'avp') || str_contains($namaJabatanLower, 'assistant vice president') => 50,
            str_contains($namaJabatanLower, 'koordinator') => 60,
            str_starts_with($namaJabatanLower, 'svp') || str_contains($namaJabatanLower, 'senior vice president') => 70,
            str_starts_with($namaJabatanLower, 'spv') || str_contains($namaJabatanLower, 'supervisor') => 80,
            str_contains($namaJabatanLower, 'staff') => 100,
            default => 90,
        };

        return [
            $rank,
            $namaJabatanLower,
            strtolower(trim((string) ($assignment->karyawan?->nama_karyawan ?? ''))),
        ];
    }

    private function canViewDisposisiSuratDetail(DisposisiSuratMasukDetail $detail, Karyawan $user): bool
    {
        $disposisiSurat = $detail->disposisiSuratMasuk;
        $suratMasuk = $disposisiSurat?->suratMasuk;
        $activeAssignmentIds = $this->activeAssignmentIds($user);

        $hasDirectAccess = $this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            (int) $detail->id_disposisi_suratmasuk_detail,
            $activeAssignmentIds
        )
            || (! empty($detail->kepada_assignment_id)
                ? in_array((int) $detail->kepada_assignment_id, $activeAssignmentIds, true)
                : (int) $detail->kepada_id === (int) $user->id_karyawan)
            || (! empty($disposisiSurat?->assignment_id)
                ? in_array((int) $disposisiSurat->assignment_id, $activeAssignmentIds, true)
                : (int) ($disposisiSurat?->dibuat_oleh ?? 0) === (int) $user->id_karyawan)
            || in_array((int) ($suratMasuk?->diinput_assignment_id ?? 0), $activeAssignmentIds, true)
            || (int) ($suratMasuk?->dibuat_oleh ?? 0) === (int) $user->id_karyawan
            || $user->isSuperAdmin();

        if ($hasDirectAccess) {
            return true;
        }

        if ($this->isSecretaryMonitoringDisposition($detail, $user)) {
            return true;
        }

        if ($suratMasuk) {
            $isTembusanMasuk = $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_CC,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds
            );
            if ($isTembusanMasuk) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int,int>
     */
    private function allowedMonitoringRecipientAssignmentIdsForSecretary(Karyawan $user): array
    {
        return $this->assignmentAccessIdsForSecretary($user);
    }

    /**
     * @return array<int,int>
     */
    private function allowedMonitoringRecipientKaryawanIdsForSecretary(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;

        if ($userId <= 0) {
            return [];
        }

        if (! $user->isSekretaris()) {
            return [$userId];
        }

        $superiorIds = method_exists($user, 'getAtasanKaryawanIdsForSekretaris')
            ? $user->getAtasanKaryawanIdsForSekretaris()
            : $user->getAtasanIdsForSekretaris();

        return array_values(array_unique(array_filter(array_merge(
            [$userId],
            $superiorIds
        ))));
    }

    private function isSecretaryMonitoringDisposition(DisposisiSuratMasukDetail $detail, Karyawan $user): bool
    {
        $recipientAssignmentId = (int) ($detail->kepada_assignment_id ?? $detail->kepada?->current_assignment_id ?? 0);

        if (in_array($recipientAssignmentId, $this->activeAssignmentIds($user), true)) {
            return false;
        }

        if ((int) $detail->kepada_id === (int) $user->id_karyawan) {
            return false;
        }

        if (! $user->isSekretaris()) {
            return false;
        }

        if ($recipientAssignmentId > 0 && in_array($recipientAssignmentId, $this->assignmentAccessIdsForSecretary($user), true)) {
            return true;
        }

        $recipientKaryawanId = (int) $detail->kepada_id;
        if ($recipientKaryawanId > 0 && in_array($recipientKaryawanId, $this->allowedMonitoringRecipientKaryawanIdsForSecretary($user), true)) {
            return true;
        }

        return false;
    }

    /**
     * @return array<int,int>
     */
    private function allowedMonitoringCreatorAssignmentIdsForSecretary(Karyawan $user): array
    {
        return $this->assignmentAccessIdsForSecretary($user);
    }

    /**
     * @return array<int,int>
     */
    private function allowedMonitoringCreatorKaryawanIdsForSecretary(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;

        if ($userId <= 0) {
            return [];
        }

        if (! $user->isSekretaris()) {
            return [$userId];
        }

        return array_values(array_unique(array_filter(array_merge(
            [$userId],
            $user->getAtasanIdsForSekretaris()
        ))));
    }

    /**
     * @return array<int,int>
     */
    private function assignmentAccessIdsForSecretary(Karyawan $user): array
    {
        $activeAssignmentIds = $this->activeAssignmentIds($user);

        if ($activeAssignmentIds === [] || ! $user->isSekretaris()) {
            return $activeAssignmentIds;
        }

        return array_values(array_unique(array_merge(
            $activeAssignmentIds,
            $user->getAtasanAssignmentIdsForSekretaris()
        )));
    }

    private function isSecretaryMonitoringDispositionOutbox(DisposisiSuratMasukDetail $detail, Karyawan $user): bool
    {
        $disposisi = $detail->disposisiSuratMasuk;
        $creatorAssignmentId = (int) ($disposisi?->assignment_id ?? 0);
        $creatorKaryawanId = (int) ($disposisi?->dibuat_oleh ?? 0);

        if (! $user->isSekretaris()) {
            return false;
        }

        $allowedCreatorIds = $this->allowedMonitoringCreatorAssignmentIdsForSecretary($user);
        $allowedKaryawanIds = $this->allowedMonitoringCreatorKaryawanIdsForSecretary($user);

        if ($creatorAssignmentId > 0 && in_array($creatorAssignmentId, $allowedCreatorIds, true)) {
            return true;
        }

        if ($creatorKaryawanId > 0 && in_array($creatorKaryawanId, $allowedKaryawanIds, true)) {
            return true;
        }

        $snapshotAssignmentId = (int) data_get($disposisi?->assignment_snapshot, 'assignment_id', 0);
        if ($snapshotAssignmentId > 0 && in_array($snapshotAssignmentId, $allowedCreatorIds, true)) {
            return true;
        }

        return false;
    }

    private function canViewDisposisiSuratKeluarOutbox(DisposisiSuratMasukDetail $detail, Karyawan $user): bool
    {
        $disposisiSurat = $detail->disposisiSuratMasuk;
        $suratMasuk = $disposisiSurat?->suratMasuk;
        $activeAssignmentIds = $this->activeAssignmentIds($user);

        $hasDirectAccess = in_array((int) ($disposisiSurat?->assignment_id ?? 0), $activeAssignmentIds, true)
            || (int) ($disposisiSurat?->dibuat_oleh ?? 0) === (int) $user->id_karyawan
            || in_array((int) data_get($disposisiSurat?->assignment_snapshot, 'assignment_id', 0), $activeAssignmentIds, true)
            || $user->isSuperAdmin();

        if ($hasDirectAccess) {
            return true;
        }

        // Business rule:
        // - direct creator remains the outbox owner
        // - secretary may monitor superior outbox in read-only mode
        // - secretary does not represent the creator and must not alter recipient read status
        if ($this->isSecretaryMonitoringDispositionOutbox($detail, $user)) {
            return true;
        }

        if ($suratMasuk) {
            $isTembusanMasuk = $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_CC,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds
            );
            if ($isTembusanMasuk) {
                return true;
            }
        }

        return false;
    }

    private function markDisposisiAsViewed(DisposisiSuratMasukDetail $detail, Karyawan $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $activeAssignmentIds = $this->activeAssignmentIds($user);
        $isRecipient = (int) $detail->kepada_id === (int) $user->id_karyawan
            || in_array((int) ($detail->kepada_assignment_id ?? $detail->kepada?->current_assignment_id ?? 0), $activeAssignmentIds, true);

        if (! $isRecipient) {
            return;
        }

        if ($detail->status_detail !== 'didisposisi') {
            $this->markDocumentInboxRead(
                DocumentInbox::TYPE_DISPOSISI_MASUK,
                DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
                (int) $detail->id_disposisi_suratmasuk_detail,
                $activeAssignmentIds,
                now()
            );

            return;
        }

        $readAt = now();

        // Update only persisted columns; the detail may already carry UI-only attributes.
        $detail->newModelQuery()
            ->whereKey($detail->getKey())
            ->where('status_detail', 'didisposisi')
            ->update([
                'status_detail' => 'dibaca',
                'updated_at' => $readAt,
            ]);

        $detail->setAttribute('status_detail', 'dibaca');

        $this->markDocumentInboxRead(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            (int) $detail->id_disposisi_suratmasuk_detail,
            $activeAssignmentIds,
            $readAt
        );
    }

    private function markRecipientIncomingDisposisiAsRead(
        SuratMasuk $suratMasuk,
        Karyawan $user,
        JabatanAssignment $creatorAssignment,
        Carbon $transactionTimestamp
    ): void {
        $activeAssignmentIds = $this->activeAssignmentIds($user);
        if ($creatorAssignment->id && ! in_array((int) $creatorAssignment->id, $activeAssignmentIds, true)) {
            $activeAssignmentIds[] = (int) $creatorAssignment->id;
        }

        $incomingDetails = DisposisiSuratMasukDetail::query()
            ->whereHas('disposisiSuratMasuk', function ($q) use ($suratMasuk): void {
                $q->where('surat_masuk_id', $suratMasuk->id_surat_masuk);
            })
            ->where(function ($q) use ($user, $activeAssignmentIds): void {
                $q->where('kepada_id', (int) $user->id_karyawan);
                if (! empty($activeAssignmentIds)) {
                    $q->orWhereIn('kepada_assignment_id', $activeAssignmentIds);
                }
            })
            ->get();

        foreach ($incomingDetails as $incomingDetail) {
            if ($incomingDetail->status_detail === 'didisposisi') {
                $incomingDetail->newModelQuery()
                    ->whereKey($incomingDetail->getKey())
                    ->update([
                        'status_detail' => 'dibaca',
                        'updated_at' => $transactionTimestamp,
                    ]);
                $incomingDetail->setAttribute('status_detail', 'dibaca');
            }

            $this->markDocumentInboxRead(
                DocumentInbox::TYPE_DISPOSISI_MASUK,
                DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
                (int) $incomingDetail->id_disposisi_suratmasuk_detail,
                $activeAssignmentIds,
                $transactionTimestamp
            );
        }

        $isDirectRecipient = (int) $suratMasuk->tujuan_id === (int) $user->id_karyawan
            || in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $activeAssignmentIds, true);
        if ($isDirectRecipient && Schema::hasColumn('tb_surat_masuk', 'dilihat_tujuan_at') && $suratMasuk->dilihat_tujuan_at === null) {
            $suratMasuk->newModelQuery()
                ->whereKey($suratMasuk->getKey())
                ->whereNull('dilihat_tujuan_at')
                ->update([
                    'dilihat_tujuan_at' => $transactionTimestamp,
                    'updated_at' => $transactionTimestamp,
                ]);
            $suratMasuk->setAttribute('dilihat_tujuan_at', $transactionTimestamp);

            $this->markDocumentInboxRead(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds,
                $transactionTimestamp
            );
        }
    }

    /**
     * @param  array<int>  $assignmentIds
     */
    private function markDocumentInboxRead(
        string $inboxType,
        string $inboxRole,
        int $originId,
        array $assignmentIds,
        Carbon $readAt
    ): void {
        $assignmentIds = array_values(array_filter(array_map('intval', $assignmentIds), fn (int $id): bool => $id > 0));

        if ($assignmentIds === [] || ! Schema::hasTable('tb_document_inbox')) {
            return;
        }

        DocumentInbox::query()
            ->where('inbox_type', $inboxType)
            ->where('inbox_role', $inboxRole)
            ->where('origin_type', $inboxType)
            ->where('origin_id', $originId)
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->where('status', DocumentInbox::STATUS_UNREAD)
            ->update([
                'status' => DocumentInbox::STATUS_READ,
                'read_at' => $readAt,
            ]);
    }

    /**
     * @return array{
     *   jumlah_penerima:int,
     *   jumlah_tembusan:int,
     *   jumlah_belum_dilihat:int,
     *   jumlah_sudah_dilihat:int,
     *   jumlah_butuh_tindak_lanjut:int,
     *   jumlah_belum_disposisi:int,
     *   jumlah_sudah_disposisi:int,
     *   jumlah_sudah_selesai:int,
     *   semua_sudah_dilihat:bool,
     *   semua_sudah_selesai:bool
     * }
     */
    private function buildMasukStatusSummary(DisposisiSuratMasukDetail $detail): array
    {
        $disposisiSurat = $detail->disposisiSuratMasuk;
        $suratMasuk = $disposisiSurat?->suratMasuk;
        $detailItems = collect($disposisiSurat?->detail ?? []);
        $jumlahPenerima = $detailItems
            ->map(fn (DisposisiSuratMasukDetail $item) => $item->kepada_assignment_id ?: ($item->kepada?->current_assignment_id ?: $item->kepada_id))
            ->filter()
            ->unique()
            ->count();

        if ($jumlahPenerima === 0) {
            $jumlahPenerima = (int) ($disposisiSurat?->penerima_count ?? $detailItems->count());
        }

        $jumlahTembusan = (int) ($disposisiSurat?->tembusan_count ?? 0);
        $jumlahBelumDilihat = $detailItems
            ->filter(fn (DisposisiSuratMasukDetail $item) => $item->status_detail === 'didisposisi')
            ->count();
        $jumlahSudahDilihat = max($jumlahPenerima - $jumlahBelumDilihat, 0);
        $semuaSudahDilihat = $jumlahPenerima > 0 && $jumlahBelumDilihat === 0;

        $recipientDisposisiIds = $this->validFollowUpCreatorIdsForSuratMasuk($suratMasuk);
        $recipientDisposisiKaryawanIds = $this->validFollowUpCreatorKaryawanIdsForSuratMasuk($suratMasuk);

        $jumlahButuhTindakLanjut = 0;
        $jumlahBelumDisposisi = 0;
        $jumlahSudahDisposisi = 0;
        $jumlahSudahSelesai = 0;

        foreach ($detailItems as $item) {
            $sudahDilihat = $item->status_detail !== 'didisposisi';
            $butuhTindakLanjut = $this->assignmentHasDescendantJabatan((int) ($item->kepada_jabatan_id ?? $item->kepada?->jabatan_id ?? 0));

            if ($butuhTindakLanjut) {
                $jumlahButuhTindakLanjut++;

                $itemAssignmentId = (int) ($item->kepada_assignment_id ?? $item->kepada?->current_assignment_id ?? 0);
                $itemKaryawanId = (int) ($item->kepada_id ?? $item->kepada?->id_karyawan ?? 0);

                if (($itemAssignmentId > 0 && $recipientDisposisiIds->contains($itemAssignmentId))
                    || ($itemKaryawanId > 0 && $recipientDisposisiKaryawanIds->contains($itemKaryawanId))
                ) {
                    $jumlahSudahDisposisi++;
                    $jumlahSudahSelesai++;

                    continue;
                }

                if ($sudahDilihat) {
                    $jumlahBelumDisposisi++;
                }

                continue;
            }

            if ($sudahDilihat) {
                $jumlahSudahSelesai++;
            }
        }

        return [
            'jumlah_penerima' => $jumlahPenerima,
            'jumlah_tembusan' => $jumlahTembusan,
            'jumlah_belum_dilihat' => $jumlahBelumDilihat,
            'jumlah_sudah_dilihat' => $jumlahSudahDilihat,
            'jumlah_butuh_tindak_lanjut' => $jumlahButuhTindakLanjut,
            'jumlah_belum_disposisi' => $jumlahBelumDisposisi,
            'jumlah_sudah_disposisi' => $jumlahSudahDisposisi,
            'jumlah_sudah_selesai' => $jumlahSudahSelesai,
            'semua_sudah_dilihat' => $semuaSudahDilihat,
            'semua_sudah_selesai' => $jumlahPenerima > 0 && $jumlahSudahSelesai === $jumlahPenerima,
        ];
    }

    private function decorateMasukDetail(DisposisiSuratMasukDetail $detail): DisposisiSuratMasukDetail
    {
        $hasFollowUpDisposisi = $this->hasRecipientCreatedFollowUpDisposisi($detail);
        $hasTanggapan = filled($detail->tanggapan) || filled($detail->ditanggapi_pada);
        $sudahDitindaklanjuti = $hasFollowUpDisposisi || $hasTanggapan;

        $detail->setAttribute('kepada_label', $this->disposisiRecipientLabel($detail));
        $detail->disposisiSuratMasuk?->setAttribute(
            'pembuat_label',
            $this->disposisiCreatorLabel($detail->disposisiSuratMasuk)
        );
        $detail->setAttribute('status_summary', $this->buildMasukStatusSummary($detail));
        $detail->setAttribute('sudah_dibaca_penerima', $detail->status_detail !== 'didisposisi');
        $detail->setAttribute('sudah_membuat_disposisi_lanjutan', $hasFollowUpDisposisi);
        $detail->setAttribute('sudah_ditindaklanjuti', $sudahDitindaklanjuti);
        $detail->setAttribute(
            'butuh_tindak_lanjut',
            $this->assignmentHasDescendantJabatan((int) ($detail->kepada_jabatan_id ?? 0))
        );
        $detail->setAttribute(
            'priority_group',
            $this->priorityGroupForMasukDetail(
                (bool) $detail->getAttribute('sudah_dibaca_penerima'),
                $sudahDitindaklanjuti
            )
        );

        return $detail;
    }

    private function disposisiCreatorLabel(?DisposisiSuratMasuk $disposisi): string
    {
        if (! $disposisi) {
            return '-';
        }

        $creatorAssignment = (method_exists($disposisi, 'assignment') ? $disposisi->assignment?->displayJabatanLabel() : null)
            ?? $disposisi->pembuat?->currentAssignment?->displayJabatanLabel();
        $creatorJabatan = $disposisi->pembuat_jabatan_snapshot
            ?: ($creatorAssignment ?: $disposisi->pembuat?->jabatan?->nama_jabatan);

        if ($creatorJabatan && str_contains($creatorJabatan, ' - ')) {
            $creatorJabatan = trim(explode(' - ', $creatorJabatan)[0]);
        }

        return (new SuratDocumentPresenter)->assignmentDisplayLabel(
            $creatorAssignment,
            $disposisi->assignment_snapshot,
            $creatorJabatan
        ) ?? '-';
    }

    private function disposisiRecipientLabel(?DisposisiSuratMasukDetail $detail): string
    {
        if (! $detail) {
            return '-';
        }

        $recipientAssignment = (method_exists($detail, 'kepadaAssignment') ? $detail->kepadaAssignment?->displayJabatanLabel() : null)
            ?? $detail->kepada?->currentAssignment?->displayJabatanLabel();
        $recipientJabatan = $detail->kepada_jabatan_snapshot
            ?: ($recipientAssignment ?: $detail->kepada?->jabatan?->nama_jabatan);

        if ($recipientJabatan && str_contains($recipientJabatan, ' - ')) {
            $recipientJabatan = trim(explode(' - ', $recipientJabatan)[0]);
        }

        return (new SuratDocumentPresenter)->assignmentDisplayLabel(
            $recipientAssignment,
            $detail->kepada_assignment_snapshot,
            $recipientJabatan
        ) ?? '-';
    }

    private function tembusanAssignmentLabel(?TembusanDisposisiSuratMasuk $tembusan): string
    {
        if (! $tembusan) {
            return '-';
        }

        $tembusanAssignment = (method_exists($tembusan, 'assignment') ? $tembusan->assignment?->displayJabatanLabel() : null)
            ?? $tembusan->karyawan?->currentAssignment?->displayJabatanLabel();
        $tembusanJabatan = $tembusan->jabatan_snapshot
            ?: ($tembusanAssignment ?: $tembusan->karyawan?->jabatan?->nama_jabatan);

        if ($tembusanJabatan && str_contains($tembusanJabatan, ' - ')) {
            $tembusanJabatan = trim(explode(' - ', $tembusanJabatan)[0]);
        }

        return (new SuratDocumentPresenter)->assignmentDisplayLabel(
            $tembusanAssignment,
            $tembusan->assignment_snapshot,
            $tembusanJabatan
        ) ?? '-';
    }

    private static ?array $parentJabatanIdMap = null;
    private static ?bool $hasHirarkiTable = null;
    private static ?bool $hasDetailAssignmentColumn = null;

    private function assignmentHasDescendantJabatan(int $jabatanId): bool
    {
        if (self::$hasHirarkiTable === null) {
            self::$hasHirarkiTable = Schema::hasTable('tb_hirarki');
        }

        if ($jabatanId <= 0 || ! self::$hasHirarkiTable) {
            return false;
        }

        if (self::$parentJabatanIdMap === null) {
            self::$parentJabatanIdMap = DB::table('tb_hirarki')
                ->pluck('id_atas')
                ->map(fn ($id) => (int) $id)
                ->flip()
                ->all();
        }

        return isset(self::$parentJabatanIdMap[$jabatanId]);
    }

    private function hasRecipientCreatedFollowUpDisposisi(DisposisiSuratMasukDetail $detail): bool
    {
        $suratMasuk = $detail->disposisiSuratMasuk?->suratMasuk;

        if (! $suratMasuk) {
            return false;
        }

        $recipientAssignmentId = (int) ($detail->kepada_assignment_id ?? $detail->kepada?->current_assignment_id ?? 0);
        $recipientKaryawanId = (int) ($detail->kepada_id ?? $detail->kepada?->id_karyawan ?? 0);

        return ($recipientAssignmentId > 0 && $this->validFollowUpCreatorIdsForSuratMasuk($suratMasuk)->contains($recipientAssignmentId))
            || ($recipientKaryawanId > 0 && $this->validFollowUpCreatorKaryawanIdsForSuratMasuk($suratMasuk)->contains($recipientKaryawanId));
    }

    private function validFollowUpCreatorIdsForSuratMasuk(?SuratMasuk $suratMasuk): Collection
    {
        if (! $suratMasuk) {
            return collect();
        }

        if ($suratMasuk->relationLoaded('disposisiSuratMasuk')) {
            return collect($suratMasuk->disposisiSuratMasuk ?? [])
                ->filter(fn (DisposisiSuratMasuk $disposisi) => $this->isValidStoredFollowUpDisposisi($disposisi))
                ->pluck('assignment_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
        }

        if (self::$hasDetailAssignmentColumn === null) {
            self::$hasDetailAssignmentColumn = Schema::hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id');
        }
        $hasDetailAssignmentColumn = self::$hasDetailAssignmentColumn;

        return DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->where('status', 'aktif')
            ->where('workflow_context', DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
            ->whereHas('detail', function ($query) use ($hasDetailAssignmentColumn): void {
                if ($hasDetailAssignmentColumn) {
                    $query->whereNotNull('kepada_assignment_id');
                } else {
                    $query->whereNotNull('kepada_id');
                }
                $query->whereNotNull('perintah_id');
            })
            ->pluck('assignment_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    private function validFollowUpCreatorKaryawanIdsForSuratMasuk(?SuratMasuk $suratMasuk): Collection
    {
        if (! $suratMasuk) {
            return collect();
        }

        if ($suratMasuk->relationLoaded('disposisiSuratMasuk')) {
            return collect($suratMasuk->disposisiSuratMasuk ?? [])
                ->filter(fn (DisposisiSuratMasuk $disposisi) => $this->isValidStoredFollowUpDisposisi($disposisi))
                ->pluck('dibuat_oleh')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
        }

        if (self::$hasDetailAssignmentColumn === null) {
            self::$hasDetailAssignmentColumn = Schema::hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id');
        }
        $hasDetailAssignmentColumn = self::$hasDetailAssignmentColumn;

        return DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->where('status', 'aktif')
            ->where('workflow_context', DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
            ->whereHas('detail', function ($query) use ($hasDetailAssignmentColumn): void {
                if ($hasDetailAssignmentColumn) {
                    $query->whereNotNull('kepada_assignment_id');
                } else {
                    $query->whereNotNull('kepada_id');
                }
                $query->whereNotNull('perintah_id');
            })
            ->pluck('dibuat_oleh')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    private function isValidStoredFollowUpDisposisi(DisposisiSuratMasuk $disposisi): bool
    {
        if ((string) ($disposisi->status ?? '') !== 'aktif'
            || (string) ($disposisi->workflow_context ?? DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                !== DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK) {
            return false;
        }

        if ($disposisi->relationLoaded('detail')) {
            return collect($disposisi->detail ?? [])
                ->contains(fn (DisposisiSuratMasukDetail $detail): bool => (filled($detail->kepada_assignment_id) || filled($detail->kepada_id)) && filled($detail->perintah_id));
        }

        if (self::$hasDetailAssignmentColumn === null) {
            self::$hasDetailAssignmentColumn = Schema::hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id');
        }
        $hasDetailAssignmentColumn = self::$hasDetailAssignmentColumn;

        return $disposisi->detail()
            ->when(
                $hasDetailAssignmentColumn,
                fn ($q) => $q->whereNotNull('kepada_assignment_id'),
                fn ($q) => $q->whereNotNull('kepada_id')
            )
            ->whereNotNull('perintah_id')
            ->exists();
    }


    private function priorityGroupForMasukDetail(bool $sudahDibaca, bool $sudahDitindaklanjuti): int
    {
        if (! $sudahDibaca && ! $sudahDitindaklanjuti) {
            return 1;
        }

        return 2;
    }

    private function compareMasukDetailPriority(
        DisposisiSuratMasukDetail $left,
        DisposisiSuratMasukDetail $right
    ): int {
        $leftPriority = (int) ($left->priority_group ?? 999);
        $rightPriority = (int) ($right->priority_group ?? 999);

        if ($leftPriority !== $rightPriority) {
            return $leftPriority <=> $rightPriority;
        }

        $leftTanggal = $left->tanggal?->getTimestamp() ?? 0;
        $rightTanggal = $right->tanggal?->getTimestamp() ?? 0;

        if ($leftTanggal !== $rightTanggal) {
            return $rightTanggal <=> $leftTanggal;
        }

        $leftCreatedAt = $left->created_at?->getTimestamp() ?? 0;
        $rightCreatedAt = $right->created_at?->getTimestamp() ?? 0;

        if ($leftCreatedAt !== $rightCreatedAt) {
            return $rightCreatedAt <=> $leftCreatedAt;
        }

        return (int) $right->id_disposisi_suratmasuk_detail <=> (int) $left->id_disposisi_suratmasuk_detail;
    }
}