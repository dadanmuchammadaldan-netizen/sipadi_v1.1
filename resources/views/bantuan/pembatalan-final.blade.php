@extends('layouts.app')

@section('title', 'Bantuan Pembatalan Dokumen Final')

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-8">
                <h4>Bantuan Pembatalan Dokumen Final</h4>
                <small class="text-muted">Surat Keluar dan Memorandum</small>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h5 class="font-weight-bold mb-3">Diagram Alur Pembatalan Dokumen Final</h5>
                <div class="row text-center align-items-stretch">
                    @foreach ([
                        ['Dokumen SELESAI', 'Dokumen sudah final dan memiliki nomor resmi.'],
                        ['Kesalahan Ditemukan', 'Penandatangan final atau Superadmin menemukan kesalahan administratif.'],
                        ['Batalkan Dokumen', 'Klik tombol Batalkan Dokumen pada halaman detail.'],
                        ['Alasan Pembatalan', 'Alasan wajib diisi sebagai bagian audit trail.'],
                        ['Konfirmasi', 'Klik Ya, Batalkan Dokumen.'],
                        ['Status DIBATALKAN', 'Dokumen tidak dihapus dan tidak kembali ke workflow.'],
                    ] as $index => $step)
                    <div class="col-md-2 mb-3">
                        <div class="border rounded h-100 p-3 bg-light">
                            <div class="badge badge-danger mb-2">{{ $index + 1 }}</div>
                            <div class="font-weight-bold">{{ $step[0] }}</div>
                            <small class="text-muted">{{ $step[1] }}</small>
                        </div>
                    </div>
                    @endforeach
                </div>

                <hr>

                <h5 class="font-weight-bold">Hak Akses Pembatalan</h5>
                <ul>
                    <li>Penandatangan final dokumen.</li>
                    <li>Superadmin untuk kondisi darurat.</li>
                    <li>Role lain tidak memiliki tombol maupun akses endpoint pembatalan.</li>
                </ul>

                <h5 class="font-weight-bold">Dampak Setelah Pembatalan</h5>
                <ul>
                    <li>Status dokumen berubah menjadi <strong>DIBATALKAN</strong>.</li>
                    <li>Dokumen tidak dihapus dan tidak kembali menjadi Draft.</li>
                    <li>Histori workflow, lampiran, arsip, dan disposisi lama tetap dipertahankan.</li>
                    <li>PDF tetap dapat dibuka dengan watermark DIBATALKAN.</li>
                    <li>Dokumen tidak dapat digunakan untuk proses bisnis baru setelah dibatalkan.</li>
                </ul>

                <h5 class="font-weight-bold">Aturan Bisnis</h5>
                <ul class="mb-0">
                    <li>Pembatalan final hanya berlaku untuk status SELESAI.</li>
                    <li>Tidak berlaku untuk Draft, Revisi, Menunggu Persetujuan, Menunggu TTD, Batal, atau DIBATALKAN.</li>
                    <li>Alasan pembatalan wajib disimpan bersama pembatal dan waktu pembatalan.</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection