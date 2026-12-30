@extends('layouts.app')

@section('title', 'SIPADI SHS - Tembusan Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Tembusan Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item active">Tembusan</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Tembusan Nota Dinas</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndTembusanTable" class="table table-bordered table-hover w-100" style="min-width: 0 !important;">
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
                                        $tembusanMatches = $nd->tembusanMemo
                                            ->filter(static fn ($t) => empty($assignmentIds) || in_array((int) $t->assignment_id, $assignmentIds, true));
                                        $sudahDilihat = $tembusanMatches->contains(static fn ($t) => $t->dilihat_tembusan_at !== null);
                                        $isCancelled = (string) ($nd->status_memo ?? '') === \App\Models\Memo::STATUS_FINAL_DIBATALKAN;
                                        $dm = $nd->disposisiMemo;
                                        $sudahDisposisi = $dm !== null
                                            && (string) $dm->status === 'aktif'
                                            && (string) ($dm->source ?? '') === \App\Models\DisposisiMemo::SOURCE_TEMBUSAN
                                            && $dm->detail->isNotEmpty();
                                    @endphp
                                    <tr>
                                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') }}</td>
                                        <td>{{ $nd->nomor_memo ?: '-' }}</td>
                                        <td>{{ $nd->perihal }}</td>
                                        <td>{{ $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-' }}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                                                <a href="{{ route('nota-dinas.tembusan.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}"
                                                    class="btn btn-sm {{ $sudahDilihat ? 'btn-success' : 'btn-danger' }}"
                                                    title="{{ $sudahDilihat ? 'Lihat Nota Dinas' : 'Lihat dan tandai dibaca' }}">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if ($isCancelled)
                                                    <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Dokumen telah dibatalkan">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                @elseif ($sudahDisposisi)
                                                    <a href="{{ route('nota-dinas.tembusan.show', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}" class="btn btn-sm btn-success" title="Disposisi sudah dibuat">
                                                        <i class="fas fa-share-square"></i>
                                                    </a>
                                                @else
                                                    <a href="{{ route('nota-dinas.disposisi.memo.create', ['memoId' => $nd->id_memo, 'source' => 'tembusan', 'from' => 'tembusan']) }}"
                                                        class="btn btn-sm btn-danger" title="Buat disposisi dari tembusan">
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
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada Tembusan Nota Dinas.</td>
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
            if ($('#ndTembusanTable tbody tr').length > 1 || ($('#ndTembusanTable tbody tr td').length > 1)) {
                $('#ndTembusanTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada Tembusan Nota Dinas.' }
                });
            }
        });
    </script>
@endpush
