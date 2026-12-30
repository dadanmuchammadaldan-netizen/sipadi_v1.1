@extends('layouts.app')

@section('title', 'SIPADI SHS - Nota Dinas Masuk')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Nota Dinas Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item active">Nota Dinas Masuk</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Nota Dinas Masuk</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <a href="{{ route('nota-dinas.masuk.export.excel') }}" class="btn btn-success btn-sm font-weight-bold">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndMasukTable" class="table table-bordered table-hover w-100" style="min-width: 0 !important;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 110px;">Tanggal</th>
                                    <th style="width: 210px;">No. Nota Dinas</th>
                                    <th>Perihal</th>
                                    <th style="width: 200px;">Dari</th>
                                    <th style="width: 140px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $nd)
                                    @php
                                        $assignmentIds = $allowedAssignmentIds ?? [];
                                        $penerimaMatches = $nd->penerima->where('tipe', 'kepada')
                                            ->filter(static fn ($p) => empty($assignmentIds) || in_array((int) $p->assignment_id, $assignmentIds, true));
                                        $sudahDilihat = $penerimaMatches->contains(static fn ($p) => $p->dilihat_penerima_at !== null);
                                        $isCancelled = (string) ($nd->status_memo ?? '') === \App\Models\Memo::STATUS_FINAL_DIBATALKAN;
                                        $dm = $nd->disposisiMemo;
                                        $sudahDisposisi = $dm !== null
                                            && (string) $dm->status === 'aktif'
                                            && (string) ($dm->source ?? 'masuk') !== \App\Models\DisposisiMemo::SOURCE_TEMBUSAN
                                            && ($dm->detail->isNotEmpty() || $dm->tembusanDisposisiMemo->isNotEmpty());
                                    @endphp
                                    <tr>
                                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                        <td>{{ $nd->nomor_memo ?: '-' }}</td>
                                        <td>{{ $nd->perihal }}</td>
                                        <td>{{ $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-' }}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                                                <a href="{{ route('nota-dinas.masuk.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}"
                                                    class="btn btn-sm {{ $sudahDilihat ? 'btn-success' : 'btn-danger' }}"
                                                    title="{{ $sudahDilihat ? 'Lihat Nota Dinas' : 'Lihat dan tandai dibaca' }}">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if ($isCancelled)
                                                    <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Dokumen telah dibatalkan">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                @elseif ($sudahDisposisi)
                                                    <a href="{{ route('nota-dinas.masuk.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" class="btn btn-sm btn-success" title="Disposisi sudah dibuat">
                                                        <i class="fas fa-share-square"></i>
                                                    </a>
                                                @else
                                                    <a href="{{ route('nota-dinas.disposisi.memo.create', ['memoId' => $nd->id_memo, 'source' => 'masuk', 'from' => 'nota_dinas_masuk']) }}"
                                                        class="btn btn-sm btn-danger" title="Buat disposisi">
                                                        <i class="fas fa-share-square"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('kotakproses.notadinas.cetak.slug', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" target="_blank"
                                                    class="btn btn-sm btn-outline-primary" title="Unduh PDF Nota Dinas">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada Nota Dinas Masuk.</td>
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
            if ($('#ndMasukTable tbody tr').length > 1 || ($('#ndMasukTable tbody tr td').length > 1)) {
                $('#ndMasukTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada Nota Dinas Masuk.' }
                });
            }
        });
    </script>
@endpush
