@extends('layouts.app')

@section('content')
<style>
    /* AUDIT MOBILE #1
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~5
       Nilai saat ini:
       margin-left/right: tidak di-set (desktop)
       padding-left/right: tidak ada
       max-width: tidak ada
       Aktif di media query mobile: tidak pada blok ini
       Estimasi pengaruh: RENDAH
       Catatan: card utama sendiri bukan sumber sempit terbesar di desktop block.
    */
    .surat-masuk-detail-card {
        border: 0;
        border-radius: 0.5rem;
        overflow: hidden;
        margin-bottom: 3rem;
        position: relative;
        z-index: 2;
    }

    .surat-masuk-detail-page {
        padding-bottom: 3rem;
    }

    .surat-masuk-detail-header-left {
        display: inline-flex;
        align-items: center;
        min-width: 0;
    }

    .surat-masuk-detail-source-label {
        margin-left: 0.45rem;
        font-size: 0.75rem;
        font-weight: 500;
        opacity: 0.85;
    }

    .surat-masuk-detail-header-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        margin-left: auto;
    }

    /* AUDIT MOBILE #2
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~24
       Nilai saat ini:
       padding: 1.4rem
       margin: tidak ada
       Aktif di media query mobile: ya, dioverride lagi di bawah
       Estimasi pengaruh: SEDANG
       Catatan: memberi inset luar sebelum tab/content; berpengaruh tapi bukan tersbesar.
    */
    .surat-masuk-detail-body {
        padding: 1.4rem;
    }

    /* AUDIT MOBILE #3
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~28
       Nilai saat ini:
       margin: 0
       padding: 0.85rem 0
       Aktif di media query mobile: ya, dioverride lagi di bawah
       Estimasi pengaruh: SEDANG
       Catatan: row ini dipakai berulang; sendiri tidak paling boros, tapi ikut menumpuk.
    */
    .surat-masuk-info-row {
        margin: 0;
        padding: 0.85rem 0;
    }

    .surat-masuk-label {
        color: #495057;
        padding-right: 1rem;
    }

    /* AUDIT MOBILE #4
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~38
       Nilai saat ini:
       padding-left: 1rem
       padding-right: tidak di-set di desktop block
       Aktif di media query mobile: ya, dioverride lagi di bawah
       Estimasi pengaruh: SEDANG
       Catatan: hanya kolom isi; masih kalah pengaruh dibanding gutter semua kolom.
    */
    .surat-masuk-info-row .col-md-9 {
        padding-left: 1rem;
    }

    .surat-masuk-detail-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        padding: 0.85rem 1.25rem;
        background: #fff;
    }

    .surat-masuk-review-status {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        color: #176b3a;
        background: #eaf7ef;
        border: 1px solid #b7e4c7;
        border-left: 4px solid #28a745;
        border-radius: 0.35rem;
        font-weight: 600;
    }

    .surat-masuk-status-label {
        display: flex;
        align-items: flex-start;
        color: #495057;
    }

    .surat-masuk-status-card .surat-masuk-info-row:last-child {
        border-bottom: 0;
    }

    /* Tab styles (dipakai oleh layout internal / dari Surat Keluar) */
    .suratmasuk-detail-tabs {
        margin-bottom: 0;
        border-bottom: 1px solid #dfe5ec;
    }

    .suratmasuk-detail-tabs .nav-item {
        margin-bottom: -1px;
    }

    .suratmasuk-detail-tabs .nav-link {
        margin-right: 0.35rem;
        padding: 0.7rem 1rem;
        border: 1px solid transparent;
        border-top-left-radius: 0.45rem;
        border-top-right-radius: 0.45rem;
        color: #667788;
        background: #eef2f6;
        font-weight: 500;
    }

    .suratmasuk-detail-tabs .nav-link:hover {
        border-color: #dfe5ec #dfe5ec #dfe5ec;
        color: #0067ac;
    }

    .suratmasuk-detail-tabs .nav-link.active {
        color: #0067ac;
        background: #ffffff;
        border-color: #dfe5ec #dfe5ec #ffffff;
        font-weight: 600;
    }

    /* AUDIT MOBILE #5
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~83
       Nilai saat ini:
       padding-top: 1rem
       padding-left/right: tidak di-set di desktop block
       margin: tidak ada
       Aktif di media query mobile: ya, dioverride lagi di bawah
       Estimasi pengaruh: RENDAH
       Catatan: lebih memengaruhi jarak vertikal/tab, bukan sumber utama sempit kiri-kanan.
    */
    .suratmasuk-detail-tab-content {
        background: #f7f9fc;
        padding-top: 1rem;
    }

    /* AUDIT MOBILE #6
       Lokasi file: resources/views/surat/masuk/show.blade.php
       Baris awal blok: ~88
       Nilai saat ini:
       padding-left/right: tidak ada
       margin-left/right: tidak ada
       max-width: tidak ada
       Aktif di media query mobile: ya, dioverride lagi di bawah
       Estimasi pengaruh: RENDAH
       Catatan: card tab bukan pembatas utama; lebih sebagai visual shell.
    */
    .suratmasuk-tab-card {
        border: 1px solid #dfe5ec;
        border-radius: 0.5rem;
        background: #ffffff;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03);
    }

    .suratmasuk-tab-card + .suratmasuk-tab-card {
        margin-top: 1rem;
    }

    .suratmasuk-tab-card-header {
        background-color: #0067ac;
        color: #ffffff;
        font-weight: 600;
        padding: 0.75rem 1.25rem;
    }

    .surat-masuk-numbered-list {
        margin: 0;
        padding-left: 1.15rem;
        line-height: 1.55;
    }

    .surat-masuk-detail-card .suratkeluar-paged-scroll {
        height: 52vh;
        min-height: 420px;
        max-height: 640px;
    }

    .lampiran-preview-switcher {
        margin-bottom: 1rem;
    }

    .lampiran-preview-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .lampiran-preview-item {
        width: 100%;
        text-align: left;
        border: 1px solid #dfe5ec;
        background: #fff;
        border-radius: 0.5rem;
        padding: 0.75rem 0.9rem;
        transition: all 0.2s ease;
    }

    .lampiran-preview-item:hover {
        border-color: #9ec5fe;
        background: #f8fbff;
    }

    .lampiran-preview-item.active {
        border-color: #0d6efd;
        background: #eef6ff;
        box-shadow: inset 0 0 0 1px rgba(13, 110, 253, 0.08);
    }

    .lampiran-preview-item-name {
        display: block;
        font-weight: 600;
        color: #1f2937;
    }

    .lampiran-preview-item-meta {
        display: block;
        margin-top: 0.2rem;
        font-size: 0.85rem;
        color: #6b7280;
    }

    .lampiran-preview-frame {
        width: 100%;
        min-height: 75vh;
        border: 1px solid #dfe5ec;
        border-radius: 0.5rem;
        background: #f8fafc;
    }

    @media (max-width: 767.98px) {
        /* AUDIT MOBILE #7
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~115
           Selector: .content-wrapper .content
           Nilai saat ini:
           padding-left: 0.25rem
           padding-right: 0.25rem
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: wrapper luar halaman; berpengaruh, tapi nilainya sudah cukup kecil.
        */
        /* MANUAL TUNING OUTER PAGE GUTTER MOBILE
           Jika card masih terlalu masuk ke dalam, ubah nilai 0.
           Jika terlalu mepet layar, ubah ke 2px / 4px / 6px.
        */
        .content-wrapper .content,
        .content > .container-fluid,
        .container-fluid {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        /* AUDIT MOBILE #8
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~120
           Selector: .content > .container-fluid
           Nilai saat ini:
           padding-left: 0.3rem
           padding-right: 0.3rem
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: wrapper luar detail; berpengaruh, tetapi bukan sumber terbesar setelah dikecilkan.
        */
        /* AUDIT MOBILE #9
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~125
           Selector: .container-fluid
           Nilai saat ini:
           padding-left: 0
           padding-right: 0
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: selector global di halaman ini; sekarang dipaksa 0 untuk membuktikan parent gutter adalah pembatas utama atau bukan.
        */

        /* AUDIT MOBILE #10
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~130
           Selector: .surat-masuk-detail-card
           Nilai saat ini:
           width: 100%
           max-width: 100%
           margin-left: 0
           margin-right: 0
           Aktif di media query mobile: YA
           Estimasi pengaruh: RENDAH
           Catatan: ini sudah benar dan bukan lagi sumber sempit utama.
        */
        .surat-masuk-detail-card {
            border-radius: 0.45rem;
            width: 100%;
            max-width: 100%;
            margin-left: 0;
            margin-right: 0;
        }

        /* AUDIT MOBILE #11
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~138
           Selector: .surat-masuk-detail-wrapper, .card
           Nilai saat ini:
           margin-left: 0
           margin-right: 0
           padding-left/right: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: RENDAH
           Catatan: lebih sebagai safety net; bukan biang utama sempit.
        */
        .surat-masuk-detail-wrapper,
        .card {
            margin-left: 0;
            margin-right: 0;
        }

        /* MANUAL TUNING CARD WIDTH MOBILE */
        .surat-masuk-detail-card,
        .surat-masuk-detail-wrapper,
        .suratmasuk-tab-card,
        .suratmasuk-detail-tab-content {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;   /* MANUAL */
            margin-right: 0 !important;  /* MANUAL */
        }

        .surat-masuk-detail-header-left {
            margin-bottom: 0.4rem;
        }

        .surat-masuk-detail-header-actions {
            width: 100%;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-left: 0;
        }

        .surat-masuk-detail-header-actions .btn {
            margin-right: 0 !important;
            margin-bottom: 0 !important;
        }

        /* AUDIT MOBILE #12
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~161
           Selector: .surat-masuk-detail-body
           Nilai saat ini:
           padding: 0.6rem
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: masih memberi inset luar tab/content; lumayan terasa di 360px.
        */
        .surat-masuk-detail-body {
            padding: 0.6rem;
        }

        /* AUDIT MOBILE #13
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~165
           Selector: .surat-masuk-info-row
           Nilai saat ini:
           padding: 0.75rem 0
           margin-left: 0
           margin-right: 0
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: row sudah dirapatkan, tapi masih ditemani gutter kolom dan class px-4.
        */
        .surat-masuk-info-row {
            padding: 0.75rem 0;
            margin-left: 0;
            margin-right: 0;
        }

        /* AUDIT MOBILE #14
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~171
           Selector: .surat-masuk-info-row.px-4
           Nilai saat ini:
           padding-left: 0.35rem !important
           padding-right: 0.35rem !important
           margin: ikut .surat-masuk-info-row
           Aktif di media query mobile: YA
           Estimasi pengaruh: TINGGI
           Catatan: selector ini langsung mengenai hampir semua row informasi yang masih memakai px-4.
        */
        .surat-masuk-info-row.px-4 {
            padding-left: 0.15rem !important; /* MANUAL TUNING: ubah angka ini jika masih sempit */
            padding-right: 0.15rem !important; /* MANUAL TUNING: ubah angka ini jika masih sempit */
        }

        .surat-masuk-label {
            padding-right: 0.5rem;
        }

        /* AUDIT MOBILE #15
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~180
           Selector: .surat-masuk-info-row > [class*="col-"]
           Nilai saat ini:
           padding-left: 0.35rem
           padding-right: 0.35rem
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: TINGGI
           Catatan: ini kandidat penyebab terbesar, karena semua kolom label+isi kena gutter di setiap row.
        */
        .surat-masuk-info-row > [class*="col-"] {
            padding-left: 0.15rem !important; /* MANUAL TUNING: ubah angka ini jika masih sempit */
            padding-right: 0.15rem !important; /* MANUAL TUNING: ubah angka ini jika masih sempit */
        }

        /* AUDIT MOBILE #16
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~185
           Selector: .surat-masuk-info-row .col-md-9
           Nilai saat ini:
           padding-left: 0.15rem
           padding-right: 0.15rem
           margin: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: SEDANG
           Catatan: membantu kolom isi, tapi tidak menyelesaikan gutter kolom label.
        */
        .surat-masuk-info-row .col-md-9 {
            padding-left: 0.15rem;
            padding-right: 0.15rem;
        }

        .suratmasuk-detail-tabs {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            white-space: nowrap;
        }

        .suratmasuk-detail-tabs .nav-link {
            margin-right: 0.3rem;
            padding: 0.65rem 0.8rem;
            font-size: 0.875rem;
            flex: 0 0 auto;
        }

        /* AUDIT MOBILE #17
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~206
           Selector: .suratmasuk-detail-tab-content
           Nilai saat ini:
           width: 100%
           max-width: 100%
           padding-top: 0.75rem
           padding-left: 0
           padding-right: 0
           Aktif di media query mobile: YA
           Estimasi pengaruh: RENDAH
           Catatan: sudah cukup rapat; bukan penyebab utama sempit.
        */
        .suratmasuk-detail-tab-content {
            width: 100%;
            max-width: 100%;
            padding-top: 0.75rem;
            padding-left: 0;
            padding-right: 0;
        }

        /* AUDIT MOBILE #18
           Lokasi file: resources/views/surat/masuk/show.blade.php
           Baris awal blok: ~214
           Selector: .suratmasuk-tab-card
           Nilai saat ini:
           width: 100%
           max-width: 100%
           margin-left/right: tidak ada
           Aktif di media query mobile: YA
           Estimasi pengaruh: RENDAH
           Catatan: wrapper tab-card sudah full; ruang hilang lebih banyak di isi row informasi.
        */
        .suratmasuk-tab-card {
            width: 100%;
            max-width: 100%;
        }

        .suratmasuk-tab-card-header {
            padding: 0.7rem 0.9rem;
        }

        .surat-masuk-sk-isi {
            padding: 0.9rem;
        }

        .history-modal-dialog {
            max-width: 760px;
        }

        .history-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .history-item {
            border: 1px solid #e4e9ef;
            border-radius: 12px;
            background: #fff;
            padding: 16px 18px;
        }

        .history-item-title {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e55;
            margin-bottom: 8px;
        }

        .history-item-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #445266;
            margin-top: 10px;
        }

        .history-item-value {
            color: #7a8aa0;
            line-height: 1.65;
        }

        .history-empty {
            border: 1px dashed #d6dde5;
            border-radius: 8px;
            background: #fafbfd;
            padding: 16px;
            text-align: center;
            color: #7a8aa0;
        }
    }
</style>

@php
$isKotakProsesSuratMasukDetail = request()->query('workflow') === 'status';
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-md-4 col-sm-5">
                <h4 class="mb-0">Surat Masuk</h4>
            </div>
            <div class="col-md-8 col-sm-7">
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    @if ($isKotakProsesSuratMasukDetail)
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item"><a href="{{ route('kotakproses.suratmasuk.status') }}">Surat Masuk</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kotakproses.suratmasuk.status') }}">Status</a></li>
                        <li class="breadcrumb-item active">Detail Status</li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ route('surat.masuk') }}">Surat Masuk</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    @endif
                </ol>
            </div>
        </div>
    </div>
</section>

@php
// Variabel yang dibutuhkan kedua layout
$nomorAgenda = trim((string) ($suratMasuk->nomor_agenda ?? ''));
$tanggalSuratMasuk =
    data_get($suratMasuk, 'created_at')?->format('d-m-Y') ??
    (data_get($suratMasuk, 'tanggal_diterima')?->format('d-m-Y') ?? '-');

$disposisiMasukItems = $suratMasuk->relationLoaded('disposisiSuratMasuk')
    ? collect($suratMasuk->disposisiSuratMasuk)
        ->filter(static fn($disposisi): bool => in_array(
            (string) ($disposisi->workflow_context ?? ''),
            ['', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK],
            true
        ))
        ->values()
    : $suratMasuk->disposisiSuratMasuk()
        ->where(function ($query): void {
            $query->whereNull('workflow_context')
                ->orWhere('workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK);
        })
        ->with('detail')
        ->get();

$statusDisposisiAda = $disposisiMasukItems->isNotEmpty();

$historyDetails = collect($historyDetails ?? []);
if ($historyDetails->isEmpty() && $statusDisposisiAda) {
    foreach ($disposisiMasukItems as $disposisi) {
        if ($disposisi->relationLoaded('detail') && $disposisi->detail) {
            $historyDetails = $historyDetails->merge($disposisi->detail);
        }
    }
    $historyDetails = $historyDetails->sortBy(function ($historyDetail) {
        $tanggal = $historyDetail->tanggal?->format('Y-m-d') ?? '0000-00-00';
        $createdAt = $historyDetail->created_at?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';
        return $tanggal . ' ' . $createdAt;
    })->values();
}

$documentFields = $documentPresentation['fields'] ?? [];
$tanggalTerteraDalamSuratLabel = filled($documentFields['tanggal_tertera_dalam_surat'] ?? null)
    ? \Illuminate\Support\Carbon::parse($documentFields['tanggal_tertera_dalam_surat'])->format('d-m-Y')
    : '-';
$isInternal = ($documentPresentation['source_type'] ?? null)
    === \App\Support\Surat\DocumentSourceType::INTERNAL;
$sk = ($isInternal && $suratMasuk->relationLoaded('suratKeluar')) ? $suratMasuk->suratKeluar : null;
$st = ($suratMasuk->relationLoaded('suratTugas')) ? $suratMasuk->suratTugas : null;
$isSuratTugas = $st !== null
    && ((string) ($suratMasuk->asal ?? '') === \App\Models\SuratMasuk::ASAL_SURAT_TUGAS
        || filled($suratMasuk->surat_tugas_id));
$suratTugasLampiranFiles = collect();
if ($isSuratTugas && $st) {
    $lampiranDirectories = [
        \App\Services\StoragePathService::targetSuratTugasAttachmentDirectory((int) $st->id_surat_tugas),
        \App\Services\StoragePathService::legacySuratTugasAttachmentDirectory((int) $st->id_surat_tugas),
    ];

    foreach (array_unique($lampiranDirectories) as $lampiranDirectory) {
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($lampiranDirectory)) {
            continue;
        }

        foreach (\Illuminate\Support\Facades\Storage::disk('public')->files($lampiranDirectory) as $lampiranPath) {
            $suratTugasLampiranFiles->push([
                'label' => basename($lampiranPath),
                'url' => route('kotakproses.suratmasuk.surat-tugas-lampiran', [
                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                    'filename' => basename($lampiranPath),
                ]),
            ]);
        }
    }

    $suratTugasLampiranFiles = $suratTugasLampiranFiles
        ->unique('label')
        ->values();
}
$isSuratKeluarExternal = $sk?->isExternalFormat() ?? false;

$cleanNumberPrefix = static fn($v) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', trim((string) $v)));
$tujuanSuratItems = collect($documentFields['kepada'] ?? [])->map($cleanNumberPrefix)->filter()->values();
$penandatanganSuratDisplay = trim((string) ($documentFields['penandatangan'] ?? '')) ?: '-';
$sekretarisSuratDisplay = trim((string) ($documentFields['sekretaris'] ?? '')) ?: '-';
$suratTugasPemeriksaItems = $st
    ? $st->pemeriksaRelasi
        ->sortBy('urutan')
        ->map(static fn ($pemeriksa): string =>
            $pemeriksa->assignment?->displayJabatanLabel()
            ?? $pemeriksa->karyawan?->jabatan?->nama_jabatan
            ?? $pemeriksa->karyawan?->nama_karyawan
            ?? '-'
        )
        ->filter()
        ->values()
    : collect();
$suratTugasPenandatangan = $st
    ? ($st->penandatanganAssignment?->displayJabatanLabel()
        ?? $st->penandatangan?->jabatan?->nama_jabatan
        ?? $st->penandatangan?->nama_karyawan
        ?? '-')
    : '-';
$statusSuratCode = $st?->status_surat ?? $sk?->workflowStatus();
$statusSuratLabel = $statusSuratCode !== null
    ? match ($statusSuratCode) {
        \App\Models\SuratTugas::STATUS_DRAFT => 'Draft',
        \App\Models\SuratTugas::STATUS_REVISI => 'Revisi',
        \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
        \App\Models\SuratTugas::STATUS_MENUNGGU_TTD => 'Menunggu TTD',
        \App\Models\SuratTugas::STATUS_SELESAI => 'Selesai',
        \App\Models\SuratTugas::STATUS_BATAL => 'Batal',
        \App\Models\SuratKeluar::STATUS_DRAFT => 'Draft',
        \App\Models\SuratKeluar::STATUS_REVISI => 'Revisi',
        \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
        \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD => 'Menunggu TTD',
        \App\Models\SuratKeluar::STATUS_SELESAI => 'Selesai',
        \App\Models\SuratKeluar::STATUS_BATAL => 'Batal',
        \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN => 'Dibatalkan',
        default => ucwords(str_replace('_', ' ', (string) $statusSuratCode)),
    }
    : 'Tercatat';
$statusSuratBadgeClass = match ($statusSuratCode) {
    \App\Models\SuratTugas::STATUS_SELESAI => 'badge-success',
    \App\Models\SuratTugas::STATUS_BATAL => 'badge-danger',
    \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
    \App\Models\SuratTugas::STATUS_MENUNGGU_TTD => 'badge-info',
    \App\Models\SuratTugas::STATUS_REVISI => 'badge-warning',
    \App\Models\SuratKeluar::STATUS_SELESAI => 'badge-success',
    \App\Models\SuratKeluar::STATUS_BATAL,
    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN => 'badge-danger',
    \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD => 'badge-info',
    \App\Models\SuratKeluar::STATUS_REVISI => 'badge-warning',
    default => 'badge-secondary',
};

$pemeriksaSuratList = collect();

if ($sk && $sk->relationLoaded('pemeriksaRelasi') && $sk->pemeriksaRelasi->isNotEmpty()) {
    $pemeriksaSuratList = $sk->pemeriksaRelasi
        ->sortBy('urutan')
        ->map(static function ($pemeriksa, int $index): array {
            $statusLabel = match ($pemeriksa->status_pemeriksa) {
                'approved' => 'Disetujui',
                'rejected' => 'Dikembalikan',
                default => null,
            };

            $badgeClass = match ($pemeriksa->status_pemeriksa) {
                'approved' => 'badge-success',
                'rejected' => 'badge-danger',
                default => 'badge-secondary',
            };

            return [
                'nomor' => $index + 1,
                'jabatan' => trim((string) ($pemeriksa->jabatan_snapshot ?: $pemeriksa->assignment?->displayJabatanLabel())) ?: '-',
                'status' => $statusLabel,
                'badge_class' => $badgeClass,
            ];
        })
        ->filter(static fn (array $item): bool => filled($item['status']))
        ->values();
}

$tembusanSuratItems = collect($documentFields['tembusan'] ?? [])->map($cleanNumberPrefix)->filter()->values();

$lampiranFiles = collect(data_get($suratMasuk, 'lampiranFile', []));
$lampiranText = trim((string) ($suratMasuk->lampiran ?? ''));
$previewLampiranPertama = $lampiranFiles->first();
$previewLampiranLabel = $previewLampiranPertama
    ? ($previewLampiranPertama->nama_file ?? basename((string) $previewLampiranPertama->path_file))
    : '';
$previewLampiranUrl = $previewLampiranPertama && filled($previewLampiranPertama->path_file)
    ? route('surat.masuk.lampiran.preview', [$suratMasuk->id_surat_masuk, $previewLampiranPertama->id])
    : null;
$previewLampiranDownloadUrl = $previewLampiranUrl ? ($previewLampiranUrl . '?download=1') : null;
$previewLampiranExt = strtolower((string) pathinfo(
    (string) ($previewLampiranPertama->nama_file ?? $previewLampiranPertama->path_file ?? ''),
    PATHINFO_EXTENSION
));
$isPreviewLampiranPdf = $previewLampiranExt === 'pdf';
$previewableLampiranExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp'];
$previewLampiranItems = $lampiranFiles
    ->values()
    ->map(static function ($lampiran) use ($suratMasuk, $previewableLampiranExtensions): array {
        $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
        $url = filled($lampiran->path_file)
            ? route('surat.masuk.lampiran.preview', [$suratMasuk->id_surat_masuk, $lampiran->id])
            : null;
        $ext = strtolower((string) pathinfo((string) ($lampiran->nama_file ?? $lampiran->path_file ?? ''), PATHINFO_EXTENSION));

        return [
            'label' => $label,
            'preview_url' => $url,
            'download_url' => $url ? ($url . '?download=1') : null,
            'is_previewable' => $url !== null && in_array($ext, $previewableLampiranExtensions, true),
            'type_label' => strtoupper($ext !== '' ? $ext : 'FILE'),
        ];
    });
$activePreviewLampiran = $previewLampiranItems->first();
$formatLampiranBytes = static function (int $bytes): string {
    if ($bytes <= 0) {
        return '-';
    }

    $units = ['B', 'KB', 'MB', 'GB'];
    $value = (float) $bytes;
    $unitIndex = 0;

    while ($value >= 1024 && $unitIndex < count($units) - 1) {
        $value /= 1024;
        $unitIndex++;
    }

    $formatted = $unitIndex === 0
        ? (string) (int) $value
        : rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');

    return $formatted . ' ' . $units[$unitIndex];
};
$suratKeluarLampiranItems = collect($sk?->lampiranFile ?? [])
    ->values()
    ->map(static function ($lampiran) use ($suratMasuk): array {
        $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
        $previewUrl = filled($lampiran->path_file)
            ? route('surat.masuk.lampiran.sk.preview', [
                $suratMasuk->id_surat_masuk,
                $lampiran->id_lampiran_surat_keluar ?? $lampiran->id,
            ])
            : null;

        return [
            'label' => $label,
            'preview_url' => $previewUrl,
            'download_url' => $previewUrl ? $previewUrl . '?download=1' : null,
            'size_bytes' => (int) ($lampiran->ukuran_file ?? 0),
        ];
    })
    ->values();
@endphp

<section class="content surat-masuk-detail-page">
    <div class="container-fluid">
        @php
            $isBatalSuratMasuk = in_array((string) $statusSuratCode, [
                \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
                \App\Models\SuratKeluar::STATUS_BATAL,
                \App\Models\SuratTugas::STATUS_BATAL,
                'dibatalkan',
                'batal',
            ], true);
            $pembatalActor = $sk?->pembatalFinal;
            $pembatalAssignment = $pembatalActor?->activeAssignment ?? $pembatalActor?->currentAssignment;
            $pembatalJabatan = $pembatalAssignment?->displayJabatanLabel() ?: ($pembatalActor?->jabatan?->nama_jabatan ?? '');
            $pembatalNama = $pembatalJabatan ? ($pembatalJabatan . ' - ' . $pembatalActor->nama_karyawan) : ($pembatalActor?->nama_karyawan ?? null);
            $dibatalkanPada = $sk?->dibatalkan_pada?->format('d-m-Y H:i');
            $alasanBatal = $sk?->alasan_pembatalan ?? $sk?->alasan_batal ?? ($st?->alasan_batal ?? null);
        @endphp

        @if ($isBatalSuratMasuk)
        <div class="sipadi-batal-card-alert">
            <div class="d-flex align-items-center mb-1">
                <i class="fas fa-ban fa-2x mr-3 text-danger"></i>
                <div>
                    <div class="batal-title">
                        STATUS DOKUMEN: TELAH DIBATALKAN
                    </div>
                    <div class="batal-subtitle">Dokumen surat ini telah dibatalkan secara resmi dan segala ketentuan/instruksi di dalamnya dinyatakan tidak berlaku.</div>
                </div>
            </div>
            <div class="batal-divider"></div>
            <div class="row">
                @if ($pembatalNama)
                <div class="col-md-7 mb-1">
                    <span class="batal-meta-label">Dibatalkan oleh:</span> 
                    <span class="batal-meta-value">{{ $pembatalNama }}</span>
                </div>
                @endif
                @if ($dibatalkanPada)
                <div class="col-md-5 mb-1">
                    <span class="batal-meta-label">Tanggal pembatalan:</span> 
                    <span class="batal-meta-value">{{ $dibatalkanPada }}</span>
                </div>
                @endif
                @if ($alasanBatal)
                <div class="col-md-12 mt-1">
                    <span class="batal-meta-label">Alasan Pembatalan:</span> 
                    <span class="batal-meta-value font-italic">{{ $alasanBatal }}</span>
                </div>
                @endif
            </div>
        </div>
        @endif

        <div class="card shadow-sm surat-masuk-detail-card">

            {{-- ===== HEADER (sama untuk kedua layout) ===== --}}
            <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                <div class="surat-masuk-detail-header-left font-weight-bold">
                    <i class="fas fa-envelope-open-text mr-2" aria-hidden="true"></i>
                    <span>
                        Detail Surat Masuk
                        <small class="surat-masuk-detail-source-label">
                            ({{ $documentPresentation['source_label'] ?? 'Surat Masuk' }})
                        </small>
                    </span>
                </div>
                <div class="surat-masuk-detail-header-actions">
                    @if ($isSuratTugas && $st)
                        <a href="{{ route('kotakproses.surattugas.cetak', $st->id_surat_tugas) }}"
                            class="btn btn-success btn-sm mr-2" target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-print mr-1"></i> Cetak
                        </a>
                    @elseif ($isInternal && $sk)
                        <a href="{{ route('kotakproses.suratkeluar.cetak', $sk->id_surat_keluar) }}"
                            class="btn btn-success btn-sm mr-2" target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-print mr-1"></i> Cetak
                        </a>
                    @endif

                    @if (($canCreateDisposisiSurat ?? false)
                        && !($isSekretarisPendampingView ?? false)
                        && ! $statusDisposisiAda)
                    <a href="{{ route('surat.disposisi.masuk.create', [
                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                    'workflow_context' => 'surat_masuk',
                    'return_url' => url()->full(),
                    ]) }}"
                        class="btn btn-warning btn-sm">
                        <i class="fas fa-share-square mr-1"></i> Buat Disposisi Masuk
                    </a>
                    @elseif ($statusDisposisiAda)
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal"
                        data-target="#modalHistoryDisposisi">
                        <i class="fas fa-list mr-1"></i> Riwayat Disposisi
                    </button>
                    @endif
                </div>
            </div>

            {{-- ================================================================ --}}
            {{-- LAYOUT A: Surat Masuk dari Surat Keluar → 3 tab                 --}}
            {{-- ================================================================ --}}
            @if ($isSuratTugas && $st)
            <div class="card-body surat-masuk-detail-body">
                <ul class="nav nav-tabs suratmasuk-detail-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#smtab-surattugas-info">Informasi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#smtab-surattugas-isi">Isi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#smtab-surattugas-catatan">Catatan Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratmasuk-detail-tab-content">
                    <div class="tab-pane fade show active" id="smtab-surattugas-info">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Informasi Surat</div>
                            <div class="card-body p-0">
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Surat</div>
                                    <div class="col-md-9">{{ $st->nomor_surat ?: ($suratMasuk->nomor_surat ?: '-') }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat</div>
                                    <div class="col-md-9">{{ $st->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat Masuk</div>
                                    <div class="col-md-9">{{ $tanggalSuratMasuk }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Dari</div>
                                    <div class="col-md-9">{{ $documentFields['dari'] ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Perihal</div>
                                    <div class="col-md-9">{{ $st->perihal ?: ($suratMasuk->perihal ?: '-') }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Personil yang Ditugaskan</div>
                                    <div class="col-md-9">
                                        <ol class="surat-masuk-numbered-list">
                                            @forelse ($st->personil->sortBy('id') as $personil)
                                                <li>{{ $personil->assignment?->displayJabatanLabel() ?? $personil->karyawan?->nama_karyawan ?? '-' }}</li>
                                            @empty
                                                <li>-</li>
                                            @endforelse
                                        </ol>
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Mulai</div>
                                    <div class="col-md-9">{{ $st->tanggal_mulai?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Selesai</div>
                                    <div class="col-md-9">{{ $st->tanggal_selesai?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tempat Tugas</div>
                                    <div class="col-md-9">{{ $st->tempat_tugas ?: '-' }}</div>
                                </div>
                                @if (filled($st->lokasi_surat))
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Lokasi Surat</div>
                                    <div class="col-md-9">{{ $st->lokasi_surat }}</div>
                                </div>
                                @endif
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Sifat Surat</div>
                                    <div class="col-md-9">{{ $st->sifat_surat ?: '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($tembusanSuratItems->isNotEmpty())
                                            @if ($tembusanSuratItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($tembusanSuratItems as $tembusanSuratItem)
                                                    <li>{{ $tembusanSuratItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $tembusanSuratItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Pemeriksa</div>
                                    <div class="col-md-9">
                                        @if ($suratTugasPemeriksaItems->isNotEmpty())
                                            @if ($suratTugasPemeriksaItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($suratTugasPemeriksaItems as $pemeriksaItem)
                                                    <li>{{ $pemeriksaItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $suratTugasPemeriksaItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Penandatangan</div>
                                    <div class="col-md-9">{{ $suratTugasPenandatangan }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Status Surat</div>
                                    <div class="col-md-9"><span class="badge {{ $statusSuratBadgeClass }}">{{ $statusSuratLabel }}</span></div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Jumlah Lampiran</div>
                                    <div class="col-md-9">{{ $st->lampiran ?: ($suratMasuk->lampiran ?: '-') }}</div>
                                </div>
                                <div class="row surat-masuk-info-row px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Status Disposisi</div>
                                    <div class="col-md-9">
                                        <span class="badge {{ $statusDisposisiAda ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusDisposisiAda ? 'Sudah Disposisi & Ditindak Lanjut' : 'Belum Disposisi/Tindak Lanjut' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="smtab-surattugas-isi">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Isi Surat</div>
                            <div class="card-body">
                                @include('components.surat.paged-isi-surat', [
                                    'isiSurat' => $st->isi_surat,
                                ])

                                <div class="mt-4">
                                    <div class="border rounded p-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="font-weight-bold">Jumlah File</span>
                                            <div class="d-flex align-items-center">
                                                @if ($suratTugasLampiranFiles->count() > 3)
                                                    <a href="{{ route('kotakproses.surattugas.lampiran.zip', $st->id_surat_tugas) }}"
                                                        class="btn btn-success btn-sm">
                                                        <i class="fas fa-file-archive mr-1"></i> Download ZIP
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($suratTugasLampiranFiles->isNotEmpty())
                                            <ol class="surat-masuk-lampiran-list mb-0">
                                                @foreach ($suratTugasLampiranFiles as $lampiran)
                                                    <li>
                                                        <a href="{{ $lampiran['url'] }}" target="_blank" rel="noopener noreferrer"
                                                            class="surat-masuk-lampiran-link">
                                                            <i class="fas fa-file-alt surat-masuk-lampiran-icon" aria-hidden="true"></i>
                                                            <span>{{ $lampiran['label'] }}</span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @else
                                            <span class="text-muted">Belum ada file lampiran.</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="smtab-surattugas-catatan">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Catatan Surat</div>
                            <div class="card-body">
                                <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @elseif ($isInternal && $sk)
            <div class="card-body surat-masuk-detail-body">

                <ul class="nav nav-tabs suratmasuk-detail-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#smtab-info">Informasi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#smtab-isi">Isi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#smtab-catatan">Catatan Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratmasuk-detail-tab-content">

                    {{-- TAB 1: Informasi Surat --}}
                    <div class="tab-pane fade show active" id="smtab-info">
                        <div class="card suratmasuk-tab-card surat-detail-info-card">
                            <div class="suratmasuk-tab-card-header">Informasi Surat</div>
                            <div class="card-body p-0">
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Agenda</div>
                                    <div class="col-md-9">{{ $nomorAgenda !== '' ? $nomorAgenda : '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Surat</div>
                                    <div class="col-md-9">{{ $suratMasuk->nomor_surat ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat</div>
                                    <div class="col-md-9">{{ $suratMasuk->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat Masuk</div>
                                    <div class="col-md-9">{{ $tanggalSuratMasuk }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Dari</div>
                                    <div class="col-md-9">{{ $documentFields['dari'] ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Perihal</div>
                                    <div class="col-md-9">{{ $suratMasuk->perihal ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Kepada</div>
                                    <div class="col-md-9">
                                        @if ($tujuanSuratItems->isNotEmpty())
                                            @if ($tujuanSuratItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($tujuanSuratItems as $tujuanSuratItem)
                                                    <li>{{ $tujuanSuratItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $tujuanSuratItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                @if ($isSuratKeluarExternal)
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Alamat Tujuan Surat</div>
                                    <div class="col-md-9">{{ $documentFields['alamat_tujuan'] ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nama Tempat/Gedung Tujuan Surat</div>
                                    <div class="col-md-9">{{ $documentFields['nama_tempat_tujuan'] ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Kota Tujuan Surat</div>
                                    <div class="col-md-9">{{ $documentFields['kota_tujuan'] ?? '-' }}</div>
                                </div>
                                @endif
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($tembusanSuratItems->isNotEmpty())
                                            @if ($tembusanSuratItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($tembusanSuratItems as $tembusanSuratItem)
                                                    <li>{{ $tembusanSuratItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $tembusanSuratItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Sifat Surat</div>
                                    <div class="col-md-9">{{ $suratMasuk->sifat_surat ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Penandatangan Surat</div>
                                    <div class="col-md-9">
                                        <div>{{ $penandatanganSuratDisplay }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card suratmasuk-tab-card surat-masuk-status-card">
                            <div class="suratmasuk-tab-card-header">
                                <i class="fas fa-tasks mr-2" aria-hidden="true"></i>
                                Status
                            </div>
                            <div class="card-body p-0">
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-status-label">
                                        <span>Disposisi</span>
                                    </div>
                                    <div class="col-md-9">
                                        <span class="badge {{ $statusDisposisiAda ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusDisposisiAda ? 'Sudah Disposisi & Ditindak Lanjut' : 'Belum Disposisi/Tindak Lanjut' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-status-label">
                                        <span>Pemeriksaan</span>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="surat-masuk-review-status">
                                            <i class="fas fa-check-circle" aria-hidden="true"></i>
                                            <span>Surat telah melalui proses pemeriksaan</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: Isi Surat --}}
                    <div class="tab-pane fade" id="smtab-isi">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Isi Surat</div>
                            <div class="card-body">
                                @include('components.surat.paged-isi-surat', [
                                    'isiSurat' => $sk->isi_surat,
                                ])

                                @include('components.surat.lampiran-surat', [
                                    'lampiranItems' => $suratKeluarLampiranItems,
                                    'lampiranJumlah' => $lampiranText !== '' ? $lampiranText : ($sk->lampiran ?? null),
                                    'lampiranZipUrl' => route('surat.masuk.lampiran.zip', $suratMasuk->id_surat_masuk),
                                ])
                            </div>
                        </div>
                    </div>

                    {{-- TAB 3: Catatan Surat --}}
                    <div class="tab-pane fade" id="smtab-catatan">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Catatan Surat</div>
                            <div class="card-body">
                                @php
                                    $catatanPenerima = collect($sk->catatan ?? [])
                                        ->filter(static fn ($catatan) => method_exists($catatan, 'isVisibleForPenerima') && $catatan->isVisibleForPenerima())
                                        ->values();
                                @endphp

                                @forelse ($catatanPenerima as $catatan)
                                    <div class="alert alert-light border mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <b>{{ $catatan->jabatan_snapshot ?? $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                            <span class="badge badge-secondary">Catatan</span>
                                        </div>
                                        <small class="text-muted d-block">{{ $catatan->created_at?->format('d M Y H:i') }}</small>
                                        <div class="mt-2">{!! nl2br(e($catatan->catatan)) !!}</div>
                                    </div>
                                @empty
                                    <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                </div>{{-- end tab-content --}}
            </div>{{-- end card-body --}}

            {{-- ================================================================ --}}
            {{-- LAYOUT B: Surat Masuk External → satu tab Informasi Surat --}}
            {{-- ================================================================ --}}
            @else
            <div class="card-body surat-masuk-detail-body">
                <ul class="nav nav-tabs suratmasuk-detail-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#smtab-external-info">Informasi Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratmasuk-detail-tab-content">
                    <div class="tab-pane fade show active" id="smtab-external-info">
                        <div class="card suratmasuk-tab-card">
                            <div class="suratmasuk-tab-card-header">Informasi Surat</div>
                            <div class="card-body p-0">
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Agenda</div>
                                    <div class="col-md-9">{{ $nomorAgenda !== '' ? $nomorAgenda : '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Surat</div>
                                    <div class="col-md-9">{{ $suratMasuk->nomor_surat ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat Masuk</div>
                                    <div class="col-md-9">{{ $tanggalSuratMasuk }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Tertera Dalam Surat</div>
                                    <div class="col-md-9">{{ $tanggalTerteraDalamSuratLabel }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Dari</div>
                                    <div class="col-md-9">{{ $documentFields['dari'] ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Perihal</div>
                                    <div class="col-md-9">{{ $suratMasuk->perihal ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Kepada</div>
                                    <div class="col-md-9">
                                        @if ($tujuanSuratItems->isNotEmpty())
                                            @if ($tujuanSuratItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($tujuanSuratItems as $tujuanSuratItem)
                                                    <li>{{ $tujuanSuratItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $tujuanSuratItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($tembusanSuratItems->isNotEmpty())
                                            @if ($tembusanSuratItems->count() > 1)
                                            <ol class="surat-masuk-numbered-list mb-0 pl-3">
                                                @foreach ($tembusanSuratItems as $tembusanSuratItem)
                                                    <li>{{ $tembusanSuratItem }}</li>
                                                @endforeach
                                            </ol>
                                            @else
                                            <span>{{ $tembusanSuratItems->first() }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Sekretaris</div>
                                    <div class="col-md-9">{{ $sekretarisSuratDisplay }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Sifat Surat</div>
                                    <div class="col-md-9">{{ $suratMasuk->sifat_surat ?? '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Status Surat</div>
                                    <div class="col-md-9">
                                        <span class="badge {{ $statusSuratBadgeClass }}">{{ $statusSuratLabel }}</span>
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Jumlah Lampiran</div>
                                    <div class="col-md-9">{{ $lampiranText !== '' ? $lampiranText : '-' }}</div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">File Lampiran</div>
                                    <div class="col-md-9">
                                        @if ($lampiranFiles->isEmpty())
                                        -
                                        @else
                                        <ol class="surat-masuk-lampiran-list">
                                            @foreach ($lampiranFiles as $lampiran)
                                            @php
                                            $fileLabel = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                                            @endphp
                                            <li>
                                                @if ($lampiran->path_file)
                                                <a href="{{ route('surat.masuk.lampiran.preview', [$suratMasuk->id_surat_masuk, $lampiran->id]) }}"
                                                    target="_blank" rel="noopener noreferrer" class="surat-masuk-lampiran-link">
                                                    <i class="fas fa-file-alt surat-masuk-lampiran-icon" aria-hidden="true"></i>
                                                    <span>{{ $fileLabel }}</span>
                                                </a>
                                                @else
                                                {{ $fileLabel }}
                                                @endif
                                            </li>
                                            @endforeach
                                        </ol>
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-masuk-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-masuk-label">Status Disposisi</div>
                                    <div class="col-md-9">
                                        <span class="badge {{ $statusDisposisiAda ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusDisposisiAda ? 'Sudah Disposisi & Ditindak Lanjut' : 'Belum Disposisi/Tindak Lanjut' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>{{-- end card-body external --}}
            @endif

            {{-- FOOTER (sama untuk kedua layout) --}}
            <div class="card-footer surat-masuk-detail-footer">
                <a href="{{ $isKotakProsesSuratMasukStatus ?? false ? route('kotakproses.suratmasuk.status') : route('surat.masuk') }}"
                    class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

        </div>
    </div>
@if ($statusDisposisiAda)
    @include('surat.disposisi.modals.modal-history-disposisi', [
        'historyDetails' => $historyDetails,
        'detail' => $historyDetails->first(),
        'isDisposisiKeluarView' => true,
    ])
@endif
</section>
@endsection

@push('scripts')
<script>
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-preview-select]');
        if (!trigger) {
            return;
        }

        const root = trigger.closest('[data-preview-root]');
        if (!root) {
            return;
        }

        root.querySelectorAll('[data-preview-select]').forEach((item) => item.classList.remove('active'));
        trigger.classList.add('active');

        const previewable = trigger.dataset.previewable === '1';
        const previewUrl = trigger.dataset.previewUrl || '';
        const downloadUrl = trigger.dataset.downloadUrl || '';
        const label = trigger.dataset.previewLabel || 'Lampiran';

        const labelNode = root.querySelector('[data-preview-label]');
        const helpNode = root.querySelector('[data-preview-help]');
        const openNode = root.querySelector('[data-preview-open]');
        const downloadNode = root.querySelector('[data-preview-download]');
        const messageNode = root.querySelector('[data-preview-message]');
        const frameNode = root.querySelector('[data-preview-frame]');

        if (labelNode) {
            labelNode.textContent = label;
        }

        if (helpNode) {
            helpNode.textContent = previewable
                ? 'Preview menggunakan file lampiran existing Surat Masuk.'
                : 'Preview tidak tersedia untuk lampiran ini. Gunakan tombol Buka atau Download.';
        }

        if (openNode) {
            openNode.href = previewUrl || '#';
            openNode.classList.toggle('d-none', previewUrl === '');
        }

        if (downloadNode) {
            downloadNode.href = downloadUrl || '#';
            downloadNode.classList.toggle('d-none', downloadUrl === '');
        }

        if (messageNode) {
            messageNode.classList.toggle('d-none', previewable);
        }

        if (frameNode) {
            frameNode.classList.toggle('d-none', !previewable);
            frameNode.src = previewable && previewUrl ? previewUrl : 'about:blank';
        }
    });
</script>
@endpush
