<?php

namespace App\Http\Controllers\Memorandum;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\TembusanDisposisiMemo;
use App\Services\Memorandum\HistoricalMemoActorPresenter;
use App\Support\DatePeriodFilterHelper;
use App\Support\TimeAwareAssignmentResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class MemorandumController extends Controller
{
    private function tembusanDisposisiBusinessDate(TembusanDisposisiMemo $item)
    {
        return $item->disposisiMemo?->tanggal_mulai
            ?? $item->disposisiMemo?->detail?->first()?->tanggal
            ?? $item->disposisiMemo?->memo?->tanggal_memo
            ?? null;
    }

    private function memoDisposisiHistoryForDisplay(Memo $memo): Collection
    {
        return app(\App\Http\Controllers\Kotakproses\MemorandumController::class)
            ->prepareMemoDisposisiHistory($memo);
    }

    private function tembusanDisposisiSortTimestamp($value): int
    {
        if (blank($value)) {
            return 0;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        return Carbon::parse($value)->getTimestamp();
    }

    public function masuk(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->masukDataTablesJson($request);
        }

        $initialData = $this->buildMasukData($request, false);

        return view('memorandum.masuk.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function masukDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildMasukData($request));
    }

    public function modalDisposisiInfo(int $id): View|Response
    {
        $user = Auth::user();
        $memo = Memo::findOrFail($id);
        $allowedRecipientIds = $this->allowedIncomingRecipientIds($user);
        $userId = (int) $user->id_karyawan;

        $canView = $user->isSuperAdmin()
            || $memo->canBeViewedBy($user)
            || $memo->canBeViewedAsMasukBy($user)
            || $memo->canBeViewedAsKeluarBy($user)
            || $memo->canBeViewedAsTembusanBy($user)
            || $memo->canBeViewedAsTembusanDisposisiBy($user)
            || $memo->disposisiDetail()
                ->where(function ($query) use ($userId) {
                    $query->where('kepada_id', $userId)
                        ->orWhere('dari_id', $userId);
                })
                ->exists()
            || $memo->disposisiMemo()
                ->where('dibuat_oleh', $userId)
                ->exists()
            || $memo->penerima()
                ->whereIn('karyawan_id', $allowedRecipientIds)
                ->where('tipe', 'kepada')
                ->exists();

        abort_unless($canView, 403, 'Anda tidak memiliki akses ke memorandum ini.');

        $disposisiHistory = $this->memoDisposisiHistoryForDisplay($memo);
        [$kepadaLabels, $tembusanLabels] = $this->memoDisposisiHistorySummaryLabels($disposisiHistory);

        if (request()->query('view') === 'history_modal') {
            return view('memorandum.partials.modal-riwayat-disposisi', [
                'history' => $disposisiHistory,
                'historyPrintUrl' => route(
                    $memo->isNotaDinas() ? 'kotakproses.notadinas.history.cetak' : 'kotakproses.memorandum.history.cetak',
                    $memo->id_memo
                ),
                'historyModalId' => 'modalHistoryDisposisi',
                'historyModalTitle' => 'Riwayat Disposisi',
                'memo' => $memo,
            ]);
        }

        return view('memorandum.masuk.partials.modal-disposisi-content', compact(
            'memo',
            'disposisiHistory',
            'kepadaLabels',
            'tembusanLabels'
        ));
    }

    private function incomingMemoPrioritySql(Karyawan $user, array $allowedRecipientIds): string
    {
        $recipientIdsSafe = ! empty($allowedRecipientIds)
            ? implode(',', array_map('intval', $allowedRecipientIds))
            : '0';

        $disposisiCreatorClause = ! $user->isSuperAdmin()
            ? "AND dm_prio.dibuat_oleh IN ({$recipientIdsSafe})"
            : '';

        $hasDisposisiSql = "EXISTS (
            SELECT 1 FROM tb_disposisi_memo AS dm_prio
            WHERE dm_prio.memo_id = tb_memo.id_memo
              AND dm_prio.source = '".DisposisiMemo::SOURCE_MASUK."'
              AND dm_prio.status = 'aktif'
              AND (
                  EXISTS (SELECT 1 FROM tb_disposisi_detail AS dd_prio WHERE dd_prio.disposisi_memo_id = dm_prio.id_disposisi_memo)
                  OR EXISTS (SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_prio WHERE tdm_prio.disposisi_memo_id = dm_prio.id_disposisi_memo)
              )
              {$disposisiCreatorClause}
        )";

        $hasSeenPenerimaSql = "EXISTS (
            SELECT 1 FROM tb_memo_penerima AS mp_prio
            WHERE mp_prio.memo_id = tb_memo.id_memo
              AND mp_prio.tipe = 'kepada'
              AND mp_prio.karyawan_id IN ({$recipientIdsSafe})
              AND mp_prio.dilihat_penerima_at IS NOT NULL
        )";

        return "CASE
            WHEN NOT ({$hasSeenPenerimaSql}) AND NOT ({$hasDisposisiSql}) THEN 1
            ELSE 2
        END";
    }

    public function buildMasukData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $hasReadTrackingColumn = Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at');
        $allowedRecipientIds = $this->allowedIncomingRecipientIds($user);
        $allowedRecipientAssignmentIds = $this->allowedIncomingRecipientAssignmentIds($user);
        $hasAssignmentColumn = Schema::hasColumn('tb_memo_penerima', 'assignment_id');
        $hasDocRecipients = Schema::hasTable('tb_document_recipients');

        // Base query for access
        $baseQuery = Memo::query()
            ->excludeNotaDinas()
            ->whereIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN]);

        if (! $user->isSuperAdmin()) {
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $baseQuery->where(function ($accessQuery) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasDocRecipients, $hasActiveAssignment): void {
                $accessQuery->whereHas('penerima', function ($p) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                    $p->where('tipe', 'kepada')
                        ->where(function ($sub) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                            if ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds)) {
                                $sub->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                                if ($hasActiveAssignment) {
                                    $sub->orWhere(function ($fallback) use ($allowedRecipientIds): void {
                                        $fallback->whereNull('assignment_id')
                                            ->whereIn('karyawan_id', $allowedRecipientIds);
                                    });
                                } else {
                                    $sub->orWhereIn('karyawan_id', $allowedRecipientIds);
                                }
                            } else {
                                $sub->whereIn('karyawan_id', $allowedRecipientIds);
                            }
                        });
                });

                if ($hasDocRecipients && ! empty($allowedRecipientAssignmentIds)) {
                    $accessQuery->orWhereHas('documentRecipients', function ($dr) use ($allowedRecipientAssignmentIds): void {
                        $dr->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                            ->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                    });
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count();

        // Search filter
        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_memo.tanggal_memo', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor_memo', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tanggal_memo', 'like', "%{$searchValue}%")
                    ->orWhereHas('documentActors', function ($da) use ($searchValue) {
                        $da->where('actor_role', DocumentActor::ROLE_SIGNER)
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('display_label', 'like', "%{$searchValue}%")
                                    ->orWhereHas('assignment', function ($a) use ($searchValue) {
                                        $a->whereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$searchValue}%"))
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    })
                    ->orWhereHas('penandatanganKaryawan', function ($pk) use ($searchValue) {
                        $pk->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('documentRecipients', function ($dr) use ($searchValue) {
                        $dr->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('display_label', 'like', "%{$searchValue}%")
                                    ->orWhere('manual_label', 'like', "%{$searchValue}%")
                                    ->orWhereHas('assignment', function ($a) use ($searchValue) {
                                        $a->whereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$searchValue}%"))
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    })
                    ->orWhereHas('penerima', function ($p) use ($searchValue) {
                        $p->where('tipe', 'kepada')
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('nama_custom', 'like', "%{$searchValue}%")
                                    ->orWhereHas('karyawan', function ($k) use ($searchValue) {
                                        $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    });
            });
        }

        // Action filter
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $hasDisposisiExists = function ($sub) use ($user, $allowedRecipientIds) {
                $sub->select(DB::raw(1))
                    ->from('tb_disposisi_memo')
                    ->whereColumn('tb_disposisi_memo.memo_id', 'tb_memo.id_memo')
                    ->where('tb_disposisi_memo.source', DisposisiMemo::SOURCE_MASUK)
                    ->where('tb_disposisi_memo.status', 'aktif')
                    ->where(function ($query): void {
                        $query->whereExists(function ($d) {
                            $d->select(DB::raw(1))
                                ->from('tb_disposisi_detail')
                                ->whereColumn('tb_disposisi_detail.disposisi_memo_id', 'tb_disposisi_memo.id_disposisi_memo');
                        })->orWhereExists(function ($t) {
                            $t->select(DB::raw(1))
                                ->from('tb_tembusan_disposisi_memo')
                                ->whereColumn('tb_tembusan_disposisi_memo.disposisi_memo_id', 'tb_disposisi_memo.id_disposisi_memo');
                        });
                    });

                if (! $user->isSuperAdmin()) {
                    $sub->whereIn('tb_disposisi_memo.dibuat_oleh', $allowedRecipientIds);
                }
            };

            $hasSeenPenerimaExists = function ($sub) use ($allowedRecipientIds) {
                $sub->select(DB::raw(1))
                    ->from('tb_memo_penerima')
                    ->whereColumn('tb_memo_penerima.memo_id', 'tb_memo.id_memo')
                    ->where('tb_memo_penerima.tipe', 'kepada')
                    ->whereIn('tb_memo_penerima.karyawan_id', $allowedRecipientIds)
                    ->whereNotNull('tb_memo_penerima.dilihat_penerima_at');
            };

            if ($actionFilter === 'disposition:done') {
                $filteredQuery->whereExists($hasDisposisiExists);
            } elseif ($actionFilter === 'disposition:undone') {
                $filteredQuery->whereNotExists($hasDisposisiExists);
            } elseif ($actionFilter === 'read:read') {
                $filteredQuery->where(function ($q) use ($hasReadTrackingColumn, $hasSeenPenerimaExists, $hasDisposisiExists) {
                    if ($hasReadTrackingColumn) {
                        $q->whereExists($hasSeenPenerimaExists);
                    }
                    $q->orWhereExists($hasDisposisiExists);
                });
            } elseif ($actionFilter === 'read:unread') {
                if ($hasReadTrackingColumn) {
                    $filteredQuery->whereNotExists($hasSeenPenerimaExists);
                }
                $filteredQuery->whereNotExists($hasDisposisiExists);
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        $prioritySql = $this->incomingMemoPrioritySql($user, $allowedRecipientIds);

        $filteredQuery->select('tb_memo.*')
            ->selectRaw("({$prioritySql}) AS priority_group");

        // Ordering
        $columnIndex = (int) $request->input('order.0.column', 0);
        $columnDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($columnIndex === 1) {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('nomor_memo', $columnDir)
                ->orderBy('id_memo', $columnDir);
        } elseif ($columnIndex === 3) {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('perihal', $columnDir)
                ->orderBy('id_memo', $columnDir);
        } else {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('tanggal_memo', $columnDir)
                ->orderBy('id_memo', $columnDir);
        }

        // Pagination: LIMIT / OFFSET at database level (hanya bila dipanggil via AJAX / diminta paginasi)
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $memos = $filteredQuery
            ->with($this->incomingMemoEagerRelations())
            ->get();

        // Batch fetch disposition status ONLY for the paginated records (1 query)
        $memoIds = $memos->pluck('id_memo')->all();
        $disposisiDoneMemoIds = [];
        if (! empty($memoIds)) {
            $disposisiBatchQuery = DisposisiMemo::query()
                ->whereIn('memo_id', $memoIds)
                ->where('source', DisposisiMemo::SOURCE_MASUK)
                ->where('status', 'aktif')
                ->where(function ($query): void {
                    $query->whereHas('detail')
                        ->orWhereHas('tembusanDisposisiMemo');
                });

            if (! $user->isSuperAdmin()) {
                $disposisiBatchQuery->whereIn('dibuat_oleh', $allowedRecipientIds);
            }

            $disposisiDoneMemoIds = $disposisiBatchQuery->pluck('memo_id')
                ->map(fn ($id) => (int) $id)
                ->flip()
                ->all();
        }

        // Format rows
        $data = $memos->map(function (Memo $memo) use ($userId, $allowedRecipientIds, $hasReadTrackingColumn, $disposisiDoneMemoIds) {
            $penerimaUtama = $memo->penerima->first(function ($penerima) use ($userId) {
                return (int) $penerima->karyawan_id === (int) $userId
                    && (string) $penerima->tipe === 'kepada';
            });

            if (! $penerimaUtama) {
                $penerimaUtama = $memo->penerima->first(function ($penerima) use ($allowedRecipientIds) {
                    return in_array((int) $penerima->karyawan_id, $allowedRecipientIds, true)
                        && (string) $penerima->tipe === 'kepada';
                });
            }

            $sudahDisposisi = isset($disposisiDoneMemoIds[(int) $memo->id_memo]);
            $memoSudahDilihat = $hasReadTrackingColumn && $penerimaUtama?->dilihat_penerima_at !== null;
            $sudahDilihat = $memoSudahDilihat || $sudahDisposisi;

            $memo->setAttribute('memo_masuk_sudah_disposisi', $sudahDisposisi);
            $memo->setAttribute('penerima_utama_sudah_dilihat', $sudahDilihat);
            $dariLabel = $this->memoMasukDariLabel($memo);
            $tujuanMemo = collect($this->memoMasukTujuanLabels($memo));

            // Date cell
            $dateFormatted = filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d-m-') : '-';
            $yearFormatted = filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('Y') : '';
            $dateHtml = '<span class="memo-masuk-date-stack"><span>'.e($dateFormatted).'</span><span>'.e($yearFormatted).'</span></span>';

            // Number cell
            $numberEscaped = e($memo->nomor_memo ?? '-');
            $batalBadge = ((string) ($memo->status_memo ?? '') === Memo::STATUS_FINAL_DIBATALKAN)
                ? '<span class="badge badge-danger mt-1">DIBATALKAN</span>'
                : '';
            $numberHtml = '<div class="memo-masuk-number-text memo-masuk-text-clamp-2" title="'.$numberEscaped.'">'.$numberEscaped.'</div>'.$batalBadge;

            // Signer cell
            $signerHtml = '<span class="memo-masuk-signer-alias memo-masuk-text-clamp-2" title="'.e($dariLabel).'">'.e($dariLabel).'</span>';

            // Subject cell
            $subjectHtml = '<div class="memo-masuk-subject-text memo-masuk-text-clamp-3">'.e($memo->perihal ?? '-').'</div>';

            // Tujuan cell
            if ($tujuanMemo->isNotEmpty()) {
                if ($tujuanMemo->count() > 1) {
                    $tujuanPreview = $tujuanMemo->take(3);
                    $tujuanSisa = max($tujuanMemo->count() - $tujuanPreview->count(), 0);
                    $itemsHtml = '';
                    foreach ($tujuanPreview as $tujuan) {
                        $itemsHtml .= '<li><div class="memo-masuk-text-clamp-2">'.e($tujuan).'</div></li>';
                    }
                    $moreHtml = '';
                    if ($tujuanSisa > 0) {
                        $moreHtml = '<a href="'.route('memorandum.masuk.show', $memo->id_memo).'" class="memo-masuk-tujuan-more" title="Lihat seluruh tujuan memorandum">(+'.$tujuanSisa.') Lihat detail</a>';
                    }
                    $tujuanHtml = '<div class="memo-masuk-subject-text"><ol class="memo-masuk-tujuan-list pl-3 mb-0">'.$itemsHtml.'</ol>'.$moreHtml.'</div>';
                } else {
                    $tujuanHtml = '<div class="memo-masuk-subject-text"><div class="memo-masuk-text-clamp-2">'.e($tujuanMemo->first()).'</div></div>';
                }
            } else {
                $tujuanHtml = '<span class="text-muted">-</span>';
            }

            // Action cell
            $eyeClass = $sudahDilihat ? 'btn-success' : 'btn-danger';
            $eyeTitle = $sudahDilihat ? 'Lihat memorandum' : 'Lihat dan tandai dibaca';
            $showUrl = route('memorandum.masuk.show', $memo->id_memo);
            $eyeBtn = '<a href="'.$showUrl.'" class="btn btn-sm '.$eyeClass.'" title="'.$eyeTitle.'" aria-label="'.$eyeTitle.'"><i class="fas fa-eye"></i></a>';

            $isMemoCancelled = (string) ($memo->status_memo ?? '') === Memo::STATUS_FINAL_DIBATALKAN;
            if ($isMemoCancelled) {
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-outline-danger" disabled title="Dokumen telah dibatalkan" aria-label="Dokumen telah dibatalkan"><i class="fas fa-ban"></i></button>';
            } elseif ($sudahDisposisi) {
                $modalDisposisiUrl = route('memorandum.masuk.modal-disposisi', $memo->id_memo);
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-success btn-show-disposisi-info" data-memo-id="'.$memo->id_memo.'" data-url="'.$modalDisposisiUrl.'" title="Disposisi sudah dibuat" aria-label="Disposisi sudah dibuat"><i class="fas fa-share-square"></i></button>';
            } else {
                $createDisposisiUrl = route('memorandum.disposisi.memo.create', ['memoId' => $memo->id_memo, 'source' => 'masuk', 'from' => 'memorandum_masuk']);
                $disposisiBtn = '<a href="'.$createDisposisiUrl.'" class="btn btn-sm btn-danger" title="Buat disposisi" aria-label="Buat disposisi"><i class="fas fa-share-square"></i></a>';
            }

            $cetakPdfUrl = route('kotakproses.memorandum.cetak', $memo->id_memo);
            $cetakBtn = '<a href="'.$cetakPdfUrl.'" class="btn btn-sm btn-outline-primary" title="Unduh PDF memorandum" aria-label="Unduh PDF memorandum" target="_blank"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="memo-masuk-action-group justify-content-center">'.$eyeBtn.$disposisiBtn.$cetakBtn.'</div>';

            return [
                'date' => $dateHtml,
                'date_raw' => filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('Y-m-d') : ($memo->created_at ? Carbon::parse($memo->created_at)->format('Y-m-d') : ''),
                'number' => $numberHtml,
                'signer' => $signerHtml,
                'subject' => $subjectHtml,
                'tujuan' => $tujuanHtml,
                'action' => $actionHtml,
                'read_status' => $sudahDilihat ? 'read' : 'unread',
                'disposition_status' => $sudahDisposisi ? 'done' : 'undone',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function exportMasukExcel()
    {
        $memos = $this->incomingMemosForCurrentUser();
        $rows = $memos->map(function (Memo $memo): array {
            $tujuanMemo = $memo->tujuan_memo ?? $this->memoMasukTujuanLabels($memo);

            return [
                filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d/m/Y') : '-',
                $memo->nomor_memo ?? '-',
                $memo->perihal ?? '-',
                $memo->penandatanganKaryawan->nama_karyawan ?? '-',
                is_array($tujuanMemo) ? implode(', ', $tujuanMemo) : (string) $tujuanMemo,
            ];
        })->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Perihal', 'Dari', 'Tujuan']), 'memorandum_masuk_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportMasukPdf(): Response
    {
        $memos = $this->incomingMemosForCurrentUser();

        $pdf = Pdf::loadView('memorandum.masuk.export-pdf', compact('memos'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('memorandum_masuk.pdf');
    }

    public function keluar(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->keluarDataTablesJson($request);
        }

        $initialData = $this->buildKeluarData($request, false);

        return view('memorandum.keluar.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function keluarDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildKeluarData($request));
    }

    private function memoDispositionActivitySql(): string
    {
        return "EXISTS (
            SELECT 1 FROM tb_disposisi_memo AS dm_out
            WHERE dm_out.memo_id = tb_memo.id_memo
              AND dm_out.status = 'aktif'
              AND (
                  EXISTS (SELECT 1 FROM tb_disposisi_detail AS dd_out WHERE dd_out.disposisi_memo_id = dm_out.id_disposisi_memo)
                  OR EXISTS (SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_out WHERE tdm_out.disposisi_memo_id = dm_out.id_disposisi_memo)
              )
        )";
    }

    private function memoReadRecipientSql(): string
    {
        return "(
            (tb_memo.kepada_custom IS NOT NULL AND TRIM(tb_memo.kepada_custom) != '' AND TRIM(tb_memo.kepada_custom) != '-')
            OR EXISTS (
                SELECT 1 FROM tb_memo_penerima AS mp_out
                WHERE mp_out.memo_id = tb_memo.id_memo
                  AND mp_out.tipe = 'kepada'
                  AND (
                      mp_out.dilihat_penerima_at IS NOT NULL
                      OR (mp_out.karyawan_id IS NULL AND mp_out.nama_custom IS NOT NULL AND TRIM(mp_out.nama_custom) != '')
                  )
            )
        )";
    }

    private function memoOutgoingTujuanPenerimaStatus(Memo $memo): Collection
    {
        $recipients = collect();

        // 1. Dokumen recipients canonical (jika ada) atau penerima internal tb_memo_penerima
        $penerimaUtama = $memo->penerima
            ->where('tipe', 'kepada')
            ->values();

        $internalLabels = [];

        foreach ($penerimaUtama as $penerima) {
            $docRecipient = $memo->relationLoaded('documentRecipients')
                ? $memo->documentRecipients
                    ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                    ->first(fn ($dr) => (int) $dr->source_id === (int) $penerima->id
                        || ((int) $dr->assignment_id > 0 && (int) $dr->assignment_id === (int) $penerima->assignment_id))
                : null;

            $refDate = $memo->tanggal_memo ?? $memo->created_at;
            $label = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $penerima->karyawan,
                assignment: $penerima->assignment ?? $docRecipient?->assignment,
                snapshotLabel: data_get($docRecipient?->assignment_snapshot, 'display_label')
                    ?: $docRecipient?->display_label
                    ?: data_get($penerima->assignment_snapshot, 'display_label')
                    ?: $penerima->jabatan_snapshot,
                legacyLabel: $docRecipient?->manual_label ?: $penerima->nama_custom,
                referenceDate: $refDate
            );

            if ($label === '' || $label === '-') {
                $label = trim((string) (
                    $this->memoRecipientAssignmentLabel($docRecipient)
                    ?: data_get($penerima->assignment_snapshot, 'display_label')
                    ?: $penerima->assignment?->displayJabatanLabel()
                    ?: $penerima->jabatan_snapshot
                    ?: $penerima->karyawan?->activeAssignment?->displayJabatanLabel()
                    ?: $this->memoPreferredActiveAssignment($penerima->karyawan)?->displayJabatanLabel()
                    ?: $penerima->karyawan?->jabatan?->nama_jabatan
                    ?: $penerima->nama_custom
                    ?: '-'
                ));
            }

            if ($label !== '' && $label !== '-') {
                $isRead = ($penerima->dilihat_penerima_at !== null);
                $isCustom = empty($penerima->karyawan_id) && empty($penerima->assignment_id) && filled($penerima->nama_custom);

                $recipients->push([
                    'label' => $label,
                    'is_read' => $isCustom ? true : $isRead,
                    'is_custom' => $isCustom,
                    'status_label' => 'Sudah baca',
                    'badge_class' => $isCustom ? 'badge-secondary' : ($isRead ? 'badge-success' : 'badge-danger'),
                ]);

                $internalLabels[] = mb_strtolower($label);
            }
        }

        // 2. Custom recipient dari documentRecipients yang bertipe manual
        if ($memo->relationLoaded('documentRecipients')) {
            $manualDocRecipients = $memo->documentRecipients
                ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                ->filter(fn ($dr) => (string) $dr->recipient_type === 'manual' || (empty($dr->assignment_id) && empty($dr->karyawan_id) && filled($dr->manual_label)));

            foreach ($manualDocRecipients as $dr) {
                $label = trim((string) ($dr->manual_label ?: $dr->display_label));
                if ($label !== '' && ! in_array(mb_strtolower($label), $internalLabels, true)) {
                    $recipients->push([
                        'label' => $label,
                        'is_read' => true,
                        'is_custom' => true,
                        'status_label' => 'Sudah baca',
                        'badge_class' => 'badge-secondary',
                    ]);
                    $internalLabels[] = mb_strtolower($label);
                }
            }
        }

        // 3. Custom recipient dari atribut tb_memo.kepada_custom
        $memoCustomRaw = trim((string) ($memo->kepada_custom ?? ''));
        if ($memoCustomRaw !== '' && $memoCustomRaw !== '-') {
            $customItems = preg_split('/[\r\n,;]+/', $memoCustomRaw) ?: [];
            foreach ($customItems as $item) {
                $customLabel = trim((string) $item);
                if ($customLabel !== '' && $customLabel !== '-' && ! in_array(mb_strtolower($customLabel), $internalLabels, true)) {
                    $recipients->push([
                        'label' => $customLabel,
                        'is_read' => true,
                        'is_custom' => true,
                        'status_label' => 'Sudah baca',
                        'badge_class' => 'badge-secondary',
                    ]);
                    $internalLabels[] = mb_strtolower($customLabel);
                }
            }
        }

        return $recipients->values();
    }

    public function buildKeluarData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;

        $dispositionActivitySql = $this->memoDispositionActivitySql();
        $readRecipientSql = $this->memoReadRecipientSql();
        $activeReadAndDispositionSql = "(({$readRecipientSql}) AND ({$dispositionActivitySql}))";

        // Base query
        $baseQuery = Memo::query()
            ->excludeNotaDinas()
            ->whereIn('tb_memo.status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN]);

        if (! $user->isSuperAdmin()) {
            $baseQuery->where(function ($query) use ($userId) {
                $query->where('tb_memo.pembuat_id', $userId)
                    ->orWhere('tb_memo.pemeriksa_id', $userId)
                    ->orWhere('tb_memo.penandatangan_id', $userId);
            });
        }

        $recordsTotal = (clone $baseQuery)->count();

        // Search filtering
        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_memo.tanggal_memo', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('tb_memo.nomor_memo', 'like', "%{$searchValue}%")
                    ->orWhere('tb_memo.perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tb_memo.tanggal_memo', 'like', "%{$searchValue}%")
                    ->orWhereHas('penandatanganKaryawan', function ($pk) use ($searchValue) {
                        $pk->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('documentActors', function ($da) use ($searchValue) {
                        $da->where('display_label', 'like', "%{$searchValue}%")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"]);
                    })
                    ->orWhereHas('documentRecipients', function ($dr) use ($searchValue) {
                        $dr->where('display_label', 'like', "%{$searchValue}%")
                            ->orWhere('manual_label', 'like', "%{$searchValue}%")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"]);
                    })
                    ->orWhereHas('penerima', function ($pen) use ($searchValue) {
                        $pen->where('nama_custom', 'like', "%{$searchValue}%")
                            ->orWhereHas('karyawan', function ($k) use ($searchValue) {
                                $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                                    ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                            });
                    });
            });
        }

        // Action filter
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            if ($actionFilter === 'read:read' || $actionFilter === 'distribution:done') {
                $filteredQuery->whereRaw($activeReadAndDispositionSql);
            } elseif ($actionFilter === 'read:unread' || $actionFilter === 'distribution:undone') {
                $filteredQuery->whereRaw("NOT {$activeReadAndDispositionSql}");
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        // Select raw flag
        $filteredQuery->select('tb_memo.*')
            ->selectRaw("{$activeReadAndDispositionSql} AS active_read_and_disposition_flag");

        // Ordering
        $columnIndex = $request->input('order.0.column');
        $columnDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($columnIndex !== null && $columnIndex !== '') {
            $colIdx = (int) $columnIndex;
            if ($colIdx === 0) {
                $filteredQuery->orderBy('tb_memo.tanggal_memo', $columnDir)
                    ->orderBy('tb_memo.id_memo', $columnDir);
            } elseif ($colIdx === 1) {
                $filteredQuery->orderBy('tb_memo.nomor_memo', $columnDir)
                    ->orderBy('tb_memo.id_memo', $columnDir);
            } elseif ($colIdx === 3) {
                $filteredQuery->orderBy('tb_memo.perihal', $columnDir)
                    ->orderBy('tb_memo.id_memo', $columnDir);
            } else {
                $filteredQuery->orderByDesc('tb_memo.tanggal_memo')
                    ->orderByDesc('tb_memo.id_memo');
            }
        } else {
            $filteredQuery->orderByDesc('tb_memo.tanggal_memo')
                ->orderByDesc('tb_memo.id_memo');
        }

        // Pagination (hanya bila dipanggil via AJAX / diminta paginasi)
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $memos = $filteredQuery
            ->with([
                'penandatanganKaryawan.jabatan',
                'penandatanganKaryawan.jabatanAssignments.assignmentType',
                'penandatanganKaryawan.jabatanAssignments.jabatan',
                'documentActors.assignment.assignmentType',
                'documentActors.assignment.jabatan',
                'documentActors.assignment.karyawan',
                'documentRecipients.assignment.assignmentType',
                'documentRecipients.assignment.jabatan',
                'documentRecipients.assignment.karyawan',
                'penerima.assignment.assignmentType',
                'penerima.assignment.jabatan',
                'penerima.karyawan.jabatan',
                'penerima.karyawan.jabatanAssignments.assignmentType',
                'penerima.karyawan.jabatanAssignments.jabatan',
            ])
            ->get();

        // Pre-set activeAssignment on models to avoid N+1 queries
        foreach ($memos as $memo) {
            if ($memo->penandatanganKaryawan) {
                $assignment = $this->memoPreferredActiveAssignment($memo->penandatanganKaryawan);
                $memo->penandatanganKaryawan->setRelation('activeAssignment', $assignment);
            }
            foreach ($memo->penerima as $penerima) {
                if ($penerima->karyawan) {
                    $assignment = $this->memoPreferredActiveAssignment($penerima->karyawan);
                    $penerima->karyawan->setRelation('activeAssignment', $assignment);
                }
            }
        }

        $data = $memos->map(function (Memo $memo): array {
            $dateFormatted = filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-';
            $dateHtml = '<span class="memo-keluar-date-text">'.e($dateFormatted).'</span>';

            $memoNumber = $memo->nomor_memo ?? '-';
            $numberHtml = '<div class="memo-keluar-number-text memo-keluar-text-clamp-2" title="'.e($memoNumber).'">'.e($memoNumber).'</div>';
            if ((string) ($memo->status_memo ?? '') === Memo::STATUS_FINAL_DIBATALKAN) {
                $numberHtml .= '<span class="badge badge-danger mt-1">DIBATALKAN</span>';
            }

            $dariLabel = $this->memoSignerLabel($memo);
            $signerHtml = '<span class="memo-keluar-signer-alias memo-keluar-text-clamp-2" title="'.e($dariLabel).'">'.e($dariLabel).'</span>';

            $perihal = $memo->perihal ?? '-';
            $subjectHtml = '<div class="memo-keluar-subject-text memo-keluar-text-clamp-3" title="'.e($perihal).'">'.e($perihal).'</div>';

            $tujuanStatus = $this->memoOutgoingTujuanPenerimaStatus($memo);
            if ($tujuanStatus->isNotEmpty()) {
                if ($tujuanStatus->count() > 1) {
                    $recipientHtml = '<ol class="memo-keluar-tujuan-list pl-3 mb-0">';
                    foreach ($tujuanStatus->take(3) as $tujuan) {
                        $badgeClass = $tujuan['badge_class'] ?? ($tujuan['is_read'] ? 'badge-success' : 'badge-danger');
                        $statusLabel = $tujuan['status_label'] ?? ($tujuan['is_read'] ? 'Sudah baca' : 'Belum baca');
                        $recipientHtml .= '<li><span>'.e($tujuan['label']).'</span><span class="badge '.$badgeClass.' ml-1">'.e($statusLabel).'</span></li>';
                    }
                    $recipientHtml .= '</ol>';
                    if ($tujuanStatus->count() > 3) {
                        $showUrl = route('memorandum.keluar.show', $memo->id_memo);
                        $recipientHtml .= '<a href="'.$showUrl.'" class="memo-keluar-tujuan-more mt-1 d-block">(+'.($tujuanStatus->count() - 3).') Lihat detail</a>';
                    }
                } else {
                    $tujuan = $tujuanStatus->first();
                    $badgeClass = $tujuan['badge_class'] ?? ($tujuan['is_read'] ? 'badge-success' : 'badge-danger');
                    $statusLabel = $tujuan['status_label'] ?? ($tujuan['is_read'] ? 'Sudah baca' : 'Belum baca');
                    $recipientHtml = '<div><span>'.e($tujuan['label']).'</span><span class="badge '.$badgeClass.' ml-1">'.e($statusLabel).'</span></div>';
                }
            } else {
                $recipientHtml = '<span class="text-muted">-</span>';
            }

            $isDistributed = (bool) ($memo->active_read_and_disposition_flag ?? false);
            $showUrl = route('memorandum.keluar.show', $memo->id_memo);
            $printUrl = route('kotakproses.memorandum.cetak', $memo->id_memo);

            $eyeClass = $isDistributed ? 'btn-success' : 'btn-danger';
            $eyeTitle = $isDistributed ? 'Lihat detail memorandum' : 'Lihat status penerima';
            $eyeBtn = '<a href="'.$showUrl.'" class="btn btn-sm '.$eyeClass.'" title="'.$eyeTitle.'" aria-label="'.$eyeTitle.'"><i class="fas fa-eye"></i></a>';

            $shareClass = $isDistributed ? 'btn-success' : 'btn-danger';
            $shareTitle = $isDistributed ? 'Sudah Didistribusikan' : 'Belum Didistribusikan';
            $shareBtn = '<button type="button" class="btn btn-sm '.$shareClass.'" title="'.$shareTitle.'" aria-label="'.$shareTitle.'"><i class="fas fa-share-square"></i></button>';

            $printBtn = '<a href="'.$printUrl.'" class="btn btn-sm btn-outline-primary" title="Detail memorandum keluar" aria-label="Unduh PDF memorandum keluar" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="memo-keluar-action-group justify-content-center">'.$eyeBtn.$shareBtn.$printBtn.'</div>';

            return [
                'date' => $dateHtml,
                'date_raw' => filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('Y-m-d') : ($memo->created_at ? Carbon::parse($memo->created_at)->format('Y-m-d') : ''),
                'number' => $numberHtml,
                'signer' => $signerHtml,
                'subject' => $subjectHtml,
                'recipient' => $recipientHtml,
                'action' => $actionHtml,
                'read_status' => $isDistributed ? 'read' : 'unread',
                'distribution_status' => $isDistributed ? 'done' : 'undone',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function exportKeluarExcel()
    {
        $memos = $this->outgoingMemosForCurrentUser();
        $rows = $memos->map(function ($memo): array {
            $statusBaca = $memo->penerima_utama_status_baca;
            $statusDistribusi = $statusBaca === true ? 'Sudah dibaca penerima' : ($statusBaca === false ? 'Belum dibaca penerima' : '-');

            return [
                filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d/m/Y') : '-',
                $memo->nomor_memo ?? '-',
                $memo->perihal ?? '-',
                'Penerima: '.($memo->jumlah_penerima_utama ?? 0).'; Tembusan: '.($memo->jumlah_tembusan ?? 0).'; Status: '.$statusDistribusi,
                $memo->penandatanganKaryawan->nama_karyawan ?? '-',
            ];
        })->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Perihal', 'Distribusi', 'Penandatangan']), 'memorandum_keluar_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportKeluarPdf(): Response
    {
        $memos = $this->outgoingMemosForCurrentUser();

        $pdf = Pdf::loadView('memorandum.keluar.export-pdf', compact('memos'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('memorandum_keluar.pdf');
    }

    public function tembusan(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->tembusanDataTablesJson($request);
        }

        $initialData = $this->buildTembusanData($request, false);

        return view('memorandum.tembusan.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function tembusanDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildTembusanData($request));
    }

    public function tembusanModalDisposisiInfo(int $id): View|Response
    {
        $user = Auth::user();
        $memo = Memo::findOrFail($id);
        $allowedRecipientIds = $this->allowedTembusanRecipientIdsForSecretary($user);

        $canView = $memo->canBeViewedAsTembusanBy($user);

        abort_unless($canView, 403, 'Anda tidak memiliki akses ke memorandum ini.');

        $disposisiHistory = $this->memoDisposisiHistoryForDisplay($memo);
        [$kepadaLabels, $tembusanLabels] = $this->memoDisposisiHistorySummaryLabels($disposisiHistory);

        return view('memorandum.tembusan.partials.modal-disposisi-content', compact(
            'memo',
            'disposisiHistory',
            'kepadaLabels',
            'tembusanLabels'
        ));
    }

    private function tembusanMemoPrioritySql(Karyawan $user, array $allowedRecipientIds, array $allowedRecipientAssignmentIds): string
    {
        $recipientIdsSafe = ! empty($allowedRecipientIds)
            ? implode(',', array_map('intval', $allowedRecipientIds))
            : '0';

        $hasAssignmentColumn = Schema::hasColumn('tb_tembusan_memo', 'assignment_id');
        $assignmentIdsSafe = ! empty($allowedRecipientAssignmentIds)
            ? implode(',', array_map('intval', $allowedRecipientAssignmentIds))
            : '0';

        $disposisiCreatorClause = ! $user->isSuperAdmin()
            ? "AND dm_prio.dibuat_oleh IN ({$recipientIdsSafe})"
            : '';

        $hasDisposisiSql = "EXISTS (
            SELECT 1 FROM tb_disposisi_memo AS dm_prio
            WHERE dm_prio.memo_id = tb_memo.id_memo
              AND dm_prio.source = '".DisposisiMemo::SOURCE_TEMBUSAN."'
              AND dm_prio.status = 'aktif'
              AND (
                  EXISTS (SELECT 1 FROM tb_disposisi_detail AS dd_prio WHERE dd_prio.disposisi_memo_id = dm_prio.id_disposisi_memo)
                  OR EXISTS (SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_prio WHERE tdm_prio.disposisi_memo_id = dm_prio.id_disposisi_memo)
              )
              {$disposisiCreatorClause}
        )";

        $actorFilter = ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds))
            ? "(tm_prio.assignment_id IN ({$assignmentIdsSafe}) OR (tm_prio.assignment_id IS NULL AND tm_prio.id_karyawan IN ({$recipientIdsSafe})))"
            : "tm_prio.id_karyawan IN ({$recipientIdsSafe})";

        $hasSeenTembusanSql = "EXISTS (
            SELECT 1 FROM tb_tembusan_memo AS tm_prio
            WHERE tm_prio.id_memo = tb_memo.id_memo
              AND tm_prio.dilihat_tembusan_at IS NOT NULL
              AND {$actorFilter}
        )";

        return "CASE
            WHEN NOT ({$hasSeenTembusanSql}) AND NOT ({$hasDisposisiSql}) THEN 1
            ELSE 2
        END";
    }

    public function buildTembusanData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $hasReadTrackingColumn = Schema::hasColumn('tb_tembusan_memo', 'dilihat_tembusan_at');
        $allowedRecipientIds = $this->allowedTembusanRecipientIdsForSecretary($user);
        $allowedRecipientAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);
        $hasAssignmentColumn = Schema::hasColumn('tb_tembusan_memo', 'assignment_id');
        $hasDocRecipients = Schema::hasTable('tb_document_recipients');

        // Base query for access
        $baseQuery = Memo::query()
            ->excludeNotaDinas()
            ->whereIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN]);

        if (! $user->isSuperAdmin()) {
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $baseQuery->where(function ($accessQuery) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasDocRecipients, $hasActiveAssignment): void {
                $accessQuery->whereHas('tembusanMemo', function ($tembusan) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                    $tembusan->where(function ($query) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                        if ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds)) {
                            $query->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                            if ($hasActiveAssignment) {
                                $query->orWhere(function ($fallback) use ($allowedRecipientIds): void {
                                    $fallback->whereNull('assignment_id')
                                        ->whereIn('id_karyawan', $allowedRecipientIds);
                                });
                            } else {
                                $query->orWhereIn('id_karyawan', $allowedRecipientIds);
                            }
                        } else {
                            $query->orWhereIn('id_karyawan', $allowedRecipientIds);
                        }
                    });
                });

                if ($hasDocRecipients && ! empty($allowedRecipientAssignmentIds)) {
                    $accessQuery->orWhereHas('documentRecipients', function ($dr) use ($allowedRecipientAssignmentIds): void {
                        $dr->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                            ->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                    });
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count();

        // Search filter
        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_memo.tanggal_memo', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor_memo', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('tanggal_memo', 'like', "%{$searchValue}%")
                    ->orWhereHas('documentActors', function ($da) use ($searchValue) {
                        $da->where('actor_role', DocumentActor::ROLE_SIGNER)
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('display_label', 'like', "%{$searchValue}%")
                                    ->orWhereHas('assignment', function ($a) use ($searchValue) {
                                        $a->whereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$searchValue}%"))
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    })
                    ->orWhereHas('penandatanganKaryawan', function ($pk) use ($searchValue) {
                        $pk->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('documentRecipients', function ($dr) use ($searchValue) {
                        $dr->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('display_label', 'like', "%{$searchValue}%")
                                    ->orWhere('manual_label', 'like', "%{$searchValue}%")
                                    ->orWhereHas('assignment', function ($a) use ($searchValue) {
                                        $a->whereHas('karyawan', fn ($k) => $k->where('nama_karyawan', 'like', "%{$searchValue}%"))
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    })
                    ->orWhereHas('penerima', function ($p) use ($searchValue) {
                        $p->where('tipe', 'kepada')
                            ->where(function ($sub) use ($searchValue) {
                                $sub->where('nama_custom', 'like', "%{$searchValue}%")
                                    ->orWhereHas('karyawan', function ($k) use ($searchValue) {
                                        $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                                    });
                            });
                    });
            });
        }

        // Action filter
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            $hasDisposisiExists = function ($sub) use ($user, $allowedRecipientIds) {
                $sub->select(DB::raw(1))
                    ->from('tb_disposisi_memo')
                    ->whereColumn('tb_disposisi_memo.memo_id', 'tb_memo.id_memo')
                    ->where('tb_disposisi_memo.source', DisposisiMemo::SOURCE_TEMBUSAN)
                    ->where('tb_disposisi_memo.status', 'aktif')
                    ->where(function ($query): void {
                        $query->whereExists(function ($d) {
                            $d->select(DB::raw(1))
                                ->from('tb_disposisi_detail')
                                ->whereColumn('tb_disposisi_detail.disposisi_memo_id', 'tb_disposisi_memo.id_disposisi_memo');
                        })->orWhereExists(function ($t) {
                            $t->select(DB::raw(1))
                                ->from('tb_tembusan_disposisi_memo')
                                ->whereColumn('tb_tembusan_disposisi_memo.disposisi_memo_id', 'tb_disposisi_memo.id_disposisi_memo');
                        });
                    });

                if (! $user->isSuperAdmin()) {
                    $sub->whereIn('tb_disposisi_memo.dibuat_oleh', $allowedRecipientIds);
                }
            };

            $hasSeenTembusanExists = function ($sub) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn) {
                $sub->select(DB::raw(1))
                    ->from('tb_tembusan_memo')
                    ->whereColumn('tb_tembusan_memo.id_memo', 'tb_memo.id_memo')
                    ->whereNotNull('tb_tembusan_memo.dilihat_tembusan_at')
                    ->where(function ($filterSub) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn): void {
                        if ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds)) {
                            $filterSub->whereIn('tb_tembusan_memo.assignment_id', $allowedRecipientAssignmentIds);
                        }
                        $filterSub->orWhereIn('tb_tembusan_memo.id_karyawan', $allowedRecipientIds);
                    });
            };

            if ($actionFilter === 'disposition:done') {
                $filteredQuery->whereExists($hasDisposisiExists);
            } elseif ($actionFilter === 'disposition:undone') {
                $filteredQuery->whereNotExists($hasDisposisiExists);
            } elseif ($actionFilter === 'read:read') {
                if ($hasReadTrackingColumn) {
                    $filteredQuery->whereExists($hasSeenTembusanExists);
                }
            } elseif ($actionFilter === 'read:unread') {
                if ($hasReadTrackingColumn) {
                    $filteredQuery->whereNotExists($hasSeenTembusanExists);
                }
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        $prioritySql = $this->tembusanMemoPrioritySql($user, $allowedRecipientIds, $allowedRecipientAssignmentIds);

        $filteredQuery->select('tb_memo.*')
            ->selectRaw("({$prioritySql}) AS priority_group");

        // Ordering
        $columnIndex = (int) $request->input('order.0.column', 0);
        $columnDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($columnIndex === 1) {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('nomor_memo', $columnDir)
                ->orderBy('id_memo', $columnDir);
        } elseif ($columnIndex === 3) {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('perihal', $columnDir)
                ->orderBy('id_memo', $columnDir);
        } else {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderBy('tanggal_memo', $columnDir)
                ->orderBy('id_memo', $columnDir);
        }

        // Pagination: LIMIT / OFFSET at database level (hanya bila dipanggil via AJAX / diminta paginasi)
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $memos = $filteredQuery
            ->with($this->tembusanMemoEagerRelations())
            ->get();

        // Batch fetch disposition status ONLY for the paginated records (1 query)
        $memoIds = $memos->pluck('id_memo')->all();
        $tembusanActorByMemo = $memos->mapWithKeys(function (Memo $memo) use ($userId, $allowedRecipientIds, $allowedRecipientAssignmentIds): array {
            $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($userId, $allowedRecipientAssignmentIds) {
                if (! empty($allowedRecipientAssignmentIds) && filled($tembusan->assignment_id)) {
                    return in_array((int) $tembusan->assignment_id, $allowedRecipientAssignmentIds, true);
                }

                return empty($tembusan->assignment_id) && (int) $tembusan->id_karyawan === (int) $userId;
            });

            if (! $tembusanSaatIni) {
                $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($allowedRecipientIds, $allowedRecipientAssignmentIds) {
                    if (! empty($allowedRecipientAssignmentIds) && filled($tembusan->assignment_id)) {
                        return in_array((int) $tembusan->assignment_id, $allowedRecipientAssignmentIds, true);
                    }

                    return empty($tembusan->assignment_id) && in_array((int) $tembusan->id_karyawan, $allowedRecipientIds, true);
                });
            }

            return [(int) $memo->id_memo => (int) ($tembusanSaatIni?->id_karyawan ?? 0)];
        });

        $disposisiDoneMemoKeys = [];
        if (! empty($memoIds)) {
            $disposisiBatchQuery = DisposisiMemo::query()
                ->whereIn('memo_id', $memoIds)
                ->where('source', DisposisiMemo::SOURCE_TEMBUSAN)
                ->where('status', 'aktif')
                ->where(function ($query): void {
                    $query->whereHas('detail')
                        ->orWhereHas('tembusanDisposisiMemo');
                });

            if (! $user->isSuperAdmin()) {
                $allowedActors = array_values(array_unique(array_merge($tembusanActorByMemo->filter()->values()->all(), [$userId])));
                if (! empty($allowedActors)) {
                    $disposisiBatchQuery->whereIn('dibuat_oleh', $allowedActors);
                }
            }

            $disposisiDoneMemoKeys = $disposisiBatchQuery->get(['memo_id', 'dibuat_oleh'])
                ->mapWithKeys(fn (DisposisiMemo $dm): array => [
                    (int) $dm->memo_id.':'.(int) $dm->dibuat_oleh => true,
                ])
                ->all();
        }

        // Format rows
        $data = $memos->map(function (Memo $memo) use ($userId, $allowedRecipientIds, $allowedRecipientAssignmentIds, $hasReadTrackingColumn, $tembusanActorByMemo, $disposisiDoneMemoKeys, $user) {
            $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($userId, $allowedRecipientAssignmentIds) {
                if (! empty($allowedRecipientAssignmentIds) && filled($tembusan->assignment_id)) {
                    return in_array((int) $tembusan->assignment_id, $allowedRecipientAssignmentIds, true);
                }

                return empty($tembusan->assignment_id) && (int) $tembusan->id_karyawan === (int) $userId;
            });

            if (! $tembusanSaatIni) {
                $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($allowedRecipientIds, $allowedRecipientAssignmentIds) {
                    if (! empty($allowedRecipientAssignmentIds) && filled($tembusan->assignment_id)) {
                        return in_array((int) $tembusan->assignment_id, $allowedRecipientAssignmentIds, true);
                    }

                    return empty($tembusan->assignment_id) && in_array((int) $tembusan->id_karyawan, $allowedRecipientIds, true);
                });
            }

            $sudahDilihat = $hasReadTrackingColumn && $tembusanSaatIni?->dilihat_tembusan_at !== null;
            $tembusanActorId = (int) ($tembusanActorByMemo[(int) $memo->id_memo] ?? 0);
            $sudahDisposisi = $user->isSuperAdmin()
                ? (isset($disposisiDoneMemoKeys[(int) $memo->id_memo.':'.$tembusanActorId]) || collect($disposisiDoneMemoKeys)->keys()->contains(fn ($k) => str_starts_with($k, (int) $memo->id_memo.':')))
                : (($tembusanActorId > 0 && isset($disposisiDoneMemoKeys[(int) $memo->id_memo.':'.$tembusanActorId])) || isset($disposisiDoneMemoKeys[(int) $memo->id_memo.':'.$userId]));

            $dariLabel = $this->memoSignerLabel($memo);
            $tujuanMemo = collect($this->memoOutgoingTujuanLabels($memo));

            // Date cell
            $dateFormatted = filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-';
            $dateHtml = '<span class="memo-date-text">'.e($dateFormatted).'</span>';

            // Number cell
            $batalBadge = ((string) ($memo->status_memo ?? '') === Memo::STATUS_FINAL_DIBATALKAN)
                ? '<span class="badge badge-danger mt-1">DIBATALKAN</span>'
                : '';
            $numberHtml = '<div class="memo-number-text memo-text-clamp-2" title="'.e($memo->nomor_memo ?? '-').'">'.e($memo->nomor_memo ?? '-').'</div>'.$batalBadge;

            // Signer cell
            $signerHtml = '<div class="memo-signer-cell memo-col-signer" title="'.e($dariLabel).'"><span class="memo-signer-alias memo-text-clamp-2">'.e($dariLabel).'</span></div>';

            // Subject cell
            $subjectHtml = '<div class="memo-subject-text memo-text-clamp-3">'.e($memo->perihal ?? '-').'</div>';

            // Tujuan cell
            if ($tujuanMemo->isNotEmpty()) {
                if ($tujuanMemo->count() > 1) {
                    $tujuanPreview = $tujuanMemo->take(3);
                    $tujuanSisa = max($tujuanMemo->count() - $tujuanPreview->count(), 0);
                    $itemsHtml = '';
                    foreach ($tujuanPreview as $tujuan) {
                        $itemsHtml .= '<li>'.e($tujuan).'</li>';
                    }
                    $moreHtml = '';
                    if ($tujuanSisa > 0) {
                        $moreHtml = '<a href="'.route('memorandum.tembusan.show', $memo->id_memo).'" class="memo-tujuan-more mt-1 d-block">(+'.$tujuanSisa.') Lihat detail</a>';
                    }
                    $tujuanHtml = '<ol class="memo-tujuan-list pl-3 mb-0">'.$itemsHtml.'</ol>'.$moreHtml;
                } else {
                    $tujuanHtml = e($tujuanMemo->first());
                }
            } else {
                $tujuanHtml = '<span class="text-muted">-</span>';
            }

            // Action cell
            $eyeClass = $sudahDilihat ? 'btn-success' : 'btn-danger';
            $eyeTitle = $sudahDilihat ? 'Lihat detail memorandum' : 'Lihat dan tandai dibaca';
            $showUrl = route('memorandum.tembusan.show', $memo->id_memo);
            $eyeBtn = '<a href="'.$showUrl.'" class="btn btn-sm '.$eyeClass.'" title="'.$eyeTitle.'" aria-label="'.$eyeTitle.'"><i class="fas fa-eye"></i></a>';

            $isMemoCancelled = (string) ($memo->status_memo ?? '') === Memo::STATUS_FINAL_DIBATALKAN;
            if ($isMemoCancelled) {
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-outline-danger" disabled title="Dokumen telah dibatalkan" aria-label="Dokumen telah dibatalkan"><i class="fas fa-ban"></i></button>';
            } elseif ($sudahDisposisi) {
                $modalDisposisiUrl = route('memorandum.tembusan.modal-disposisi', $memo->id_memo);
                $disposisiBtn = '<button type="button" class="btn btn-sm btn-success btn-show-tembusan-disposisi-info" data-memo-id="'.$memo->id_memo.'" data-url="'.$modalDisposisiUrl.'" title="Disposisi sudah dibuat" aria-label="Disposisi sudah dibuat"><i class="fas fa-share-square"></i></button>';
            } else {
                $createDisposisiUrl = route('memorandum.disposisi.memo.create', ['memoId' => $memo->id_memo, 'source' => 'tembusan', 'from' => 'tembusan']);
                $disposisiBtn = '<a href="'.$createDisposisiUrl.'" class="btn btn-sm btn-danger" title="Buat disposisi dari tembusan memorandum" aria-label="Buat disposisi dari tembusan memorandum"><i class="fas fa-share-square"></i></a>';
            }

            $cetakPdfUrl = route('kotakproses.memorandum.cetak', $memo->id_memo);
            $cetakBtn = '<a href="'.$cetakPdfUrl.'" class="btn btn-sm btn-outline-primary" title="Unduh PDF memorandum" aria-label="Unduh PDF memorandum" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="memo-action-group justify-content-center">'.$eyeBtn.$disposisiBtn.$cetakBtn.'</div>';

            return [
                'date' => $dateHtml,
                'date_raw' => filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('Y-m-d') : ($memo->created_at ? Carbon::parse($memo->created_at)->format('Y-m-d') : ''),
                'number' => $numberHtml,
                'signer' => $signerHtml,
                'subject' => $subjectHtml,
                'tujuan' => $tujuanHtml,
                'action' => $actionHtml,
                'read_status' => $sudahDilihat ? 'read' : 'unread',
                'disposition_status' => $sudahDisposisi ? 'done' : 'undone',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function exportTembusanExcel()
    {
        $memos = $this->tembusanMemosForCurrentUser();
        $rows = $memos->map(fn ($memo) => [
            filled($memo->tanggal_memo) ? Carbon::parse($memo->tanggal_memo)->format('d/m/Y') : '-',
            $memo->nomor_memo ?? '-',
            $memo->perihal ?? '-',
            $memo->penandatanganKaryawan->nama_karyawan ?? '-',
        ])->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Perihal', 'Penandatangan']), 'tembusan_memorandum_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportTembusanPdf(): Response
    {
        $memos = $this->tembusanMemosForCurrentUser();

        $pdf = Pdf::loadView('memorandum.tembusan.export-pdf', compact('memos'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('tembusan_memorandum.pdf');
    }

    public function tembusanDisposisi(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->tembusanDisposisiDataTablesJson($request);
        }

        $initialData = $this->buildTembusanDisposisiData($request, false);

        return view('memorandum.tembusan.disposisi.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function tembusanDisposisiDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildTembusanDisposisiData($request));
    }

    public function buildTembusanDisposisiData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $allowedIds = $this->allowedTembusanRecipientIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);
        $hasAssignmentColumn = Schema::hasColumn('tb_tembusan_disposisi_memo', 'assignment_id');

        $baseQuery = TembusanDisposisiMemo::query()
            ->select('tb_tembusan_disposisi_memo.*');

        if (! $user->isSuperAdmin()) {
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $baseQuery->where(function ($q) use ($allowedIds, $allowedAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                if ($hasAssignmentColumn && ! empty($allowedAssignmentIds)) {
                    $q->whereIn('tb_tembusan_disposisi_memo.assignment_id', $allowedAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallback) use ($allowedIds): void {
                            $fallback->whereNull('tb_tembusan_disposisi_memo.assignment_id')
                                ->whereIn('tb_tembusan_disposisi_memo.id_karyawan', $allowedIds);
                        });
                    } else {
                        $q->orWhereIn('tb_tembusan_disposisi_memo.id_karyawan', $allowedIds);
                    }
                } else {
                    $q->whereIn('tb_tembusan_disposisi_memo.id_karyawan', $allowedIds);
                }
            });
        }

        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        if ($dateRange = DatePeriodFilterHelper::resolveDateRange($datePeriod, $startDate, $endDate)) {
            [$rangeStart, $rangeEnd] = $dateRange;
            $filteredQuery
                ->leftJoin('tb_disposisi_memo as dm_filter', 'dm_filter.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                ->leftJoin('tb_memo as m_filter', 'm_filter.id_memo', '=', 'dm_filter.memo_id');

            $dateCol = 'COALESCE(dm_filter.tanggal_mulai, m_filter.tanggal_memo, tb_tembusan_disposisi_memo.created_at)';
            if ($rangeStart !== null && $rangeEnd !== null) {
                if ($rangeStart === $rangeEnd) {
                    $filteredQuery->whereRaw("DATE({$dateCol}) = ?", [$rangeStart]);
                } else {
                    $filteredQuery->whereRaw("DATE({$dateCol}) >= ?", [$rangeStart])
                        ->whereRaw("DATE({$dateCol}) <= ?", [$rangeEnd]);
                }
            } elseif ($rangeStart !== null) {
                $filteredQuery->whereRaw("DATE({$dateCol}) >= ?", [$rangeStart]);
            } elseif ($rangeEnd !== null) {
                $filteredQuery->whereRaw("DATE({$dateCol}) <= ?", [$rangeEnd]);
            }
        }

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->whereHas('disposisiMemo.memo', function ($m) use ($searchValue) {
                    $m->where('nomor_memo', 'like', "%{$searchValue}%")
                        ->orWhere('perihal', 'like', "%{$searchValue}%")
                        ->orWhere('tanggal_memo', 'like', "%{$searchValue}%");
                })
                    ->orWhereHas('disposisiMemo', function ($dm) use ($searchValue) {
                        $dm->where('tanggal_mulai', 'like', "%{$searchValue}%")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"])
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.jabatan_nama_snapshot')) LIKE ?", ["%{$searchValue}%"])
                            ->orWhereHas('pembuat', function ($p) use ($searchValue) {
                                $p->where('nama_karyawan', 'like', "%{$searchValue}%")
                                    ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                            });
                    });
            });
        }

        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter === 'read:unread') {
            $filteredQuery->whereNull('tb_tembusan_disposisi_memo.dilihat_tembusan_at');
        } elseif ($actionFilter === 'read:read') {
            $filteredQuery->whereNotNull('tb_tembusan_disposisi_memo.dilihat_tembusan_at');
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        $prioritySql = '(CASE WHEN tb_tembusan_disposisi_memo.dilihat_tembusan_at IS NULL THEN 1 ELSE 2 END)';

        $filteredQuery->select('tb_tembusan_disposisi_memo.*')
            ->selectRaw("{$prioritySql} AS priority_group");

        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        switch ($orderColumnIndex) {
            case 0:
                $filteredQuery
                    ->leftJoin('tb_disposisi_memo as dm_sort', 'dm_sort.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_sort', 'm_sort.id_memo', '=', 'dm_sort.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderByRaw("COALESCE(dm_sort.tanggal_mulai, m_sort.tanggal_memo, tb_tembusan_disposisi_memo.created_at) {$orderDirection}")
                    ->orderBy('tb_tembusan_disposisi_memo.created_at', $orderDirection)
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', $orderDirection);
                break;
            case 1:
                $filteredQuery
                    ->leftJoin('tb_disposisi_memo as dm_sort', 'dm_sort.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_sort', 'm_sort.id_memo', '=', 'dm_sort.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderBy('m_sort.nomor_memo', $orderDirection)
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', $orderDirection);
                break;
            case 2:
                $filteredQuery
                    ->leftJoin('tb_disposisi_memo as dm_sort', 'dm_sort.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderBy('dm_sort.dibuat_oleh', $orderDirection)
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', $orderDirection);
                break;
            case 3:
                $filteredQuery
                    ->leftJoin('tb_disposisi_memo as dm_sort', 'dm_sort.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_sort', 'm_sort.id_memo', '=', 'dm_sort.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderBy('m_sort.perihal', $orderDirection)
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', $orderDirection);
                break;
            case 4:
                $filteredQuery
                    ->orderBy('priority_group', 'asc')
                    ->orderByRaw("(CASE WHEN tb_tembusan_disposisi_memo.dilihat_tembusan_at IS NOT NULL THEN 1 ELSE 0 END) {$orderDirection}")
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', $orderDirection);
                break;
            default:
                $filteredQuery
                    ->leftJoin('tb_disposisi_memo as dm_sort', 'dm_sort.id_disposisi_memo', '=', 'tb_tembusan_disposisi_memo.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_sort', 'm_sort.id_memo', '=', 'dm_sort.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderByRaw('COALESCE(dm_sort.tanggal_mulai, m_sort.tanggal_memo, tb_tembusan_disposisi_memo.created_at) DESC')
                    ->orderBy('tb_tembusan_disposisi_memo.created_at', 'desc')
                    ->orderBy('tb_tembusan_disposisi_memo.id_tembusan_disposisi_memo', 'desc');
                break;
        }

        // Pagination (hanya bila dipanggil via AJAX / diminta paginasi)
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $items = $filteredQuery
            ->with([
                'disposisiMemo.memo.pembuat.jabatan',
                'disposisiMemo.pembuat.jabatan',
                'disposisiMemo.pembuat.jabatanAssignments.assignmentType',
                'disposisiMemo.pembuat.jabatanAssignments.jabatan',
                'disposisiMemo.detail',
            ])
            ->get();

        $data = $items->map(function (TembusanDisposisiMemo $item): array {
            $memo = $item->disposisiMemo?->memo;
            $tanggalTembusanDisposisi = $item->disposisiMemo?->tanggal_mulai
                ?? $item->disposisiMemo?->detail?->first()?->tanggal
                ?? $memo?->tanggal_memo
                ?? null;

            $tanggalTembusanDisposisiOrder = $tanggalTembusanDisposisi
                ? Carbon::parse($tanggalTembusanDisposisi)->format('Y-m-d H:i:s')
                : '';
            $tanggalTembusanDisposisiLabel = $tanggalTembusanDisposisi
                ? Carbon::parse($tanggalTembusanDisposisi)->format('d-m-Y')
                : '-';

            $pembuat = $item->disposisiMemo?->pembuat;
            $creatorSnapshot = is_array($item->disposisiMemo?->assignment_snapshot)
                ? $item->disposisiMemo->assignment_snapshot
                : [];
            $dariResolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $pembuat,
                assignment: $pembuat?->activeAssignment,
                snapshotLabel: data_get($creatorSnapshot, 'display_label') ?: data_get($creatorSnapshot, 'jabatan_nama_snapshot'),
                referenceDate: $tanggalTembusanDisposisi
            );

            if ($dariResolved !== '' && $dariResolved !== '-') {
                $dariLabel = $dariResolved;
            } else {
                $assignment = $this->memoPreferredActiveAssignment($pembuat);
                $dariLabel = trim((string) data_get($creatorSnapshot, 'display_label', ''))
                    ?: trim((string) data_get($creatorSnapshot, 'jabatan_nama_snapshot', ''))
                    ?: $assignment?->displayJabatanLabel()
                    ?: $pembuat?->jabatan?->nama_jabatan
                    ?: $item->disposisiMemo?->memo?->pembuat?->jabatan?->nama_jabatan
                    ?: '-';
            }

            $isRead = $item->dilihat_tembusan_at !== null;
            $statusBacaLabel = $isRead ? 'Sudah Dibaca' : 'Belum Dibaca';
            $statusBacaClass = $isRead ? 'is-active' : 'is-unread';
            $readActionStatusClass = $isRead ? 'is-read' : 'is-unread';
            $downloadUrl = $memo ? route('kotakproses.memorandum.cetak', $memo->id_memo) : null;

            $dateHtml = '<span class="tembusan-disposisi-date-text">'.e($tanggalTembusanDisposisiLabel).'</span>';
            $numberHtml = '<div class="tembusan-disposisi-number-text tembusan-disposisi-text-clamp-2" title="'.e($memo?->nomor_memo ?? '-').'">'.e($memo?->nomor_memo ?? '-').'</div>';
            $fromHtml = '<div class="tembusan-disposisi-from-text tembusan-disposisi-text-clamp-2" title="'.e($dariLabel).'">'.e($dariLabel).'</div>';
            $subjectHtml = '<div class="tembusan-disposisi-subject-text tembusan-disposisi-text-clamp-3" title="'.e($memo?->perihal ?? '-').'">'.e($memo?->perihal ?? '-').'</div>';
            $statusHtml = '<div class="tembusan-disposisi-status-stack"><span class="tembusan-disposisi-status-badge '.$statusBacaClass.'">'.$statusBacaLabel.'</span></div>';

            if ($memo) {
                $showUrl = route('memorandum.tembusan.disposisi.show', ['tembusanDisposisiMemo' => $item->id_tembusan_disposisi_memo, 'tab' => 'tab-disposisi']);
                $eyeBtn = '<a href="'.$showUrl.'" class="btn btn-sm tembusan-disposisi-indicator '.$readActionStatusClass.'" title="Detail Disposisi" aria-label="Detail Disposisi"><i class="fas fa-eye"></i></a>';
                if ($downloadUrl) {
                    $dlBtn = '<a href="'.$downloadUrl.'" class="btn btn-sm btn-outline-primary tembusan-disposisi-detail-button" title="Unduh PDF cetak" aria-label="Unduh PDF cetak" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';
                } else {
                    $dlBtn = '<span class="btn btn-sm btn-outline-secondary tembusan-disposisi-detail-button disabled" title="PDF belum tersedia" aria-label="PDF belum tersedia"><i class="fas fa-download"></i></span>';
                }
                $actionHtml = '<div class="tembusan-disposisi-action-icons justify-content-center">'.$eyeBtn.$dlBtn.'</div>';
            } else {
                $actionHtml = '-';
            }

            return [
                'date' => $dateHtml,
                'date_order' => $tanggalTembusanDisposisiOrder,
                'date_raw' => $tanggalTembusanDisposisiOrder,
                'number' => $numberHtml,
                'from' => $fromHtml,
                'subject' => $subjectHtml,
                'status' => $statusHtml,
                'action' => $actionHtml,
                'read_status' => $isRead ? 'read' : 'unread',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function showTembusanDisposisi(TembusanDisposisiMemo $tembusanDisposisiMemo): RedirectResponse
    {
        $user = Auth::user();
        $allowedIds = $this->allowedTembusanRecipientIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        $hasActiveAssignment = $currentAssignmentId > 0;

        $hasAccess = $user->isSuperAdmin()
            || (! empty($allowedAssignmentIds) && filled($tembusanDisposisiMemo->assignment_id) && in_array((int) $tembusanDisposisiMemo->assignment_id, $allowedAssignmentIds, true))
            || (! $hasActiveAssignment && in_array((int) $tembusanDisposisiMemo->id_karyawan, $allowedIds, true))
            || ($hasActiveAssignment && empty($tembusanDisposisiMemo->assignment_id) && in_array((int) $tembusanDisposisiMemo->id_karyawan, $allowedIds, true));

        if (! $hasAccess) {
            return $this->redirectBackWithWarning(
                'memorandum.tembusan.disposisi',
                'Anda tidak memiliki akses ke memorandum ini.'
            );
        }

        $tembusanDisposisiMemo->loadMissing('disposisiMemo.memo');
        $memo = $tembusanDisposisiMemo->disposisiMemo?->memo;

        abort_unless($memo, 404);

        return redirect()->route('memorandum.tembusan.disposisi.detail', [
            'id' => $memo->id_memo,
            'tembusan_disposisi_row' => $tembusanDisposisiMemo->id_tembusan_disposisi_memo,
        ]);
    }

    public function exportTembusanDisposisiExcel()
    {
        $tembusanDisposisi = $this->tembusanDisposisiForCurrentUser();
        $rows = $tembusanDisposisi->map(function ($item): array {
            $memo = $item->disposisiMemo?->memo;
            $statusDisposisi = $item->disposisiMemo?->status === 'batal'
                ? 'Batal disposisi'
                : 'Sudah didisposisikan';

            return [
                filled($this->tembusanDisposisiBusinessDate($item)) ? Carbon::parse($this->tembusanDisposisiBusinessDate($item))->format('d/m/Y') : '-',
                $memo?->nomor_memo ?? '-',
                $item->disposisiMemo?->pembuat?->nama_karyawan ?? ($memo?->pembuat?->nama_karyawan ?? '-'),
                $memo?->perihal ?? '-',
                $statusDisposisi,
            ];
        })->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Dari', 'Perihal', 'Status']), 'tembusan_disposisi_memo_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportTembusanDisposisiPdf(): Response
    {
        $tembusanDisposisi = $this->tembusanDisposisiForCurrentUser();

        $pdf = Pdf::loadView('memorandum.tembusan.disposisi.export-pdf', compact('tembusanDisposisi'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('tembusan_disposisi_memo.pdf');
    }

    private function tembusanDisposisiForCurrentUser()
    {
        $user = Auth::user();
        $allowedIds = $this->allowedTembusanRecipientIdsForSecretary($user);
        $allowedAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);
        $hasAssignmentColumn = Schema::hasColumn('tb_tembusan_disposisi_memo', 'assignment_id');

        $tembusanDisposisiQuery = TembusanDisposisiMemo::query()
            ->with([
                'karyawan.jabatan',
                'karyawan.jabatanAssignments.assignmentType',
                'karyawan.jabatanAssignments.jabatan',
                'assignment.assignmentType',
                'assignment.jabatan',
                'disposisiMemo.pembuat.jabatan',
                'disposisiMemo.pembuat.jabatanAssignments.assignmentType',
                'disposisiMemo.pembuat.jabatanAssignments.jabatan',
                'disposisiMemo.memo.pembuat.jabatan',
                'disposisiMemo.memo.pembuat.jabatanAssignments.assignmentType',
                'disposisiMemo.memo.pembuat.jabatanAssignments.jabatan',
                'disposisiMemo.memo.penandatanganKaryawan.jabatan',
                'disposisiMemo.detail.kepada.jabatan',
                'disposisiMemo.detail.perintah',
            ]);

        if (! $user->isSuperAdmin()) {
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $tembusanDisposisiQuery->where(function ($q) use ($allowedIds, $allowedAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                if ($hasAssignmentColumn && ! empty($allowedAssignmentIds)) {
                    $q->whereIn('assignment_id', $allowedAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallback) use ($allowedIds): void {
                            $fallback->whereNull('assignment_id')
                                ->whereIn('id_karyawan', $allowedIds);
                        });
                    } else {
                        $q->orWhereIn('id_karyawan', $allowedIds);
                    }
                } else {
                    $q->whereIn('id_karyawan', $allowedIds);
                }
            });
        }

        $items = $tembusanDisposisiQuery->get();

        return $items
            ->map(function (TembusanDisposisiMemo $item): TembusanDisposisiMemo {
                $pembuat = $item->disposisiMemo?->pembuat;
                $creatorSnapshot = is_array($item->disposisiMemo?->assignment_snapshot)
                    ? $item->disposisiMemo->assignment_snapshot
                    : [];
                $assignment = $this->memoPreferredActiveAssignment($pembuat);
                $label = trim((string) data_get($creatorSnapshot, 'display_label', ''))
                    ?: trim((string) data_get($creatorSnapshot, 'jabatan_nama_snapshot', ''))
                    ?: $assignment?->displayJabatanLabel()
                    ?: $pembuat?->jabatan?->nama_jabatan
                    ?: $item->disposisiMemo?->memo?->pembuat?->jabatan?->nama_jabatan
                    ?: '-';

                $item->setAttribute('dari_assignment_label', trim((string) $label));

                return $item;
            })
            ->sort(function (TembusanDisposisiMemo $a, TembusanDisposisiMemo $b): int {
                $tanggalComparison = $this->tembusanDisposisiSortTimestamp($this->tembusanDisposisiBusinessDate($b))
                    <=> $this->tembusanDisposisiSortTimestamp($this->tembusanDisposisiBusinessDate($a));

                if ($tanggalComparison !== 0) {
                    return $tanggalComparison;
                }

                $createdComparison = $this->tembusanDisposisiSortTimestamp($b->created_at)
                    <=> $this->tembusanDisposisiSortTimestamp($a->created_at);

                if ($createdComparison !== 0) {
                    return $createdComparison;
                }

                return (int) $b->id_tembusan_disposisi_memo <=> (int) $a->id_tembusan_disposisi_memo;
            })
            ->values();
    }

    public function show($id, HistoricalMemoActorPresenter $historicalMemoActorPresenter): View|RedirectResponse
    {
        $user = Auth::user();

        $memo = Memo::with([
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'pembuat.jabatanAssignments.jabatan',
            'pembuatAssignment.jabatan',
            'pembuatAssignment.assignmentType',
            'penerima.karyawan.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'penandatanganAssignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'pemeriksaKaryawan.jabatan',
            'pemeriksaKaryawan.jabatanAssignments.assignmentType',
            'pemeriksaKaryawan.jabatanAssignments.jabatan',
            'pemeriksaAssignment.jabatan',
            'pemeriksaAssignment.assignmentType',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'lampiran',
        ])->findOrFail($id);

        $canView = Memo::query()
            ->where('id_memo', $memo->id_memo)
            ->visibleTo($user)
            ->exists();

        if (! $canView) {
            return $this->redirectBackWithWarning(
                'memorandum.masuk',
                'Anda tidak memiliki akses ke memorandum ini.'
            );
        }

        $memo->penerima()
            ->where('karyawan_id', $user->id_karyawan)
            ->whereIn('tipe', ['kepada', 'tembusan'])
            ->update(['updated_at' => now()]);

        $historicalActors = collect(['pembuat', 'pemeriksa', 'penandatangan'])
            ->mapWithKeys(fn (string $role): array => [$role => $historicalMemoActorPresenter->context($memo, $role)])
            ->all();

        return view('memorandum.show', compact('memo', 'historicalActors'));
    }

    /**
     * Resolve user ID and any associated alias/clone user IDs (e.g. NIK clones like 1102148.1).
     *
     * @return array<int>
     */
    private function resolveEmployeeAndAliasIds($user): array
    {
        $userId = (int) $user->id_karyawan;
        $ids = [$userId];

        $rawNik = trim((string) ($user->nik ?? ''));
        if ($rawNik !== '') {
            $baseNik = preg_replace('/(\.1|\.2|\.plh|\.plt).*$/i', '', $rawNik);
            if ($baseNik !== '') {
                $aliasIds = DB::table('tb_karyawan')
                    ->where('nik', $baseNik)
                    ->orWhere('nik', 'LIKE', $baseNik.'.%')
                    ->pluck('id_karyawan')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
                $ids = array_merge($ids, $aliasIds);
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function allowedIncomingRecipientIds($user): array
    {
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $atasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];

        return array_values(array_unique(array_filter(array_merge(
            $this->resolveEmployeeAndAliasIds($user),
            $atasanIds
        ))));
    }

    private function allowedIncomingRecipientAssignmentIds($user): array
    {
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);

        if ($userAssignmentId > 0) {
            $assignmentIds = [$userAssignmentId];
        } else {
            $allowedKaryawanIds = $this->allowedIncomingRecipientIds($user);
            $assignmentIds = JabatanAssignment::query()
                ->whereIn('karyawan_id', $allowedKaryawanIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        if ($scope->isSekretaris()) {
            $assignmentIds = array_values(array_unique(array_merge(
                $assignmentIds,
                $scope->getAllowedSuperiorAssignmentIds()
            )));
        }

        return array_values(array_unique(array_filter($assignmentIds)));
    }

    private function incomingMemoEagerRelations(): array
    {
        return [
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'penerima.karyawan.currentAssignment.assignmentType',
            'penerima.karyawan.currentAssignment.jabatan',
            'penerima.karyawan.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.activeAssignment.assignmentType',
            'penandatanganKaryawan.activeAssignment.jabatan',
            'penandatanganKaryawan.currentAssignment.assignmentType',
            'penandatanganKaryawan.currentAssignment.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
        ];
    }

    private function tembusanMemoEagerRelations(): array
    {
        return [
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'penerima.karyawan.currentAssignment.assignmentType',
            'penerima.karyawan.currentAssignment.jabatan',
            'penerima.karyawan.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.activeAssignment.assignmentType',
            'penandatanganKaryawan.activeAssignment.jabatan',
            'penandatanganKaryawan.currentAssignment.assignmentType',
            'penandatanganKaryawan.currentAssignment.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
        ];
    }

    private function incomingMemosForCurrentUser()
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $hasReadTrackingColumn = Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at');
        $allowedRecipientIds = $this->allowedIncomingRecipientIds($user);
        $allowedRecipientAssignmentIds = $this->allowedIncomingRecipientAssignmentIds($user);
        $hasDocRecipients = Schema::hasTable('tb_document_recipients');
        $hasAssignmentColumn = Schema::hasColumn('tb_memo_penerima', 'assignment_id');

        $memos = Memo::with($this->incomingMemoEagerRelations())
            ->excludeNotaDinas()
            ->whereIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN])
            ->where(function ($q) use ($user, $allowedRecipientIds, $allowedRecipientAssignmentIds, $hasDocRecipients, $hasAssignmentColumn) {
                if ($user->isSuperAdmin()) {
                    return;
                }

                $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

                $q->where(function ($sub) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasDocRecipients, $hasAssignmentColumn, $hasActiveAssignment) {
                    $sub->whereHas('penerima', function ($p) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment) {
                        $p->where('tipe', 'kepada')
                            ->where(function ($inner) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment) {
                                if ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds)) {
                                    $inner->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                                    if ($hasActiveAssignment) {
                                        $inner->orWhere(function ($fallback) use ($allowedRecipientIds): void {
                                            $fallback->whereNull('assignment_id')
                                                ->whereIn('karyawan_id', $allowedRecipientIds);
                                        });
                                    } else {
                                        $inner->orWhereIn('karyawan_id', $allowedRecipientIds);
                                    }
                                } else {
                                    $inner->orWhereIn('karyawan_id', $allowedRecipientIds);
                                }
                            });
                    });

                    if ($hasDocRecipients && ! empty($allowedRecipientAssignmentIds)) {
                        $sub->orWhereHas('documentRecipients', function ($r) use ($allowedRecipientAssignmentIds) {
                            $r->where('recipient_group', 'kepada')
                                ->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                        });
                    }
                });
            })
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->get();

        $memoIds = $memos->pluck('id_memo')->all();
        $disposisiDoneMemoIds = [];
        if (! empty($memoIds)) {
            $disposisiBatchQuery = DisposisiMemo::query()
                ->whereIn('memo_id', $memoIds)
                ->where('source', DisposisiMemo::SOURCE_MASUK)
                ->where('status', 'aktif')
                ->where(function ($query): void {
                    $query->whereHas('detail')
                        ->orWhereHas('tembusanDisposisiMemo');
                });

            if (! $user->isSuperAdmin()) {
                $disposisiBatchQuery->whereIn('dibuat_oleh', $allowedRecipientIds);
            }

            $disposisiDoneMemoIds = $disposisiBatchQuery->pluck('memo_id')
                ->map(fn ($id) => (int) $id)
                ->flip()
                ->all();
        }

        return $memos
            ->map(function (Memo $memo) use ($userId, $allowedRecipientIds, $hasReadTrackingColumn, $disposisiDoneMemoIds) {
                // Rule bisnis terkunci:
                // sekretaris boleh melihat memo masuk atasan yang diwakili, tetapi status baca yang tampil
                // tetap mengikuti row penerima utama/atasan. Sekretaris tidak punya status baca terpisah
                // untuk memo atasan, dan membuka detail oleh sekretaris tidak boleh mengubah
                // dilihat_penerima_at milik atasan.
                // Memorandum Masuk memakai kolom baca nyata pada relasi penerima utama.
                $penerimaUtama = $memo->penerima->first(function ($penerima) use ($userId) {
                    return (int) $penerima->karyawan_id === (int) $userId
                        && (string) $penerima->tipe === 'kepada';
                });

                if (! $penerimaUtama) {
                    $penerimaUtama = $memo->penerima->first(function ($penerima) use ($allowedRecipientIds) {
                        return in_array((int) $penerima->karyawan_id, $allowedRecipientIds, true)
                            && (string) $penerima->tipe === 'kepada';
                    });
                }

                $sudahDisposisi = isset($disposisiDoneMemoIds[(int) $memo->id_memo]);
                $memoSudahDilihat = $hasReadTrackingColumn && $penerimaUtama?->dilihat_penerima_at !== null;
                $memo->setAttribute(
                    'memo_masuk_sudah_disposisi',
                    $sudahDisposisi
                );
                $memo->setAttribute(
                    'penerima_utama_sudah_dilihat',
                    $memoSudahDilihat || $sudahDisposisi
                );
                $memo->setAttribute('memo_masuk_dari_label', $this->memoMasukDariLabel($memo));
                $memo->setAttribute('memo_dari_nama', $this->memoSignerName($memo));
                $memo->setAttribute('tujuan_memo', $this->memoMasukTujuanLabels($memo));

                return $memo;
            })
            ->sort(function (Memo $a, Memo $b): int {
                $dateComparison = $this->memoMasukSortTimestamp($b->tanggal_memo)
                    <=> $this->memoMasukSortTimestamp($a->tanggal_memo);

                return $dateComparison !== 0
                    ? $dateComparison
                    : (int) $b->id_memo <=> (int) $a->id_memo;
            })
            ->values();
    }

    private function memoMasukSortTimestamp($value): int
    {
        if (blank($value)) {
            return 0;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        return Carbon::parse($value)->getTimestamp();
    }

    private function memoMasukTujuanLabels(Memo $memo): array
    {
        $canonicalRecipients = $memo->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->sortBy('sequence')
            ->values();

        $refDate = $memo->tanggal_memo ?? $memo->created_at;

        if ($canonicalRecipients->isNotEmpty()) {
            // Keep the PLH assignment visible when the same jabatan also has a
            // definitive assignment; the stored recipients remain untouched.
            return $canonicalRecipients
                ->groupBy(fn ($recipient) => $this->memoRecipientJabatanKey($recipient))
                ->map(function ($recipients) use ($refDate): string {
                    $preferred = $recipients->first(fn ($recipient) => ! $this->memoRecipientIsDefinitive($recipient));
                    $recipient = $preferred ?: $recipients->first();

                    return $this->memoRecipientAssignmentLabel($recipient, $refDate);
                })
                ->filter()
                ->values()
                ->all();
        }

        return $memo->penerima
            ->where('tipe', 'kepada')
            ->map(function ($penerima) use ($refDate): string {
                $resolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $penerima->karyawan,
                    legacyLabel: $penerima->nama_custom,
                    referenceDate: $refDate
                );

                if ($resolved !== '' && $resolved !== '-') {
                    return $resolved;
                }

                $assignment = $this->memoPreferredActiveAssignment($penerima->karyawan);
                $label = $assignment?->displayJabatanLabel()
                    ?: $penerima->karyawan?->jabatan?->nama_jabatan
                    ?: $penerima->nama_custom
                    ?: $penerima->karyawan?->nama_karyawan;

                return trim((string) $label);
            })
            ->filter()
            ->values()
            ->all();
    }

    private function memoMasukDariLabel(Memo $memo): string
    {
        return $this->memoSignerLabel($memo);
    }

    private function memoSignerLabel(Memo $memo): string
    {
        $signer = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
                ->where('actor_role', DocumentActor::ROLE_SIGNER)
                ->sortBy('actor_sequence')
                ->first()
            : null;

        $refDate = $memo->tanggal_memo ?? $memo->created_at;
        $timeAwareLabel = TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $memo->penandatanganKaryawan,
            assignment: $memo->penandatanganAssignment ?? $signer?->assignment,
            snapshotLabel: data_get($signer?->assignment_snapshot, 'display_label') ?: $signer?->display_label,
            referenceDate: $refDate
        );

        if ($timeAwareLabel !== '' && $timeAwareLabel !== '-') {
            return $timeAwareLabel;
        }

        return trim((string) (
            $signer?->assignment?->displayJabatanLabel()
            ?: $this->memoPreferredActiveAssignment($memo->penandatanganKaryawan)?->displayJabatanLabel()
            ?: data_get($signer?->assignment_snapshot, 'display_label')
            ?: $signer?->display_label
            ?: $memo->penandatanganKaryawan?->jabatan?->nama_jabatan
            ?: $memo->penandatanganKaryawan?->nama_karyawan
            ?: '-'
        ));
    }

    private function memoSignerName(Memo $memo): string
    {
        $signer = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
                ->where('actor_role', DocumentActor::ROLE_SIGNER)
                ->sortBy('actor_sequence')
                ->first()
            : null;

        return trim((string) (
            data_get($signer?->assignment_snapshot, 'karyawan_nama_snapshot')
            ?: $signer?->assignment?->karyawan?->nama_karyawan
            ?: $this->memoPreferredActiveAssignment($memo->penandatanganKaryawan)?->karyawan?->nama_karyawan
            ?: $memo->penandatanganKaryawan?->nama_karyawan
            ?: '-'
        ));
    }

    private function memoRecipientAssignmentLabel(?DocumentRecipient $recipient, $referenceDate = null): string
    {
        if (! $recipient) {
            return '';
        }

        if ($referenceDate !== null) {
            $resolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $recipient->karyawan ?? $recipient->assignment?->karyawan,
                assignment: $recipient->assignment,
                snapshotLabel: data_get($recipient->assignment_snapshot, 'display_label') ?: $recipient->display_label,
                legacyLabel: $recipient->manual_label,
                referenceDate: $referenceDate
            );

            if ($resolved !== '' && $resolved !== '-') {
                return $resolved;
            }
        }

        return trim((string) (
            $recipient->assignment?->displayJabatanLabel()
            ?: data_get($recipient->assignment_snapshot, 'display_label')
            ?: $recipient->display_label
            ?: $recipient->manual_label
            ?: ''
        ));
    }

    private function memoRecipientJabatanKey(DocumentRecipient $recipient): string
    {
        $jabatanId = data_get($recipient->assignment_snapshot, 'jabatan_id_snapshot')
            ?: $recipient->assignment?->jabatan_id;

        if ((int) $jabatanId > 0) {
            return 'jabatan:'.(int) $jabatanId;
        }

        return 'label:'.mb_strtolower($this->memoRecipientAssignmentLabel($recipient));
    }

    private function memoRecipientIsDefinitive(DocumentRecipient $recipient): bool
    {
        $code = strtoupper(trim((string) (
            data_get($recipient->assignment_snapshot, 'assignment_type_code_snapshot')
            ?: $recipient->assignment?->assignmentType?->code
            ?: ''
        )));
        $label = strtoupper(trim((string) (
            data_get($recipient->assignment_snapshot, 'assignment_type_name_snapshot')
            ?: $recipient->assignment?->assignmentType?->display_name
            ?: ''
        )));

        return in_array($code, ['DEFINITIF', 'DEFINITIVE'], true)
            || in_array($label, ['DEFINITIF', 'DEFINITIVE'], true);
    }

    private function outgoingMemosForCurrentUser()
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $hasReadTrackingColumn = Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at');

        return Memo::with([
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'penerima.karyawan.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatanAssignments.jabatan',
            'tembusanMemo',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'pemeriksaKaryawan.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.activeAssignment.assignmentType',
            'penandatanganKaryawan.activeAssignment.jabatan',
            'penandatanganKaryawan.currentAssignment.assignmentType',
            'penandatanganKaryawan.currentAssignment.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
        ])
            ->excludeNotaDinas()
            ->whereIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN])
            ->where(function ($query) use ($user, $userId) {
                if ($user->isSuperAdmin()) {
                    return;
                }

                $query->where('pembuat_id', $userId)
                    ->orWhere('pemeriksa_id', $userId)
                    ->orWhere('penandatangan_id', $userId);
            })
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->get();

        $memoIds = $memos->pluck('id_memo')->all();
        $activeDispositionMemoIds = ! empty($memoIds)
            ? DisposisiMemo::query()
                ->whereIn('memo_id', $memoIds)
                ->where('status', 'aktif')
                ->where(function ($query): void {
                    $query->whereHas('detail')
                        ->orWhereHas('tembusanDisposisiMemo');
                })
                ->pluck('memo_id')
                ->unique()
                ->flip()
                ->all()
            : [];

        return $memos->map(function (Memo $memo) use ($hasReadTrackingColumn, $activeDispositionMemoIds) {
            $penerimaUtama = $memo->penerima->where('tipe', 'kepada')->values();
            $tembusan = $memo->tembusanMemo->values();
            $canonicalTembusan = $memo->documentRecipients
                ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                ->values();

            if ($canonicalTembusan->isNotEmpty()) {
                $tembusan = $canonicalTembusan;
            }

            $hasReadRecipient = $hasReadTrackingColumn
                ? $penerimaUtama->isNotEmpty() && $penerimaUtama->contains(fn ($penerima) => $penerima->dilihat_penerima_at !== null)
                : null;

            $hasDispositionActivity = isset($activeDispositionMemoIds[$memo->id_memo]);

            $activeReadAndDispositionStatus = $hasReadRecipient === true && $hasDispositionActivity;

            $memo->setAttribute('jumlah_penerima_utama', $penerimaUtama->count());
            $memo->setAttribute('jumlah_tembusan', $tembusan->count());
            $memo->setAttribute(
                'penerima_utama_status_baca',
                $hasReadTrackingColumn ? $activeReadAndDispositionStatus : null
            );
            $memo->setAttribute('memo_dari_label', $this->memoSignerLabel($memo));
            $memo->setAttribute('memo_dari_nama', $this->memoSignerName($memo));
            $memo->setAttribute('memo_tujuan_labels', $this->memoOutgoingTujuanLabels($memo));

            return $memo;
        });
    }

    private function tembusanMemosForCurrentUser()
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $hasReadTrackingColumn = Schema::hasColumn('tb_tembusan_memo', 'dilihat_tembusan_at');
        $allowedRecipientIds = $this->allowedTembusanRecipientIdsForSecretary($user);

        $allowedRecipientAssignmentIds = $this->allowedTembusanRecipientAssignmentIdsForSecretary($user);
        $hasAssignmentColumn = Schema::hasColumn('tb_tembusan_memo', 'assignment_id');

        $memos = Memo::with([
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'penerima.karyawan.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.currentAssignment.assignmentType',
            'penandatanganKaryawan.currentAssignment.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
        ])
            ->excludeNotaDinas()
            ->whereIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN])
            ->whereHas('tembusanMemo', function ($tembusan) use ($user, $allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn) {
                // Modul Tembusan Memorandum hanya memakai relasi tb_tembusan_memo.
                if ($user->isSuperAdmin()) {
                    return;
                }

                $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

                $tembusan->where(function ($query) use ($allowedRecipientIds, $allowedRecipientAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                    if ($hasAssignmentColumn && ! empty($allowedRecipientAssignmentIds)) {
                        $query->whereIn('assignment_id', $allowedRecipientAssignmentIds);
                        if ($hasActiveAssignment) {
                            $query->orWhere(function ($fallback) use ($allowedRecipientIds): void {
                                $fallback->whereNull('assignment_id')
                                    ->whereIn('id_karyawan', $allowedRecipientIds);
                            });
                        } else {
                            $query->orWhereIn('id_karyawan', $allowedRecipientIds);
                        }
                    } else {
                        $query->whereIn('id_karyawan', $allowedRecipientIds);
                    }
                });
            })
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->get();

        $tembusanActorByMemo = $memos->mapWithKeys(function (Memo $memo) use ($userId, $allowedRecipientIds, $allowedRecipientAssignmentIds): array {
            $tembusanSaatIni = null;
            if (! empty($allowedRecipientAssignmentIds)) {
                $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($allowedRecipientAssignmentIds) {
                    return in_array((int) $tembusan->assignment_id, $allowedRecipientAssignmentIds, true);
                });
            }

            if (! $tembusanSaatIni) {
                $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($userId, $allowedRecipientIds) {
                    return empty($tembusan->assignment_id)
                        && (
                            (int) $tembusan->id_karyawan === (int) $userId
                            || in_array((int) $tembusan->id_karyawan, $allowedRecipientIds, true)
                        );
                });
            }

            return [(int) $memo->id_memo => (int) ($tembusanSaatIni?->id_karyawan ?? 0)];
        });

        $disposisiMemoKeys = DisposisiMemo::query()
            ->whereIn('memo_id', $memos->modelKeys())
            ->whereIn('dibuat_oleh', $tembusanActorByMemo->filter()->values()->all())
            ->where('source', DisposisiMemo::SOURCE_TEMBUSAN)
            ->where('status', 'aktif')
            ->where(function ($query): void {
                $query
                    ->whereHas('detail')
                    ->orWhereHas('tembusanDisposisiMemo');
            })
            ->get(['memo_id', 'dibuat_oleh'])
            ->mapWithKeys(fn (DisposisiMemo $disposisiMemo): array => [
                (int) $disposisiMemo->memo_id.':'.(int) $disposisiMemo->dibuat_oleh => true,
            ]);

        return $memos->map(function (Memo $memo) use (
            $userId,
            $allowedRecipientIds,
            $hasReadTrackingColumn,
            $tembusanActorByMemo,
            $disposisiMemoKeys
        ) {
            // Status baca list Tembusan Memorandum hanya membaca tb_tembusan_memo.
            // Jika sekretaris sedang monitoring tembusan atasan, status yang tampil
            // tetap mengikuti row tembusan yang sah tanpa mengubah data baca.
            $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($userId) {
                return (int) $tembusan->id_karyawan === (int) $userId;
            });

            if (! $tembusanSaatIni) {
                $tembusanSaatIni = $memo->tembusanMemo->first(function ($tembusan) use ($allowedRecipientIds) {
                    return in_array((int) $tembusan->id_karyawan, $allowedRecipientIds, true);
                });
            }

            $memo->setAttribute(
                'tembusan_sudah_dilihat',
                $hasReadTrackingColumn && $tembusanSaatIni?->dilihat_tembusan_at !== null
            );

            $tembusanActorId = (int) ($tembusanActorByMemo[(int) $memo->id_memo] ?? 0);
            $memo->setAttribute(
                'tembusan_sudah_disposisi',
                $tembusanActorId > 0
                    && (bool) ($disposisiMemoKeys[(int) $memo->id_memo.':'.$tembusanActorId] ?? false)
            );
            $memo->setAttribute('memo_dari_label', $this->memoSignerLabel($memo));
            $memo->setAttribute('memo_dari_nama', $this->memoSignerName($memo));
            $memo->setAttribute('memo_tujuan_labels', $this->memoOutgoingTujuanLabels($memo));

            return $memo;
        });
    }

    private function memoOutgoingTujuanLabels(Memo $memo): array
    {
        $refDate = $memo->tanggal_memo ?? $memo->created_at;

        $canonicalRecipients = $memo->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->sortBy('sequence')
            ->map(fn (DocumentRecipient $recipient): string => $this->memoRecipientAssignmentLabel($recipient, $refDate))
            ->filter()
            ->values();

        if ($canonicalRecipients->isNotEmpty()) {
            return $canonicalRecipients->all();
        }

        return $memo->penerima
            ->where('tipe', 'kepada')
            ->map(function ($recipient) use ($refDate): string {
                $resolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $recipient->karyawan,
                    legacyLabel: $recipient->nama_custom,
                    referenceDate: $refDate
                );

                if ($resolved !== '' && $resolved !== '-') {
                    return $resolved;
                }

                return trim((string) (
                    $this->memoPreferredActiveAssignment($recipient->karyawan)?->displayJabatanLabel()
                    ?: $recipient->karyawan?->jabatan?->nama_jabatan
                    ?: $recipient->nama_custom
                    ?: '-'
                ));
            })
            ->filter(fn (string $label): bool => $label !== '-')
            ->values()
            ->all();
    }

    /**
     * @return array{0:array<int,string>,1:array<int,string>}
     */
    private function memoDisposisiHistorySummaryLabels(Collection $history): array
    {
        $directLabels = $history
            ->filter(fn (DisposisiDetail $detail): bool => ! (bool) $detail->getAttribute('is_tembusan_history'))
            ->map(fn (DisposisiDetail $detail): string => $this->memoDisposisiHistoryRecipientLabel($detail))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $tembusanLabels = $history
            ->filter(fn (DisposisiDetail $detail): bool => (bool) $detail->getAttribute('is_tembusan_history'))
            ->map(fn (DisposisiDetail $detail): string => $this->memoDisposisiHistoryRecipientLabel($detail))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [$directLabels, $tembusanLabels];
    }

    private function memoDisposisiHistoryRecipientLabel(DisposisiDetail $detail): string
    {
        $snapshot = is_array($detail->kepada_assignment_snapshot) ? $detail->kepada_assignment_snapshot : [];
        $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));
        if ($snapshotLabel !== '') {
            return $snapshotLabel;
        }

        $snapshotJabatan = trim((string) data_get($snapshot, 'jabatan_nama_snapshot', ''));
        if ($snapshotJabatan !== '') {
            return $snapshotJabatan;
        }

        $legacyJabatan = trim((string) ($detail->kepada_jabatan_snapshot ?? ''));
        if ($legacyJabatan !== '') {
            return $legacyJabatan;
        }

        $preferredAssignmentLabel = trim((string) (
            $this->memoPreferredActiveAssignment($detail->kepada)?->displayJabatanLabel()
            ?: ''
        ));

        if ($preferredAssignmentLabel !== '') {
            return $preferredAssignmentLabel;
        }

        $jabatanName = trim((string) ($detail->kepada?->jabatan?->nama_jabatan ?? ''));
        if ($jabatanName !== '') {
            return $jabatanName;
        }

        $recipientName = trim((string) ($detail->kepada?->nama_karyawan ?? ''));

        return $recipientName !== '' ? $recipientName : '-';
    }

    private function memoPreferredActiveAssignment($karyawan): ?JabatanAssignment
    {
        if (! $karyawan) {
            return null;
        }

        $assignments = $karyawan->relationLoaded('jabatanAssignments')
            ? $karyawan->jabatanAssignments
            : collect();

        if ($assignments->isNotEmpty()) {
            return $assignments
                ->filter(fn (JabatanAssignment $assignment): bool => $assignment->status === JabatanAssignment::STATUS_AKTIF)
                ->sort(function (JabatanAssignment $left, JabatanAssignment $right): int {
                    $leftCode = strtoupper(trim((string) ($left->assignmentType?->code ?? '')));
                    $rightCode = strtoupper(trim((string) ($right->assignmentType?->code ?? '')));
                    $leftPriority = in_array($leftCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;
                    $rightPriority = in_array($rightCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;

                    if ($leftPriority !== $rightPriority) {
                        return $leftPriority <=> $rightPriority;
                    }

                    if ((bool) $left->is_primary !== (bool) $right->is_primary) {
                        return (bool) $right->is_primary <=> (bool) $left->is_primary;
                    }

                    return ($right->mulai_at?->getTimestamp() ?? 0)
                        <=> ($left->mulai_at?->getTimestamp() ?? 0)
                        ?: ((int) $right->id <=> (int) $left->id);
                })
                ->first();
        }

        return $karyawan->activeAssignment ?: $karyawan->currentAssignment;
    }

    /**
     * @return array<int>
     */
    private function allowedTembusanRecipientIdsForSecretary($user): array
    {
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $allowedIds = $this->resolveEmployeeAndAliasIds($user);

        if ($scope->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $scope->getAllowedSuperiorKaryawanIds());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    /**
     * @return array<int>
     */
    private function allowedTembusanRecipientAssignmentIdsForSecretary($user): array
    {
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);

        if ($userAssignmentId > 0) {
            $assignmentIds = [$userAssignmentId];
        } else {
            $allowedKaryawanIds = $this->allowedTembusanRecipientIdsForSecretary($user);
            $assignmentIds = JabatanAssignment::query()
                ->whereIn('karyawan_id', $allowedKaryawanIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        if ($scope->isSekretaris()) {
            $assignmentIds = array_merge(
                $assignmentIds,
                $scope->getAllowedSuperiorAssignmentIds()
            );
        }

        return array_values(array_unique(array_filter($assignmentIds)));
    }
}
