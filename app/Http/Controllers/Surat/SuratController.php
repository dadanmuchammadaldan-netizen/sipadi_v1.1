<?php

/**
 * SIPADI ENTERPRISE RELEASE
 * PATCH_ID: 20261104-CUMULATIVE-SSOT-DISPOSISI
 * MODULE: Surat\SuratController (SSOT Pure Read Decoupled from Disposition)
 */

namespace App\Http\Controllers\Surat;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\DisposisiSuratMasuk;
use App\Models\DisposisiSuratMasukDetail;
use App\Models\DocumentActor;
use App\Models\DocumentInbox;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratMasukCc;
use App\Models\SuratMasukLampiran;
use App\Models\TembusanDisposisiSuratMasuk;
use App\Models\TembusanSuratMasuk;
use App\Services\Surat\DisposisiHistoryService;
use App\Services\Surat\StoredSuratFileService;
use App\Support\DatePeriodFilterHelper;
use App\Support\Surat\SuratDocumentPresenter;
use App\Support\Surat\SuratKeluarDocumentPresenter;
use App\Support\SuratMasukOfficialDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class SuratController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | BUSINESS FOUNDATION - TEMBUSAN SURAT KELUAR
    |--------------------------------------------------------------------------
    | Referensi: docs/business/Pondasi_Alur_Tembusan_Surat_Keluar_SIPADI.md
    |
    | Index ini adalah perspektif ACTOR/PELAKU/PENANDATANGAN surat.
    | Recipient memiliki status baca sendiri; Tembusan Surat Masuk adalah
    | sisi recipient. Sekretaris hanya memperoleh representasi sesuai scope.
    | ACTOR != RECIPIENT != SECRETARY. Jangan memakai recipient pertama atau
    | ->first() sebagai aturan bisnis ketika satu surat memiliki banyak recipient.
    |--------------------------------------------------------------------------
    */
    /**
     * Helper to format a semicolon-separated string into an HTML ordered list if > 1 items.
     */
    private function formatNumberedHtmlList(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '' || $text === '-') {
            return '-';
        }
        $parts = array_map('trim', explode('; ', $text));
        $parts = array_filter($parts, fn ($p) => $p !== '');
        $parts = array_map(fn ($p) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', (string) $p)), $parts);
        $parts = array_values(array_filter($parts, fn ($p) => $p !== ''));

        $count = count($parts);
        if ($count > 1) {
            $visibleParts = array_slice($parts, 0, 3);
            $list = array_map(fn ($p) => '<li>'.e($p).'</li>', $visibleParts);
            $html = '<ol class="pl-3 mb-0" style="margin-left: 0; padding-left: 1.5rem;">'.implode('', $list).'</ol>';
            if ($count > 3) {
                $html .= '<span class="text-muted font-italic mt-1 d-block">+'.($count - 3).' lainnya</span>';
            }

            return $html;
        }

        return e(reset($parts) ?: '-');
    }

    /**
     * Helper to format a collection of items into an HTML ordered list if > 1 items.
     */
    private function formatNumberedHtmlListFromCollection(\Illuminate\Support\Collection $items): string
    {
        $cleanedItems = $items->map(function ($item) {
            return trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', (string) $item));
        })->filter(fn ($item) => $item !== '')->values();

        if ($cleanedItems->isEmpty()) {
            return '-';
        }
        $count = $cleanedItems->count();
        if ($count === 1) {
            return e($cleanedItems->first());
        }
        $visibleItems = $cleanedItems->take(3);
        $list = $visibleItems->map(fn ($p) => '<li>'.e($p).'</li>')->implode('');
        $html = '<ol class="pl-3 mb-0" style="margin-left: 0; padding-left: 1.5rem;">'.$list.'</ol>';
        if ($count > 3) {
            $html .= '<span class="text-muted font-italic mt-1 d-block">+'.($count - 3).' lainnya</span>';
        }

        return $html;
    }

    public function masuk(Request $request): View|Response|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->masukDataTablesJson($request);
        }

        $initialData = $this->buildMasukData($request, false);

        return response()
            ->view('surat.masuk.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function masukDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildMasukData($request));
    }

    private function incomingSuratPrioritySql(
        bool $isSuperAdmin,
        array $allowedUserIds,
        array $assignmentAccessIds,
        array $activeAssignmentIds,
        bool $hasDisposisiSuratMasukTable,
        bool $hasViewTrackingColumn
    ): string {
        $allowedUserIdsStr = ! empty($allowedUserIds) ? implode(',', array_map('intval', $allowedUserIds)) : '0';
        $assignmentAccessIdsStr = ! empty($assignmentAccessIds) ? implode(',', array_map('intval', $assignmentAccessIds)) : '';

        $disposisiScopeSql = '';
        if (! $isSuperAdmin) {
            if (! empty($assignmentAccessIdsStr)) {
                $disposisiScopeSql = "AND (dsm_prio.dibuat_oleh IN ({$allowedUserIdsStr}) OR dsm_prio.assignment_id IN ({$assignmentAccessIdsStr}))";
            } else {
                $disposisiScopeSql = "AND dsm_prio.dibuat_oleh IN ({$allowedUserIdsStr})";
            }
        }

        $hasDisposisiSql = $hasDisposisiSuratMasukTable ? "EXISTS (
            SELECT 1 FROM tb_disposisi_suratmasuk AS dsm_prio
            WHERE dsm_prio.surat_masuk_id = tb_surat_masuk.id_surat_masuk
              AND dsm_prio.workflow_context = '".DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK."'
              AND dsm_prio.status = 'aktif'
              {$disposisiScopeSql}
        )" : '1 = 0';

        $activeAssignmentIdsStr = ! empty($activeAssignmentIds) ? implode(',', array_map('intval', $activeAssignmentIds)) : '';

        $inboxScopeSql = '';
        if (! empty($activeAssignmentIdsStr) && ! empty($assignmentAccessIdsStr)) {
            $inboxScopeSql = "AND (
                (tb_surat_masuk.is_broadcast = 1 AND tdi_prio.recipient_assignment_id IN ({$activeAssignmentIdsStr}))
                OR
                ((tb_surat_masuk.is_broadcast IS NULL OR tb_surat_masuk.is_broadcast = 0) AND tdi_prio.recipient_assignment_id IN ({$assignmentAccessIdsStr}))
            )";
        } elseif (! empty($assignmentAccessIdsStr)) {
            $inboxScopeSql = "AND ((tb_surat_masuk.is_broadcast IS NULL OR tb_surat_masuk.is_broadcast = 0) AND tdi_prio.recipient_assignment_id IN ({$assignmentAccessIdsStr}))";
        } elseif (! empty($activeAssignmentIdsStr)) {
            $inboxScopeSql = "AND (tb_surat_masuk.is_broadcast = 1 AND tdi_prio.recipient_assignment_id IN ({$activeAssignmentIdsStr}))";
        }

        $hasInboxReadSql = Schema::hasTable('tb_document_inbox') ? "EXISTS (
            SELECT 1 FROM tb_document_inbox AS tdi_prio
            WHERE tdi_prio.origin_id = tb_surat_masuk.id_surat_masuk
              AND tdi_prio.inbox_type = '".DocumentInbox::TYPE_SURAT_MASUK."'
              AND tdi_prio.inbox_role = '".DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT."'
              AND tdi_prio.status != '".DocumentInbox::STATUS_UNREAD."'
              {$inboxScopeSql}
        )" : '1 = 0';

        $viewTrackingSql = $hasViewTrackingColumn
            ? '(tb_surat_masuk.dilihat_tujuan_at IS NOT NULL AND (tb_surat_masuk.is_broadcast IS NULL OR tb_surat_masuk.is_broadcast = 0))'
            : '1 = 0';

        $hasReadSql = "({$hasInboxReadSql} OR {$viewTrackingSql})";

        return "CASE
            WHEN NOT ({$hasReadSql}) AND NOT ({$hasDisposisiSql}) THEN 1
            ELSE 2
        END";
    }

    public function buildMasukData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');
        $isSuperAdmin = $this->isSuperAdmin($user);
        $hasCcTable = Schema::hasTable('tb_surat_masuk_cc');
        $hasViewTrackingColumn = Schema::hasColumn('tb_surat_masuk', 'dilihat_tujuan_at');
        $hasDisposisiSuratMasukTable = Schema::hasTable('tb_disposisi_suratmasuk');
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $superiorUserIds = $user->isCurrentAssignmentSekretaris()
            ? $user->getAtasanKaryawanIdsForSekretaris()
            : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([(int) $user->id_karyawan], $superiorUserIds))));

        $baseQuery = SuratMasuk::query();

        if (! $isSuperAdmin) {
            $inboxIds = $this->documentInboxOriginIds(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                $assignmentAccessIds
            );

            $baseQuery->where(function ($q) use ($inboxIds, $assignmentAccessIds, $allowedUserIds, $user, $hasCcTable): void {
                // Direct recipient: if tujuan_id is set, it MUST belong to allowedUserIds, or covered by actionable inbox
                $q->where(function ($recipientQ) use ($allowedUserIds, $assignmentAccessIds, $inboxIds): void {
                    $recipientQ->where(function ($direct) use ($allowedUserIds, $assignmentAccessIds): void {
                        $direct->whereIn('tb_surat_masuk.tujuan_id', $allowedUserIds);
                        if (! empty($assignmentAccessIds)) {
                            $direct->where(function ($sub) use ($assignmentAccessIds): void {
                                $sub->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds)
                                    ->orWhereNull('tb_surat_masuk.tujuan_assignment_id');
                            });
                        }
                    });

                    if (! empty($inboxIds)) {
                        $recipientQ->orWhereIn('tb_surat_masuk.id_surat_masuk', $inboxIds);
                    }
                });

                // Unassigned / non-personal letters (tujuan_id IS NULL) matching user's assignment
                if (! empty($assignmentAccessIds)) {
                    $q->orWhere(function ($assignOnlyQ) use ($assignmentAccessIds): void {
                        $assignOnlyQ->whereNull('tb_surat_masuk.tujuan_id')
                            ->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                    });
                }

                if ($hasCcTable) {
                    $q->orWhereExists(function ($sub) use ($user, $assignmentAccessIds): void {
                        $sub->selectRaw('1')
                            ->from('tb_surat_masuk_cc')
                            ->whereColumn('tb_surat_masuk_cc.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                            ->where(function ($cc) use ($user, $assignmentAccessIds): void {
                                $cc->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                if (! empty($assignmentAccessIds)) {
                                    $cc->orWhere(function ($acc) use ($assignmentAccessIds, $user): void {
                                        $acc->whereIn('tb_surat_masuk_cc.assignment_id', $assignmentAccessIds)
                                            ->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                    });
                                }
                            });
                    });
                }

                if (! empty($assignmentAccessIds) && Schema::hasColumn('tb_surat_masuk', 'is_broadcast')) {
                    $q->orWhere(function ($broadcastQ): void {
                        $broadcastQ->where('is_broadcast', 1)
                            ->where(function ($subB): void {
                                $subB->where('tujuan_display_label', \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
                                    ->orWhere('tujuan_display_label', 'LIKE', '%'.\App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES.'%');
                            });
                    });
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count('id_surat_masuk');

        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_surat_masuk.tanggal_diterima', $datePeriod, $startDate, $endDate);

        // Search filtering
        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor_agenda', 'like', "%{$searchValue}%")
                    ->orWhere('nomor_surat', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('pengirim', 'like', "%{$searchValue}%")
                    ->orWhere('pengirim_display_label', 'like', "%{$searchValue}%")
                    ->orWhere('tujuan_display_label', 'like', "%{$searchValue}%")
                    ->orWhere('tanggal_diterima', 'like', "%{$searchValue}%")
                    ->orWhereHas('tujuan', function ($sub) use ($searchValue) {
                        $sub->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%")
                                ->orWhere('alias_jabatan', 'like', "%{$searchValue}%")
                            );
                    });
            });
        }

        // Action filtering
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $superiorUserIds = $user->isCurrentAssignmentSekretaris()
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedUserIds = array_values(array_unique(array_filter(array_merge([(int) $user->id_karyawan], $superiorUserIds))));

            $hasDisposisiExists = function ($sub) use ($hasDisposisiSuratMasukTable, $isSuperAdmin, $assignmentAccessIds, $allowedUserIds) {
                if (! $hasDisposisiSuratMasukTable) {
                    $sub->selectRaw('0')->whereRaw('1 = 0');

                    return;
                }
                $sub->selectRaw('1')
                    ->from('tb_disposisi_suratmasuk')
                    ->whereColumn('tb_disposisi_suratmasuk.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                    ->where('tb_disposisi_suratmasuk.workflow_context', DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                    ->where('tb_disposisi_suratmasuk.status', 'aktif');

                if (! $isSuperAdmin) {
                    $sub->where(function ($dispQ) use ($assignmentAccessIds, $allowedUserIds): void {
                        $dispQ->whereIn('tb_disposisi_suratmasuk.dibuat_oleh', $allowedUserIds);
                        if (! empty($assignmentAccessIds)) {
                            $dispQ->orWhereIn('tb_disposisi_suratmasuk.assignment_id', $assignmentAccessIds);
                        }
                    });
                }
            };

            $hasReadExists = function ($sub) use ($assignmentAccessIds, $activeAssignmentIds) {
                if (! Schema::hasTable('tb_document_inbox')) {
                    $sub->selectRaw('0')->whereRaw('1 = 0');

                    return;
                }
                $sub->selectRaw('1')
                    ->from('tb_document_inbox')
                    ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
                    ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                    ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                    ->where('tb_document_inbox.status', '!=', DocumentInbox::STATUS_UNREAD);

                // Untuk surat broadcast, status baca wajib personal milik user/sekretaris itu sendiri.
                // Surat non-broadcast (surat dinas biasa) tetap memperhitungkan akses pendamping atasan.
                $sub->where(function ($scopeQ) use ($assignmentAccessIds, $activeAssignmentIds): void {
                    $scopeQ->where(function ($bQ) use ($activeAssignmentIds): void {
                        $bQ->where('tb_surat_masuk.is_broadcast', 1);
                        if (! empty($activeAssignmentIds)) {
                            $bQ->whereIn('tb_document_inbox.recipient_assignment_id', $activeAssignmentIds);
                        } else {
                            $bQ->whereRaw('1 = 0');
                        }
                    })->orWhere(function ($nonBQ) use ($assignmentAccessIds): void {
                        $nonBQ->where(function ($nb): void {
                            $nb->whereNull('tb_surat_masuk.is_broadcast')
                                ->orWhere('tb_surat_masuk.is_broadcast', 0);
                        });
                        if (! empty($assignmentAccessIds)) {
                            $nonBQ->whereIn('tb_document_inbox.recipient_assignment_id', $assignmentAccessIds);
                        }
                    });
                });
            };

            if ($actionFilter === 'disposition:done') {
                $filteredQuery->whereExists($hasDisposisiExists);
            } elseif ($actionFilter === 'disposition:undone') {
                $filteredQuery->whereNotExists($hasDisposisiExists);
            } elseif ($actionFilter === 'read:read') {
                $filteredQuery->where(function ($q) use ($hasReadExists, $hasViewTrackingColumn) {
                    $q->whereExists($hasReadExists);
                    if ($hasViewTrackingColumn) {
                        $q->orWhere(function ($viewQ): void {
                            $viewQ->whereNotNull('tb_surat_masuk.dilihat_tujuan_at')
                                ->where(function ($nb): void {
                                    $nb->whereNull('tb_surat_masuk.is_broadcast')
                                        ->orWhere('tb_surat_masuk.is_broadcast', 0);
                                });
                        });
                    }
                });
            } elseif ($actionFilter === 'read:unread') {
                $filteredQuery->whereNotExists($hasReadExists);
                if ($hasViewTrackingColumn) {
                    $filteredQuery->where(function ($unreadQ): void {
                        $unreadQ->whereNull('tb_surat_masuk.dilihat_tujuan_at')
                            ->orWhere('tb_surat_masuk.is_broadcast', 1);
                    });
                }
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count('id_surat_masuk');

        $prioritySql = $this->incomingSuratPrioritySql(
            $isSuperAdmin,
            $allowedUserIds,
            $assignmentAccessIds,
            $activeAssignmentIds,
            $hasDisposisiSuratMasukTable,
            $hasViewTrackingColumn
        );

        $filteredQuery->select('tb_surat_masuk.*')
            ->selectRaw("({$prioritySql}) AS priority_group");

        // Ordering: Group 1 (Belum Dibaca & Belum Disposisi) first, then Group 2
        $orderColumnIndex = (int) $request->input('order.0.column', 1);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        switch ($orderColumnIndex) {
            case 2:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('nomor_agenda', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
            case 3:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('nomor_surat', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
            case 4:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('perihal', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
            case 5:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('pengirim', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
            case 6:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('tujuan_display_label', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
            case 1:
            default:
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('tanggal_diterima', $orderDir)
                    ->orderBy('created_at', $orderDir)
                    ->orderByDesc('id_surat_masuk');
                break;
        }

        // Pagination: LIMIT and OFFSET in database (only when $paginate is enabled)
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $suratMasukQuery = $filteredQuery
            ->with([
                'tujuan.jabatan',
                'tujuan.currentAssignment.jabatan',
                'tujuan.currentAssignment.assignmentType',
                'diinputOleh.jabatan',
                'suratKeluar.pembuat',
                'suratKeluar.penerima.karyawan.jabatan',
                'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
                'suratKeluar.penerima.assignment.jabatan',
                'suratKeluar.documentRecipients.assignment.jabatan',
                'suratTugas.pembuat',
                'ccSuratMasuk',
                'disposisiSuratMasuk' => function ($query): void {
                    $query->select([
                        'id_disposisi_suratmasuk',
                        'surat_masuk_id',
                        'dibuat_oleh',
                        'assignment_id',
                        'workflow_context',
                        'status',
                    ])->where('status', 'aktif');
                },
            ]);

        if ($paginate) {
            $suratMasukQuery->skip($start)->take($length);
        }

        $suratMasukList = $suratMasukQuery->get();

        // Batch resolve DocumentInbox for the 10 rows
        $suratIds = $suratMasukList->pluck('id_surat_masuk')->map(fn ($id) => (int) $id)->all();
        $inboxMap = collect();
        if (! empty($suratIds) && Schema::hasTable('tb_document_inbox')) {
            $inboxMap = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->whereIn('origin_id', $suratIds)
                ->get()
                ->groupBy('origin_id');
        }

        // Precompute user context once outside the loop to prevent N+1 queries during DataTables pagination
        $isCurrentSekretaris = $user->isCurrentAssignmentSekretaris();
        $superiorUserIds = $isCurrentSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([(int) $user->id_karyawan], $superiorUserIds))));
        $superiorAssignmentIds = array_values(array_diff($assignmentAccessIds, $activeAssignmentIds));

        $data = $suratMasukList->map(function (SuratMasuk $surat) use (
            $user,
            $isSuperAdmin,
            $activeAssignmentIds,
            $assignmentAccessIds,
            $allowedUserIds,
            $superiorAssignmentIds,
            $isCurrentSekretaris,
            $hasCcTable,
            $hasViewTrackingColumn,
            $inboxMap
        ) {
            $this->decorateSuratMasukReadContext($surat);

            $inboxRecords = $inboxMap->get((int) $surat->id_surat_masuk, collect());

            $isBroadcast = (bool) ($surat->is_broadcast ?? false);

            // Resolve effectiveRecipientAssignmentIds in-memory (0 DB queries)
            // Untuk surat broadcast, status baca wajib personal milik user/sekretaris itu sendiri
            if ($isSuperAdmin || ! $isCurrentSekretaris || empty($superiorAssignmentIds) || $isBroadcast) {
                $effectiveRecipientAssignmentIds = $activeAssignmentIds;
            } else {
                $matchingSuperiorAssignments = $inboxRecords
                    ->filter(fn ($item) => in_array((int) $item->recipient_assignment_id, $superiorAssignmentIds, true))
                    ->pluck('recipient_assignment_id')
                    ->map(fn ($v) => (int) $v)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values()
                    ->all();
                if ($matchingSuperiorAssignments !== []) {
                    $effectiveRecipientAssignmentIds = $matchingSuperiorAssignments;
                } else {
                    $tujuanAssignmentId = (int) ($surat->tujuan_assignment_id ?? 0);
                    $effectiveRecipientAssignmentIds = in_array($tujuanAssignmentId, $superiorAssignmentIds, true)
                        ? [$tujuanAssignmentId]
                        : $activeAssignmentIds;
                }
            }

            $isDirectRecipient = in_array((int) ($surat->tujuan_id ?? 0), $allowedUserIds, true)
                || in_array((int) ($surat->tujuan_assignment_id ?? 0), $activeAssignmentIds, true)
                || $inboxRecords->contains(fn ($item) => in_array((int) $item->recipient_assignment_id, $activeAssignmentIds, true));

            $isMonitoredRecipient = ! $isBroadcast
                && ! $isDirectRecipient
                && $isCurrentSekretaris
                && $inboxRecords->contains(fn ($item) => in_array((int) $item->recipient_assignment_id, $effectiveRecipientAssignmentIds, true));

            $isCcAdmin = $hasCcTable
                && $surat->relationLoaded('ccSuratMasuk')
                && $surat->ccSuratMasuk->contains(
                    fn ($ccSuratMasuk) => in_array((int) ($ccSuratMasuk->assignment_id ?? 0), $activeAssignmentIds, true)
                        || (int) ($ccSuratMasuk->karyawan_id ?? 0) === (int) $user->id_karyawan
                );

            $matchingInbox = $inboxRecords->filter(
                fn ($item) => in_array((int) $item->recipient_assignment_id, $effectiveRecipientAssignmentIds, true)
            );
            $inboxReadStatus = $matchingInbox->isNotEmpty()
                ? ! $matchingInbox->contains(fn ($item) => $item->status === DocumentInbox::STATUS_UNREAD)
                : null;

            $tujuanSudahDilihat = $inboxReadStatus
                ?? (! $isBroadcast && $isDirectRecipient && $hasViewTrackingColumn && $surat->dilihat_tujuan_at !== null);

            $tujuanSudahMembuatDisposisi = $surat->relationLoaded('disposisiSuratMasuk')
                && $surat->disposisiSuratMasuk->contains(
                    fn (DisposisiSuratMasuk $disposisiSurat): bool => (string) ($disposisiSurat->workflow_context ?? '') === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK
                        && (
                            $isSuperAdmin
                            || in_array((int) ($disposisiSurat->dibuat_oleh ?? 0), $allowedUserIds, true)
                            || in_array((int) ($disposisiSurat->assignment_id ?? 0), $effectiveRecipientAssignmentIds, true)
                        )
                );

            if ($tujuanSudahMembuatDisposisi) {
                $tujuanSudahDilihat = true;
            }

            $isCancelled = (string) ($surat->suratKeluar?->status_surat ?? '') === SuratKeluar::STATUS_FINAL_DIBATALKAN;

            // In-memory permission check (0 DB queries)
            $canOpenDetail = $isSuperAdmin
                || $isDirectRecipient
                || in_array((int) ($surat->tujuan_assignment_id ?? 0), $assignmentAccessIds, true)
                || $inboxRecords->contains(fn ($item) => in_array((int) $item->recipient_assignment_id, $assignmentAccessIds, true))
                || ($isBroadcast && ! empty($assignmentAccessIds));

            $canCreateDisposisi = ! $isCancelled && ! $isBroadcast && ($isDirectRecipient || $isSuperAdmin);

            $tujuanLabels = collect();

            if ($surat->asal_is_internal && $surat->relationLoaded('suratKeluar')) {
                // If canonical document recipients exist, prioritize them
                if ($surat->suratKeluar?->relationLoaded('documentRecipients') && $surat->suratKeluar->documentRecipients->isNotEmpty()) {
                    $tujuanLabels = $surat->suratKeluar->documentRecipients
                        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                        ->sortBy('sequence')
                        ->map(static function ($recipient): string {
                            if ($recipient->relationLoaded('assignment') && $recipient->assignment) {
                                return trim((string) $recipient->assignment->displayJabatanLabel());
                            }
                            $display = trim((string) ($recipient->display_label ?: $recipient->manual_label));
                            if ($display !== '' && str_contains($display, ' - ')) {
                                return trim(explode(' - ', $display)[0]);
                            }

                            return $display;
                        })
                        ->filter()
                        ->values();
                }

                if ($tujuanLabels->isEmpty() && $surat->suratKeluar?->relationLoaded('penerima')) {
                    $tujuanLabels = $surat->suratKeluar->penerima
                        ->sortBy('id')
                        ->map(static function ($penerima): string {
                            // Priority 1: Direct assignment
                            if ($penerima->relationLoaded('assignment') && $penerima->assignment) {
                                return trim((string) $penerima->assignment->displayJabatanLabel());
                            }
                            // Priority 2: Snapshot jabatan
                            if (filled($penerima->jabatan_snapshot)) {
                                return trim((string) $penerima->jabatan_snapshot);
                            }
                            // Priority 3: Employee's current assignment
                            if ($penerima->karyawan?->currentAssignment) {
                                return trim((string) $penerima->karyawan->currentAssignment->displayJabatanLabel());
                            }
                            // Priority 4: Employee's default job
                            if ($penerima->karyawan?->jabatan?->nama_jabatan) {
                                return trim((string) $penerima->karyawan->jabatan->nama_jabatan);
                            }
                            // Priority 5: Display label (strip personal name if formatted as 'Jabatan - Nama')
                            $display = trim((string) ($penerima->display_label ?: ($penerima->manual_label ?: $penerima->nama_penerima)));
                            if ($display !== '' && str_contains($display, ' - ')) {
                                return trim(explode(' - ', $display)[0]);
                            }

                            return $display;
                        })
                        ->filter()
                        ->values();
                }
            }

            if ($tujuanLabels->isEmpty()) {
                $tujuanJabatan = trim((string) (
                    $surat->tujuan?->currentAssignment?->displayJabatanLabel()
                    ?: ($surat->tujuan?->jabatan?->nama_jabatan
                        ?: ($surat->tujuan_jabatan_snapshot
                            ?: $surat->tujuan?->jabatan?->alias_jabatan))
                ));

                if ($tujuanJabatan === '') {
                    $legacyLabel = trim((string) ($surat->tujuan_display_label ?: ($surat->tujuan?->nama_karyawan ?: '')));
                    if ($legacyLabel !== '' && str_contains($legacyLabel, ' - ')) {
                        $tujuanJabatan = trim(explode(' - ', $legacyLabel)[0]);
                    } else {
                        $tujuanJabatan = $legacyLabel;
                    }
                }

                $tujuanLabels = collect([$tujuanJabatan])->filter()->values();
            }

            $tujuanLengkap = $tujuanLabels->isNotEmpty() ? $tujuanLabels->implode(' - ') : '-';
            $tujuanPreviewLabels = $tujuanLabels->take(3);
            $tujuanSisaCount = max($tujuanLabels->count() - $tujuanPreviewLabels->count(), 0);

            if ($surat->asal_is_internal) {
                $pengirimLengkap = trim((string) ($surat->pengirim_display_label ?? ''));
                if ($pengirimLengkap === '') {
                    $pengirimLengkap = trim((string) (
                        $surat->pengirim
                        ?: $surat->suratKeluar?->pembuat?->nama_karyawan
                        ?: $surat->suratTugas?->pembuat?->nama_karyawan
                        ?: ''
                    ));
                }
            } else {
                $pengirimLengkap = trim((string) ($surat->pengirim ?? ''));
            }

            if ($pengirimLengkap === '') {
                $pengirimLengkap = '-';
            }

            $statusLihatLabel = $tujuanSudahDilihat ? 'Sudah dilihat' : 'Belum dilihat';
            $statusLihatTooltip = $tujuanSudahDilihat ? 'Sudah Dibaca' : 'Belum Dibaca';
            $sortPriority = (! $tujuanSudahDilihat && ! $tujuanSudahMembuatDisposisi) ? 1 : 2;

            // 1. Date cell
            $dateHtml = '-';
            if ($surat->tanggal_diterima) {
                $dateHtml = '<span class="surat-masuk-date-stack"><span>'
                    .e($surat->tanggal_diterima->format('d-m-'))
                    .'</span><span>'
                    .e($surat->tanggal_diterima->format('Y'))
                    .'</span></span>';
            }

            // 2. Agenda cell
            $agendaVal = e($surat->nomor_agenda ?? '-');
            $agendaHtml = '<div class="surat-masuk-text-clamp-2" title="'.$agendaVal.'">'.$agendaVal.'</div>';

            // 3. Number cell
            $numberVal = e($surat->nomor_surat ?? '-');
            $numberHtml = '<div class="surat-masuk-text-clamp-2" title="'.$numberVal.'">'.$numberVal.'</div>';
            if ($isCancelled) {
                $numberHtml .= '<span class="badge badge-danger mt-1">DIBATALKAN</span>';
            }

            // 4. Subject cell
            $subjectVal = e($surat->perihal ?? '-');
            $subjectHtml = '<div class="surat-masuk-text-clamp-3">'.$subjectVal.'</div>';

            // 5. Sender cell
            $senderVal = e($pengirimLengkap);
            $senderHtml = '<div class="surat-masuk-text-wrap" title="'.$senderVal.'">'.$senderVal.'</div>';

            // 6. Target cell
            $targetRoleHtml = '-';
            if ($tujuanPreviewLabels->isNotEmpty()) {
                if ($tujuanLabels->count() > 1) {
                    $listItems = $tujuanPreviewLabels->map(fn ($label) => '<li>'.e($label).'</li>')->implode('');
                    $targetRoleHtml = '<ol class="surat-masuk-target-list pl-3 mb-0">'.$listItems.'</ol>';
                } else {
                    $targetRoleHtml = e($tujuanPreviewLabels->first());
                }

                if ($tujuanSisaCount > 0) {
                    $targetRoleHtml .= '<span class="surat-masuk-target-more mt-1 d-block">+'.$tujuanSisaCount.' lainnya</span>';
                }
            }
            $statusClass = $tujuanSudahDilihat ? 'is-seen' : 'is-unseen';
            $targetHtml = '<div class="surat-masuk-target" title="'.e($tujuanLengkap).'">'
                .'<div class="surat-masuk-target-role surat-masuk-text-clamp-3">'.$targetRoleHtml.'</div>'
                .'<div class="surat-masuk-target-status"><span class="surat-status-text '.$statusClass.'">'.$statusLihatLabel.'</span></div>'
                .'</div>';

            // 7. Action cell
            $detailBtn = '';
            if ($canOpenDetail) {
                $btnClass = $tujuanSudahDilihat ? 'btn-success' : 'btn-danger';
                $detailBtn = '<a href="'.route('surat.masuk.show', $surat->id_surat_masuk).'" class="btn btn-sm '.$btnClass.'" title="'.$statusLihatTooltip.'" aria-label="'.$statusLihatTooltip.'"><i class="fas fa-eye"></i></a>';
            } else {
                $detailBtn = '<button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Detail surat masuk tidak tersedia" aria-label="Detail surat masuk tidak tersedia"><i class="fas fa-eye"></i></button>';
            }

            $dispBtn = '';
            if ($isCancelled) {
                $dispBtn = '<button type="button" class="btn btn-sm btn-outline-danger" disabled title="Dokumen telah dibatalkan" aria-label="Dokumen telah dibatalkan"><i class="fas fa-ban"></i></button>';
            } elseif ($tujuanSudahMembuatDisposisi) {
                $dispBtn = '<a href="'.route('surat.masuk.show', $surat->id_surat_masuk).'" class="btn btn-sm btn-success" title="Riwayat disposisi" aria-label="Riwayat disposisi"><i class="fas fa-share-square"></i></a>';
            } elseif ($canCreateDisposisi) {
                $dispUrl = route('surat.disposisi.masuk.create', ['suratMasuk' => $surat->id_surat_masuk, 'return_url' => route('surat.masuk')]);
                $dispBtn = '<a href="'.$dispUrl.'" class="btn btn-sm btn-danger" title="Buat disposisi" aria-label="Buat disposisi"><i class="fas fa-share-square"></i></a>';
            } elseif ($isMonitoredRecipient) {
                $dispBtn = '<a href="'.route('surat.masuk.show', $surat->id_surat_masuk).'" class="btn btn-sm btn-danger" title="Lihat status disposisi atasan (read only)" aria-label="Lihat status disposisi atasan (read only)"><i class="fas fa-share-square"></i></a>';
            } else {
                $dispBtn = '<button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Disposisi tidak tersedia" aria-label="Disposisi tidak tersedia"><i class="fas fa-share-square"></i></button>';
            }

            $downloadBtn = '<a href="'.route('surat.masuk.download.pdf', $surat->id_surat_masuk).'" class="btn btn-sm btn-outline-primary" title="Unduh surat atau ZIP lampiran" aria-label="Unduh surat atau ZIP lampiran"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="surat-action-group justify-content-center">'
                .$detailBtn.' '.$dispBtn.' '.$downloadBtn
                .'</div>';

            $dateRaw = $surat->tanggal_diterima ? $surat->tanggal_diterima->format('Y-m-d') : '';

            return [
                'priority' => $sortPriority,
                'date' => $dateHtml,
                'date_raw' => $dateRaw,
                'date_order' => $dateRaw,
                'agenda' => $agendaHtml,
                'number' => $numberHtml,
                'subject' => $subjectHtml,
                'sender' => $senderHtml,
                'target' => $targetHtml,
                'action' => $actionHtml,
                'read_status' => $tujuanSudahDilihat ? 'read' : 'unread',
                'disposition_status' => $tujuanSudahMembuatDisposisi ? 'done' : 'undone',
                'DT_RowAttr' => [
                    'data-read-status' => $tujuanSudahDilihat ? 'read' : 'unread',
                    'data-disposition-status' => $tujuanSudahMembuatDisposisi ? 'done' : 'undone',
                    'data-date' => $dateRaw,
                ],
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ];
    }

    public function exportMasukExcel()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');

        $suratMasuk = $this->incomingSuratMasukForCurrentUser($user);
        $rows = $suratMasuk->map(function ($surat): array {
            $tujuanJabatan = trim((string) (
                $surat->tujuan_display_label
                ?: ($surat->tujuan?->currentAssignment?->displayJabatanLabel()
                    ?: (data_get($surat->tujuan?->jabatan, 'alias_jabatan')
                        ?: (data_get($surat->tujuan?->jabatan, 'nama_jabatan')
                            ?: '-')))
            ));

            $pengirim = trim((string) (
                $surat->pengirim_display_label
                ?: ($surat->asal_is_internal && $surat->pengirim && str_contains($surat->pengirim, ' - ')
                    ? trim(explode(' - ', $surat->pengirim)[0])
                    : ($surat->pengirim ?? '-'))
            ));

            return [
                $surat->tanggal_diterima ? Carbon::parse($surat->tanggal_diterima)->format('d/m/Y') : '-',
                $surat->nomor_agenda ?? '-',
                $surat->tanggal_surat ? Carbon::parse($surat->tanggal_surat)->format('d/m/Y') : '-',
                $surat->nomor_surat ?? '-',
                $pengirim !== '' ? $pengirim : '-',
                $surat->perihal ?? '-',
                $tujuanJabatan !== '' ? $tujuanJabatan : '-',
            ];
        })->all();

        return Excel::download(
            new ArrayExport($rows, ['Tanggal Terima', 'Nomor Agenda', 'Tanggal Surat', 'Nomor Surat', 'Pengirim', 'Perihal', 'Tujuan']),
            'surat_masuk_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    public function exportMasukPdf(): \Symfony\Component\HttpFoundation\Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');

        $suratMasuk = $this->incomingSuratMasukForCurrentUser($user);

        $pdf = Pdf::loadView('surat.masuk.export-pdf', compact('suratMasuk'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('surat_masuk.pdf');
    }

    public function downloadMasukPdf(SuratMasuk $suratMasuk): \Symfony\Component\HttpFoundation\Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $surat = $this->incomingSuratMasukForCurrentUser($user)
            ->first(fn (SuratMasuk $item): bool => (int) $item->id_surat_masuk === (int) $suratMasuk->id_surat_masuk);

        abort_unless($surat, 404);

        return $this->downloadStoredSuratMasukFiles($surat);
    }

    public function downloadLampiranZip(SuratMasuk $suratMasuk): \Symfony\Component\HttpFoundation\Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        abort_unless($this->canViewSuratMasuk($suratMasuk, $user) || $this->canViewTembusanSuratMasuk($suratMasuk, $user), 403);

        $totalRegisteredCount = $suratMasuk->lampiranFile()->count();
        if ($suratMasuk->surat_keluar_id) {
            $totalRegisteredCount += (int) ($suratMasuk->suratKeluar?->lampiranFile()->count() ?? 0);
        }

        if ($totalRegisteredCount <= 3) {
            abort(404, 'Jumlah lampiran kurang dari atau sama dengan 3 file.');
        }

        $files = $suratMasuk->lampiranFile()
            ->orderBy('id')
            ->get()
            ->map(function (SuratMasukLampiran $lampiran): ?array {
                $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);

                if ($absolutePath === null || ! is_file($absolutePath)) {
                    return null;
                }

                return [
                    'absolute_path' => $absolutePath,
                    'archive_name' => trim((string) ($lampiran->nama_file ?: basename($absolutePath))) !== ''
                        ? trim((string) ($lampiran->nama_file ?: basename($absolutePath)))
                        : basename($absolutePath),
                ];
            })
            ->filter()
            ->values()
            ->all();

        if ($suratMasuk->surat_keluar_id) {
            $suratKeluar = $suratMasuk->relationLoaded('suratKeluar')
                ? $suratMasuk->suratKeluar
                : $suratMasuk->suratKeluar()->with('lampiranFile')->first();

            if ($suratKeluar) {
                foreach ($suratKeluar->lampiranFile as $lampiran) {
                    $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);

                    if ($absolutePath === null || ! is_file($absolutePath)) {
                        continue;
                    }

                    $name = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file))) ?: basename((string) $lampiran->path_file);

                    $files[] = [
                        'absolute_path' => $absolutePath,
                        'archive_name' => 'surat-keluar-'.$name,
                    ];
                }
            }
        }

        if ($files === []) {
            return redirect()
                ->back(fallback: route('surat.masuk.show', $suratMasuk->id_surat_masuk))
                ->with('warning', 'File fisik asli dokumen lampiran ini berada di repositori server produksi.');
        }

        $zipPath = tempnam(storage_path('app'), 'surat-lampiran-');
        if ($zipPath === false) {
            abort(500, 'File ZIP sementara tidak dapat dibuat.');
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'File ZIP tidak dapat dibuat.');
        }

        foreach ($files as $file) {
            $zip->addFile($file['absolute_path'], $file['archive_name']);
        }

        $zip->close();

        return response()->download($zipPath, 'lampiran-surat-masuk-'.(int) $suratMasuk->id_surat_masuk.'.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function downloadKeluarLampiranZip(int $id): \Symfony\Component\HttpFoundation\Response
    {
        $surat = \App\Models\SuratKeluar::query()->findOrFail($id);

        /** @var Karyawan $user */
        $user = Auth::user();
        abort_unless($this->canViewSuratKeluarDetail($surat, $user) || $this->canViewTembusanKeluar($surat, $user), 403);

        $totalRegisteredCount = $surat->lampiranFile()->count();
        if ($totalRegisteredCount <= 3) {
            abort(404, 'Jumlah lampiran kurang dari atau sama dengan 3 file.');
        }

        $files = $surat->lampiranFile()
            ->orderBy('id')
            ->get()
            ->map(function (\App\Models\SuratKeluarLampiran $lampiran): ?array {
                $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);

                if ($absolutePath === null || ! is_file($absolutePath)) {
                    return null;
                }

                $archiveName = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file))) ?: basename((string) $lampiran->path_file);

                return [
                    'absolute_path' => $absolutePath,
                    'archive_name' => $archiveName,
                ];
            })
            ->filter()
            ->values()
            ->all();

        if ($files === []) {
            return redirect()
                ->back(fallback: route('surat.keluar.show', $surat->id_surat_keluar))
                ->with('warning', 'File fisik asli dokumen lampiran ini berada di repositori server produksi.');
        }

        $zipPath = tempnam(storage_path('app'), 'surat-keluar-lampiran-');
        if ($zipPath === false) {
            abort(500, 'File ZIP sementara tidak dapat dibuat.');
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'File ZIP tidak dapat dibuat.');
        }

        foreach ($files as $file) {
            $zip->addFile($file['absolute_path'], $file['archive_name']);
        }

        $zip->close();

        return response()->download($zipPath, 'lampiran-surat-keluar-'.(int) $surat->id_surat_keluar.'.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function masukCc(): View|Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        $suratMasukCcQuery = SuratMasuk::query()
            ->with([
                'tujuan.jabatan',
                'diinputOleh.jabatan',
            ])
            ->whereHas('ccSuratMasuk', function ($query) use ($activeAssignmentIds): void {
                $query->whereIn('assignment_id', $activeAssignmentIds);
            })
            ->orderByDesc('tanggal_diterima');

        $suratMasukCc = $suratMasukCcQuery
            ->get()
            ->map(function (SuratMasuk $surat) use ($user) {
                $this->decorateSuratMasukReadContext($surat);

                $surat->setAttribute('can_open_detail', $this->canViewSuratMasuk($surat, $user));

                return $surat;
            })
            ->values();

        return response()
            ->view('surat.masuk.cc.index', compact('suratMasukCc'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function showMasuk(SuratMasuk $suratMasuk): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $this->decorateSuratMasukReadContext($suratMasuk);

        $relationsToLoad = [
            'tujuan.jabatan',
            'tujuan.currentAssignment.jabatan',
            'tujuan.currentAssignment.assignmentType',
            'suratTugas.pembuat.jabatan',
            'suratTugas.pembuat.currentAssignment.jabatan',
            'suratTugas.penandatangan.jabatan',
            'suratTugas.penandatangan.currentAssignment.jabatan',
            'suratTugas.penandatangan.currentAssignment.assignmentType',
            'suratTugas.penandatanganAssignment.assignmentType',
            'suratTugas.penandatanganAssignment.jabatan',
            'suratTugas.pemeriksa.jabatan',
            'suratTugas.pemeriksa.currentAssignment.jabatan',
            'suratTugas.pemeriksaAssignment.assignmentType',
            'suratTugas.pemeriksaAssignment.jabatan',
            'suratTugas.pemeriksaRelasi.karyawan.jabatan',
            'suratTugas.pemeriksaRelasi.karyawan.currentAssignment.jabatan',
            'suratTugas.pemeriksaRelasi.assignment.assignmentType',
            'suratTugas.pemeriksaRelasi.assignment.jabatan',
            'suratTugas.personil.assignment.assignmentType',
            'suratTugas.personil.assignment.jabatan',
            'suratTugas.personil.karyawan.jabatan',
            'suratTugas.personil.karyawan.currentAssignment.jabatan',
            'suratTugas.personil.karyawan.currentAssignment.assignmentType',
            'suratKeluar.pembuat.jabatan',
            'suratKeluar.pembuat.currentAssignment.jabatan',
            'suratKeluar.penerima.karyawan.jabatan',
            'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
            'suratKeluar.penerima.karyawan.currentAssignment.assignmentType',
            'suratKeluar.penerima.assignment.assignmentType',
            'suratKeluar.penerima.assignment.jabatan',
            'suratKeluar.tembusanSuratKeluar.assignment.assignmentType',
            'suratKeluar.tembusanSuratKeluar.assignment.jabatan',
            'suratKeluar.tembusanSuratKeluar.assignment.karyawan',
            'suratKeluar.tembusanSuratKeluar.karyawan.jabatan',
            'suratKeluar.tembusanSuratKeluar.karyawan.currentAssignment.jabatan',
            'suratKeluar.pemeriksaRelasi.karyawan.jabatan',
            'suratKeluar.pemeriksaRelasi.karyawan.currentAssignment.jabatan',
            'suratKeluar.pemeriksaRelasi.assignment.assignmentType',
            'suratKeluar.pemeriksaRelasi.assignment.jabatan',
            'suratKeluar.pemeriksaRelasi.assignment.karyawan',
            'suratKeluar.penandatangan.jabatan',
            'suratKeluar.penandatangan.currentAssignment.jabatan',
            'suratKeluar.penandatangan.currentAssignment.assignmentType',
            'suratKeluar.catatan.karyawan.jabatan',
            'suratKeluar.catatan.karyawan.currentAssignment.jabatan',
            'suratKeluar.tembusanKaryawan.jabatan',
            'suratKeluar.lampiranFile',
            'lampiranFile',
            'tembusanSuratMasuk.karyawan.jabatan',
            'tembusanSuratMasuk.karyawan.currentAssignment.jabatan',
            'tembusanSuratMasuk.assignment.jabatan',
            'tembusanSuratMasuk.assignment.assignmentType',
        ];

        if (Schema::hasTable('tb_surat_masuk_cc')) {
            $relationsToLoad[] = 'ccSuratMasuk.karyawan.jabatan';
            $relationsToLoad[] = 'ccSuratMasuk.karyawan.currentAssignment.jabatan';
            $relationsToLoad[] = 'ccSuratMasuk.karyawan.currentAssignment.assignmentType';
            $relationsToLoad[] = 'ccSuratMasuk.assignment.jabatan';
            $relationsToLoad[] = 'ccSuratMasuk.assignment.assignmentType';
        }

        if (Schema::hasTable('tb_disposisi_suratmasuk')) {
            $relationsToLoad['disposisiSuratMasuk'] = function ($query): void {
                $query->with([
                    'pembuat.jabatan',
                    'detail.kepada.jabatan',
                    'detail.perintah',
                    'detail.disposisiSuratMasuk.pembuat.jabatan',
                ])->orderByDesc('created_at');
            };
        }

        $suratMasuk->load($relationsToLoad);
        $documentPresentation = (new SuratDocumentPresenter)->forSuratMasuk($suratMasuk);
        $historyDetails = app(DisposisiHistoryService::class)->forSuratMasuk($suratMasuk);

        if (! $this->canViewSuratMasuk($suratMasuk, $user)) {
            return $this->redirectBackWithWarning('surat.masuk', 'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.');
        }

        $this->markAsViewedByTujuan($suratMasuk, $user);
        $this->markAsViewedByCcAdmin($suratMasuk, $user);

        $canCreateDisposisiSurat = $this->canCreateDisposisiSurat($suratMasuk, $user);
        $isSekretarisPendampingView = $this->isSekretarisPendampingSuratMasuk($suratMasuk, $user);

        $hasActiveDisposisiSurat = $canCreateDisposisiSurat
            ? $this->hasActiveDisposisiSurat($suratMasuk, $user)
            : false;

        return view('surat.masuk.show', compact(
            'suratMasuk',
            'canCreateDisposisiSurat',
            'hasActiveDisposisiSurat',
            'isSekretarisPendampingView',
            'documentPresentation',
            'historyDetails',
        ));
    }

    public function previewLampiranMasuk(SuratMasuk $suratMasuk, SuratMasukLampiran $lampiran)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        abort_unless($this->canPreviewSuratMasukLampiran($suratMasuk, $user), 403);
        abort_unless((int) $lampiran->surat_masuk_id === (int) $suratMasuk->id_surat_masuk, 404);

        $filename = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file)));
        if ($filename === '') {
            $filename = 'lampiran-surat-masuk';
        }

        $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);
        $fileExists = $absolutePath !== null && is_file($absolutePath);

        if (! $fileExists) {
            if (request()->boolean('download')) {
                return redirect()->back(fallback: route('surat.masuk.show', $suratMasuk->id_surat_masuk))->with('warning', 'File fisik asli dokumen ini berada di repositori server produksi.');
            }

            $suratId = $suratMasuk->id_surat_masuk;
            $downloadUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?download=1';
            $fileBytesUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?raw=1';
            $backUrl = (request('source') === 'tembusan')
                ? route('surat.tembusan.masuk.show', $suratId)
                : route('surat.masuk.show', $suratId);
            $fileSizeFormatted = $lampiran->ukuran_file && $lampiran->ukuran_file > 0
                ? number_format($lampiran->ukuran_file / 1024, 1).' KB'
                : '-';

            return view('surat.masuk.preview-lampiran', [
                'suratId' => $suratId,
                'filename' => $filename,
                'downloadUrl' => $downloadUrl,
                'fileBytesUrl' => $fileBytesUrl,
                'isPdf' => str_ends_with(strtolower($filename), '.pdf'),
                'isImage' => in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'backUrl' => $backUrl,
                'fileExists' => false,
                'relativePath' => $lampiran->path_file,
                'fileSizeFormatted' => $fileSizeFormatted,
            ]);
        }

        if (request()->boolean('download')) {
            $dir = dirname($absolutePath);
            $filenameWithoutExt = pathinfo($absolutePath, PATHINFO_FILENAME);
            $pdfFilename = $filenameWithoutExt.'.pdf';
            $absolutePdfPath = $dir.DIRECTORY_SEPARATOR.$pdfFilename;

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

            if (in_array($ext, $officeExts, true) && file_exists($absolutePdfPath)) {
                return response()->download($absolutePdfPath, $pdfFilename);
            }

            return response()->download($absolutePath, $filename);
        }

        if (request()->boolean('raw')) {
            $dir = dirname($absolutePath);
            $filenameWithoutExt = pathinfo($absolutePath, PATHINFO_FILENAME);
            $pdfFilename = $filenameWithoutExt.'.pdf';
            $absolutePdfPath = $dir.DIRECTORY_SEPARATOR.$pdfFilename;

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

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
        $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

        if (in_array($ext, $officeExts, true)) {
            $dir = dirname($absolutePath);
            $filenameWithoutExt = pathinfo($absolutePath, PATHINFO_FILENAME);
            $pdfFilename = $filenameWithoutExt.'.pdf';
            $absolutePdfPath = $dir.DIRECTORY_SEPARATOR.$pdfFilename;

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

            $suratId = $suratMasuk->id_surat_masuk;
            if (file_exists($absolutePdfPath) && filesize($absolutePdfPath) > 0) {
                $isPdf = true;
                $isImage = false;
                $fileBytesUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?raw=1';
            } else {
                $isPdf = false;
                $isImage = false;
                $fileBytesUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?download=1';
            }

            $downloadUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?download=1';

            $backUrl = (request('source') === 'tembusan')
                ? route('surat.tembusan.masuk.show', $suratId)
                : route('surat.masuk.show', $suratId);

            return view('surat.masuk.preview-lampiran', compact(
                'suratId',
                'filename',
                'downloadUrl',
                'fileBytesUrl',
                'isPdf',
                'isImage',
                'backUrl'
            ));
        }

        $suratId = $suratMasuk->id_surat_masuk;
        $isPdf = in_array($ext, ['pdf'], true);
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
        $fileBytesUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?raw=1';
        $downloadUrl = route('surat.masuk.lampiran.preview', [$suratId, $lampiran->id], false).'?download=1';
        $backUrl = (request('source') === 'tembusan')
            ? route('surat.tembusan.masuk.show', $suratId)
            : route('surat.masuk.show', $suratId);

        return view('surat.masuk.preview-lampiran', compact(
            'suratId',
            'filename',
            'downloadUrl',
            'fileBytesUrl',
            'isPdf',
            'isImage',
            'backUrl'
        ));
    }

    public function previewLampiranSuratKeluar(SuratMasuk $suratMasuk, int $lampiranId)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        abort_unless($this->canPreviewSuratMasukLampiran($suratMasuk, $user), 403);

        // Pastikan surat masuk ini berasal dari surat keluar
        abort_unless($suratMasuk->surat_keluar_id !== null, 403);

        $lampiran = \App\Models\SuratKeluarLampiran::query()
            ->where('id', $lampiranId)
            ->where('surat_keluar_id', $suratMasuk->surat_keluar_id)
            ->firstOrFail();

        $filename = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file)));
        if ($filename === '') {
            $filename = 'lampiran-surat-keluar';
        }

        $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);
        $fileExists = $absolutePath !== null && is_file($absolutePath);

        if (! $fileExists) {
            if (request()->boolean('download')) {
                return redirect()->back(fallback: route('surat.masuk.show', $suratMasuk->id_surat_masuk))->with('warning', 'File fisik asli dokumen ini berada di repositori server produksi.');
            }

            $suratId = $suratMasuk->id_surat_masuk;
            $downloadUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?download=1';
            $fileBytesUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?raw=1';
            $backUrl = (request('source') === 'tembusan')
                ? route('surat.tembusan.masuk.show', $suratId)
                : route('surat.masuk.show', $suratId);
            $fileSizeFormatted = $lampiran->ukuran_file && $lampiran->ukuran_file > 0
                ? number_format($lampiran->ukuran_file / 1024, 1).' KB'
                : '-';

            return view('surat.masuk.preview-lampiran', [
                'suratId' => $suratId,
                'filename' => $filename,
                'downloadUrl' => $downloadUrl,
                'fileBytesUrl' => $fileBytesUrl,
                'isPdf' => str_ends_with(strtolower($filename), '.pdf'),
                'isImage' => in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'backUrl' => $backUrl,
                'fileExists' => false,
                'relativePath' => $lampiran->path_file,
                'fileSizeFormatted' => $fileSizeFormatted,
            ]);
        }

        if (request()->boolean('download')) {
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
            $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

            if (in_array($ext, $officeExts, true) && file_exists($absolutePdfPath)) {
                return response()->download($absolutePdfPath, $pdfFilename);
            }

            return response()->download($absolutePath, $filename);
        }

        if (request()->boolean('raw')) {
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
            $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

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
        $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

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

            $suratId = $suratMasuk->id_surat_masuk;
            if (file_exists($absolutePdfPath) && filesize($absolutePdfPath) > 0) {
                $isPdf = true;
                $isImage = false;
                $fileBytesUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?raw=1';
            } else {
                $isPdf = false;
                $isImage = false;
                $fileBytesUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?download=1';
            }

            $downloadUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?download=1';

            $backUrl = (request('source') === 'tembusan')
                ? route('surat.tembusan.masuk.show', $suratId)
                : route('surat.masuk.show', $suratId);

            return view('surat.masuk.preview-lampiran', compact(
                'suratId',
                'filename',
                'downloadUrl',
                'fileBytesUrl',
                'isPdf',
                'isImage',
                'backUrl'
            ));
        }

        $suratId = $suratMasuk->id_surat_masuk;
        $isPdf = in_array($ext, ['pdf'], true);
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
        $fileBytesUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?raw=1';
        $downloadUrl = route('surat.masuk.lampiran.sk.preview', [$suratId, $lampiranId], false).'?download=1';
        $backUrl = (request('source') === 'tembusan')
            ? route('surat.tembusan.masuk.show', $suratId)
            : route('surat.masuk.show', $suratId);

        return view('surat.masuk.preview-lampiran', compact(
            'suratId',
            'filename',
            'downloadUrl',
            'fileBytesUrl',
            'isPdf',
            'isImage',
            'backUrl'
        ));
    }

    private function incomingSuratMasukForCurrentUser(Karyawan $user): Collection
    {
        $hasCcTable = Schema::hasTable('tb_surat_masuk_cc');
        $hasViewTrackingColumn = Schema::hasColumn('tb_surat_masuk', 'dilihat_tujuan_at');
        $hasDisposisiSuratMasukTable = Schema::hasTable('tb_disposisi_suratmasuk');
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);

        $suratMasukQuery = SuratMasuk::query()
            ->with([
                'tujuan.jabatan',
                'tujuan.currentAssignment.jabatan',
                'tujuan.currentAssignment.assignmentType',
                'diinputOleh.jabatan',
                'suratKeluar.penandatangan.jabatan',
                'suratKeluar.penandatangan.currentAssignment.jabatan',
                'suratKeluar.penandatangan.currentAssignment.assignmentType',
                'suratKeluar.pembuat.jabatan',
                'suratKeluar.pembuat.currentAssignment.jabatan',
                'suratKeluar.penerima.karyawan.jabatan',
                'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
                'suratKeluar.penerima.karyawan.currentAssignment.assignmentType',
                'suratKeluar.penerima.assignment.jabatan',
                'suratKeluar.penerima.assignment.assignmentType',
                'suratTugas.penandatangan.jabatan',
                'suratTugas.penandatangan.currentAssignment.jabatan',
                'suratTugas.penandatanganAssignment.jabatan',
                'suratTugas.pembuat.jabatan',
                'suratTugas.pembuat.currentAssignment.jabatan',
            ])
            ->orderByDesc('tanggal_diterima')
            ->orderByDesc('created_at');

        if ($hasDisposisiSuratMasukTable) {
            $suratMasukQuery->with([
                'disposisiSuratMasuk' => function ($query): void {
                    $query->select([
                        'id_disposisi_suratmasuk',
                        'surat_masuk_id',
                        'assignment_id',
                        'workflow_context',
                        'status',
                    ])
                        ->where('status', 'aktif');
                },
            ]);
        }

        if (! $this->isSuperAdmin($user)) {
            $inboxIds = $this->documentInboxOriginIds(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                $assignmentAccessIds
            );

            $superiorUserIds = $user->isCurrentAssignmentSekretaris()
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedUserIds = array_values(array_unique(array_merge([(int) $user->id_karyawan], $superiorUserIds)));

            $suratMasukQuery->where(function ($q) use ($inboxIds, $assignmentAccessIds, $allowedUserIds, $user, $hasCcTable): void {
                // Direct recipient: if tujuan_id is set, it MUST belong to allowedUserIds, or covered by actionable inbox
                $q->where(function ($recipientQ) use ($allowedUserIds, $assignmentAccessIds, $inboxIds): void {
                    $recipientQ->where(function ($direct) use ($allowedUserIds, $assignmentAccessIds): void {
                        $direct->whereIn('tb_surat_masuk.tujuan_id', $allowedUserIds);
                        if (! empty($assignmentAccessIds)) {
                            $direct->where(function ($sub) use ($assignmentAccessIds): void {
                                $sub->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds)
                                    ->orWhereNull('tb_surat_masuk.tujuan_assignment_id');
                            });
                        }
                    });

                    if (! empty($inboxIds)) {
                        $recipientQ->orWhereIn('tb_surat_masuk.id_surat_masuk', $inboxIds);
                    }
                });

                // Unassigned / non-personal letters (tujuan_id IS NULL) matching user's assignment
                if (! empty($assignmentAccessIds)) {
                    $q->orWhere(function ($assignOnlyQ) use ($assignmentAccessIds): void {
                        $assignOnlyQ->whereNull('tb_surat_masuk.tujuan_id')
                            ->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                    });
                }

                if ($hasCcTable) {
                    $q->orWhereExists(function ($sub) use ($user, $assignmentAccessIds): void {
                        $sub->selectRaw('1')
                            ->from('tb_surat_masuk_cc')
                            ->whereColumn('tb_surat_masuk_cc.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                            ->where(function ($cc) use ($user, $assignmentAccessIds): void {
                                $cc->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                if (! empty($assignmentAccessIds)) {
                                    $cc->orWhere(function ($acc) use ($assignmentAccessIds, $user): void {
                                        $acc->whereIn('tb_surat_masuk_cc.assignment_id', $assignmentAccessIds)
                                            ->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                    });
                                }
                            });
                    });
                }

                if (! empty($assignmentAccessIds) && Schema::hasColumn('tb_surat_masuk', 'is_broadcast')) {
                    $q->orWhere(function ($broadcastQ): void {
                        $broadcastQ->where('is_broadcast', 1)
                            ->where(function ($subB): void {
                                $subB->where('tujuan_display_label', \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
                                    ->orWhere('tujuan_display_label', 'LIKE', '%'.\App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES.'%');
                            });
                    });
                }
            });
        }

        return $suratMasukQuery
            ->distinct()
            ->get()
            ->map(function (SuratMasuk $surat) use ($user, $hasViewTrackingColumn, $hasCcTable) {
                $this->decorateSuratMasukReadContext($surat);

                // Superadmin already has unrestricted access; avoid one or more
                // inbox/assignment queries per row when loading the full archive.
                if ($this->isSuperAdmin($user)) {
                    $tujuanSudahDilihat = $hasViewTrackingColumn && $surat->dilihat_tujuan_at !== null;
                    $tujuanSudahMembuatDisposisi = $surat->relationLoaded('disposisiSuratMasuk')
                        && $surat->disposisiSuratMasuk->contains(
                            fn (DisposisiSuratMasuk $disposisiSurat): bool => (string) ($disposisiSurat->workflow_context ?? '') === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK
                                && (string) ($disposisiSurat->status ?? '') === 'aktif'
                        );

                    $surat->setAttribute('is_cc_admin', false);
                    $surat->setAttribute('can_open_detail', true);
                    $surat->setAttribute('is_sekretaris_pendamping', false);
                    $surat->setAttribute('tujuan_sudah_dilihat', $tujuanSudahDilihat);
                    $surat->setAttribute('tujuan_sudah_membuat_disposisi', $tujuanSudahMembuatDisposisi);
                    $surat->setAttribute('can_create_disposisi_surat', true);

                    return $surat;
                }

                $effectiveRecipientAssignmentIds = $this->effectiveSuratMasukRecipientAssignmentIds($surat, $user);
                $isDirectRecipient = $this->hasDocumentInboxAccess(
                    DocumentInbox::TYPE_SURAT_MASUK,
                    DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                    (int) $surat->id_surat_masuk,
                    $this->activeAssignmentIds($user)
                ) || (int) ($surat->tujuan_id ?? 0) === (int) $user->id_karyawan
                  || in_array((int) ($surat->tujuan_assignment_id ?? 0), $this->activeAssignmentIds($user), true);
                $isMonitoredRecipient = ! $isDirectRecipient
                    && $user->isCurrentAssignmentSekretaris()
                    && $this->hasDocumentInboxAccess(
                        DocumentInbox::TYPE_SURAT_MASUK,
                        DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                        (int) $surat->id_surat_masuk,
                        $effectiveRecipientAssignmentIds
                    );
                $isCcAdmin = $hasCcTable && $this->isCcAdminForSuratMasuk($surat, $user);
                $inboxReadStatus = $this->documentInboxReadStatus(
                    DocumentInbox::TYPE_SURAT_MASUK,
                    DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                    (int) $surat->id_surat_masuk,
                    $effectiveRecipientAssignmentIds
                );
                $tujuanSudahDilihat = $inboxReadStatus
                    ?? ($isDirectRecipient && $hasViewTrackingColumn && $surat->dilihat_tujuan_at !== null);
                $tujuanSudahMembuatDisposisi = $surat->relationLoaded('disposisiSuratMasuk')
                    && $surat->disposisiSuratMasuk->contains(
                        fn (DisposisiSuratMasuk $disposisiSurat): bool => (string) ($disposisiSurat->workflow_context ?? '') === DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK
                            && in_array((int) ($disposisiSurat->assignment_id ?? 0), $effectiveRecipientAssignmentIds, true)
                    );

                $isBroadcast = (bool) ($surat->is_broadcast ?? false);

                $surat->setAttribute('is_cc_admin', $isCcAdmin);
                $surat->setAttribute('can_open_detail', $this->canViewSuratMasuk($surat, $user));
                $surat->setAttribute('is_sekretaris_pendamping', $isMonitoredRecipient);
                $surat->setAttribute('tujuan_sudah_dilihat', $tujuanSudahDilihat);
                $surat->setAttribute('tujuan_sudah_membuat_disposisi', $tujuanSudahMembuatDisposisi);
                $surat->setAttribute('can_create_disposisi_surat', ! $isBroadcast && ($isDirectRecipient || $this->isSuperAdmin($user)));

                return $surat;
            })
            ->map(function (SuratMasuk $surat) {
                /*
                SIPADI LOCK

                Surat Masuk diprioritaskan:

                1. Belum Dibaca
                2. Sudah Dibaca + Belum Disposisi
                3. Sudah Dibaca + Sudah Disposisi

                Dalam tiap grup:
                - terbaru tampil lebih dahulu

                Jangan mengembalikan sorting hanya berdasarkan tanggal
                tanpa mempertimbangkan status baca dan disposisi.

                Ref:
                Audit Prioritas Surat Masuk 2026-06
                */
                $isRead = (bool) ($surat->tujuan_sudah_dilihat ?? false);
                $hasDisposition = (bool) ($surat->tujuan_sudah_membuat_disposisi ?? false);

                $priorityGroup = (! $isRead && ! $hasDisposition) ? 1 : 2;

                $surat->setAttribute('priority_group', $priorityGroup);

                return $surat;
            })
            ->sort(function (SuratMasuk $left, SuratMasuk $right): int {
                $leftPriority = (int) ($left->priority_group ?? 999);
                $rightPriority = (int) ($right->priority_group ?? 999);

                if ($leftPriority !== $rightPriority) {
                    return $leftPriority <=> $rightPriority;
                }

                $leftTanggal = $left->tanggal_diterima?->getTimestamp() ?? 0;
                $rightTanggal = $right->tanggal_diterima?->getTimestamp() ?? 0;

                if ($leftTanggal !== $rightTanggal) {
                    return $rightTanggal <=> $leftTanggal;
                }

                $leftCreatedAt = $left->created_at?->getTimestamp() ?? 0;
                $rightCreatedAt = $right->created_at?->getTimestamp() ?? 0;

                if ($leftCreatedAt !== $rightCreatedAt) {
                    return $rightCreatedAt <=> $leftCreatedAt;
                }

                return (int) $right->id_surat_masuk <=> (int) $left->id_surat_masuk;
            })
            ->values();
    }

    /**
     * @return array<int, int>
     */
    private function activeAssignmentIds(Karyawan $user): array
    {
        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $ids[] = (int) $user->current_assignment_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Return all active and historical assignment IDs belonging to the user
     * (and their superior if secretary), ensuring alignment with both current
     * assignment and riwayat jabatan assignment.
     *
     * @return array<int, int>
     */
    private function allJabatanAssignmentIds(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());
        $superiorUserIds = $isSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $ids = JabatanAssignment::query()
            ->whereIn('karyawan_id', $allowedUserIds)
            ->pluck('id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $ids[] = (int) $user->current_assignment_id;
        }

        if ($isSekretaris) {
            $ids = array_merge($ids, $user->getAtasanAssignmentIdsForSekretaris());
        }

        return array_values(array_unique($ids));
    }

    private function activeJabatanIds(Karyawan $user): array
    {
        $assignmentIds = $this->allJabatanAssignmentIds($user);
        $jabatanIds = [];

        if (! empty($assignmentIds) && Schema::hasTable('tb_jabatan_assignment')) {
            $jabatanIds = JabatanAssignment::query()
                ->whereIn('id', $assignmentIds)
                ->pluck('jabatan_id')
                ->map(fn ($value): int => (int) $value)
                ->filter(fn (int $value): bool => $value > 0)
                ->all();
        }

        if (filled($user->id_jabatan)) {
            $jabatanIds[] = (int) $user->id_jabatan;
        }

        if (filled($user->jabatan_id)) {
            $jabatanIds[] = (int) $user->jabatan_id;
        }

        return array_values(array_unique($jabatanIds));
    }

    /**
     * Get Plh/Plt assignment IDs for the user's active definitive jabatan.
     * When a definitive official returns to duty, they inherit read access
     * to documents received by Plh/Plt for that exact same jabatan.
     *
     * @return array<int>
     */
    private function plhJabatanAssignmentIdsForUser(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());
        $superiorUserIds = $isSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $definitiveJabatanIds = JabatanAssignment::query()
            ->whereIn('karyawan_id', $allowedUserIds)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->where('assignment_type_id', 1) // Definitif
            ->pluck('jabatan_id')
            ->filter()
            ->unique()
            ->all();

        if (empty($definitiveJabatanIds)) {
            return [];
        }

        return JabatanAssignment::query()
            ->whereIn('jabatan_id', $definitiveJabatanIds)
            ->whereIn('assignment_type_id', [2, 3]) // Plh, Plt
            ->pluck('id')
            ->map(fn ($val): int => (int) $val)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function suratMasukAssignmentAccessIds(Karyawan $user): array
    {
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);

        if ($currentAssignmentId > 0) {
            $ids = [$currentAssignmentId];
            if ($user->isCurrentAssignmentSekretaris()) {
                $ids = array_merge($ids, $user->getAtasanAssignmentIdsForSekretaris());
            }

            return array_values(array_unique(array_filter($ids)));
        }

        return $this->allJabatanAssignmentIds($user);
    }

    /**
     * Use the direct recipient row first; a secretary otherwise monitors the
     * matching superior assignment only.
     *
     * @return array<int,int>
     */
    private function effectiveSuratMasukRecipientAssignmentIds(SuratMasuk $suratMasuk, Karyawan $user): array
    {
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        if ($this->isSuperAdmin($user) || ! $user->isCurrentAssignmentSekretaris()) {
            return $activeAssignmentIds;
        }

        // Untuk surat broadcast, status penerima efektif adalah assignment personal user sendiri
        if ((bool) ($suratMasuk->is_broadcast ?? false)) {
            return $activeAssignmentIds;
        }

        if ($this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
            (int) $suratMasuk->id_surat_masuk,
            $activeAssignmentIds
        )) {
            return $activeAssignmentIds;
        }

        $superiorAssignmentIds = array_values(array_diff(
            $this->suratMasukAssignmentAccessIds($user),
            $activeAssignmentIds
        ));

        if ($superiorAssignmentIds === []) {
            return $activeAssignmentIds;
        }

        $matchingAssignmentIds = DocumentInbox::query()
            ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
            ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('origin_id', (int) $suratMasuk->id_surat_masuk)
            ->whereIn('recipient_assignment_id', $superiorAssignmentIds)
            ->pluck('recipient_assignment_id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->unique()
            ->values()
            ->all();

        if ($matchingAssignmentIds !== []) {
            return $matchingAssignmentIds;
        }

        $tujuanAssignmentId = (int) ($suratMasuk->tujuan_assignment_id ?? 0);

        return in_array($tujuanAssignmentId, $superiorAssignmentIds, true)
            ? [$tujuanAssignmentId]
            : $activeAssignmentIds;
    }

    private function documentInboxReadStatus(
        string $inboxType,
        string $inboxRole,
        int $originId,
        array $assignmentIds
    ): ?bool {
        if ($originId <= 0 || $assignmentIds === [] || ! Schema::hasTable('tb_document_inbox')) {
            return null;
        }

        $query = DocumentInbox::query()
            ->where('inbox_type', $inboxType)
            ->where('inbox_role', $inboxRole)
            ->where('origin_type', $inboxType)
            ->where('origin_id', $originId)
            ->whereIn('recipient_assignment_id', $assignmentIds);

        if (! $query->exists()) {
            return null;
        }

        return ! $query->where('status', DocumentInbox::STATUS_UNREAD)->exists();
    }

    private function canViewSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
        $superiorUserIds = $user->isCurrentAssignmentSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([(int) $user->id_karyawan], $superiorUserIds)));

        $isDirectRecipient = ! empty($suratMasuk->tujuan_id)
            && in_array((int) $suratMasuk->tujuan_id, $allowedUserIds, true);

        $isAssignmentOnlyRecipient = empty($suratMasuk->tujuan_id)
            && in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $assignmentAccessIds, true);

        $hasInboxAccess = (empty($suratMasuk->tujuan_id) || in_array((int) $suratMasuk->tujuan_id, $allowedUserIds, true))
            && $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $assignmentAccessIds
            );

        $isBroadcastShs = (bool) ($suratMasuk->is_broadcast ?? false)
            && (
                trim((string) ($suratMasuk->tujuan_display_label ?? '')) === \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES
                || str_contains((string) ($suratMasuk->tujuan_display_label ?? ''), \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
            );

        return $isDirectRecipient
            || $isAssignmentOnlyRecipient
            || $hasInboxAccess
            || $this->isCcAdminForSuratMasuk($suratMasuk, $user)
            || $this->isSekretarisPendampingSuratMasuk($suratMasuk, $user)
            || ($isBroadcastShs && ! empty($assignmentAccessIds));
    }

    private function isSekretarisPendampingSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! $user->isCurrentAssignmentSekretaris()) {
            return false;
        }

        // Surat broadcast ditujukan kepada seluruh pegawai / assignment mandiri, bukan delegasi pendamping
        if ((bool) ($suratMasuk->is_broadcast ?? false)) {
            return false;
        }

        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $userId = (int) $user->id_karyawan;

        // Surat milik assignment atau karyawan sekretaris sendiri -> User Aktif (bukan pendamping)
        $isOwnDirect = in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $activeAssignmentIds, true)
            || ((int) ($suratMasuk->tujuan_id ?? 0) === $userId && empty($suratMasuk->tujuan_assignment_id))
            || $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds
            );

        if ($isOwnDirect) {
            return false;
        }

        // Surat milik atasan yang didampingi sekretaris ini
        $superiorAssignmentIds = array_values(array_filter(array_map('intval', $user->getAtasanAssignmentIdsForSekretaris())));
        $superiorUserIds = array_values(array_filter(array_map('intval', $user->getAtasanKaryawanIdsForSekretaris())));

        return in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $superiorAssignmentIds, true)
            || (in_array((int) ($suratMasuk->tujuan_id ?? 0), $superiorUserIds, true) && empty($suratMasuk->tujuan_assignment_id))
            || $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $superiorAssignmentIds
            );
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

    private function isUserPenerimaDisposisiSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_disposisi_suratmasuk')) {
            return false;
        }

        $userId = (int) $user->id_karyawan;
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        // 1. Cek apakah user adalah Pembuat Disposisi (Menu Disposisi Keluar)
        $isPembuat = DB::table('tb_disposisi_suratmasuk')
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->where('status', 'aktif')
            ->where(function ($q) use ($allowedUserIds, $activeAssignmentIds): void {
                $q->whereIn('dibuat_oleh', $allowedUserIds);
                if (! empty($activeAssignmentIds)) {
                    $q->orWhereIn('assignment_id', $activeAssignmentIds);
                }
            })
            ->exists();

        if ($isPembuat) {
            return true;
        }

        // 2. Cek apakah user adalah Penerima Disposisi Masuk Detail (Menu Disposisi Masuk)
        if (Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
            $isPenerimaDetail = DB::table('tb_disposisi_suratmasuk_detail as detail')
                ->join('tb_disposisi_suratmasuk as disposisi', 'detail.disposisi_suratmasuk_id', '=', 'disposisi.id_disposisi_suratmasuk')
                ->where('disposisi.surat_masuk_id', $suratMasuk->id_surat_masuk)
                ->where('disposisi.status', 'aktif')
                ->where(function ($dQ) use ($allowedUserIds, $activeAssignmentIds): void {
                    $dQ->whereIn('detail.kepada_id', $allowedUserIds);
                    if (! empty($activeAssignmentIds) && Schema::hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id')) {
                        $dQ->orWhereIn('detail.kepada_assignment_id', $activeAssignmentIds);
                    }
                })
                ->exists();

            if ($isPenerimaDetail) {
                return true;
            }
        }

        // 3. Cek apakah user adalah Penerima Tembusan Disposisi (Menu Tembusan Disposisi)
        if (Schema::hasTable('tb_tembusan_disposisi_suratmasuk')) {
            $isTembusanDisposisi = DB::table('tb_tembusan_disposisi_suratmasuk as tdisp')
                ->join('tb_disposisi_suratmasuk as disposisi', 'tdisp.disposisi_suratmasuk_id', '=', 'disposisi.id_disposisi_suratmasuk')
                ->where('disposisi.surat_masuk_id', $suratMasuk->id_surat_masuk)
                ->where('disposisi.status', 'aktif')
                ->whereIn('tdisp.id_karyawan', $allowedUserIds)
                ->exists();

            if ($isTembusanDisposisi) {
                return true;
            }
        }

        // 4. Fallback ke DocumentInbox jika terdaftar
        $detailIds = $this->documentInboxOriginIds(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            $this->activeAssignmentIds($user)
        );

        if ($detailIds !== [] && Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
            return DisposisiSuratMasukDetail::query()
                ->whereIn('id_disposisi_suratmasuk_detail', $detailIds)
                ->whereHas('disposisiSuratMasuk', function ($query) use ($suratMasuk): void {
                    $query->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                        ->where('status', 'aktif');
                })
                ->exists();
        }

        return false;
    }

    private function canPreviewSuratMasukLampiran(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ($this->canViewSuratMasuk($suratMasuk, $user)) {
            return true;
        }

        if ($this->isUserPenerimaDisposisiSuratMasuk($suratMasuk, $user)) {
            return true;
        }

        if ($this->canViewSuratMasukViaDisposisiMasukDetail($suratMasuk, $user)) {
            return true;
        }

        if ($this->canViewTembusanSuratMasuk($suratMasuk, $user)) {
            return true;
        }

        return $suratMasuk->suratKeluar
            ? $this->canViewSuratKeluarDetail($suratMasuk->suratKeluar, $user)
            : false;
    }

    private function canViewSuratMasukViaDisposisiMasukDetail(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_disposisi_suratmasuk') || ! Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
            return false;
        }

        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);

        if (in_array((int) ($suratMasuk->diinput_assignment_id ?? 0), $activeAssignmentIds, true)) {
            return DisposisiSuratMasuk::query()
                ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                ->where('status', 'aktif')
                ->exists();
        }

        if (DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->where('status', 'aktif')
            ->whereIn('assignment_id', $activeAssignmentIds)
            ->exists()
        ) {
            return true;
        }

        if (! $user->isSekretaris()) {
            return false;
        }

        $sekretarisAssignmentIds = array_values(array_diff($assignmentAccessIds, $activeAssignmentIds));

        if ($sekretarisAssignmentIds === []) {
            return false;
        }

        $detailIds = $this->documentInboxOriginIds(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            $sekretarisAssignmentIds
        );

        return $detailIds !== []
            && DisposisiSuratMasukDetail::query()
                ->whereIn('id_disposisi_suratmasuk_detail', $detailIds)
                ->whereHas('disposisiSuratMasuk', function ($query) use ($suratMasuk): void {
                    $query->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                        ->where('status', 'aktif');
                })
                ->exists();
    }

    private function buildTembusanSearchCandidates(Karyawan $user): array
    {
        $jabatanNama = trim((string) ($user->jabatan?->nama_jabatan ?? ''));
        $namaKaryawan = trim((string) $user->nama_karyawan);

        $candidates = [
            strtolower(trim($jabatanNama.' - '.$namaKaryawan)),
            strtolower($namaKaryawan),
        ];

        return array_values(array_unique(array_filter($candidates, fn (string $value) => $value !== '')));
    }

    private function isUserInTembusan(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        if ($suratMasuk->relationLoaded('tembusanSuratMasuk')) {
            return $suratMasuk->tembusanSuratMasuk->contains(
                fn (\App\Models\TembusanSuratMasuk $tembusanSuratMasuk): bool => in_array((int) ($tembusanSuratMasuk->assignment_id ?? 0), $activeAssignmentIds, true)
            );
        }

        return $suratMasuk->tembusanSuratMasuk()
            ->whereIn('assignment_id', $activeAssignmentIds)
            ->exists();
    }

    private function canCreateDisposisiSurat(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ((bool) ($suratMasuk->is_broadcast ?? false)) {
            return false;
        }

        // 1. Direct recipient check by karyawan ID
        if ((int) ($suratMasuk->tujuan_id ?? 0) === (int) $user->id_karyawan) {
            return true;
        }

        $allAssignmentIds = $this->allJabatanAssignmentIds($user);

        // 2. Direct recipient check by assignment ID
        if (
            in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $allAssignmentIds, true)
            && (empty($suratMasuk->tujuan_id) || (int) $suratMasuk->tujuan_id === (int) $user->id_karyawan)
        ) {
            return true;
        }

        // 3. Document inbox access check
        if ($this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
            (int) $suratMasuk->id_surat_masuk,
            $allAssignmentIds
        )) {
            return true;
        }

        // 4. Direct tembusan recipient check
        $isDirectTembusanRecipient = $this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_CC,
            (int) $suratMasuk->id_surat_masuk,
            $allAssignmentIds
        ) || (Schema::hasTable('tb_surat_masuk_cc') && (
            $suratMasuk->relationLoaded('ccSuratMasuk')
                ? $suratMasuk->ccSuratMasuk->contains(fn ($cc) => in_array((int) ($cc->assignment_id ?? 0), $allAssignmentIds, true) || (int) ($cc->karyawan_id ?? 0) === (int) $user->id_karyawan)
                : SuratMasukCc::where('surat_masuk_id', $suratMasuk->id_surat_masuk)->where(fn ($q) => $q->whereIn('assignment_id', $allAssignmentIds)->orWhere('karyawan_id', $user->id_karyawan))->exists()
        ));

        if ($isDirectTembusanRecipient) {
            return true;
        }

        // 5. Re-disposition recipient via Document Inbox
        $detailIds = $this->documentInboxOriginIds(
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT,
            $allAssignmentIds
        );

        if ($detailIds !== []
            && DisposisiSuratMasukDetail::query()
                ->whereIn('id_disposisi_suratmasuk_detail', $detailIds)
                ->whereHas('disposisiSuratMasuk', function ($query) use ($suratMasuk): void {
                    $query->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                        ->where('status', 'aktif');
                })
                ->exists()) {
            return true;
        }

        // 6. Direct disposition recipient via tb_disposisi_suratmasuk_detail
        return DisposisiSuratMasukDetail::query()
            ->where(function ($q) use ($user, $allAssignmentIds): void {
                $q->where('kepada_id', $user->id_karyawan);
                if (! empty($allAssignmentIds)) {
                    $q->orWhereIn('kepada_assignment_id', $allAssignmentIds);
                }
            })
            ->whereHas('disposisiSuratMasuk', function ($query) use ($suratMasuk): void {
                $query->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
                    ->where('status', 'aktif');
            })
            ->exists();
    }

    private function hasActiveDisposisiSurat(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_disposisi_suratmasuk')) {
            return false;
        }

        $assignmentIds = $this->allJabatanAssignmentIds($user);

        return DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->where(function ($q) use ($user, $assignmentIds): void {
                $q->where('dibuat_oleh', $user->id_karyawan);
                if (! empty($assignmentIds)) {
                    $q->orWhereIn('assignment_id', $assignmentIds);
                }
            })
            ->where('workflow_context', DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
            ->where('status', 'aktif')
            ->exists();
    }

    private function markAsViewedByTujuan(SuratMasuk $suratMasuk, Karyawan $user): void
    {
        // 1. Admin & Superadmin murni read-only, tidak merubah status alur surat
        if ($user->hasAdminPrivileges()) {
            return;
        }

        // 2. Sekretaris pendamping strictly read-only untuk surat atasan, jangan ubah status dibaca atasan
        if ($this->isSekretarisPendampingSuratMasuk($suratMasuk, $user)) {
            return;
        }

        $personalAssignmentIds = $this->activeAssignmentIds($user);
        $activeAssignmentIds = $this->allJabatanAssignmentIds($user);

        // 3. Status dibaca untuk surat Broadcast bersifat independen per Assignment.
        // Cukup perbarui atau buat entri tb_document_inbox assignment personal yang bersangkutan tanpa mengubah dilihat_tujuan_at global.
        $isBroadcastShs = (bool) ($suratMasuk->is_broadcast ?? false)
            && str_contains(
                (string) ($suratMasuk->tujuan_display_label ?? ''),
                \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES
            );

        if ($isBroadcastShs) {
            if (Schema::hasTable('tb_document_inbox')) {
                $updated = DocumentInbox::query()
                    ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                    ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                    ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
                    ->where('origin_id', (int) $suratMasuk->id_surat_masuk)
                    ->whereIn('recipient_assignment_id', $personalAssignmentIds)
                    ->update([
                        'status' => DocumentInbox::STATUS_READ,
                        'read_at' => now(),
                    ]);

                if ($updated === 0 && ! empty($personalAssignmentIds)) {
                    $assignmentId = $personalAssignmentIds[0];
                    $snapshotPayload = [];
                    if (class_exists(\App\Services\AssignmentSnapshotService::class)) {
                        try {
                            $assignment = \App\Models\JabatanAssignment::find($assignmentId);
                            if ($assignment) {
                                $snapshotPayload = app(\App\Services\AssignmentSnapshotService::class)->buildPayload($assignment);
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                    if (empty($snapshotPayload)) {
                        $snapshotPayload = [
                            'assignment_id' => $assignmentId,
                            'karyawan_id_snapshot' => (int) $user->id_karyawan,
                            'karyawan_nama_snapshot' => (string) $user->nama_karyawan,
                            'jabatan_id_snapshot' => (int) ($user->jabatan_id ?? 0),
                            'jabatan_nama_snapshot' => (string) ($user->jabatan?->nama_jabatan ?? ''),
                            'display_label' => (string) ($user->jabatan?->nama_jabatan ?: '-'),
                        ];
                    }

                    DocumentInbox::create([
                        'inbox_type' => DocumentInbox::TYPE_SURAT_MASUK,
                        'inbox_role' => DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                        'origin_type' => DocumentInbox::TYPE_SURAT_MASUK,
                        'origin_id' => (int) $suratMasuk->id_surat_masuk,
                        'recipient_assignment_id' => $assignmentId,
                        'recipient_assignment_snapshot' => $snapshotPayload,
                        'origin_reference' => (string) ($suratMasuk->nomor_surat ?: $suratMasuk->id_surat_masuk),
                        'display_label' => \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES,
                        'status' => DocumentInbox::STATUS_READ,
                        'received_at' => $suratMasuk->tanggal_diterima ? Carbon::parse($suratMasuk->tanggal_diterima) : now(),
                        'read_at' => now(),
                        'can_dispose' => false,
                    ]);
                }
            }

            return;
        }

        $hasRecipientAccess = ((int) ($suratMasuk->tujuan_id ?? 0) === (int) $user->id_karyawan && empty($suratMasuk->tujuan_assignment_id))
            || in_array((int) ($suratMasuk->tujuan_assignment_id ?? 0), $activeAssignmentIds, true)
            || $this->hasDocumentInboxAccess(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds
            );

        if (! $hasRecipientAccess) {
            return;
        }

        // Broadcast non-SHS tidak boleh merubah status dilihat_tujuan_at global
        if ((bool) ($suratMasuk->is_broadcast ?? false)) {
            return;
        }

        if (! Schema::hasColumn('tb_surat_masuk', 'dilihat_tujuan_at')) {
            return;
        }

        if ($suratMasuk->dilihat_tujuan_at !== null) {
            $this->markDocumentInboxRead(
                DocumentInbox::TYPE_SURAT_MASUK,
                DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                (int) $suratMasuk->id_surat_masuk,
                $activeAssignmentIds,
                Carbon::parse($suratMasuk->dilihat_tujuan_at)
            );

            return;
        }

        $viewedAt = now();

        DB::table('tb_surat_masuk')
            ->where('id_surat_masuk', $suratMasuk->getKey())
            ->whereNull('dilihat_tujuan_at')
            ->update([
                'dilihat_tujuan_at' => $viewedAt,
            ]);

        $suratMasuk->forceFill([
            'dilihat_tujuan_at' => $viewedAt,
        ]);

        $this->markDocumentInboxRead(
            DocumentInbox::TYPE_SURAT_MASUK,
            DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
            (int) $suratMasuk->id_surat_masuk,
            $activeAssignmentIds,
            $viewedAt
        );
    }

    private function markAsViewedByCcAdmin(SuratMasuk $suratMasuk, Karyawan $user): void
    {
        if (! Schema::hasTable('tb_surat_masuk_cc')) {
            return;
        }

        if (! $this->isCcAdminForSuratMasuk($suratMasuk, $user)) {
            return;
        }

        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $ccEntry = $suratMasuk->relationLoaded('ccSuratMasuk')
            ? $suratMasuk->ccSuratMasuk->first(
                fn (SuratMasukCc $ccSuratMasuk): bool => in_array((int) ($ccSuratMasuk->assignment_id ?? 0), $activeAssignmentIds, true)
            )
            : $suratMasuk->ccSuratMasuk()
                ->whereIn('assignment_id', $activeAssignmentIds)
                ->first();

        if (! $ccEntry || $ccEntry->dilihat_at !== null) {
            return;
        }

        $viewedAt = now();

        SuratMasukCc::query()
            ->whereKey($ccEntry->getKey())
            ->whereNull('dilihat_at')
            ->update([
                'dilihat_at' => $viewedAt,
            ]);

        $ccEntry->forceFill([
            'dilihat_at' => $viewedAt,
        ]);
    }

    private function hasCcAdminBeenViewed(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_surat_masuk_cc')) {
            return false;
        }

        if (! $this->isCcAdminForSuratMasuk($suratMasuk, $user)) {
            return false;
        }

        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $ccEntry = $suratMasuk->relationLoaded('ccSuratMasuk')
            ? $suratMasuk->ccSuratMasuk->first(
                fn (SuratMasukCc $ccSuratMasuk): bool => in_array((int) ($ccSuratMasuk->assignment_id ?? 0), $activeAssignmentIds, true)
            )
            : $suratMasuk->ccSuratMasuk()
                ->whereIn('assignment_id', $activeAssignmentIds)
                ->first();

        return $ccEntry?->dilihat_at !== null;
    }

    private function isCcAdminForSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_surat_masuk_cc')) {
            return false;
        }

        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        if ($suratMasuk->relationLoaded('ccSuratMasuk')) {
            return $suratMasuk->ccSuratMasuk->contains(
                fn (SuratMasukCc $ccSuratMasuk) => in_array((int) ($ccSuratMasuk->assignment_id ?? 0), $activeAssignmentIds, true)
                    || (int) ($ccSuratMasuk->karyawan_id ?? 0) === (int) $user->id_karyawan
            );
        }

        return $suratMasuk->ccSuratMasuk()
            ->where(function ($q) use ($activeAssignmentIds, $user): void {
                if (! empty($activeAssignmentIds)) {
                    $q->whereIn('assignment_id', $activeAssignmentIds);
                }
                $q->orWhere('karyawan_id', $user->id_karyawan);
            })
            ->exists();
    }

    private function isSuperAdmin(Karyawan $user): bool
    {
        if (! Schema::hasTable('tb_level')) {
            return false;
        }

        return $user->isSuperAdmin();
    }

    private function canViewSuratKeluarDetail(SuratKeluar $surat, Karyawan $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $userId = (int) $user->id_karyawan;
        $userName = mb_strtolower(trim((string) $user->nama_karyawan));
        $userAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));

        $isPembuat = in_array((int) ($surat->pembuat_id ?? 0), $allowedUserIds, true);
        $isPemeriksa = in_array((int) ($surat->pemeriksa_id ?? 0), $allowedUserIds, true);
        $isPenandatangan = in_array((int) ($surat->penandatangan_id ?? 0), $allowedUserIds, true)
            || in_array((int) ($surat->penandatangan_lain_id ?? 0), $allowedUserIds, true);
        $isChainReviewer = false;
        $isSekretarisForReviewer = false;

        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            $isChainReviewer = $surat->relationLoaded('pemeriksaRelasi')
                ? $surat->pemeriksaRelasi->contains(fn ($row): bool => in_array((int) ($row->karyawan_id ?? 0), $allowedUserIds, true))
                : $surat->pemeriksaRelasi()
                    ->whereIn('karyawan_id', $allowedUserIds)
                    ->exists();
        }

        if ($user->isSekretaris()) {
            $allowedReviewerIds = array_values(array_unique(array_filter(array_merge(
                filled($surat->pemeriksa_id) ? [(int) $surat->pemeriksa_id] : [],
                Schema::hasTable('tb_surat_keluar_pemeriksa')
                    ? (
                        $surat->relationLoaded('pemeriksaRelasi')
                            ? $surat->pemeriksaRelasi->pluck('karyawan_id')->map(static fn ($id): int => (int) $id)->all()
                            : $surat->pemeriksaRelasi()->pluck('karyawan_id')->map(static fn ($id): int => (int) $id)->all()
                    )
                    : []
            ))));

            $isSekretarisForReviewer = collect($allowedReviewerIds)
                ->contains(fn (int $reviewerId): bool => $user->isSekretarisUntukAtasan($reviewerId));
        }

        $isAssignmentActor = false;
        if (! empty($userAssignmentIds) && Schema::hasTable('tb_document_actors')) {
            $isAssignmentActor = $surat->relationLoaded('documentActors')
                ? $surat->documentActors->contains(
                    fn (DocumentActor $actor): bool => in_array((int) ($actor->assignment_id ?? 0), $userAssignmentIds, true)
                )
                : $surat->documentActors()->whereIn('assignment_id', $userAssignmentIds)->exists();
        }

        $isPenerimaUtama = $surat->relationLoaded('penerima')
            ? $surat->penerima->contains(function ($penerima) use ($userName, $allowedUserIds, $userAssignmentIds): bool {
                if ((string) ($penerima->jenis_penerima ?? '') === 'internal') {
                    if (mb_strtolower(trim((string) ($penerima->nama_penerima ?? ''))) === $userName) {
                        return true;
                    }
                    if (filled($penerima->id_karyawan) && in_array((int) $penerima->id_karyawan, $allowedUserIds, true)) {
                        return true;
                    }
                    if (filled($penerima->assignment_id) && in_array((int) $penerima->assignment_id, $userAssignmentIds, true)) {
                        return true;
                    }
                }

                return false;
            })
            : $surat->penerima()
                ->where('jenis_penerima', 'internal')
                ->where(function ($pQ) use ($userName, $allowedUserIds, $userAssignmentIds): void {
                    $pQ->whereRaw('LOWER(TRIM(nama_penerima)) = ?', [$userName]);
                    if (! empty($allowedUserIds)) {
                        $pQ->orWhereIn('id_karyawan', $allowedUserIds);
                    }
                    if (! empty($userAssignmentIds) && Schema::hasColumn('tb_penerima_surat_keluar', 'assignment_id')) {
                        $pQ->orWhereIn('assignment_id', $userAssignmentIds);
                    }
                })
                ->exists();

        $isTembusan = false;
        if (Schema::hasTable('tb_tembusan_suratkeluar')) {
            $isTembusan = DB::table('tb_tembusan_suratkeluar')
                ->where('id_surat_keluar', $surat->id_surat_keluar)
                ->where(function ($tQ) use ($allowedUserIds, $userAssignmentIds): void {
                    $tQ->whereIn('id_karyawan', $allowedUserIds);
                    if (! empty($userAssignmentIds) && Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_id')) {
                        $tQ->orWhereIn('assignment_id', $userAssignmentIds);
                    }
                })
                ->exists();
        }

        $isDisposisiActor = false;
        if (! ($isPembuat || $isPemeriksa || $isPenandatangan || $isChainReviewer || $isSekretarisForReviewer || $isAssignmentActor || $isPenerimaUtama || $isTembusan)) {
            $suratMasukIds = SuratMasuk::query()
                ->where('surat_keluar_id', $surat->id_surat_keluar)
                ->pluck('id_surat_masuk')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values();

            if ($suratMasukIds->isNotEmpty() && Schema::hasTable('tb_disposisi_suratmasuk')) {
                $isDisposisiActor = DB::table('tb_disposisi_suratmasuk')
                    ->whereIn('surat_masuk_id', $suratMasukIds->all())
                    ->where(function ($q) use ($allowedUserIds, $userAssignmentIds): void {
                        $q->whereIn('dibuat_oleh', $allowedUserIds);
                        if (! empty($userAssignmentIds)) {
                            $q->orWhereIn('assignment_id', $userAssignmentIds);
                        }
                    })
                    ->exists();

                if (! $isDisposisiActor && Schema::hasTable('tb_disposisi_suratmasuk_detail')) {
                    $isDisposisiActor = DB::table('tb_disposisi_suratmasuk_detail as detail')
                        ->join('tb_disposisi_suratmasuk as disposisi', 'detail.disposisi_suratmasuk_id', '=', 'disposisi.id_disposisi_suratmasuk')
                        ->whereIn('disposisi.surat_masuk_id', $suratMasukIds->all())
                        ->where(function ($dQ) use ($allowedUserIds, $userAssignmentIds): void {
                            $dQ->whereIn('detail.kepada_id', $allowedUserIds);
                            if (! empty($userAssignmentIds) && Schema::hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id')) {
                                $dQ->orWhereIn('detail.kepada_assignment_id', $userAssignmentIds);
                            }
                        })
                        ->exists();
                }

                if (! $isDisposisiActor && Schema::hasTable('tb_tembusan_disposisi_suratmasuk')) {
                    $isDisposisiActor = DB::table('tb_tembusan_disposisi_suratmasuk as tdisp')
                        ->join('tb_disposisi_suratmasuk as disposisi', 'tdisp.disposisi_suratmasuk_id', '=', 'disposisi.id_disposisi_suratmasuk')
                        ->whereIn('disposisi.surat_masuk_id', $suratMasukIds->all())
                        ->whereIn('tdisp.id_karyawan', $allowedUserIds)
                        ->exists();
                }
            }
        }

        return $isPembuat
            || $isPemeriksa
            || $isPenandatangan
            || $isChainReviewer
            || $isSekretarisForReviewer
            || $isAssignmentActor
            || $isPenerimaUtama
            || $isTembusan
            || $isDisposisiActor;
    }

    public function keluar(Request $request): View|Response|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->keluarDataTablesJson($request);
        }

        $initialData = $this->buildKeluarData($request, false);

        return response()
            ->view('surat.keluar.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
                'filterStatus' => trim((string) $request->query('filter_status', '')),
                'filterTanggalDari' => trim((string) $request->query('filter_tanggal_dari', '')),
                'filterTanggalSampai' => trim((string) $request->query('filter_tanggal_sampai', '')),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function keluarDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildKeluarData($request));
    }

    public function exportKeluarZip(Request $request, \App\Services\RekapZipService $rekapZipService)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = SuratKeluar::query()
            ->with(['pembuat.jabatan', 'penandatangan.jabatan.kodeJabatan', 'fileSurat', 'lampiranFile'])
            ->whereIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_FINAL_DIBATALKAN])
            ->where(function ($q) use ($user) {
                if ($this->isSuperAdmin($user)) {
                    return;
                }

                $userId = (int) $user->id_karyawan;
                $userAssignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
                $superiorUserIds = $user->isSekretaris()
                    ? $user->getAtasanKaryawanIdsForSekretaris()
                    : [];
                $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));

                $q->whereIn('pembuat_id', $allowedUserIds)
                    ->orWhereIn('pemeriksa_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_lain_id', $allowedUserIds);

                if (! empty($userAssignmentAccessIds) && Schema::hasTable('tb_document_actors')) {
                    $q->orWhereHas('documentActors', function ($actorQuery) use ($userAssignmentAccessIds): void {
                        $actorQuery->whereIn('assignment_id', $userAssignmentAccessIds);
                    });
                }
            });

        $startDate = trim((string) $request->query('filter_tanggal_dari', ''));
        $endDate = trim((string) $request->query('filter_tanggal_sampai', ''));
        DatePeriodFilterHelper::applyToQuery($query, 'tb_surat_keluar.tanggal_surat', $startDate !== '' || $endDate !== '' ? 'custom' : '', $startDate, $endDate);

        $filterStatus = trim((string) $request->query('filter_status', ''));
        if ($filterStatus === 'selesai') {
            $query->where('status_surat', SuratKeluar::STATUS_SELESAI);
        } elseif (in_array($filterStatus, ['final_dibatalkan', 'batal'], true)) {
            $query->where('status_surat', SuratKeluar::STATUS_FINAL_DIBATALKAN);
        }

        $items = $query->orderByDesc('tanggal_surat')->orderByDesc('created_at')->get();

        $excelRows = $items->values()->map(static function (SuratKeluar $sk, int $idx): array {
            return [
                $idx + 1,
                optional($sk->tanggal_surat)->format('d-m-Y') ?: '-',
                $sk->nomor_surat ?: '-',
                $sk->perihal ?: '-',
                $sk->tujuan_surat ?: '-',
                strtoupper((string) $sk->status_surat),
            ];
        })->all();

        return $rekapZipService->download(
            $items,
            'Rekap-SuratKeluar_'.now()->format('Ymd-His').'.zip',
            '00_Rekap_Indeks_Surat_Keluar.xlsx',
            $excelRows,
            ['No', 'Tgl', 'No. Surat', 'Perihal', 'Tujuan', 'Status'],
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
                    $lampiranPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) ($lampiran->path_file ?? ''));
                    if ($lampiranPath !== null && is_file($lampiranPath)) {
                        $files[] = ['name' => 'Lampiran_'.($idx + 1).'_'.basename((string) ($lampiran->nama_file ?: $lampiranPath)), 'path' => $lampiranPath];
                    }
                }

                return ['folder' => $folder, 'files' => $files];
            }
        );
    }

    public function buildKeluarData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $documentPresenter = new SuratKeluarDocumentPresenter;

        $baseQuery = SuratKeluar::query()
            ->whereIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_FINAL_DIBATALKAN])
            ->where(function ($query) use ($user) {
                if ($this->isSuperAdmin($user)) {
                    return;
                }

                $userId = (int) $user->id_karyawan;
                $userAssignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
                $superiorUserIds = $user->isSekretaris()
                    ? $user->getAtasanKaryawanIdsForSekretaris()
                    : [];
                $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));

                $query->whereIn('pembuat_id', $allowedUserIds)
                    ->orWhereIn('pemeriksa_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_lain_id', $allowedUserIds);

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $query->orWhereHas('pemeriksaRelasi', function ($q) use ($allowedUserIds): void {
                        $q->whereIn('karyawan_id', $allowedUserIds);
                    });
                }

                if (! empty($userAssignmentAccessIds) && Schema::hasTable('tb_document_actors')) {
                    $query->orWhereHas('documentActors', function ($actorQuery) use ($userAssignmentAccessIds): void {
                        $actorQuery->whereIn('assignment_id', $userAssignmentAccessIds);
                    });
                }
            });

        $recordsTotal = (clone $baseQuery)->count('id_surat_keluar');

        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) ($request->input('start_date') ?: $request->query('filter_tanggal_dari', '')));
        $endDate = trim((string) ($request->input('end_date') ?: $request->query('filter_tanggal_sampai', '')));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_surat_keluar.tanggal_surat', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor_surat', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tujuan_surat', 'like', "%{$searchValue}%");
            });
        }

        $actionFilter = trim((string) ($request->input('action_filter') ?: $request->query('filter_status', '')));
        if ($actionFilter === 'selesai') {
            $filteredQuery->where('status_surat', SuratKeluar::STATUS_SELESAI);
        } elseif (in_array($actionFilter, ['final_dibatalkan', 'batal'], true)) {
            $filteredQuery->where('status_surat', SuratKeluar::STATUS_FINAL_DIBATALKAN);
        }

        $recordsFiltered = (clone $filteredQuery)->count('id_surat_keluar');

        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        if ($length < 0) {
            $length = $recordsFiltered;
        }

        $queryBuilder = $filteredQuery
            ->with(['pembuat.jabatan', 'penandatangan.jabatan', 'penerima.karyawan.jabatan', 'documentActors', 'documentRecipients'])
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('created_at');

        if ($paginate) {
            $queryBuilder->skip($start)->take($length);
        }

        $rows = $queryBuilder
            ->get()
            ->map(function (SuratKeluar $surat) use ($documentPresenter): array {
                $surat->setAttribute('document_presentation', $documentPresenter->present($surat));
                $documentFields = $surat->getAttribute('document_presentation')['fields'] ?? [];
                $tujuanItems = collect($documentFields['kepada'] ?? [])->filter()->values();
                if ($tujuanItems->isEmpty()) {
                    $tujuanItems = collect(
                        array_filter(
                            array_map('trim', preg_split('/[\r\n,;]+/', (string) ($surat->tujuan_surat ?? '')) ?: []),
                            fn ($v) => $v !== ''
                        )
                    );
                }

                $tanggal = $surat->tanggal_surat;
                $dateHtml = $tanggal
                    ? '<span class="surat-keluar-date-stack">'.e($tanggal->format('d-m-')).'<br>'.e($tanggal->format('Y')).'</span>'
                    : '-';

                $nomorHtml = '<span class="surat-keluar-number-text" title="'.e($surat->nomor_surat ?? '-').'">'.e($surat->nomor_surat ?? '-').'</span>';
                if ((string) $surat->status_surat === SuratKeluar::STATUS_FINAL_DIBATALKAN) {
                    $nomorHtml .= '<br><span class="badge badge-danger">DIBATALKAN</span>';
                }

                $dariLabel = $documentFields['penandatangan'] ?? '-';
                $dariHtml = '<span class="surat-from-name surat-keluar-text-clamp-3">'.e($dariLabel).'</span>';

                $perihalHtml = '<div class="surat-keluar-text-clamp-3" title="'.e($surat->perihal ?? '-').'">'.e($surat->perihal ?? '-').'</div>';

                $kepadaHtml = '<div class="surat-keluar-distribution-stack"><div class="surat-keluar-text-clamp-3">'
                    .$this->formatNumberedHtmlListFromCollection($tujuanItems)
                    .'</div></div>';

                $actionHtml = '<div class="surat-keluar-action-group justify-content-center">'
                    .'<a href="'.route('surat.keluar.show', $surat->id_surat_keluar).'" class="btn btn-sm btn-outline-primary" title="Lihat surat" aria-label="Lihat surat"><i class="fas fa-eye"></i></a>'
                    .'<a href="'.route('kotakproses.suratkeluar.cetak', ['id' => $surat->id_surat_keluar, 'download' => 1]).'" class="btn btn-sm btn-outline-primary" title="Download PDF cetak" aria-label="Download PDF cetak"><i class="fas fa-download"></i></a>'
                    .'</div>';

                $dateRaw = $tanggal?->format('Y-m-d') ?? '';

                return [
                    'date' => $dateHtml,
                    'date_order' => $dateRaw,
                    'date_raw' => $dateRaw,
                    'number' => $nomorHtml,
                    'from' => $dariHtml,
                    'subject' => $perihalHtml,
                    'to' => $kepadaHtml,
                    'action' => $actionHtml,
                    'status_surat' => $surat->status_surat ?? 'selesai',
                    'DT_RowAttr' => [
                        'data-date' => $dateRaw,
                        'data-status-surat' => $surat->status_surat ?? 'selesai',
                    ],
                ];
            });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->values()->all(),
        ];
    }

    public function exportKeluarExcel()
    {
        $suratKeluar = $this->keluarExportRows();
        $rows = $suratKeluar->map(fn ($surat) => [
            optional($surat->tanggal_surat)->format('d/m/Y') ?? '-',
            $surat->nomor_surat ?? '-',
            $surat->perihal ?? '-',
            collect($surat->document_presentation['fields']['kepada'] ?? [])->implode("\n") ?: '-',
            $surat->document_presentation['fields']['penandatangan'] ?? '-',
            $surat->status_surat ?? '-',
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Surat', 'Perihal', 'Kepada', 'Penandatangan', 'Status']), 'surat_keluar_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportKeluarPdf(): Response
    {
        $suratKeluar = $this->keluarExportRows();
        $pdf = Pdf::loadView('surat.keluar.export-pdf', compact('suratKeluar'))->setPaper('A4', 'landscape');

        return $pdf->stream('surat_keluar.pdf');
    }

    public function showKeluar(int $id): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $surat = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'pemeriksaRelasi',
            'penandatangan.jabatan',
            'penandatanganLain.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'lampiranFile',
            'penerima',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.karyawan',
            'tembusanSuratKeluar.karyawan',
            'tembusanKaryawan.currentAssignment.jabatan',
            'tembusanKaryawan.jabatan',
            'tembusanKaryawan.jabatan',
            'suratMasuk.tembusanSuratMasuk',
            'tembusanSuratKeluar',
            'pemeriksaRelasi.assignment.assignmentType',
            'pemeriksaRelasi.assignment.jabatan',
            'documentActors',
            'documentRecipients',
        ])->where('id_surat_keluar', $id)->firstOrFail();

        if (! $this->canViewSuratKeluarDetail($surat, $user)) {
            return $this->redirectBackWithWarning('surat.keluar', 'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.');
        }

        $suratMasukHistories = collect($surat->suratMasuk ?? []);
        $suratMasukHistory = $suratMasukHistories->first();
        $historyDetails = app(DisposisiHistoryService::class)->forSuratMasuk($suratMasukHistory);
        $historyDisposisiDetail = $historyDetails->first();
        $documentPresentation = (new SuratKeluarDocumentPresenter)->present($surat);

        return view('surat.keluar.show', [
            'surat' => $surat,
            'documentPresentation' => $documentPresentation,
            'suratKeluarContext' => 'surat',
            'suratMasukHistory' => $suratMasukHistory,
            'historyDetails' => $historyDetails,
            'historyDisposisiDetail' => $historyDisposisiDetail,
        ]);
    }

    public function tembusanMasuk(Request $request): View|Response|JsonResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');

        if ($request->ajax() || $request->wantsJson()) {
            return $this->tembusanMasukDataTablesJson($request, $user);
        }

        $initialData = $this->buildTembusanMasukData($request, $user, false);

        return response()
            ->view('surat.tembusan.masuk.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function tembusanMasukDataTablesJson(Request $request, ?Karyawan $user = null): JsonResponse
    {
        return response()->json($this->buildTembusanMasukData($request, $user));
    }

    private function tembusanSuratMasukPrioritySql(
        bool $isSuperAdmin,
        array $allowedUserIds,
        array $activeAssignmentIds,
        array $assignmentAccessIds,
        array $plhAssignmentIds
    ): string {
        $allowedUserIdsStr = ! empty($allowedUserIds) ? implode(',', array_map('intval', $allowedUserIds)) : '0';
        $allAssignments = array_values(array_unique(array_filter(array_merge($activeAssignmentIds, $assignmentAccessIds))));
        $allAssignmentsStr = ! empty($allAssignments) ? implode(',', array_map('intval', $allAssignments)) : '';
        $plhStr = ! empty($plhAssignmentIds) ? implode(',', array_map('intval', $plhAssignmentIds)) : '';

        $readUserScope = '';
        if (! $isSuperAdmin) {
            $userOrAssignParts = [];
            if (! empty($allAssignmentsStr)) {
                $userOrAssignParts[] = "(tsm_prio.assignment_id IN ({$allAssignmentsStr}) AND (tsm_prio.id_karyawan IS NULL OR tsm_prio.id_karyawan IN ({$allowedUserIdsStr})))";
                if (! empty($allowedUserIds)) {
                    $userOrAssignParts[] = "(tsm_prio.assignment_id IS NULL AND tsm_prio.id_karyawan IN ({$allowedUserIdsStr}))";
                }
            } elseif (! empty($allowedUserIds)) {
                $userOrAssignParts[] = "tsm_prio.id_karyawan IN ({$allowedUserIdsStr})";
            }
            if (! empty($plhStr)) {
                $userOrAssignParts[] = "tsm_prio.assignment_id IN ({$plhStr})";
            }
            if (! empty($userOrAssignParts)) {
                $readUserScope = 'AND ('.implode(' OR ', $userOrAssignParts).')';
            }
        }

        $hasInboxTable = Schema::hasTable('tb_document_inbox');
        $inboxReadClause = $hasInboxTable
            ? "OR EXISTS (
                SELECT 1 FROM tb_document_inbox AS tdi_tsm
                WHERE tdi_tsm.inbox_type = '".DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK."'
                  AND tdi_tsm.inbox_role = '".DocumentInbox::ROLE_SURAT_MASUK_CC."'
                  AND tdi_tsm.status = '".DocumentInbox::STATUS_READ."'
                  AND (tdi_tsm.origin_id = tsm_prio.id_tembusan_suratmasuk OR tdi_tsm.origin_id = tsm_prio.id_surat_masuk)
            )"
            : '';

        $hasReadSql = "EXISTS (
            SELECT 1 FROM tb_tembusan_suratmasuk AS tsm_prio
            WHERE tsm_prio.id_surat_masuk = tb_surat_masuk.id_surat_masuk
              AND (tsm_prio.dilihat_tembusan_at IS NOT NULL {$inboxReadClause})
              {$readUserScope}
        )";

        $allowedDisposisiAssignments = ! empty($activeAssignmentIds) ? $activeAssignmentIds : $assignmentAccessIds;
        $dispAssignStr = ! empty($allowedDisposisiAssignments) ? implode(',', array_map('intval', $allowedDisposisiAssignments)) : '';
        $dispScope = '';
        if (! $isSuperAdmin && ! empty($dispAssignStr)) {
            $dispScope = "AND dsm_filter.assignment_id IN ({$dispAssignStr})";
        }

        $hasDisposisiSql = "EXISTS (
            SELECT 1 FROM tb_disposisi_suratmasuk AS dsm_filter
            WHERE dsm_filter.surat_masuk_id = tb_surat_masuk.id_surat_masuk
              AND dsm_filter.workflow_context IN ('".DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK."', '".DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI."')
              AND dsm_filter.status = 'aktif'
              {$dispScope}
        )";

        return "CASE
            WHEN NOT ({$hasReadSql}) AND NOT ({$hasDisposisiSql}) THEN 1
            ELSE 2
        END";
    }

    public function buildTembusanMasukData(Request $request, ?Karyawan $user = null, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = $user ?? Auth::user();
        $user->loadMissing('jabatan', 'level');
        $isSuperAdmin = $this->isSuperAdmin($user);
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $activeJabatanIds = $this->activeJabatanIds($user);
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
        $userId = (int) $user->id_karyawan;
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));
        $plhAssignmentIds = $this->plhJabatanAssignmentIdsForUser($user);

        $baseQuery = $this->tembusanMasukBaseQueryForUser($user);
        $recordsTotal = (clone $baseQuery)->count('tb_surat_masuk.id_surat_masuk');

        $filteredQuery = clone $baseQuery;

        // Date period filtering on tanggal_distribusi subquery
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        if ($datePeriod !== '') {
            $range = DatePeriodFilterHelper::resolveDateRange($datePeriod, $startDate, $endDate);
            if ($range['start'] && $range['end']) {
                $filteredQuery->whereRaw(
                    'COALESCE((SELECT tgl.tanggal_diterima FROM tb_tembusan_suratmasuk tgl WHERE tgl.id_surat_masuk = tb_surat_masuk.id_surat_masuk LIMIT 1), tb_surat_masuk.tanggal_diterima, tb_surat_masuk.created_at) BETWEEN ? AND ?',
                    [$range['start']->format('Y-m-d 00:00:00'), $range['end']->format('Y-m-d 23:59:59')]
                );
            }
        }

        // Search filtering
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function (Builder $q) use ($searchValue): void {
                $q->where('tb_surat_masuk.nomor_agenda', 'like', "%{$searchValue}%")
                    ->orWhere('tb_surat_masuk.nomor_surat', 'like', "%{$searchValue}%")
                    ->orWhere('tb_surat_masuk.perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tb_surat_masuk.pengirim', 'like', "%{$searchValue}%")
                    ->orWhere('tb_surat_masuk.pengirim_display_label', 'like', "%{$searchValue}%")
                    ->orWhere('tb_surat_masuk.tujuan_display_label', 'like', "%{$searchValue}%")
                    ->orWhereHas('suratKeluar', function (Builder $sk) use ($searchValue): void {
                        $sk->where('nomor_surat', 'like', "%{$searchValue}%")
                            ->orWhere('perihal', 'like', "%{$searchValue}%")
                            ->orWhere('tujuan_surat', 'like', "%{$searchValue}%");
                    });
            });
        }

        // Action filtering
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $filterParts = explode(':', $actionFilter);
            $filterType = $filterParts[0] ?? '';
            $filterValue = $filterParts[1] ?? '';

            if ($filterType === 'read') {
                $readCondition = function ($sub) use ($isSuperAdmin, $activeAssignmentIds, $allowedUserIds, $assignmentAccessIds, $plhAssignmentIds): void {
                    $sub->selectRaw('1')
                        ->from('tb_tembusan_suratmasuk as tsm_read')
                        ->whereColumn('tsm_read.id_surat_masuk', 'tb_surat_masuk.id_surat_masuk')
                        ->where(function ($isReadQ): void {
                            $isReadQ->whereNotNull('tsm_read.dilihat_tembusan_at');
                            if (Schema::hasTable('tb_document_inbox')) {
                                $isReadQ->orWhereExists(function ($inboxSub): void {
                                    $inboxSub->selectRaw('1')
                                        ->from('tb_document_inbox')
                                        ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK)
                                        ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_CC)
                                        ->where(function ($originQ): void {
                                            $originQ->whereColumn('tb_document_inbox.origin_id', 'tsm_read.id_tembusan_suratmasuk')
                                                ->orWhereColumn('tb_document_inbox.origin_id', 'tsm_read.id_surat_masuk');
                                        })
                                        ->where('tb_document_inbox.status', DocumentInbox::STATUS_READ);
                                });
                            }
                        });

                    if (! $isSuperAdmin) {
                        $allAssignments = array_values(array_unique(array_filter(array_merge($activeAssignmentIds, $assignmentAccessIds))));
                        $sub->where(function ($actorQuery) use ($allAssignments, $allowedUserIds, $plhAssignmentIds): void {
                            if (! empty($allowedUserIds)) {
                                $actorQuery->whereIn('tsm_read.id_karyawan', $allowedUserIds);
                            }
                            if (! empty($allAssignments)) {
                                $actorQuery->orWhere(function ($q) use ($allAssignments, $allowedUserIds): void {
                                    $q->whereIn('tsm_read.assignment_id', $allAssignments)
                                        ->where(function ($kQ) use ($allowedUserIds): void {
                                            $kQ->whereNull('tsm_read.id_karyawan')
                                                ->orWhereIn('tsm_read.id_karyawan', $allowedUserIds);
                                        });
                                });
                            }
                            if (! empty($plhAssignmentIds)) {
                                $actorQuery->orWhereIn('tsm_read.assignment_id', $plhAssignmentIds);
                            }
                        });
                    }
                };

                if ($filterValue === 'read') {
                    $filteredQuery->whereExists($readCondition);
                } elseif ($filterValue === 'unread') {
                    $filteredQuery->whereNotExists($readCondition);
                }
            } elseif ($filterType === 'disposition') {
                $disposisiCondition = function ($sub) use ($isSuperAdmin, $activeAssignmentIds, $assignmentAccessIds): void {
                    $sub->selectRaw('1')
                        ->from('tb_disposisi_suratmasuk as dsm_filter')
                        ->whereColumn('dsm_filter.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                        ->whereIn('dsm_filter.workflow_context', [
                            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
                            DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
                        ])
                        ->where('dsm_filter.status', 'aktif');

                    if (! $isSuperAdmin) {
                        $allowedDisposisiAssignments = ! empty($activeAssignmentIds) ? $activeAssignmentIds : $assignmentAccessIds;
                        if (! empty($allowedDisposisiAssignments)) {
                            $sub->whereIn('dsm_filter.assignment_id', $allowedDisposisiAssignments);
                        }
                    }
                };

                if ($filterValue === 'done') {
                    $filteredQuery->whereExists($disposisiCondition);
                } elseif ($filterValue === 'undone') {
                    $filteredQuery->whereNotExists($disposisiCondition);
                }
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count('tb_surat_masuk.id_surat_masuk');

        $prioritySql = $this->tembusanSuratMasukPrioritySql(
            $isSuperAdmin,
            $allowedUserIds,
            $activeAssignmentIds,
            $assignmentAccessIds,
            $plhAssignmentIds
        );

        $filteredQuery->selectRaw("({$prioritySql}) AS priority_group");

        // Ordering: Group 1 (Belum Dibaca & Belum Disposisi) first, then Group 2
        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $filteredQuery->reorder()->orderBy('priority_group', 'asc');

        switch ($orderColumnIndex) {
            case 1:
                $filteredQuery->orderBy('tb_surat_masuk.nomor_agenda', $orderDir)
                    ->orderByDesc('tb_surat_masuk.id_surat_masuk');
                break;
            case 2:
                $filteredQuery->orderBy('tb_surat_masuk.nomor_surat', $orderDir)
                    ->orderByDesc('tb_surat_masuk.id_surat_masuk');
                break;
            case 3:
                $filteredQuery->orderBy('tb_surat_masuk.perihal', $orderDir)
                    ->orderByDesc('tb_surat_masuk.id_surat_masuk');
                break;
            case 4:
                $filteredQuery->orderBy('tb_surat_masuk.pengirim', $orderDir)
                    ->orderByDesc('tb_surat_masuk.id_surat_masuk');
                break;
            default:
                $filteredQuery->orderByDesc('tanggal_distribusi')
                    ->orderByDesc('tb_surat_masuk.tanggal_diterima')
                    ->orderByDesc('tb_surat_masuk.created_at')
                    ->orderByDesc('tb_surat_masuk.id_surat_masuk');
                break;
        }

        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $eagerRelations = array_merge([
            'tujuan.jabatan',
            'tujuan.currentAssignment.jabatan',
            'tujuan.currentAssignment.assignmentType',
            'diinputOleh.jabatan',
            'tembusanSuratMasuk',
            'disposisiSuratMasuk',
            'suratKeluar.penandatangan.currentAssignment.jabatan',
            'suratKeluar.penandatangan.currentAssignment.assignmentType',
            'suratKeluar.penandatangan.jabatan',
            'suratKeluar.pembuat.currentAssignment.jabatan',
            'suratKeluar.pembuat.currentAssignment.assignmentType',
            'suratKeluar.pembuat.jabatan',
            'suratKeluar.penerima.assignment.jabatan',
            'suratKeluar.penerima.assignment.assignmentType',
            'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
            'suratKeluar.penerima.karyawan.currentAssignment.assignmentType',
            'suratKeluar.penerima.karyawan.jabatan',
            'suratKeluar.documentRecipients',
            'suratTugas.penandatangan.currentAssignment.jabatan',
            'suratTugas.penandatangan.jabatan',
            'suratTugas.penandatanganAssignment.jabatan',
            'suratTugas.pembuat.jabatan',
            'suratTugas.personil.assignment.jabatan',
            'suratTugas.personil.karyawan.currentAssignment.jabatan',
            'suratTugas.personil.karyawan.jabatan',
        ], method_exists(SuratMasuk::class, 'tujuanAssignment') ? [
            'tujuanAssignment.jabatan',
            'tujuanAssignment.assignmentType',
        ] : []);

        $page = $filteredQuery
            ->with($eagerRelations)
            ->get();

        $pageSuratIds = $page->pluck('id_surat_masuk')->filter()->all();
        $inboxReadOrigins = collect();
        if (! empty($pageSuratIds) && Schema::hasTable('tb_document_inbox')) {
            $inboxReadOrigins = DB::table('tb_document_inbox')
                ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK)
                ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_CC)
                ->where('status', DocumentInbox::STATUS_READ)
                ->whereIn('origin_id', $pageSuratIds)
                ->pluck('origin_id')
                ->flip();
        }

        $cachedAllAssignmentIds = ! $isSuperAdmin ? $this->allJabatanAssignmentIds($user) : [];

        $rows = $page->map(function (SuratMasuk $surat) use ($user, $inboxReadOrigins, $cachedAllAssignmentIds): array {
            $this->decorateSuratMasukReadContext($surat);

            $tembusanRow = $this->resolveEffectiveTembusanRecipientRowForUser($surat, $user);

            if ($this->isSuperAdmin($user)) {
                $tembusanSudahDilihat = $surat->tembusanSuratMasuk->contains(
                    fn ($row) => filled($row->dilihat_tembusan_at ?? null)
                );
                $tembusanSudahMembuatDisposisi = $this->hasActiveTembusanDisposisiForUser($surat, $user, $cachedAllAssignmentIds);
            } else {
                $tembusanSudahDilihat = ($tembusanRow && $tembusanRow->dilihat_tembusan_at !== null)
                    || $inboxReadOrigins->has((int) $surat->id_surat_masuk);
                $tembusanSudahMembuatDisposisi = $this->hasActiveTembusanDisposisiForUser($surat, $user, $cachedAllAssignmentIds);
            }

            $isCancelled = (string) ($surat->suratKeluar?->status_surat ?? '') === SuratKeluar::STATUS_FINAL_DIBATALKAN
                || in_array(strtolower((string) ($surat->suratKeluar?->status_surat ?? '')), ['batal', 'dibatalkan'], true);

            $effectiveTanggalDistribusi = $surat->tanggal_distribusi
                ?? SuratMasukOfficialDate::resolveTanggalMasuk($surat)
                ?? $surat->created_at;

            $surat->setAttribute('tanggal_distribusi', $effectiveTanggalDistribusi);
            $pengirimLabel = $this->buildTembusanMasukPengirimLabel($surat);
            $tujuanLabel = $this->buildTembusanMasukTujuanLabel($surat);
            $canCreateDisposisi = ! $isCancelled && $this->canCreateDisposisiFromTembusanMasuk($surat, $user);
            $statusLihatLabel = $isCancelled ? 'Dokumen telah dibatalkan' : ($tembusanSudahDilihat ? 'Sudah dilihat' : 'Belum dilihat');
            $statusDisposisiLabel = $tembusanSudahMembuatDisposisi ? 'Sudah membuat disposisi' : 'Belum membuat disposisi';

            $tgl = $effectiveTanggalDistribusi;
            $tglStr = $tgl ? (is_string($tgl) ? Carbon::parse($tgl)->format('d-m-Y') : $tgl->format('d-m-Y')) : '-';
            $tglOrder = $tgl ? (is_string($tgl) ? $tgl : $tgl->format('Y-m-d H:i:s')) : '';
            $tglRaw = $tgl ? (is_string($tgl) ? substr($tgl, 0, 10) : $tgl->format('Y-m-d')) : '';

            if ($tembusanSudahMembuatDisposisi) {
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-success"
                    title="'.e($statusDisposisiLabel).'" aria-label="'.e($statusDisposisiLabel).'"
                    data-toggle="modal" data-target="#modalTembusanMasukDisposisiDone"><i class="fas fa-share-square"></i></button>';
            } elseif ($canCreateDisposisi) {
                $disposisiBtn = '<a href="'.route('surat.disposisi.masuk.create', [
                    'suratMasuk' => $surat->id_surat_masuk,
                    'workflow_context' => 'tembusan_surat_masuk',
                    'return_url' => route('surat.tembusan.masuk'),
                ]).'" class="btn btn-sm btn-danger" title="Buat disposisi dari tembusan surat" aria-label="Buat disposisi dari tembusan surat"><i class="fas fa-share-square"></i></a>';
            } elseif (auth()->user()?->isSekretaris() && ! $isCancelled) {
                $disposisiBtn = '<a href="'.route('surat.tembusan.masuk.show', $surat->id_surat_masuk).'" class="btn btn-sm '.($tembusanSudahMembuatDisposisi ? 'btn-success' : 'btn-danger').'" title="Lihat disposisi atasan (read only)" aria-label="Lihat disposisi atasan (read only)"><i class="fas fa-share-square"></i></a>';
            } else {
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-secondary" title="'.($isCancelled ? 'Dokumen dibatalkan' : 'Disposisi tidak tersedia').'" '.($isCancelled ? 'disabled' : 'data-toggle="modal" data-target="#modalTembusanMasukDisposisiUnavailable"').'><i class="fas fa-share-square"></i></button>';
            }

            $eyeBtnClass = $isCancelled ? 'btn-secondary' : ($tembusanSudahDilihat ? 'btn-success' : 'btn-danger');
            $actionHtml = '<div class="tembusan-masuk-action-group justify-content-center">'
                .'<a href="'.route('surat.tembusan.masuk.show', $surat->id_surat_masuk).'" class="btn btn-sm '.$eyeBtnClass.'" title="'.e($statusLihatLabel).'" aria-label="'.e($statusLihatLabel).'"><i class="fas fa-eye"></i></a>'
                .$disposisiBtn
                .'<a href="'.route('surat.tembusan.masuk.download.pdf', $surat->id_surat_masuk).'" class="btn btn-sm btn-outline-primary" title="Unduh surat" aria-label="Unduh surat"><i class="fas fa-download"></i></a>'
                .'</div>';

            $numberHtml = '<div class="tembusan-masuk-number" title="'.e($surat->nomor_surat ?? '-').'">'.e($surat->nomor_surat ?? '-').'</div>';
            if ($isCancelled) {
                $numberHtml .= '<span class="badge badge-danger mt-1">DIBATALKAN</span>';
            }

            return [
                'date' => $tglStr,
                'date_order' => $tglOrder,
                'date_raw' => $tglRaw,
                'agenda' => e($surat->nomor_agenda ?? '-'),
                'number' => $numberHtml,
                'sender' => '<div class="tembusan-masuk-assignment-label">'.$this->formatNumberedHtmlList($pengirimLabel).'</div>',
                'subject' => '<div class="tembusan-masuk-text-clamp-3">'.e($surat->perihal ?? '-').'</div>',
                'target' => '<div class="tembusan-masuk-assignment-label">'.$this->formatNumberedHtmlList($tujuanLabel).'</div>',
                'action' => $actionHtml,
                'read_status' => $tembusanSudahDilihat ? 'read' : 'unread',
                'disposition_status' => $tembusanSudahMembuatDisposisi ? 'done' : 'undone',
            ];
        })->values();

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->values()->all(),
        ];
    }

    public function exportTembusanMasukExcel()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');

        $tembusanMasuk = $this->tembusanMasukListForCurrentUser($user);
        $rows = $tembusanMasuk->map(fn ($surat) => [
            $this->formatDateLabel($surat->tanggal_distribusi ?? $surat->created_at),
            $surat->nomor_agenda ?? '-',
            $surat->nomor_surat ?? '-',
            $surat->perihal ?? '-',
            $this->buildTembusanMasukPengirimLabel($surat),
            $this->buildTembusanMasukTujuanLabel($surat),
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal Distribusi', 'Nomor Agenda', 'Nomor Surat', 'Perihal', 'Dari', 'Kepada']), 'tembusan_surat_masuk_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportTembusanMasukPdf(): Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('jabatan', 'level');

        $tembusanMasuk = $this->tembusanMasukListForCurrentUser($user);

        $pdf = Pdf::loadView('surat.tembusan.masuk.export-pdf', compact('tembusanMasuk'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('tembusan_surat_masuk.pdf');
    }

    public function downloadTembusanMasukPdf(SuratMasuk $suratMasuk)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $surat = $this->tembusanMasukListForCurrentUser($user)
            ->first(fn (SuratMasuk $item): bool => (int) $item->id_surat_masuk === (int) $suratMasuk->id_surat_masuk);

        abort_unless($surat, 404);

        return $this->downloadStoredSuratMasukFiles($surat);
    }

    public function showTembusanMasuk(SuratMasuk $suratMasuk): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $relationsToLoad = [
            'tujuan.currentAssignment.jabatan',
            'tujuan.currentAssignment.assignmentType',
            'tujuan.jabatan',
            'diinputOleh.jabatan',
            'lampiranFile',
            'tembusanSuratMasuk.karyawan.currentAssignment.jabatan',
            'tembusanSuratMasuk.karyawan.currentAssignment.assignmentType',
            'tembusanSuratMasuk.karyawan.jabatan',
            'suratKeluar.lampiranFile',
            'suratKeluar.pembuat.currentAssignment.jabatan',
            'suratKeluar.pembuat.jabatan',
            'suratKeluar.penandatangan.currentAssignment.jabatan',
            'suratKeluar.penandatangan.jabatan',
            'suratKeluar.penerima.assignment.assignmentType',
            'suratKeluar.penerima.assignment.jabatan',
            'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
            'suratKeluar.penerima.karyawan.jabatan',
            'suratKeluar.documentRecipients',
            'suratKeluar.tembusanSuratKeluar.assignment.assignmentType',
            'suratKeluar.tembusanSuratKeluar.assignment.jabatan',
            'suratKeluar.tembusanSuratKeluar.karyawan.currentAssignment.jabatan',
            'suratKeluar.tembusanSuratKeluar.karyawan.jabatan',
            'disposisiSuratMasuk.pembuat.currentAssignment.jabatan',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.detail.kepada.currentAssignment.jabatan',
            'disposisiSuratMasuk.detail.kepada.jabatan',
        ];

        if (method_exists(SuratMasuk::class, 'tujuanAssignment')) {
            $relationsToLoad[] = 'tujuanAssignment.jabatan';
            $relationsToLoad[] = 'tujuanAssignment.assignmentType';
        }

        if (method_exists(TembusanSuratMasuk::class, 'assignment')) {
            $relationsToLoad[] = 'tembusanSuratMasuk.assignment.assignmentType';
            $relationsToLoad[] = 'tembusanSuratMasuk.assignment.jabatan';
        }

        if (Schema::hasTable('tb_surat_masuk_cc')) {
            $relationsToLoad[] = 'ccSuratMasuk.karyawan.currentAssignment.jabatan';
            $relationsToLoad[] = 'ccSuratMasuk.karyawan.jabatan';
            if (method_exists(SuratMasukCc::class, 'assignment')) {
                $relationsToLoad[] = 'ccSuratMasuk.assignment.assignmentType';
                $relationsToLoad[] = 'ccSuratMasuk.assignment.jabatan';
            }
        }

        $suratMasuk->load($relationsToLoad);
        $documentPresentation = (new SuratDocumentPresenter)->forSuratMasuk($suratMasuk);

        // Access is limited to superadmin or registered tembusan recipients
        // from tb_tembusan_suratmasuk relation rows.
        if (! $this->canViewTembusanSuratMasuk($suratMasuk, $user)) {
            return $this->redirectBackWithWarning(
                'surat.tembusan.masuk',
                'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
            );
        }

        // Business rule:
        // - Admin/Superadmin: strictly read-only.
        // - Secretary companion viewing superior's tembusan: strictly read-only (preserves superior's unread badge and status).
        // - Direct personal tembusan recipient: mark dilihat_tembusan_at and DocumentInbox as read, then invalidate notification cache.
        $isDirectPersonalRecipient = $this->resolveDirectTembusanRecipientRowForUser($suratMasuk, $user) !== null;
        $isSecretaryCompanionViewingSuperior = ! $isDirectPersonalRecipient
            && ((method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris()) || (method_exists($user, 'isSekretaris') && $user->isSekretaris()));
        $isReadOnlyViewer = $user->hasAdminPrivileges() || $isSecretaryCompanionViewingSuperior;

        $effectiveRecipientRow = $this->resolveEffectiveTembusanRecipientRowForUser($suratMasuk, $user);
        if (! $isReadOnlyViewer && $effectiveRecipientRow && Schema::hasColumn('tb_tembusan_suratmasuk', 'dilihat_tembusan_at')) {
            $viewedAt = $effectiveRecipientRow->dilihat_tembusan_at
                ? Carbon::parse($effectiveRecipientRow->dilihat_tembusan_at)
                : now();

            if ($effectiveRecipientRow->dilihat_tembusan_at === null) {
                $updateQuery = DB::table('tb_tembusan_suratmasuk')
                    ->where('id_surat_masuk', $suratMasuk->id_surat_masuk)
                    ->whereNull('dilihat_tembusan_at');

                if ($effectiveRecipientRow->getKey()) {
                    $updateQuery->where($effectiveRecipientRow->getKeyName(), $effectiveRecipientRow->getKey());
                } elseif ($effectiveRecipientRow->assignment_id) {
                    $updateQuery->where('assignment_id', $effectiveRecipientRow->assignment_id);
                } else {
                    $updateQuery->where('id_karyawan', $effectiveRecipientRow->id_karyawan);
                }

                $updateQuery->update(['dilihat_tembusan_at' => $viewedAt]);
                $effectiveRecipientRow->setAttribute('dilihat_tembusan_at', $viewedAt);
            }

            $assignmentScope = [];
            if ($effectiveRecipientRow->assignment_id) {
                $assignmentScope[] = (int) $effectiveRecipientRow->assignment_id;
            }
            $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
            $assignmentScope = array_values(array_unique(array_filter(array_merge($assignmentScope, $activeAssignmentIds))));

            if (! empty($assignmentScope)) {
                $this->markDocumentInboxRead(
                    DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
                    DocumentInbox::ROLE_SURAT_MASUK_CC,
                    (int) $suratMasuk->id_surat_masuk,
                    $assignmentScope,
                    $viewedAt
                );
            }

            // Immediately flush notification caches so badge count drops for the recipient
            \App\Services\NotificationService::flushCache();
            if (class_exists(\App\View\Composers\NavbarNotificationComposer::class)) {
                $userCacheKey = (int) $user->id_karyawan.'_'.(int) ($user->current_assignment_id ?? 0);
                \App\View\Composers\NavbarNotificationComposer::flushCache($userCacheKey);
                \App\View\Composers\NavbarNotificationComposer::flushCache((int) $user->id_karyawan.'_0');
            }
        }

        $suratMasuk->setAttribute('tujuan_label', $this->buildTembusanMasukTujuanLabel($suratMasuk));
        $historyDetails = app(DisposisiHistoryService::class)->forSuratMasuk($suratMasuk);

        return view('surat.tembusan.masuk.show', [
            'suratMasuk' => $suratMasuk,
            'canCreateDisposisiSurat' => $this->canCreateDisposisiFromTembusanMasuk($suratMasuk, $user),
            'hasActiveDisposisiSurat' => $this->hasActiveDisposisiSuratForUser($suratMasuk, $user),
            'isTembusan' => true,
            'showHistoryDisposisi' => true,
            'documentPresentation' => $documentPresentation,
            'historyDetails' => $historyDetails,
        ]);
    }

    private function canViewTembusanSuratMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return $suratMasuk->tembusanSuratMasuk()->exists()
                || (Schema::hasTable('tb_surat_masuk_cc') && $suratMasuk->ccSuratMasuk()->exists());
        }

        if ($this->resolveDirectTembusanRecipientRowForUser($suratMasuk, $user) !== null) {
            return true;
        }

        if ($user->isSekretaris() && $this->resolveEffectiveTembusanRecipientRowForUser($suratMasuk, $user) !== null) {
            return true;
        }

        return false;
    }

    private function canCreateDisposisiFromTembusanMasuk(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return false;
        }

        if ((string) ($suratMasuk->suratKeluar?->status_surat ?? '') === SuratKeluar::STATUS_FINAL_DIBATALKAN
            || in_array(strtolower((string) ($suratMasuk->suratKeluar?->status_surat ?? '')), ['batal', 'dibatalkan'], true)) {
            return false;
        }

        return $this->resolveDirectTembusanRecipientRowForUser($suratMasuk, $user) !== null;
    }

    private function hasActiveDisposisiSuratForUser(SuratMasuk $suratMasuk, Karyawan $user, ?array $cachedAssignmentIds = null): bool
    {
        $assignmentIds = $cachedAssignmentIds ?? (! $this->isSuperAdmin($user) ? $this->allJabatanAssignmentIds($user) : []);

        if ($suratMasuk->relationLoaded('disposisiSuratMasuk')) {
            $allowedWorkflowContexts = [
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
            ];

            $collection = $suratMasuk->disposisiSuratMasuk->filter(function ($item) use ($allowedWorkflowContexts) {
                return in_array($item->workflow_context, $allowedWorkflowContexts, true)
                    && $item->status === 'aktif';
            });

            if ($this->isSuperAdmin($user)) {
                return $collection->isNotEmpty();
            }

            $effectiveTembusanRow = $this->resolveEffectiveTembusanRecipientRowForUser($suratMasuk, $user);

            $targetAssignmentIds = $assignmentIds;
            if ($effectiveTembusanRow && filled($effectiveTembusanRow->assignment_id)) {
                $targetAssignmentIds = array_values(array_unique(array_merge($targetAssignmentIds, [(int) $effectiveTembusanRow->assignment_id])));
            }

            return $collection->contains(function ($item) use ($user, $targetAssignmentIds) {
                if ((int) $item->dibuat_oleh === (int) $user->id_karyawan) {
                    return true;
                }
                if (! empty($targetAssignmentIds) && in_array((int) $item->assignment_id, $targetAssignmentIds, true)) {
                    return true;
                }

                return false;
            });
        }

        $query = DisposisiSuratMasuk::query()
            ->where('surat_masuk_id', $suratMasuk->id_surat_masuk)
            ->whereIn('workflow_context', [
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_SURAT_MASUK,
                DisposisiSuratMasuk::WORKFLOW_TEMBUSAN_DISPOSISI,
            ])
            ->where('status', 'aktif');

        if (! $this->isSuperAdmin($user)) {
            $effectiveTembusanRow = $this->resolveEffectiveTembusanRecipientRowForUser($suratMasuk, $user);

            $targetAssignmentIds = $assignmentIds;
            if ($effectiveTembusanRow && filled($effectiveTembusanRow->assignment_id)) {
                $targetAssignmentIds = array_values(array_unique(array_merge($targetAssignmentIds, [(int) $effectiveTembusanRow->assignment_id])));
            }

            $query->where(function ($q) use ($user, $targetAssignmentIds): void {
                $q->where('dibuat_oleh', $user->id_karyawan);
                if (! empty($targetAssignmentIds)) {
                    $q->orWhereIn('assignment_id', $targetAssignmentIds);
                }
            });
        }

        return $query->exists();
    }

    private function hasActiveTembusanDisposisiForUser(SuratMasuk $suratMasuk, Karyawan $user, ?array $cachedAssignmentIds = null): bool
    {
        return $this->hasActiveDisposisiSuratForUser($suratMasuk, $user, $cachedAssignmentIds);
    }

    public function tembusanKeluar(Request $request): View|Response|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->tembusanKeluarDataTablesJson($request);
        }

        $initialData = $this->buildTembusanKeluarData($request, false);

        return response()
            ->view('surat.tembusan.keluar.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function tembusanKeluarDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildTembusanKeluarData($request));
    }

    public function buildTembusanKeluarData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $allowedAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));

        $baseQuery = SuratKeluar::query()
            ->whereIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_FINAL_DIBATALKAN]);

        // This menu represents outgoing tembusan only when an actual internal
        // row or legacy/custom recipient exists on the letter.
        $baseQuery->where(function ($query): void {
            $query->whereHas('tembusanSuratKeluar')
                ->orWhere(function ($custom) {
                    $custom->where(function ($q): void {
                        $q->whereNotNull('tembusan_internal')->where('tembusan_internal', '<>', '');
                    })->orWhere(function ($q): void {
                        $q->whereNotNull('tembusan_eksternal')->where('tembusan_eksternal', '<>', '');
                    });
                });
        });

        if (! $this->isSuperAdmin($user)) {
            $this->applyTembusanKeluarActorScope($baseQuery, $user);
        }

        $recordsTotal = (clone $baseQuery)->count('id_surat_keluar');

        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_surat_keluar.tanggal_surat', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor_surat', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tujuan_surat', 'like', "%{$searchValue}%");
            });
        }

        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $hasInternalRecipients = function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('tb_tembusan_suratkeluar as tsk_exist')
                    ->whereColumn('tsk_exist.id_surat_keluar', 'tb_surat_keluar.id_surat_keluar')
                    ->whereNotNull('tsk_exist.assignment_id');
            };

            $hasUnreadInternalRecipient = function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('tb_tembusan_suratkeluar as tsk')
                    ->leftJoin('tb_surat_masuk as sm', 'sm.surat_keluar_id', '=', 'tsk.id_surat_keluar')
                    ->leftJoin('tb_tembusan_suratmasuk as tsm', function ($join): void {
                        $join->on('tsm.id_surat_masuk', '=', 'sm.id_surat_masuk')
                            ->on('tsm.assignment_id', '=', 'tsk.assignment_id');
                    })
                    ->whereColumn('tsk.id_surat_keluar', 'tb_surat_keluar.id_surat_keluar')
                    ->whereNotNull('tsk.assignment_id')
                    ->where(function ($condition): void {
                        $condition->whereNull('tsm.id_tembusan_suratmasuk')
                            ->orWhereNull('tsm.dilihat_tembusan_at');
                    });
            };

            if ($actionFilter === 'read:read') {
                $filteredQuery->whereExists($hasInternalRecipients)
                    ->whereNotExists($hasUnreadInternalRecipient);
            } elseif ($actionFilter === 'read:unread') {
                $filteredQuery->whereExists($hasUnreadInternalRecipient);
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count('id_surat_keluar');
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            if ($length < 0) {
                $length = $recordsFiltered;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $suratList = $filteredQuery
            ->with([
                'pembuat.jabatan',
                'penandatangan.jabatan',
                'penandatangan.currentAssignment.jabatan',
                'penandatangan.latestValidAssignment.jabatan',
                'documentActors.assignment.jabatan',
                'tembusanSuratKeluar.assignment.jabatan',
                'documentRecipients',
                'penerima',
            ])
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('created_at')
            ->get();

        $pageSuratIds = $suratList->pluck('id_surat_keluar')->all();
        $allRecipientRows = DB::table('tb_tembusan_suratkeluar')
            ->whereIn('id_surat_keluar', $pageSuratIds)
            ->orderBy('created_at')
            ->orderBy('id_tembusan_suratkeluar')
            ->get()
            ->groupBy('id_surat_keluar');

        $allRecipientAssignmentIds = $allRecipientRows->flatten()
            ->pluck('assignment_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $allIncomingReadAssignmentIds = $allRecipientAssignmentIds->isEmpty() || empty($pageSuratIds)
            ? collect()
            : DB::table('tb_tembusan_suratmasuk as incoming_cc')
                ->join('tb_surat_masuk as incoming', 'incoming.id_surat_masuk', '=', 'incoming_cc.id_surat_masuk')
                ->whereIn('incoming.surat_keluar_id', $pageSuratIds)
                ->whereIn('incoming_cc.assignment_id', $allRecipientAssignmentIds->all())
                ->whereNotNull('incoming_cc.dilihat_tembusan_at')
                ->select(['incoming.surat_keluar_id', 'incoming_cc.assignment_id'])
                ->get()
                ->groupBy('surat_keluar_id');

        $rows = $suratList->map(function (SuratKeluar $surat) use ($allRecipientRows, $allIncomingReadAssignmentIds): array {
            $recipientRows = $allRecipientRows->get($surat->id_surat_keluar, collect());
            $incomingReadAssignmentIds = $allIncomingReadAssignmentIds->get($surat->id_surat_keluar, collect())
                ->pluck('assignment_id')
                ->map(fn ($id): int => (int) $id);

                $hasAssignedRecipient = $surat->tembusanSuratKeluar->contains(
                    fn ($tembusan): bool => filled($tembusan->assignment_id)
                );
                $hasLegacyCustomRecipient = collect([
                    $surat->tembusan_internal,
                    $surat->tembusan_eksternal,
                ])->contains(fn ($value): bool => trim((string) $value) !== '');
                $hasCustomOnlyRecipient = ! $hasAssignedRecipient
                    && ($surat->tembusanSuratKeluar->isNotEmpty() || $hasLegacyCustomRecipient);
                $internalRecipientRows = $recipientRows
                    ->filter(fn ($row): bool => filled($row->assignment_id))
                    ->values();
                $internalRecipientCount = $internalRecipientRows->count();
                $internalReadCount = $internalRecipientRows
                    ->filter(fn ($row): bool => $incomingReadAssignmentIds->contains((int) ($row->assignment_id ?? 0)))
                    ->count();
                // Status agregat index: HIJAU / Sudah Dibaca hanya jika SEMUA recipient
                // internal sudah membaca. MERAH / Belum Dibaca jika ada minimal 1 yang belum.
                // Recipient custom berstatus netral.
                $isSeen = $internalRecipientCount > 0
                    && $internalReadCount === $internalRecipientCount;
                $surat->setAttribute('tujuan_sudah_dilihat', $isSeen);
                $surat->setAttribute('document_presentation', (new SuratKeluarDocumentPresenter)->present($surat));

                $documentFields = $surat->getAttribute('document_presentation')['fields'] ?? [];

                $kepadaCollection = collect($documentFields['kepada'] ?? [])->filter()->values();
                $tujuanLabelHtml = '<div class="tembusan-keluar-target">'.$this->formatNumberedHtmlListFromCollection($kepadaCollection).'</div>';

                $penandatanganLabel = $documentFields['penandatangan'] ?? '-';

                $isCancelled = (string) ($surat->status_surat ?? '') === SuratKeluar::STATUS_FINAL_DIBATALKAN
                    || in_array(strtolower((string) ($surat->status_surat ?? '')), ['batal', 'dibatalkan'], true);

                $seenLabel = $isCancelled ? 'Dokumen dibatalkan' : ($isSeen ? 'Sudah dilihat' : 'Belum dilihat');
                $tgl = $surat->tanggal_surat;

                $eyeClass = $isCancelled ? 'btn-danger' : ($hasCustomOnlyRecipient ? 'btn-secondary' : ($isSeen ? 'btn-success' : 'btn-danger'));
                $eyeTitle = $isCancelled ? 'Dokumen telah dibatalkan' : ($hasCustomOnlyRecipient ? 'Penerima custom, tidak ada status baca' : $seenLabel);
                $actionHtml = '<div class="tembusan-keluar-action-group">'
                    .'<a href="'.route('surat.tembusan.keluar.show', $surat->id_surat_keluar).'" class="btn btn-sm '.$eyeClass.'" title="'.e($eyeTitle).'" aria-label="'.e($eyeTitle).'"><i class="fas fa-eye"></i></a>'
                    .'<a href="'.route('surat.tembusan.keluar.download.pdf', $surat->id_surat_keluar).'" class="btn btn-sm btn-outline-primary" title="Download PDF cetak" aria-label="Download PDF cetak"><i class="fas fa-download"></i></a>'
                    .'</div>';

                $numberHtml = '<div class="tembusan-keluar-number" title="'.e($surat->nomor_surat ?? 'DRAFT').'">'.e($surat->nomor_surat ?? 'DRAFT').'</div>';
                if ($isCancelled) {
                    $numberHtml .= '<span class="badge badge-danger mt-1">DIBATALKAN</span>';
                }

                return [
                    'date' => e(optional($tgl)->format('d-m-Y') ?? '-'),
                    'date_order' => optional($tgl)->format('Y-m-d H:i:s') ?? '',
                    'date_raw' => optional($tgl)->format('Y-m-d') ?? '',
                    'number' => $numberHtml,
                    'subject' => e($surat->perihal ?? '-'),
                    'to' => $tujuanLabelHtml,
                    'signer' => nl2br(e($penandatanganLabel)),
                    'action' => $actionHtml,
                    'read_status' => $hasCustomOnlyRecipient ? 'not_applicable' : ($isSeen ? 'read' : 'unread'),
                    'recipient_statuses' => $recipientRows->map(fn ($row): array => [
                        'tembusan_id' => (int) $row->id_tembusan_suratkeluar,
                        'assignment_id' => (int) $row->assignment_id,
                        'read' => $incomingReadAssignmentIds->contains((int) ($row->assignment_id ?? 0)),
                    ])->values()->all(),
                ];
            });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->values()->all(),
        ];
    }

    public function exportTembusanKeluarExcel()
    {
        $tembusanKeluar = $this->tembusanKeluarExportRows();
        $rows = $tembusanKeluar->map(fn ($surat) => [
            optional($surat->tanggal_surat)->format('d/m/Y') ?? '-',
            $surat->nomor_surat ?? '-',
            $surat->perihal ?? '-',
            collect($surat->document_presentation['fields']['kepada'] ?? [])->implode("\n") ?: '-',
            $surat->document_presentation['fields']['penandatangan'] ?? '-',
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Surat', 'Perihal', 'Kepada', 'Dari']), 'tembusan_surat_keluar_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportTembusanKeluarPdf(): Response
    {
        $tembusanKeluar = $this->tembusanKeluarExportRows();
        $pdf = Pdf::loadView('surat.tembusan.keluar.export-pdf', compact('tembusanKeluar'))->setPaper('A4', 'landscape');

        return $pdf->stream('tembusan_surat_keluar.pdf');
    }

    public function downloadTembusanKeluarPdf(int $id): \Symfony\Component\HttpFoundation\Response
    {
        $surat = $this->tembusanKeluarExportRows()
            ->first(fn (SuratKeluar $item): bool => (int) $item->id_surat_keluar === $id);

        abort_unless($surat, 404);

        $storedPdf = app(StoredSuratFileService::class)->resolveFinalPdf($surat);
        abort_unless($storedPdf, 404, 'File PDF surat keluar tidak ditemukan di storage.');

        return response()->download(
            $storedPdf['absolute_path'],
            $storedPdf['filename'],
            ['Content-Type' => $storedPdf['mime_type']]
        );
    }

    public function showTembusanKeluar(int $id): View|RedirectResponse
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        $surat = SuratKeluar::with([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'pemeriksaRelasi.assignment.jabatan',
            'penandatangan.jabatan',
            'penandatanganLain.jabatan',
            'kodeNaskah',
            'kodeArsip',
            'lampiranFile',
            'penerima',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.karyawan',
            'tembusanSuratKeluar.karyawan',
            'tembusanKaryawan.jabatan',
            'catatan.karyawan.jabatan',
            'suratMasuk',
        ])->where('id_surat_keluar', $id)->firstOrFail();

        if (! $this->canViewTembusanKeluar($surat, $user)) {
            return $this->redirectBackWithWarning(
                'surat.tembusan.keluar',
                'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
            );
        }

        $historyDetails = app(DisposisiHistoryService::class)->forSuratMasuk(
            collect($surat->suratMasuk ?? [])->first()
        );

        // Detail uses the same recipient source as the index: read activity is
        // recorded on the paired incoming tembusan, never on the outgoing row.
        $recipientRows = $surat->tembusanSuratKeluar;
        $recipientAssignmentIds = $recipientRows
            ->pluck('assignment_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
        $incomingRecipientReads = $recipientAssignmentIds->isEmpty()
            ? collect()
            : DB::table('tb_tembusan_suratmasuk as incoming_cc')
                ->join('tb_surat_masuk as incoming', 'incoming.id_surat_masuk', '=', 'incoming_cc.id_surat_masuk')
                ->where('incoming.surat_keluar_id', $surat->id_surat_keluar)
                ->whereIn('incoming_cc.assignment_id', $recipientAssignmentIds->all())
                ->get(['incoming_cc.assignment_id', 'incoming_cc.dilihat_tembusan_at']);

        $recipientStatuses = $recipientRows
            ->sortBy(fn ($row) => [
                optional($row->created_at)->timestamp ?? 0,
                (int) ($row->id_tembusan_suratkeluar ?? 0),
            ])
            ->map(function ($row) use ($incomingRecipientReads): array {
                $readAt = $incomingRecipientReads
                    ->filter(fn ($incoming): bool => (int) $incoming->assignment_id === (int) $row->assignment_id)
                    ->pluck('dilihat_tembusan_at')
                    ->filter()
                    ->max();

                return [
                    'label' => $row->assignment?->displayJabatanLabel()
                        ?? $row->display_label
                        ?? $row->manual_label
                        ?? $row->nama_snapshot
                        ?? $row->karyawan?->nama_karyawan
                        ?? '-',
                    'read' => $readAt !== null,
                    'read_at' => $readAt,
                    'custom' => false,
                ];
            })->values();

        // Legacy/manual recipients are stored on the surat itself and have no
        // incoming tembusan row, so show them with a neutral read state.
        $customLabels = collect([
            $surat->tembusan_internal,
            $surat->tembusan_eksternal,
        ])->flatMap(fn ($value) => preg_split('/\r\n|\r|\n/', trim((string) $value)) ?: [])
            ->map(fn ($label): string => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', trim((string) $label))))
            ->filter()
            ->reject(fn ($label) => $recipientStatuses->contains(fn ($row): bool => $row['label'] === $label))
            ->map(fn ($label): array => [
                'label' => $label,
                'read' => false,
                'read_at' => null,
                'custom' => true,
            ]);
        $recipientStatuses = $recipientStatuses->concat($customLabels)->values()->all();

        if ($recipientStatuses === []) {
            return $this->redirectBackWithWarning(
                'surat.tembusan.keluar',
                'Surat ini tidak memiliki penerima tembusan.'
            );
        }

        return view('surat.tembusan.keluar.show', [
            'surat' => $surat,
            'documentPresentation' => (new SuratKeluarDocumentPresenter)->present($surat),
            'recipientStatuses' => $recipientStatuses,
            'historyDetails' => $historyDetails,
        ]);
    }

    /**
     * Resolve one recipient in strict priority order: direct, then secretary monitoring.
     */
    private function resolveTembusanKeluarRecipientForUser(
        int $suratKeluarId,
        Karyawan $user,
        array $activeAssignmentIds,
        array $allowedAssignmentIds,
        array $superiorUserIds
    ): ?object {
        $directRow = $this->resolveDirectTembusanKeluarRecipientForUser(
            $suratKeluarId,
            $user,
            $activeAssignmentIds
        );

        if ($directRow) {
            return $directRow;
        }

        if (! $user->isSekretaris()) {
            return null;
        }

        $monitoringAssignmentIds = array_values(array_diff($allowedAssignmentIds, $activeAssignmentIds));
        foreach ($monitoringAssignmentIds as $assignmentId) {
            $row = DB::table('tb_tembusan_suratkeluar')
                ->where('id_surat_keluar', $suratKeluarId)
                ->where('assignment_id', (int) $assignmentId)
                ->whereNotNull('assignment_id')
                ->first();

            if ($row) {
                return $row;
            }
        }

        foreach ($superiorUserIds as $superiorUserId) {
            $row = DB::table('tb_tembusan_suratkeluar')
                ->where('id_surat_keluar', $suratKeluarId)
                ->where('id_karyawan', (int) $superiorUserId)
                ->whereNotNull('assignment_id')
                ->first();

            if ($row) {
                return $row;
            }
        }

        return null;
    }

    private function applyTembusanKeluarActorScope(Builder $query, Karyawan $user): void
    {
        $allowedUserIds = [(int) $user->id_karyawan];
        if ($user->isSekretaris()) {
            $allowedUserIds = array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris());
        }
        $allowedUserIds = array_values(array_unique(array_filter(array_map('intval', $allowedUserIds))));
        $assignmentIds = $this->suratMasukAssignmentAccessIds($user);

        $query->where(function ($q) use ($allowedUserIds, $assignmentIds): void {
            $q->whereIn('pembuat_id', $allowedUserIds)
                ->orWhereIn('penandatangan_id', $allowedUserIds)
                ->orWhereIn('penandatangan_lain_id', $allowedUserIds);

            if ($assignmentIds !== [] && Schema::hasTable('tb_document_actors')) {
                // Ownership is limited to creator/signer actor rows. Reviewer,
                // recipient, and tembusan assignments do not own this menu.
                $q->orWhereHas('documentActors', function ($actor) use ($assignmentIds): void {
                    $actor->whereIn('actor_role', [
                        DocumentActor::ROLE_CREATOR,
                        DocumentActor::ROLE_SIGNER,
                    ])->whereIn('assignment_id', $assignmentIds);
                });
            }
        });
    }

    private function resolveDirectTembusanKeluarRecipientForUser(
        int $suratKeluarId,
        Karyawan $user,
        array $activeAssignmentIds
    ): ?object {
        $rowByKaryawan = DB::table('tb_tembusan_suratkeluar')
            ->where('id_surat_keluar', $suratKeluarId)
            ->where('id_karyawan', (int) $user->id_karyawan)
            ->first();

        if ($rowByKaryawan) {
            return $rowByKaryawan;
        }

        foreach ($activeAssignmentIds as $assignmentId) {
            $row = DB::table('tb_tembusan_suratkeluar')
                ->where('id_surat_keluar', $suratKeluarId)
                ->where('assignment_id', (int) $assignmentId)
                ->where(function ($q) use ($user): void {
                    $q->whereNull('id_karyawan')
                        ->orWhere('id_karyawan', 0)
                        ->orWhere('id_karyawan', (int) $user->id_karyawan);
                })
                ->whereNotNull('assignment_id')
                ->first();

            if ($row) {
                return $row;
            }
        }

        return null;
    }

    private function canViewTembusanKeluar(SuratKeluar $surat, Karyawan $user): bool
    {
        $hasTembusan = $surat->tembusanSuratKeluar()->exists()
            || trim((string) ($surat->tembusan_internal ?? '')) !== ''
            || trim((string) ($surat->tembusan_eksternal ?? '')) !== '';

        if ($this->isSuperAdmin($user)) {
            return $hasTembusan;
        }

        if (! $hasTembusan) {
            return false;
        }

        $query = SuratKeluar::query()->whereKey($surat->getKey());
        $this->applyTembusanKeluarActorScope($query, $user);

        return $query->exists();
    }

    private function monitoredTembusanKeluarAssignmentIds(SuratKeluar $surat, Karyawan $user): array
    {
        if (! $user->isSekretaris()) {
            return [];
        }

        $allowedAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        return $surat->tembusanSuratKeluar()
            ->whereIn('assignment_id', array_values(array_diff($allowedAssignmentIds, $activeAssignmentIds)))
            ->pluck('assignment_id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->unique()
            ->values()
            ->all();
    }

    public function tembusanDisposisi(Request $request): View|Response|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->tembusanDisposisiDataTablesJson($request);
        }

        $initialData = $this->buildTembusanDisposisiData($request, false);

        return response()
            ->view('surat.tembusan.disposisi.index', [
                'initialRows' => $initialData['data'] ?? [],
                'recordsTotal' => $initialData['recordsTotal'] ?? 0,
                'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function tembusanDisposisiDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildTembusanDisposisiData($request));
    }

    public function buildTembusanDisposisiData(Request $request, ?bool $paginate = null): array
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $user->loadMissing('level');
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);

        $all = $this->tembusanDisposisiQueryForUser($user)->get();

        $parentDisposisiIds = $all->pluck('disposisi_suratmasuk_id')->filter()->unique()->all();
        $existingFollowUps = [];
        $existingFollowUpParentIds = [];
        if (! empty($parentDisposisiIds) && Schema::hasTable('tb_disposisi_suratmasuk')) {
            $followUpRows = DisposisiSuratMasuk::query()
                ->whereIn('parent_disposisi_id', $parentDisposisiIds)
                ->where('status', 'aktif')
                ->select(['parent_disposisi_id', 'assignment_id'])
                ->get();

            $existingFollowUps = $followUpRows
                ->groupBy(fn ($item): string => (int) $item->parent_disposisi_id . '_' . (int) ($item->assignment_id ?? 0))
                ->toArray();

            if (! empty($activeAssignmentIds)) {
                $existingFollowUpParentIds = $followUpRows
                    ->filter(fn ($item) => in_array((int) ($item->assignment_id ?? 0), $activeAssignmentIds, true))
                    ->pluck('parent_disposisi_id')
                    ->map(fn ($id): int => (int) $id)
                    ->flip()
                    ->toArray();
            }
        }

        $inboxParentIds = [];
        if (! empty($parentDisposisiIds) && ! empty($activeAssignmentIds) && Schema::hasTable('tb_document_inbox')) {
            $inboxParentIds = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
                ->where('inbox_role', DocumentInbox::ROLE_DISPOSITION_CC)
                ->where('origin_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
                ->whereIn('origin_id', $parentDisposisiIds)
                ->whereIn('recipient_assignment_id', $activeAssignmentIds)
                ->pluck('origin_id')
                ->map(fn ($id): int => (int) $id)
                ->flip()
                ->toArray();
        }

        $isSuperAdmin = $this->isSuperAdmin($user);
        $hasActiveDescendants = ! $isSuperAdmin && ! empty($activeAssignmentIds) && $this->hasActiveDescendantAssignment($user);

        $all->each(function (TembusanDisposisiSuratMasuk $tembusan) use (
            $user,
            $activeAssignmentIds,
            $existingFollowUps,
            $existingFollowUpParentIds,
            $inboxParentIds,
            $hasActiveDescendants
        ): void {
            $disposisiSurat = $tembusan->disposisiSuratMasuk;
            $tembusan->disposisiSuratMasuk?->setAttribute(
                'pembuat_label',
                $this->disposisiAssignmentLabel(
                    $disposisiSurat->assignment_snapshot,
                    $disposisiSurat->pembuat_jabatan_snapshot
                        ?: $disposisiSurat->pembuat?->jabatan?->nama_jabatan
                )
            );

            $detail = $disposisiSurat?->detail?->sortBy('id_disposisi_suratmasuk_detail')->first();
            if (! $detail && $disposisiSurat) {
                $detail = new DisposisiSuratMasukDetail;
                $detail->forceFill(['disposisi_suratmasuk_id' => (int) $disposisiSurat->getKey()]);
            }

            $parentDispId = $detail instanceof DisposisiSuratMasukDetail ? (int) $detail->disposisi_suratmasuk_id : 0;
            $tembusanAssignId = (int) ($tembusan->assignment_id ?? 0);
            $hasFollowUpKey = $parentDispId . '_' . $tembusanAssignId;

            $canCreateFollowUp = $hasActiveDescendants
                && $parentDispId > 0
                && isset($inboxParentIds[$parentDispId])
                && ! isset($existingFollowUpParentIds[$parentDispId]);

            $tembusan->setAttribute('can_create_follow_up', $canCreateFollowUp);
            $tembusan->setAttribute(
                'is_secretary_monitoring',
                $user->isSekretaris()
                    && ! in_array($tembusanAssignId, $activeAssignmentIds, true)
            );
            $tembusan->setAttribute(
                'has_follow_up',
                $detail instanceof DisposisiSuratMasukDetail
                    && isset($existingFollowUps[$hasFollowUpKey])
            );
        });

        $recordsTotal = $all->count();

        $searchValue = trim((string) $request->input('search.value', ''));
        $actionFilter = trim((string) $request->input('action_filter', ''));

        $filtered = $all;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        $filtered = DatePeriodFilterHelper::applyToCollection(
            $filtered,
            fn (TembusanDisposisiSuratMasuk $t) => $t->disposisiSuratMasuk?->tanggal_mulai ?? $t->created_at,
            $datePeriod,
            $startDate,
            $endDate
        );

        if ($searchValue !== '') {
            $filtered = $filtered->filter(function (TembusanDisposisiSuratMasuk $t) use ($searchValue): bool {
                $disposisi = $t->disposisiSuratMasuk;
                $surat = $disposisi?->suratMasuk;
                $haystack = implode(' ', [
                    $surat?->nomor_surat ?? '',
                    $surat?->perihal ?? '',
                    $disposisi?->getAttribute('pembuat_label') ?? '',
                ]);

                return stripos($haystack, $searchValue) !== false;
            });
        }

        if ($actionFilter !== '') {
            $filtered = $filtered->filter(function (TembusanDisposisiSuratMasuk $t) use ($actionFilter): bool {
                $sudahDilihat = filled($t->dilihat_at);
                if ($actionFilter === 'read:read') {
                    return $sudahDilihat;
                }
                if ($actionFilter === 'read:unread') {
                    return ! $sudahDilihat;
                }

                return true;
            });
        }

        // 2-Group priority sorting: Group 1 (Belum Dibaca & Belum Disposisi) first, then Group 2
        $filtered = $filtered->sort(function (TembusanDisposisiSuratMasuk $a, TembusanDisposisiSuratMasuk $b): int {
            $aUnread = ! filled($a->dilihat_at);
            $bUnread = ! filled($b->dilihat_at);
            $aUndone = ! (bool) ($a->getAttribute('has_follow_up') ?? false);
            $bUndone = ! (bool) ($b->getAttribute('has_follow_up') ?? false);

            $aPrio = ($aUnread && $aUndone) ? 1 : 2;
            $bPrio = ($bUnread && $bUndone) ? 1 : 2;

            if ($aPrio !== $bPrio) {
                return $aPrio <=> $bPrio;
            }

            $aDate = $a->disposisiSuratMasuk?->tanggal_mulai ?? $a->created_at;
            $bDate = $b->disposisiSuratMasuk?->tanggal_mulai ?? $b->created_at;
            $aTs = $aDate ? (is_string($aDate) ? strtotime($aDate) : $aDate->getTimestamp()) : 0;
            $bTs = $bDate ? (is_string($bDate) ? strtotime($bDate) : $bDate->getTimestamp()) : 0;

            if ($aTs !== $bTs) {
                return $bTs <=> $aTs;
            }

            return ((int) $b->id_tembusan_disposisi_suratmasuk) <=> ((int) $a->id_tembusan_disposisi_suratmasuk);
        })->values();

        $recordsFiltered = $filtered->count();
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $page = $length > 0 ? $filtered->values()->slice($start, $length) : $filtered->values();
        } else {
            $page = $filtered->values();
        }

        $rows = $page->map(function (TembusanDisposisiSuratMasuk $tembusan): array {
            $disposisiSurat = $tembusan->disposisiSuratMasuk;
            $suratMasuk = $disposisiSurat?->suratMasuk;
            $pembuatLabel = $disposisiSurat?->getAttribute('pembuat_label') ?? '-';
            $sudahDilihat = filled($tembusan->dilihat_at);
            $statusLabel = $sudahDilihat ? 'Sudah dilihat' : 'Belum dilihat';
            $statusBtnClass = $sudahDilihat ? 'btn-success' : 'btn-danger';
            $canCreateFollowUp = (bool) ($tembusan->getAttribute('can_create_follow_up') ?? false);
            $hasFollowUp = (bool) ($tembusan->getAttribute('has_follow_up') ?? false);
            $isSecretaryMonitoring = (bool) ($tembusan->getAttribute('is_secretary_monitoring') ?? false);

            $tgl = $disposisiSurat?->tanggal_mulai ?? $tembusan->created_at;
            $tglStr = $tgl ? (is_string($tgl) ? str_replace('-', '-<wbr>', e(Carbon::parse($tgl)->format('d-m-Y'))) : str_replace('-', '-<wbr>', e($tgl->format('d-m-Y')))) : '-';
            $tglOrder = $tgl ? (is_string($tgl) ? $tgl : $tgl->format('Y-m-d H:i:s')) : '';
            $tglRaw = $tgl ? (is_string($tgl) ? substr($tgl, 0, 10) : $tgl->format('Y-m-d')) : '';

            if ($suratMasuk) {
                if ($hasFollowUp) {
                    $followUpBtn = '<button type="button" class="btn btn-sm btn-success" title="Sudah ditindaklanjuti" data-toggle="modal" data-target="#modalTembusanDisposisiDone"><i class="fas fa-share-square"></i></button>';
                } elseif ($canCreateFollowUp && ! $isSecretaryMonitoring) {
                    $followUpBtn = '<a href="'.route('surat.disposisi.masuk.create', [
                        'suratMasuk' => $suratMasuk->id_surat_masuk,
                        'workflow_context' => 'tembusan_disposisi',
                        'parent_disposisi_id' => $disposisiSurat->id_disposisi_suratmasuk,
                        'return_url' => route('surat.tembusan.disposisi'),
                    ]).'" class="btn btn-sm btn-danger" title="Buat tembusan disposisi"><i class="fas fa-share-square"></i></a>';
                } elseif ($isSecretaryMonitoring) {
                    $followUpBtn = '<a href="'.route('surat.tembusan.disposisi.recipient.show', $tembusan->id_tembusan_disposisi_suratmasuk).'" class="btn btn-sm '.($hasFollowUp ? 'btn-success' : 'btn-danger').'"><i class="fas fa-share-square"></i></a>';
                } else {
                    $followUpBtn = '<button type="button" class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#modalTembusanDisposisiUnavailable"><i class="fas fa-share-square"></i></button>';
                }

                $actionHtml = '<div class="tembusan-disposisi-action-group">'
                    .'<a href="'.route('surat.tembusan.disposisi.recipient.show', $tembusan->id_tembusan_disposisi_suratmasuk).'" class="btn btn-sm '.$statusBtnClass.'" title="'.e($statusLabel).'"><i class="fas fa-eye"></i></a>'
                    .$followUpBtn
                    .'<a href="'.route('surat.tembusan.disposisi.download.pdf', $tembusan->id_tembusan_disposisi_suratmasuk).'" class="btn btn-sm btn-outline-primary" title="Download PDF"><i class="fas fa-download"></i></a>'
                    .'</div>';
            } else {
                $actionHtml = '<div class="tembusan-disposisi-action-group"><button class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-eye"></i></button><button class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-download"></i></button></div>';
            }

            return [
                'date' => $tglStr,
                'date_order' => $tglOrder,
                'date_raw' => $tglRaw,
                'number' => e($suratMasuk?->nomor_surat ?? '-'),
                'subject' => '<div title="'.e($suratMasuk?->perihal ?? '-').'">'.e($suratMasuk?->perihal ?? '-').'</div>',
                'from' => '<div>'.e($pembuatLabel).'</div>',
                'status' => '<span>'.e($statusLabel).'</span>',
                'action' => $actionHtml,
                'read_status' => $sudahDilihat ? 'read' : 'unread',
            ];
        })->values();

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->values()->all(),
        ];
    }

    public function exportTembusanDisposisiExcel()
    {
        $tembusanDisposisi = $this->tembusanDisposisiExportRows();
        $rows = $tembusanDisposisi->map(fn (TembusanDisposisiSuratMasuk $tembusan) => [
            optional($tembusan->disposisiSuratMasuk?->tanggal_mulai ?? $tembusan->created_at)->format('d/m/Y') ?? '-',
            $tembusan->disposisiSuratMasuk?->suratMasuk?->nomor_surat ?? '-',
            $tembusan->disposisiSuratMasuk?->suratMasuk?->perihal ?? '-',
            $tembusan->disposisiSuratMasuk?->pembuat_label
                ?? $this->disposisiAssignmentLabel(
                    $tembusan->disposisiSuratMasuk?->assignment_snapshot,
                    $tembusan->disposisiSuratMasuk?->pembuat_jabatan_snapshot
                        ?: $tembusan->disposisiSuratMasuk?->pembuat?->jabatan?->nama_jabatan
                ),
            $tembusan->dilihat_at ? 'Sudah dilihat' : 'Belum dilihat',
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Surat', 'Perihal', 'Dari', 'Status']), 'tembusan_disposisi_surat_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportTembusanDisposisiPdf(): Response
    {
        $tembusanDisposisi = $this->tembusanDisposisiExportRows();
        $pdf = Pdf::loadView('surat.tembusan.disposisi.export-pdf', compact('tembusanDisposisi'))->setPaper('A4', 'landscape');

        return $pdf->stream('tembusan_disposisi_surat.pdf');
    }

    public function downloadTembusanDisposisiPdf(TembusanDisposisiSuratMasuk $tembusanDisposisi): \Symfony\Component\HttpFoundation\Response
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $tembusanRow = $this->tembusanDisposisiQueryForUser($user)
            ->whereKey($tembusanDisposisi->getKey())
            ->first();

        abort_unless($tembusanRow, 404);

        $tembusanRow->disposisiSuratMasuk?->setAttribute(
            'pembuat_label',
            $this->disposisiAssignmentLabel(
                $tembusanRow->disposisiSuratMasuk->assignment_snapshot,
                $tembusanRow->disposisiSuratMasuk->pembuat_jabatan_snapshot
                    ?: $tembusanRow->disposisiSuratMasuk->pembuat?->jabatan?->nama_jabatan
            )
        );

        $disposisi = $tembusanRow->disposisiSuratMasuk;
        abort_unless($disposisi, 404);

        return app(StoredSuratFileService::class)->downloadDisposisiFiles($disposisi);
    }

    private function keluarExportRows(): Collection
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $query = SuratKeluar::query()
            ->with(['pembuat.jabatan', 'penandatangan.jabatan', 'documentActors'])
            ->whereIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_FINAL_DIBATALKAN]);

        if (! $this->isSuperAdmin($user)) {
            $userId = (int) $user->id_karyawan;
            $userAssignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
            $superiorUserIds = $user->isSekretaris()
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedUserIds = array_values(array_unique(array_merge([$userId], $superiorUserIds)));

            $query->where(function ($q) use ($allowedUserIds, $userAssignmentAccessIds): void {
                $q->whereIn('pembuat_id', $allowedUserIds)
                    ->orWhereIn('pemeriksa_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_id', $allowedUserIds)
                    ->orWhereIn('penandatangan_lain_id', $allowedUserIds);

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $q->orWhereHas('pemeriksaRelasi', function ($subQuery) use ($allowedUserIds): void {
                        $subQuery->whereIn('karyawan_id', $allowedUserIds);
                    });
                }

                if (! empty($userAssignmentAccessIds) && Schema::hasTable('tb_document_actors')) {
                    $q->orWhereHas('documentActors', function ($actorQuery) use ($userAssignmentAccessIds): void {
                        $actorQuery->whereIn('assignment_id', $userAssignmentAccessIds);
                    });
                }
            });
        }

        return $query->orderByDesc('tanggal_surat')->get()->each(function (SuratKeluar $surat): void {
            $surat->setAttribute(
                'document_presentation',
                (new SuratKeluarDocumentPresenter)->present($surat)
            );
        });
    }

    private function tembusanKeluarExportRows(): Collection
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $query = SuratKeluar::query()
            ->with(['pembuat.jabatan', 'penandatangan.jabatan'])
            ->whereIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_FINAL_DIBATALKAN])
            ->where(function ($q): void {
                $q->whereHas('tembusanSuratKeluar')
                    ->orWhere(function ($custom) {
                        $custom->where(function ($sub): void {
                            $sub->whereNotNull('tembusan_internal')->where('tembusan_internal', '<>', '');
                        })->orWhere(function ($sub): void {
                            $sub->whereNotNull('tembusan_eksternal')->where('tembusan_eksternal', '<>', '');
                        });
                    });
            });

        if (! $this->isSuperAdmin($user)) {
            $this->applyTembusanKeluarActorScope($query, $user);
        }

        return $query->orderByDesc('tanggal_surat')->get()->each(function (SuratKeluar $surat): void {
            $surat->setAttribute(
                'document_presentation',
                (new SuratKeluarDocumentPresenter)->present($surat)
            );
        });
    }

    private function tembusanDisposisiExportRows(): Collection
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        return $this->tembusanDisposisiQueryForUser($user)->get()->each(function (TembusanDisposisiSuratMasuk $tembusan): void {
            $tembusan->disposisiSuratMasuk?->setAttribute(
                'pembuat_label',
                $this->disposisiAssignmentLabel(
                    $tembusan->disposisiSuratMasuk->assignment_snapshot,
                    $tembusan->disposisiSuratMasuk->pembuat_jabatan_snapshot
                        ?: $tembusan->disposisiSuratMasuk->pembuat?->jabatan?->nama_jabatan
                )
            );
        });
    }

    private function tembusanDisposisiQueryForUser(Karyawan $user): Builder
    {
        $query = TembusanDisposisiSuratMasuk::query()
            ->with([
                'disposisiSuratMasuk.pembuat.jabatan',
                'disposisiSuratMasuk.detail',
                'disposisiSuratMasuk.suratMasuk.tujuan.jabatan',
            ])
            ->orderByDesc('created_at');

        if ($this->isSuperAdmin($user)) {
            return $query;
        }

        $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([(int) $user->id_karyawan], $superiorUserIds))));

        $hasAssignmentCol = Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id');
        $hasKaryawanCol = Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'id_karyawan');
        $hasInboxTable = Schema::hasTable('tb_document_inbox');

        $inboxDisposisiIds = [];
        if ($hasInboxTable && ! empty($assignmentAccessIds)) {
            $inboxDisposisiIds = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
                ->whereIn('recipient_assignment_id', $assignmentAccessIds)
                ->pluck('origin_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->all();
        }

        return $query->where(function (Builder $sub) use (
            $assignmentAccessIds,
            $allowedUserIds,
            $hasAssignmentCol,
            $hasKaryawanCol,
            $hasActiveAssignment,
            $hasInboxTable,
            $inboxDisposisiIds
        ): void {
            if ($hasAssignmentCol && ! empty($assignmentAccessIds)) {
                $sub->whereIn('assignment_id', $assignmentAccessIds);
                if ($hasActiveAssignment) {
                    $sub->orWhere(function ($fallbackQ) use ($allowedUserIds): void {
                        $fallbackQ->whereNull('assignment_id')
                            ->whereIn('id_karyawan', $allowedUserIds);
                    });
                } else {
                    $sub->orWhereIn('id_karyawan', $allowedUserIds);
                }
            } elseif ($hasInboxTable && $hasActiveAssignment) {
                if (! empty($inboxDisposisiIds)) {
                    $sub->whereIn('disposisi_suratmasuk_id', $inboxDisposisiIds);
                }
                $sub->orWhere(function ($legacyQ) use ($allowedUserIds): void {
                    $legacyQ->whereIn('id_karyawan', $allowedUserIds)
                        ->whereNotExists(function ($inboxSub): void {
                            $inboxSub->selectRaw('1')
                                ->from('tb_document_inbox')
                                ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
                                ->whereColumn('origin_id', 'tb_tembusan_disposisi_suratmasuk.disposisi_suratmasuk_id');
                        });
                });
            } elseif ($hasKaryawanCol) {
                $sub->whereIn('id_karyawan', $allowedUserIds);
            }
        });
    }

    public function showTembusanDisposisi(DisposisiSuratMasukDetail $disposisiSuratDetail): View|RedirectResponse
    {
        return $this->renderTembusanDisposisiDetail($disposisiSuratDetail);
    }

    public function showTembusanDisposisiRecipient(
        TembusanDisposisiSuratMasuk $tembusanDisposisi
    ): View|RedirectResponse {
        $disposisiSurat = $tembusanDisposisi->disposisiSuratMasuk()->firstOrFail();
        $detail = $disposisiSurat->detail()
            ->orderBy('id_disposisi_suratmasuk_detail')
            ->first();

        if (! $detail) {
            $detail = new DisposisiSuratMasukDetail;
            $detail->forceFill([
                'disposisi_suratmasuk_id' => (int) $disposisiSurat->id_disposisi_suratmasuk,
                'status_detail' => $tembusanDisposisi->dilihat_at ? 'dibaca' : 'didisposisi',
                'tanggal' => $disposisiSurat->tanggal_mulai?->toDateString(),
                'created_at' => $disposisiSurat->created_at,
                'updated_at' => $disposisiSurat->updated_at,
            ]);
            $detail->setRelation('disposisiSuratMasuk', $disposisiSurat);
            $detail->setAttribute('header_only', true);
        }

        return $this->renderTembusanDisposisiDetail($detail, $tembusanDisposisi);
    }

    private function renderTembusanDisposisiDetail(
        DisposisiSuratMasukDetail $disposisiSuratDetail,
        ?TembusanDisposisiSuratMasuk $selectedTembusanDisposisi = null
    ): View|RedirectResponse {
        /** @var Karyawan $user */
        $user = Auth::user();
        $headerOnly = (bool) $disposisiSuratDetail->getAttribute('header_only');

        $relationsToLoad = [
            'kepada.jabatan',
            'perintah',
            'disposisiSuratMasuk.pembuat.jabatan',
            'disposisiSuratMasuk.urgensiDisposisi',
            'disposisiSuratMasuk.detail.kepada.jabatan',
            'disposisiSuratMasuk.detail.perintah',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.karyawan.jabatan',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.perintah',
            'disposisiSuratMasuk.suratMasuk.tujuan.jabatan',
            'disposisiSuratMasuk.suratMasuk.diinputOleh.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.lampiranFile',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.assignmentType',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.jabatan',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.tembusanSuratKeluar.assignment.karyawan',
            'disposisiSuratMasuk.suratMasuk.suratKeluar.catatan.karyawan.jabatan',
        ];

        if (Schema::hasTable('tb_surat_masuk_lampiran')) {
            $relationsToLoad[] = 'disposisiSuratMasuk.suratMasuk.lampiranFile';
        }

        $disposisiSuratDetail->load($relationsToLoad);

        $disposisiSurat = $disposisiSuratDetail->disposisiSuratMasuk;
        $documentPresentation = $disposisiSurat?->suratMasuk
            ? (new SuratDocumentPresenter)->forSuratMasuk($disposisiSurat->suratMasuk)
            : null;

        if (! Schema::hasTable('tb_surat_masuk_lampiran') && $disposisiSurat?->suratMasuk) {
            $disposisiSurat->suratMasuk->setRelation('lampiranFile', collect());
        }

        if (! $this->canViewTembusanDisposisi($disposisiSuratDetail, $user)) {
            return $this->redirectBackWithWarning(
                'surat.tembusan.disposisi',
                'Anda tidak memiliki akses ke dokumen ini. Silakan hubungi administrator jika diperlukan.'
            );
        }

        $tembusanRows = $disposisiSurat?->tembusanDisposisiSuratMasuk ?? collect();
        $activeAssignmentIds = $this->suratMasukAssignmentAccessIds($user);
        $userId = (int) $user->id_karyawan;
        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));
        $hasAssignmentCol = Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id');

        $tembusanDisposisiRow = $selectedTembusanDisposisi
            ?? $tembusanRows->first(
                fn (TembusanDisposisiSuratMasuk $row): bool => in_array((int) ($row->id_karyawan ?? 0), $allowedUserIds, true)
                    || ($hasAssignmentCol && in_array((int) ($row->assignment_id ?? 0), $activeAssignmentIds, true))
            );

        $allowedTembusanAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);

        if ($selectedTembusanDisposisi && ! $this->isSuperAdmin($user)) {
            $isAllowedKaryawan = in_array((int) ($selectedTembusanDisposisi->id_karyawan ?? 0), $allowedUserIds, true);
            $isAllowedAssignment = $hasAssignmentCol && in_array((int) ($selectedTembusanDisposisi->assignment_id ?? 0), $allowedTembusanAssignmentIds, true);

            if (! $isAllowedKaryawan && ! $isAllowedAssignment) {
                return $this->redirectBackWithWarning(
                    'surat.tembusan.disposisi',
                    'Tembusan disposisi tersebut bukan bagian dari inbox Anda.'
                );
            }
        }

        $isDirectTembusanRecipient = $tembusanDisposisiRow
            && (
                (int) ($tembusanDisposisiRow->id_karyawan ?? 0) === $userId
                || ($hasAssignmentCol && in_array((int) ($tembusanDisposisiRow->assignment_id ?? 0), $activeAssignmentIds, true))
            );

        if (Schema::hasTable('tb_tembusan_disposisi_suratmasuk') && $tembusanDisposisiRow && $isDirectTembusanRecipient) {
            $viewedAt = now();

            // Read status belongs only to the tembusan row opened by its recipient.
            $updateQuery = DB::table('tb_tembusan_disposisi_suratmasuk')
                ->where('id_tembusan_disposisi_suratmasuk', $tembusanDisposisiRow->getKey())
                ->whereNull('dilihat_at');

            if ($hasAssignmentCol && ! empty($activeAssignmentIds)) {
                $updateQuery->where(function ($uq) use ($userId, $activeAssignmentIds) {
                    $uq->where('id_karyawan', $userId)
                        ->orWhereIn('assignment_id', $activeAssignmentIds);
                });
            } else {
                $updateQuery->where('id_karyawan', $userId);
            }

            $updateQuery->update([
                'dilihat_at' => $viewedAt,
            ]);

            $assignmentScope = $hasAssignmentCol ? [(int) ($tembusanDisposisiRow->assignment_id ?? 0)] : $activeAssignmentIds;

            $this->markDocumentInboxRead(
                DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
                DocumentInbox::ROLE_DISPOSITION_CC,
                (int) $disposisiSuratDetail->disposisi_suratmasuk_id,
                $assignmentScope,
                $viewedAt
            );
        }

        $historyDetails = app(DisposisiHistoryService::class)->forSuratMasuk($disposisiSurat?->suratMasuk);

        return view('surat.tembusan.disposisi.show', [
            'detail' => $disposisiSuratDetail,
            'tembusanDisposisiRow' => $tembusanDisposisiRow,
            'isTembusanDisposisiReadOnly' => ! $this->canCreateTembusanDisposisiFollowUp($disposisiSuratDetail, $user),
            'canCreateTembusanDisposisiFollowUp' => $this->canCreateTembusanDisposisiFollowUp($disposisiSuratDetail, $user),
            'canFillTanggapan' => ! $headerOnly
                && $this->canRespondTembusanDisposisi($disposisiSuratDetail, $user),
            'documentPresentation' => $documentPresentation,
            'historyDetails' => $historyDetails,
        ]);
    }

    private function canRespondTembusanDisposisi(
        DisposisiSuratMasukDetail $detail,
        Karyawan $user
    ): bool {
        if ($this->isSuperAdmin($user) || ! Schema::hasTable('tb_document_inbox')) {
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

    private function canCreateTembusanDisposisiFollowUp(
        DisposisiSuratMasukDetail $detail,
        Karyawan $user
    ): bool {
        if ($this->isSuperAdmin($user)) {
            return false;
        }

        $parentId = (int) ($detail->disposisi_suratmasuk_id ?? 0);
        $assignmentIds = $this->activeAssignmentIds($user);
        if ($parentId <= 0 || $assignmentIds === []) {
            return false;
        }

        if (! $this->hasActiveDescendantAssignment($user)) {
            return false;
        }

        return DocumentInbox::query()
            ->where('inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
            ->where('inbox_role', DocumentInbox::ROLE_DISPOSITION_CC)
            ->where('origin_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
            ->where('origin_id', $parentId)
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->exists()
            && DisposisiSuratMasuk::query()
                ->where('parent_disposisi_id', $parentId)
                ->whereIn('assignment_id', $assignmentIds)
                ->where('status', 'aktif')
                ->doesntExist();
    }

    private function hasActiveDescendantAssignment(Karyawan $user): bool
    {
        $jabatanIds = JabatanAssignment::query()
            ->whereIn('id', $this->activeAssignmentIds($user))
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('jabatan_id')
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->unique()
            ->values();

        if ($jabatanIds->isEmpty() || ! Schema::hasTable('tb_hirarki')) {
            return false;
        }

        $childJabatanIds = DB::table('tb_hirarki')
            ->whereIn('id_atas', $jabatanIds->all())
            ->pluck('id_bawah')
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        return $childJabatanIds->isNotEmpty()
            && JabatanAssignment::query()
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereIn('jabatan_id', $childJabatanIds->all())
                ->exists();
    }

    private function canViewTembusanDisposisi(DisposisiSuratMasukDetail $disposisiSuratDetail, Karyawan $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return $disposisiSuratDetail->disposisiSuratMasuk?->tembusanDisposisiSuratMasuk()->exists() ?? false;
        }

        $dispId = (int) ($disposisiSuratDetail->disposisi_suratmasuk_id ?? 0);
        $assignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);

        if ($this->hasDocumentInboxAccess(
            DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
            DocumentInbox::ROLE_DISPOSITION_CC,
            $dispId,
            $assignmentIds
        )) {
            return true;
        }

        $superiorUserIds = $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_merge([(int) $user->id_karyawan], $superiorUserIds)));

        return TembusanDisposisiSuratMasuk::query()
            ->where('disposisi_suratmasuk_id', $dispId)
            ->where(function (Builder $query) use ($assignmentIds, $allowedUserIds): void {
                if (! empty($assignmentIds) && Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                    $query->whereIn('assignment_id', $assignmentIds);
                }
                if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'id_karyawan')) {
                    $query->orWhere(function ($fallback) use ($allowedUserIds): void {
                        if (Schema::hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id')) {
                            $fallback->whereNull('assignment_id');
                        }
                        $fallback->whereIn('id_karyawan', $allowedUserIds);
                    });
                }
            })
            ->exists();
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

    private function tembusanMasukListForCurrentUser(Karyawan $user): Collection
    {
        return $this->tembusanMasukQueryForCurrentUser($user)
            ->get()
            ->map(function (SuratMasuk $surat) use ($user) {
                $this->decorateSuratMasukReadContext($surat);

                // Business rule:
                // - Direct CC recipient: list read/unread follows the logged-in user's own tembusan row.
                // - Secretary monitoring superior CC: list read/unread follows the superior recipient row being monitored.
                // Monitoring access must not make the recipient indicator green.
                $tembusanRow = $this->resolveEffectiveTembusanRecipientRowForUser($surat, $user);

                if ($this->isSuperAdmin($user)) {
                    $tembusanSudahDilihat = $surat->tembusanSuratMasuk->contains(
                        fn ($row) => filled($row->dilihat_tembusan_at ?? null)
                    );

                    $tembusanSudahMembuatDisposisi = $this->hasActiveTembusanDisposisiForUser($surat, $user);
                } else {
                    $tembusanSudahDilihat = $tembusanRow && $tembusanRow->dilihat_tembusan_at !== null;

                    $tembusanSudahMembuatDisposisi = $this->hasActiveTembusanDisposisiForUser($surat, $user);
                }

                $effectiveTanggalDistribusi = $surat->tanggal_distribusi
                    ?? SuratMasukOfficialDate::resolveTanggalMasuk($surat)
                    ?? $surat->created_at;

                $surat->setAttribute('tanggal_distribusi', $effectiveTanggalDistribusi);
                $surat->setAttribute('tanggal_distribusi_label', $this->formatDateLabel($effectiveTanggalDistribusi));
                $surat->setAttribute('pengirim_label', $this->buildTembusanMasukPengirimLabel($surat));
                $surat->setAttribute('tujuan_label', $this->buildTembusanMasukTujuanLabel($surat));
                $surat->setAttribute('tujuan_sudah_dilihat', $tembusanSudahDilihat);
                $surat->setAttribute('tujuan_sudah_membuat_disposisi', $tembusanSudahMembuatDisposisi);
                $surat->setAttribute(
                    'can_create_disposisi_surat',
                    $this->canCreateDisposisiFromTembusanMasuk($surat, $user)
                );
                $surat->setAttribute(
                    'priority_group',
                    $this->priorityGroupForTembusanMasuk($tembusanSudahDilihat, $tembusanSudahMembuatDisposisi)
                );

                return $surat;
            })
            ->sort(function (SuratMasuk $left, SuratMasuk $right): int {
                $leftPriority = (int) ($left->priority_group ?? 999);
                $rightPriority = (int) ($right->priority_group ?? 999);

                if ($leftPriority !== $rightPriority) {
                    return $leftPriority <=> $rightPriority;
                }

                $leftTanggalDistribusi = $this->suratMasukSortTimestamp($left->tanggal_distribusi)
                    ?: $this->suratMasukSortTimestamp($left->tanggal_diterima)
                    ?: $this->suratMasukSortTimestamp($left->created_at);
                $rightTanggalDistribusi = $this->suratMasukSortTimestamp($right->tanggal_distribusi)
                    ?: $this->suratMasukSortTimestamp($right->tanggal_diterima)
                    ?: $this->suratMasukSortTimestamp($right->created_at);

                if ($leftTanggalDistribusi !== $rightTanggalDistribusi) {
                    return $rightTanggalDistribusi <=> $leftTanggalDistribusi;
                }

                $leftCreatedAt = $this->suratMasukSortTimestamp($left->created_at);
                $rightCreatedAt = $this->suratMasukSortTimestamp($right->created_at);

                if ($leftCreatedAt !== $rightCreatedAt) {
                    return $rightCreatedAt <=> $leftCreatedAt;
                }

                return (int) $right->id_surat_masuk <=> (int) $left->id_surat_masuk;
            })
            ->values();
    }

    private function suratMasukSortTimestamp($value): int
    {
        if (blank($value)) {
            return 0;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        return Carbon::parse($value)->getTimestamp();
    }

    private function priorityGroupForTembusanMasuk(bool $sudahDilihat, bool $sudahMembuatDisposisi): int
    {
        if (! $sudahDilihat && ! $sudahMembuatDisposisi) {
            return 1;
        }

        return 2;
    }

    private function tembusanMasukBaseQueryForUser(Karyawan $user): Builder
    {
        $query = SuratMasuk::query()
            ->select('tb_surat_masuk.*')
            ->addSelect([
                'tanggal_distribusi' => TembusanSuratMasuk::query()
                    ->select('tb_surat_masuk.tanggal_diterima')
                    ->whereColumn('tb_tembusan_suratmasuk.id_surat_masuk', 'tb_surat_masuk.id_surat_masuk')
                    ->limit(1),
            ])
            ->orderByDesc('tanggal_distribusi')
            ->orderByDesc('tb_surat_masuk.created_at');

        if ($this->isSuperAdmin($user)) {
            // Custom copies without assignment are archive records, not inbox rows.
            return $query->whereHas('tembusanSuratMasuk', function ($tembusanQuery): void {
                $tembusanQuery->whereNotNull('assignment_id');
            });
        }

        $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);
        $userId = (int) $user->id_karyawan;
        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());
        $superiorUserIds = $isSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        return $query->whereHas('tembusanSuratMasuk', function ($tembusanQuery) use ($assignmentAccessIds, $allowedUserIds, $hasActiveAssignment): void {
            $tembusanQuery->where(function ($sub) use ($assignmentAccessIds, $allowedUserIds, $hasActiveAssignment): void {
                if (! empty($assignmentAccessIds)) {
                    $sub->whereIn('assignment_id', $assignmentAccessIds);
                    if ($hasActiveAssignment) {
                        $sub->orWhere(function ($fallbackQ) use ($allowedUserIds): void {
                            $fallbackQ->whereNull('assignment_id')
                                ->whereIn('id_karyawan', $allowedUserIds);
                        });
                    } else {
                        $sub->orWhereIn('id_karyawan', $allowedUserIds);
                    }
                } else {
                    $sub->whereIn('id_karyawan', $allowedUserIds);
                }
            });
        });
    }

    private function tembusanMasukQueryForCurrentUser(Karyawan $user): Builder
    {
        return $this->tembusanMasukBaseQueryForUser($user)
            ->with(array_merge([
                'tujuan.jabatan',
                'tujuan.currentAssignment.jabatan',
                'tujuan.currentAssignment.assignmentType',
                'diinputOleh.jabatan',
                'tembusanSuratMasuk',
                'disposisiSuratMasuk',
                'suratKeluar.penandatangan.currentAssignment.jabatan',
                'suratKeluar.penandatangan.currentAssignment.assignmentType',
                'suratKeluar.penandatangan.jabatan',
                'suratKeluar.pembuat.currentAssignment.jabatan',
                'suratKeluar.pembuat.currentAssignment.assignmentType',
                'suratKeluar.pembuat.jabatan',
                'suratKeluar.penerima.assignment.jabatan',
                'suratKeluar.penerima.assignment.assignmentType',
                'suratKeluar.penerima.karyawan.currentAssignment.jabatan',
                'suratKeluar.penerima.karyawan.currentAssignment.assignmentType',
                'suratKeluar.penerima.karyawan.jabatan',
                'suratKeluar.documentRecipients',
                'suratTugas.penandatangan.currentAssignment.jabatan',
                'suratTugas.penandatangan.jabatan',
                'suratTugas.penandatanganAssignment.jabatan',
                'suratTugas.pembuat.jabatan',
                'suratTugas.personil.assignment.jabatan',
                'suratTugas.personil.karyawan.currentAssignment.jabatan',
                'suratTugas.personil.karyawan.jabatan',
            ], method_exists(SuratMasuk::class, 'tujuanAssignment') ? [
                'tujuanAssignment.jabatan',
                'tujuanAssignment.assignmentType',
            ] : []));
    }

    /**
     * @return array<int>
     */
    private function allowedTembusanRecipientAssignmentIdsForSecretary(Karyawan $user): array
    {
        return $this->suratMasukAssignmentAccessIds($user);
    }

    private function resolveDirectTembusanRecipientRowForUser(SuratMasuk $suratMasuk, Karyawan $user): ?TembusanSuratMasuk
    {
        $relation = $suratMasuk->relationLoaded('tembusanSuratMasuk')
            ? $suratMasuk->tembusanSuratMasuk
            : $suratMasuk->tembusanSuratMasuk()->get();

        $userId = (int) $user->id_karyawan;
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        $assignmentAccessIds = $this->suratMasukAssignmentAccessIds($user);

        // 1. Candidate where assignment_id explicitly matches user's active assignment
        if ($currentAssignmentId > 0) {
            $rowByActiveAssignment = $relation->first(
                fn (TembusanSuratMasuk $candidate): bool => (int) ($candidate->assignment_id ?? 0) === $currentAssignmentId
            );
            if ($rowByActiveAssignment instanceof TembusanSuratMasuk) {
                return $rowByActiveAssignment;
            }
        }

        // 2. Candidate where assignment_id matches allowed secretary / assignment access IDs
        if (! empty($assignmentAccessIds)) {
            $rowByAccess = $relation->first(
                fn (TembusanSuratMasuk $candidate): bool => in_array((int) ($candidate->assignment_id ?? 0), $assignmentAccessIds, true)
            );
            if ($rowByAccess instanceof TembusanSuratMasuk) {
                return $rowByAccess;
            }
        }

        // 3. Candidate where assignment_id belongs to Plh/Plt for user's active definitive jabatan
        $plhAssignmentIds = $this->plhJabatanAssignmentIdsForUser($user);
        if (! empty($plhAssignmentIds)) {
            $rowByPlh = $relation->first(
                fn (TembusanSuratMasuk $candidate): bool => in_array((int) ($candidate->assignment_id ?? 0), $plhAssignmentIds, true)
            );
            if ($rowByPlh instanceof TembusanSuratMasuk) {
                return $rowByPlh;
            }
        }

        // 4. Candidate where assignment_id is empty/null and id_karyawan explicitly matches user
        $rowByKaryawan = $relation->first(
            fn (TembusanSuratMasuk $candidate): bool => (int) ($candidate->id_karyawan ?? 0) === $userId
                && empty($candidate->assignment_id)
        );
        if ($rowByKaryawan instanceof TembusanSuratMasuk) {
            return $rowByKaryawan;
        }

        // 5. Ultimate fallback if legacy candidate has id_karyawan matching user
        return $relation->first(
            fn (TembusanSuratMasuk $candidate): bool => (int) ($candidate->id_karyawan ?? 0) === $userId
        );
    }

    private function resolveEffectiveTembusanRecipientRowForUser(SuratMasuk $suratMasuk, Karyawan $user): ?TembusanSuratMasuk
    {
        $directRecipientRow = $this->resolveDirectTembusanRecipientRowForUser($suratMasuk, $user);
        if ($directRecipientRow) {
            return $directRecipientRow;
        }

        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());

        if (! $isSekretaris) {
            return null;
        }

        $superiorUserIds = $user->getAtasanKaryawanIdsForSekretaris();
        $superiorAssignmentIds = $user->getAtasanAssignmentIdsForSekretaris();

        if ($superiorAssignmentIds === [] && $superiorUserIds === []) {
            return null;
        }

        $relation = $suratMasuk->relationLoaded('tembusanSuratMasuk')
            ? $suratMasuk->tembusanSuratMasuk
            : $suratMasuk->tembusanSuratMasuk()->get();

        // Check superior by karyawan ID first
        foreach ($superiorUserIds as $superiorUserId) {
            $row = $relation->first(
                static fn (TembusanSuratMasuk $candidate): bool => (int) ($candidate->id_karyawan ?? 0) === (int) $superiorUserId
            );
            if ($row instanceof TembusanSuratMasuk) {
                return $row;
            }
        }

        // Then by superior assignment if id_karyawan is empty or matches superior
        foreach ($superiorAssignmentIds as $assignmentId) {
            $row = $relation->first(
                static fn (TembusanSuratMasuk $candidate): bool => (int) ($candidate->assignment_id ?? 0) === (int) $assignmentId
                    && (empty($candidate->id_karyawan) || in_array((int) $candidate->id_karyawan, $superiorUserIds, true))
            );
            if ($row instanceof TembusanSuratMasuk) {
                return $row;
            }
        }

        // External/direct-only restrictions apply only after secretary monitoring
        // has had an opportunity to resolve a superior assignment row.
        if ($this->shouldRestrictTembusanMasukToDirectRecipient($suratMasuk)) {
            return null;
        }

        return null;
    }

    private function shouldRestrictTembusanMasukToDirectRecipient(SuratMasuk $suratMasuk): bool
    {
        if ((string) ($suratMasuk->asal ?? '') !== SuratMasuk::ASAL_SURAT_KELUAR) {
            return false;
        }

        $suratKeluar = $suratMasuk->relationLoaded('suratKeluar')
            ? $suratMasuk->suratKeluar
            : $suratMasuk->suratKeluar()->first();

        if (! $suratKeluar) {
            return false;
        }

        return in_array(
            (string) ($suratKeluar->format_surat ?? ''),
            ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
            true
        );
    }

    private function buildTembusanMasukPengirimLabel(SuratMasuk $surat): string
    {
        $isInternal = (string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_KELUAR
            || filled($surat->surat_keluar_id)
            || (string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_TUGAS
            || filled($surat->surat_tugas_id);

        $pengirim = trim((string) ($surat->pengirim ?? ''));

        // If internal letter or if sender text contains " - " (standard internal pattern: "Jabatan - Nama Karyawan")
        if ($isInternal || str_contains($pengirim, ' - ')) {
            $assignmentLabel = (new SuratDocumentPresenter)->assignmentDisplayLabel(
                $surat->pengirim_display_label,
                $surat->pengirim_assignment_snapshot,
                $surat->pengirim_jabatan_snapshot
                    ?: ($surat->suratKeluar?->penandatangan?->currentAssignment?->displayJabatanLabel()
                        ?: ($surat->suratKeluar?->penandatangan?->jabatan?->nama_jabatan
                            ?: ($surat->suratKeluar?->pembuat?->currentAssignment?->displayJabatanLabel()
                                ?: ($surat->suratKeluar?->pembuat?->jabatan?->nama_jabatan
                                    ?: ($surat->suratTugas?->penandatanganAssignment?->displayJabatanLabel()
                                        ?: ($surat->suratTugas?->penandatangan?->currentAssignment?->displayJabatanLabel()
                                            ?: ($surat->suratTugas?->penandatangan?->jabatan?->nama_jabatan
                                                ?: null)))))))
            );

            if ($assignmentLabel !== null) {
                return $assignmentLabel;
            }

            // Fallback for internal letter where pengirim has "Jabatan - Nama Karyawan":
            // Strip the employee name part after " - " so only the assignment jabatan is shown!
            if ($pengirim !== '' && str_contains($pengirim, ' - ')) {
                $jabatanPart = trim(explode(' - ', $pengirim)[0]);
                if ($jabatanPart !== '') {
                    return $jabatanPart;
                }
            }

            if ($pengirim !== '') {
                return $pengirim;
            }

            return '-';
        }

        // Custom / External: tampilkan data custom sesuai yang tersimpan
        return $pengirim !== '' ? $pengirim : '-';
    }

    private function disposisiAssignmentLabel(?array $snapshot, mixed $fallback): string
    {
        return (new SuratDocumentPresenter)->assignmentDisplayLabel(
            null,
            $snapshot,
            $fallback
        ) ?? '-';
    }

    private function buildTembusanMasukTujuanLabel(SuratMasuk $surat): string
    {
        $suratKeluar = $surat->relationLoaded('suratKeluar')
            ? $surat->suratKeluar
            : ($surat->surat_keluar_id ? $surat->suratKeluar()->with([
                'penerima.assignment.jabatan',
                'penerima.karyawan.currentAssignment.jabatan',
                'penerima.karyawan.jabatan',
                'documentRecipients',
            ])->first() : null);

        $presenter = new SuratDocumentPresenter;

        // 1. Canonical recipients dari Surat Keluar
        if ($suratKeluar?->relationLoaded('documentRecipients') && $suratKeluar->documentRecipients->isNotEmpty()) {
            $canonicalLabels = $suratKeluar->documentRecipients
                ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                ->sortBy('sequence')
                ->map(fn (DocumentRecipient $recipient): ?string => $presenter->assignmentDisplayLabel(
                    $recipient->display_label,
                    $recipient->assignment_snapshot,
                    $recipient->manual_label
                ))
                ->filter()
                ->unique()
                ->values();

            if ($canonicalLabels->isNotEmpty()) {
                return $canonicalLabels->implode('; ');
            }
        }

        // 2. Penerima dari tb_penerima_surat_keluar
        if ($suratKeluar && $suratKeluar->relationLoaded('penerima') && $suratKeluar->penerima->isNotEmpty()) {
            $penerimaLabels = $suratKeluar->penerima
                ->sortBy('id')
                ->map(function ($penerima) use ($presenter): ?string {
                    // Custom / External recipient: tampilkan manual label sesuai yang tersimpan
                    if ((string) ($penerima->jenis_penerima ?? '') === 'external') {
                        $customLabel = trim((string) ($penerima->manual_label ?: $penerima->nama_penerima));

                        return $customLabel !== '' ? $customLabel : null;
                    }

                    $fallbackJabatan = $penerima->assignment?->displayJabatanLabel()
                        ?? $penerima->karyawan?->currentAssignment?->displayJabatanLabel()
                        ?? $penerima->jabatan_snapshot
                        ?? $penerima->karyawan?->jabatan?->nama_jabatan
                        ?? $penerima->karyawan?->nama_karyawan
                        ?? $penerima->manual_label;

                    return $presenter->assignmentDisplayLabel(
                        $penerima->display_label,
                        $penerima->assignment_snapshot,
                        $fallbackJabatan
                    );
                })
                ->filter()
                ->unique()
                ->values();

            if ($penerimaLabels->isNotEmpty()) {
                return $penerimaLabels->implode('; ');
            }
        }

        // 3. Personil dari Surat Tugas
        if ($surat->relationLoaded('suratTugas') && $surat->suratTugas?->relationLoaded('personil') && $surat->suratTugas->personil->isNotEmpty()) {
            $personilLabels = $surat->suratTugas->personil
                ->sortBy('id')
                ->map(fn ($personil): ?string => $personil->assignment?->displayJabatanLabel()
                    ?? $personil->karyawan?->currentAssignment?->displayJabatanLabel()
                    ?? $personil->karyawan?->jabatan?->nama_jabatan)
                ->filter()
                ->unique()
                ->values();

            if ($personilLabels->isNotEmpty()) {
                return $personilLabels->implode('; ');
            }
        }

        // 4. Assignment jabatan tujuan pada Surat Masuk langsung (BUKAN alias!)
        $fallbackTujuanJabatan = $surat->tujuanAssignment?->displayJabatanLabel()
            ?? $surat->tujuan?->currentAssignment?->displayJabatanLabel()
            ?? $surat->tujuan_jabatan_snapshot
            ?? $surat->tujuan?->jabatan?->nama_jabatan
            ?? $surat->tujuan?->nama_karyawan;

        $assignmentLabel = $presenter->assignmentDisplayLabel(
            $surat->tujuan_display_label,
            $surat->tujuan_assignment_snapshot,
            $fallbackTujuanJabatan
        );

        if ($assignmentLabel !== null) {
            return $assignmentLabel;
        }

        // 5. Custom eksternal tujuan jika ada
        return $this->buildExternalTembusanMasukTujuanLabel($surat) ?? '-';
    }

    private function buildExternalTembusanMasukTujuanLabel(SuratMasuk $surat): ?string
    {
        if (
            (string) ($surat->asal ?? '') !== SuratMasuk::ASAL_SURAT_KELUAR
            && blank($surat->surat_keluar_id)
        ) {
            return null;
        }

        $suratKeluar = $surat->relationLoaded('suratKeluar')
            ? $surat->suratKeluar
            : $surat->suratKeluar()->with('penerima')->first();

        if (! $suratKeluar) {
            return null;
        }

        $formatSurat = (string) ($suratKeluar->format_surat ?? '');
        $isExternal = in_array($formatSurat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

        if (! $isExternal) {
            return null;
        }

        $externalTujuan = $suratKeluar->relationLoaded('penerima')
            ? $suratKeluar->penerima
            : $suratKeluar->penerima()->get();

        $labels = $externalTujuan
            ->filter(static fn ($row): bool => (string) ($row->jenis_penerima ?? '') === 'external')
            ->map(static fn ($row): string => trim((string) ($row->nama_penerima ?? '')))
            ->filter(static fn (string $label): bool => $label !== '')
            ->unique()
            ->values();

        if ($labels->isNotEmpty()) {
            return $labels->implode('; ');
        }

        $storedTujuanLabel = trim((string) ($suratKeluar->tujuan_surat ?? ''));

        return $storedTujuanLabel !== '' ? $storedTujuanLabel : null;
    }

    /**
     * Resolve the stored final letter PDF linked to an internal Surat Masuk.
     * The index download must return the letter itself, not the list export.
     *
     * @return array{absolute_path:string,filename:string}|null
     */
    private function resolveStoredSuratKeluarPdf(SuratMasuk $surat): ?array
    {
        if (blank($surat->surat_keluar_id)) {
            return null;
        }

        $suratKeluar = $surat->relationLoaded('suratKeluar')
            ? $surat->suratKeluar
            : $surat->suratKeluar()->with('fileSurat')->first();

        if (! $suratKeluar) {
            return null;
        }

        return app(StoredSuratFileService::class)->resolveFinalPdf($suratKeluar);
    }

    /**
     * Download the stored letter, or package multiple incoming attachments by agenda.
     */
    private function downloadStoredSuratMasukFiles(SuratMasuk $surat): \Symfony\Component\HttpFoundation\Response
    {
        $storedPdf = $this->resolveStoredSuratKeluarPdf($surat);

        if ($storedPdf !== null) {
            return response()->download(
                $storedPdf['absolute_path'],
                $storedPdf['filename'],
                ['Content-Type' => 'application/pdf']
            );
        }

        $files = $this->resolveStoredSuratMasukAttachments($surat);

        if ($files === []) {
            abort(404, 'File surat tidak ditemukan di storage.');
        }

        if (count($files) === 1) {
            return response()->download(
                $files[0]['absolute_path'],
                $files[0]['filename'],
                ['Content-Type' => $files[0]['mime_type']]
            );
        }

        $zipPath = tempnam(storage_path('app'), 'surat-masuk-');

        if ($zipPath === false) {
            abort(500, 'File ZIP sementara tidak dapat dibuat.');
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'File ZIP tidak dapat dibuat.');
        }

        foreach ($files as $file) {
            $zip->addFile($file['absolute_path'], $file['archive_name']);
        }

        $zip->close();

        return response()->download(
            $zipPath,
            $this->suratMasukZipFilename($surat),
            ['Content-Type' => 'application/zip']
        )->deleteFileAfterSend(true);
    }

    /**
     * @return array<int,array{absolute_path:string,filename:string,archive_name:string,mime_type:string}>
     */
    private function resolveStoredSuratMasukAttachments(SuratMasuk $surat): array
    {
        return $surat->lampiranFile()
            ->orderBy('id')
            ->get()
            ->map(function (SuratMasukLampiran $lampiran): ?array {
                $absolutePath = \App\Services\StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);

                if ($absolutePath === null) {
                    return null;
                }

                $filename = trim((string) ($lampiran->nama_file ?: basename($absolutePath)));

                return [
                    'absolute_path' => $absolutePath,
                    'filename' => $filename !== '' ? $filename : basename($absolutePath),
                    'archive_name' => basename($absolutePath),
                    'mime_type' => $this->storedFileMimeType($absolutePath),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function suratMasukZipFilename(SuratMasuk $surat): string
    {
        $agenda = str_replace('/', '-', trim((string) $surat->nomor_agenda));
        $agenda = preg_replace('/[^A-Za-z0-9._-]+/', '-', $agenda) ?? '';
        $agenda = preg_replace('/-+/', '-', $agenda) ?? '';
        $agenda = trim($agenda, '-_.');

        return ($agenda !== '' ? $agenda : 'surat-masuk-'.(int) $surat->id_surat_masuk).'.zip';
    }

    private function storedFileMimeType(string $absolutePath): string
    {
        if (function_exists('mime_content_type')) {
            $mimeType = mime_content_type($absolutePath);

            if (is_string($mimeType) && $mimeType !== '') {
                return $mimeType;
            }
        }

        return 'application/octet-stream';
    }

    private function formatDateLabel(mixed $value): string
    {
        if (blank($value)) {
            return '-';
        }

        return Carbon::parse($value)->format('d/m/Y');
    }
}
