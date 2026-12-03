<?php

namespace App\Services\Monitoring;

use App\Models\UserActivityLog;
use App\Services\LegacyAssignmentResolver;
use Carbon\CarbonImmutable;

final class HistoricalActivityLogPresenter
{
    public function __construct(private readonly LegacyAssignmentResolver $resolver) {}

    public function context(UserActivityLog $log): array
    {
        $karyawanId = (int) ($log->karyawan_id ?? 0);
        $eventTime = $log->created_at;

        if ($karyawanId <= 0 || $eventTime === null) {
            return ['status' => 'unresolved', 'label' => 'Tidak tersedia', 'assignment_id' => null];
        }

        $resolution = $this->resolver->resolve($karyawanId, CarbonImmutable::instance($eventTime));

        $jabatanLabel = null;
        if ($resolution->assignment) {
            $jabatanLabel = $resolution->assignment->displayJabatanLabel();
        }

        return [
            'status' => $resolution->status,
            'label' => match ($resolution->status) {
                'resolved' => $jabatanLabel && $jabatanLabel !== '-' ? $jabatanLabel : ('Assignment #' . $resolution->assignment?->id),
                'ambiguous' => 'Ambiguous',
                'conflict' => 'Konflik',
                default => 'Tidak tersedia',
            },
            'jabatan_label' => $jabatanLabel,
            'assignment_id' => $resolution->assignment?->id,
            'reason' => $resolution->reason,
        ];
    }
}
