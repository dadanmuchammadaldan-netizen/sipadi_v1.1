@extends('layouts.app')

@section('title', 'Detail Disposisi Nota Dinas')

@push('styles')
<style>
    .nd-perintah-checkbox .custom-control-label {
        padding-left: 6px;
        color: #1f2937 !important;
        line-height: 1.5;
    }
    .nd-perintah-checkbox .custom-control-label::before,
    .nd-perintah-checkbox .custom-control-label::after {
        width: 1.15rem;
        height: 1.15rem;
        top: 0.15rem;
    }
    .nd-perintah-checkbox .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #4f7cac !important;
        border-color: #4f7cac !important;
        opacity: 1 !important;
    }
    .nd-perintah-checkbox .custom-control-input:disabled ~ .custom-control-label::before {
        opacity: 0.85;
    }
</style>
@endpush

@section('content')
@php
    $fromMode = request('from', 'masuk') === 'keluar' ? 'keluar' : 'masuk';
    $detailTitle = $fromMode === 'keluar' ? 'Detail Disposisi Keluar Nota Dinas' : 'Detail Disposisi Masuk Nota Dinas';
    $parentLabel = $fromMode === 'keluar' ? 'Disposisi Keluar' : 'Disposisi Masuk';
    $parentRoute = $fromMode === 'keluar' ? route('naskah-dinas.disposisi.keluar') : route('naskah-dinas.disposisi.masuk');
@endphp
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ $detailTitle }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item"><a href="{{ $parentRoute }}">{{ $parentLabel }}</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        @php
            $selectedPerintahIds = collect($detail->perintah_ids ?? [])->map(fn ($id) => (int) $id)->all();
        @endphp

        <div class="card">
            <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Lembar Disposisi</h3>
                @if($dokumen)
                    <div class="ml-auto d-flex align-items-center" style="gap: 6px;">
                        @if($fromMode === 'masuk')
                            <a href="{{ route('naskah-dinas.disposisi.create', $dokumen->id_dokumen) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-share mr-1"></i> Buat Disposisi
                            </a>
                        @endif
                        <a href="{{ route('naskah-dinas.kotakproses.cetak', $dokumen->id_dokumen) }}" target="_blank" class="btn btn-success btn-sm">
                            <i class="fas fa-print mr-1"></i> Cetak Nota Dinas
                        </a>
                        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalRiwayatDisposisiDetail">
                            <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body">
                <table class="table table-bordered table-sm mb-3">
                    <tr>
                        <th style="width: 220px;" class="bg-light">Nomor Nota Dinas</th>
                        <td><strong>{{ $dokumen?->nomor_dokumen ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Perihal</th>
                        <td>{{ $dokumen?->perihal ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Dari</th>
                        <td>{{ $detail->dariAssignment?->jabatan?->nama_jabatan ?? '-' }} — {{ $detail->dari?->nama_karyawan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Kepada</th>
                        <td>{{ $detail->kepadaAssignment?->jabatan?->nama_jabatan ?? '-' }} — {{ $detail->kepada?->nama_karyawan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Urgensi</th>
                        <td>{{ $detail->disposisi?->urgensi?->nama_urgensi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Perintah Disposisi</th>
                        <td>
                            <div class="row">
                                @forelse($perintahOptions as $perintah)
                                    <div class="col-md-4 col-sm-6 mb-1">
                                        <div class="custom-control custom-checkbox nd-perintah-checkbox">
                                            <input type="checkbox"
                                                   class="custom-control-input"
                                                   id="view_perintah_{{ $perintah->id_disposisi }}"
                                                   disabled
                                                   @checked(in_array((int) $perintah->id_disposisi, $selectedPerintahIds, true))>
                                            <label class="custom-control-label font-weight-normal" for="view_perintah_{{ $perintah->id_disposisi }}">
                                                {{ $perintah->nama_perintah }}
                                            </label>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-muted small">-</div>
                                @endforelse
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-light">Catatan Disposisi</th>
                        <td>{{ $detail->catatan ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Status</th>
                        <td>
                            @if($detail->status === \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI)
                                <span class="badge badge-success">Selesai</span>
                            @else
                                <span class="badge badge-warning">Didisposisi</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-light">Tanggapan</th>
                        <td>{{ $detail->tanggapan ?: '-' }}</td>
                    </tr>
                </table>

                @if($detail->status !== \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI)
                    <form action="{{ route('naskah-dinas.disposisi.tanggapan', $detail->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="tanggapan">Kirim Tanggapan / Tindak Lanjut</label>
                            <textarea id="tanggapan" name="tanggapan" rows="3" class="form-control" required placeholder="Tulis tanggapan disposisi..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-check mr-1"></i> Simpan Tanggapan &amp; Selesai
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if($dokumen)
        <div class="card mt-3">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Detail Nota Dinas</h3>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs mb-3">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#nd-disp-tab-info">Informasi Nota Dinas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#nd-disp-tab-isi">Isi Nota Dinas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#nd-disp-tab-catatan">Catatan Nota Dinas</a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="nd-disp-tab-info">
                        <table class="table table-bordered table-sm mb-0">
                            <tr>
                                <th style="width: 220px;" class="bg-light">Nomor Nota Dinas</th>
                                <td><strong>{{ $dokumen->nomor_dokumen ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <th class="bg-light">Status Nota Dinas</th>
                                <td><span class="badge badge-success">{{ ucfirst($dokumen->status) }}</span></td>
                            </tr>
                            <tr>
                                <th class="bg-light">Tanggal Nota Dinas</th>
                                <td>{{ optional($dokumen->tanggal_dokumen)->format('d/m/Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Sifat Nota Dinas</th>
                                <td>{{ $dokumen->sifat ?? 'UMUM' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Penandatangan</th>
                                <td><strong>{{ $dokumen->penandatanganAssignment?->jabatan?->nama_jabatan ?? '-' }}</strong> - {{ $dokumen->penandatangan?->nama_karyawan ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Tujuan Nota Dinas</th>
                                <td>
                                    @foreach($dokumen->penerima->where('tipe', 'kepada')->values() as $idx => $p)
                                        <div>{{ $idx + 1 }}. <strong>{{ $p->assignment?->jabatan?->nama_jabatan ?? $p->nama_custom ?? '-' }}</strong>@if($p->karyawan) - {{ $p->karyawan->nama_karyawan }}@endif</div>
                                    @endforeach
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light">Tembusan</th>
                                <td>
                                    @forelse($dokumen->penerima->where('tipe', 'tembusan')->values() as $idx => $t)
                                        <div>{{ $idx + 1 }}. <strong>{{ $t->assignment?->jabatan?->nama_jabatan ?? $t->nama_custom ?? '-' }}</strong>@if($t->karyawan) - {{ $t->karyawan->nama_karyawan }}@endif</div>
                                    @empty
                                        -
                                    @endforelse
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light">Perihal</th>
                                <td>{{ $dokumen->perihal ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Pemeriksa</th>
                                <td>
                                    @forelse($dokumen->approvals->where('role', 'pemeriksa')->values() as $idx => $ap)
                                        <div class="mb-1">
                                            {{ $idx + 1 }}. <strong>{{ $ap->assignment?->jabatan?->nama_jabatan ?? '-' }}</strong> - {{ $ap->karyawan?->nama_karyawan ?? '-' }}
                                            @if($ap->status === 'disetujui')
                                                <div><span class="badge badge-success">Sudah Disetujui</span></div>
                                            @endif
                                        </div>
                                    @empty
                                        -
                                    @endforelse
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="nd-disp-tab-isi">
                        <div class="border rounded p-3 bg-white mb-3">
                            {!! \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($dokumen->isi_dokumen ?? '') !!}
                        </div>

                        @php
                            $dispLampiranFiles = ($dokumen->files ?? collect())
                                ->where('jenis', \App\Models\DokumenNaskah\DokumenNaskahFile::JENIS_LAMPIRAN)
                                ->values();
                        @endphp
                        <div class="border rounded p-3 bg-light">
                            <div class="font-weight-bold mb-2"><i class="fas fa-paperclip mr-1"></i> Lampiran Nota Dinas</div>
                            @forelse($dispLampiranFiles as $file)
                                <div class="d-flex justify-content-between align-items-center bg-white border rounded px-3 py-2 mb-2">
                                    <div class="text-truncate mr-2">
                                        <i class="far fa-file-alt text-primary mr-2"></i>
                                        <span>{{ $file->nama_file ?? 'Lampiran' }}</span>
                                    </div>
                                    <a href="{{ asset('storage/' . $file->path_file) }}" target="_blank" class="btn btn-outline-primary btn-sm text-nowrap">
                                        <i class="fas fa-external-link-alt mr-1"></i> Buka
                                    </a>
                                </div>
                            @empty
                                <div class="text-muted small">Tidak ada lampiran.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="tab-pane fade" id="nd-disp-tab-catatan">
                        @php
                            $catatanRows = $dokumen->approvals->filter(fn ($a) => filled($a->catatan))->values();
                        @endphp
                        @forelse($catatanRows as $item)
                            <div class="border rounded p-3 mb-2 bg-light">
                                <div class="d-flex justify-content-between">
                                    <strong>{{ $item->assignment?->jabatan?->nama_jabatan ?? $item->karyawan?->nama_karyawan ?? '-' }}</strong>
                                    <small class="text-muted">{{ ($item->approved_at ?? $item->updated_at) ? \Carbon\Carbon::parse($item->approved_at ?? $item->updated_at)->format('d-m-Y H:i') : '-' }}</small>
                                </div>
                                <div class="mt-1">{!! nl2br(e($item->catatan)) !!}</div>
                            </div>
                        @empty
                            <p class="text-muted text-center mb-0">Belum ada catatan untuk nota dinas ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</section>

@if($dokumen)
@php
    $riwayatMapPerintah = $perintahOptions->pluck('nama_perintah', 'id_disposisi')->all();
    $riwayatRows = ($dokumen->disposisi ?? collect())
        ->flatMap(static fn ($d) => $d->details->map(static function ($det) use ($d) {
            $det->setRelation('disposisi', $d);
            return $det;
        }))
        ->sortBy(static fn ($det): array => \App\Support\JabatanOrder::sortKey(
            (string) ($det->dariAssignment?->jabatan?->nama_jabatan ?? ''),
            (string) ($det->dari?->nama_karyawan ?? '')
        ))
        ->values();
@endphp
<div class="modal fade" id="modalRiwayatDisposisiDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-history mr-1"></i> Riwayat Disposisi
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background: #f8fafc;">
                <div class="mb-3">
                    <a href="{{ route('naskah-dinas.disposisi.riwayat.cetak', $dokumen->id_dokumen) }}" target="_blank" class="btn btn-success btn-sm">
                        <i class="fas fa-print mr-1"></i> Cetak
                    </a>
                </div>
                @foreach($riwayatRows as $idx => $rDet)
                    @php
                        $rPIds = collect($rDet->perintah_ids ?? [])->map(fn ($id) => (int) $id)->all();
                        $rIsRead = $rDet->dilihat_at !== null;
                        $rIsDone = $rDet->status === \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI;
                        $rDispDate = ($dokumen?->is_backdate && $dokumen?->tanggal_dokumen)
                            ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d-m-Y')
                            : optional($rDet->created_at)->format('d-m-Y');
                        $rReadDate = ($dokumen?->is_backdate && $dokumen?->tanggal_dokumen)
                            ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d-m-Y')
                            : optional($rDet->dilihat_at)->format('d-m-Y');
                    @endphp
                    <div class="bg-white border rounded p-3 shadow-sm mb-3">
                        <div class="d-flex">
                            <div class="mr-3 d-flex flex-column align-items-center">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold"
                                      style="width: 34px; height: 34px; background: #0d6efd;">
                                    {{ $idx + 1 }}
                                </span>
                                @if(!$loop->last)
                                    <div style="width: 2px; flex: 1; background: #cbd5e1; margin-top: 6px;"></div>
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge font-weight-bold" style="background: #e7f1ff; color: #0d6efd;">
                                        DISPOSISI #{{ $idx + 1 }}
                                    </span>
                                    <small class="text-muted" style="font-size: 0.75rem;">
                                        <i class="far fa-clock mr-1"></i>Dibuat: {{ $rDispDate }} {{ optional($rDet->created_at)->format('H:i') }} WIB
                                    </small>
                                </div>
                                <h6 class="font-weight-bold mb-2">
                                    Dari: {{ $rDet->dariAssignment?->jabatan?->nama_jabatan ?? $rDet->dari?->nama_karyawan ?? '-' }}
                                </h6>
                                <div class="mb-2">
                                    <div class="font-weight-bold small mb-1">Perintah Disposisi:</div>
                                    <div class="row">
                                        @foreach($riwayatMapPerintah as $pId => $pLabel)
                                            <div class="col-md-4 col-sm-6 mb-1">
                                                <div class="custom-control custom-checkbox" style="padding-left: 1.75rem;">
                                                    <input type="checkbox" class="custom-control-input" id="det_riw_{{ $rDet->id }}_{{ $pId }}" disabled @checked(in_array((int) $pId, $rPIds, true))>
                                                    <label class="custom-control-label font-weight-normal small" for="det_riw_{{ $rDet->id }}_{{ $pId }}" style="color: #1f2937 !important;">{{ $pLabel }}</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="mb-2 small">
                                    <span class="font-weight-bold">Urgensi:</span> {{ $detail->disposisi?->urgensi?->nama_urgensi ?? '-' }}
                                </div>
                                <div class="mb-2 small">
                                    <span class="font-weight-bold">Catatan Disposisi:</span> {{ $rDet->catatan ?: '-' }}
                                </div>
                                <div class="border rounded p-3 bg-white small mt-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="font-weight-bold text-secondary">Kepada Penerima Disposisi:</div>
                                        @if($rIsRead)
                                            <small class="text-muted" style="font-size: 0.75rem;">
                                                <i class="far fa-clock mr-1"></i>Dibaca: {{ $rReadDate }} {{ $rDet->dilihat_at->format('H:i') }} WIB
                                            </small>
                                        @endif
                                    </div>
                                    <div class="mb-2">{{ $rDet->kepadaAssignment?->jabatan?->nama_jabatan ?? $rDet->kepada?->nama_karyawan ?? '-' }}</div>
                                    <div class="mb-2">
                                        @if($rIsRead)
                                            <span class="badge mr-1" style="background: #d1fae5; color: #065f46; padding: 4px 8px;">Sudah Dibaca</span>
                                        @else
                                            <span class="badge mr-1" style="background: #fee2e2; color: #991b1b; padding: 4px 8px;">Belum Dibaca</span>
                                        @endif
                                        @if($rIsDone)
                                            <span class="badge" style="background: #d1fae5; color: #065f46; padding: 4px 8px;">Sudah Tindaklanjut</span>
                                        @else
                                            <span class="badge" style="background: #fef3c7; color: #92400e; padding: 4px 8px;">Belum Tindaklanjut</span>
                                        @endif
                                    </div>
                                    <div class="text-muted mb-2">Tanggal {{ $rDispDate }}</div>
                                    <div style="border: 1px dashed #cbd5e1; border-radius: 6px; padding: 10px 12px; background: #fafcff;">
                                        <div class="font-weight-bold mb-1">Tanggapan:</div>
                                        @if(filled($rDet->tanggapan))
                                            <div>{{ $rDet->tanggapan }}</div>
                                        @else
                                            <div class="text-muted font-italic">Belum ada tanggapan</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
@endsection
