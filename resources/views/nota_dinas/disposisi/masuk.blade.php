@extends('layouts.app')

@section('title', 'SIPADI SHS - Disposisi Masuk Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Disposisi Masuk Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item active">Disposisi Masuk</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Disposisi Masuk Nota Dinas</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndDisposisiMasukTable" class="table table-bordered table-hover w-100" style="min-width: 980px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 95px; min-width: 95px;">Tanggal</th>
                                    <th style="width: 215px; min-width: 215px;">No. Nota Dinas</th>
                                    <th style="width: 185px; min-width: 185px;">Dari</th>
                                    <th style="min-width: 220px;">Perihal</th>
                                    <th style="width: 205px; min-width: 205px;">Kepada</th>
                                    <th style="width: 125px; min-width: 125px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $detail)
                                    @php
                                        $nd = $detail->disposisiMemo?->memo;
                                        $dispRead = $detail->dilihat_penerima_at !== null;
                                        $dispFollowedUp = (string) $detail->status === 'selesai' || filled($detail->tanggapan);
                                        $dariLabel = trim((string) data_get($detail->dari_assignment_snapshot, 'display_label', ''))
                                            ?: trim((string) ($detail->dari_jabatan_snapshot ?? ''))
                                            ?: trim((string) ($detail->dari?->jabatan?->nama_jabatan ?? $detail->dari?->nama_karyawan ?? '-'));
                                        $kepadaLabel = trim((string) data_get($detail->kepada_assignment_snapshot, 'display_label', ''))
                                            ?: trim((string) ($detail->kepada_jabatan_snapshot ?? ''))
                                            ?: trim((string) ($detail->kepada?->jabatan?->nama_jabatan ?? $detail->kepada?->nama_karyawan ?? '-'));
                                    @endphp
                                    <tr>
                                        <td>{{ $nd?->tanggal_memo ? \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y') : '-' }}</td>
                                        <td>{{ $nd?->nomor_memo ?: '-' }}</td>
                                        <td>{{ $dariLabel }}</td>
                                        <td>{{ $nd?->perihal ?: '-' }}</td>
                                        <td>{{ $kepadaLabel }}</td>
                                        <td class="text-center text-nowrap">
                                            <a href="{{ route('nota-dinas.disposisi.detail.show', $detail->id_detail) }}"
                                                class="btn btn-sm {{ $dispRead ? 'btn-success' : 'btn-danger' }}"
                                                title="{{ $dispRead ? 'Sudah dibaca' : 'Belum dibaca - Lihat detail disposisi' }}">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if ($nd)
                                                <a href="{{ $dispFollowedUp ? route('nota-dinas.disposisi.detail.show', $detail->id_detail) : route('nota-dinas.disposisi.memo.create', ['memoId' => $nd->id_memo, 'source' => $detail->disposisiMemo?->source ?? 'masuk', 'from' => 'disposisi_masuk']) }}"
                                                    class="btn btn-sm {{ $dispFollowedUp ? 'btn-success' : 'btn-danger' }}"
                                                    title="{{ $dispFollowedUp ? 'Sudah ditindaklanjuti' : 'Belum ditindaklanjuti - Buat disposisi lanjutan' }}">
                                                    <i class="fas fa-reply"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('nota-dinas.disposisi.detail.cetak-memo', $detail->id_detail) }}"
                                                target="_blank" rel="noopener"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Unduh / Cetak PDF Nota Dinas">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada Disposisi Masuk Nota Dinas.</td>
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
            if ($('#ndDisposisiMasukTable tbody tr').length > 1 || ($('#ndDisposisiMasukTable tbody tr td').length > 1)) {
                $('#ndDisposisiMasukTable').DataTable({
                    dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'row'<'col-sm-12 table-responsive'tr>><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [],
                    language: { emptyTable: 'Belum ada Disposisi Masuk Nota Dinas.' }
                });
            }
        });
    </script>
@endpush
