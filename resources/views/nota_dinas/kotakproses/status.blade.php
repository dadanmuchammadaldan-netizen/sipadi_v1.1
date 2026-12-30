@extends('layouts.app')

@section('title', 'SIPADI SHS - Status Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Status Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item active">Status Nota Dinas</li>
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
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Status Nota Dinas</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                        <a href="{{ route('nota-dinas.status.export.excel', request()->query()) }}" class="btn btn-success btn-sm font-weight-bold">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                        <a href="{{ route('nota-dinas.status.export.zip', request()->query()) }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('nota-dinas.status') }}" class="mb-3 p-3 bg-light border rounded">
                        <div class="row align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Status</label>
                                <select name="filter_status" class="form-control form-control-sm">
                                    <option value="">-- Semua Status --</option>
                                    <option value="draft" @selected(($filterStatus ?? '') === 'draft')>Draft</option>
                                    <option value="revisi" @selected(($filterStatus ?? '') === 'revisi')>Perlu Perbaikan</option>
                                    <option value="menunggu_persetujuan" @selected(($filterStatus ?? '') === 'menunggu_persetujuan')>Menunggu Persetujuan</option>
                                    <option value="menunggu_ttd" @selected(($filterStatus ?? '') === 'menunggu_ttd')>Menunggu TTD</option>
                                    <option value="selesai" @selected(($filterStatus ?? '') === 'selesai')>Selesai</option>
                                    <option value="batal" @selected(($filterStatus ?? '') === 'batal')>Batal / Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Tanggal Dari</label>
                                <input type="date" name="filter_tanggal_dari" class="form-control form-control-sm" value="{{ $filterTanggalDari ?? '' }}">
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Tanggal Sampai</label>
                                <input type="date" name="filter_tanggal_sampai" class="form-control form-control-sm" value="{{ $filterTanggalSampai ?? '' }}">
                            </div>
                            <div class="col-md-3 d-flex" style="gap: 6px;">
                                <button type="submit" class="btn btn-info btn-sm font-weight-bold flex-fill">
                                    <i class="fas fa-filter mr-1"></i> Terapkan
                                </button>
                                <a href="{{ route('nota-dinas.status') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table id="ndStatusTable" class="table table-bordered table-hover w-100" style="min-width: 0 !important;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 100px; white-space: nowrap;">Tanggal</th>
                                    <th style="width: 230px;">No. Nota Dinas</th>
                                    <th>Perihal</th>
                                    <th style="width: 180px;">Penandatangan</th>
                                    <th style="width: 150px;">Status</th>
                                    <th style="width: 80px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($memos as $nd)
                                    @php
                                        $badge = match ($nd->status_memo) {
                                            'draft' => ['Draft', 'badge-secondary'],
                                            'revisi' => ['Perlu Perbaikan', 'badge-danger'],
                                            'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-warning'],
                                            'menunggu_ttd' => ['Menunggu TTD', 'badge-info'],
                                            'selesai' => ['Selesai', 'badge-success'],
                                            'batal', 'dibatalkan' => ['Batal', 'badge-dark'],
                                            default => [$nd->status_memo, 'badge-light'],
                                        };
                                    @endphp
                                    <tr>
                                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                        <td style="word-break: break-word;">{{ $nd->nomor_memo ?: \App\Services\NotaDinas\PreviewNomorNotaDinas::makeForNotaDinas($nd) }}</td>
                                        <td>{{ $nd->perihal }}</td>
                                        <td>{{ $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-' }}</td>
                                        <td><span class="badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                                        <td class="text-center">
                                            <a href="{{ route('nota-dinas.status.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" class="btn btn-info btn-sm" title="Detail">
                                                <i class="fas fa-file-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada data Nota Dinas.</td>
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
            if ($('#ndStatusTable tbody tr').length > 1 || ($('#ndStatusTable tbody tr td').length > 1)) {
                $('#ndStatusTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada data Nota Dinas.' }
                });
            }
        });
    </script>
@endpush
