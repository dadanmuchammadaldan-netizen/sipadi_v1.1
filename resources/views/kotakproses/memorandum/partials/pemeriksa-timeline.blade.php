@php
    use App\Models\MemoApproval;

    $pemeriksaRows = ($memo->relationLoaded('pemeriksaApprovals') ? $memo->pemeriksaApprovals : $memo->approval)
        ->where('role', MemoApproval::ROLE_PEMERIKSA)
        ->sortBy('urutan')
        ->values();

    $statusMeta = [
        MemoApproval::STATUS_MENUNGGU_GILIRAN => ['Menunggu Pemeriksa Sebelumnya', 'badge-info'],
        MemoApproval::STATUS_PENDING => ['Menunggu Persetujuan', 'badge-warning'],
        MemoApproval::STATUS_DISETUJUI => ['Sudah Disetujui', 'badge-success'],
        MemoApproval::STATUS_DITOLAK => ['Dikembalikan untuk Perbaikan', 'badge-danger'],
        MemoApproval::STATUS_DIBATALKAN => ['Dibatalkan', 'badge-secondary'],
    ];

    $renderPemeriksaDisplay = static function ($approval) use ($memo): \Illuminate\Support\HtmlString {
        $actor = $approval->documentActor();
        $snapshotLabel = trim((string) data_get($actor?->assignment_snapshot, 'display_label', ''));
        $karyawanName = trim((string) (data_get($actor?->assignment_snapshot, 'karyawan_nama_snapshot') ?: $approval->karyawan?->nama_karyawan));

        $refDate = $memo->tanggal_memo ?? $memo->created_at;
        $jabatanText = '';

        if ($snapshotLabel !== '') {
            $jabatanText = $snapshotLabel;
        } else {
            $jabatanText = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $approval->karyawan,
                assignment: $actor?->assignment ?? $approval->assignment,
                referenceDate: $refDate
            ) ?: $approval->assignmentDisplayLabel() ?: '-';
        }

        $nameHtml = filled($karyawanName) ? ' <span class="memo-person-display__separator text-muted">-</span> <span class="memo-person-display__name text-muted">' . e($karyawanName) . '</span>' : '';

        return new \Illuminate\Support\HtmlString(
            '<div class="memo-person-display">'
            . '<span class="memo-person-display__role font-weight-bold">' . e($jabatanText !== '' ? $jabatanText : '-') . '</span>'
            . $nameHtml
            . '</div>'
        );
    };
@endphp

@if ($pemeriksaRows->isNotEmpty())
    <div class="memo-pemeriksa-timeline mb-2">
        @foreach ($pemeriksaRows as $row)
            @php
                $statusKey = (string) $row->status;
                [$statusText, $statusBadgeClass] = $statusMeta[$statusKey] ?? [ucfirst(str_replace('_', ' ', $statusKey)), 'badge-light'];
            @endphp
            <div class="mb-3">
                <div class="d-flex align-items-start">
                    <span class="font-weight-bold mr-2">{{ $loop->iteration }}.</span>
                    <div>
                        {!! $renderPemeriksaDisplay($row) !!}
                        <div class="mt-1">
                            <span class="badge memo-approval-status-badge {{ $statusBadgeClass }}">{{ $statusText }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="mb-2">
        <div class="memo-person-display__role">
            {{ $memoPreferredAssignmentLabel($memo->pemeriksaKaryawan) }}
        </div>
    </div>
@endif
