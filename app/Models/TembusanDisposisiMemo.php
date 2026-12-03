<?php

namespace App\Models;

use App\Models\PerintahDisposisi\PerintahDisposisi;
use Illuminate\Database\Eloquent\Model;

class TembusanDisposisiMemo extends Model
{
    protected $table = 'tb_tembusan_disposisi_memo';

    protected $primaryKey = 'id_tembusan_disposisi_memo';

    protected $fillable = [
        'disposisi_memo_id',
        'id_karyawan',
        'assignment_id',
        'jabatan_id',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'perintah_id',
        'perintah_snapshot',
        'dilihat_tembusan_at',
    ];

    protected $casts = [
        'assignment_id' => 'integer',
        'jabatan_id' => 'integer',
        'perintah_id' => 'integer',
        'assignment_snapshot' => 'array',
        'perintah_snapshot' => 'array',
        'dilihat_tembusan_at' => 'datetime',
    ];

    public function disposisiMemo()
    {
        return $this->belongsTo(DisposisiMemo::class, 'disposisi_memo_id', 'id_disposisi_memo');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function assignmentDisplayLabel(): string
    {
        $snapshot = is_array($this->assignment_snapshot) ? $this->assignment_snapshot : [];
        $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));

        if ($snapshotLabel !== '') {
            return $snapshotLabel;
        }

        // Older rows may have snapshot fields without the derived display label.
        // Rebuild the assignment label before falling back to live employee data.
        $snapshotJabatan = trim((string) data_get($snapshot, 'jabatan_nama_snapshot', ''));
        $snapshotType = trim((string) data_get($snapshot, 'assignment_type_name_snapshot', ''));
        $snapshotTypeCode = strtoupper(trim((string) data_get($snapshot, 'assignment_type_code_snapshot', '')));
        $normalizedSnapshotType = strtoupper(str_replace(['.', '-', '_'], ' ', $snapshotType));
        $hiddenTypes = ['DEFINITIF', 'NONAKTIF', 'NON AKTIF', 'TIDAK AKTIF'];

        if ($snapshotJabatan !== '') {
            return in_array($snapshotTypeCode, ['PLH', 'PLT', 'PJS'], true)
                && $snapshotType !== ''
                && ! in_array($normalizedSnapshotType, $hiddenTypes, true)
                ? trim($snapshotType . ' ' . $snapshotJabatan)
                : $snapshotJabatan;
        }

        $selectedAssignmentId = (int) ($this->assignment_id ?? 0);
        $selectedAssignment = null;

        if ($selectedAssignmentId > 0) {
            $selectedAssignment = $this->relationLoaded('assignment')
                ? $this->getRelation('assignment')
                : $this->assignment()
                    ->with(['assignmentType', 'jabatan'])
                    ->first();
        }

        if (
            $selectedAssignment instanceof JabatanAssignment
            && (string) $selectedAssignment->status === JabatanAssignment::STATUS_AKTIF
        ) {
            $selectedLabel = trim((string) $selectedAssignment->displayJabatanLabel());

            if ($selectedLabel !== '') {
                return $selectedLabel;
            }
        }

        $assignments = collect($this->karyawan?->jabatanAssignments ?? [])
            ->filter(fn ($assignment): bool => (string) ($assignment->status ?? '') === JabatanAssignment::STATUS_AKTIF);
        $assignment = $selectedAssignmentId > 0
            ? $assignments->first(fn ($item): bool => (int) ($item->id ?? 0) === $selectedAssignmentId)
            : null;

        if (! $assignment) {
            $assignment = $assignments
                ->sort(function ($left, $right): int {
                    $leftCode = strtoupper(trim((string) ($left->assignmentType?->code ?? '')));
                    $rightCode = strtoupper(trim((string) ($right->assignmentType?->code ?? '')));
                    $leftPriority = in_array($leftCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;
                    $rightPriority = in_array($rightCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;

                    if ($leftPriority !== $rightPriority) {
                        return $leftPriority <=> $rightPriority;
                    }

                    if ((bool) ($left->is_primary ?? false) !== (bool) ($right->is_primary ?? false)) {
                        return (bool) ($right->is_primary ?? false) <=> (bool) ($left->is_primary ?? false);
                    }

                    return (int) ($right->id ?? 0) <=> (int) ($left->id ?? 0);
                })
                ->first();
        }

        return trim((string) (
            $assignment?->displayJabatanLabel()
            ?: $this->jabatan_snapshot
            ?: $this->karyawan?->jabatan?->nama_jabatan
            ?: '-'
        ));
    }

    public function perintah()
    {
        return $this->belongsTo(PerintahDisposisi::class, 'perintah_id', 'id_disposisi');
    }

    public function perintahDisposisiItems(): array
    {
        $snapshot = $this->perintah_snapshot;

        if (is_array($snapshot)) {
            return array_values(array_filter(array_map('strval', $snapshot['perintah_labels'] ?? [])));
        }

        $perintah = trim((string) ($this->perintah?->nama_perintah ?? ''));

        return $perintah === '' ? [] : [$perintah];
    }
}
