@php
    use App\Models\JabatanAssignment;
    use App\Models\MemoApproval;

    $pemeriksaRows = ($memo->relationLoaded('pemeriksaApprovals')
        ? $memo->pemeriksaApprovals
        : $memo->approval)
        ->where('role', MemoApproval::ROLE_PEMERIKSA)
        ->sortBy('urutan')
        ->values();

    $assignmentLabelForKaryawan = static function ($karyawan): string {
        $assignments = collect($karyawan?->jabatanAssignments ?? [])
            ->filter(fn ($assignment): bool => (string) ($assignment->status ?? '') === JabatanAssignment::STATUS_AKTIF)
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
            });

        return trim((string) (
            $assignments->first()?->displayJabatanLabel()
            ?: $karyawan?->jabatan?->nama_jabatan
            ?: '-'
        ));
    };

    $pemeriksaLabel = static function ($approval) use ($assignmentLabelForKaryawan): string {
        $actor = $approval->documentActor();
        $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
        $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));

        if ($snapshotLabel !== '') {
            return $snapshotLabel;
        }

        return trim((string) (
            $actor?->assignment?->displayJabatanLabel()
            ?: $assignmentLabelForKaryawan($approval->karyawan)
            ?: $approval->assignmentDisplayLabel()
            ?: '-'
        ));
    };

    $approvedStatuses = ['approved', MemoApproval::STATUS_DISETUJUI];
    $hasPemeriksa = $pemeriksaRows->isNotEmpty();
    $allApproved = $hasPemeriksa && $pemeriksaRows->every(
        fn ($approval): bool => in_array((string) $approval->status, $approvedStatuses, true)
    );
    $hasRejected = $pemeriksaRows->contains(
        fn ($approval): bool => in_array((string) $approval->status, [MemoApproval::STATUS_DITOLAK, 'rejected', 'returned'], true)
    );
    $hasWaitingTurn = $pemeriksaRows->contains(
        fn ($approval): bool => (string) $approval->status === MemoApproval::STATUS_MENUNGGU_GILIRAN
    );
    $hasPending = $pemeriksaRows->contains(
        fn ($approval): bool => (string) $approval->status === MemoApproval::STATUS_PENDING
    );

    [$statusPemeriksaText, $statusPemeriksaClass] = match (true) {
        $allApproved => ['Sudah Disetujui', 'memo-pemeriksa-status-badge is-approved'],
        $hasRejected => ['Dikembalikan untuk Perbaikan', 'memo-pemeriksa-status-badge badge-danger'],
        $hasWaitingTurn => ['Menunggu Pemeriksa Sebelumnya', 'memo-pemeriksa-status-badge badge-info'],
        $hasPending => ['Menunggu Persetujuan', 'memo-pemeriksa-status-badge badge-warning'],
        default => ['Belum ada proses pemeriksaan', 'memo-pemeriksa-status-badge badge-secondary'],
    };

    $fallbackPemeriksaLabel = $assignmentLabelForKaryawan($memo->pemeriksaKaryawan ?? null);
@endphp

@once
    @push('styles')
        <style>
            .memo-group-pemeriksa-status .memo-pemeriksa-status-badge.is-approved {
                background-color: #28a745 !important;
                border-color: #28a745 !important;
                color: #fff !important;
            }

        </style>
    @endpush
@endonce

<div class="memo-group-pemeriksa-status">
    <span class="badge {{ $statusPemeriksaClass }}">
        {{ $statusPemeriksaText }}
    </span>

    @if ($pemeriksaRows->isNotEmpty())
        <ol class="detail-list mb-0 mt-2">
            @foreach ($pemeriksaRows as $pemeriksa)
                <li>{{ $pemeriksaLabel($pemeriksa) }}</li>
            @endforeach
        </ol>
    @elseif ($fallbackPemeriksaLabel !== '-')
        <ol class="detail-list mb-0 mt-2">
            <li>{{ $fallbackPemeriksaLabel }}</li>
        </ol>
    @endif
</div>
