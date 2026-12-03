@extends('layouts.app')

@section('title', 'Detail Memorandum')

@push('styles')
    <style>
        .memo-content {
            border: 1px solid #ddd;
            padding: 20px;
            background: #fff;
            border-radius: 5px;
        }

        .memo-header {
            margin-bottom: 20px;
        }

        .memo-header h3 {
            margin: 0;
            font-weight: bold;
        }
    </style>
@endpush

@section('content')
    @php
        $lampiranFiles = $memo->relationLoaded('lampiran') ? $memo->getRelation('lampiran') : collect();
        $assignmentDisplayLabel = function ($assignment, $fallbackName) {
            if ($assignment) {
                return $assignment->displayJabatanLabel();
            }
            return trim((string) $fallbackName) !== '' ? trim((string) $fallbackName) : '-';
        };

        $pembuatLabel = $assignmentDisplayLabel(
            $memo->pembuatAssignment ?? $memo->pembuat?->currentAssignment,
            $memo->pembuat?->jabatan?->nama_jabatan
        );

        $pemeriksaLabel = $assignmentDisplayLabel(
            $memo->pemeriksaAssignment ?? $memo->pemeriksaKaryawan?->currentAssignment,
            $memo->pemeriksaKaryawan?->jabatan?->nama_jabatan
        );

        $penandatanganLabel = $assignmentDisplayLabel(
            $memo->penandatanganAssignment ?? $memo->penandatanganKaryawan?->currentAssignment,
            $memo->penandatanganKaryawan?->jabatan?->nama_jabatan
        );

        $penerimaList = $memo->relationLoaded('penerima') 
            ? $memo->penerima->where('tipe', 'kepada')->map(function ($penerima) use ($assignmentDisplayLabel) {
                return $assignmentDisplayLabel(
                    $penerima->karyawan?->currentAssignment,
                    $penerima->karyawan?->jabatan?->nama_jabatan ?? $penerima->nama_custom
                );
            })->filter()->values()->all()
            : [];
            
        $penerimaLabel = !empty($penerimaList) ? implode(', ', $penerimaList) : ($memo->kepada ?? '-');
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Detail Memorandum</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('memorandum.masuk') }}">Memorandum</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body">

                    <div class="memo-header">
                        <h3>{{ $memo->nomor_memo ?? 'No. Memo belum tersedia' }}</h3>
                        <p><strong>Perihal:</strong> {{ $memo->perihal }}</p>
                        <p><strong>Tanggal:</strong> {{ filled($memo->tanggal_memo) ? \Carbon\Carbon::parse($memo->tanggal_memo)->format('d/m/Y') : '-' }}</p>
                        <p><strong>Pembuat:</strong> {{ $pembuatLabel }}</p>
                        <p class="text-muted small mb-1">Historical: {{ $historicalActors['pembuat']['label'] ?? 'Tidak tersedia' }}</p>
                        <p><strong>Pemeriksa:</strong> {{ $pemeriksaLabel }}</p>
                        <p class="text-muted small mb-1">Historical: {{ $historicalActors['pemeriksa']['label'] ?? 'Tidak tersedia' }}</p>
                        <p><strong>Penandatangan:</strong> {{ $penandatanganLabel }}</p>
                        <p class="text-muted small mb-1">Historical: {{ $historicalActors['penandatangan']['label'] ?? 'Tidak tersedia' }}</p>
                        <p><strong>Kepada:</strong> {{ $penerimaLabel }}</p>
                    </div>

                    <div class="memo-content">
                        @include('components.memorandum.paged-isi-memo', [
                            'isiMemo' => $memo->isi_memo,
                        ])
                    </div>

                    @if ($lampiranFiles->isNotEmpty())
                        <div class="mt-3">
                            <h5>Lampiran:</h5>
                            <ul>
                                @foreach ($lampiranFiles as $file)
                                    <li>
                                        <a href="{{ route('kotakproses.memorandum.lampiran.preview', ['id' => $memo->id_memo, 'lampiranId' => $file->id]) }}" target="_blank">{{ $file->nama_file ?? basename((string) $file->path_file) }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-3">
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </section>
@endsection
