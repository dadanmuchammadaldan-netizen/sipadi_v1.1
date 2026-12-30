@extends('layouts.app')

@section('title', 'SIPADI SHS - Status Surat Masuk')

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

    #statusSuratMasukTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #statusSuratMasukTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #statusSuratMasukTable_wrapper .dataTables_scrollHead,
    #statusSuratMasukTable_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #statusSuratMasukTable,
    #statusSuratMasukTable_wrapper table,
    #statusSuratMasukTable_wrapper .dataTables_scrollHeadInner,
    #statusSuratMasukTable_wrapper .dataTables_scrollHeadInner table,
    #statusSuratMasukTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 1031px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #statusSuratMasukTable thead th,
    #statusSuratMasukTable_wrapper .dataTables_scrollHead thead th {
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

    #statusSuratMasukTable tbody td {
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

    .suratmasuk-col-date {
        width: 85px !important;
        min-width: 85px !important;
        white-space: nowrap !important;
        text-align: center;
    }

    .suratmasuk-col-agenda {
        width: 150px !important;
        min-width: 150px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratmasuk-col-number {
        width: 180px !important;
        min-width: 180px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratmasuk-col-subject {
        width: 320px !important;
        min-width: 320px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .suratmasuk-col-tujuan {
        width: 220px !important;
        min-width: 220px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratmasuk-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }
</style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Kotak Proses</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item">Surat Masuk</li>
                        <li class="breadcrumb-item active">Status</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Status Surat Masuk</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                        <a href="{{ route('kotakproses.suratmasuk.status.export.excel', request()->query()) }}" class="btn btn-success btn-sm font-weight-bold">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                        <a href="{{ route('kotakproses.suratmasuk.status.export.zip', request()->query()) }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @include('kotakproses.components.status-filter-bar', [
                        'action' => route('kotakproses.suratmasuk.status'),
                        'showStatus' => false,
                        'filterTanggalDari' => $filterTanggalDari ?? '',
                        'filterTanggalSampai' => $filterTanggalSampai ?? '',
                    ])
                    <table id="statusSuratMasukTable" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th class="suratmasuk-col-date text-center">Tanggal</th>
                                <th class="suratmasuk-col-agenda">Nomor Agenda</th>
                                <th class="suratmasuk-col-number">Nomor Surat</th>
                                <th class="suratmasuk-col-subject">Perihal</th>
                                <th class="suratmasuk-col-tujuan">Tujuan</th>
                                <th class="suratmasuk-col-action text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($list as $row)
                                <tr>
                                    <td data-order="{{ $row->created_at?->format('Y-m-d H:i:s') }}" class="suratmasuk-col-date text-center">
                                        {{ $row->created_at?->format('d-m-Y') ?? '-' }}
                                    </td>
                                    <td class="suratmasuk-col-agenda">{{ $row->nomor_agenda ?? '-' }}</td>
                                    <td class="suratmasuk-col-number">{{ $row->nomor_surat ?? '-' }}</td>
                                    <td class="suratmasuk-col-subject">{{ $row->perihal ?? '-' }}</td>
                                    <td class="suratmasuk-col-tujuan">
                                        <div>{{ \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                            karyawan: $row->tujuan,
                                            snapshotLabel: $row->tujuan_jabatan_snapshot ?? $row->tujuan_display_label,
                                            referenceDate: $row->tanggal_surat ?? $row->created_at
                                        ) }}</div>
                                        <small class="text-muted">{{ $row->tujuan?->nama_karyawan ?? '-' }}</small>
                                    </td>
                                    <td class="suratmasuk-col-action text-center">
                                        <a href="{{ route('kotakproses.suratmasuk.show', $row->id_surat_masuk) }}?workflow=status"
                                            class="btn btn-info btn-sm">
                                            Lihat
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#statusSuratMasukTable').DataTable({
                responsive: false,
                autoWidth: false,
                scrollX: true,
                scrollCollapse: true,
                order: [
                    [0, 'desc']
                ],
                columns: [
                    { width: '85px' },
                    { width: '150px' },
                    { width: '180px' },
                    { width: '320px' },
                    { width: '220px' },
                    { width: '76px', orderable: false, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada surat masuk yang Anda input"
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
    </script>
@endpush
