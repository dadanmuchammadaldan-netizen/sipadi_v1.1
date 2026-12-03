<?php

namespace App\Services\AssignmentLifecycle\Adapters;

use App\Models\DisposisiSuratMasukDetail;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\SuratMasuk;
use App\Models\TembusanSuratMasuk;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReference;

class DocumentInboxWorkAdapter implements WorkAdapter
{
    public function discover(int $sourceAssignmentId): iterable
    {
        return DocumentInbox::query()
            ->where('recipient_assignment_id', $sourceAssignmentId)
            ->where('is_actionable', true)
            ->get(['id', 'status', 'is_actionable', 'copy_behavior', 'read_at'])
            ->filter(fn (DocumentInbox $row): bool => $this->isOpen($row))
            ->map(fn (DocumentInbox $row): WorkReference => new WorkReference(
                'document_inbox', 'inbox', $row->id, 'inbox_recipient', $sourceAssignmentId,
                true, ['status' => $row->status]
            ));
    }

    public function isOpen(DocumentInbox $row): bool
    {
        if (! $row->is_actionable
            || ! in_array($row->status, [DocumentInbox::STATUS_READ, DocumentInbox::STATUS_UNREAD], true)
            || $row->copy_behavior === DocumentInbox::COPY_BEHAVIOR_TERMINAL_INFORMATION) {
            return false;
        }

        // Surat masuk broadcast adalah salinan informasi ke seluruh pegawai, bukan pekerjaan alur kerja pribadi.
        if (($row->inbox_type === DocumentInbox::TYPE_SURAT_MASUK || $row->origin_type === 'surat_masuk') && $row->origin_id > 0) {
            $isBroadcast = (bool) SuratMasuk::query()->whereKey($row->origin_id)->value('is_broadcast');
            if ($isBroadcast) {
                return false;
            }
        }

        // Reading an ordinary actionable item does not complete its responsibility.
        return $row->copy_behavior !== DocumentInbox::COPY_BEHAVIOR_ARCHIVE_COPY
            || ($row->status === DocumentInbox::STATUS_UNREAD && $row->read_at === null);
    }

    public function transfer(WorkReference $work, int $targetAssignmentId): void
    {
        DocumentInbox::query()->whereKey($work->workId)->update(['recipient_assignment_id' => $targetAssignmentId]);

        $inbox = DocumentInbox::query()->find($work->workId);
        if ($inbox) {
            $target = JabatanAssignment::query()->find($targetAssignmentId);
            if (! $target) {
                return;
            }

            if ($inbox->inbox_type === DocumentInbox::TYPE_DISPOSISI_MASUK && $inbox->origin_id > 0) {
                DisposisiSuratMasukDetail::query()
                    ->where('id_disposisi_suratmasuk_detail', $inbox->origin_id)
                    ->where('status_detail', '=', 'didisposisi')
                    ->update([
                        'kepada_assignment_id' => $targetAssignmentId,
                        'kepada_id' => $target->karyawan_id,
                    ]);
            } elseif (($inbox->inbox_type === DocumentInbox::TYPE_SURAT_MASUK || $inbox->origin_type === 'surat_masuk') && $inbox->origin_id > 0) {
                $surat = SuratMasuk::query()->find($inbox->origin_id);
                $sourceKaryawanId = (int) JabatanAssignment::query()->whereKey($work->sourceAssignmentId)->value('karyawan_id');
                $addressedToSource = $surat
                    && ! $surat->is_broadcast
                    && ((int) $surat->tujuan_assignment_id === (int) $work->sourceAssignmentId
                        || ((int) $surat->tujuan_assignment_id === 0 && (int) $surat->tujuan_id === $sourceKaryawanId));

                if ($addressedToSource) {
                    $surat->update([
                        'tujuan_id' => $target->karyawan_id,
                        'tujuan_assignment_id' => $targetAssignmentId,
                    ]);
                }
            } elseif ($inbox->inbox_type === DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK && $inbox->origin_id > 0) {
                TembusanSuratMasuk::query()
                    ->where('id_surat_masuk', $inbox->origin_id)
                    ->where('assignment_id', $work->sourceAssignmentId)
                    ->update([
                        'id_karyawan' => $target->karyawan_id,
                        'assignment_id' => $targetAssignmentId,
                    ]);

                TembusanSuratMasuk::query()
                    ->where('id_tembusan_surat_masuk', $inbox->origin_id)
                    ->where('assignment_id', $work->sourceAssignmentId)
                    ->update([
                        'id_karyawan' => $target->karyawan_id,
                        'assignment_id' => $targetAssignmentId,
                    ]);
            }
        }
    }
}
