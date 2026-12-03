<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinalDocumentCancellationService
{
    public function canCancelSuratKeluar(SuratKeluar $surat, Karyawan $user): bool
    {
        if ((string) $surat->status_surat !== SuratKeluar::STATUS_FINAL_DIBATALKAN_SOURCE) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $currentAssignment = $user->currentAssignment;
        $currentAssignmentId = (int) ($currentAssignment?->id ?? 0);
        $isCurrentActive = $currentAssignment !== null && $currentAssignment->status === 'aktif';

        return \App\Services\SuratKeluar\SignerAccessService::canSign(
            targetAssignmentId: (int) ($surat->penandatangan_assignment_id ?? 0),
            currentAssignmentId: $currentAssignmentId,
            isCurrentAssignmentActive: $isCurrentActive,
            legacyPenandatanganId: (int) ($surat->penandatangan_id ?? 0),
            userId: (int) $user->id_karyawan
        );
    }

    public function canCancelMemo(Memo $memo, Karyawan $user): bool
    {
        if ((string) $memo->status_memo !== Memo::STATUS_FINAL_DIBATALKAN_SOURCE) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $targetAssignmentId = (int) ($memo->penandatangan_assignment_id ?? 0);
        $currentAssignment = $user->currentAssignment;
        $currentAssignmentId = (int) ($currentAssignment?->id ?? 0);
        $isCurrentActive = $currentAssignment !== null && $currentAssignment->status === 'aktif';

        if ($targetAssignmentId > 0) {
            return \App\Services\SuratKeluar\SignerAccessService::canSignMemo(
                signerTargetAssignmentId: $targetAssignmentId,
                currentAssignmentId: $currentAssignmentId,
                isCurrentAssignmentActive: $isCurrentActive
            );
        }

        return (int) ($memo->penandatangan_id ?? 0) === (int) $user->id_karyawan;
    }

    public function cancelSuratKeluar(SuratKeluar $surat, Karyawan $user, string $reason): SuratKeluar
    {
        return DB::transaction(function () use ($surat, $user, $reason): SuratKeluar {
            $surat = SuratKeluar::whereKey($surat->getKey())->lockForUpdate()->firstOrFail();

            abort_unless($this->canCancelSuratKeluar($surat, $user), 403, 'Anda tidak memiliki akses untuk membatalkan dokumen final ini.');

            $payload = [
                'status_surat' => SuratKeluar::STATUS_FINAL_DIBATALKAN,
                'alasan_batal' => $reason,
            ];

            if (Schema::hasColumn($surat->getTable(), 'dibatalkan_oleh')) {
                $payload['dibatalkan_oleh'] = (int) $user->id_karyawan;
            }

            if (Schema::hasColumn($surat->getTable(), 'dibatalkan_pada')) {
                $payload['dibatalkan_pada'] = now();
            }

            if (Schema::hasColumn($surat->getTable(), 'alasan_pembatalan')) {
                $payload['alasan_pembatalan'] = $reason;
            }

            $surat->forceFill($payload)->save();
            $this->markArchiveCancelled('surat_keluar', (int) $surat->id_surat_keluar, (int) $user->id_karyawan);
            $this->clearDistributedInboxOnSuratKeluarCancelled((int) $surat->id_surat_keluar);

            return $surat->fresh(['pembatalFinal']);
        });
    }

    private function clearDistributedInboxOnSuratKeluarCancelled(int $suratKeluarId): void
    {
        if (! Schema::hasTable('tb_surat_masuk')) {
            return;
        }

        $suratMasukIds = DB::table('tb_surat_masuk')
            ->where('surat_keluar_id', $suratKeluarId)
            ->pluck('id_surat_masuk')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (empty($suratMasukIds)) {
            return;
        }

        if (Schema::hasColumn('tb_surat_masuk', 'dilihat_tujuan_at')) {
            DB::table('tb_surat_masuk')
                ->whereIn('id_surat_masuk', $suratMasukIds)
                ->whereNull('dilihat_tujuan_at')
                ->update(['dilihat_tujuan_at' => now()]);
        }

        $tembusanIds = [];
        if (Schema::hasTable('tb_tembusan_suratmasuk')) {
            $tembusanIds = DB::table('tb_tembusan_suratmasuk')
                ->whereIn('id_surat_masuk', $suratMasukIds)
                ->pluck('id_tembusan_suratmasuk')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (Schema::hasColumn('tb_tembusan_suratmasuk', 'dilihat_tembusan_at')) {
                DB::table('tb_tembusan_suratmasuk')
                    ->whereIn('id_surat_masuk', $suratMasukIds)
                    ->whereNull('dilihat_tembusan_at')
                    ->update(['dilihat_tembusan_at' => now()]);
            }

            if (! empty($tembusanIds) && Schema::hasTable('tb_document_inbox')) {
                DB::table('tb_document_inbox')
                    ->whereIn('origin_id', $tembusanIds)
                    ->where('inbox_type', \App\Models\DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK)
                    ->update([
                        'status' => \App\Models\DocumentInbox::STATUS_READ,
                        'read_at' => now(),
                        'is_actionable' => false,
                        'can_dispose' => false,
                    ]);
            }
        }

        $recipientAssignmentIds = [];
        if (Schema::hasTable('tb_document_inbox')) {
            $inboxQuery = DB::table('tb_document_inbox')
                ->where(function ($q) use ($suratMasukIds, $tembusanIds): void {
                    $q->where(function ($subSM) use ($suratMasukIds): void {
                        $subSM->where('inbox_type', \App\Models\DocumentInbox::TYPE_SURAT_MASUK)
                            ->whereIn('origin_id', $suratMasukIds);
                    });
                    if (! empty($tembusanIds)) {
                        $q->orWhere(function ($subT) use ($tembusanIds): void {
                            $subT->where('inbox_type', \App\Models\DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK)
                                ->whereIn('origin_id', $tembusanIds);
                        });
                    }
                });

            $recipientAssignmentIds = (clone $inboxQuery)
                ->pluck('recipient_assignment_id')
                ->filter()
                ->unique()
                ->all();

            $inboxQuery->update([
                'status' => \App\Models\DocumentInbox::STATUS_READ,
                'read_at' => now(),
                'is_actionable' => false,
                'can_dispose' => false,
            ]);
        }

        NotificationService::flushCache();
        if (class_exists(\App\View\Composers\NavbarNotificationComposer::class)) {
            \App\View\Composers\NavbarNotificationComposer::flushCache();
            if (! empty($recipientAssignmentIds)) {
                $affectedKaryawans = Karyawan::query()
                    ->whereIn('id_karyawan', function ($sub) use ($recipientAssignmentIds) {
                        $sub->select('karyawan_id')
                            ->from('tb_jabatan_assignment')
                            ->whereIn('id', $recipientAssignmentIds);
                    })
                    ->get();

                foreach ($affectedKaryawans as $targetUser) {
                    \App\View\Composers\NavbarNotificationComposer::clearCacheForUser($targetUser);
                }
            }
        }
    }

    public function cancelMemo(Memo $memo, Karyawan $user, string $reason): Memo
    {
        return DB::transaction(function () use ($memo, $user, $reason): Memo {
            $memo = Memo::whereKey($memo->getKey())->lockForUpdate()->firstOrFail();

            abort_unless($this->canCancelMemo($memo, $user), 403, 'Anda tidak memiliki akses untuk membatalkan dokumen final ini.');

            $payload = [
                'status_memo' => Memo::STATUS_FINAL_DIBATALKAN,
                'alasan_batal' => $reason,
            ];

            if (Schema::hasColumn($memo->getTable(), 'dibatalkan_oleh')) {
                $payload['dibatalkan_oleh'] = (int) $user->id_karyawan;
            }

            if (Schema::hasColumn($memo->getTable(), 'dibatalkan_pada')) {
                $payload['dibatalkan_pada'] = now();
            }

            if (Schema::hasColumn($memo->getTable(), 'alasan_pembatalan')) {
                $payload['alasan_pembatalan'] = $reason;
            }

            $memo->forceFill($payload)->save();
            $this->markArchiveCancelled('memorandum', (int) $memo->id_memo, (int) $user->id_karyawan);
            $this->clearDistributedInboxOnMemoCancelled((int) $memo->id_memo);

            return $memo->fresh(['pembatalFinal']);
        });
    }

    private function clearDistributedInboxOnMemoCancelled(int $memoId): void
    {
        $affectedKaryawanIds = [];

        if (Schema::hasTable('tb_memo_penerima')) {
            $penerimaKaryawans = DB::table('tb_memo_penerima')
                ->where('memo_id', $memoId)
                ->pluck('karyawan_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();
            $affectedKaryawanIds = array_merge($affectedKaryawanIds, $penerimaKaryawans);

            if (Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at')) {
                DB::table('tb_memo_penerima')
                    ->where('memo_id', $memoId)
                    ->whereNull('dilihat_penerima_at')
                    ->update(['dilihat_penerima_at' => now()]);
            }
        }

        if (Schema::hasTable('tb_tembusan_memo')) {
            $tembusanKaryawans = DB::table('tb_tembusan_memo')
                ->where('id_memo', $memoId)
                ->pluck('karyawan_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();
            $affectedKaryawanIds = array_merge($affectedKaryawanIds, $tembusanKaryawans);

            if (Schema::hasColumn('tb_tembusan_memo', 'dilihat_tembusan_at')) {
                DB::table('tb_tembusan_memo')
                    ->where('id_memo', $memoId)
                    ->whereNull('dilihat_tembusan_at')
                    ->update(['dilihat_tembusan_at' => now()]);
            }
        }

        if (Schema::hasTable('tb_disposisi_memo')) {
            $disposisiMemoIds = DB::table('tb_disposisi_memo')
                ->where('memo_id', $memoId)
                ->pluck('id_disposisi_memo')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (! empty($disposisiMemoIds)) {
                if (Schema::hasTable('tb_disposisi_detail')) {
                    $disposisiKaryawans = DB::table('tb_disposisi_detail')
                        ->whereIn('disposisi_memo_id', $disposisiMemoIds)
                        ->pluck('kepada_id')
                        ->filter()
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $affectedKaryawanIds = array_merge($affectedKaryawanIds, $disposisiKaryawans);

                    if (Schema::hasColumn('tb_disposisi_detail', 'dilihat_penerima_at')) {
                        DB::table('tb_disposisi_detail')
                            ->whereIn('disposisi_memo_id', $disposisiMemoIds)
                            ->whereNull('dilihat_penerima_at')
                            ->update(['dilihat_penerima_at' => now()]);
                    }
                }

                if (Schema::hasTable('tb_tembusan_disposisi_memo')) {
                    $tembusanDispKaryawans = DB::table('tb_tembusan_disposisi_memo')
                        ->whereIn('disposisi_memo_id', $disposisiMemoIds)
                        ->pluck('id_karyawan')
                        ->filter()
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $affectedKaryawanIds = array_merge($affectedKaryawanIds, $tembusanDispKaryawans);

                    if (Schema::hasColumn('tb_tembusan_disposisi_memo', 'dilihat_tembusan_at')) {
                        DB::table('tb_tembusan_disposisi_memo')
                            ->whereIn('disposisi_memo_id', $disposisiMemoIds)
                            ->whereNull('dilihat_tembusan_at')
                            ->update(['dilihat_tembusan_at' => now()]);
                    }
                }
            }
        }

        NotificationService::flushCache();
        if (class_exists(\App\View\Composers\NavbarNotificationComposer::class)) {
            \App\View\Composers\NavbarNotificationComposer::flushCache();
            $uniqueKaryawanIds = array_values(array_unique(array_filter($affectedKaryawanIds)));
            if (! empty($uniqueKaryawanIds)) {
                $affectedUsers = Karyawan::whereIn('id_karyawan', $uniqueKaryawanIds)->get();
                foreach ($affectedUsers as $targetUser) {
                    \App\View\Composers\NavbarNotificationComposer::clearCacheForUser($targetUser);
                }
            }
        }
    }

    private function markArchiveCancelled(string $sourceModule, int $sourceId, int $actorId): void
    {
        if (! Schema::hasTable('tb_arsip_sipadi')) {
            return;
        }

        DB::table('tb_arsip_sipadi')
            ->where('sumber_modul', $sourceModule)
            ->where('sumber_id', $sourceId)
            ->update([
                'arsip_status' => 'dibatalkan',
                'updated_by' => $actorId,
                'updated_at' => now(),
            ]);
    }
}