@extends('layouts.app')

@section('title', 'SIPADI SHS - Nota Dinas Keluar')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Nota Dinas Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item active">Nota Dinas Keluar</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Nota Dinas Keluar</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <a href="{{ route('nota-dinas.keluar.export.excel') }}" class="btn btn-success btn-sm font-weight-bold">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndKeluarTable" class="table table-bordered table-hover w-100" style="min-width: 960px !important;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 100px; white-space: nowrap;">Tanggal</th>
                                    <th style="width: 195px;">No. Nota Dinas</th>
                                    <th style="min-width: 240px;">Perihal</th>
                                    <th style="width: 185px;">Penandatangan</th>
                                    <th style="width: 135px;">Status Penerima</th>
                                    <th style="width: 115px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $nd)
                                    @php
                                        $kepadaRows = $nd->penerima->where('tipe', 'kepada');
                                        $isRead = $kepadaRows->isNotEmpty()
                                            && $kepadaRows->contains(static fn ($p) => $p->dilihat_penerima_at !== null);
                                        $dm = $nd->disposisiMemo;
                                        $hasDisposition = $dm !== null
                                            && (string) $dm->status === 'aktif'
                                            && (string) ($dm->source ?? 'masuk') !== \App\Models\DisposisiMemo::SOURCE_TEMBUSAN
                                            && ($dm->detail->isNotEmpty() || $dm->tembusanDisposisiMemo->isNotEmpty());
                                    @endphp
                                    <tr>
                                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                        <td style="word-break: break-word;">{{ $nd->nomor_memo ?: '-' }}</td>
                                        <td>{{ $nd->perihal }}</td>
                                        <td>{{ $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-' }}</td>
                                        <td>
                                            <div>
                                                <span class="badge {{ $isRead ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $isRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                                                </span>
                                            </div>
                                            <div class="mt-1">
                                                <span class="badge {{ $hasDisposition ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ $hasDisposition ? 'Sudah Disposisi' : 'Belum Disposisi' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                                                <a href="{{ route('nota-dinas.keluar.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}"
                                                    class="btn btn-sm {{ $isRead ? 'btn-success' : 'btn-danger' }}"
                                                    title="{{ $isRead ? 'Penerima sudah membaca (Lihat Detail)' : 'Penerima belum membaca (Lihat Detail)' }}">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button"
                                                    class="btn btn-sm {{ $hasDisposition ? 'btn-success' : 'btn-danger' }}"
                                                    style="cursor: default;"
                                                    title="{{ $hasDisposition ? 'Penerima sudah mendisposisikan' : 'Penerima belum mendisposisikan' }}">
                                                    <i class="fas fa-share-square"></i>
                                                </button>
                                                <a href="{{ route('kotakproses.notadinas.cetak.slug', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" target="_blank"
                                                    class="btn btn-sm btn-outline-primary" title="Unduh PDF Nota Dinas">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada Nota Dinas Keluar.</td>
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
            if ($('#ndKeluarTable tbody tr').length > 1 || ($('#ndKeluarTable tbody tr td').length > 1)) {
                $('#ndKeluarTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada Nota Dinas Keluar.' }
                });
            }
        });
    </script>
@endpush
