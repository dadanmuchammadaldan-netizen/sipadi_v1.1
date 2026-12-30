@extends('layouts.app')

@php
    $memo = $detail->disposisiMemo?->memo;
    $isNotaDinasDoc = $isNotaDinasDoc ?? ($memo?->isNotaDinas() ?? false);
    $docLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
    $shortDocLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memo';
    $routePrefix = $isNotaDinasDoc ? 'nota-dinas' : 'memorandum';
    $kpPrefix = $isNotaDinasDoc ? 'kotakproses.notadinas' : 'kotakproses.memorandum';
@endphp

@section('title', 'Detail Disposisi Masuk ' . $docLabel)

@push('styles')
    <style>
        .disposisi-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .disposisi-actions .btn,
        .disposisi-actions .disabled {
            border-radius: 4px;
        }

        .disposisi-top-action {
            display: flex;
            justify-content: center;
            margin-bottom: 18px;
        }
        .disposisi-header-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            width: 100%;
        }
        .disposisi-header-actions {
            display: inline-flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-buat-disposisi-soft {
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.75);
            color: #0f4c81;
            font-weight: 600;
        }
        .btn-buat-disposisi-soft:hover,
        .btn-buat-disposisi-soft:focus {
            background: #f4f8fc;
            color: #0b3d69;
        }

        .disposisi-source {
            margin-bottom: 18px;
            color: #5f6f85;
            line-height: 1.7;
        }

        .disposisi-source-title {
            font-size: 18px;
            font-weight: 600;
            color: #6d7f96;
        }

        .disposisi-source-date {
            font-style: italic;
            color: #7c8ca2;
        }

        .disposisi-divider {
            margin: 0 0 16px;
            border-top: 1px solid #d9dde3;
        }

        .disposisi-detail-list {
            margin-top: 0;
        }

        .disposisi-section {
            padding: 18px;
            border: 1px solid #e7ebf0;
            border-radius: 8px;
            background: #fbfcfe;
        }

        .disposisi-section-title {
            margin: 0 0 16px;
            color: #34495e;
            font-size: 17px;
            font-weight: 700;
        }

        .disposisi-status-text {
            font-weight: 600;
        }

        .disposisi-status-text.is-success {
            color: #28a745;
        }

        .disposisi-status-text.is-warning {
            color: #c69500;
        }

        .disposisi-status-text.is-muted {
            color: #6c757d;
        }

        .memo-pemeriksa-status-badge.is-approved {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
            color: #fff !important;
        }

        .disposisi-response-trigger {
            margin-top: 14px;
        }

        .disposisi-print-row {
            margin-bottom: 14px;
        }

        .disposisi-response-box {
            border: 1px solid #e7ebf0;
            border-radius: 8px;
            background: #fbfcfe;
            padding: 14px 16px;
        }

        .card-header-bumn {
            background: linear-gradient(90deg, #0d6efd 0%, #0b5ed7 100%);
            color: #fff;
            border-bottom: 0;
            padding: 12px 18px;
            font-weight: 700;
        }

        .detail-info-row {
            padding: 14px 0;
            margin: 0;
            border-bottom: 1px solid #eef1f4;
            line-height: 1.7;
        }

        .detail-info-row:last-child {
            border-bottom: 0;
        }

        .detail-info-label {
            font-weight: 600;
            color: #55606d;
        }

        .detail-list {
            margin: 0;
            padding-left: 18px;
        }

        .detail-list li+li {
            margin-top: 6px;
        }

        .memo-preview-box {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #fff;
            padding: 24px;
        }

        .nav-tabs .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
            font-weight: 600;
        }

        .nav-tabs .nav-link {
            color: #0d6efd;
        }

        .placeholder-block {
            border: 1px dashed #ced4da;
            border-radius: 8px;
            padding: 14px 16px;
            background: #fafbfc;
            color: #6c757d;
        }
    </style>
@endpush

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Detail Disposisi Masuk {{ $docLabel }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">{{ $docLabel }}</li>
                        <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.disposisi.masuk') }}">Disposisi Masuk</a>
                        </li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @php
                $memo = $detail->disposisiMemo?->memo;
                $assignmentDisplayLabel = static function ($snapshot, $karyawan): string {
                    $snapshot = is_array($snapshot) ? $snapshot : [];
                    $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));
                    if ($snapshotLabel !== '') {
                        return $snapshotLabel;
                    }

                    $assignments = collect($karyawan?->jabatanAssignments ?? [])
                        ->filter(fn ($assignment) => (string) ($assignment->status ?? '') === \App\Models\JabatanAssignment::STATUS_AKTIF)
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
                    $assignmentLabel = trim((string) ($assignments->first()?->displayJabatanLabel() ?? ''));

                    return $assignmentLabel !== ''
                        ? $assignmentLabel
                        : trim((string) ($karyawan?->jabatan?->nama_jabatan ?? '-'));
                };
                $tanggalDisposisi = $detail->tanggal
                    ? \Illuminate\Support\Carbon::parse($detail->tanggal)->format('d-m-Y')
                    : '-';
                $tanggalMasuk = $detail->tanggal ? \Illuminate\Support\Carbon::parse($detail->tanggal)->format('d-m-Y') : ($detail->disposisiMemo?->tanggal_mulai ? \Illuminate\Support\Carbon::parse($detail->disposisiMemo->tanggal_mulai)->format('d-m-Y') : ($memo?->tanggal_memo ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-'));
                $tanggalMemoKeluar = $memo?->tanggal_memo
                    ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y')
                    : '-';
                $tanggalDraftMemo = $memo?->tanggal_memo ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-';
                $statusLabel = match ($detail->status) {
                    'selesai', 'didisposisi', 'sudah_disposisi' => ['Sudah didisposisikan', 'badge-success'],
                    default => ['Belum didisposisikan', 'badge-secondary'],
                };
                $kepadaList =
                    $memo && $memo->relationLoaded('penerima') ? $memo->penerima->where('tipe', 'kepada') : collect();
                $tembusanList =
                    $memo && $memo->relationLoaded('penerima') ? $memo->penerima->where('tipe', 'tembusan') : collect();
                $documentRecipients = $memo?->documentRecipients ?? collect();
                $canonicalKepada = $documentRecipients
                    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                    ->sortBy('sequence')
                    ->values();
                $canonicalTembusan = $documentRecipients
                    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
                    ->sortBy('sequence')
                    ->values();
                $recipientIsDefinitive = static function ($recipient): bool {
                    $snapshot = is_array($recipient?->assignment_snapshot) ? $recipient->assignment_snapshot : [];
                    $code = strtoupper(trim((string) (
                        data_get($snapshot, 'assignment_type_code_snapshot')
                        ?: $recipient?->assignment?->assignmentType?->code
                        ?: ''
                    )));
                    $label = strtoupper(trim((string) (
                        data_get($snapshot, 'assignment_type_name_snapshot')
                        ?: $recipient?->assignment?->assignmentType?->display_name
                        ?: ''
                    )));

                    return in_array($code, ['DEFINITIF', 'DEFINITIVE'], true)
                        || in_array($label, ['DEFINITIF', 'DEFINITIVE'], true);
                };
                $recipientJabatanKey = static function ($recipient): string {
                    $snapshot = is_array($recipient?->assignment_snapshot) ? $recipient->assignment_snapshot : [];
                    $jabatanId = (int) (
                        data_get($snapshot, 'jabatan_id_snapshot')
                        ?: $recipient?->assignment?->jabatan_id
                    );

                    return $jabatanId > 0
                        ? 'jabatan:' . $jabatanId
                        : 'label:' . mb_strtolower(trim((string) ($recipient?->display_label ?? $recipient?->manual_label ?? '')));
                };
                $canonicalKepada = $canonicalKepada
                    ->groupBy($recipientJabatanKey)
                    ->map(fn ($recipients) => $recipients->first(fn ($recipient) => ! $recipientIsDefinitive($recipient)) ?: $recipients->first())
                    ->sortBy('sequence')
                    ->values();
                $canonicalTembusan = $canonicalTembusan
                    ->groupBy($recipientJabatanKey)
                    ->map(fn ($recipients) => $recipients->first(fn ($recipient) => ! $recipientIsDefinitive($recipient)) ?: $recipients->first())
                    ->sortBy('sequence')
                    ->values();
                $recipientAssignmentLabel = static function ($recipient): string {
                    $snapshot = is_array($recipient?->assignment_snapshot) ? $recipient->assignment_snapshot : [];

                    return trim((string) (
                        data_get($snapshot, 'display_label')
                        ?: $recipient?->display_label
                        ?: $recipient?->assignment?->displayJabatanLabel()
                        ?: $recipient?->manual_label
                        ?: '-'
                    ));
                };
                $tujuanMemoLabels = $canonicalKepada->isNotEmpty()
                    ? $canonicalKepada->map($recipientAssignmentLabel)->filter()->values()
                    : $kepadaList->map(fn ($penerima) => $assignmentDisplayLabel(null, $penerima->karyawan) ?: ($penerima->nama_custom ?? '-'))->filter()->values();
                $tembusanMemoLabels = $canonicalTembusan->isNotEmpty()
                    ? $canonicalTembusan->map($recipientAssignmentLabel)->filter()->values()
                    : $tembusanList->map(fn ($tembusan) => $assignmentDisplayLabel(null, $tembusan->karyawan) ?: ($tembusan->nama_custom ?? '-'))->filter()->values();
                $documentActors = $memo?->documentActors ?? collect();
                $signerActor = $documentActors
                    ->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
                    ->sortBy('actor_sequence')
                    ->first();
                $reviewerActors = $documentActors
                    ->where('actor_role', \App\Models\DocumentActor::ROLE_REVIEWER)
                    ->sortBy('actor_sequence')
                    ->values();
                $actorAssignmentLabel = static function ($actor): string {
                    $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];

                    return trim((string) (
                        data_get($snapshot, 'display_label')
                        ?: $actor?->display_label
                        ?: $actor?->assignment?->displayJabatanLabel()
                        ?: '-'
                    ));
                };
                $creatorActor = $documentActors
                    ->where('actor_role', \App\Models\DocumentActor::ROLE_CREATOR)
                    ->sortBy('actor_sequence')
                    ->first();
                $penandatanganMemoLabel = $signerActor
                    ? $actorAssignmentLabel($signerActor)
                    : $assignmentDisplayLabel(null, $memo?->penandatanganKaryawan ?? $memo?->penandatangan?->karyawan);
                $approvalPemeriksaList = $memo && $memo->relationLoaded('approval')
                    ? $memo->approval->where('role', 'pemeriksa')->sortBy('urutan')->values()
                    : collect();
                $approvalPemeriksa = $approvalPemeriksaList->sortByDesc('created_at')->first();
                $pemeriksaMemoLabels = $reviewerActors
                    ->map($actorAssignmentLabel)
                    ->filter()
                    ->values();
                if ($pemeriksaMemoLabels->isEmpty() && $approvalPemeriksa) {
                    $pemeriksaMemoLabels = $approvalPemeriksaList
                        ->map(fn ($approval) => $assignmentDisplayLabel(null, $approval->karyawan))
                        ->filter()
                        ->values();
                }
                $konseptorMemoLabel = $creatorActor
                    ? $actorAssignmentLabel($creatorActor)
                    : $assignmentDisplayLabel(null, $memo?->pembuat);
                $catatanMemo = $memo && $memo->relationLoaded('catatan') ? $memo->catatan : collect();
                $statusPemeriksa = $approvalPemeriksa
                    ? match ($approvalPemeriksa->status) {
                        'approved', 'disetujui' => ['Sudah Disetujui', 'memo-pemeriksa-status-badge is-approved'],
                        'rejected', 'returned' => ['Dikembalikan', 'badge-danger'],
                        'pending' => ['Menunggu Pemeriksa', 'badge-warning'],
                        default => [ucfirst((string) $approvalPemeriksa->status), 'badge-secondary'],
                    }
                    : ['Belum ada proses pemeriksaan', 'badge-secondary'];
                $tujuanCustom = blank($memo?->kepada_custom)
                    ? null
                    : preg_split('/\r\n|\r|\n/', trim((string) $memo->kepada_custom));
                $perintahList = $detail->perintahDisposisiItems();
                $catatanDisposisi = $detail->catatanDisposisiText();
                $historyDetails = $memo?->relationLoaded('globalDisposisiHistory')
                    ? $memo->getRelation('globalDisposisiHistory')
                    : collect();
                $isSudahDisposisi = (bool) ($detail->sudah_membuat_disposisi_lanjutan ?? false);
                $statusTextClass = $isSudahDisposisi ? 'is-success' : 'is-warning';
                $statusText = $isSudahDisposisi ? 'Sudah didisposisikan' : 'Belum didisposisikan';
                $viewer = auth()->user();
                $isSekretarisPendampingDisposisiMasuk = (bool) ($detail->is_sekretaris_pendamping_disposisi_masuk ?? false);
                $hasBawahan = ! empty($viewer->descendantKaryawanIds());
                $canCreateDisposisi = $memo
                    && (int) $viewer->id_karyawan === (int) $detail->kepada_id
                    && ! $isSekretarisPendampingDisposisiMasuk
                    && ! $isSudahDisposisi
                    && $hasBawahan
                    && (string) ($detail->disposisiMemo?->status ?? '') === 'aktif'
                    && (string) ($memo->status_memo ?? '') === \App\Models\Memo::STATUS_SELESAI;
                $canRespond = (int) $viewer->id_karyawan === (int) $detail->kepada_id
                    && ! $isSekretarisPendampingDisposisiMasuk
                    && (string) ($detail->disposisiMemo?->status ?? '') === 'aktif'
                    && (string) ($memo?->status_memo ?? '') === \App\Models\Memo::STATUS_SELESAI;
            @endphp

            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="disposisi-header-wrap">
                        <h3 class="card-title mb-0">Disposisi Masuk</h3>
                        <div class="disposisi-header-actions">
                            <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                data-target="#modalHistoryDisposisi">
                                <i class="fas fa-search"></i> Riwayat Disposisi
                            </button>
                            @if ($canCreateDisposisi)
                                <a href="{{ route($routePrefix . '.disposisi.memo.create', ['memoId' => $memo->id_memo, 'source' => $detail->disposisiMemo?->source ?? 'masuk', 'from' => ($detail->disposisiMemo?->source ?? 'masuk') === 'tembusan' ? 'tembusan_disposisi' : 'disposisi_masuk']) }}"
                                    class="btn btn-sm btn-buat-disposisi-soft">
                                    <i class="fas fa-reply"></i> Buat Disposisi
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="disposisi-source">
                        <div class="disposisi-source-title">
                            {{ $assignmentDisplayLabel($detail->dari_assignment_snapshot, $detail->dari) }}
                        </div>
                        <div class="disposisi-source-date">{{ $tanggalDisposisi }}</div>
                    </div>

                    <div class="disposisi-actions disposisi-print-row">
                        <a href="{{ route($routePrefix . '.disposisi.detail.cetak-memo', $detail->id_detail) }}"
                            class="btn btn-success btn-sm" target="_blank" rel="noopener">
                            <i class="fas fa-print"></i> Cetak {{ $shortDocLabel }}
                        </a>
                    </div>

                    <hr class="disposisi-divider">

                    <div class="disposisi-section disposisi-detail-list">
                        <h4 class="disposisi-section-title">ISI Disposisi Diterima</h4>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Kepada</div>
                            <div class="col-md-8">
                                @php
                                    $disposisiTujuan = [
                                        $assignmentDisplayLabel($detail->kepada_assignment_snapshot, $detail->kepada),
                                    ];
                                @endphp
                                @if (!empty($disposisiTujuan))
                                    <ol class="detail-list mb-0">
                                        @foreach ($disposisiTujuan as $tujuan)
                                            <li>{{ $tujuan }}</li>
                                        @endforeach
                                    </ol>
                                @else
                                    <span class="text-muted">Belum ada penerima disposisi.</span>
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Urgensi Disposisi</div>
                            <div class="col-md-8">{{ $detail->disposisiMemo?->urgensiDisposisi?->nama_urgensi ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Perintah Disposisi</div>
                            <div class="col-md-8">
                                @if (!empty(array_filter($perintahList)))
                                    <ol class="detail-list mb-0">
                                        @foreach (array_filter($perintahList) as $perintah)
                                            <li>{{ $perintah }}</li>
                                        @endforeach
                                    </ol>
                                @else
                                    <span class="text-muted">Belum ada perintah disposisi.</span>
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Catatan</div>
                            <div class="col-md-8">{{ $catatanDisposisi !== '' ? $catatanDisposisi : '-' }}</div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Tanggal Disposisi Masuk</div>
                            <div class="col-md-8">{{ $tanggalMasuk }}</div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Status Disposisi</div>
                            <div class="col-md-8">
                                <span class="disposisi-status-text {{ $statusTextClass }}">
                                    {{ $statusText }}
                                </span>
                            </div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Tanggapan Disposisi</div>
                            <div class="col-md-8">
                                <div class="disposisi-response-box">
                                    @if (filled($detail->tanggapan))
                                        {{ $detail->tanggapan }}
                                    @else
                                        <span class="text-muted font-italic">Belum ada tanggapan disposisi.</span>
                                    @endif
                                </div>

                                <div class="disposisi-response-trigger">
                                    @if ($canRespond)
                                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal"
                                            data-target="#modalTanggapanDisposisi">
                                            <i class="fas fa-edit"></i>
                                            {{ filled($detail->tanggapan) ? 'Ubah Tanggapan' : 'Tanggapan' }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @include('memorandum.partials.modal-riwayat-disposisi', [
                'history' => $historyDetails,
                'historyPrintUrl' => route($routePrefix . '.disposisi.detail.history', $detail->id_detail),
            ])

            @if ($canRespond)
                <div class="modal fade" id="modalTanggapanDisposisi" tabindex="-1" role="dialog"
                    aria-labelledby="modalTanggapanDisposisiLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <form id="form-tanggapan"
                                action="{{ route($routePrefix . '.disposisi.detail.selesai', $detail->id_detail) }}"
                                method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modalTanggapanDisposisiLabel">Tanggapan Disposisi</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group mb-0">
                                        <label for="tanggapan">Tanggapan / Hasil Tindak Lanjut</label>
                                        <textarea id="tanggapan" name="tanggapan" class="form-control" rows="4" maxlength="1000"
                                            placeholder="Deskripsikan hasil tindak lanjut...">{{ old('tanggapan', $detail->tanggapan) }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check-circle"></i> Tandai Selesai
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Informasi {{ $docLabel }}</h3>
                </div>
                <div class="card-body pb-2">
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#tab-info-memo">Informasi {{ $shortDocLabel }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tab-isi-memo">Isi {{ $shortDocLabel }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tab-catatan-memo">Catatan {{ $shortDocLabel }}</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab-info-memo">
                            <div class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Nomor {{ $docLabel }}</div>
                                        <div class="col-md-9">{{ $memo?->nomor_memo ?? '-' }}</div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Tanggal {{ $shortDocLabel }} Keluar</div>
                                        <div class="col-md-9">{{ $tanggalMemoKeluar }}</div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Tanggal Draft {{ $shortDocLabel }}</div>
                                        <div class="col-md-9">{{ $tanggalDraftMemo }}</div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Sifat Memo</div>
                                        <div class="col-md-9">{{ $memo?->sifat_memo ?? '-' }}</div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Konseptor Memo</div>
                                        <div class="col-md-9">
                                            {{ $konseptorMemoLabel }}
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Penandatangan Memo</div>
                                        <div class="col-md-9">
                                            {{ $penandatanganMemoLabel }}
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Tujuan Memo</div>
                                        <div class="col-md-9">
                                            @if ($tujuanMemoLabels->isNotEmpty())
                                                <ol class="detail-list mb-0">
                                                    @foreach ($tujuanMemoLabels as $tujuanMemoLabel)
                                                        <li>{{ $tujuanMemoLabel }}</li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <span class="text-muted">Belum ada tujuan memo.</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Tembusan</div>
                                        <div class="col-md-9">
                                            @if ($tembusanMemoLabels->isNotEmpty())
                                                <ol class="detail-list mb-0">
                                                    @foreach ($tembusanMemoLabels as $tembusanMemoLabel)
                                                        <li>{{ $tembusanMemoLabel }}</li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <span class="text-muted">Tidak ada tembusan.</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Perihal</div>
                                        <div class="col-md-9">{{ $memo?->perihal ?? '-' }}</div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Status Pemeriksa</div>
                                        <div class="col-md-9">
                                            @include('memorandum.partials.status-pemeriksa')
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tab-isi-memo">
                            <div class="card shadow-sm mb-3">
                                <div class="detail-section-title">Isi Memo</div>
                                <div class="card-body">
                                    <div class="memo-preview-box mb-3">
                                        @include('components.memorandum.paged-isi-memo', [
                                            'isiMemo' => $memo?->isi_memo,
                                        ])
                                    </div>

                                    @php
                                        $memoLampiranFiles = $memo && $memo->relationLoaded('lampiran')
                                            ? $memo->getRelation('lampiran')
                                            : collect();
                                    @endphp

                                    @if ($memoLampiranFiles->isNotEmpty())
                                        <h6 class="mb-2">Lampiran</h6>
                                        <ol class="detail-list mb-0">
                                            @foreach ($memoLampiranFiles as $lampiran)
                                                <li>
                                                    <a href="{{ route($kpPrefix . '.lampiran.preview', ['id' => $memo->id_memo, 'lampiranId' => $lampiran->id, 'memo_context' => 'disposisi_masuk']) }}"
                                                        target="_blank">{{ $lampiran->nama_file ?? basename((string) $lampiran->path_file) }}</a>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <div class="placeholder-block">Belum ada lampiran {{ strtolower($docLabel) }}.</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tab-catatan-memo">
                            <div class="card shadow-sm mb-3">
                                <div class="detail-section-title">Catatan Memo</div>
                                <div class="card-body">
                                    @if ($catatanMemo->isNotEmpty())
                                        @foreach ($catatanMemo as $catatan)
                                            <div class="border rounded p-3 mb-3 bg-white">
                                                <div class="font-weight-bold">
                                                    {{ $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}
                                                </div>
                                                <div class="text-muted small mb-2">
                                                    {{ $catatan->karyawan?->nama_karyawan ?? '-' }}
                                                    @if ($catatan->created_at)
                                                        • {{ $catatan->created_at->format('d-m-Y H:i') }}
                                                    @endif
                                                </div>
                                                <div>{{ $catatan->catatan ?? '-' }}</div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="placeholder-block">Belum ada catatan {{ strtolower($docLabel) }}.</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
