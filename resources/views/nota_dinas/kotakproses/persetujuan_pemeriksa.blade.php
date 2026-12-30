@extends('layouts.app')

@section('title', 'SIPADI SHS - Persetujuan Pemeriksa Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Persetujuan Pemeriksa Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item active">Persetujuan Nota Dinas</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show">
                    {{ session('warning') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Nota Dinas Menunggu Persetujuan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndPersetujuanTable" class="table table-bordered table-hover w-100" style="min-width: 980px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 95px; min-width: 95px;">Tgl</th>
                                    <th style="width: 225px; min-width: 225px;">Dari</th>
                                    <th style="min-width: 220px;">Perihal</th>
                                    <th style="width: 235px; min-width: 235px;">Kepada</th>
                                    <th style="width: 155px; min-width: 155px;">Status</th>
                                    <th style="width: 115px; min-width: 115px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($list as $approval)
                                    @php $nd = $approval->memo; @endphp
                                    @if ($nd)
                                        @php
                                            $dariLabel = $nd->penandatanganAssignment?->displayJabatanLabel()
                                                ?: ($nd->penandatanganKaryawan?->jabatan?->nama_jabatan ?? $nd->penandatanganKaryawan?->nama_karyawan ?? '-');
                                            if ($nd->penandatanganKaryawan?->nama_karyawan && ! str_contains((string) $dariLabel, $nd->penandatanganKaryawan->nama_karyawan)) {
                                                $dariLabel .= ' - ' . $nd->penandatanganKaryawan->nama_karyawan;
                                            }
                                            $kepadaItems = $nd->penerima->where('tipe', 'kepada')->map(function ($p) {
                                                $jab = $p->assignment?->displayJabatanLabel() ?: ($p->karyawan?->jabatan?->nama_jabatan ?? '');
                                                $nama = $p->karyawan?->nama_karyawan ?? '';
                                                return trim($jab . ($nama !== '' && ! str_contains((string) $jab, $nama) ? ' - ' . $nama : '')) ?: '-';
                                            })->values();
                                        @endphp
                                        <tr>
                                            <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                            <td>{{ $dariLabel }}</td>
                                            <td>{{ $nd->perihal }}</td>
                                            <td>
                                                @if ($kepadaItems->isNotEmpty())
                                                    <ul class="mb-0 pl-3">
                                                        @foreach ($kepadaItems as $kLabel)
                                                            <li>{{ $kLabel }}</li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $approval->status === 'pending' ? 'badge-info' : 'badge-secondary' }} px-2 py-1">
                                                    {{ $approval->status === 'pending' ? 'Menunggu Persetujuan' : 'Dalam Antrean Persetujuan' }}
                                                </span>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <a href="{{ route('nota-dinas.persetujuan.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" class="btn btn-info btn-sm mb-1" title="Detail">
                                                    <i class="fas fa-file-alt"></i>
                                                </a>
                                                @if ($approval->status === 'pending' && ! $isSekretarisPendampingView)
                                                    <form action="{{ route('nota-dinas.pemeriksa.approve', $nd->id_memo) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="approval_id" value="{{ $approval->id }}">
                                                        <button type="submit" class="btn btn-success btn-sm mb-1" title="Setujui" onclick="return confirm('Setujui Nota Dinas ini?')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                    <a href="{{ route('nota-dinas.persetujuan.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}#modalReturnKonseptor" class="btn btn-warning btn-sm mb-1" title="Kembali ke Konseptor">
                                                        <i class="fas fa-undo"></i>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Tidak ada Nota Dinas yang menunggu persetujuan.</td>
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
        $(function () {
            if ($('#ndPersetujuanTable tbody tr').length > 1 || ($('#ndPersetujuanTable tbody tr td').length > 1)) {
                $('#ndPersetujuanTable').DataTable({
                    dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'row'<'col-sm-12 table-responsive'tr>><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Tidak ada Nota Dinas yang menunggu persetujuan.' }
                });
            }
        });
    </script>
@endpush
