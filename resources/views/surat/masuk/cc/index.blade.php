@extends('layouts.app')

@section('title', 'Surat Masuk CC')

@push('styles')
    <style>
        .cc-surat-table {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1324px;
        }

        .cc-surat-table thead th,
        .cc-surat-table tbody td {
            vertical-align: top;
            font-size: 0.875rem;
        }

        .cc-surat-col-date {
            width: 104px;
        }

        .cc-surat-col-number {
            width: 180px;
        }

        .cc-surat-col-target {
            width: 220px;
        }

        .cc-surat-text {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            word-break: break-word;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Surat Masuk CC</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
                        <li class="breadcrumb-item active">Surat Masuk CC</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="card-title mb-0">Daftar Surat Masuk CC</h3>
                        <small class="text-white-50 d-block">Surat masuk yang Anda terima sebagai CC</small>
                    </div>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-info px-3 py-2">{{ $suratMasukCc->count() }} Surat</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="suratMasukCcTable" class="table table-bordered table-striped table-hover cc-surat-table">
                            <colgroup>
                                <col class="cc-surat-col-date">
                                <col class="cc-surat-col-date">
                                <col class="cc-surat-col-number">
                                <col>
                                <col>
                                <col class="cc-surat-col-target">
                                <col style="width: 96px;">
                            </colgroup>
                            <thead class="thead-light">
                                <tr>
                                    <th>Tgl Terima</th>
                                    <th>Tgl Surat</th>
                                    <th>No. Surat</th>
                                    <th>Pengirim</th>
                                    <th>Perihal</th>
                                    <th>Kepada</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($suratMasukCc as $surat)
                                    @php
                                        $tujuanJabatan =
                                            $surat->tujuan?->jabatan?->alias_jabatan ?:
                                            $surat->tujuan?->jabatan?->nama_jabatan ?:
                                            '-';
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ $surat->tanggal_diterima ? $surat->tanggal_diterima->format('d-m-Y') : '-' }}
                                        </td>
                                        <td>
                                            {{ $surat->tanggal_surat ? $surat->tanggal_surat->format('d-m-Y') : '-' }}
                                        </td>
                                        <td>
                                            <div class="cc-surat-text" title="{{ $surat->nomor_surat ?? '-' }}">
                                                {{ $surat->nomor_surat ?? '-' }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="cc-surat-text">{{ $surat->pengirim ?? '-' }}</div>
                                        </td>
                                        <td>
                                            <div class="cc-surat-text">{{ $surat->perihal ?? '-' }}</div>
                                        </td>
                                        <td>
                                            <div class="cc-surat-text" title="{{ $tujuanJabatan }}">
                                                {{ $tujuanJabatan }}
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($surat->can_open_detail)
                                                <a href="{{ route('surat.masuk.show', $surat->id_surat_masuk) }}"
                                                    class="btn btn-sm btn-outline-primary" title="Detail surat masuk">
                                                    <i class="fas fa-file-alt"></i>
                                                </a>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                    title="Detail surat masuk tidak tersedia">
                                                    <i class="fas fa-file-alt"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Belum ada surat masuk CC</td>
                                    </tr>
                                @endforelse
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
            $('#suratMasukCcTable').DataTable({
                order: [
                    [1, 'desc']
                ],
                autoWidth: false,
                columns: [{
                        width: '104px'
                    },
                    {
                        width: '104px'
                    },
                    {
                        width: '180px'
                    },
                    {
                        width: '240px'
                    },
                    {
                        width: '380px'
                    },
                    {
                        width: '220px'
                    },
                    {
                        width: '96px'
                    }
                ],
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada surat masuk CC',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                }
            });
        });
    </script>
@endpush
