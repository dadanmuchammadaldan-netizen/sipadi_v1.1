<?php

/**
 * SIPADI ENTERPRISE RELEASE
 * PATCH_ID: 20261104-CUMULATIVE-SSOT-DISPOSISI
 * MODULE: DashboardController (SSOT Pure Read Sync)
 */

namespace App\Http\Controllers;

use App\Models\DisposisiDetail;
use App\Models\DashboardAlert;
use App\Models\DisposisiMemo;
use App\Models\DisposisiSurat;
use App\Models\DisposisiSuratDetail;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    private static array $schemaTableCache = [];
    private static array $schemaColumnCache = [];
    private ?array $cachedAllowedActorUserIds = null;
    private ?array $cachedAllowedWorkflowAssignmentIds = null;
    private ?array $cachedSuratMasukAssignmentAccessIds = null;

    private function hasTable(string $table): bool
    {
        return self::$schemaTableCache[$table] ??= Schema::hasTable($table);
    }

    private function hasColumn(string $table, string $column): bool
    {
        return self::$schemaColumnCache[$table . '.' . $column] ??= Schema::hasColumn($table, $column);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $invalidJabatanMessage = $user instanceof Karyawan
            ? $user->invalidLoginAccessMessage()
            : 'Akun Anda tidak memiliki akses login yang valid. Silakan hubungi admin.';

        if (! ($user instanceof Karyawan) || ! $user->loadMissing('jabatan', 'level')->hasValidLoginAccess()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'nik' => $invalidJabatanMessage,
            ]);
        }

        if ($user->hasAdminPrivileges()) {
            return redirect()->route('superadmin.dashboard');
        }

        $userId = $user->id_karyawan;
        $statsCacheKey = 'dashboard_stats_' . (int) $userId . '_' . (int) ($user->current_assignment_id ?? 0);

        $stats = \Illuminate\Support\Facades\Cache::remember($statsCacheKey, 30, function () use ($user, $userId): array {
            $allowedActorUserIds = $this->allowedActorUserIds($user);

            $dashboardSuratMasukCount = $this->safeCount(function () use ($user): int {
                return $this->countSuratMasukFromSuratMasukTable($user);
            });

            $dashboardSuratKeluarCount = $this->safeCount(function () use ($user, $allowedActorUserIds): int {
                $suratKeluarQuery = SuratKeluar::query();

                if (! $user->isSuperAdmin()) {
                    $suratKeluarQuery->where(function (Builder $query) use ($allowedActorUserIds) {
                        $query->whereIn('pembuat_id', $allowedActorUserIds)
                            ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                            ->orWhereIn('penandatangan_id', $allowedActorUserIds)
                            ->orWhereIn('penandatangan_lain_id', $allowedActorUserIds);
                    });
                }

                $suratKeluarQuery->where('status_surat', SuratKeluar::STATUS_SELESAI);

                return $suratKeluarQuery->count();
            });

            $dashboardSuratDisposisiMasukCount = $this->safeCount(function () use ($user): int {
                return $this->countSuratDisposisiMasukFromTable($user);
            });

            $dashboardSuratDisposisiKeluarCount = $this->safeCount(function () use ($user): int {
                return $this->countSuratDisposisiKeluarFromTable($user);
            });

            $dashboardMemoMasukCount = $this->safeCount(function () use ($user): int {
                return $this->countMemoMasukFromTable($user);
            });

            $dashboardMemoKeluarCount = $this->safeCount(function () use ($user): int {
                return $this->countMemoKeluarFromTable($user);
            });

            $dashboardMemoDisposisiMasukCount = $this->safeCount(function () use ($user): int {
                return $this->countMemoDisposisiMasukFromTable($user);
            });

            $dashboardMemoDisposisiKeluarCount = $this->safeCount(function () use ($user): int {
                return $this->countMemoDisposisiKeluarFromTable($user);
            });

            $memoDraft = $this->safeCount(function () use ($userId): int {
                return Memo::query()
                    ->where('pembuat_id', $userId)
                    ->whereIn('status_memo', [Memo::STATUS_DRAFT, Memo::STATUS_REVISI])
                    ->count();
            });

            $memoDikirim = $this->safeMemoDirectRelationCount($userId, function (Builder $query): void {
                $query->whereIn('status_memo', [Memo::STATUS_MENUNGGU_PERSETUJUAN, Memo::STATUS_MENUNGGU_TTD]);
            });

            $memoSelesai = $this->safeMemoDirectRelationCount($userId, function (Builder $query): void {
                $query->where('status_memo', Memo::STATUS_SELESAI);
            });

            $pendingPemeriksa = $this->safeCount(function () use ($userId): int {
                return MemoApproval::where('karyawan_id', $userId)
                    ->where('role', 'pemeriksa')
                    ->where('status', 'pending')
                    ->whereHas('memo', function ($q) {
                        $q->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN);
                    })
                    ->count();
            });

            $pendingPenandatangan = $this->safeCount(function () use ($userId): int {
                return MemoApproval::where('karyawan_id', $userId)
                    ->where('role', 'penandatangan')
                    ->where('status', 'pending')
                    ->whereHas('memo', function ($q) {
                        $q->where('status_memo', Memo::STATUS_MENUNGGU_TTD);
                    })
                    ->count();
            });

            return [
                'dashboardSuratMasukCount' => $dashboardSuratMasukCount,
                'dashboardSuratKeluarCount' => $dashboardSuratKeluarCount,
                'dashboardSuratDisposisiMasukCount' => $dashboardSuratDisposisiMasukCount,
                'dashboardSuratDisposisiKeluarCount' => $dashboardSuratDisposisiKeluarCount,
                'dashboardMemoMasukCount' => $dashboardMemoMasukCount,
                'dashboardMemoKeluarCount' => $dashboardMemoKeluarCount,
                'dashboardMemoDisposisiMasukCount' => $dashboardMemoDisposisiMasukCount,
                'dashboardMemoDisposisiKeluarCount' => $dashboardMemoDisposisiKeluarCount,
                'memoDraft' => $memoDraft,
                'memoDikirim' => $memoDikirim,
                'memoSelesai' => $memoSelesai,
                'pendingPemeriksa' => $pendingPemeriksa,
                'pendingPenandatangan' => $pendingPenandatangan,
                'pendingApproval' => $pendingPemeriksa + $pendingPenandatangan,
            ];
        });

        extract($stats);
        $dashboardAlerts = collect();

        try {
            if ($this->hasTable('tb_dashboard_alerts')) {
                $dashboardAlerts = DashboardAlert::query()
                    ->with('creator.jabatan')
                    ->activeForDisplay()
                    ->get();
            }
        } catch (Throwable $e) {
            $dashboardAlerts = collect();
        }

        $activeMode = 'klasik';
        $viewName = 'dashboard-old';

        // ================= TRACKING DOKUMEN (HANYA DITAMPILKAN DI MODE MODERN) =================
        $trackingSuratKeluarList = collect();
        $trackingMemoList = collect();
        $trackingSuratTugasList = collect();

        if ($activeMode === 'modern') {
            $allowedWorkflowAssignmentIds = $this->allowedWorkflowAssignmentIds($user);

            try {
                if ($this->hasTable('tb_surat_keluar')) {
                    $trackingSuratKeluarList = SuratKeluar::query()
                        ->with([
                            'pembuat.jabatan',
                            'pembuat.currentAssignment.jabatan',
                            'pemeriksa.jabatan',
                            'penandatangan.jabatan',
                            'documentActors.assignment.jabatan',
                            'documentRecipients.assignment.jabatan',
                        ])
                        ->where(function (Builder $query) use ($allowedActorUserIds, $allowedWorkflowAssignmentIds) {
                            $query->whereIn('pembuat_id', $allowedActorUserIds)
                                ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                                ->orWhereIn('penandatangan_id', $allowedActorUserIds);

                            if (! empty($allowedWorkflowAssignmentIds) && $this->hasTable('tb_document_actors')) {
                                $query->orWhereHas('documentActors', function ($actorQuery) use ($allowedWorkflowAssignmentIds) {
                                    $actorQuery->whereIn('assignment_id', $allowedWorkflowAssignmentIds);
                                });
                            }

                            if (! empty($allowedActorUserIds) && $this->hasTable('tb_surat_keluar_pemeriksa')) {
                                $query->orWhereHas('pemeriksaRelasi', function ($chainQuery) use ($allowedActorUserIds) {
                                    $chainQuery->whereIn('karyawan_id', $allowedActorUserIds);
                                });
                            }
                        })
                        ->whereNotIn('status_surat', [SuratKeluar::STATUS_SELESAI, SuratKeluar::STATUS_BATAL])
                        ->latest('updated_at')
                        ->take(5)
                        ->get();
                }
            } catch (Throwable $e) {
                $trackingSuratKeluarList = collect();
            }

            try {
                if ($this->hasTable('tb_memo')) {
                    $trackingMemoList = Memo::query()
                        ->with([
                            'pembuat.jabatan',
                            'pembuat.currentAssignment.jabatan',
                            'pembuatAssignment.jabatan',
                            'pemeriksaKaryawan.jabatan',
                            'pemeriksaAssignment.jabatan',
                            'penandatanganKaryawan.jabatan',
                            'penandatanganAssignment.jabatan',
                            'penerima.karyawan.currentAssignment.jabatan',
                            'penerima.assignment.jabatan',
                            'documentActors.assignment.jabatan',
                            'documentRecipients.assignment.jabatan',
                        ])
                        ->where(function (Builder $query) use ($allowedActorUserIds, $allowedWorkflowAssignmentIds) {
                            $query->whereIn('pembuat_id', $allowedActorUserIds)
                                ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                                ->orWhereIn('penandatangan_id', $allowedActorUserIds);

                            if (! empty($allowedWorkflowAssignmentIds)) {
                                if ($this->hasColumn('tb_memo', 'pembuat_assignment_id')) {
                                    $query->orWhereIn('pembuat_assignment_id', $allowedWorkflowAssignmentIds);
                                }
                                if ($this->hasColumn('tb_memo', 'pemeriksa_assignment_id')) {
                                    $query->orWhereIn('pemeriksa_assignment_id', $allowedWorkflowAssignmentIds);
                                }
                                if ($this->hasColumn('tb_memo', 'penandatangan_assignment_id')) {
                                    $query->orWhereIn('penandatangan_assignment_id', $allowedWorkflowAssignmentIds);
                                }
                            }

                            if ($this->hasTable('tb_memo_approval')) {
                                $query->orWhereHas('approval', function ($approvalQuery) use ($allowedActorUserIds, $allowedWorkflowAssignmentIds) {
                                    $approvalQuery->whereIn('karyawan_id', $allowedActorUserIds);
                                    if (! empty($allowedWorkflowAssignmentIds) && $this->hasColumn('tb_memo_approval', 'assignment_id')) {
                                        $approvalQuery->orWhereIn('assignment_id', $allowedWorkflowAssignmentIds);
                                    }
                                });
                            }

                            if (! empty($allowedWorkflowAssignmentIds) && $this->hasTable('tb_document_actors')) {
                                $query->orWhereHas('documentActors', function ($actorQuery) use ($allowedWorkflowAssignmentIds) {
                                    $actorQuery->whereIn('assignment_id', $allowedWorkflowAssignmentIds);
                                });
                            }
                        })
                        ->whereNotIn('status_memo', [Memo::STATUS_SELESAI, Memo::STATUS_BATAL])
                        ->latest('updated_at')
                        ->take(5)
                        ->get();
                }
            } catch (Throwable $e) {
                \Log::warning('DashboardController trackingMemoList query error: ' . $e->getMessage());
                $trackingMemoList = collect();
            }

            try {
                if ($this->hasTable('tb_surat_tugas')) {
                    $trackingSuratTugasList = SuratTugas::query()
                        ->with([
                            'pembuat.jabatan',
                            'pembuat.currentAssignment.jabatan',
                            'pemeriksa.jabatan',
                            'pemeriksaAssignment.jabatan',
                            'penandatangan.jabatan',
                            'penandatanganAssignment.jabatan',
                            'personil.karyawan.currentAssignment.jabatan',
                        ])
                        ->where(function (Builder $query) use ($allowedActorUserIds, $allowedWorkflowAssignmentIds) {
                            $query->whereIn('pembuat_id', $allowedActorUserIds)
                                ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                                ->orWhereIn('penandatangan_id', $allowedActorUserIds);

                            if (! empty($allowedWorkflowAssignmentIds)) {
                                if ($this->hasColumn('tb_surat_tugas', 'pemeriksa_assignment_id')) {
                                    $query->orWhereIn('pemeriksa_assignment_id', $allowedWorkflowAssignmentIds);
                                }
                                if ($this->hasColumn('tb_surat_tugas', 'penandatangan_assignment_id')) {
                                    $query->orWhereIn('penandatangan_assignment_id', $allowedWorkflowAssignmentIds);
                                }
                            }

                            if ($this->hasTable('tb_surat_tugas_pemeriksa')) {
                                $query->orWhereHas('pemeriksaRelasi', function ($relasiQuery) use ($allowedActorUserIds, $allowedWorkflowAssignmentIds) {
                                    $relasiQuery->whereIn('karyawan_id', $allowedActorUserIds);
                                    if (! empty($allowedWorkflowAssignmentIds)) {
                                        $relasiQuery->orWhereIn('assignment_id', $allowedWorkflowAssignmentIds);
                                    }
                                });
                            }
                        })
                        ->whereNotIn('status_surat', [SuratTugas::STATUS_SELESAI, SuratTugas::STATUS_BATAL])
                        ->latest('updated_at')
                        ->take(5)
                        ->get();
                }
            } catch (Throwable $e) {
                $trackingSuratTugasList = collect();
            }
        }

        return view($viewName, [
            'activeDashboardMode' => $activeMode,
            'dashboardSuratMasukCount' => $dashboardSuratMasukCount,
            'dashboardSuratKeluarCount' => $dashboardSuratKeluarCount,
            // Keep legacy keys for existing dashboard view, but source is Surat-only dashboard counts.
            'disposisiSuratMasuk' => $dashboardSuratDisposisiMasukCount,
            'disposisiSuratKeluar' => $dashboardSuratDisposisiKeluarCount,
            'dashboardSuratDisposisiMasukCount' => $dashboardSuratDisposisiMasukCount,
            'dashboardSuratDisposisiKeluarCount' => $dashboardSuratDisposisiKeluarCount,
            // Keep legacy keys for existing dashboard view, but source is memorandum-only dashboard counts.
            'memoMasuk' => $dashboardMemoMasukCount,
            'memoKeluar' => $dashboardMemoKeluarCount,
            'dashboardMemoMasukCount' => $dashboardMemoMasukCount,
            'dashboardMemoKeluarCount' => $dashboardMemoKeluarCount,
            // Keep legacy keys for existing dashboard view, but source is memorandum disposisi-only counts.
            'disposisiMemoMasuk' => $dashboardMemoDisposisiMasukCount,
            'disposisiMemoKeluar' => $dashboardMemoDisposisiKeluarCount,
            'dashboardMemoDisposisiMasukCount' => $dashboardMemoDisposisiMasukCount,
            'dashboardMemoDisposisiKeluarCount' => $dashboardMemoDisposisiKeluarCount,
            'memoDraft' => $memoDraft,
            'memoDikirim' => $memoDikirim,
            'memoSelesai' => $memoSelesai,
            'pendingApproval' => $pendingApproval,
            'pendingPemeriksa' => $pendingPemeriksa,
            'pendingPenandatangan' => $pendingPenandatangan,
            'dashboardAlerts' => $dashboardAlerts,
            'trackingSuratKeluarList' => $trackingSuratKeluarList,
            'trackingMemoList' => $trackingMemoList,
            'trackingSuratTugasList' => $trackingSuratTugasList,
        ]);
    }

    public function oldIndex(Request $request): View|RedirectResponse
    {
        $request->session()->put('dashboard_mode', 'klasik');
        return redirect()->route('dashboard');
    }


    private function safeMemoDirectRelationCount(int $userId, callable $constraint): int
    {
        return $this->safeCount(function () use ($userId, $constraint): int {
            $query = Memo::query()
                ->where(function (Builder $involvementQuery) use ($userId) {
                    $involvementQuery->where('pembuat_id', $userId)
                        ->orWhere('pemeriksa_id', $userId)
                        ->orWhere('penandatangan_id', $userId)
                        ->orWhereHas('approval', function (Builder $approvalQuery) use ($userId) {
                            $approvalQuery->where('karyawan_id', $userId);
                        });
                });

            $constraint($query);

            return $query->count();
        });
    }

    private function countSuratMasukFromSuratMasukTable(Karyawan $user): int
    {
        $userId = (int) $user->id_karyawan;
        $superiorUserIds = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            ? $user->getAtasanKaryawanIdsForSekretaris()
            : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $activeAssignmentIds = JabatanAssignment::query()
            ->where('karyawan_id', $userId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($v): int => (int) $v)
            ->filter(fn (int $v): bool => $v > 0)
            ->all();
        if (filled($user->current_assignment_id)) {
            $activeAssignmentIds[] = (int) $user->current_assignment_id;
        }
        $activeAssignmentIds = array_values(array_unique($activeAssignmentIds));

        $assignmentAccessIds = $activeAssignmentIds;
        if (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris() && method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
            $assignmentAccessIds = array_values(array_unique(array_merge($assignmentAccessIds, $user->getAtasanAssignmentIdsForSekretaris())));
        }

        $inboxIds = [];
        if ($this->hasTable('tb_document_inbox') && ! empty($assignmentAccessIds)) {
            $inboxIds = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                ->whereIn('recipient_assignment_id', $assignmentAccessIds)
                ->pluck('origin_id')
                ->map(fn ($v): int => (int) $v)
                ->all();
        }

        $hasCcTable = $this->hasTable('tb_surat_masuk_cc');

        $query = SuratMasuk::query();
        $query->where(function ($q) use ($inboxIds, $assignmentAccessIds, $allowedUserIds, $user, $hasCcTable): void {
            $q->where(function ($recipientQ) use ($allowedUserIds, $assignmentAccessIds, $inboxIds): void {
                $recipientQ->whereIn('tb_surat_masuk.tujuan_id', $allowedUserIds)
                    ->where(function ($sub) use ($assignmentAccessIds, $inboxIds, $allowedUserIds): void {
                        if (! empty($assignmentAccessIds)) {
                            $sub->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                        }
                        if (! empty($inboxIds)) {
                            $sub->orWhereIn('tb_surat_masuk.id_surat_masuk', $inboxIds);
                        }
                        $sub->orWhereNull('tb_surat_masuk.tujuan_assignment_id');
                        $sub->orWhereIn('tb_surat_masuk.tujuan_id', $allowedUserIds);
                    });
            });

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

            if (! empty($assignmentAccessIds) && $this->hasColumn('tb_surat_masuk', 'is_broadcast')) {
                $q->orWhere(function ($broadcastQ): void {
                    $broadcastQ->where('is_broadcast', 1)
                        ->where(function ($subB): void {
                            $subB->where('tujuan_display_label', \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
                                ->orWhere('tujuan_display_label', 'LIKE', '%' . \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES . '%');
                        });
                });
            }
        });

        return $query->count();
    }

    /**
     * @return array<int>
     */
    private function suratMasukAssignmentAccessIds(Karyawan $user): array
    {
        if ($this->cachedSuratMasukAssignmentAccessIds !== null) {
            return $this->cachedSuratMasukAssignmentAccessIds;
        }

        $assignmentId = (int) ($user->current_assignment_id ?? 0);

        if ($assignmentId <= 0) {
            return $this->cachedSuratMasukAssignmentAccessIds = [];
        }

        $assignmentIds = [$assignmentId];

        if (! $user->isSekretaris()) {
            return $this->cachedSuratMasukAssignmentAccessIds = $assignmentIds;
        }

        $currentAssignment = $user->relationLoaded('currentAssignment')
            ? $user->currentAssignment
            : $user->currentAssignment()->first();

        if (! $currentAssignment instanceof JabatanAssignment || (int) ($currentAssignment->jabatan_id ?? 0) <= 0) {
            return $this->cachedSuratMasukAssignmentAccessIds = $assignmentIds;
        }

        $atasanJabatanIds = DB::table('tb_hirarki')
            ->where('id_bawah', (int) $currentAssignment->jabatan_id)
            ->pluck('id_atas')
            ->map(fn($value): int => (int) $value)
            ->filter(fn(int $value): bool => $value > 0)
            ->values();

        if ($atasanJabatanIds->isEmpty()) {
            return $this->cachedSuratMasukAssignmentAccessIds = $assignmentIds;
        }

        $atasanAssignmentIds = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('jabatan_id', $atasanJabatanIds->all())
            ->pluck('id')
            ->map(fn($value): int => (int) $value)
            ->filter(fn(int $value): bool => $value > 0)
            ->all();

        return $this->cachedSuratMasukAssignmentAccessIds = array_values(array_unique(array_merge($assignmentIds, $atasanAssignmentIds)));
    }

    private function canViewSuratMasukForDashboard(SuratMasuk $suratMasuk, Karyawan $user, bool $hasTembusanColumn): bool
    {
        return (int) $suratMasuk->diinput_oleh === (int) $user->id_karyawan
            || (int) $suratMasuk->tujuan_id === (int) $user->id_karyawan
            || ($hasTembusanColumn && $this->isUserInTembusanForDashboard($suratMasuk, $user))
            || $this->isUserPenerimaDisposisiSuratForDashboard($suratMasuk, $user);
    }

    private function isUserPenerimaDisposisiSuratForDashboard(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        if (! $this->hasTable('tb_disposisi_surat') || ! $this->hasTable('tb_disposisi_surat_detail')) {
            return false;
        }

        if ($suratMasuk->relationLoaded('disposisiSurat')) {
            return $suratMasuk->disposisiSurat->contains(function (DisposisiSurat $disposisiSurat) use ($user): bool {
                if ($disposisiSurat->relationLoaded('detail')) {
                    return $disposisiSurat->detail->contains(
                        fn(DisposisiSuratDetail $detail) => (int) $detail->kepada_id === (int) $user->id_karyawan
                    );
                }

                return DisposisiSuratDetail::query()
                    ->where('disposisi_surat_id', $disposisiSurat->id_disposisi_surat)
                    ->where('kepada_id', $user->id_karyawan)
                    ->exists();
            });
        }

        return DisposisiSuratDetail::query()
            ->where('kepada_id', $user->id_karyawan)
            ->whereHas('disposisiSurat', function ($query) use ($suratMasuk) {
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
            strtolower(trim($jabatanNama . ' - ' . $namaKaryawan)),
            strtolower($namaKaryawan),
        ];

        return array_values(array_unique(array_filter($candidates, fn(string $value) => $value !== '')));
    }

    private function isUserInTembusanForDashboard(SuratMasuk $suratMasuk, Karyawan $user): bool
    {
        $tembusanRaw = trim((string) $suratMasuk->tembusan);

        if ($tembusanRaw === '') {
            return false;
        }

        $jabatanNama = trim((string) ($user->jabatan?->nama_jabatan ?? '-'));
        $namaKaryawan = trim((string) $user->nama_karyawan);
        $expectedLabel = trim($jabatanNama . ' - ' . $namaKaryawan);
        $lines = preg_split('/\r\n|\r|\n/', $tembusanRaw) ?: [];

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '') {
                continue;
            }

            if (strcasecmp($line, $expectedLabel) === 0) {
                return true;
            }

            if ($namaKaryawan !== '' && preg_match('/-\s*' . preg_quote($namaKaryawan, '/') . '$/i', $line)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int>
     */
    private function allowedWorkflowAssignmentIds(Karyawan $user): array
    {
        if ($this->cachedAllowedWorkflowAssignmentIds !== null) {
            return $this->cachedAllowedWorkflowAssignmentIds;
        }

        $assignmentIds = [];
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        if ($currentAssignmentId > 0) {
            $assignmentIds[] = $currentAssignmentId;
        }

        if ($user->isCurrentAssignmentSekretaris() || $user->isSekretaris()) {
            $assignmentIds = array_merge($assignmentIds, array_map('intval', $user->getAtasanAssignmentIdsForSekretaris()));
        }

        return $this->cachedAllowedWorkflowAssignmentIds = array_values(array_unique(array_filter($assignmentIds, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @return array<int>
     */
    private function allowedActorUserIds(Karyawan $user): array
    {
        if ($this->cachedAllowedActorUserIds !== null) {
            return $this->cachedAllowedActorUserIds;
        }

        $userId = (int) $user->id_karyawan;
        $allowedIds = [$userId];

        if ($user->isCurrentAssignmentSekretaris() || $user->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanIdsForSekretaris());
        }

        return $this->cachedAllowedActorUserIds = array_values(array_unique(array_filter(array_map('intval', $allowedIds))));
    }

    private function countSuratDisposisiMasukFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return DisposisiSuratDetail::query()
            ->whereIn('kepada_id', $actorIds)
            ->count();
    }

    private function countSuratDisposisiKeluarFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return DisposisiSurat::query()
            ->whereIn('dibuat_oleh', $actorIds)
            ->count();
    }

    private function countMemoMasukFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return Memo::query()
            ->where('status_memo', Memo::STATUS_SELESAI)
            ->whereHas('penerima', function ($q) use ($actorIds) {
                $q->whereIn('karyawan_id', $actorIds)
                    ->where('tipe', 'kepada');
            })
            ->count();
    }

    private function countMemoKeluarFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return Memo::query()
            ->where('status_memo', Memo::STATUS_SELESAI)
            ->whereIn('pembuat_id', $actorIds)
            ->count();
    }

    private function countMemoDisposisiMasukFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return DisposisiDetail::query()
            ->whereIn('tb_disposisi_detail.kepada_id', $actorIds)
            ->count();
    }

    private function countMemoDisposisiKeluarFromTable(Karyawan $user): int
    {
        $actorIds = $this->allowedActorUserIds($user);

        return DisposisiMemo::query()
            ->whereIn('dibuat_oleh', $actorIds)
            ->count();
    }

    private function safeCount(callable $counter): int
    {
        try {
            return (int) $counter();
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }
    }

    public function verifikasiKontak(Request $request)
    {
        $validated = $request->validate([
            'no_hp' => 'required|string|min:10|max:20',
            'email' => 'required|email|max:100',
        ], [
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.min' => 'Nomor WhatsApp minimal 10 digit.',
            'no_hp.max' => 'Nomor WhatsApp maksimal 20 digit.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 100 karakter.',
        ]);

        /** @var \App\Models\Karyawan $user */
        $user = Auth::user();

        // Bersihkan format nomor HP (hapus spasi, strip, tanda kurung, newline, carriage return)
        $cleanNoHp = preg_replace('/[^\d+]/', '', $validated['no_hp']);

        $user->no_hp = $cleanNoHp;
        $user->email = trim($validated['email']);
        $user->updateindb = now();
        $user->save();

        session(['kontak_verified' => true]);

        $message = 'Data kontak WhatsApp dan Email Anda berhasil dikonfirmasi dan diperbarui.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'no_hp' => $user->no_hp,
                    'email' => $user->email,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    public function dismissVerifikasiKontak(Request $request)
    {
        session(['kontak_dismissed' => true]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Verifikasi kontak ditunda sementara.',
            ]);
        }

        return back();
    }
}
