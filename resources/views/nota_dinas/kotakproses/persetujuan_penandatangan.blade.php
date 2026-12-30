@extends('layouts.app')

@section('title', 'SIPADI SHS - Finalisasi Penandatangan Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Finalisasi Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item active">Finalisasi Nota Dinas</li>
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
                    <h3 class="card-title">Daftar Nota Dinas Menunggu Tanda Tangan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndFinalisasiTable" class="table table-bordered table-hover w-100" style="min-width: 0 !important;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 110px;">Tanggal</th>
                                    <th style="width: 210px;">Preview Nomor</th>
                                    <th>Perihal</th>
                                    <th style="width: 190px;">Pembuat</th>
                                    <th style="width: 160px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($list as $approval)
                                    @php $nd = $approval->memo; @endphp
                                    @if ($nd)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                            <td class="small text-muted">{{ \App\Services\NotaDinas\PreviewNomorNotaDinas::makeForNotaDinas($nd) }}</td>
                                            <td>{{ $nd->perihal }}</td>
                                            <td>{{ $nd->pembuatAssignment?->displayJabatanLabel() ?: ($nd->pembuat?->nama_karyawan ?: '-') }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('nota-dinas.finalisasi.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" class="btn btn-info btn-sm" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if (! $isSekretarisPendampingView)
                                                    <form action="{{ route('nota-dinas.penandatangan.approve', $nd->id_memo) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-success btn-sm" title="Tandatangani & Terbitkan Nomor ND" onclick="return confirm('Tandatangani dan terbitkan nomor resmi Nota Dinas ini?')">
                                                            <i class="fas fa-signature"></i> TTD
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Tidak ada Nota Dinas yang menunggu tanda tangan.</td>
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
            if ($('#ndFinalisasiTable tbody tr').length > 1 || ($('#ndFinalisasiTable tbody tr td').length > 1)) {
                $('#ndFinalisasiTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Tidak ada Nota Dinas yang menunggu tanda tangan.' }
                });
            }
        });
    </script>
@endpush
