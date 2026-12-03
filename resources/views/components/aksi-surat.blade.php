@php
    $isPembuat = (int) $surat->pembuat_id === (int) auth()->user()->id_karyawan;
    $currentUserId = (int) auth()->user()->id_karyawan;
    $currentAssignmentId = (int) (auth()->user()->current_assignment_id ?? 0);
    $userAssignmentIds = \App\Models\JabatanAssignment::where('karyawan_id', $currentUserId)->pluck('id')->all();
    $isPemeriksa = (int) $surat->pemeriksa_id === $currentUserId
        || (! empty($userAssignmentIds) && in_array((int) ($surat->pemeriksa_assignment_id ?? 0), $userAssignmentIds, true));
    $isPenandatangan = (int) $surat->penandatangan_id === $currentUserId
        || (! empty($userAssignmentIds) && in_array((int) ($surat->penandatangan_assignment_id ?? 0), $userAssignmentIds, true));
    $statusSurat = $surat->status_surat;
    $hasChainRows = false;
    $isReviewerActive = false;
    $isReviewerWaitingTurn = false;
    $hasApprovedCurrentReviewer = false;
    $canCancelSurat = app(\App\Services\SuratKeluar\SuratKeluarCancellationPolicy::class)->canCancel($surat, auth()->user());

    if ($surat->relationLoaded('pemeriksaRelasi') && $surat->pemeriksaRelasi->isNotEmpty()) {
        $hasChainRows = true;

        $userReviewerRows = $surat->pemeriksaRelasi->filter(function ($r) use ($currentAssignmentId, $currentUserId, $userAssignmentIds) {
            $assignmentId = (int) ($r->assignment_id ?? 0);
            $karyawanId = (int) ($r->karyawan_id ?? $r->pemeriksa_id ?? 0);
            return ($currentAssignmentId > 0 && $assignmentId === $currentAssignmentId)
                || $karyawanId === $currentUserId
                || ($assignmentId > 0 && in_array($assignmentId, $userAssignmentIds, true));
        });

        // Utamakan baris yang berstatus pending, fallback ke baris pertama yang cocok
        $currentReviewerRow = $userReviewerRows->firstWhere('status_pemeriksa', \App\Models\SuratKeluarPemeriksa::STATUS_PENDING)
            ?? $userReviewerRows->first();

        if ($currentReviewerRow) {
            $hasApprovedCurrentReviewer = $currentReviewerRow->status_pemeriksa === \App\Models\SuratKeluarPemeriksa::STATUS_APPROVED;

            if (
                $statusSurat === \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
                && $currentReviewerRow->status_pemeriksa === \App\Models\SuratKeluarPemeriksa::STATUS_PENDING
            ) {
                $hasIncompletePreviousReviewer = $surat->pemeriksaRelasi
                    ->where('urutan', '<', $currentReviewerRow->urutan)
                    ->contains(static fn ($row) => $row->status_pemeriksa !== \App\Models\SuratKeluarPemeriksa::STATUS_APPROVED);

                $isReviewerActive = ! $hasIncompletePreviousReviewer;
                $isReviewerWaitingTurn = $hasIncompletePreviousReviewer;
            }
        }
    } elseif (! $hasChainRows && $isPemeriksa && $statusSurat === \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
        $isReviewerActive = true;
    }
@endphp

@php
    $canTtdSurat =
        $isPenandatangan &&
        in_array($statusSurat, [
            \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
            \App\Models\SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
        ], true) &&
        filled($surat->kodenaskah_id) &&
        filled($surat->kodearsip_id) &&
        (filled($surat->penandatangan?->jabatan?->id_jabatan) || filled($surat->penandatangan_assignment_id) || filled($surat->penandatangan_id));
@endphp

<div class="suratkeluar-action-bar">
    @if (
        $isPembuat &&
            in_array($statusSurat, [\App\Models\SuratKeluar::STATUS_DRAFT, \App\Models\SuratKeluar::STATUS_REVISI], true))
        <button class="btn btn-success suratkeluar-action-btn" data-toggle="modal" data-target="#modalKirimSuratKeluar">
            <i class="fas fa-paper-plane"></i> Kirim ke Pemeriksa
        </button>
    @endif

    @if ($isReviewerActive)
        <button class="btn btn-success suratkeluar-action-btn" data-toggle="modal" data-target="#modalSetujuSuratKeluar">
            <i class="fas fa-check-circle"></i> Setuju
        </button>
        <button class="btn btn-warning suratkeluar-action-btn" data-toggle="modal" data-target="#modalReturnKonseptorSuratKeluar">
            <i class="fas fa-undo-alt"></i> Kembali ke Pembuat
        </button>
    @endif

    @if ($isReviewerWaitingTurn)
        <button class="btn btn-secondary suratkeluar-action-btn" type="button" disabled>
            <i class="fas fa-lock"></i> Menunggu Giliran
        </button>
    @endif

    @if (! $isReviewerWaitingTurn && $canTtdSurat)
        <button class="btn btn-success suratkeluar-action-btn" data-toggle="modal" data-target="#modalTtdPenandatanganSuratKeluar">
            <i class="fas fa-signature"></i> Setujui
        </button>
        <button class="btn btn-warning suratkeluar-action-btn" data-toggle="modal" data-target="#modalReturnKonseptorSuratKeluar">
            <i class="fas fa-undo-alt"></i> Kembali ke Pembuat
        </button>
    @endif

    @if (! $isReviewerWaitingTurn && $statusSurat !== \App\Models\SuratKeluar::STATUS_SELESAI && ! ($hasApprovedCurrentReviewer && ! $isPembuat && ! $isPenandatangan))
        <button class="btn btn-primary suratkeluar-action-btn" data-toggle="modal" data-target="#modalCatatanSuratKeluar">
            <i class="fas fa-sticky-note"></i> Beri Catatan
        </button>
    @endif

    @if (! $isReviewerWaitingTurn && $canCancelSurat)
        <button class="btn btn-danger suratkeluar-action-btn" data-toggle="modal" data-target="#modalBatalkanSuratKeluar">
            <i class="fas fa-times-circle"></i> Batalkan
        </button>
    @endif

    @if ($statusSurat === \App\Models\SuratKeluar::STATUS_SELESAI && app(\App\Services\FinalDocumentCancellationService::class)->canCancelSuratKeluar($surat, auth()->user()))
        <button type="button" class="btn btn-danger suratkeluar-action-btn" data-toggle="modal" data-target="#modalBatalkanFinalSuratKeluar">
            <i class="fas fa-ban"></i> Batalkan Dokumen
        </button>
    @endif
</div>

@if ($hasApprovedCurrentReviewer && ! $isPembuat && ! $isPenandatangan)
    <div class="suratkeluar-action-status text-muted">
        Anda sudah menyetujui surat ini.
    </div>
@endif
