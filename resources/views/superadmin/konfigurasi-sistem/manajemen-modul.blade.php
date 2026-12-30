@extends('layouts.app')

@section('title', 'Manajemen Modul & Periode - SIPADI')

@push('styles')
    <style>
        .module-lifecycle-card {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }

        .module-lifecycle-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        /* Override global .table-responsive > table { min-width: 900px } di layouts/app.blade.php */
        .module-lifecycle-table-wrap > table.module-table {
            min-width: 0 !important;
            width: 100%;
            table-layout: fixed;
            margin-bottom: 0;
        }

        .module-table th {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            background-color: #f8fafc;
            border-top: 0;
            border-bottom: 1.5px solid #e2e8f0;
            padding: 0.75rem 0.75rem;
            white-space: nowrap;
        }

        .module-table td {
            vertical-align: middle !important;
            padding: 0.85rem 0.75rem;
            font-size: 0.84rem;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .module-desc {
            font-size: 0.76rem;
            color: #64748b;
            line-height: 1.35;
            margin-top: 2px;
        }

        .module-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 0.74rem;
            font-weight: 700;
            line-height: 1.25;
            white-space: normal;
            max-width: 100%;
        }

        .module-status-pill > i {
            flex-shrink: 0;
        }

        .module-table select.form-control-sm,
        .module-table input[type="date"].form-control-sm {
            min-width: 0;
            width: 100%;
        }

        .module-history-table th,
        .module-history-table td {
            padding: 0.65rem 0.9rem;
            vertical-align: middle;
            font-size: 0.83rem;
        }

        .module-status-pill--active {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .module-status-pill--transition {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .module-status-pill--readonly {
            background: #e0f2fe;
            color: #075985;
            border: 1px solid #7dd3fc;
        }

        .module-status-pill--inactive {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .info-guide-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #047857;
            border-radius: 6px;
            padding: 10px 14px;
            font-size: 0.82rem;
            color: #1e293b;
        }

        .page-title-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #dcfce7;
            color: #047857;
            font-size: 0.95rem;
        }

        @media (max-width: 1199.98px) {
            .module-lifecycle-table-wrap > table.module-table {
                table-layout: auto;
                min-width: 820px !important;
            }
        }
    </style>
@endpush

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark d-flex align-items-center" style="font-size: 1.35rem; gap: 10px;">
                        <span class="page-title-icon"><i class="fas fa-sliders-h"></i></span>
                        <span>Manajemen Modul &amp; Periode Berlaku</span>
                    </h1>
                </div>
                <div class="col-md-5">
                    <ol class="breadcrumb float-md-right mb-0 bg-transparent p-0" style="font-size: 0.82rem;">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.konfigurasi-sistem.index') }}">Konfigurasi Sistem</a></li>
                        <li class="breadcrumb-item active">Manajemen Modul</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i><strong>Periksa kembali input Anda:</strong>
                    <ul class="mb-0 mt-1 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="info-guide-box mb-3">
                <div class="font-weight-bold text-dark mb-1">
                    <i class="fas fa-shield-alt text-success mr-1"></i> Panduan Siklus Berlaku &amp; Proteksi Anti-Tembak URL
                </div>
                <ul class="mb-0 pl-3">
                    <li><strong>Tanggal Mulai / Berakhir boleh dikosongkan</strong> jika modul berlaku aktif terus tanpa batas waktu.</li>
                    <li>Jika <strong>Tanggal Berakhir terlewati</strong>, modul otomatis masuk <strong>Mode Hanya-Lihat (Read-Only)</strong>: hanya bisa <em>melihat dokumen, cetak/unduh PDF, &amp; scan QR</em>; form buat baru serta aksi ubah data dikunci otomatis di level URL.</li>
                </ul>
            </div>

            <form action="{{ route('superadmin.manajemen-modul.update') }}" method="POST">
                @csrf
                <div class="card module-lifecycle-card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap py-2">
                        <h3 class="card-title font-weight-bold mb-0" style="font-size: 0.95rem;">
                            <i class="fas fa-layer-group text-primary mr-1"></i> Daftar Modul Persuratan &amp; Pengaturan Periode
                        </h3>
                        @if (! empty($settings['updated_at']))
                            <small class="text-muted">
                                Diperbarui oleh <strong>{{ $settings['updated_by'] ?? 'Super Admin' }}</strong>
                                ({{ \Illuminate\Support\Carbon::parse($settings['updated_at'])->format('d-m-Y H:i') }} WIB)
                            </small>
                        @endif
                    </div>

                    <div class="card-body p-0">
                        <div class="module-lifecycle-table-wrap">
                            <table class="table table-hover module-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 23%;">Modul</th>
                                        <th style="width: 19%;">Status Efektif</th>
                                        <th style="width: 24%;">Mode Konfigurasi</th>
                                        <th style="width: 12%;">Mulai Berlaku</th>
                                        <th style="width: 12%;">Berakhir Pada</th>
                                        <th style="width: 10%; text-align: center;">Sidebar Baca</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($moduleRows as $key => $row)
                                        @php
                                            $cfg = $row['config'];
                                            $eff = $row['effective_mode'];
                                            $pillClass = match ($eff) {
                                                'active' => 'module-status-pill--active',
                                                'transition' => 'module-status-pill--transition',
                                                'readonly' => 'module-status-pill--readonly',
                                                default => 'module-status-pill--inactive',
                                            };
                                            $selectedMode = old("modules.{$key}.mode", $cfg['mode'] ?? 'active');
                                            $startVal = old("modules.{$key}.start_date", $cfg['start_date'] ?? '');
                                            $endVal = old("modules.{$key}.end_date", $cfg['end_date'] ?? '');
                                            $showReadonlySidebar = (bool) old(
                                                "modules.{$key}.show_in_sidebar_when_readonly",
                                                $cfg['show_in_sidebar_when_readonly'] ?? true
                                            );
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold text-dark">
                                                    <i class="{{ $row['icon'] }} text-secondary mr-1"></i> {{ $row['label'] }}
                                                </div>
                                                <div class="module-desc">{{ $row['description'] }}</div>
                                            </td>
                                            <td>
                                                <span class="module-status-pill {{ $pillClass }}">
                                                    <i class="fas fa-circle" style="font-size: 0.45rem;"></i>
                                                    {{ $row['effective_label'] }}
                                                </span>
                                            </td>
                                            <td>
                                                <select name="modules[{{ $key }}][mode]" class="form-control form-control-sm">
                                                    @foreach ($modeLabels as $modeKey => $modeText)
                                                        <option value="{{ $modeKey }}" @selected($selectedMode === $modeKey)>
                                                            {{ $modeText }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input
                                                    type="date"
                                                    name="modules[{{ $key }}][start_date]"
                                                    value="{{ $startVal }}"
                                                    class="form-control form-control-sm"
                                                    title="Kosong = langsung aktif"
                                                >
                                            </td>
                                            <td>
                                                <input
                                                    type="date"
                                                    name="modules[{{ $key }}][end_date]"
                                                    value="{{ $endVal }}"
                                                    class="form-control form-control-sm"
                                                    title="Kosong = tanpa batas waktu"
                                                >
                                            </td>
                                            <td class="text-center">
                                                <input type="hidden" name="modules[{{ $key }}][show_in_sidebar_when_readonly]" value="0">
                                                <div class="custom-control custom-switch d-inline-block" title="Tetap tampilkan menu di sidebar saat status Hanya-Lihat">
                                                    <input
                                                        type="checkbox"
                                                        class="custom-control-input"
                                                        id="switchReadonly_{{ $key }}"
                                                        name="modules[{{ $key }}][show_in_sidebar_when_readonly]"
                                                        value="1"
                                                        @checked($showReadonlySidebar)
                                                    >
                                                    <label class="custom-control-label" for="switchReadonly_{{ $key }}"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer bg-white py-3">
                        <div class="row align-items-end">
                            <div class="col-md-8 mb-2 mb-md-0">
                                <label for="notes" class="small font-weight-bold text-muted mb-1">
                                    Catatan Perubahan Kebijakan (Opsional, tercatat di Riwayat &amp; Log Aktivitas)
                                </label>
                                <input
                                    type="text"
                                    id="notes"
                                    name="notes"
                                    maxlength="500"
                                    value="{{ old('notes') }}"
                                    class="form-control form-control-sm"
                                    placeholder="Contoh: Penjadwalan masa transisi Memorandum ke Nota Dinas..."
                                >
                            </div>
                            <div class="col-md-4 text-md-right">
                                <button type="submit" class="btn btn-success btn-sm font-weight-bold px-4 py-2">
                                    <i class="fas fa-save mr-1"></i> Simpan Konfigurasi
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            @if (! empty($settings['history']))
                <div class="card module-lifecycle-card mt-3">
                    <div class="card-header bg-white py-2">
                        <h3 class="card-title font-weight-bold mb-0" style="font-size: 0.92rem;">
                            <i class="fas fa-history text-secondary mr-1"></i> Riwayat Perubahan Konfigurasi Modul
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="module-lifecycle-table-wrap">
                            <table class="table table-sm table-striped module-history-table mb-0" style="min-width: 0 !important; width: 100%;">
                                <thead>
                                    <tr>
                                        <th style="width: 210px;">Waktu Perubahan</th>
                                        <th style="width: 200px;">Diubah Oleh</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (array_slice($settings['history'], 0, 10) as $hist)
                                        <tr>
                                            <td>{{ $hist['updated_at_formatted'] ?? ($hist['updated_at'] ?? '-') }}</td>
                                            <td><strong>{{ $hist['updated_by'] ?? '-' }}</strong></td>
                                            <td>{{ $hist['notes'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </section>
@endsection
