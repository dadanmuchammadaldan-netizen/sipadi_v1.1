@extends('layouts.app')

@section('title', 'Konfigurasi Sistem & Versi Rilis - SIPADI')

@push('styles')
    <style>
        .preview-footer-card {
            background-color: #f8fafc;
            border: 1.5px dashed #cbd5e1;
            border-radius: 8px;
            padding: 14px 18px;
            margin-top: 10px;
        }

        .footer-mockup {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.84rem;
            color: #475569;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .history-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #historyTable th,
        #historyTable td {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-sliders-h text-primary mr-2"></i>Konfigurasi Sistem &amp; Versi Rilis
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <a href="{{ route('superadmin.manage') }}" class="btn btn-outline-secondary btn-sm font-weight-bold">
                            <i class="fas fa-arrow-left mr-1"></i> Kelola Data Master
                        </a>
                        <ol class="breadcrumb mb-0 bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Super Admin</a></li>
                            <li class="breadcrumb-item active">Konfigurasi Sistem</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i><strong>Terjadi kesalahan input:</strong>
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

            <div class="row">
                {{-- KOLOM KIRI: FORM PENGATURAN VERSI & FOOTER --}}
                <div class="col-12 col-lg-5 mb-4">
                    <div class="card card-outline card-primary shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3">
                            <h3 class="card-title font-weight-bold text-dark mb-0">
                                <i class="fas fa-edit text-primary mr-1"></i> Pengaturan Versi &amp; Hak Cipta
                            </h3>
                        </div>
                        <form action="{{ route('superadmin.konfigurasi-sistem.update') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div class="callout callout-info mb-3 py-2 px-3" style="font-size: 0.82rem; background: #f0fdf4; border-left-color: #10b981;">
                                    <i class="fas fa-shield-alt text-success mr-1"></i>
                                    <strong>Penyimpanan Non-Database:</strong> Konfigurasi ini disimpan aman ke dalam file terisolasi sistem tanpa memodifikasi skema basis data persuratan.
                                </div>

                                {{-- Input Nomor Versi --}}
                                <div class="form-group mb-3">
                                    <label for="app_version" class="font-weight-bold text-dark small">
                                        Nomor Versi Aplikasi <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-code-branch text-primary"></i></span>
                                        </div>
                                        <input type="text"
                                               name="app_version"
                                               id="app_version"
                                               class="form-control @error('app_version') is-invalid @enderror"
                                               value="{{ old('app_version', $settings['app_version'] ?? 'v1.0.dma') }}"
                                               placeholder="Contoh: v1.0.dma atau v1.1.0"
                                               required>
                                    </div>
                                    <small class="form-text text-muted">
                                        Format disarankan: <code>v1.0.dma</code>, <code>v1.1.0</code>, atau <code>v2.0.0</code>.
                                    </small>
                                </div>

                                {{-- Input Teks Hak Cipta Footer --}}
                                <div class="form-group mb-3">
                                    <label for="copyright_text" class="font-weight-bold text-dark small">
                                        Teks Hak Cipta Footer <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-copyright text-muted"></i></span>
                                        </div>
                                        <input type="text"
                                               name="copyright_text"
                                               id="copyright_text"
                                               class="form-control @error('copyright_text') is-invalid @enderror"
                                               value="{{ old('copyright_text', $settings['copyright_text'] ?? 'All Rights Reserved by IT | SIPADI') }}"
                                               placeholder="All Rights Reserved by IT | SIPADI"
                                               required>
                                    </div>
                                    <small class="form-text text-muted">
                                        Teks yang muncul mendampingi nomor versi pada sisi kanan footer.
                                    </small>
                                </div>

                                {{-- Catatan Rilis / Changelog --}}
                                <div class="form-group mb-3">
                                    <label for="notes" class="font-weight-bold text-dark small">
                                        Catatan Pembaruan Rilis (Changelog)
                                    </label>
                                    <textarea name="notes"
                                              id="notes"
                                              rows="3"
                                              class="form-control @error('notes') is-invalid @enderror"
                                              placeholder="Tuliskan ringkasan fitur baru, perbaikan bug, atau tujuan perubahan versi ini...">{{ old('notes') }}</textarea>
                                    <small class="form-text text-muted">
                                        Catatan ini akan otomatis masuk ke daftar riwayat versi sistem.
                                    </small>
                                </div>

                                {{-- Live Preview Box --}}
                                <div class="preview-footer-card">
                                    <div class="font-weight-bold text-dark small mb-2">
                                        <i class="fas fa-eye text-info mr-1"></i> Simulasi Tampilan Footer (Live Preview):
                                    </div>
                                    <div class="footer-mockup">
                                        <div>
                                            <strong>&copy; {{ date('Y') }} PT. Sang Hyang Seri</strong>
                                        </div>
                                        <div class="font-weight-bold text-primary" id="previewFullFooter">
                                            {{ $footerData['full_footer_text'] }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-light border-top text-right">
                                <button type="submit" class="btn btn-primary font-weight-bold px-4">
                                    <i class="fas fa-save mr-1"></i> Simpan Konfigurasi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- KOLOM KANAN: HISTORI RIWAYAT VERSI --}}
                <div class="col-12 col-lg-7 mb-4">
                    <div class="card card-outline card-success shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                            <h3 class="card-title font-weight-bold text-dark mb-0">
                                <i class="fas fa-history text-success mr-1"></i> Riwayat Rilis &amp; Pembaruan Versi
                            </h3>
                            <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                {{ count($settings['history'] ?? []) }} Catatan
                            </span>
                        </div>
                        <div class="card-body">
                            <table id="historyTable" class="table table-bordered table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th style="width: 105px;">Versi</th>
                                        <th style="width: 140px;">Waktu Pembaruan</th>
                                        <th style="min-width: 180px;">Catatan Rilis / Changelog</th>
                                        <th style="width: 120px;">Diperbarui Oleh</th>
                                        <th style="width: 75px;" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($settings['history'] ?? [] as $item)
                                        <tr>
                                            {{-- 1. Versi --}}
                                            <td>
                                                <span class="badge badge-primary px-2 py-1 font-weight-bold" style="font-size: 0.78rem;">
                                                    <i class="fas fa-code-branch mr-1"></i>{{ $item['version'] }}
                                                </span>
                                            </td>

                                            {{-- 2. Waktu Pembaruan --}}
                                            <td data-order="{{ $item['release_date'] ?? '' }}">
                                                <div class="font-weight-bold text-dark small">
                                                    {{ $item['release_date_formatted'] ?? ($item['release_date'] ?? '-') }}
                                                </div>
                                            </td>

                                            {{-- 3. Catatan Rilis --}}
                                            <td>
                                                <div class="small text-dark" style="line-height: 1.4;">
                                                    {{ $item['notes'] ?? '-' }}
                                                </div>
                                                <small class="text-muted d-block mt-1">
                                                    <em>"{{ $item['copyright_text'] ?? '' }}"</em>
                                                </small>
                                            </td>

                                            {{-- 4. Diperbarui Oleh --}}
                                            <td>
                                                <small class="font-weight-bold text-dark">
                                                    <i class="fas fa-user-circle mr-1 text-secondary"></i>{{ $item['updated_by'] ?? '-' }}
                                                </small>
                                            </td>

                                            {{-- 5. Status --}}
                                            <td class="text-center">
                                                @if (!empty($item['is_active']))
                                                    <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.72rem;">
                                                        Aktif
                                                    </span>
                                                @else
                                                    <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.72rem;">
                                                        Riwayat
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Belum ada riwayat rilis versi tercatat.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            // Live Preview updater saat admin mengetik
            const inputVersion = document.getElementById('app_version');
            const inputCopyright = document.getElementById('copyright_text');
            const previewFullFooter = document.getElementById('previewFullFooter');

            function updatePreview() {
                const ver = inputVersion ? inputVersion.value.trim() : '';
                const copy = inputCopyright ? inputCopyright.value.trim() : '';
                if (previewFullFooter) {
                    previewFullFooter.textContent = ver ? (copy + ' ' + ver) : copy;
                }
            }

            if (inputVersion) inputVersion.addEventListener('input', updatePreview);
            if (inputCopyright) inputCopyright.addEventListener('input', updatePreview);

            // Inisialisasi DataTables Client-Side
            $('#historyTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'history-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[1, 'desc']],
                lengthMenu: [5, 10, 25],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 5,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada riwayat rilis',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush
