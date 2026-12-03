@extends('layouts.app')

@section('title', 'Template Kop Surat')

@php
    $totalTemplate = $history->count();
    $activeTemplateCount = $history->where('status_aktif', true)->count();
    $lastUpdatedTemplate = $history->sortByDesc(fn ($item) => $item->updated_at ?? $item->created_at)->first();
    $lastUpdatedAt = $lastUpdatedTemplate?->updated_at ?? $lastUpdatedTemplate?->created_at;
    $activeHeaderUrl = $activeKop['is_default']
        ? asset($activeKop['header_relative_path'] ?? $activeKop['relative_path'])
        : route('superadmin.kop-surat.preview', ['id' => $activeKop['id'], 'part' => 'header']);
    $activeFooterUrl = $activeKop['is_default']
        ? asset($activeKop['footer_relative_path'] ?? $activeKop['relative_path'])
        : route('superadmin.kop-surat.preview', ['id' => $activeKop['id'], 'part' => 'footer']);
@endphp

@section('content')
    <section class="content kop-page">
        <div class="container-fluid">
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="kop-hero">
                <div>
                    <h1>Template Kop Surat</h1>
                    <p>Kelola template kop surat yang digunakan pada dokumen resmi.</p>
                </div>
                <div class="kop-summary">
                    <div class="kop-summary-card">
                        <span class="kop-summary-icon text-primary"><i class="far fa-file-alt"></i></span>
                        <div>
                            <div class="kop-summary-label">Total Template</div>
                            <div class="kop-summary-value">{{ $totalTemplate }}</div>
                            <div class="kop-summary-unit">Template</div>
                        </div>
                    </div>
                    <div class="kop-summary-card">
                        <span class="kop-summary-icon text-success"><i class="far fa-check-circle"></i></span>
                        <div>
                            <div class="kop-summary-label">Template Aktif</div>
                            <div class="kop-summary-value">{{ $activeTemplateCount }}</div>
                            <div class="kop-summary-unit">Template</div>
                        </div>
                    </div>
                    <div class="kop-summary-card">
                        <span class="kop-summary-icon text-info"><i class="far fa-calendar-alt"></i></span>
                        <div>
                            <div class="kop-summary-label">Terakhir Diperbarui</div>
                            <div class="kop-summary-value kop-summary-date">
                                {{ $lastUpdatedAt ? $lastUpdatedAt->translatedFormat('d F Y') : '-' }}
                            </div>
                            <div class="kop-summary-unit">{{ $lastUpdatedAt ? $lastUpdatedAt->format('H:i') . ' WIB' : '-' }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary kop-new-button" data-toggle="modal" data-target="#modalTemplateKopSurat">
                        <i class="fas fa-plus mr-2"></i> Template Baru
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-5 mb-4">
                    <div class="kop-panel">
                        <div class="kop-panel-header">
                            <div>
                                <h2>Template <span class="kop-pill kop-pill-active">Aktif</span></h2>
                            </div>
                            <div class="kop-panel-actions">
                                <a href="{{ $activeHeaderUrl }}" target="_blank" class="btn btn-light btn-sm">
                                    <i class="far fa-file-pdf mr-1"></i> Header
                                </a>
                                <a href="{{ $activeFooterUrl }}" target="_blank" class="btn btn-light btn-sm">
                                    <i class="far fa-file-pdf mr-1"></i> Footer
                                </a>
                            </div>
                        </div>

                        <div class="kop-active-layout">
                            <div class="kop-paper-meta">
                                <strong>A4</strong>
                                <span>210 x 297 mm</span>
                            </div>
                            <div class="kop-paper-preview">
                                <img src="{{ $activeHeaderUrl }}" alt="Header Kop Surat Aktif" class="kop-paper-header">
                                <div class="kop-paper-body"></div>
                                <img src="{{ $activeFooterUrl }}" alt="Footer Kop Surat Aktif" class="kop-paper-footer">
                            </div>
                        </div>

                        <div class="kop-active-footer">
                            <span class="kop-check"><i class="fas fa-check"></i></span>
                            <div>
                                <strong>{{ $activeKop['label'] }}</strong>
                                <div>Diperbarui: {{ $lastUpdatedAt ? $lastUpdatedAt->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-7 mb-4">
                    <div class="kop-panel h-100">
                        <div class="kop-list-header">
                            <h2>Daftar Template Kop Surat</h2>
                            <div class="kop-list-tools">
                                <div class="kop-search">
                                    <input type="text" id="kopTemplateSearch" class="form-control" placeholder="Cari template...">
                                    <i class="fas fa-search"></i>
                                </div>
                                <select id="kopStatusFilter" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="kop-template-table">
                            <div class="kop-template-head">
                                <div>Template</div>
                                <div>Header</div>
                                <div>Footer</div>
                                <div>Status</div>
                                <div>Aksi</div>
                            </div>

                            @forelse ($history as $kop)
                                @php
                                    $isActive = (bool) $kop->status_aktif;
                                    $statusKey = $isActive ? 'aktif' : 'nonaktif';
                                    $templateSearch = strtolower(trim(implode(' ', [
                                        $kop->nama_template,
                                        $kop->header_original_name,
                                        $kop->footer_original_name,
                                        $statusKey,
                                    ])));
                                @endphp
                                <div class="kop-template-row" data-kop-row data-status="{{ $statusKey }}" data-search="{{ $templateSearch }}">
                                    <div class="kop-template-main">
                                        <div>
                                            <strong>{{ $kop->nama_template ?? '-' }}</strong>
                                            <span>Diperbarui: {{ ($kop->updated_at ?? $kop->created_at)?->format('d/m/Y') ?? '-' }}</span>
                                        </div>
                                    </div>
                                    <div class="kop-file-ok">
                                        <i class="far fa-check-circle"></i>
                                        <span>{{ $kop->header_original_name ?? basename((string) $kop->header_path) }}</span>
                                    </div>
                                    <div class="kop-file-ok">
                                        <i class="far fa-check-circle"></i>
                                        <span>{{ $kop->footer_original_name ?? basename((string) $kop->footer_path) }}</span>
                                    </div>
                                    <div>
                                        <span class="kop-pill {{ $isActive ? 'kop-pill-active' : 'kop-pill-muted' }}">
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <div class="kop-row-action">
                                        @if (! $isActive)
                                            <form action="{{ route('superadmin.kop-surat.activate', $kop->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-light btn-sm" title="Jadikan Aktif">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('superadmin.kop-surat.preview', ['id' => $kop->id, 'part' => 'header']) }}" target="_blank"
                                            class="btn btn-light btn-sm" title="Preview Header">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="kop-empty">Belum ada template kop surat.</div>
                            @endforelse
                        </div>

                        <div class="kop-list-footer">
                            <span>Menampilkan 1 - {{ $totalTemplate }} dari {{ $totalTemplate }} data</span>
                            <span class="kop-page-size">10 / halaman</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="modalTemplateKopSurat" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg kop-template-modal" role="document">
            <form action="{{ route('superadmin.kop-surat.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Template Baru</h5>
                        <p class="modal-subtitle">Buat template kop surat baru untuk digunakan pada dokumen resmi.</p>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nama_template">Nama Template <small class="text-muted">(Opsional)</small></label>
                        <input type="text" name="nama_template" id="nama_template" class="form-control"
                            value="{{ old('nama_template') }}" placeholder="Contoh: Kop Surat SHS Resmi">
                    </div>
                    <div class="form-group">
                        <label for="kop_header">File Header <small class="text-muted">(Opsional jika footer diisi)</small></label>
                        <div class="kop-upload-row">
                            <label class="kop-upload-drop" for="kop_header">
                                <i class="fas fa-upload"></i>
                                <span>Klik atau seret file</span>
                                <small>Format: SVG / PNG • Maks. 5 MB</small>
                            </label>
                            <div class="kop-upload-info" data-file-info="kop_header">
                                <div class="kop-upload-file">
                                    <i class="far fa-file-alt"></i>
                                    <div>
                                        <strong data-file-name>Tetap pakai header aktif</strong>
                                        <span data-file-size>Tidak ada perubahan</span>
                                    </div>
                                    <button type="button" class="btn btn-light btn-sm" data-clear-file="kop_header" title="Hapus file">
                                        <i class="far fa-trash-alt"></i>
                                    </button>
                                </div>
                                <div class="kop-upload-valid is-muted">
                                    <i class="far fa-check-circle"></i>
                                    <span data-file-status>Kosongkan bila ingin tetap pakai header lama</span>
                                </div>
                            </div>
                            <input type="file" name="kop_header" id="kop_header" class="kop-upload-input" accept=".svg,image/svg+xml,.png,image/png,.jpg,.jpeg,image/jpeg">
                        </div>
                        <small class="form-text text-muted">Jika dikosongkan, template baru akan tetap menggunakan file header yang sedang aktif.</small>
                    </div>
                    <div class="form-group">
                        <label for="kop_footer">File Footer <small class="text-muted">(Opsional jika header diisi)</small></label>
                        <div class="kop-upload-row">
                            <label class="kop-upload-drop" for="kop_footer">
                                <i class="fas fa-upload"></i>
                                <span>Klik atau seret file</span>
                                <small>Format: SVG / PNG • Maks. 5 MB</small>
                            </label>
                            <div class="kop-upload-info" data-file-info="kop_footer">
                                <div class="kop-upload-file">
                                    <i class="far fa-file-alt"></i>
                                    <div>
                                        <strong data-file-name>Tetap pakai footer aktif</strong>
                                        <span data-file-size>Tidak ada perubahan</span>
                                    </div>
                                    <button type="button" class="btn btn-light btn-sm" data-clear-file="kop_footer" title="Hapus file">
                                        <i class="far fa-trash-alt"></i>
                                    </button>
                                </div>
                                <div class="kop-upload-valid is-muted">
                                    <i class="far fa-check-circle"></i>
                                    <span data-file-status>Kosongkan bila ingin tetap pakai footer lama</span>
                                </div>
                            </div>
                            <input type="file" name="kop_footer" id="kop_footer" class="kop-upload-input" accept=".svg,image/svg+xml,.png,image/png,.jpg,.jpeg,image/jpeg">
                        </div>
                        <small class="form-text text-muted">Jika dikosongkan, template baru akan tetap menggunakan file footer yang sedang aktif.</small>
                    </div>
                    <div class="kop-modal-note">
                        <div><i class="fas fa-info-circle mr-2"></i><strong>Catatan</strong></div>
                        <ul>
                            <li>Anda dapat mengunggah <strong>Header saja</strong>, <strong>Footer saja</strong>, atau <strong>keduanya</strong>.</li>
                            <li>Jika salah satu dikosongkan, template baru akan otomatis menggunakan file dari template yang sedang aktif saat ini.</li>
                            <li>Mendukung format SVG (direkomendasikan) maupun PNG transparan (maks. 5 MB).</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Template</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .kop-page {
            padding-top: 1rem;
            color: #0f172a;
            font-size: 16px;
        }

        .kop-page * {
            font-size: 16px;
        }

        .kop-hero {
            display: grid;
            grid-template-columns: minmax(260px, 1fr) 180px 180px 220px 150px;
            gap: .85rem;
            align-items: stretch;
            margin-bottom: 1.4rem;
        }

        .kop-hero h1 {
            font-size: 16px;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: .45rem;
        }

        .kop-hero p {
            color: #64748b;
            margin-bottom: 0;
            max-width: 360px;
        }

        .kop-summary {
            display: contents;
        }

        .kop-summary-card {
            width: auto;
            min-height: 72px;
            display: flex;
            gap: .7rem;
            align-items: center;
            border: 1px solid #e2e8f0;
            border-radius: .65rem;
            padding: .75rem .85rem;
            background: #fff;
        }

        .kop-summary-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            flex: 0 0 auto;
        }

        .kop-summary-icon i {
            font-size: 16px;
        }

        .kop-summary-label {
            font-weight: 700;
            color: #334155;
        }

        .kop-summary-value {
            font-weight: 800;
            line-height: 1.1;
            margin-top: .15rem;
        }

        .kop-summary-unit {
            color: #64748b;
        }

        .kop-new-button {
            width: auto;
            min-height: 72px;
            font-weight: 700;
            border-radius: .55rem;
        }
        .kop-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; box-shadow: 0 10px 24px rgba(15, 23, 42, .04); overflow: hidden; }
        .kop-panel-header, .kop-list-header { padding: 1.1rem 1.25rem; display: flex; justify-content: space-between; gap: 1rem; align-items: center; }
        .kop-panel h2, .kop-list-header h2 { font-size: 16px; font-weight: 800; margin: 0; }
        .kop-panel-actions { display: flex; gap: .45rem; flex-wrap: wrap; justify-content: flex-end; }
        .kop-pill { display: inline-flex; align-items: center; border-radius: .4rem; padding: .22rem .55rem; font-weight: 700; margin-left: .4rem; }
        .kop-pill-active { color: #16a34a; background: #dcfce7; border: 1px solid #86efac; }
        .kop-pill-muted { color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; }
        .kop-active-layout { display: grid; grid-template-columns: 74px 1fr; gap: 1rem; padding: 0 1.45rem 1rem; }
        .kop-paper-meta { color: #64748b; padding-top: 2rem; }
        .kop-paper-meta strong { display: block; color: #334155; }
        .kop-paper-preview { position: relative; aspect-ratio: 210 / 297; background: radial-gradient(#e2e8f0 1px, transparent 1px), #fff; background-size: 14px 14px; border: 1px solid #dbe3ef; box-shadow: 0 18px 38px rgba(15, 23, 42, .15); overflow: hidden; }
        .kop-paper-header, .kop-paper-footer { position: absolute; left: 0; width: 100%; height: auto; }
        .kop-paper-header { top: 0; }
        .kop-paper-footer { bottom: 0; }
        .kop-paper-body { position: absolute; inset: 16% 9% 13%; border: 1px dashed rgba(148, 163, 184, .25); }
        .kop-active-footer { display: flex; gap: .8rem; align-items: center; border-top: 1px solid #e2e8f0; padding: 1rem 1.45rem; color: #64748b; }
        .kop-active-footer strong { display: block; color: #0f172a; }
        .kop-check { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff; background: #22c55e; }
        .kop-list-tools { display: flex; gap: .8rem; align-items: center; flex-wrap: wrap; }
        .kop-search { position: relative; min-width: 320px; }
        .kop-search input { border-radius: .55rem; padding-right: 2.3rem; }
        .kop-search i { position: absolute; right: .8rem; top: 50%; transform: translateY(-50%); color: #64748b; }
        #kopStatusFilter { width: 150px; border-radius: .55rem; }
        .kop-template-table { padding: 0 1.45rem; }
        .kop-template-head, .kop-template-row { display: grid; grid-template-columns: 1.35fr .9fr .9fr .55fr 70px; gap: 1rem; align-items: center; }
        .kop-template-head { color: #334155; font-weight: 800; border-bottom: 1px solid #e2e8f0; padding: .8rem .4rem; }
        .kop-template-row { border-bottom: 1px solid #e2e8f0; padding: .85rem .4rem; min-height: 86px; }
        .kop-template-main { display: flex; align-items: center; gap: .9rem; min-width: 0; }
        .kop-template-main strong { display: block; }
        .kop-template-main span { display: block; color: #64748b; }
        .kop-mini-paper { width: 58px; height: 72px; border: 1px solid #dbe3ef; border-radius: .25rem; position: relative; overflow: hidden; background: #fff; flex: 0 0 auto; }
        .kop-mini-paper img:first-child { position: absolute; top: 0; left: 0; width: 100%; }
        .kop-mini-paper img:last-child { position: absolute; bottom: 0; left: 0; width: 100%; }
        .kop-file-ok { display: flex; align-items: center; gap: .45rem; min-width: 0; color: #334155; }
        .kop-file-ok i { color: #16a34a; flex: 0 0 auto; }
        .kop-file-ok span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kop-row-action { display: flex; justify-content: flex-end; gap: .35rem; }
        .kop-empty { padding: 2rem; color: #64748b; text-align: center; }
        .kop-list-footer { display: flex; justify-content: space-between; padding: 1rem 1.45rem; color: #64748b; }
        .kop-page-size { border: 1px solid #e2e8f0; border-radius: .45rem; padding: .35rem .8rem; color: #0f172a; }
        .kop-template-modal {
            max-width: 620px;
        }
        .kop-template-modal .modal-content { border: 0; border-radius: .65rem; }
        .kop-template-modal,
        .kop-template-modal * { font-size: 12px; }
        .kop-template-modal .modal-header { align-items: flex-start; border-bottom: 0; padding: 1.3rem 1.45rem .5rem; }
        .kop-template-modal .modal-title { font-size: 16px; font-weight: 800; color: #0f172a; }
        .kop-template-modal .modal-subtitle { margin: .55rem 0 0; color: #334155; }
        .kop-template-modal .modal-body { padding: .75rem 1.45rem 1.2rem; }
        .kop-template-modal .modal-footer { border-top: 0; padding: 0 1.45rem 1.3rem; }
        .kop-template-modal label { font-weight: 800; color: #0f172a; }
        .kop-upload-row { display: grid; grid-template-columns: minmax(180px, .75fr) minmax(260px, 1fr); gap: .9rem; align-items: stretch; }
        .kop-upload-input { width: 1px; height: 1px; opacity: 0; position: absolute; pointer-events: none; }
        .kop-upload-drop {
            min-height: 94px;
            border: 1px dashed #cbd5e1;
            border-radius: .45rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            color: #334155;
            cursor: pointer;
            margin: 0;
            background: #fff;
            transition: border-color .15s ease, background .15s ease;
        }
        .kop-upload-drop:hover,
        .kop-upload-drop.kop-dragover {
            border-color: #2563eb;
            background: #eff6ff;
        }
        .kop-upload-drop i { font-size: 18px; color: #0f172a; }
        .kop-upload-drop span { font-weight: 700; }
        .kop-upload-drop small { color: #64748b; }
        .kop-upload-info {
            min-height: 94px;
            border: 1px solid #e2e8f0;
            border-radius: .45rem;
            padding: .85rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: .75rem;
            background: #fff;
        }
        .kop-upload-file {
            display: grid;
            grid-template-columns: 24px minmax(0, 1fr) 36px;
            gap: .7rem;
            align-items: center;
        }
        .kop-upload-file > i { color: #334155; font-size: 18px; }
        .kop-upload-file strong,
        .kop-upload-file span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kop-upload-file span { color: #64748b; margin-top: .15rem; }
        .kop-upload-valid { display: flex; align-items: center; gap: .45rem; color: #16a34a; font-weight: 700; }
        .kop-upload-valid.is-muted { color: #64748b; font-weight: 600; }
        .kop-modal-note {
            border: 1px solid #bfdbfe;
            border-radius: .45rem;
            background: #eff6ff;
            color: #334155;
            padding: .85rem 1rem;
            margin-top: 1rem;
        }
        .kop-modal-note div { color: #1d4ed8; margin-bottom: .45rem; }
        .kop-modal-note ul { margin: 0; padding-left: 1.3rem; }
        @media (max-width: 1399.98px) {
            .kop-hero {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .kop-hero > div:first-child {
                grid-column: 1 / -1;
            }
        }
        @media (max-width: 991.98px) {
            .kop-hero {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 767.98px) { .kop-hero { grid-template-columns: 1fr; } .kop-active-layout { grid-template-columns: 1fr; } .kop-paper-meta { padding-top: 0; } .kop-template-head { display: none; } .kop-template-row { grid-template-columns: 1fr; } .kop-search { min-width: 100%; } }
        @media (max-width: 575.98px) { .kop-upload-row { grid-template-columns: 1fr; } }
    </style>
@endpush

@push('scripts')
    <script>
        $(function() {
            const $rows = $('[data-kop-row]');
            const $search = $('#kopTemplateSearch');
            const $status = $('#kopStatusFilter');

            function applyKopFilter() {
                const keyword = String($search.val() || '').toLowerCase().trim();
                const status = String($status.val() || '').trim();

                $rows.each(function() {
                    const $row = $(this);
                    const matchKeyword = keyword === '' || String($row.data('search') || '').includes(keyword);
                    const matchStatus = status === '' || String($row.data('status') || '') === status;
                    $row.toggle(matchKeyword && matchStatus);
                });
            }

            $search.on('input', applyKopFilter);
            $status.on('change', applyKopFilter);

            function formatFileSize(bytes) {
                if (!bytes) {
                    return '-';
                }

                if (bytes >= 1024 * 1024) {
                    return (bytes / (1024 * 1024)).toFixed(1).replace('.0', '') + ' MB';
                }

                return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            function updateFileInfo(input) {
                const file = input.files && input.files[0] ? input.files[0] : null;
                const $info = $('[data-file-info="' + input.id + '"]');
                const $statusText = $info.find('[data-file-status]');
                const $valid = $info.find('.kop-upload-valid');
                const partLabel = input.id === 'kop_header' ? 'header' : 'footer';

                if (file) {
                    $info.find('[data-file-name]').text(file.name);
                    $info.find('[data-file-size]').text(formatFileSize(file.size));
                    $statusText.text('File ' + partLabel + ' siap diunggah');
                    $valid.removeClass('is-muted');
                } else {
                    $info.find('[data-file-name]').text('Tetap pakai ' + partLabel + ' aktif');
                    $info.find('[data-file-size]').text('Tidak ada perubahan');
                    $statusText.text('Kosongkan bila ingin tetap pakai ' + partLabel + ' lama');
                    $valid.addClass('is-muted');
                }
            }

            $('.kop-upload-input').each(function() {
                updateFileInfo(this);
            }).on('change', function() {
                updateFileInfo(this);
            });

            $('[data-clear-file]').on('click', function() {
                const input = document.getElementById($(this).data('clear-file'));

                if (input) {
                    input.value = '';
                    updateFileInfo(input);
                }
            });

            $('.kop-upload-drop').on('dragover dragenter', function(event) {
                event.preventDefault();
                $(this).addClass('kop-dragover');
            }).on('dragleave', function(event) {
                event.preventDefault();
                $(this).removeClass('kop-dragover');
            }).on('drop', function(event) {
                event.preventDefault();
                $(this).removeClass('kop-dragover');

                const input = document.getElementById($(this).attr('for'));
                const files = event.originalEvent.dataTransfer.files;

                if (input && files && files.length) {
                    input.files = files;
                    updateFileInfo(input);
                }
            });

            $('#modalTemplateKopSurat form').on('submit', function(event) {
                const headerInput = document.getElementById('kop_header');
                const footerInput = document.getElementById('kop_footer');
                const hasHeader = headerInput && headerInput.files && headerInput.files.length > 0;
                const hasFooter = footerInput && footerInput.files && footerInput.files.length > 0;

                if (!hasHeader && !hasFooter) {
                    event.preventDefault();
                    alert('Silakan pilih minimal salah satu file (Header atau Footer) yang ingin diperbarui.');
                    return false;
                }
            });
        });
    </script>
@endpush
