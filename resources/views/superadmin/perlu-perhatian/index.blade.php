@extends('layouts.app')

@section('title', 'Pemeriksaan Alert Sistem - Perlu Perhatian')

@push('styles')
    <style>
        .sp-alert-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .sp-alert-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 0.95rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            color: #475569;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .sp-alert-pill:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #1e293b;
            text-decoration: none;
        }

        .sp-alert-pill.active {
            background: #005691;
            border-color: #005691;
            color: #ffffff;
            box-shadow: 0 2px 4px rgba(0, 86, 145, 0.2);
        }

        .sp-alert-pill .badge-count {
            padding: 0.2rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #475569;
        }

        .sp-alert-pill.active .badge-count {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }

        .sp-alert-pill.is-danger .badge-count {
            background: #fee2e2;
            color: #ef4444;
        }

        .sp-alert-pill.is-warning .badge-count {
            background: #fef3c7;
            color: #d97706;
        }

        .sp-alert-pill.is-info .badge-count {
            background: #e0f2fe;
            color: #0284c7;
        }

        .sp-alert-pill.active.is-danger .badge-count,
        .sp-alert-pill.active.is-warning .badge-count,
        .sp-alert-pill.active.is-info .badge-count {
            background: rgba(255, 255, 255, 0.3);
            color: #ffffff;
        }

        .sp-empty-box {
            padding: 3rem 1.5rem;
            text-align: center;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px dashed #cbd5e1;
        }

        .sp-alert-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .alert-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #perluPerhatianTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }

        #perluPerhatianTable th,
        #perluPerhatianTable td {
            vertical-align: middle;
        }

        /* Kolom nama & teks dapat di-wrap agar tidak memanjang satu baris */
        #perluPerhatianTable .cell-wrap {
            white-space: normal !important;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.4;
        }

        /* Kolom ringkas (No, ID, Level, Status, Tanggal) tetap rapi tanpa patah */
        #perluPerhatianTable .cell-nowrap {
            white-space: nowrap !important;
        }
    </style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-exclamation-triangle text-danger mr-2"></i>
                    Pemeriksaan Alert Sistem
                </h1>
                <p class="text-muted small mb-0 mt-1">Audit integritas data sistem dan penanganan alert yang memerlukan perhatian</p>
            </div>
            <div class="col-sm-6">
                <div class="float-sm-right d-flex align-items-center">
                    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary btn-sm mr-2">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                    </a>
                    <ol class="breadcrumb mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Super Admin</a></li>
                        <li class="breadcrumb-item active">Perlu Perhatian</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">

        <!-- KATEGORI TABS / PILLS -->
        <div class="sp-alert-nav">
            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'semua']) }}"
               class="sp-alert-pill {{ $kategori === 'semua' ? 'active' : '' }}">
                <span>Semua Alert</span>
                <span class="badge-count">{{ number_format($counts['total']) }}</span>
            </a>

            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'jabatan_tanpa_assignment']) }}"
               class="sp-alert-pill {{ $counts['jabatan_tanpa_assignment'] > 0 ? 'is-danger' : '' }} {{ $kategori === 'jabatan_tanpa_assignment' ? 'active' : '' }}">
                <span>Jabatan tanpa Assignment</span>
                <span class="badge-count">{{ number_format($counts['jabatan_tanpa_assignment']) }}</span>
            </a>

            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'assignment_tanpa_user']) }}"
               class="sp-alert-pill {{ $counts['assignment_tanpa_user'] > 0 ? 'is-danger' : '' }} {{ $kategori === 'assignment_tanpa_user' ? 'active' : '' }}">
                <span>Assignment tanpa User</span>
                <span class="badge-count">{{ number_format($counts['assignment_tanpa_user']) }}</span>
            </a>

            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'user_tanpa_assignment']) }}"
               class="sp-alert-pill {{ $counts['user_tanpa_assignment'] > 0 ? 'is-warning' : '' }} {{ $kategori === 'user_tanpa_assignment' ? 'active' : '' }}">
                <span>User tanpa Assignment aktif</span>
                <span class="badge-count">{{ number_format($counts['user_tanpa_assignment']) }}</span>
            </a>

            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'assignment_akan_berakhir']) }}"
               class="sp-alert-pill {{ $counts['assignment_akan_berakhir'] > 0 ? 'is-warning' : '' }} {{ $kategori === 'assignment_akan_berakhir' ? 'active' : '' }}">
                <span>Assignment akan berakhir (&lt; 30 hari)</span>
                <span class="badge-count">{{ number_format($counts['assignment_akan_berakhir']) }}</span>
            </a>

            <a href="{{ route('superadmin.perlu-perhatian.index', ['kategori' => 'data_master_rumpang']) }}"
               class="sp-alert-pill {{ $counts['data_master_rumpang'] > 0 ? 'is-info' : '' }} {{ $kategori === 'data_master_rumpang' ? 'active' : '' }}">
                <span>Data master tidak lengkap</span>
                <span class="badge-count">{{ number_format($counts['data_master_rumpang']) }}</span>
            </a>
        </div>

        {{-- CARD UTAMA STANDAR BUMN MASTER DATA --}}
        <div class="card sp-alert-card mb-4">
            <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <h3 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-clipboard-check mr-2"></i>
                    @if($kategori === 'jabatan_tanpa_assignment' || ($kategori === 'semua' && $counts['jabatan_tanpa_assignment'] > 0))
                        Daftar Jabatan tanpa Assignment Aktif
                    @elseif($kategori === 'assignment_tanpa_user')
                        Daftar Assignment tanpa User (Karyawan Kosong)
                    @elseif($kategori === 'user_tanpa_assignment')
                        Daftar User Aktif tanpa Assignment Aktif
                    @elseif($kategori === 'assignment_akan_berakhir')
                        Daftar Assignment yang Akan Berakhir (&lt; 30 Hari)
                    @elseif($kategori === 'data_master_rumpang')
                        Daftar User Aktif dengan Kelengkapan Data Rumpang
                    @else
                        Ringkasan Seluruh Kategori Alert
                    @endif
                </h3>

                <div class="card-tools ml-auto d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                        Total: {{ isset($items) ? number_format($items->count()) : 0 }} Data
                    </span>
                    @if($kategori === 'jabatan_tanpa_assignment' || ($kategori === 'semua' && $counts['jabatan_tanpa_assignment'] > 0))
                        <a href="{{ route('jabatan.index', ['filter' => 'tanpa_assignment']) }}" class="btn btn-outline-light btn-sm text-white font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka Master Jabatan
                        </a>
                    @elseif($kategori === 'assignment_tanpa_user')
                        <a href="{{ route('superadmin.jabatan-assignment.index') }}" class="btn btn-outline-light btn-sm text-white font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka Assignment Jabatan
                        </a>
                    @elseif($kategori === 'user_tanpa_assignment' || $kategori === 'data_master_rumpang')
                        <a href="{{ route('superadmin.karyawan.index') }}" class="btn btn-outline-light btn-sm text-white font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka Master Karyawan
                        </a>
                    @endif
                </div>
            </div>

            <div class="card-body p-3">
                <div class="p-2 mb-3 bg-light rounded border text-muted small d-flex align-items-center">
                    <i class="fas fa-info-circle text-info mr-2"></i>
                    <span>
                        @if($kategori === 'jabatan_tanpa_assignment' || ($kategori === 'semua' && $counts['jabatan_tanpa_assignment'] > 0))
                            Menampilkan jabatan aktif yang belum memiliki penugasan (assignment) aktif sehingga surat/memo tidak dapat didisposisikan ke jabatan ini.
                        @elseif($kategori === 'assignment_tanpa_user')
                            Menampilkan record assignment aktif yang tidak memiliki relasi user karyawan.
                        @elseif($kategori === 'user_tanpa_assignment')
                            Menampilkan user aktif yang belum di-assign ke jabatan mana pun.
                        @elseif($kategori === 'assignment_akan_berakhir')
                            Menampilkan assignment yang masa berlakunya berakhir dalam rentang 30 hari ke depan.
                        @elseif($kategori === 'data_master_rumpang')
                            Menampilkan user aktif yang NIK atau jabatan_id masih kosong.
                        @else
                            Status seluruh kategori integritas data sistem.
                        @endif
                    </span>
                </div>

                @if(isset($items) && $items->isNotEmpty())
                    <table id="perluPerhatianTable" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-light text-dark">
                            @if($kategori === 'jabatan_tanpa_assignment' || ($kategori === 'semua' && $counts['jabatan_tanpa_assignment'] > 0))
                                <tr>
                                    <th style="width: 50px;" class="text-center cell-nowrap">No</th>
                                    <th class="cell-wrap">Nama Jabatan</th>
                                    <th class="cell-wrap" style="width: 25%;">Direktorat</th>
                                    <th style="width: 140px;" class="cell-nowrap">Level Jabatan</th>
                                    <th style="width: 160px;" class="text-center cell-nowrap">Status</th>
                                </tr>
                            @elseif($kategori === 'assignment_tanpa_user')
                                <tr>
                                    <th style="width: 50px;" class="text-center cell-nowrap">No</th>
                                    <th style="width: 100px;" class="text-center cell-nowrap">ID Assignment</th>
                                    <th class="cell-wrap">Jabatan</th>
                                    <th class="cell-wrap" style="width: 25%;">Direktorat</th>
                                    <th style="width: 150px;" class="cell-nowrap">Jenis Assignment</th>
                                    <th style="width: 140px;" class="text-center cell-nowrap">Status</th>
                                </tr>
                            @elseif($kategori === 'user_tanpa_assignment')
                                <tr>
                                    <th style="width: 50px;" class="text-center cell-nowrap">No</th>
                                    <th style="width: 100px;" class="text-center cell-nowrap">ID User</th>
                                    <th class="cell-wrap">Nama Karyawan</th>
                                    <th style="width: 140px;" class="cell-nowrap">NIK</th>
                                    <th style="width: 180px;" class="text-center cell-nowrap">Status</th>
                                </tr>
                            @elseif($kategori === 'assignment_akan_berakhir')
                                <tr>
                                    <th style="width: 50px;" class="text-center cell-nowrap">No</th>
                                    <th style="width: 100px;" class="text-center cell-nowrap">ID Assignment</th>
                                    <th class="cell-wrap">Nama Karyawan</th>
                                    <th class="cell-wrap">Jabatan</th>
                                    <th style="width: 160px;" class="cell-nowrap">Selesai Pada</th>
                                    <th style="width: 140px;" class="text-center cell-nowrap">Status</th>
                                </tr>
                            @elseif($kategori === 'data_master_rumpang')
                                <tr>
                                    <th style="width: 50px;" class="text-center cell-nowrap">No</th>
                                    <th style="width: 100px;" class="text-center cell-nowrap">ID User</th>
                                    <th class="cell-wrap">Nama Karyawan</th>
                                    <th class="cell-wrap">Catatan Isu</th>
                                    <th style="width: 160px;" class="text-center cell-nowrap">Status</th>
                                </tr>
                            @endif
                        </thead>
                        <tbody>
                            @foreach($items as $idx => $row)
                                @php
                                    $rowNumber = $loop->iteration;
                                @endphp

                                @if($kategori === 'jabatan_tanpa_assignment' || ($kategori === 'semua' && $counts['jabatan_tanpa_assignment'] > 0))
                                    <tr>
                                        <td class="text-center cell-nowrap">{{ $rowNumber }}</td>
                                        <td class="font-weight-600 cell-wrap">
                                            {{ $row->nama_jabatan }}
                                        </td>
                                        <td class="cell-wrap">{{ $row->direktorat?->nama_direktorat ?? '-' }}</td>
                                        <td class="cell-nowrap">{{ $row->levelJabatan?->nama_lvjabatan ?? '-' }}</td>
                                        <td class="text-center cell-nowrap">
                                            <span class="badge badge-danger">Tanpa Assignment</span>
                                        </td>
                                    </tr>
                                @elseif($kategori === 'assignment_tanpa_user')
                                    <tr>
                                        <td class="text-center cell-nowrap">{{ $rowNumber }}</td>
                                        <td class="text-center cell-nowrap"><code>#{{ $row->id }}</code></td>
                                        <td class="font-weight-bold cell-wrap">{{ $row->jabatan?->nama_jabatan ?? '-' }}</td>
                                        <td class="cell-wrap">{{ $row->jabatan?->direktorat?->nama_direktorat ?? '-' }}</td>
                                        <td class="cell-nowrap"><span class="badge badge-info">{{ $row->assignmentType?->display_name ?? '-' }}</span></td>
                                        <td class="text-center cell-nowrap"><span class="badge badge-danger">Tanpa User</span></td>
                                    </tr>
                                @elseif($kategori === 'user_tanpa_assignment')
                                    <tr>
                                        <td class="text-center cell-nowrap">{{ $rowNumber }}</td>
                                        <td class="text-center cell-nowrap"><code>{{ $row->id_karyawan }}</code></td>
                                        <td class="font-weight-bold cell-wrap">{{ $row->nama_karyawan }}</td>
                                        <td class="cell-nowrap"><code>{{ $row->nik ?? '-' }}</code></td>
                                        <td class="text-center cell-nowrap"><span class="badge badge-warning">Belum Ada Assignment</span></td>
                                    </tr>
                                @elseif($kategori === 'assignment_akan_berakhir')
                                    <tr>
                                        <td class="text-center cell-nowrap">{{ $rowNumber }}</td>
                                        <td class="text-center cell-nowrap"><code>#{{ $row->id }}</code></td>
                                        <td class="font-weight-bold cell-wrap">{{ $row->karyawan?->nama_karyawan ?? '-' }}</td>
                                        <td class="cell-wrap">{{ $row->jabatan?->nama_jabatan ?? '-' }}</td>
                                        <td class="cell-nowrap">{{ optional($row->selesai_at)->format('d-m-Y H:i') ?? '-' }}</td>
                                        <td class="text-center cell-nowrap"><span class="badge badge-warning">Akan Berakhir</span></td>
                                    </tr>
                                @elseif($kategori === 'data_master_rumpang')
                                    <tr>
                                        <td class="text-center cell-nowrap">{{ $rowNumber }}</td>
                                        <td class="text-center cell-nowrap"><code>{{ $row->id_karyawan }}</code></td>
                                        <td class="font-weight-bold cell-wrap">{{ $row->nama_karyawan }}</td>
                                        <td class="cell-wrap">
                                            @if(empty($row->nik))
                                                <span class="badge badge-warning mr-1">NIK Kosong</span>
                                            @endif
                                            @if(empty($row->jabatan_id))
                                                <span class="badge badge-danger">Jabatan Master Belum Ditautkan</span>
                                            @endif
                                        </td>
                                        <td class="text-center cell-nowrap"><span class="badge badge-info">Perlu Kelengkapan</span></td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="sp-empty-box">
                        <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                        <h5 class="font-weight-bold text-dark">Kondisi Aman</h5>
                        <p class="text-muted small mb-0">Tidak ada data yang memerlukan perhatian pada kategori <strong>{{ str_replace('_', ' ', $kategori) }}</strong>.</p>
                    </div>
                @endif
            </div>
        </div>

    </div>
</section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#perluPerhatianTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'alert-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                lengthMenu: [10, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Tidak ada data pada kategori ini',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush
