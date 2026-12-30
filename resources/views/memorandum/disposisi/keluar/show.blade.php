@extends('layouts.app')

@php
    $memo = $detail->disposisiMemo?->memo;
    $isNotaDinasDoc = $isNotaDinasDoc ?? ($memo?->isNotaDinas() ?? false);
    $docLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
    $shortDocLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memo';
    $routePrefix = $isNotaDinasDoc ? 'nota-dinas' : 'memorandum';
    $kpPrefix = $isNotaDinasDoc ? 'kotakproses.notadinas' : 'kotakproses.memorandum';
@endphp

@section('title', 'Detail Disposisi Keluar ' . $docLabel)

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

        .disposisi-summary {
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

        .disposisi-summary-group + .disposisi-summary-group {
            margin-top: 24px;
        }

        .disposisi-summary-group-title {
            margin: 0 0 10px;
            color: #55606d;
            font-size: 15px;
            font-weight: 700;
        }

        .disposisi-recipient-item {
            padding: 14px 0;
            border-top: 1px solid #e7ebf0;
        }

        .disposisi-recipient-item:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .disposisi-recipient-heading {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 10px;
        }

        .disposisi-recipient-number {
            flex: 0 0 24px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #0d6efd;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            line-height: 24px;
            text-align: center;
        }

        .disposisi-recipient-label {
            padding-top: 1px;
            color: #34495e;
            font-weight: 700;
        }

        .disposisi-summary-row {
            display: grid;
            grid-template-columns: minmax(145px, 22%) 1fr;
            gap: 16px;
            padding: 7px 0 7px 34px;
        }

        .disposisi-summary-label {
            color: #55606d;
            font-weight: 600;
        }

        .disposisi-summary-value {
            min-width: 0;
        }

        .disposisi-summary-value .detail-list {
            padding-left: 18px;
        }

        .disposisi-tembusan-item {
            padding-left: 34px;
        }

        @media (max-width: 767.98px) {
            .disposisi-summary-row {
                grid-template-columns: 1fr;
                gap: 2px;
                padding-left: 34px;
            }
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
                    <h1>Detail Disposisi Keluar {{ $docLabel }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">{{ $docLabel }}</li>
                        <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.disposisi.keluar') }}">Disposisi Keluar</a>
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
                        : ($snapshotLabel !== '' ? $snapshotLabel : trim((string) ($karyawan?->jabatan?->nama_jabatan ?? '-')));
                };
                $tanggalDisposisi = $detail->tanggal
                    ? \Illuminate\Support\Carbon::parse($detail->tanggal)->format('d-m-Y')
                    : '-';
                $tanggalMasuk = $detail->tanggal ? \Illuminate\Support\Carbon::parse($detail->tanggal)->format('d-m-Y') : ($detail->disposisiMemo?->tanggal_mulai ? \Illuminate\Support\Carbon::parse($detail->disposisiMemo->tanggal_mulai)->format('d-m-Y') : ($memo?->tanggal_memo ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-'));
                $tanggalMemoKeluar = $memo?->tanggal_memo
                    ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y')
                    : '-';
                $tanggalDraftMemo = $memo?->tanggal_memo ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') : '-';
                $statusLabel = in_array((string) $detail->status, ['selesai', 'didisposisi', 'sudah_disposisi'], true)
                    ? ['Sudah didisposisikan', 'badge-success']
                    : ['Belum didisposisikan', 'badge-secondary'];
                $kepadaList =
                    $memo && $memo->relationLoaded('penerima') ? $memo->penerima->where('tipe', 'kepada') : collect();
                $tembusanList =
                    $memo && $memo->relationLoaded('penerima') ? $memo->penerima->where('tipe', 'tembusan') : collect();
                $documentRecipients = $memo && $memo->relationLoaded('documentRecipients')
                    ? $memo->documentRecipients
                    : collect();
                $recipientDisplayLabel = static function ($recipient): string {
                    $snapshot = is_array($recipient?->assignment_snapshot) ? $recipient->assignment_snapshot : [];

                    return trim((string) (
                        $recipient?->display_label
                        ?: data_get($snapshot, 'display_label')
                        ?: $recipient?->assignment?->displayJabatanLabel()
                        ?: $recipient?->manual_label
                        ?: ''
                    ));
                };
                $kepadaDisplayList = $documentRecipients
                    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                    ->sortBy('sequence')
                    ->map($recipientDisplayLabel)
                    ->filter()
                    ->values();
                $tembusanDisplayList = $documentRecipients
                    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
                    ->sortBy('sequence')
                    ->map($recipientDisplayLabel)
                    ->filter()
                    ->values();
                if ($kepadaDisplayList->isEmpty()) {
                    $kepadaDisplayList = $kepadaList
                        ->map(fn ($penerima) => $assignmentDisplayLabel(null, $penerima->karyawan) !== '-'
                            ? $assignmentDisplayLabel(null, $penerima->karyawan)
                            : ($penerima->nama_custom ?? ''))
                        ->filter()
                        ->values();
                }
                if ($tembusanDisplayList->isEmpty()) {
                    $tembusanDisplayList = $tembusanList
                        ->map(fn ($tembusan) => $assignmentDisplayLabel(null, $tembusan->karyawan) !== '-'
                            ? $assignmentDisplayLabel(null, $tembusan->karyawan)
                            : ($tembusan->nama_custom ?? ''))
                        ->filter()
                        ->values();
                }
                $approvalPemeriksa =
                    $memo && $memo->relationLoaded('approval')
                        ? $memo->approval->where('role', 'pemeriksa')->sortByDesc('created_at')->first()
                        : null;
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
                $tembusanDisposisiList = $detail->disposisiMemo?->tembusanDisposisiMemo ?? collect();
                $disposisiDetails = $detail->disposisiMemo?->relationLoaded('detail')
                    ? $detail->disposisiMemo->detail->sortBy([
                        ['created_at', 'asc'],
                        ['id_detail', 'asc'],
                    ])->values()
                    : collect([$detail]);
                if ($disposisiDetails->isEmpty()) {
                    $disposisiDetails = collect([$detail]);
                }
                $historyDetails = $memo?->relationLoaded('globalDisposisiHistory')
                    ? $memo->getRelation('globalDisposisiHistory')
                    : collect();
            @endphp

            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="disposisi-header-wrap">
                        <h3 class="card-title mb-0">Disposisi Keluar</h3>
                        <div class="disposisi-header-actions">
                            <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                data-target="#modalHistoryDisposisi">
                                <i class="fas fa-search"></i> Riwayat Disposisi
                            </button>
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

                    <div class="disposisi-summary">
                        <h4 class="disposisi-section-title">Ringkasan Distribusi Disposisi</h4>

                        <div class="disposisi-summary-group">
                            <h5 class="disposisi-summary-group-title">Penerima Disposisi</h5>
                            @forelse ($disposisiDetails as $index => $recipientDetail)
                                @php
                                    $recipientLabel = $assignmentDisplayLabel(
                                        $recipientDetail->kepada_assignment_snapshot,
                                        $recipientDetail->kepada
                                    );
                                    $recipientCommands = $recipientDetail->perintahDisposisiItems();
                                    $recipientNote = $recipientDetail->catatanDisposisiText();
                                    $recipientResponse = trim((string) ($recipientDetail->tanggapan ?? ''));
                                    $recipientStatus = in_array((string) $recipientDetail->status, ['selesai', 'didisposisi', 'sudah_disposisi'], true)
                                        ? ['Sudah didisposisikan', 'is-success']
                                        : ['Belum didisposisikan', 'is-muted'];
                                @endphp
                                <div class="disposisi-recipient-item">
                                    <div class="disposisi-recipient-heading">
                                        <span class="disposisi-recipient-number">{{ $index + 1 }}</span>
                                        <div class="disposisi-recipient-label">{{ $recipientLabel }}</div>
                                    </div>
                                    <div class="disposisi-summary-row">
                                        <div class="disposisi-summary-label">Perintah Disposisi</div>
                                        <div class="disposisi-summary-value">
                                            @if (!empty(array_filter($recipientCommands)))
                                                <ol class="detail-list mb-0">
                                                    @foreach (array_filter($recipientCommands) as $recipientCommand)
                                                        <li>{{ $recipientCommand }}</li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <span class="text-muted">Belum ada perintah disposisi.</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="disposisi-summary-row">
                                        <div class="disposisi-summary-label">Catatan</div>
                                        <div class="disposisi-summary-value">
                                            {{ $recipientNote !== '' ? $recipientNote : '-' }}
                                        </div>
                                    </div>
                                    <div class="disposisi-summary-row">
                                        <div class="disposisi-summary-label">Tanggapan Disposisi</div>
                                        <div class="disposisi-summary-value">
                                            @if ($recipientResponse !== '')
                                                <div class="disposisi-response-box">{{ $recipientResponse }}</div>
                                            @else
                                                <span class="text-muted font-italic">Belum ada tanggapan disposisi.</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="disposisi-summary-row">
                                        <div class="disposisi-summary-label">Status Disposisi</div>
                                        <div class="disposisi-summary-value">
                                            <span class="disposisi-status-text {{ $recipientStatus[1] }}">
                                                {{ $recipientStatus[0] }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <span class="text-muted">Belum ada penerima disposisi.</span>
                            @endforelse
                        </div>

                        @if ($tembusanDisposisiList->isNotEmpty())
                            <div class="disposisi-summary-group">
                                <h5 class="disposisi-summary-group-title">Tembusan Disposisi</h5>
                                @foreach ($tembusanDisposisiList as $index => $tembusanDisposisi)
                                    <div class="disposisi-recipient-item disposisi-tembusan-item">
                                        <div class="disposisi-recipient-heading">
                                            <span class="disposisi-recipient-number">{{ $index + 1 }}</span>
                                            <div class="disposisi-recipient-label">
                                                {{ $tembusanDisposisi->assignmentDisplayLabel() }}
                                            </div>
                                        </div>
                                        <div class="disposisi-summary-row">
                                            <div class="disposisi-summary-label">Perintah Disposisi</div>
                                            <div class="disposisi-summary-value">
                                                @if (!empty(array_filter($tembusanDisposisi->perintahDisposisiItems())))
                                                    <ol class="detail-list mb-0">
                                                        @foreach (array_filter($tembusanDisposisi->perintahDisposisiItems()) as $tembusanCommand)
                                                            <li>{{ $tembusanCommand }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    <span class="text-muted">Belum ada perintah disposisi.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="disposisi-detail-list">
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Urgensi Disposisi</div>
                            <div class="col-md-8">{{ $detail->disposisiMemo?->urgensiDisposisi?->nama_urgensi ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row">
                            <div class="col-md-4 detail-info-label">Tanggal Disposisi Keluar</div>
                            <div class="col-md-8">{{ $tanggalDisposisi }}</div>
                        </div>
                    </div>
                </div>
            </div>

            @include('memorandum.partials.modal-riwayat-disposisi', [
                'history' => $historyDetails,
                'historyPrintUrl' => route($routePrefix . '.disposisi.detail.history', $detail->id_detail),
            ])

            @if (false && $canRespond)
                <div class="modal fade" id="modalTanggapanDisposisi" tabindex="-1" role="dialog"
                    aria-labelledby="modalTanggapanDisposisiLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <form id="form-tanggapan"
                                action="{{ route('memorandum.disposisi.detail.selesai', $detail->id_detail) }}"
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
                                            {{ $assignmentDisplayLabel(null, $memo?->pembuat) }}
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Penandatangan Memo</div>
                                        <div class="col-md-9">
                                            {{ $assignmentDisplayLabel(null, $memo?->penandatanganKaryawan ?? $memo?->penandatangan?->karyawan) }}
                                        </div>
                                    </div>
                                    <div class="row detail-info-row">
                                        <div class="col-md-3 detail-info-label">Tujuan Memo</div>
                                        <div class="col-md-9">
                                            @if ($kepadaDisplayList->isNotEmpty())
                                                <ol class="detail-list mb-0">
                                                    @foreach ($kepadaDisplayList as $penerima)
                                                        <li>{{ $penerima }}</li>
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
                                            @if ($tembusanDisplayList->isNotEmpty())
                                                <ol class="detail-list mb-0">
                                                    @foreach ($tembusanDisplayList as $tembusan)
                                                        <li>{{ $tembusan }}</li>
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
                                        {!! \App\Services\MemoHtmlSanitizer::optimizeForDisplay($memo?->isi_memo) ?: '<span class="text-muted">Isi memorandum tidak tersedia.</span>' !!}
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
                                                    <a href="{{ route($kpPrefix . '.lampiran.preview', ['id' => $memo->id_memo, 'lampiranId' => $lampiran->id, 'memo_context' => 'disposisi_keluar']) }}"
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
