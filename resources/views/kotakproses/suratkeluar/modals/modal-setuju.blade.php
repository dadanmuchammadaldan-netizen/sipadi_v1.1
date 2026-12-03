@php
    $currentAssignmentId = (int) (auth()->user()?->current_assignment_id ?? 0);
    $currentUserId = (int) (auth()->user()?->id_karyawan ?? 0);
    $userAssignmentIds = $currentUserId > 0 ? \App\Models\JabatanAssignment::where('karyawan_id', $currentUserId)->pluck('id')->all() : [];

    $reviewerRows = collect($surat->pemeriksaRelasi ?? [])
        ->sortBy('urutan')
        ->values();

    $currentReviewerRow = $reviewerRows->filter(function ($r) use ($currentAssignmentId, $currentUserId, $userAssignmentIds) {
        $assignmentId = (int) ($r->assignment_id ?? 0);
        $karyawanId = (int) ($r->karyawan_id ?? $r->pemeriksa_id ?? 0);
        return ($currentAssignmentId > 0 && $assignmentId === $currentAssignmentId)
            || $karyawanId === $currentUserId
            || ($assignmentId > 0 && in_array($assignmentId, $userAssignmentIds, true));
    })->firstWhere('status_pemeriksa', \App\Models\SuratKeluarPemeriksa::STATUS_PENDING)
        ?? $reviewerRows->first();

    $reviewerTotal = $reviewerRows->count();
    $nextReviewerRow = $currentReviewerRow
        ? $reviewerRows
            ->where('urutan', '>', $currentReviewerRow->urutan)
            ->where('status_pemeriksa', \App\Models\SuratKeluarPemeriksa::STATUS_PENDING)
            ->sortBy('urutan')
            ->first()
        : null;

    $nextReviewerLabel = trim(implode(' - ', array_filter([
        $nextReviewerRow?->jabatan_snapshot ?? $nextReviewerRow?->assignment?->displayJabatanLabel(),
        $nextReviewerRow?->nama_snapshot ?? $nextReviewerRow?->karyawan?->nama_karyawan,
    ])));
@endphp

<div class="modal fade" id="modalSetujuSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-check-circle mr-1"></i> Setujui Surat Keluar
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-3">
                @if ($currentReviewerRow && $reviewerTotal > 1)
                    <div class="alert alert-info border-0 shadow-sm mb-3">
                        <i class="fas fa-info-circle mr-1"></i> Alur pemeriksaan surat ini berjalan berurutan dari pemeriksa ke-1 sampai pemeriksa terakhir.
                    </div>

                    @if ($nextReviewerRow)
                        <div class="p-3 bg-light rounded border">
                            <small class="text-muted d-block mb-1">Jika Anda menyetujui surat ini, surat akan diteruskan ke pemeriksa berikutnya:</small>
                            <strong class="text-dark">
                                <i class="fas fa-user-check text-primary mr-1"></i> {{ $nextReviewerLabel ?: 'Pemeriksa berikutnya' }}
                            </strong>
                        </div>
                    @else
                        <div class="p-3 bg-light rounded border">
                            <small class="text-muted d-block mb-1">Seluruh pemeriksa telah menyetujui surat ini:</small>
                            <strong class="text-success">
                                <i class="fas fa-signature mr-1"></i> Surat akan diteruskan ke Penandatangan untuk proses tanda tangan.
                            </strong>
                        </div>
                    @endif
                @else
                    <p class="mb-0 text-dark font-weight-bold">
                        Setujui surat keluar ini dan teruskan ke penandatangan?
                    </p>
                @endif
            </div>
            <div class="modal-footer bg-light justify-content-between">
                <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                <form method="POST"
                    action="{{ route('kotakproses.suratkeluar.persetujuan.approve', $surat->id_surat_keluar) }}"
                    onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Memproses...'; } }, 10); }">
                    @csrf
                    <button type="submit" class="btn btn-success px-4 font-weight-bold">
                        <i class="fas fa-check mr-1"></i> Setujui
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
