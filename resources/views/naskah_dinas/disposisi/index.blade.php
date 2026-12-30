@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ $title }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item active">{{ $mode === 'masuk' ? 'Disposisi Masuk' : 'Disposisi Keluar' }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">Daftar {{ $title }}</h3>
            </div>
            <div class="card-body">
                <form method="GET" class="border rounded p-3 mb-3 bg-light">
                    <div class="row align-items-end">
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Status</label>
                            <select name="status" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                @if($mode === 'masuk')
                                    <option value="belum_dibaca" @selected(request('status') === 'belum_dibaca')>Belum Dibaca</option>
                                    <option value="sudah_dibaca" @selected(request('status') === 'sudah_dibaca')>Sudah Dibaca</option>
                                @endif
                                <option value="didisposisi" @selected(request('status') === 'didisposisi')>Didisposisi</option>
                                <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Tanggal Dari</label>
                            <input type="date" name="tanggal_dari" class="form-control form-control-sm" value="{{ request('tanggal_dari') }}">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Tanggal Sampai</label>
                            <input type="date" name="tanggal_sampai" class="form-control form-control-sm" value="{{ request('tanggal_sampai') }}">
                        </div>
                        <div class="col-md-3 col-sm-6 d-flex">
                            <button type="submit" class="btn btn-info btn-sm flex-grow-1 mr-1">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                            <a href="{{ $mode === 'masuk' ? route('naskah-dinas.disposisi.masuk') : route('naskah-dinas.disposisi.keluar') }}" class="btn btn-outline-secondary btn-sm">
                                Reset
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table id="ndDisposisiTable" class="table table-bordered table-hover table-sm align-middle mb-0" style="width: 100%;">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-nowrap">Tgl</th>
                                <th>No. Naskah</th>
                                <th>{{ $mode === 'masuk' ? 'Dari' : 'Kepada' }}</th>
                                <th>Perihal</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $row)
                                @php
                                    $dok = $row->disposisi?->dokumen;
                                    $targetLabel = $mode === 'masuk'
                                        ? ($row->dariAssignment?->jabatan?->nama_jabatan ?? $row->dari?->nama_karyawan ?? '-')
                                        : ($row->kepadaAssignment?->jabatan?->nama_jabatan ?? $row->kepada?->nama_karyawan ?? '-');
                                    $isFromTembusan = ($row->disposisi?->sumber ?? 'masuk') === 'tembusan';
                                    $sumberLabel = $isFromTembusan ? 'Tembusan Nota Dinas' : 'Nota Dinas Masuk';
                                @endphp
                                <tr>
                                    <td class="text-nowrap">{{ optional($row->created_at)->format('d-m-Y') }}</td>
                                    <td>{{ $dok?->nomor_dokumen ?? '-' }}</td>
                                    <td>{{ $targetLabel }}</td>
                                    <td>{{ $dok?->perihal ?? '-' }}</td>
                                    <td>
                                        @if($row->status === \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI)
                                            <span class="badge badge-success">Selesai</span>
                                        @else
                                            <span class="badge badge-warning">Didisposisi</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        @php
                                            $isReadRow = $row->dilihat_at !== null;
                                        @endphp
                                        <a href="{{ route('naskah-dinas.disposisi.show', ['detailId' => $row->id, 'from' => $mode]) }}"
                                           class="btn {{ $isReadRow ? 'btn-success' : 'btn-danger' }} btn-sm"
                                           title="{{ $isReadRow ? 'Sudah Dibaca - Lihat Detail' : 'Belum Dibaca - Lihat Detail' }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($mode === 'masuk' && $dok)
                                            <a href="{{ route('naskah-dinas.disposisi.create', $dok->id_dokumen) }}"
                                               class="btn btn-warning btn-sm ml-1"
                                               title="Disposisikan Lagi">
                                                <i class="fas fa-share-square"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
$(function() {
    if ($.fn.DataTable) {
        const dtDisposisi = $('#ndDisposisiTable').DataTable({
            responsive: false,
            autoWidth: false,
            scrollX: true,
            scrollCollapse: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [],
            columnDefs: [
                { targets: 0, width: '95px' },
                { targets: 1, width: '24%' },
                { targets: 2, width: '18%' },
                { targets: 4, width: '105px', className: 'text-center' },
                { targets: 5, width: '100px', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                emptyTable: "Belum ada data {{ strtolower($title) }}",
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 data",
                paginate: { previous: "Sebelumnya", next: "Berikutnya" }
            },
            initComplete: function() {
                const dt = this.api();
                setTimeout(function() { dt.columns.adjust(); }, 100);
            }
        });
        $(window).on('resize', function() { dtDisposisi.columns.adjust(); });
        dtDisposisi.on('draw.dt', function() { dtDisposisi.columns.adjust(); });
    }
});
</script>
@endpush
