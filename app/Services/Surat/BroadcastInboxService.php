<?php

namespace App\Services\Surat;

use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\SuratMasuk;
use App\Services\AssignmentSnapshotService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class BroadcastInboxService
{
    /**
     * Strict whitelist target untuk Broadcast Seluruh Pegawai PT Sang Hyang Seri.
     * Target lain BUKAN broadcast seluruh pegawai.
     */
    public const TARGET_BROADCAST_ALL_EMPLOYEES = 'Seluruh Pegawai PT Sang Hyang Seri';

    public function __construct(
        protected AssignmentSnapshotService $snapshotService
    ) {}

    /**
     * Memeriksa apakah target string memenuhi whitelist mutlak Broadcast.
     * Hanya 'Seluruh Pegawai PT Sang Hyang Seri' yang bernilai true.
     */
    public function isBroadcastTarget(?string $target): bool
    {
        if ($target === null) {
            return false;
        }

        $normalized = trim(preg_replace('/\s+/', ' ', (string) $target));

        return strcasecmp($normalized, self::TARGET_BROADCAST_ALL_EMPLOYEES) === 0;
    }

    /**
     * Mendistribusikan penerimaan Inbox Surat Masuk Broadcast ke SETIAP tb_jabatan_assignment yang AKTIF.
     *
     * Aturan Bisnis:
     * 1. 1 record Surat Masuk sumber (tanpa penggandaan dokumen).
     * 2. is_broadcast = 1, tujuan_assignment_id = NULL, tujuan_display_label = TARGET_BROADCAST_ALL_EMPLOYEES.
     * 3. Setiap Assignment aktif mendapatkan 1 inbox item di tb_document_inbox.
     * 4. Idempoten: pemanggilan ulang tidak membuat duplikasi inbox dan tidak mereset status 'read' yang sudah dibaca.
     * 5. Status read/unread independen per Assignment.
     * 6. can_dispose = false (broadcast informasi, bukan untuk didisposisikan).
     *
     * @return int Jumlah assignment aktif yang terdistribusi
     */
    public function distributeBroadcastSuratMasuk(SuratMasuk $suratMasuk, ?Carbon $receivedAt = null): int
    {
        if (! $this->isBroadcastEligible($suratMasuk)) {
            throw new InvalidArgumentException(
                'Surat Masuk bukan dokumen Broadcast Seluruh Pegawai PT Sang Hyang Seri yang sah.'
            );
        }

        if (! Schema::hasTable('tb_document_inbox')) {
            return 0;
        }

        // Ambil seluruh assignment yang berstatus aktif
        // Menggunakan primary key resmi dari model JabatanAssignment ($assignment->getKey())
        $activeAssignments = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->with(['jabatan.direktorat', 'karyawan', 'assignmentType'])
            ->get();

        if ($activeAssignments->isEmpty()) {
            return 0;
        }

        $effectiveReceivedAt = $receivedAt
            ?? ($suratMasuk->tanggal_diterima ? Carbon::parse($suratMasuk->tanggal_diterima) : null)
            ?? ($suratMasuk->created_at ? Carbon::parse($suratMasuk->created_at) : now());

        $suratMasukId = (int) $suratMasuk->getKey();
        $nomorSurat = (string) ($suratMasuk->nomor_surat ?: $suratMasukId);
        $displayLabel = self::TARGET_BROADCAST_ALL_EMPLOYEES;

        $processedCount = 0;

        foreach ($activeAssignments as $assignment) {
            $assignmentId = (int) $assignment->getKey();
            if ($assignmentId <= 0) {
                continue;
            }

            // Cek apakah sudah ada entri inbox untuk assignment ini (Idempotensi)
            $existing = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->where('origin_id', $suratMasukId)
                ->where('recipient_assignment_id', $assignmentId)
                ->first();

            if ($existing) {
                // Idempoten: pertahankan status existing (read/unread) dan read_at
                // Hanya update origin_reference / display_label jika belum sesuai
                $needsUpdate = false;
                $updatePayload = [];

                if ($existing->display_label !== $displayLabel) {
                    $updatePayload['display_label'] = $displayLabel;
                    $needsUpdate = true;
                }
                if ($existing->origin_reference !== $nomorSurat) {
                    $updatePayload['origin_reference'] = $nomorSurat;
                    $needsUpdate = true;
                }
                if ($existing->can_dispose) {
                    $updatePayload['can_dispose'] = false;
                    $needsUpdate = true;
                }

                if ($needsUpdate) {
                    $existing->update($updatePayload);
                }

                $processedCount++;
                continue;
            }

            // Bangun snapshot assignment
            $snapshotPayload = [];
            try {
                $snapshotPayload = $this->snapshotService->buildPayload($assignment);
            } catch (\Throwable $e) {
                $snapshotPayload = [
                    'assignment_id' => $assignmentId,
                    'karyawan_id_snapshot' => (int) ($assignment->karyawan_id ?? 0),
                    'karyawan_nama_snapshot' => (string) ($assignment->karyawan?->nama_karyawan ?? ''),
                    'jabatan_id_snapshot' => (int) ($assignment->jabatan_id ?? 0),
                    'jabatan_nama_snapshot' => (string) ($assignment->jabatan?->nama_jabatan ?? ''),
                    'display_label' => (string) ($assignment->displayJabatanLabel() ?: $assignment->jabatan?->nama_jabatan ?: '-'),
                ];
            }

            // Buat entri inbox baru dengan status 'unread'
            DocumentInbox::query()->create([
                'inbox_type' => DocumentInbox::TYPE_SURAT_MASUK,
                'inbox_role' => DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                'origin_type' => DocumentInbox::TYPE_SURAT_MASUK,
                'origin_id' => $suratMasukId,
                'origin_reference' => $nomorSurat,
                'recipient_assignment_id' => $assignmentId,
                'recipient_assignment_snapshot_id' => null,
                'recipient_assignment_snapshot' => $snapshotPayload,
                'document_recipient_id' => null,
                'display_label' => $displayLabel,
                'is_actionable' => false,
                'can_dispose' => false,
                'copy_behavior' => null,
                'status' => DocumentInbox::STATUS_UNREAD,
                'received_at' => $effectiveReceivedAt,
                'read_at' => null,
            ]);

            $processedCount++;
        }

        return $processedCount;
    }

    /**
     * Memeriksa apakah Surat Masuk memenuhi kualifikasi Broadcast.
     */
    public function isBroadcastEligible(SuratMasuk $suratMasuk): bool
    {
        if ((bool) ($suratMasuk->is_broadcast ?? false)) {
            return true;
        }

        $label = (string) ($suratMasuk->tujuan_display_label ?? '');

        return $this->isBroadcastTarget($label);
    }

    /**
     * Menandai status dibaca secara independen untuk satu Assignment tertentu.
     */
    public function markReadForAssignment(SuratMasuk $suratMasuk, int $assignmentId, ?Carbon $readAt = null): bool
    {
        if ($assignmentId <= 0 || ! Schema::hasTable('tb_document_inbox')) {
            return false;
        }

        $affected = DocumentInbox::query()
            ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
            ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('origin_id', (int) $suratMasuk->getKey())
            ->where('recipient_assignment_id', $assignmentId)
            ->where('status', DocumentInbox::STATUS_UNREAD)
            ->update([
                'status' => DocumentInbox::STATUS_READ,
                'read_at' => $readAt ?? now(),
            ]);

        return $affected > 0;
    }

    /**
     * Memeriksa status dibaca untuk satu Assignment tertentu.
     */
    public function isReadByAssignment(SuratMasuk $suratMasuk, int $assignmentId): ?bool
    {
        if ($assignmentId <= 0 || ! Schema::hasTable('tb_document_inbox')) {
            return null;
        }

        $row = DocumentInbox::query()
            ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
            ->where('origin_type', DocumentInbox::TYPE_SURAT_MASUK)
            ->where('origin_id', (int) $suratMasuk->getKey())
            ->where('recipient_assignment_id', $assignmentId)
            ->first();

        if (! $row) {
            return null;
        }

        return $row->status === DocumentInbox::STATUS_READ;
    }

    /**
     * Mengembalikan jumlah assignment aktif saat ini di database.
     */
    public function getActiveAssignmentsCount(): int
    {
        return JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->count();
    }
}
