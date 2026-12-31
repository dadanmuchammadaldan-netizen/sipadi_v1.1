@extends('layouts.app')

@php
$isEdit = isset($surat);
$surat = $surat ?? null;
$kuotaSuratKeluar = (int) ($kuotaSuratKeluar ?? 0);
$isSuratBackdate = $isEdit && (bool) ($surat?->is_backdate ?? false);
$punyaKuotaSuratKeluar = $kuotaSuratKeluar > 0 || $isSuratBackdate;
$hasOldInput = session()->hasOldInput();
$tanggalOtomatisOld = old('tanggal_otomatis', $isSuratBackdate ? 'tidak' : ($punyaKuotaSuratKeluar ? '' : 'ya'));
$allEmployeeShsValue = 'ALL_EMPLOYEE_SHS';
$allEmployeeShsLabel = 'Seluruh Pegawai PT Sang Hyang Seri';
$penandatanganKaryawanList = collect($penandatanganKaryawanList ?? $karyawan ?? [])->values();
$assignmentLabel = static function ($row): string {
    $jabatan = trim((string) ($row->jabatan?->nama_jabatan ?? '-'));
    $nama = trim((string) ($row->karyawan?->nama_karyawan ?? '-'));

    if ($row instanceof \App\Models\JabatanAssignment) {
        $jabatan = $row->displayJabatanLabel();
    }

    return trim($jabatan . ' - ' . $nama);
};
$assignmentSearch = static function ($row) use ($assignmentLabel): string {
    return trim($assignmentLabel($row) . ' ' . ($row->karyawan?->nik ?? ''));
};
$kodeNaskahList = is_iterable($kodeNaskah) ? $kodeNaskah : ($kodeNaskah ? [$kodeNaskah] : []);
$kodeNaskahLabelMap = [
'SE' => 'SE - Edaran',
'SKL' => 'SKL - Suratdinas/Surat keluar',
];
$isFinalSurat = $surat && in_array($surat->status_surat, ['selesai', 'final'], true);
$canonicalRecipients = $surat
    ? \App\Models\DocumentRecipient::query()
        ->where('document_type', 'surat_keluar')
        ->where('document_id', (int) $surat->id_surat_keluar)
        ->orderBy('sequence')
        ->get()
    : collect();
$canonicalActors = $surat
    ? \App\Models\DocumentActor::query()
        ->where('document_type', 'surat_keluar')
        ->where('document_id', (int) $surat->id_surat_keluar)
        ->orderBy('actor_sequence')
        ->get()
    : collect();
$selectedTembusanIds = collect(
old(
    'tembusan_ids',
    $canonicalRecipients
        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
        ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
        ->pluck('assignment_id')
        ->all()
),
)
->map(fn($id) => (int) $id)
->filter(fn($id) => $id > 0)
->unique()
->values()
->all();
$selectedPemeriksaIds = old(
    'pemeriksa_ids_ordered',
    old(
        'pemeriksa_ids',
        $canonicalActors
            ->where('actor_role', \App\Models\DocumentActor::ROLE_REVIEWER)
            ->pluck('assignment_id')
            ->all()
    )
);

if (empty($selectedPemeriksaIds) && filled(old('pemeriksa_id', $surat?->pemeriksa_id ?? null))) {
$selectedPemeriksaIds = [old('pemeriksa_id', $surat?->pemeriksa_id ?? null)];
}

if (!is_array($selectedPemeriksaIds)) {
$selectedPemeriksaIds = [$selectedPemeriksaIds];
}

$selectedPemeriksaIds = collect($selectedPemeriksaIds)
->map(fn($id) => (int) $id)
->filter(fn($id) => $id > 0)
->unique()
->values()
->all();

$selectedPemeriksaIndexMap = array_flip($selectedPemeriksaIds);
$selectedPemeriksaIds = collect($selectedPemeriksaIds)
    ->sort(function (int $leftId, int $rightId) use ($karyawan, $selectedPemeriksaIndexMap): int {
        $leftKaryawan = collect($karyawan ?? [])->firstWhere('id', $leftId);
        $rightKaryawan = collect($karyawan ?? [])->firstWhere('id', $rightId);

        $leftKey = \App\Support\JabatanOrder::sortKey(
            $leftKaryawan?->jabatan?->nama_jabatan,
            $leftKaryawan?->karyawan?->nama_karyawan
        );
        $rightKey = \App\Support\JabatanOrder::sortKey(
            $rightKaryawan?->jabatan?->nama_jabatan,
            $rightKaryawan?->karyawan?->nama_karyawan
        );

        $comparison = $rightKey <=> $leftKey;

        if ($comparison !== 0) {
            return $comparison;
        }

        return ($selectedPemeriksaIndexMap[$leftId] ?? 0) <=> ($selectedPemeriksaIndexMap[$rightId] ?? 0);
    })
    ->values()
    ->all();

$normalizeNamaTujuan = static function (?string $value): string {
    $value = trim((string) $value);

    if ($value === '') {
        return '';
    }

    return preg_replace('/\s+/u', ' ', mb_strtolower($value)) ?? '';
};

$karyawanByNama = collect($karyawan ?? [])
    ->groupBy(static function ($row) use ($normalizeNamaTujuan): string {
        return $normalizeNamaTujuan($row->karyawan?->nama_karyawan ?? '');
    })
    ->filter(static function ($group, string $nama): bool {
        return $nama !== '';
    });

$existingTujuanInternalIds = [];
$existingTujuanInternalVirtualValues = [];
$existingKepadaCustomItems = [];
$candidateKepadaItems = preg_split('/[\r\n,;]+/', (string) ($surat?->tujuan_surat ?? '')) ?: [];

foreach ($candidateKepadaItems as $candidateKepadaItem) {
    $namaTujuan = trim((string) $candidateKepadaItem);

    if ($namaTujuan === '') {
        continue;
    }

    if ($normalizeNamaTujuan($namaTujuan) === $normalizeNamaTujuan($allEmployeeShsLabel)) {
        $existingTujuanInternalVirtualValues[] = $allEmployeeShsValue;
        continue;
    }

    $matchedKaryawan = $karyawanByNama->get($normalizeNamaTujuan($namaTujuan));

    if ($matchedKaryawan !== null && $matchedKaryawan->count() === 1) {
        $existingTujuanInternalIds[] = (int) $matchedKaryawan->first()->id;
        continue;
    }

    $existingKepadaCustomItems[] = $namaTujuan;
}

if ($canonicalRecipients->isNotEmpty()) {
    $existingTujuanInternalIds = $canonicalRecipients
        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
        ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
        ->pluck('assignment_id')
        ->map(static fn ($id) => (int) $id)
        ->filter()
        ->values()
        ->all();
}

$selectedKepadaDefaults = array_merge($existingTujuanInternalVirtualValues, $existingTujuanInternalIds);

$selectedKepadaValues = collect(old('kepada', $selectedKepadaDefaults))
    ->map(function ($value) use ($allEmployeeShsValue) {
        if ((string) $value === $allEmployeeShsValue) {
            return $allEmployeeShsValue;
        }

        $id = (int) $value;

        return $id > 0 ? (string) $id : null;
    })
    ->filter()
    ->unique()
    ->values()
    ->all();

$oldKepadaRaw = collect(old('kepada', []))->map(fn($v) => trim((string) $v))->filter();
$oldKepadaCustom = $oldKepadaRaw
    ->reject(fn($v) => (string) $v === $allEmployeeShsValue || (ctype_digit($v) && ! str_starts_with($v, 'custom:')))
    ->map(fn($v) => str_starts_with($v, 'custom:') ? trim(substr($v, 7)) : trim($v))
    ->filter()
    ->all();

$kepadaCustomItems = collect(array_merge(
    $oldKepadaCustom,
    preg_split('/[\r\n,;]+/', (string) old('kepada_custom', implode("\n", $existingKepadaCustomItems))) ?: []
))
    ->map(fn($item) => trim((string) $item))
    ->filter()
    ->unique()
    ->values()
    ->all();

$kepadaCustomValue = implode("\n", $kepadaCustomItems);

$initialFormatSurat = old('format_surat', $surat?->format_surat ?? '');

$buildSuratKeluarPersonSearch = static function ($row): string {
    return trim(implode(' ', array_filter([
        $row->jabatan->nama_jabatan ?? null,
        $row->karyawan?->nama_karyawan ?? null,
        $row->assignmentType?->display_name ?? null,
    ])));
};

if (in_array($initialFormatSurat, ['Surat kepada External', 'Surat kepada Eksternal'], true)) {
$initialFormatSurat = 'external';
} elseif (in_array($initialFormatSurat, ['Surat kepada Internal'], true)) {
$initialFormatSurat = 'internal';
}

$oldTembusanEksternal = old('tembusan_eksternal');
$oldTembusanInternalCustom = old('tembusan_internal_custom');
$oldTembusanRaw = collect(old('tembusan_ids', []))->map(fn($v) => trim((string) $v))->filter();
$oldTembusanCustom = $oldTembusanRaw
    ->reject(fn($v) => ctype_digit($v) && ! str_starts_with($v, 'custom:'))
    ->map(fn($v) => str_starts_with($v, 'custom:') ? trim(substr($v, 7)) : trim($v))
    ->filter()
    ->all();

$tembusanManualDefaults = $canonicalRecipients
    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
    ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_MANUAL)
    ->pluck('manual_label')
    ->all();
$tembusanCustomSources = $oldTembusanEksternal !== null || $oldTembusanInternalCustom !== null || ! empty($oldTembusanCustom)
    ? array_filter([$oldTembusanEksternal, $oldTembusanInternalCustom, ...$oldTembusanCustom], static fn($v) => $v !== null && $v !== '')
    : [
        $surat?->tembusan_eksternal,
        $surat?->tembusan_internal,
        ...$tembusanManualDefaults,
    ];

$tembusanInternalCustomItems = collect($tembusanCustomSources)
    ->flatMap(fn($value) => preg_split('/[\r\n,;]+/', (string) $value) ?: [])
    ->map(fn($item) => trim((string) $item))
    ->filter()
    ->unique()
    ->values()
    ->all();

$tembusanInternalCustomValue = implode("\n", $tembusanInternalCustomItems);

$showSuratKeluarForm = $isEdit || ! $punyaKuotaSuratKeluar || filled($tanggalOtomatisOld);
@endphp

@section('title', $isEdit ? 'SIPADI SHS - Ubah Surat Keluar' : 'SIPADI SHS - Rekam Surat Keluar')

@push('styles')
<style>
    label.required::after,
    b.required::after {
        content: " *";
        color: #dc3545;
        font-weight: bold;
    }

    .tox-tinymce {
        width: 100% !important;
    }

    select + .select2-container,
    .form-group .select2-container {
        width: 100% !important;
        max-width: 100% !important;
        display: block;
    }

    .select2-dropdown {
        box-sizing: border-box !important;
    }

    .suratkeluar-rekam-select2-dropdown {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
    }

    .select2-container--default .select2-results__option {
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        line-height: 1.4 !important;
    }

    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
        min-height: 38px !important;
        padding: 4px 10px !important;
    }

    select.suratkeluar-select2-single-inline + .select2-container--default .select2-selection--multiple .select2-search__field {
        margin-top: 2px !important;
        line-height: 24px !important;
        height: 26px !important;
    }
        border: 1px solid #ced4da !important;
        border-radius: 4px;
        min-height: 38px;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple {
        padding: 6px 10px !important;
        max-width: 100%;
        overflow: hidden;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #0056a6;
        border: 1px solid #0056a6 !important;
        color: #ffffff;
        padding: 6px 12px 6px 28px;
        margin: 0;
        min-height: 36px;
        line-height: 1.4;
        display: inline-flex;
        align-items: center;
        border-radius: 4px;
        position: relative;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        overflow-wrap: anywhere;
        white-space: normal;
        box-sizing: border-box;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #ffffff !important;
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        line-height: 1;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #d9ecff !important;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search--inline {
        display: block !important;
        flex: 1 1 100% !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 100% !important;
        margin: 12px 0 4px 0 !important;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search--inline:first-child {
        margin: 0 !important;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search__field {
        margin: 0 !important;
        padding: 6px 12px !important;
        min-height: 36px;
        height: 36px;
        line-height: 24px;
        font-size: 14px !important;
        font-family: inherit !important;
        box-sizing: border-box;
        min-width: 100% !important;
        width: 100% !important;
        max-width: 100% !important;
        border: 1px dashed #cbd5e1 !important;
        border-radius: 4px;
        background-color: #f8fafc;
        transition: all 0.2s ease;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search--inline:first-child .select2-search__field {
        border: none !important;
        background: transparent !important;
        padding: 2px 4px !important;
        min-height: 30px;
        height: 30px;
    }

    select.suratkeluar-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search__field:focus {
        border-color: #80bdff !important;
        background-color: #ffffff;
        outline: none !important;
    }

    .select2-container--default .select2-search--dropdown {
        padding: 8px 12px;
    }

    .select2-container--default .select2-search--dropdown .select2-search__field {
        height: 38px;
        padding: 6px 12px;
        line-height: 24px;
        font-size: 14px;
        font-family: inherit;
        box-sizing: border-box;
    }

    .form-group.row {
        margin-bottom: 1.5rem;
        align-items: flex-start;
    }

    .callout {
        border-left: 4px solid #ffc107;
        padding: 15px;
        background: #fff9e6;
    }

    .lampiran-file-picker {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .lampiran-file-list {
        margin: 0.5rem 0 0;
        padding-left: 1.25rem;
        list-style: decimal;
        color: #495057;
    }

    .lampiran-file-list li {
        margin-bottom: 0.35rem;
        word-break: break-word;
    }

    .lampiran-file-meta {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-left: 0.35rem;
        color: #6c757d;
        font-size: 0.85rem;
    }

    .lampiran-file-icon {
        color: #0d6efd;
    }

    .lampiran-file-input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
    }

    .lampiran-file-button {
        margin-bottom: 0;
    }

    .lampiran-file-names {
        display: block;
        flex-basis: 100%;
        min-width: 0;
        flex: 1 1 100%;
        font-size: 0.9rem;
        line-height: 1.45;
        color: #6c757d;
        word-break: break-word;
    }

    .lampiran-file-item {
        display: flex;
        align-items: flex-start;
        gap: 0.35rem;
        margin-bottom: 0.25rem;
    }

    .lampiran-file-remove {
        border: 0;
        background: transparent;
        color: #dc3545;
        padding: 0;
        margin-left: 0.35rem;
        line-height: 1;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .lampiran-file-remove:hover,
    .lampiran-file-remove:focus {
        color: #b02a37;
        outline: none;
    }

    .lampiran-file-total {
        margin-top: 0.6rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: #495057;
    }

    .lampiran-file-name-link {
        display: inline;
        color: #0d6efd;
        font-weight: 500;
        text-decoration: none;
    }

    .lampiran-file-name-link:hover,
    .lampiran-file-name-link:focus {
        color: #0a58ca;
        text-decoration: underline;
    }

    .suratkeluar-format-section {
        display: none;
    }

    .suratkeluar-format-section.is-visible {
        display: block;
    }

    .suratkeluar-readonly-field {
        background-color: #e9ecef !important;
        cursor: not-allowed;
    }

    .nomor-surat-backdate-group {
        display: flex;
        align-items: stretch;
        flex-wrap: nowrap;
        margin-bottom: 0.25rem;
    }

    .nomor-surat-backdate-wrapper {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .nomor-surat-backdate-group .nomor-urut-bracket {
        flex: 0 0 auto;
    }

    .nomor-surat-backdate-group .nomor-urut-manual {
        flex: 0 0 100px;
        width: 100px;
        min-width: 100px;
        max-width: 100px;
        flex-shrink: 0;
        text-align: center;
        padding-left: 0.35rem;
        padding-right: 0.35rem;
    }

    .nomor-surat-backdate-group .nomor-surat-suffix {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.95rem;
        margin-left: 0.5rem;
        padding-left: 0.75rem;
    }

    .nomor-surat-backdate-help {
        display: block;
        margin-top: 0.25rem;
    }

    @media (max-width: 767.98px) {
        .nomor-surat-backdate-group {
            flex-wrap: wrap;
        }

        .nomor-surat-backdate-group .nomor-surat-suffix-wrapper {
            flex: 1 0 100%;
            width: 100%;
            margin-top: 0.25rem;
        }

        .nomor-surat-backdate-group .nomor-surat-suffix {
            white-space: normal;
            text-overflow: clip;
            overflow: hidden;
            word-break: break-word;
            line-height: 1.35;
            margin-left: 0;
            padding-left: 0.75rem;
        }

    }
</style>
@endpush


@section('content')

<section class="content-header">
    <div class="container-fluid">

        <div class="row mb-2">

            <div class="col-sm-6">
                <b>{{ $isEdit ? 'Ubah Surat Keluar' : 'Rekam Surat Keluar' }}</b>
            </div>

            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">Home</a>
                    </li>
                    <li class="breadcrumb-item active">
                        Surat Keluar
                    </li>
                </ol>
            </div>

        </div>
    </div>
</section>


<section class="content">
    <div class="container-fluid">

        @if ($punyaKuotaSuratKeluar && ! $isEdit)
        <div class="card mb-3 shadow-sm">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Pilihan Tanggal Surat Keluar</h3>
            </div>
            <div class="card-body">
                <div class="form-group mb-0">
                    <b class="d-block mb-2">Gunakan Tanggal Otomatis Sistem?</b>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="tanggal_otomatis" id="tgl_auto_ya" value="ya"
                            {{ $tanggalOtomatisOld === 'ya' ? 'checked' : '' }}>
                        <label class="form-check-label" for="tgl_auto_ya">Ya</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="tanggal_otomatis" id="tgl_auto_tidak"
                            value="tidak" {{ $tanggalOtomatisOld === 'tidak' ? 'checked' : '' }}>
                        <label class="form-check-label" for="tgl_auto_tidak">Tidak</label>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light text-right">
                <a href="{{ route('rekam.suratkeluar.create') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </div>
        @endif

        <div id="suratKeluarFormWrapper" @if(! $isEdit && $punyaKuotaSuratKeluar && ! old('tanggal_otomatis')) style="display:none;"
            @endif>
            <div class="card" id="suratKeluarFormCard">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Formulir Rekam Surat Keluar</h3>
                </div>
                <div class="card-body">

                    <form id="suratKeluarForm" method="POST"
                        action="{{ $isEdit ? route('kotakproses.suratkeluar.update', $surat?->id_surat_keluar) : route('rekam.suratkeluar.store') }}"
                        enctype="multipart/form-data" novalidate>

                        @csrf

                        <div id="suratKeluarTanggalState" data-is-edit="{{ $isEdit ? '1' : '0' }}"
                            data-punya-kuota="{{ $punyaKuotaSuratKeluar ? '1' : '0' }}"
                            data-has-old-input="{{ $hasOldInput ? '1' : '0' }}"
                            data-tanggal-otomatis-old="{{ filled($tanggalOtomatisOld) ? e($tanggalOtomatisOld) : '' }}"
                            data-tanggal-hari-ini="{{ now()->toDateString() }}"
                            data-initial-format-surat="{{ $initialFormatSurat }}" class="d-none"></div>

                        <input type="hidden" name="tanggal_otomatis" id="tanggal_otomatis"
                            value="{{ old('tanggal_otomatis', $isSuratBackdate ? 'tidak' : ($punyaKuotaSuratKeluar ? '' : 'ya')) }}">

                        @if ($isEdit)
                        @method('PUT')
                        @endif

                        @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Ada data yang perlu diperbaiki.</strong>
                            @if ($errors->count() > 0)
                            <ul class="mb-0 mt-2 pl-3">
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            @endif
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        @endif

                        <div id="surat_client_validation_alert" class="alert alert-danger alert-dismissible fade d-none" role="alert">
                            <strong>Ada data yang perlu diperbaiki.</strong>
                            <ul id="surat_client_validation_list" class="mb-0 mt-2 pl-3"></ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>


                        <ul class="nav nav-tabs mb-3">

                            <li class="nav-item">
                                <a href="#info1" class="nav-link active" data-toggle="tab">
                                    Informasi Surat
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="#isi1" class="nav-link" data-toggle="tab">
                                    Isi Surat
                                </a>
                            </li>

                        </ul>


                        <div class="tab-content">

                            <div class="tab-pane fade show active" id="info1">


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Nomor Surat
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" id="nomor_surat_preview_display" class="form-control bg-light"
                                            data-existing-nomor="{{ $surat?->nomor_surat ?? '' }}"
                                            value="{{ $surat?->nomor_surat ?? ($isEdit ? '' : 'DRAFT') }}" readonly>
                                        <small class="form-text text-muted d-block mt-1">
                                            Nomor surat resmi diterbitkan saat finalisasi.
                                        </small>
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Perihal
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="perihal" class="form-control"
                                            value="{{ old('perihal', $surat?->perihal ?? '') }}" required>
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 font-weight-bold">
                                        Lampiran
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="lampiran" class="form-control"
                                            value="{{ old('lampiran', $surat?->lampiran ?? '') }}">
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <b class="col-lg-4 required">Tanggal Surat</b>
                                    <div class="col-lg-8">
                                        <input type="date" name="tanggal_surat" id="tanggal_surat" class="form-control"
                                            value="{{ old('tanggal_surat', ($isEdit && $surat?->tanggal_surat) ? $surat->tanggal_surat->toDateString() : ($punyaKuotaSuratKeluar ? now()->toDateString() : ($surat?->tanggal_surat?->toDateString() ?? now()->toDateString()))) }}"
                                            @if(! $isSuratBackdate && (! $punyaKuotaSuratKeluar || $tanggalOtomatisOld !== 'tidak')) readonly
                                            @endif>
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Lokasi
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="lokasi" class="form-control"
                                            value="{{ old('lokasi', $surat?->lokasi ?? '') }}">
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <b class="col-lg-4 required">Jenis Naskah</b>
                                    <div class="col-lg-8">

                                        <select id="sk_kodenaskah_id" class="form-control select2 suratkeluar-select2-single-inline" multiple required
                                            data-placeholder="Cari jenis naskah..." data-sync-target="#sk_kodenaskah_id_hidden">
                                            @foreach ($kodeNaskahList as $naskah)
                                            @php
                                            $label =
                                            $kodeNaskahLabelMap[$naskah->kode_naskah] ??
                                            $naskah->kode_naskah . ' - ' . $naskah->nama_kodenaskah;
                                            @endphp
                                            <option value="{{ $naskah->id_kodenaskah }}" data-kode-naskah="{{ $naskah->kode_naskah }}" @selected(old('kodenaskah_id',
                                                $surat?->kodenaskah_id ?? '') == $naskah->id_kodenaskah)>
                                                {{ $label }}
                                            </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="kodenaskah_id" id="sk_kodenaskah_id_hidden" value="{{ old('kodenaskah_id', $surat?->kodenaskah_id ?? '') }}">

                                        <div id="pemeriksa_ids_ordered_container" class="d-none">
                                            @foreach ($selectedPemeriksaIds as $orderedId)
                                            <input type="hidden" name="pemeriksa_ids_ordered[]" value="{{ $orderedId }}">
                                            @endforeach
                                        </div>

                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Kode Klasifikasi Arsip
                                    </label>
                                    <div class="col-lg-8">

                                        <select id="sk_kodearsip_id" class="form-control select2 suratkeluar-select2-single-inline" multiple required
                                            data-placeholder="Cari kode arsip..." data-sync-target="#sk_kodearsip_id_hidden">

                                            @foreach ($kodeArsip as $arsip)
                                            <option value="{{ $arsip->id_kodearsip }}" data-kode-arsip="{{ $arsip->kode_arsip }}" @selected(old('kodearsip_id',
                                                $surat?->kodearsip_id ?? '') == $arsip->id_kodearsip)>

                                                {{ $arsip->kode_arsip }} -
                                                {{ $arsip->nama_kodearsip_display }}

                                            </option>
                                            @endforeach

                                        </select>
                                        <input type="hidden" name="kodearsip_id" id="sk_kodearsip_id_hidden" value="{{ old('kodearsip_id', $surat?->kodearsip_id ?? '') }}">

                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Sifat Surat
                                    </label>
                                    <div class="col-lg-8">

                                        <select name="sifat_surat" class="form-control select2" required
                                            data-placeholder="Cari sifat surat...">

                                            <option value="">-- Pilih --</option>

                                            <option value="Umum" @selected(old('sifat_surat', $surat?->sifat_surat ??
                                                '') === 'Umum')>
                                                Umum
                                            </option>

                                            <option value="Rahasia" @selected(old('sifat_surat', $surat?->sifat_surat ??
                                                '') === 'Rahasia')>
                                                Rahasia
                                            </option>

                                        </select>

                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Format Surat
                                    </label>
                                    <div class="col-lg-8">

                                        <select name="format_surat" class="form-control select2" required
                                            data-placeholder="Cari format surat...">

                                            <option value="">-- Pilih --</option>
                                            <option value="external" @selected(in_array(old('format_surat', $surat?->
                                                format_surat ?? ''), ['external', 'Surat kepada External', 'Surat kepada
                                                Eksternal'], true))>
                                                Surat kepada Eksternal
                                            </option>
                                            <option value="internal" @selected(in_array(old('format_surat', $surat?->
                                                format_surat ?? ''), ['internal', 'Surat kepada Internal'], true))>
                                                Surat kepada Internal
                                            </option>

                                        </select>

                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label id="label_kepada" class="col-lg-4 col-form-label required">
                                        Kepada (Internal/Custom)
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="kepada[]"
                                            class="form-control select2 suratkeluar-select2-multiple suratkeluar-select2-person-search suratkeluar-select2-hybrid" multiple
                                            data-placeholder="Pilih assignment atau ketik custom..."
                                            data-target-input="#kepada_custom_value">
                                            <option value="{{ $allEmployeeShsValue }}"
                                                data-search="{{ Str::lower($allEmployeeShsLabel) }}"
                                                @selected(in_array($allEmployeeShsValue, $selectedKepadaValues, true))>
                                                {{ $allEmployeeShsLabel }}
                                            </option>
                                            @foreach ($karyawan as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $assignmentSearch($row) }}"
                                                @selected(in_array((string) $row->id, $selectedKepadaValues, true))>
                                                {{ $assignmentLabel($row) }}
                                            </option>
                                            @endforeach
                                            @foreach ($kepadaCustomItems as $kepadaCustomItem)
                                            <option value="{{ 'custom:' . $kepadaCustomItem }}" selected>{{ $kepadaCustomItem }}</option>
                                            @endforeach
                                        </select>
                                        <textarea id="kepada_custom_value" name="kepada_custom" class="d-none" hidden>{{ $kepadaCustomValue }}</textarea>

                                        @error('kepada')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                        @error('kepada_custom')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="suratkeluar-format-section" data-format-section="external">
                                    <div class="form-group row">
                                        <label class="col-lg-4 col-form-label">
                                            Alamat Tujuan Surat
                                        </label>
                                        <div class="col-lg-8">
                                            <textarea name="alamat_tujuan" class="form-control"
                                                rows="2">{{ preg_replace("/(\r?\n)[ \t]*(\r?\n)+/", "$1", trim((string) old('alamat_tujuan', $surat?->alamat_tujuan ?? ''))) }}</textarea>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-lg-4 col-form-label">
                                            Nama Tempat / Gedung Tujuan
                                        </label>
                                        <div class="col-lg-8">
                                            <textarea name="nama_tempat_tujuan" class="form-control"
                                                rows="2">{{ preg_replace("/(\r?\n)[ \t]*(\r?\n)+/", "$1", trim((string) old('nama_tempat_tujuan', $surat?->nama_tempat_tujuan ?? ''))) }}</textarea>
                                        </div>
                                    </div>


                                    <div class="form-group row">
                                        <label class="col-lg-4 col-form-label">
                                            Kota Tujuan Surat
                                        </label>
                                        <div class="col-lg-8">
                                            <textarea name="kota_tujuan" class="form-control"
                                                rows="2">{{ preg_replace("/(\r?\n)[ \t]*(\r?\n)+/", "$1", trim((string) old('kota_tujuan', $surat?->kota_tujuan ?? ''))) }}</textarea>
                                        </div>
                                    </div>


                                </div>


                                <div class="suratkeluar-format-section" data-format-section="internal">
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Tembusan (Internal/Custom)
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="tembusan_ids[]"
                                            class="form-control select2 suratkeluar-select2-multiple suratkeluar-select2-person-search suratkeluar-select2-hybrid" multiple
                                            data-placeholder="Pilih assignment atau ketik custom..."
                                            data-target-input="#tembusan_internal_custom_value">
                                            @foreach (($tembusanKaryawanList ?? collect()) as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $assignmentSearch($row) }}"
                                                @selected(in_array((int) $row->id, $selectedTembusanIds, true))>
                                                {{ $assignmentLabel($row) }}
                                            </option>
                                            @endforeach
                                            @foreach ($tembusanInternalCustomItems as $tembusanInternalCustomItem)
                                            <option value="{{ 'custom:' . $tembusanInternalCustomItem }}" selected>{{ $tembusanInternalCustomItem }}</option>
                                            @endforeach
                                        </select>
                                        <textarea id="tembusan_internal_custom_value" name="tembusan_internal_custom" class="d-none" hidden>{{ $tembusanInternalCustomValue }}</textarea>

                                    </div>
                                </div>
                                <hr>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Pemeriksa
                                    </label>

                                    <div class="col-lg-8">

                                        <select name="pemeriksa_ids[]"
                                            class="form-control select2 suratkeluar-select2-multiple suratkeluar-select2-person-search" multiple required
                                            data-placeholder="Pilih satu atau lebih pemeriksa">

                                            @foreach ($karyawan as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $assignmentSearch($row) }}"
                                                data-sort-rank="{{ \App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[0] }}"
                                                data-sort-jabatan="{{ strtolower(trim((string) (\App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[1] ?? ''))) }}"
                                                data-sort-nama="{{ strtolower(trim((string) (\App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[2] ?? ''))) }}"
                                                @selected(in_array((string) $row->id, array_map('strval', $selectedPemeriksaIds), true))>

                                                {{ $assignmentLabel($row) }}

                                            </option>
                                            @endforeach

                                        </select>

                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Penandatangan
                                    </label>

                                    <div class="col-lg-8">

                                        <select id="sk_penandatangan_id" class="form-control select2 suratkeluar-select2-person-search suratkeluar-select2-single-inline" multiple required
                                            data-placeholder="Pilih penandatangan..." data-sync-target="#sk_penandatangan_id_hidden">

                                            @foreach ($penandatanganKaryawanList as $row)
                                            <option value="{{ $row->id }}"
                                                data-kode-jabatan="{{ $row->jabatan?->kodeJabatan->first()?->kode_jabatan ?? '' }}"
                                                data-search="{{ $assignmentSearch($row) }}"
                                                @selected(old(
                                                    'penandatangan_id',
                                                    $canonicalActors
                                                        ->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
                                                        ->first()?->assignment_id
                                                ) ==
                                                $row->id)>

                                                {{ $assignmentLabel($row) }}

                                            </option>
                                            @endforeach

                                        </select>
                                        <input type="hidden" name="penandatangan_id" id="sk_penandatangan_id_hidden" value="{{ old('penandatangan_id', $canonicalActors->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)->first()?->assignment_id ?? '') }}">

                                    </div>
                                </div>


                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Kode Jabatan Penandatangan
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="kode_jabatan_penandatangan" class="form-control suratkeluar-readonly-field"
                                            readonly
                                            value="{{ old('kode_jabatan_penandatangan', $surat?->kode_jabatan_penandatangan ?? '') }}">
                                    </div>
                                </div>


                                <!-- <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Penandatangan Lain
                                    </label>

                                    <div class="col-lg-8">

                                        <select name="penandatangan_lain_id" class="form-control select2"
                                            data-placeholder="Cari karyawan...">

                                            <option value="">-- Pilih --</option>

                                            @foreach ($penandatanganKaryawanList as $row)
                                            <option value="{{ $row->id }}">

                                                {{ $assignmentLabel($row) }}

                                            </option>
                                            @endforeach

                                        </select>

                                    </div>
                                </div> -->

                            </div>


                            <div class="tab-pane fade" id="isi1">

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Isi Surat
                                    </label>

                                    <div class="col-lg-12">
                                        <textarea id="editor_new1" name="isi_surat"
                                            class="form-control @error('isi_surat') is-invalid @enderror">{{ old('isi_surat', $surat?->isi_surat ?? '') }}</textarea>
                                        @error('isi_surat')
                                        <div class="invalid-feedback d-block">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>

                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label">
                                        Lampiran
                                    </label>
                                    <div class="col-lg-8">
                                        <div class="lampiran-file-picker">
                                            <input type="file" name="lampiran_file[]" id="lampiran_file_input"
                                                class="form-control-file lampiran-file-input" multiple
                                                accept="{{ \App\Support\SuratKeluarLampiranUpload::acceptAttribute() }}">
                                            <label for="lampiran_file_input"
                                                class="btn btn-outline-secondary btn-sm lampiran-file-button mb-0">
                                                Choose Files
                                            </label>
                                            <div id="lampiran_file_preview" class="lampiran-file-names">Belum ada file
                                                dipilih</div>
                                            <div id="lampiran_file_total" class="lampiran-file-total d-none"></div>
                                        </div>
                                        <small class="form-text text-muted">
                                            {{ \App\Support\SuratKeluarLampiranUpload::allowedFormatsText() }}
                                        </small>
                                        <small class="form-text text-muted">
                                            Maksimal {{ \App\Support\SuratKeluarLampiranUpload::maxPerFileText() }} per file. Total maksimal {{ \App\Support\SuratKeluarLampiranUpload::totalMaxText() }}.
                                        </small>
                                    </div>
                                </div>

                                @if ($isFinalSurat)
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Upload Surat Keluar (scan surat yang sudah di tandatangan)
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="file" name="surat_final_file" class="form-control-file">
                                        <small class="form-text text-muted">
                                            PDF, JPG, JPEG, PNG (maks. 10MB)
                                        </small>
                                    </div>
                                </div>
                                @endif

                            </div>

                        </div>

                        <div class="callout callout-warning mt-4">

                            <h5>
                                <i class="fas fa-info-circle"></i>
                                Catatan
                            </h5>

                            <ul>
                                <li>
                                    Field bertanda <b class="text-danger">*</b> wajib diisi
                                </li>
                            </ul>

                            <div class="mb-2">
                                <span class="badge badge-info">DRAFT</span>
                                Surat disimpan sementara dan masih bisa diedit
                            </div>

                            <div>
                                <span class="badge badge-success">KIRIM</span>
                                Surat dikirim untuk proses persetujuan
                            </div>

                        </div>
                        <div class="card-footer text-right">

                            <button type="submit" name="tombolsubmit" value="draft" class="btn btn-info" id="btn_surat_draft">
                                Draft
                            </button>

                            <button type="submit" name="tombolsubmit" value="kirim" class="btn btn-success" id="btn_surat_kirim">
                                Kirim
                            </button>

                        </div>


                    </form>

                </div>
            </div>

        </div>
</section>

@include('rekam.modal.alert-rekam')

@endsection

@push('scripts')
<script src="{{ asset('assets/tinymce_8.3.1/tinymce/tinymce.min.js') }}"></script>

<script>
    $(document).ready(function() {
        const PEMERIKSA_UI_VERSION = '20260618-002';
        const suratKeluarTanggalState = document.getElementById('suratKeluarTanggalState');
        const formKey = 'rekam_surat_keluar_form';
        const isEdit = suratKeluarTanggalState && suratKeluarTanggalState.dataset.isEdit === '1';
        const punyaKuotaSuratKeluar = suratKeluarTanggalState && suratKeluarTanggalState.dataset.punyaKuota === '1';
        const hasOldInput = suratKeluarTanggalState && suratKeluarTanggalState.dataset.hasOldInput === '1';
        const tanggalOtomatisOld = suratKeluarTanggalState ? suratKeluarTanggalState.dataset.tanggalOtomatisOld :
            '';
        const initialFormatSurat = suratKeluarTanggalState ? suratKeluarTanggalState.dataset.initialFormatSurat :
            '';
        const tanggalHariIni = suratKeluarTanggalState ? suratKeluarTanggalState.dataset.tanggalHariIni : '';
        const radioYa = document.getElementById('tgl_auto_ya');
        const radioTidak = document.getElementById('tgl_auto_tidak');
        const tanggalOtomatisHidden = document.getElementById('tanggal_otomatis');
        const suratKeluarFormWrapper = document.getElementById('suratKeluarFormWrapper');
        const nomorSuratPreviewInput = document.getElementById('nomor_surat_preview_display');
        const formatSelect = $('select[name="format_surat"]');
        const kodeNaskahSelect = $('#sk_kodenaskah_id');
        const kodeArsipSelect = $('#sk_kodearsip_id');
        const penandatanganSelect = $('#sk_penandatangan_id');
        const externalSection = $('[data-format-section="external"]');
        const internalSection = $('[data-format-section="internal"]');
        const kodeJabatanPenandatanganInput = $('input[name="kode_jabatan_penandatangan"]');
        const kepadaLabel = document.getElementById('label_kepada');
        const lampiranInput = document.getElementById('lampiran_file_input');
        const lampiranPreview = document.getElementById('lampiran_file_preview');
        const lampiranFileTotal = document.getElementById('lampiran_file_total');
        const suratKeluarForm = document.getElementById('suratKeluarForm');
        const draftButton = document.getElementById('btn_surat_draft');
        const kirimButton = document.getElementById('btn_surat_kirim');
        const clientValidationAlert = document.getElementById('surat_client_validation_alert');
        const clientValidationList = document.getElementById('surat_client_validation_list');
        const maxLampiranSize = 30 * 1024 * 1024;
        const maxLampiranTotalSize = 100 * 1024 * 1024;
        const compactTextareaSelectors = [
            'textarea[name="alamat_tujuan"]',
            'textarea[name="nama_tempat_tujuan"]',
            'textarea[name="kota_tujuan"]'
        ];
        let lampiranPreviewUrls = [];
        let selectedLampiranFiles = [];
        let submitAction = 'draft';
        let isSubmitting = false;

        function compactTextareaValue(value) {
            return (value || '')
                .replace(/\r\n/g, '\n')
                .split('\n')
                .map(function(line) {
                    return line.replace(/\s+/g, ' ').trim();
                })
                .filter(function(line) {
                    return line !== '';
                })
                .join('\n');
        }

        function calculateTotalLampiranSize(files) {
            return files.reduce(function(total, file) {
                return total + (file ? file.size : 0);
            }, 0);
        }

        function formatBytesToMb(bytes) {
            const sizeInMb = bytes / (1024 * 1024);

            if (Number.isInteger(sizeInMb)) {
                return String(sizeInMb);
            }

            return sizeInMb.toFixed(2).replace(/\.?0+$/, '');
        }

        function setSuratLampiranSubmitDisabled(disabled) {
            [draftButton, kirimButton].forEach(function(button) {
                if (button) {
                    button.disabled = disabled;
                }
            });
        }

        function clearClientValidationAlert() {
            if (!clientValidationAlert || !clientValidationList) {
                return;
            }

            clientValidationList.innerHTML = '';
            clientValidationAlert.classList.add('d-none');
            clientValidationAlert.classList.remove('show');
        }

        function showClientValidationAlert(errors, tabId) {
            if (!clientValidationAlert || !clientValidationList || !errors.length) {
                return;
            }

            clientValidationList.innerHTML = '';

            errors.forEach(function(message) {
                const item = document.createElement('li');
                item.textContent = message;
                clientValidationList.appendChild(item);
            });

            clientValidationAlert.classList.remove('d-none');
            clientValidationAlert.classList.add('show');

            if (tabId) {
                $('a[href="#' + tabId + '"]').tab('show');
            }

            clientValidationAlert.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

        function syncLampiranInputFiles(files) {
            if (!lampiranInput || typeof DataTransfer === 'undefined') {
                return;
            }

            const dataTransfer = new DataTransfer();
            files.forEach(function(file) {
                dataTransfer.items.add(file);
            });
            lampiranInput.files = dataTransfer.files;
        }

        function lampiranFileSignature(file) {
            return [
                file ? file.name : '',
                file ? file.size : 0,
                file ? file.lastModified : 0,
                file ? file.type : '',
            ].join('::');
        }

        function mergeLampiranFiles(existingFiles, incomingFiles) {
            const mergedFiles = [];
            const seenSignatures = new Set();

            existingFiles.concat(incomingFiles).forEach(function(file) {
                if (!file) {
                    return;
                }

                const signature = lampiranFileSignature(file);
                if (seenSignatures.has(signature)) {
                    return;
                }

                seenSignatures.add(signature);
                mergedFiles.push(file);
            });

            return mergedFiles;
        }

        function renderLampiranTotal(totalBytes) {
            if (!lampiranFileTotal) {
                return;
            }

            if (typeof totalBytes !== 'number' || totalBytes <= 0) {
                lampiranFileTotal.textContent = '';
                lampiranFileTotal.classList.add('d-none');
                return;
            }

            if (totalBytes > maxLampiranTotalSize) {
                lampiranFileTotal.textContent = '';
                lampiranFileTotal.classList.add('d-none');
                return;
            }

            lampiranFileTotal.textContent = 'Total ukuran lampiran: ' + formatBytesToMb(totalBytes) +
                'MB dari maksimal 100MB';
            lampiranFileTotal.classList.remove('d-none');
        }

        function showLampiranAlert(title, message) {
            const modalEl = document.getElementById('rekamAlertModal');
            const modalTitleEl = document.getElementById('rekamAlertModalTitle');
            const modalMessageEl = document.getElementById('rekamAlertModalMessage');

            if (window.jQuery && modalEl && modalTitleEl && modalMessageEl && typeof window.jQuery(modalEl)
                .modal === 'function') {
                modalTitleEl.textContent = title;
                modalMessageEl.textContent = message;
                window.jQuery(modalEl).modal('show');
                return;
            }

            window.alert(message);
        }

        function showLampiranSizeWarning() {
            showLampiranAlert(
                'Lampiran terlalu besar',
                'Ukuran setiap lampiran maksimal 30MB. File yang dipilih melebihi batas.'
            );
        }

        function showLampiranTotalSizeWarning() {
            showLampiranAlert(
                'Total ukuran lampiran melebihi batas.',
                'Maksimal total lampiran 100MB per submit.'
            );
        }

        function removeLampiranAt(indexToRemove) {
            selectedLampiranFiles = selectedLampiranFiles.filter(function(file, index) {
                return index !== indexToRemove;
            });

            syncLampiranInputFiles(selectedLampiranFiles);
            renderLampiranPreview();
        }

        function bindCompactTextarea(selector) {
            const el = document.querySelector(selector);

            if (!el) {
                return;
            }

            el.value = compactTextareaValue(el.value);
            el.addEventListener('blur', function() {
                el.value = compactTextareaValue(el.value);
            });
        }

        function syncTagSelectToHidden($select) {
            const targetSelector = $select.data('target-input');

            if (!targetSelector) {
                return;
            }

            const hiddenField = document.querySelector(targetSelector);

            if (!hiddenField) {
                return;
            }

            const values = ($select.val() || [])
                .map(function(item) {
                    return String(item || '').replace(/\s+/g, ' ').trim();
                })
                .filter(function(item) {
                    return item !== '';
                });

            hiddenField.value = values.join('\n');
        }

        function parseHybridCustomValue(value) {
            const normalized = String(value || '').replace(/\s+/g, ' ').trim();

            if (!normalized.startsWith('custom:')) {
                return null;
            }

            const customValue = normalized.slice(7).replace(/\s+/g, ' ').trim();

            return customValue === '' ? null : customValue;
        }

        function collectHybridSelectState($select) {
            const values = ($select.val() || []).map(function(item) {
                return String(item || '').trim();
            }).filter(function(item) {
                return item !== '';
            });

            const customValues = [];
            const payloadValues = [];

            values.forEach(function(item) {
                const customValue = parseHybridCustomValue(item);

                if (customValue === null) {
                    if (!payloadValues.includes(item)) {
                        payloadValues.push(item);
                    }
                    return;
                }

                if (!customValues.includes(customValue)) {
                    customValues.push(customValue);
                }
            });

            return {
                customValues: customValues,
                payloadValues: payloadValues
            };
        }

        function syncHybridSelectToHidden($select) {
            const targetSelector = $select.data('target-input');

            if (!targetSelector) {
                return;
            }

            const hiddenField = document.querySelector(targetSelector);

            if (!hiddenField) {
                return;
            }

            const state = collectHybridSelectState($select);
            hiddenField.value = state.customValues.join('\n');
        }

        function prepareHybridSelectForSubmit($select) {
            const state = collectHybridSelectState($select);
            const targetSelector = $select.data('target-input');
            const hiddenField = targetSelector ? document.querySelector(targetSelector) : null;

            $select.val(state.payloadValues).trigger('change.select2');

            if (hiddenField) {
                hiddenField.value = state.customValues.join('\n');
            }
        }

        function clearSelect2SearchTerm($select) {
            window.setTimeout(function() {
                const $container = $select.next('.select2-container');
                $container.find('.select2-search__field').val('').trigger('input');
                $('.select2-container--open .select2-search__field').val('').trigger('input');
            }, 0);
        }

        function normalizeFormat(value) {
            if (value === 'Surat kepada External' || value === 'Surat kepada Eksternal') {
                return 'external';
            }

            if (value === 'Surat kepada Internal') {
                return 'internal';
            }

            return value || 'internal';
        }

        function isBackdateModeActive() {
            return tanggalOtomatisHidden && tanggalOtomatisHidden.value === 'tidak';
        }

        function toRomanMonth(monthNumber) {
            return {
                1: 'I',
                2: 'II',
                3: 'III',
                4: 'IV',
                5: 'V',
                6: 'VI',
                7: 'VII',
                8: 'VIII',
                9: 'IX',
                10: 'X',
                11: 'XI',
                12: 'XII'
            }[monthNumber] || '-';
        }

        function sanitizeNomorUrutInput(value) {
            return String(value || '').replace(/\D+/g, '').slice(0, 3);
        }

        function normalizeNomorUrutFinal(value) {
            const digits = sanitizeNomorUrutInput(value);

            if (digits === '') {
                return '';
            }

            return String(Number(digits));
        }

        function selectedOptionData($select, dataKey) {
            return String($select.find(':selected').data(dataKey) || '').trim();
        }

        function previewSegmentOrPlaceholder(value, placeholder) {
            const segment = String(value || '').trim();

            return segment !== '' ? segment : placeholder;
        }

        function updateBackdateNomorUrutState() {
            if (nomorSuratPreviewInput) {
                nomorSuratPreviewInput.style.display = '';
            }
        }

        function updateNomorSuratPreview() {
            if (!nomorSuratPreviewInput) {
                return;
            }

            const existingNomor = String(nomorSuratPreviewInput.dataset.existingNomor || '').trim();
            nomorSuratPreviewInput.value = existingNomor !== '' ? existingNomor : 'DRAFT';
        }

        function syncExternalRequirement(formatValue) {
            if (kepadaLabel) {
                kepadaLabel.classList.add('required');
            }
        }

        function toggleFormatSections(value) {
            const formatValue = normalizeFormat(value);
            const isExternal = formatValue === 'external';
            const isInternal = formatValue === 'internal';

            externalSection.toggleClass('is-visible', isExternal);
            internalSection.toggleClass('is-visible', isInternal);
            syncExternalRequirement(formatValue);
        }

        function clearLampiranPreviewUrls() {
            lampiranPreviewUrls.forEach(function(url) {
                URL.revokeObjectURL(url);
            });

            lampiranPreviewUrls = [];
        }

        function renderLampiranPreview() {
            if (!lampiranPreview || !lampiranInput) {
                return;
            }

            clearLampiranPreviewUrls();
            lampiranPreview.innerHTML = '';

            const files = selectedLampiranFiles;

            if (files.length === 0) {
                lampiranPreview.textContent = 'Belum ada file dipilih';
                renderLampiranTotal(null);
                setSuratLampiranSubmitDisabled(false);
                return;
            }

            files.forEach(function(file, index) {
                const objectUrl = URL.createObjectURL(file);
                lampiranPreviewUrls.push(objectUrl);

                const item = document.createElement('div');
                item.className = 'lampiran-file-item';

                const indexBadge = document.createElement('strong');
                indexBadge.textContent = (index + 1) + '. ';

                const icon = document.createElement('i');
                icon.className = 'fas fa-file-alt lampiran-file-icon';

                const link = document.createElement('a');
                link.href = objectUrl;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'lampiran-file-name-link';
                link.textContent = file.name;
                link.title = file.name;

                const meta = document.createElement('span');
                meta.className = 'lampiran-file-meta';
                meta.textContent = '(' + Math.ceil(file.size / 1024) + ' KB)';

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'lampiran-file-remove';
                removeButton.setAttribute('aria-label', 'Hapus file ' + file.name);
                removeButton.innerHTML = '<i class="fas fa-trash-alt" aria-hidden="true"></i>';
                removeButton.addEventListener('click', function() {
                    removeLampiranAt(index);
                });

                item.appendChild(indexBadge);
                item.appendChild(icon);
                item.appendChild(document.createTextNode(' '));
                item.appendChild(link);
                item.appendChild(meta);
                item.appendChild(removeButton);
                lampiranPreview.appendChild(item);
            });

            const totalLampiranSize = calculateTotalLampiranSize(files);
            renderLampiranTotal(totalLampiranSize);
            setSuratLampiranSubmitDisabled(totalLampiranSize > maxLampiranTotalSize);
        }

        if (lampiranInput) {
            lampiranInput.addEventListener('change', function(event) {
                const previousFiles = selectedLampiranFiles.slice();
                const incomingFiles = Array.from(event.target.files || []);
                const mergedFiles = mergeLampiranFiles(selectedLampiranFiles, incomingFiles);
                const tooLargeFiles = mergedFiles.filter(function(file) {
                    return file.size > maxLampiranSize;
                });

                if (tooLargeFiles.length) {
                    const validFiles = mergedFiles.filter(function(file) {
                        return file.size <= maxLampiranSize;
                    });

                    selectedLampiranFiles = validFiles;
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview();
                    showLampiranSizeWarning();
                    return;
                }

                selectedLampiranFiles = mergedFiles;
                syncLampiranInputFiles(selectedLampiranFiles);
                renderLampiranPreview();

                if (calculateTotalLampiranSize(selectedLampiranFiles) > maxLampiranTotalSize) {
                    selectedLampiranFiles = previousFiles;
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview();
                    showLampiranTotalSizeWarning();
                }
            });
            selectedLampiranFiles = Array.from(lampiranInput.files || []);
            renderLampiranPreview();
        }

        if (formatSelect.length) {
            toggleFormatSections(formatSelect.val() || initialFormatSurat);
            formatSelect.on('change', function() {
                toggleFormatSections($(this).val());
            });
        } else {
            toggleFormatSections(initialFormatSurat);
        }

        compactTextareaSelectors.forEach(bindCompactTextarea);

        const tanggalInput = document.getElementById('tanggal_surat');

        if (tanggalInput) {
            tanggalInput.addEventListener('focus', function() {
                if (!this.readOnly && this.showPicker) {
                    this.showPicker();
                }
            });

            tanggalInput.addEventListener('click', function() {
                if (!this.readOnly && this.showPicker) {
                    this.showPicker();
                }
            });

            if (!punyaKuotaSuratKeluar) {
                tanggalInput.value = tanggalHariIni;
                tanggalInput.readOnly = true;

                if (tanggalOtomatisHidden) {
                    tanggalOtomatisHidden.value = 'ya';
                }
            }

            tanggalInput.addEventListener('change', updateNomorSuratPreview);
        }

        if (punyaKuotaSuratKeluar && !isEdit && !tanggalOtomatisOld) {
            if (radioYa) {
                radioYa.checked = false;
            }

            if (radioTidak) {
                radioTidak.checked = false;
            }

            if (typeof $.fn.iCheck === 'function') {
                $('#tgl_auto_ya').iCheck('uncheck');
                $('#tgl_auto_tidak').iCheck('uncheck');
            }

            if (tanggalOtomatisHidden) {
                tanggalOtomatisHidden.value = '';
            }
        }

        $('input[name="tanggal_otomatis"]').on('change', function() {
            const selectedTanggalMode = $('input[name="tanggal_otomatis"]:checked').val();

            if (!selectedTanggalMode) {
                return;
            }

            if (tanggalOtomatisHidden) {
                tanggalOtomatisHidden.value = selectedTanggalMode;
            }

            if (suratKeluarFormWrapper) {
                suratKeluarFormWrapper.style.display = 'block';
            }

            const tanggalSuratInput = document.getElementById('tanggal_surat');

            if (!tanggalSuratInput) {
                return;
            }

            if (selectedTanggalMode === 'ya') {
                tanggalSuratInput.value = tanggalHariIni;
                tanggalSuratInput.readOnly = true;
            } else {
                tanggalSuratInput.readOnly = false;
            }

            updateBackdateNomorUrutState();
            updateNomorSuratPreview();
        });

        window.addEventListener('beforeunload', function() {
            clearLampiranPreviewUrls();
        });

        if (!isEdit && !hasOldInput) {
            localStorage.removeItem(formKey);
        }

        const saveFormState = function() {
            if (isEdit) {
                return;
            }

            const data = {};

            $('form').find('input, select, textarea').each(function() {
                const $field = $(this);
                const name = $field.attr('name');

                if (!name || $field.attr('type') === 'file') {
                    return;
                }

                if ($field.is('select')) {
                    data[name] = $field.val();
                } else if ($field.is(':radio') || $field.is(':checkbox')) {
                    if (!Array.isArray(data[name])) {
                        data[name] = [];
                    }
                    if ($field.is(':checked')) {
                        data[name].push($field.val());
                    }
                } else {
                    data[name] = $field.val();
                }
            });

            try {
                localStorage.setItem(formKey, JSON.stringify(data));
            } catch (e) {
                console.error('Gagal menyimpan data draft surat keluar', e);
            }
        };

        $('form').on('change input', 'input, select, textarea', function() {
            clearClientValidationAlert();
            saveFormState();
        });

        $('.select2').each(function() {
            const $select = $(this);
            const isMultiple = $select.prop('multiple') === true;
            const isTagInput = $select.hasClass('suratkeluar-select2-tags');
            const isHybridInput = $select.hasClass('suratkeluar-select2-hybrid');
            const $dropdownParent = $select.closest('.col-lg-8');

            function select2PersonMatcher(params, data) {
                const term = $.trim(params.term || '').toLowerCase();

                if (term === '') {
                    return data;
                }

                if (!data.element) {
                    return null;
                }

                const searchText = String($(data.element).data('search') || data.text || '').toLowerCase();

                return searchText.includes(term) ? data : null;
            }

            const isSingleInline = $select.hasClass('suratkeluar-select2-single-inline');
            $select.select2({
                width: '100%',
                dropdownAutoWidth: false,
                dropdownParent: $dropdownParent.length ? $dropdownParent : $select.closest('form'),
                dropdownCssClass: 'suratkeluar-rekam-select2-dropdown',
                placeholder: $select.data('placeholder') || 'Cari dan pilih...',
                allowClear: !isMultiple,
                maximumSelectionLength: isSingleInline ? 1 : 0,
                closeOnSelect: true,
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                tags: isTagInput || isHybridInput,
                matcher: $select.hasClass('suratkeluar-select2-person-search') ? select2PersonMatcher : undefined,
                tokenSeparators: (isTagInput || isHybridInput) ? ['\n', ';'] : [],
                createTag: (isTagInput || isHybridInput) ? function(params) {
                    const term = String(params.term || '').replace(/\s+/g, ' ').trim();

                    if (term === '') {
                        return null;
                    }

                    return {
                        id: isHybridInput ? 'custom:' + term : term,
                        text: term,
                        newTag: true
                    };
                } : undefined,
                language: {
                    noResults: function() {
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });

            if (isTagInput) {
                $select.on('change select2:select select2:unselect', function() {
                    syncTagSelectToHidden($select);
                });

                syncTagSelectToHidden($select);
            }

            if (isHybridInput) {
                $select.on('change select2:select select2:unselect', function() {
                    syncHybridSelectToHidden($select);
                });

                syncHybridSelectToHidden($select);
            }

            if (isSingleInline) {
                const syncTarget = $select.data('sync-target');
                $select.on('change select2:select select2:unselect', function() {
                    const val = $select.val();
                    if (syncTarget) {
                        $(syncTarget).val(Array.isArray(val) ? (val[0] || '') : (val || ''));
                    }
                });
            }

            $select.on('select2:select', function() {
                clearSelect2SearchTerm($select);

                window.setTimeout(function() {
                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('close');
                    }
                }, 0);
            });
        });

        $(document).on('select2:open', function() {
            const searchField = document.querySelector(
                '.select2-container--open .select2-search__field');
            if (searchField) {
                searchField.focus();
            }
        });

        penandatanganSelect.on('change', function() {
            const kode = $(this).find(':selected').data('kode-jabatan') || '';
            kodeJabatanPenandatanganInput.val(kode);
            updateNomorSuratPreview();
        });

        kodeNaskahSelect.on('change', updateNomorSuratPreview);
        kodeArsipSelect.on('change', updateNomorSuratPreview);
        penandatanganSelect.on('change', updateNomorSuratPreview);

        updateBackdateNomorUrutState();
        updateNomorSuratPreview();

        const $pemeriksaSelect = $('select[name="pemeriksa_ids[]"]');
        const $pemeriksaOrderedContainer = $('#pemeriksa_ids_ordered_container');
        let pemeriksaSelectionOrder = Array.from($pemeriksaOrderedContainer.find('input[name="pemeriksa_ids_ordered[]"]'))
            .map(function(input) {
                return String(input.value);
            })
            .filter(Boolean);
        let isSyncingPemeriksaSelect = false;

        function comparePemeriksaOptionOrder(leftId, rightId) {
            const leftOption = $pemeriksaSelect.find('option[value="' + leftId + '"]')[0];
            const rightOption = $pemeriksaSelect.find('option[value="' + rightId + '"]')[0];

            if (!leftOption || !rightOption) {
                return 0;
            }

            const leftRank = Number(leftOption.dataset.sortRank || 0);
            const rightRank = Number(rightOption.dataset.sortRank || 0);

            if (leftRank !== rightRank) {
                return rightRank - leftRank;
            }

            const leftJabatan = String(leftOption.dataset.sortJabatan || '');
            const rightJabatan = String(rightOption.dataset.sortJabatan || '');

            if (leftJabatan !== rightJabatan) {
                return rightJabatan.localeCompare(leftJabatan);
            }

            const leftNama = String(leftOption.dataset.sortNama || '');
            const rightNama = String(rightOption.dataset.sortNama || '');

            if (leftNama !== rightNama) {
                return rightNama.localeCompare(leftNama);
            }

            return 0;
        }

        function normalizePemeriksaSelectionOrder() {
            pemeriksaSelectionOrder = pemeriksaSelectionOrder
                .map(String)
                .filter(Boolean)
                .filter(function(id, index, items) {
                    return items.indexOf(id) === index;
                })
                .sort(comparePemeriksaOptionOrder);
        }

        function renderPemeriksaOrderedInputs() {
            if (!$pemeriksaOrderedContainer.length) {
                return;
            }

            $pemeriksaOrderedContainer.empty();

            pemeriksaSelectionOrder.forEach(function(id) {
                $('<input>', {
                    type: 'hidden',
                    name: 'pemeriksa_ids_ordered[]',
                    value: id
                }).appendTo($pemeriksaOrderedContainer);
            });
        }

        function applyPemeriksaSelectionOrderToSelect() {
            if (!$pemeriksaSelect.length) {
                return;
            }

            isSyncingPemeriksaSelect = true;
            $pemeriksaSelect.val(null).trigger('change.select2');
            $pemeriksaSelect.val(pemeriksaSelectionOrder).trigger('change.select2');
            isSyncingPemeriksaSelect = false;
            queuePemeriksaChipSync();
        }

        function syncPemeriksaChipOrder() {
            if (!$pemeriksaSelect.length) {
                return;
            }

            const $selectionRendered = $pemeriksaSelect
                .next('.select2-container')
                .find('.select2-selection__rendered');

            if (!$selectionRendered.length) {
                return;
            }

            const optionLabelMap = {};

            $pemeriksaSelect.find('option').each(function() {
                optionLabelMap[String(this.value)] = $.trim($(this).text());
            });

            const chipBuckets = {};

            $selectionRendered.children('.select2-selection__choice').each(function() {
                const chipLabel = $.trim($(this).attr('title') || $(this).text());

                if (!chipBuckets[chipLabel]) {
                    chipBuckets[chipLabel] = [];
                }

                chipBuckets[chipLabel].push(this);
            });

            const $searchNode = $selectionRendered.children('.select2-search--inline').detach();

            pemeriksaSelectionOrder.forEach(function(id) {
                const label = optionLabelMap[String(id)];
                const chipNode = label && chipBuckets[label] ? chipBuckets[label].shift() : null;

                if (chipNode) {
                    $selectionRendered.append(chipNode);
                }
            });

            Object.values(chipBuckets).forEach(function(nodes) {
                nodes.forEach(function(node) {
                    $selectionRendered.append(node);
                });
            });

            if ($searchNode.length) {
                $selectionRendered.append($searchNode);
            }
        }

        function queuePemeriksaChipSync() {
            window.setTimeout(function() {
                syncPemeriksaChipOrder();
            }, 0);
        }

        /**
         * Pemeriksa selected UI sync.
         * Setelah user memilih Pemeriksa, chip dan hidden input diurutkan otomatis.
         * Urutan selected tidak mengikuti urutan klik user.
         */
        function reorderSelectedPemeriksa() {
            normalizePemeriksaSelectionOrder();
            renderPemeriksaOrderedInputs();
            applyPemeriksaSelectionOrderToSelect();
        }

        function syncPemeriksaSelectionOrderFromSelect() {
            if (!$pemeriksaSelect.length) {
                return;
            }

            const currentSelected = ($pemeriksaSelect.val() || []).map(String);

            pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
                return currentSelected.includes(id);
            });

            currentSelected.forEach(function(id) {
                if (!pemeriksaSelectionOrder.includes(id)) {
                    pemeriksaSelectionOrder.push(id);
                }
            });

            reorderSelectedPemeriksa();
        }

        if ($pemeriksaSelect.length) {
            if (!pemeriksaSelectionOrder.length) {
                pemeriksaSelectionOrder = ($pemeriksaSelect.val() || []).map(String);
            }

            reorderSelectedPemeriksa();

            $pemeriksaSelect.on('select2:select', function(event) {
                const selectedId = String(event.params.data.id);

                pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
                    return id !== selectedId;
                });
                pemeriksaSelectionOrder.push(selectedId);
                reorderSelectedPemeriksa();
            });

            $pemeriksaSelect.on('select2:unselect', function(event) {
                const removedId = String(event.params.data.id);

                pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
                    return id !== removedId;
                });
                reorderSelectedPemeriksa();
            });

            $pemeriksaSelect.on('change', function() {
                if (isSyncingPemeriksaSelect) {
                    return;
                }

                syncPemeriksaSelectionOrderFromSelect();
            });
        }

        [draftButton, kirimButton].forEach(function(button) {
            if (!button) {
                return;
            }

            button.dataset.originalHtml = button.innerHTML;

            button.addEventListener('click', function() {
                submitAction = button.value || 'draft';
            });
        });

        $('#suratKeluarForm').on('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }

            tinymce.triggerSave();
            clearClientValidationAlert();

            const infoErrors = [];
            const isiErrors = [];
            const isiSurat = $('#editor_new1').val().trim();
            const tanggalMode = String((tanggalOtomatisHidden && tanggalOtomatisHidden.value) || '').trim();
            const perihal = String($('input[name="perihal"]').val() || '').trim();
            const tanggalSurat = String($('input[name="tanggal_surat"]').val() || '').trim();
            const kodeNaskahId = String(kodeNaskahSelect.val() || '').trim();
            const kodeArsipId = String(kodeArsipSelect.val() || '').trim();
            const sifatSurat = String($('select[name="sifat_surat"]').val() || '').trim();
            const rawFormatSurat = String(formatSelect.val() || '').trim();
            const formatSurat = rawFormatSurat === '' ? '' : normalizeFormat(rawFormatSurat);
            const kepadaState = collectHybridSelectState($('select[name="kepada[]"]'));
            const kepadaAssignments = kepadaState.payloadValues;
            const kepadaCustom = kepadaState.customValues.join('\n').trim();
            const pemeriksaIds = $('select[name="pemeriksa_ids[]"]').val() || [];
            const penandatanganId = String(penandatanganSelect.val() || '').trim();

            if (punyaKuotaSuratKeluar && tanggalMode === '') {
                infoErrors.push('Pilih dulu penggunaan tanggal surat otomatis atau manual.');
            }

            if (perihal === '') {
                infoErrors.push('Perihal wajib diisi.');
            }

            if (tanggalSurat === '') {
                infoErrors.push('Tanggal Surat wajib diisi.');
            }

            if (kodeNaskahId === '') {
                infoErrors.push('Jenis Naskah wajib dipilih.');
            }

            if (kodeArsipId === '') {
                infoErrors.push('Kode Klasifikasi Arsip wajib dipilih.');
            }

            if (sifatSurat === '') {
                infoErrors.push('Sifat Surat wajib dipilih.');
            }

            if (formatSurat === '') {
                infoErrors.push('Format Surat wajib dipilih.');
            } else if (kepadaAssignments.length === 0 && kepadaCustom === '') {
                infoErrors.push('Kepada wajib diisi.');
            }

            if (pemeriksaIds.length === 0) {
                infoErrors.push('Pilih minimal satu pemeriksa.');
            }

            if (penandatanganId === '') {
                infoErrors.push('Penandatangan wajib dipilih.');
            } else if (submitAction === 'kirim' && !selectedPenandatanganHasKodeJabatan()) {
                infoErrors.push('Kode jabatan belum tersedia untuk penandatangan yang dipilih.');
            }

            if (isiSurat === '') {
                isiErrors.push('Isi Surat wajib diisi.');
            }

            if (infoErrors.length || isiErrors.length) {
                isSubmitting = false;
                e.preventDefault();
                showClientValidationAlert(
                    infoErrors.concat(isiErrors),
                    infoErrors.length ? 'info1' : 'isi1'
                );
                return false;
            }

            isSubmitting = true;

            const $form = $(this);
            let $hiddenSubmit = $form.find('input[type="hidden"][name="tombolsubmit"]');
            if ($hiddenSubmit.length === 0) {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'tombolsubmit',
                    value: submitAction
                }).appendTo($form);
            } else {
                $hiddenSubmit.val(submitAction);
            }

            [draftButton, kirimButton].forEach(function(button) {
                if (button) {
                    button.disabled = true;
                    button.classList.add('disabled');
                    button.style.pointerEvents = 'none';
                }
            });

            if (submitAction === 'draft' && draftButton) {
                draftButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
            } else if (submitAction === 'kirim' && kirimButton) {
                kirimButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';
            }

            prepareHybridSelectForSubmit($('select[name="kepada[]"]'));
            prepareHybridSelectForSubmit($('select[name="tembusan_ids[]"]'));

            localStorage.removeItem(formKey);
        });

        window.addEventListener('pageshow', function() {
            isSubmitting = false;
            [draftButton, kirimButton].forEach(function(button) {
                if (button) {
                    button.disabled = false;
                    button.classList.remove('disabled');
                    button.style.pointerEvents = '';
                    if (button.dataset.originalHtml) {
                        button.innerHTML = button.dataset.originalHtml;
                    }
                }
            });
        });

    });
</script>
@include('partials.tinymce-surat-resmi', [
    'tinymceSelector' => '#editor_new1',
    'tinymceDisableDefaultTypography' => true,
    'tinymceLineHeight' => '1.4',
    'tinymcePreserveSuratSpacing' => true,
])
@if ($errors->has('isi_surat'))
<script>
    $(function() {
        $('a[href="#isi1"]').tab('show');
    });
</script>
@endif
@endpush
