@extends('layouts.app')

@section('title', 'Finalisasi Memorandum')

@push('styles')
<style>
    /* Card & Container Isolation - Prevent table spilling out of card */
    .card {
        overflow: hidden !important;
    }

    .card-body {
        overflow: hidden !important;
        max-width: 100% !important;
        padding: 1.25rem;
    }

    #finalisasiTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #finalisasiTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #finalisasiTable_wrapper .dataTables_scrollHead,
    #finalisasiTable_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #finalisasiTable,
    #finalisasiTable_wrapper table,
    #finalisasiTable_wrapper .dataTables_scrollHeadInner,
    #finalisasiTable_wrapper .dataTables_scrollHeadInner table,
    #finalisasiTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 1159px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #finalisasiTable thead th,
    #finalisasiTable_wrapper .dataTables_scrollHead thead th {
        font-size: 0.8rem;
        line-height: 1.2;
        font-weight: 700;
        color: #343a40 !important;
        vertical-align: middle !important;
        background-color: #f8f9fa !important;
        padding: 0.6rem 0.55rem !important;
        border-bottom: 2px solid #dee2e6 !important;
        box-sizing: border-box;
    }

    #finalisasiTable tbody td {
        color: #495057;
        font-size: 0.875rem;
        font-weight: 400;
        vertical-align: top;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        padding: 0.6rem 0.55rem !important;
        box-sizing: border-box;
    }

    /* Column Widths (Applied to BOTH th and td) */
    .memo-finalisasi-col-index {
        width: 44px !important;
        min-width: 44px !important;
        max-width: 44px !important;
        text-align: center;
    }

    .memo-finalisasi-col-subject {
        width: 320px !important;
        min-width: 320px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .memo-finalisasi-col-pembuat {
        width: 160px !important;
        min-width: 160px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.35;
    }

    .memo-finalisasi-col-pemeriksa {
        width: 160px !important;
        min-width: 160px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.35;
    }

    .memo-finalisasi-col-penandatangan {
        width: 160px !important;
        min-width: 160px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.35;
    }

    .memo-finalisasi-col-date {
        width: 85px !important;
        min-width: 85px !important;
        text-align: center;
        white-space: nowrap !important;
    }

    .memo-finalisasi-col-status {
        width: 120px !important;
        min-width: 120px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-finalisasi-col-action {
        width: 110px !important;
        min-width: 110px !important;
        max-width: 110px !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    #finalisasiTable .memo-action-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }

    #finalisasiTable .memo-action-stack .btn {
        width: 100%;
        font-size: 0.75rem;
        padding: 0.25rem 0.4rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    #finalisasiTable .memo-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
        font-size: 0.8125rem;
    }

    /* Nonaktifkan handle column resize manual */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }

    @media (max-width: 768px) {
        #finalisasiTable,
        .dataTables_scrollHeadInner table,
        .dataTables_scrollBody table {
            min-width: 800px !important;
        }
    }
</style>
@endpush

@section('content')

{{-- HEADER + BREADCRUMB --}}
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Finalisasi Memorandum</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Memorandum</li>
                    <li class="breadcrumb-item active">Finalisasi</li>
                </ol>
            </div>
        </div>
    </div>
</section>

{{-- MAIN CONTENT --}}
<section class="content">
    <div class="container-fluid">
        @php
        $list = collect($list ?? []);
        @endphp
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Sukses!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
        @endif

        @if ($message = Session::get('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Peringatan!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
        @endif

        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Daftar Memo Siap Finalisasi</h3>
                <div class="card-tools ml-auto">
                    <span class="badge badge-info">{{ $list->count() }} Memo</span>
                </div>
            </div>
            <div class="card-body">
                <table id="finalisasiTable" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="memo-finalisasi-col-index text-center">#</th>
                            <th class="memo-finalisasi-col-subject">Perihal</th>
                            <th class="memo-finalisasi-col-pembuat">Pembuat</th>
                            <th class="memo-finalisasi-col-pemeriksa">Pemeriksa</th>
                            <th class="memo-finalisasi-col-penandatangan">Penandatangan</th>
                            <th class="memo-finalisasi-col-date text-center">Tgl</th>
                            <th class="memo-finalisasi-col-status">Status</th>
                            <th class="memo-finalisasi-col-action text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($list as $index => $memo)
                        <tr>
                            <td class="text-center memo-finalisasi-col-index">{{ $index + 1 }}</td>
                            <td class="memo-finalisasi-col-subject">
                                <strong>{{ Str::limit($memo->perihal, 50) }}</strong>
                                <br>
                                <small class="text-muted">
                                    {{ $memo->kodeNaskah->kode_naskah ?? '-' }} /
                                    {{ $memo->kodeArsip->kode_arsip ?? '-' }}
                                </small>
                            </td>
                            <td class="memo-finalisasi-col-pembuat">
                                <small>{{ $memo->pembuat->nama_karyawan ?? '-' }}</small><br>
                                <small
                                    class="text-muted text-truncate">{{ \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                        karyawan: $memo->pembuat,
                                        assignment: $memo->pembuatAssignment ?? null,
                                        snapshotLabel: $memo->pembuat_jabatan_snapshot ?? null,
                                        referenceDate: $memo->tanggal_memo ?? $memo->created_at
                                    ) }}</small>
                            </td>
                            <td class="memo-finalisasi-col-pemeriksa">
                                @if ($memo->pemeriksa)
                                <small>{{ Str::limit($memo->pemeriksa->karyawan->nama_karyawan ?? '-', 20) }}</small><br>
                                <small class="badge badge-success">{{ ucfirst($memo->pemeriksa->status) }}</small>
                                @else
                                <span class="badge badge-secondary">-</span>
                                @endif
                            </td>
                            <td class="memo-finalisasi-col-penandatangan">
                                @if ($memo->penandatangan)
                                <small>{{ Str::limit($memo->penandatangan->karyawan->nama_karyawan ?? '-', 20) }}</small><br>
                                <small class="badge badge-success">{{ ucfirst($memo->penandatangan->status) }}</small>
                                @else
                                <span class="badge badge-danger">⚠ Belum ditentukan</span>
                                @endif
                            </td>
                            <td class="memo-finalisasi-col-date" data-order="{{ $memo->tanggal_memo ? \Carbon\Carbon::parse($memo->tanggal_memo)->format('Y-m-d') : '' }}">
                                @if ($memo->tanggal_memo)
                                    <span class="memo-date-stack">
                                        {{ \Carbon\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="memo-finalisasi-col-status">
                                <span
                                    class="badge badge-warning">{{ ucfirst(str_replace('_', ' ', $memo->status_memo)) }}</span>
                            </td>
                            <td class="memo-finalisasi-col-action">
                                @if (empty($memo->penandatangan_id))
                                <small class="text-danger d-block">Penandatangan belum
                                    ditentukan</small>
                                @else
                                <div class="memo-action-stack">
                                    <button type="button" class="btn btn-sm btn-info js-preview-nomor" data-toggle="modal"
                                        data-target="#previewModal" data-memo-id="{{ $memo->id_memo }}">
                                        <i class="fas fa-file-alt"></i> Preview
                                    </button>

                                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal"
                                        data-target="#modalGenerate{{ $memo->id_memo }}">
                                        <i class="fas fa-check"></i> Generate
                                    </button>
                                </div>

                                <div class="modal fade" id="modalGenerate{{ $memo->id_memo }}" tabindex="-1"
                                    role="dialog" aria-labelledby="modalGenerateLabel{{ $memo->id_memo }}"
                                    aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title" id="modalGenerateLabel{{ $memo->id_memo }}">
                                                    <i class="fas fa-check"></i> Generate Nomor Memo
                                                </h5>
                                                <button type="button" class="close text-white" data-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="mb-0">
                                                    Yakin generate nomor? Proses ini tidak bisa
                                                    dibatalkan.
                                                </p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                                    Batal
                                                </button>
                                                <form method="POST"
                                                    action="{{ route('kotakproses.memorandum.generate-nomor', ['id' => $memo->id_memo]) }}">
                                                    @csrf
                                                    <input type="hidden" name="konfirmasi" value="1">
                                                    <button type="submit" class="btn btn-success">
                                                        <i class="fas fa-check"></i> Ya, Generate
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

{{-- MODAL PREVIEW NOMOR --}}
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalLabel">Preview Nomor Memo</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="previewContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(function() {
    $(document).on('click', '.js-preview-nomor', function() {
        previewNomor(this.dataset.memoId);
    });

    const table = $('#finalisasiTable').DataTable({
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        order: [
            [5, "desc"]
        ],
        columns: [
            { width: '44px' },
            { width: '320px' },
            { width: '160px' },
            { width: '160px' },
            { width: '160px' },
            { width: '85px' },
            { width: '120px' },
            { width: '110px', orderable: false, searchable: false }
        ],
        language: {
            emptyTable: "Belum ada memo finalisasi",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ memo",
            infoEmpty: "Menampilkan 0 hingga 0 dari 0 memo",
            lengthMenu: "Tampilkan _MENU_ memo per halaman",
            search: "Cari:"
        },
        initComplete: function() {
            const dt = this.api();
            setTimeout(function() {
                dt.columns.adjust();
            }, 100);
        }
    });

    $(window).on('resize', function() {
        table.columns.adjust();
    });

    table.on('draw.dt', function() {
        table.columns.adjust();
    });
});

function previewNomor(memoId) {
    const url = "{{ route('kotakproses.memorandum.preview-nomor', ['id' => '__ID__']) }}"
        .replace('__ID__', memoId);

    $.ajax({
        url: url,
        type: 'GET',
        success: function(data) {
            let html = `
                        <div class="preview-content">
                            <h6>Informasi Memo</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="40%"><strong>Perihal:</strong></td>
                                    <td>${data.perihal}</td>
                                </tr>
                                <tr>
                                    <td><strong>Penandatangan:</strong></td>
                                    <td>${data.penandatangan}</td>
                                </tr>
                            </table>
                            
                            <hr>
                            <h6>Preview Nomor</h6>
                            <div class="alert alert-light border border-primary rounded p-3">
                                <h5 class="text-center font-weight-bold text-primary mb-0">
                                    ${data.nomor_preview}
                                </h5>
                            </div>
                            
                            <small class="text-muted d-block mt-3">
                                <i class="fas fa-info-circle"></i> 
                                Periksa kembali nomor memo sebelum men-generate. Proses tidak bisa dibatalkan.
                            </small>
                        </div>
                    `;
            $('#previewContent').html(html);
        },
        error: function(xhr) {
            let message = 'Error mencari data';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }
            $('#previewContent').html(
                '<div class="alert alert-danger" role="alert">' + message + '</div>'
            );
        }
    });
}
</script>
@endpush
