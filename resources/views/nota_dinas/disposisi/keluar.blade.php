@extends('layouts.app')

@section('title', 'SIPADI SHS - Disposisi Keluar Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Disposisi Keluar Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item active">Disposisi Keluar</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Disposisi Keluar Nota Dinas</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndDisposisiKeluarTable" class="table table-bordered table-hover w-100" style="min-width: 980px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 95px; min-width: 95px;">Tanggal</th>
                                    <th style="width: 215px; min-width: 215px;">No. Nota Dinas</th>
                                    <th style="min-width: 220px;">Perihal</th>
                                    <th style="width: 225px; min-width: 225px;">Kepada</th>
                                    <th style="width: 105px; min-width: 105px;" class="text-center">Status</th>
                                    <th style="width: 125px; min-width: 125px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $disp)
                                    @php
                                        $nd = $disp->memo;
                                        $detailRows = $disp->detail ?? collect();
                                        $tembusanRows = $disp->tembusanDisposisiMemo ?? collect();
                                        $recipientLabels = $detailRows
                                            ->map(function ($d) {
                                                return trim((string) data_get($d->kepada_assignment_snapshot, 'display_label', ''))
                                                    ?: trim((string) ($d->kepada_jabatan_snapshot ?? ''))
                                                    ?: trim((string) ($d->kepada?->jabatan?->nama_jabatan ?? $d->kepada?->nama_karyawan ?? ''));
                                            })
                                            ->filter(fn ($v) => $v !== '')
                                            ->values();
                                        $isRead = $detailRows->isNotEmpty()
                                            ? $detailRows->every(fn ($d) => $d->dilihat_penerima_at !== null)
                                            : ($tembusanRows->isNotEmpty() && $tembusanRows->every(fn ($t) => $t->dilihat_tembusan_at !== null));
                                        $followUpCreators = ($followUpCreatorsByMemo ?? collect())->get($disp->memo_id, []);
                                        $isFollowedUp = $detailRows->isNotEmpty()
                                            && $detailRows->every(function ($d) use ($followUpCreators) {
                                                return (string) $d->status === 'selesai'
                                                    || filled($d->tanggapan)
                                                    || in_array((int) $d->kepada_id, $followUpCreators, true);
                                            });
                                        $firstDetail = $detailRows->first();
                                    @endphp
                                    <tr>
                                        <td>{{ $nd?->tanggal_memo ? \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') : '-' }}</td>
                                        <td>{{ $nd?->nomor_memo ?: '-' }}</td>
                                        <td>{{ $nd?->perihal ?: '-' }}</td>
                                        <td>
                                            @if ($recipientLabels->count() > 1)
                                                <ol class="mb-0 pl-3">
                                                    @foreach ($recipientLabels->take(3) as $label)
                                                        <li>{{ $label }}</li>
                                                    @endforeach
                                                </ol>
                                                @if ($recipientLabels->count() > 3)
                                                    <small class="text-muted font-italic">+{{ $recipientLabels->count() - 3 }} lainnya</small>
                                                @endif
                                            @elseif ($recipientLabels->count() === 1)
                                                {{ $recipientLabels->first() }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $isRead ? 'badge-success' : 'badge-danger' }} px-2 py-1">
                                                {{ $isRead ? 'Selesai' : 'Belum Dibaca' }}
                                            </span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if ($nd)
                                                <a href="{{ route('nota-dinas.disposisi.keluar.show', ['id' => $nd->id_memo, 'disposisi_memo_id' => $disp->id_disposisi_memo]) }}"
                                                    class="btn btn-sm {{ $isRead ? 'btn-success' : 'btn-danger' }}"
                                                    title="{{ $isRead ? 'Penerima sudah membaca' : 'Penerima belum membaca' }}">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if ($firstDetail)
                                                    <a href="{{ route('nota-dinas.disposisi.detail.history', $firstDetail->id_detail) }}"
                                                        target="_blank" rel="noopener"
                                                        class="btn btn-sm {{ $isFollowedUp ? 'btn-success' : 'btn-danger' }}"
                                                        title="{{ $isFollowedUp ? 'Sudah ditindaklanjuti' : 'Belum ditindaklanjuti' }}">
                                                        <i class="fas fa-share-square"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('kotakproses.notadinas.cetak.slug', ['id' => $nd->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($nd->nomor_memo)]) }}"
                                                    target="_blank" rel="noopener"
                                                    class="btn btn-sm btn-outline-primary"
                                                    title="Unduh / Cetak PDF Nota Dinas">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada Disposisi Keluar Nota Dinas.</td>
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
            if ($('#ndDisposisiKeluarTable tbody tr').length > 1 || ($('#ndDisposisiKeluarTable tbody tr td').length > 1)) {
                $('#ndDisposisiKeluarTable').DataTable({
                    dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'row'<'col-sm-12 table-responsive'tr>><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada Disposisi Keluar Nota Dinas.' }
                });
            }
        });
    </script>
@endpush
