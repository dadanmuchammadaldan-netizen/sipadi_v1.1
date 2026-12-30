<style>
    .navbar-notification-card-label {
        display: block !important;
        width: 100%;
        margin: 0;
        padding: 0.7rem 1rem;
        border: 0;
        border-bottom: 3px solid #80c342 !important;
        border-radius: 0;
        background-color: #0b6fae !important;
        color: #fff !important;
        text-align: left;
        white-space: nowrap;
    }
    /* ================= GLOBAL SEARCH STYLES ================= */
    .navbar-search-btn-trigger {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 0.35rem 0.95rem;
        font-size: 0.78rem;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
        margin-left: 0.5rem;
    }
    .navbar-search-btn-trigger:hover {
        background: #e2e8f0;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .navbar-search-kbd {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        font-size: 0.68rem;
        font-family: inherit;
        font-weight: 700;
        padding: 0.1rem 0.35rem;
        color: #475569;
        line-height: 1;
        box-shadow: 0 1px 1px rgba(0,0,0,0.06);
    }

    /* Modal Command Palette */
    #globalSearchModal .modal-dialog {
        max-width: 640px;
        margin: 4.5rem auto 1rem;
    }
    #globalSearchModal .modal-content {
        border-radius: 0.95rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 20px 35px -5px rgba(15, 23, 42, 0.2), 0 10px 15px -5px rgba(15, 23, 42, 0.1);
        overflow: hidden;
    }
    .gsearch-input-wrapper {
        display: flex;
        align-items: center;
        padding: 0.9rem 1.15rem;
        border-bottom: 1px solid #edf2f7;
        gap: 0.75rem;
        background: #ffffff;
    }
    .gsearch-input-wrapper i.fa-search {
        font-size: 1.15rem;
        color: #0284c7;
    }
    .gsearch-input-field {
        border: none;
        outline: none;
        box-shadow: none;
        width: 100%;
        font-size: 1rem;
        font-weight: 500;
        color: #0f172a;
        background: transparent;
    }
    .gsearch-input-field::placeholder {
        color: #94a3b8;
        font-size: 0.92rem;
    }
    .gsearch-results-box {
        max-height: 420px;
        overflow-y: auto;
        padding: 0.65rem;
        background: #f8fafc;
    }
    .gsearch-item {
        display: block;
        padding: 0.65rem 0.85rem;
        border-radius: 0.65rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        margin-bottom: 0.5rem;
        text-decoration: none !important;
        transition: all 0.18s ease;
    }
    .gsearch-item:hover,
    .gsearch-item:focus {
        background: #eff6ff;
        border-color: #38bdf8;
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(2, 132, 199, 0.08);
    }
    .gsearch-item-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.25rem;
    }
    .gsearch-item-type {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 0.15rem 0.45rem;
        border-radius: 0.35rem;
    }
    .gsearch-item-no {
        font-size: 0.78rem;
        font-weight: 600;
        color: #0369a1;
    }
    .gsearch-item-subject {
        font-size: 0.86rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
        margin-bottom: 0.3rem;
    }
    .gsearch-item-meta {
        font-size: 0.72rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        flex-wrap: wrap;
    }
    .gsearch-item-meta span {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    .gsearch-footer {
        padding: 0.5rem 1rem;
        background: #ffffff;
        border-top: 1px solid #edf2f7;
        font-size: 0.72rem;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
</style>

<nav class="main-header navbar navbar-expand navbar-white navbar-light">

    {{-- ================= LEFT MENU ================= --}}
    <ul class="navbar-nav align-items-center">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#">
                <i class="bi bi-list" style="font-size:20px;"></i>
            </a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
            <button type="button" class="navbar-search-btn-trigger" data-toggle="modal" data-target="#globalSearchModal" title="Cari nomor atau perihal dokumen (Ctrl+K)">
                <i class="fas fa-search text-primary"></i>
                <span>Cari nomor / perihal dokumen...</span>
                <span class="navbar-search-kbd">Ctrl+K</span>
            </button>
        </li>
    </ul>

    {{-- ================= RIGHT MENU ================= --}}
    <ul class="navbar-nav ml-auto align-items-center">

        {{-- Mobile Search Icon Button --}}
        <li class="nav-item d-inline-block d-sm-none">
            <a class="nav-link" href="#" data-toggle="modal" data-target="#globalSearchModal" title="Cari Dokumen">
                <i class="fas fa-search" style="font-size:17px; color: #475569;"></i>
            </a>
        </li>

        {{-- ================================================= --}}
        {{-- NOTIFIKASI MEMO --}}
        {{-- ================================================= --}}
        {{-- NOTIFIKASI BELL DI-DROP: cukup gunakan badge count di sidebar --}}
        <li class="nav-item dropdown d-none">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="far fa-bell" style="font-size:20px;"></i>

                <span id="navbar-bell-count"
                    class="badge badge-danger navbar-badge {{ $navbarDisplayTotal > 0 ? '' : 'd-none' }}">
                    {{ $navbarDisplayTotal }}
                </span>
            </a>

            {{-- === DROPDOWN NOTIF === --}}
            <style>
                #navbar-notification-dropdown {
                    max-height: 420px;
                    overflow-y: auto;
                    overflow-x: hidden;
                }
                #navbar-notification-normal a.dropdown-item.d-flex {
                    align-items: center !important;
                }
                #navbar-notification-normal a.dropdown-item.d-flex > i {
                    margin-top: 0 !important;
                }
            </style>
            <div id="navbar-notification-dropdown" class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow">

                <div id="navbar-notification-normal">

                    @php
                    $ndDraftCount = $ndDraftCount ?? 0;
                    $ndRevisiCount = $ndRevisiCount ?? 0;
                    $ndPersetujuanCount = $ndPersetujuanCount ?? 0;
                    $ndFinalisasiCount = $ndFinalisasiCount ?? 0;
                    $ndMasukCount = $ndMasukCount ?? 0;
                    $ndTembusanCount = $ndTembusanCount ?? 0;
                    $ndDisposisiMasukCount = $ndDisposisiMasukCount ?? 0;
                    $ndNotifTotal = $ndDraftCount + $ndRevisiCount + $ndPersetujuanCount + $ndFinalisasiCount + $ndMasukCount + $ndTembusanCount + $ndDisposisiMasukCount;
                    @endphp

                    <span id="navbar-nd-count" class="dropdown-item dropdown-header font-weight-bold navbar-notification-card-label" style="display: {{ $ndNotifTotal > 0 ? 'block' : 'none' }} !important;">
                        {{ $ndNotifTotal }} Notifikasi Nota Dinas
                    </span>
                    <div id="navbar-nd-divider-top" class="dropdown-divider" style="display: {{ $ndNotifTotal > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-draft-item" href="{{ route('naskah-dinas.kotakproses.draft') }}"
                        class="dropdown-item d-flex align-items-center" style="display: {{ $ndDraftCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-file-alt text-secondary fa-lg mr-3"></i>
                        <div>
                            <div class="font-weight-bold">Draft Nota Dinas</div>
                            <small id="navbar-nd-draft-text" class="text-muted">{{ $ndDraftCount }} draft</small>
                        </div>
                        <span id="navbar-nd-draft-badge" class="badge badge-danger ml-auto">{{ $ndDraftCount }}</span>
                    </a>
                    <div id="navbar-nd-draft-divider" class="dropdown-divider" style="display: {{ $ndDraftCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-revisi-item" href="{{ route('naskah-dinas.kotakproses.draft') }}"
                        class="dropdown-item d-flex align-items-center" style="display: {{ $ndRevisiCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-undo-alt text-danger fa-lg mr-3"></i>
                        <div>
                            <div class="font-weight-bold">Nota Dinas Dikembalikan</div>
                            <small id="navbar-nd-revisi-text" class="text-muted">{{ $ndRevisiCount }} perlu revisi</small>
                        </div>
                        <span id="navbar-nd-revisi-badge" class="badge badge-danger ml-auto">{{ $ndRevisiCount }}</span>
                    </a>
                    <div id="navbar-nd-revisi-divider" class="dropdown-divider" style="display: {{ $ndRevisiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-pemeriksa-item" href="{{ route('naskah-dinas.kotakproses.persetujuan') }}"
                        class="dropdown-item d-flex align-items-center" style="display: {{ $ndPersetujuanCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-user-check text-warning fa-lg mr-3"></i>
                        <div>
                            <div class="font-weight-bold">Persetujuan Nota Dinas</div>
                            <small id="navbar-nd-pemeriksa-text" class="text-muted">{{ $ndPersetujuanCount }} nota dinas</small>
                        </div>
                        <span id="navbar-nd-pemeriksa-badge" class="badge badge-danger ml-auto">{{ $ndPersetujuanCount }}</span>
                    </a>
                    <div id="navbar-nd-pemeriksa-divider" class="dropdown-divider" style="display: {{ $ndPersetujuanCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-ttd-item" href="{{ route('naskah-dinas.kotakproses.finalisasi') }}"
                        class="dropdown-item d-flex align-items-center" style="display: {{ $ndFinalisasiCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-signature text-success fa-lg mr-3"></i>
                        <div>
                            <div class="font-weight-bold">TTE Nota Dinas</div>
                            <small id="navbar-nd-ttd-text" class="text-muted">{{ $ndFinalisasiCount }} nota dinas</small>
                        </div>
                        <span id="navbar-nd-ttd-badge" class="badge badge-danger ml-auto">{{ $ndFinalisasiCount }}</span>
                    </a>
                    <div id="navbar-nd-ttd-divider" class="dropdown-divider" style="display: {{ $ndFinalisasiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-masuk-item" href="{{ route('naskah-dinas.menu.masuk') }}"
                        class="dropdown-item d-flex align-items-center" style="display: {{ $ndMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-inbox text-primary fa-lg mr-3"></i>
                        <div>
                            <div class="font-weight-bold">Nota Dinas Masuk</div>
                            <small id="navbar-nd-masuk-text" class="text-muted">{{ $ndMasukCount }} belum dibaca</small>
                        </div>
                        <span id="navbar-nd-masuk-badge" class="badge badge-danger ml-auto">{{ $ndMasukCount }}</span>
                    </a>
                    <div id="navbar-nd-masuk-divider" class="dropdown-divider" style="display: {{ $ndMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-tembusan-item" href="{{ route('naskah-dinas.menu.tembusan') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $ndTembusanCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-copy text-info fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Tembusan Nota Dinas</div>
                            <small id="navbar-nd-tembusan-text" class="text-muted">{{ $ndTembusanCount }} belum dibaca</small>
                        </div>
                        <span id="navbar-nd-tembusan-badge" class="badge badge-danger ml-auto">{{ $ndTembusanCount }}</span>
                    </a>
                    <div id="navbar-nd-tembusan-divider" class="dropdown-divider" style="display: {{ $ndTembusanCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-nd-disposisi-item" href="{{ route('naskah-dinas.disposisi.masuk') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $ndDisposisiMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-share-square text-info fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Disposisi Nota Dinas</div>
                            <small id="navbar-nd-disposisi-text" class="text-muted">{{ $ndDisposisiMasukCount }} belum dibaca</small>
                        </div>
                        <span id="navbar-nd-disposisi-badge" class="badge badge-danger ml-auto">{{ $ndDisposisiMasukCount }}</span>
                    </a>
                    <div id="navbar-nd-disposisi-divider" class="dropdown-divider" style="display: {{ $ndDisposisiMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    @php
                    $memoActionTotal =
                    $memoDraftCount + $pendingRevisi + $pendingPemeriksa + $pendingTtd + $memorandumDisposisiMasukCount;
                    $memoInfoTotal =
                    $memorandumMasukCount + $memorandumTembusanCount + $memorandumTembusanDisposisiCount;
                    $memoNotifTotal = $memoActionTotal + $memoInfoTotal;
                    @endphp

                    <span id="navbar-memo-count" class="dropdown-item dropdown-header font-weight-bold navbar-notification-card-label" style="display: {{ $memoNotifTotal > 0 ? 'block' : 'none' }} !important;">
                        {{ $memoNotifTotal }} Notifikasi Memorandum
                    </span>

                    <div id="navbar-memo-divider-top" class="dropdown-divider" style="display: {{ $memoNotifTotal > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-draft-item" href="{{ route('kotakproses.memorandum.draft') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--draft" style="display: {{ $memoDraftCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-file-alt text-secondary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Draft Memorandum</div>
                            <small id="navbar-memo-draft-text" class="text-muted">
                                {{ $memoDraftCount }} draft
                            </small>
                        </div>
                        <span id="navbar-memo-draft-badge" class="badge badge-danger ml-auto">
                            {{ $memoDraftCount }}
                        </span>
                    </a>
                    <div id="navbar-memo-draft-divider" class="dropdown-divider" style="display: {{ $memoDraftCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-revisi-item" href="{{ route('kotakproses.memorandum.draft') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--revisi" style="display: {{ $pendingRevisi > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-undo-alt text-danger fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Memo Dikembalikan</div>
                            <small id="navbar-memo-revisi-text" class="text-muted">
                                {{ $pendingRevisi }} memo perlu revisi
                            </small>
                        </div>
                        <span id="navbar-memo-revisi-badge" class="badge badge-danger ml-auto">
                            {{ $pendingRevisi }}
                        </span>
                    </a>
                    <div id="navbar-memo-revisi-divider" class="dropdown-divider" style="display: {{ $pendingRevisi > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-pemeriksa-item" href="{{ route('memorandum.pemeriksa') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--pemeriksa" style="display: {{ $pendingPemeriksa > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-user-check text-warning fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Menunggu Persetujuan</div>
                            <small id="navbar-memo-pemeriksa-text" class="text-muted">
                                {{ $pendingPemeriksa }} memo
                            </small>
                        </div>
                        <span id="navbar-memo-pemeriksa-badge" class="badge badge-danger ml-auto">
                            {{ $pendingPemeriksa }}
                        </span>
                    </a>
                    <div id="navbar-memo-pemeriksa-divider" class="dropdown-divider" style="display: {{ $pendingPemeriksa > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-ttd-item" href="{{ route('memorandum.penandatangan') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--penandatangan" style="display: {{ $pendingTtd > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-signature text-success fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Menunggu TTD</div>
                            <small id="navbar-memo-ttd-text" class="text-muted">
                                {{ $pendingTtd }} memo final
                            </small>
                        </div>
                        <span id="navbar-memo-ttd-badge" class="badge badge-danger ml-auto">
                            {{ $pendingTtd }}
                        </span>
                    </a>
                    <div id="navbar-memo-ttd-divider" class="dropdown-divider" style="display: {{ $pendingTtd > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-disposisi-item" href="{{ route('memorandum.disposisi.masuk') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--disposisi" style="display: {{ $memorandumDisposisiMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-share-square text-primary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Disposisi Masuk</div>
                            <small id="navbar-memo-disposisi-text" class="text-muted">
                                {{ $memorandumDisposisiMasukCount }} disposisi memorandum
                            </small>
                        </div>
                        <span id="navbar-memo-disposisi-badge" class="badge badge-danger ml-auto">
                            {{ $memorandumDisposisiMasukCount }}
                        </span>
                    </a>
                    <div id="navbar-memo-disposisi-divider" class="dropdown-divider" style="display: {{ $memorandumDisposisiMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-masuk-item" href="{{ route('memorandum.masuk') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--masuk" style="display: {{ $memorandumMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-inbox text-danger fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Memorandum Masuk</div>
                            <small id="navbar-memo-masuk-text" class="text-muted">
                                {{ $memorandumMasukCount }} memorandum masuk
                            </small>
                        </div>
                        <span id="navbar-memo-masuk-badge" class="badge badge-danger ml-auto">
                            {{ $memorandumMasukCount }}
                        </span>
                    </a>
                    <div id="navbar-memo-masuk-divider" class="dropdown-divider" style="display: {{ $memorandumMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-tembusan-item" href="{{ route('memorandum.tembusan') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--tembusan" style="display: {{ $memorandumTembusanCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-copy text-info fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Tembusan Memorandum</div>
                            <small id="navbar-memo-tembusan-text" class="text-muted">
                                {{ $memorandumTembusanCount }} tembusan memorandum
                            </small>
                        </div>
                        <span id="navbar-memo-tembusan-badge" class="badge badge-danger ml-auto">
                            {{ $memorandumTembusanCount }}
                        </span>
                    </a>
                    <div id="navbar-memo-tembusan-divider" class="dropdown-divider" style="display: {{ $memorandumTembusanCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-memo-tembusan-disposisi-item" href="{{ route('memorandum.tembusan.disposisi') }}"
                        class="dropdown-item d-flex align-items-start navbar-memo-notification-item navbar-memo-notification-item--tembusan-disposisi" style="display: {{ $memorandumTembusanDisposisiCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-clone text-secondary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Tembusan Disposisi</div>
                            <small id="navbar-memo-tembusan-disposisi-text" class="text-muted">
                                {{ $memorandumTembusanDisposisiCount }} tembusan disposisi memorandum
                            </small>
                        </div>
                        <span id="navbar-memo-tembusan-disposisi-badge" class="badge badge-danger ml-auto">
                            {{ $memorandumTembusanDisposisiCount }}
                        </span>
                    </a>
                    <div id="navbar-memo-tembusan-disposisi-divider" class="dropdown-divider" style="display: {{ $memorandumTembusanDisposisiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    {{-- Surat Keluar --}}
                    @php
                    $suratKeluarSectionCount =
                    $suratKeluarDraftCount +
                    $suratKeluarRevisiCount +
                    $suratKeluarPersetujuanCount +
                    $suratKeluarFinalisasiCount;
                    $suratTugasSectionCount =
                    $suratTugasDraftCount +
                    $suratTugasPersetujuanCount +
                    $suratTugasFinalisasiCount;
                    $suratIncomingTotal = $suratMasukCount + $suratDisposisiMasukCount + $suratTembusanMasukCount + $suratTembusanDisposisiCount;
                    $suratAllSectionCount = $suratKeluarSectionCount + $suratTugasSectionCount + $suratIncomingTotal;
                    $suratKeluarPersetujuanLabel = (($suratKeluarPersetujuanMenungguGiliranCount ?? 0) > 0
                        && (int) ($suratKeluarPersetujuanMenungguGiliranCount ?? 0) === (int) $suratKeluarPersetujuanCount)
                        ? 'Menunggu Giliran'
                        : 'Menunggu Persetujuan';
                    @endphp

                    <span id="navbar-surat-count" class="dropdown-item dropdown-header font-weight-bold navbar-notification-card-label" style="display: {{ $suratAllSectionCount > 0 ? 'block' : 'none' }} !important;">
                        {{ $suratAllSectionCount }} Notifikasi Surat
                    </span>

                    <div id="navbar-surat-divider" class="dropdown-divider" style="display: {{ $suratAllSectionCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-draft-item" href="{{ route('kotakproses.suratkeluar.draft') }}"
                        class="dropdown-item d-flex align-items-center justify-content-between" style="display: {{ $suratKeluarDraftCount > 0 ? 'flex' : 'none' }} !important;">

                        <div class="d-flex align-items-center">
                            <i class="fas fa-file-alt text-secondary fa-lg mr-3"></i>

                            <div>
                                <div class="font-weight-bold">Draft Surat Keluar</div>
                                <small id="navbar-surat-draft-text" class="text-muted">
                                    {{ $suratKeluarDraftCount }} draft
                                </small>
                            </div>
                        </div>

                        <span id="navbar-surat-draft-badge"
                            class="badge badge-danger ml-3 d-inline-flex align-items-center justify-content-center">
                            {{ $suratKeluarDraftCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-draft-divider" class="dropdown-divider" style="display: {{ $suratKeluarDraftCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-revisi-item" href="{{ route('kotakproses.suratkeluar.revisi') }}"
                        class="dropdown-item d-flex align-items-center justify-content-between" style="display: {{ $suratKeluarRevisiCount > 0 ? 'flex' : 'none' }} !important;">

                        <div class="d-flex align-items-center">
                            <i class="fas fa-undo-alt text-warning fa-lg mr-3"></i>

                            <div>
                                <div class="font-weight-bold">Revisi Surat Keluar</div>
                                <small id="navbar-surat-revisi-text" class="text-muted">
                                    {{ $suratKeluarRevisiCount }} revisi
                                </small>
                            </div>
                        </div>

                        <span id="navbar-surat-revisi-badge"
                            class="badge badge-danger ml-3 d-inline-flex align-items-center justify-content-center">
                            {{ $suratKeluarRevisiCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-revisi-divider" class="dropdown-divider" style="display: {{ $suratKeluarRevisiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-approve-item" href="{{ route('kotakproses.suratkeluar.persetujuan') }}"
                        class="dropdown-item d-flex align-items-center justify-content-between" style="display: {{ $suratKeluarPersetujuanCount > 0 ? 'flex' : 'none' }} !important;">

                        <div class="d-flex align-items-center">
                            <i class="fas fa-envelope text-info fa-lg mr-3"></i>

                            <div>
                                <div id="navbar-surat-approve-title" class="font-weight-bold">{{ $suratKeluarPersetujuanLabel }}</div>
                                <small id="navbar-surat-approve-text" class="text-muted">
                                    {{ $suratKeluarPersetujuanCount }} surat keluar
                                </small>
                            </div>
                        </div>

                        <span id="navbar-surat-approve-badge"
                            class="badge badge-danger ml-3 d-inline-flex align-items-center justify-content-center">
                            {{ $suratKeluarPersetujuanCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-approve-divider" class="dropdown-divider" style="display: {{ $suratKeluarPersetujuanCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-finalisasi-item" href="{{ route('kotakproses.suratkeluar.finalisasi') }}"
                        class="dropdown-item d-flex align-items-center justify-content-between" style="display: {{ $suratKeluarFinalisasiCount > 0 ? 'flex' : 'none' }} !important;">

                        <div class="d-flex align-items-center">
                            <i class="fas fa-signature text-success fa-lg mr-3"></i>

                            <div>
                                <div class="font-weight-bold">Menunggu TTD</div>
                                <small id="navbar-surat-finalisasi-text" class="text-muted">
                                    {{ $suratKeluarFinalisasiCount }} surat keluar
                                </small>
                            </div>
                        </div>

                        <span id="navbar-surat-finalisasi-badge"
                            class="badge badge-danger ml-3 d-inline-flex align-items-center justify-content-center">
                            {{ $suratKeluarFinalisasiCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-finalisasi-divider" class="dropdown-divider" style="display: {{ $suratKeluarFinalisasiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-tugas-draft-item" href="{{ route('kotakproses.surattugas.draft') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratTugasDraftCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-file-alt text-secondary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Draft Surat Tugas</div>
                            <small id="navbar-surat-tugas-draft-text" class="text-muted">
                                {{ $suratTugasDraftCount }} draft
                            </small>
                        </div>
                        <span id="navbar-surat-tugas-draft-badge" class="badge badge-danger ml-auto">
                            {{ $suratTugasDraftCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-tugas-draft-divider" class="dropdown-divider" style="display: {{ $suratTugasDraftCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-tugas-approve-item" href="{{ route('kotakproses.surattugas.persetujuan') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratTugasPersetujuanCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-user-check text-warning fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Menunggu Persetujuan</div>
                            <small id="navbar-surat-tugas-approve-text" class="text-muted">
                                {{ $suratTugasPersetujuanCount }} surat tugas
                            </small>
                        </div>
                        <span id="navbar-surat-tugas-approve-badge" class="badge badge-danger ml-auto">
                            {{ $suratTugasPersetujuanCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-tugas-approve-divider" class="dropdown-divider" style="display: {{ $suratTugasPersetujuanCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-tugas-finalisasi-item" href="{{ route('kotakproses.surattugas.finalisasi') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratTugasFinalisasiCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-signature text-success fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Menunggu TTD</div>
                            <small id="navbar-surat-tugas-finalisasi-text" class="text-muted">
                                {{ $suratTugasFinalisasiCount }} surat tugas
                            </small>
                        </div>
                        <span id="navbar-surat-tugas-finalisasi-badge" class="badge badge-danger ml-auto">
                            {{ $suratTugasFinalisasiCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-tugas-finalisasi-divider" class="dropdown-divider" style="display: {{ $suratTugasFinalisasiCount > 0 ? 'block' : 'none' }} !important;"></div>



                    <a id="navbar-surat-masuk-item" href="{{ route('surat.masuk') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-inbox text-danger fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Surat Masuk</div>
                            <small id="navbar-surat-masuk-text" class="text-muted">
                                {{ $suratMasukCount }} surat masuk
                            </small>
                        </div>
                        <span id="navbar-surat-masuk-badge" class="badge badge-danger ml-auto">
                            {{ $suratMasukCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-masuk-divider" class="dropdown-divider" style="display: {{ $suratMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-tembusan-masuk-item" href="{{ route('surat.tembusan.masuk') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratTembusanMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-copy text-info fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Tembusan Surat Masuk</div>
                            <small id="navbar-surat-tembusan-masuk-text" class="text-muted">
                                {{ $suratTembusanMasukCount }} tembusan surat masuk
                            </small>
                        </div>
                        <span id="navbar-surat-tembusan-masuk-badge" class="badge badge-danger ml-auto">
                            {{ $suratTembusanMasukCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-tembusan-masuk-divider" class="dropdown-divider" style="display: {{ $suratTembusanMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-tembusan-disposisi-item" href="{{ route('surat.tembusan.disposisi') }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratTembusanDisposisiCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-clone text-secondary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Tembusan Disposisi</div>
                            <small id="navbar-surat-tembusan-disposisi-text" class="text-muted">
                                {{ $suratTembusanDisposisiCount }} tembusan disposisi
                            </small>
                        </div>
                        <span id="navbar-surat-tembusan-disposisi-badge" class="badge badge-danger ml-auto">
                            {{ $suratTembusanDisposisiCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-tembusan-disposisi-divider" class="dropdown-divider" style="display: {{ $suratTembusanDisposisiCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <a id="navbar-surat-disposisi-item" href="{{ route('surat.disposisi.masuk', ['action_filter' => 'read:unread']) }}"
                        class="dropdown-item d-flex align-items-start" style="display: {{ $suratDisposisiMasukCount > 0 ? 'flex' : 'none' }} !important;">
                        <i class="fas fa-share-square text-primary fa-lg mr-3 mt-1"></i>
                        <div>
                            <div class="font-weight-bold">Disposisi Masuk</div>
                            <small id="navbar-surat-disposisi-text" class="text-muted">
                                {{ $suratDisposisiMasukCount }} disposisi surat
                            </small>
                        </div>
                        <span id="navbar-surat-disposisi-badge" class="badge badge-danger ml-auto">
                            {{ $suratDisposisiMasukCount }}
                        </span>
                    </a>
                    <div id="navbar-surat-disposisi-item-divider" class="dropdown-divider" style="display: {{ $suratDisposisiMasukCount > 0 ? 'block' : 'none' }} !important;"></div>

                    <span id="navbar-no-notif" class="dropdown-item text-muted text-center" style="display: {{ $navbarDisplayTotal == 0 ? 'block' : 'none' }} !important;">
                        Tidak ada notifikasi
                    </span>
                    <div id="navbar-no-notif-divider" class="dropdown-divider" style="display: {{ $navbarDisplayTotal == 0 ? 'block' : 'none' }} !important;"></div>

                </div>

            </div>
        </li>

        {{-- ================================================= --}}
        {{-- USER MENU --}}
        {{-- ================================================= --}}
        @php
            use Illuminate\Support\Str;

            $user = Auth::user();
            $defaultAvatarUrl = asset('assets/img/default-profil.png');

            $fotoProfil = trim((string) ($user->foto_profil ?? ''));

            $hasValidFotoProfil = $fotoProfil !== '' &&
                strtolower($fotoProfil) !== 'null' &&
                Str::startsWith($fotoProfil, ['foto_profil/', 'data-karyawan/foto-profil/']) &&
                \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoProfil);

            if ($hasValidFotoProfil) {
                $fotoProfilPath = public_path('storage/' . $fotoProfil);

                $canServeFotoProfil = is_file($fotoProfilPath) && is_readable($fotoProfilPath);

                if ($canServeFotoProfil) {
                    $fotoProfilVersion = filemtime($fotoProfilPath) ?: time();
                    $avatarUrl = asset('storage/' . $fotoProfil) . '?v=' . $fotoProfilVersion;
                } else {
                    $avatarUrl = $defaultAvatarUrl;
                }
            } else {
                $avatarUrl = $defaultAvatarUrl;
            }

            $navbarAssignments = $user
                ? \App\Models\JabatanAssignment::query()
                    ->with(['jabatan.direktorat', 'assignmentType'])
                    ->where('karyawan_id', (int) $user->id_karyawan)
                    ->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF)
                    ->orderByDesc('is_primary')
                    ->orderByDesc('mulai_at')
                    ->orderByDesc('id')
                    ->get()
                : collect();
            $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
            $currentNavbarAssignment = $navbarAssignments->firstWhere('id', $currentAssignmentId)
                ?? $navbarAssignments->first();
            $currentNavbarAssignmentLabel = $currentNavbarAssignment instanceof \App\Models\JabatanAssignment
                ? $currentNavbarAssignment->displayJabatanLabel()
                : '';

            // Pengaturan Suara Notifikasi User
            $suaraSettingPath = public_path('notifikasi/suara_setting.json');
            $currentActiveSound = 'arpeggio_harmoni';
            if (file_exists($suaraSettingPath)) {
                $settingJson = @json_decode((string) file_get_contents($suaraSettingPath), true);
                if (is_array($settingJson)) {
                    $userIdStr = (string) ($user?->id_karyawan ?? $user?->id ?? '');
                    if (!empty($userIdStr) && isset($settingJson['user_preferences'][$userIdStr])) {
                        $currentActiveSound = $settingJson['user_preferences'][$userIdStr];
                    } else {
                        $currentActiveSound = $settingJson['default_suara'] ?? 'arpeggio_harmoni';
                    }
                }
            }
        @endphp
        <li class="nav-item dropdown user-menu">
            <a href="#" class="nav-link dropdown-toggle d-flex align-items-center" data-toggle="dropdown">
                <img src="{{ $avatarUrl }}" class="user-image img-circle elevation-1 mr-2" style="width: 28px; height: 28px; object-fit: cover;" alt="Foto Profil">

                <span class="d-none d-md-inline font-weight-semibold">
                    {{ auth()->user()->nama_karyawan }}
                </span>
            </a>

            <ul class="dropdown-menu dropdown-menu-right shadow">

                {{-- HEADER --}}
                <li class="dropdown-item-text text-center">
                    <strong>{{ auth()->user()->nama_karyawan }}</strong>
                    <br>
                    <small class="text-muted">
                        {{ $currentNavbarAssignmentLabel }}
                    </small>
                </li>

                <li class="dropdown-divider"></li>

                <li>
                    <a href="#" class="dropdown-item" data-toggle="modal" data-target="#modalUbahPassword">
                        <i class="bi bi-key mr-2"></i> Ubah Password
                    </a>
                </li>

                <li>
                    <a href="{{ route('profil.foto.edit') }}" class="dropdown-item">
                        <i class="fas fa-camera mr-2"></i> Ubah Foto Profil
                    </a>
                </li>

                <li>
                    <a href="#" class="dropdown-item" data-toggle="modal" data-target="#modalNoHp">
                        <i class="bi bi-whatsapp mr-2"></i> No WhatsApp
                        @if (auth()->user()->no_hp)
                        <small class="text-muted ml-1">({{ auth()->user()->no_hp }})</small>
                        @else
                        <small class="text-danger ml-1">(Belum diisi)</small>
                        @endif
                    </a>
                </li>

                <li>
                    @php
                        $isSoundMuted = ($currentActiveSound === 'mute');
                    @endphp
                    <a href="#" class="dropdown-item d-flex align-items-center justify-content-between" data-toggle="modal" data-target="#modalSuaraNotifikasi">
                        <div>
                            <i id="navbarSoundIcon" class="fas {{ $isSoundMuted ? 'fa-volume-mute text-muted' : 'fa-volume-up text-primary' }} mr-2"></i>
                            <span id="navbarSoundLabel">Suara Notifikasi</span>
                        </div>
                        <span id="navbarSoundBadge" class="badge {{ $isSoundMuted ? 'badge-secondary' : 'badge-primary' }} px-2 py-1 font-weight-normal" style="font-size: 0.72rem;">
                            {{ $isSoundMuted ? 'Mute' : 'Aktif' }}
                        </span>
                    </a>
                </li>

                @if ($navbarAssignments->count() > 1)
                <li>
                    <a href="#" class="dropdown-item" data-toggle="modal" data-target="#modalGantiJabatan">
                        <i class="fas fa-user-tag mr-2"></i> Ganti Jabatan
                    </a>
                </li>
                @endif

                <li class="dropdown-divider"></li>

                <li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="button" class="dropdown-item text-danger"
                            onclick="sessionStorage.removeItem('sipadi_kampanye_dismissed'); event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="bi bi-box-arrow-right mr-2"></i> Logout
                        </button>
                    </form>
                </li>
            </ul>
        </li>

    </ul>
</nav>

@auth
@php
    $suaraSettingPath = public_path('notifikasi/suara_setting.json');
    $currentActiveSound = 'arpeggio_harmoni';
    $navbarUser = auth()->user();
    $isSuperadmin = false;
    if ($navbarUser) {
        $isSuperadmin = (method_exists($navbarUser, 'hasRole') && $navbarUser->hasRole('superadmin')) 
            || ($navbarUser->role ?? '') === 'superadmin' 
            || ($navbarUser->is_superadmin ?? false);
    }
    if (file_exists($suaraSettingPath)) {
        $settingJson = @json_decode((string) file_get_contents($suaraSettingPath), true);
        if (is_array($settingJson)) {
            $userIdStr = (string) ($navbarUser?->id_karyawan ?? $navbarUser?->id ?? '');
            if (!empty($userIdStr) && isset($settingJson['user_preferences'][$userIdStr])) {
                $currentActiveSound = $settingJson['user_preferences'][$userIdStr];
            } else {
                $currentActiveSound = $settingJson['default_suara'] ?? 'arpeggio_harmoni';
            }
        }
    }
    $daftarPilihanSuara = [
        'mute' => ['label' => 'Tanpa Suara (Mute)', 'desc' => 'Hanya indikator visual tanpa efek suara', 'icon' => 'fas fa-volume-mute text-secondary'],
        'arpeggio_harmoni' => ['label' => 'Arpeggio Harmoni (Default)', 'desc' => 'Harmoni 4 nada A-Mayor hangat dan profesional', 'icon' => 'fas fa-music text-primary'],
        'chime_elegan' => ['label' => 'Chime Elegan', 'desc' => 'Duo-tone lembut dan jernih', 'icon' => 'fas fa-bell text-info'],
        'glass_ping' => ['label' => 'Glass Ping', 'desc' => 'Dentang kaca tunggal frekuensi tinggi bersih', 'icon' => 'fas fa-tint text-primary'],
        'marimba_pop' => ['label' => 'Marimba Pop', 'desc' => 'Ketukan marimba hangat 3 nada ramah', 'icon' => 'fas fa-drum text-warning'],
        'crystal_bell' => ['label' => 'Crystal Bell', 'desc' => 'Genta kristal ganda resonansi jernih', 'icon' => 'fas fa-gem text-info'],
        'gentle_harp' => ['label' => 'Gentle Harp', 'desc' => 'Petikan harpa lembut beruntun tenang', 'icon' => 'fas fa-feather-alt text-success'],
        'radar_pulse' => ['label' => 'Radar Pulse', 'desc' => 'Dua denyut radar tegas dan tanggap', 'icon' => 'fas fa-satellite-dish text-primary'],
        'digital_blip' => ['label' => 'Digital Blip', 'desc' => 'Sapuan nada futuristik modern', 'icon' => 'fas fa-microchip text-indigo'],
        'warm_calypso' => ['label' => 'Warm Calypso', 'desc' => 'Arpeggio 4 nada riang bersemangat', 'icon' => 'fas fa-sun text-warning'],
        'classic_desk_bell' => ['label' => 'Classic Desk Bell', 'desc' => 'Lonceng meja resepsionis klasik', 'icon' => 'fas fa-concierge-bell text-danger'],
    ];
@endphp
@push('scripts')
<script>
    (function() {
        if (window.SipadiNotificationPoller) {
            return;
        }

        window.SipadiNotificationPoller = true;

        // ========================================================
        // WEB AUDIO NOTIFIKASI DINAMIS (11 PILIHAN SUARA)
        // ========================================================
        let sipadiAudioCtx = null;
        let isAudioUnlocked = false;
        let previousTotalNotificationCount = null;
        let currentSipadiSound = @json($currentActiveSound);
        let audioSuspendTimer = null;
        let activeMasterGain = null;

        function getSipadiAudioContext() {
            if (!sipadiAudioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) {
                    sipadiAudioCtx = new AudioContextClass();
                }
            }
            return sipadiAudioCtx;
        }

        function unlockSipadiAudio() {
            if (isAudioUnlocked) return;
            const ctx = getSipadiAudioContext();
            if (ctx) {
                isAudioUnlocked = true;
            }
        }

        // Sintesis Pilihan Suara Menggunakan Web Audio API Murni (Zero-Noise, Zero-Distortion & Auto-Suspend)
        function playSipadiSound(soundKey) {
            try {
                if (!soundKey || soundKey === 'mute') return;
                const ctx = getSipadiAudioContext();
                if (!ctx) return;

                // Batalkan timer suspend jika ada sound baru yang dipicu
                if (audioSuspendTimer) {
                    clearTimeout(audioSuspendTimer);
                    audioSuspendTimer = null;
                }

                // Bangunkan audio hardware jika sedang suspended
                if (ctx.state === 'suspended') {
                    ctx.resume().catch(function() {});
                }

                const now = ctx.currentTime;

                // Jika ada audio yang masih berjalan, fade down secara halus (30ms) agar tidak tumpang tindih / clipping
                if (activeMasterGain) {
                    try {
                        activeMasterGain.gain.cancelScheduledValues(now);
                        activeMasterGain.gain.setValueAtTime(activeMasterGain.gain.value, now);
                        activeMasterGain.gain.linearRampToValueAtTime(0, now + 0.03);
                        const prevGain = activeMasterGain;
                        setTimeout(function() {
                            try { prevGain.disconnect(); } catch (e) {}
                        }, 50);
                    } catch (e) {}
                }

                // Master gain untuk audio baru
                const masterGain = ctx.createGain();
                masterGain.gain.setValueAtTime(0.75, now);
                masterGain.connect(ctx.destination);
                activeMasterGain = masterGain;

                let maxDuration = 0.8;

                // Generator nada murni sinusoidal dengan kurva ADSR mulus tanpa klik/letupan/distorsi
                function playCleanTone(freq, startTime, duration, peakVolume) {
                    peakVolume = peakVolume || 0.12;
                    const osc = ctx.createOscillator();
                    const noteGain = ctx.createGain();

                    osc.type = 'sine'; // Pure sine: bebas distorsi harmonik tinggi & desis
                    osc.frequency.setValueAtTime(freq, startTime);

                    // Fade-in mikro halus 10ms (menghilangkan DC-pop)
                    noteGain.gain.setValueAtTime(0, startTime);
                    noteGain.gain.linearRampToValueAtTime(peakVolume, startTime + 0.01);
                    // Peluruhan eksponensial alami ke 0 tanpa diskontinuitas
                    const decayConst = Math.max(0.04, duration / 3.8);
                    noteGain.gain.setTargetAtTime(0, startTime + 0.01, decayConst);

                    osc.connect(noteGain);
                    noteGain.connect(masterGain);

                    osc.start(startTime);
                    osc.stop(startTime + duration + 0.06);
                }

                switch (soundKey) {
                    case 'arpeggio_harmoni': {
                        // Harmoni 4 Nada A-Mayor (A4, C#5, E5, A5)
                        const notes = [440.00, 554.37, 659.25, 880.00];
                        maxDuration = 0.65;
                        notes.forEach(function(freq, idx) {
                            playCleanTone(freq, now + (idx * 0.07), 0.45, 0.11);
                        });
                        break;
                    }
                    case 'chime_elegan': {
                        // Duo-Tone lembut dan jernih (E5, A5)
                        const notes = [659.25, 880.00];
                        maxDuration = 0.75;
                        notes.forEach(function(freq, idx) {
                            playCleanTone(freq, now + (idx * 0.10), 0.55, 0.12);
                        });
                        break;
                    }
                    case 'glass_ping': {
                        // Dentang kaca tunggal frekuensi tinggi bersih (A5 880Hz + harmoni tipis)
                        maxDuration = 0.5;
                        playCleanTone(880.00, now, 0.45, 0.14);
                        playCleanTone(1760.00, now, 0.25, 0.03);
                        break;
                    }
                    case 'marimba_pop': {
                        // Ketukan marimba hangat 3 nada (C5, E5, G5)
                        const notes = [523.25, 659.25, 783.99];
                        maxDuration = 0.5;
                        notes.forEach(function(freq, idx) {
                            playCleanTone(freq, now + (idx * 0.08), 0.25, 0.12);
                        });
                        break;
                    }
                    case 'crystal_bell': {
                        // Genta kristal ganda resonansi jernih
                        maxDuration = 0.75;
                        playCleanTone(1046.50, now, 0.65, 0.12);
                        playCleanTone(1567.98, now, 0.50, 0.05);
                        break;
                    }
                    case 'gentle_harp': {
                        // Petikan harpa lembut beruntun (D5, F#5, A5)
                        const notes = [587.33, 739.99, 880.00];
                        maxDuration = 0.6;
                        notes.forEach(function(freq, idx) {
                            playCleanTone(freq, now + (idx * 0.07), 0.38, 0.11);
                        });
                        break;
                    }
                    case 'radar_pulse': {
                        // Dua denyut radar tegas dan bersih
                        maxDuration = 0.35;
                        playCleanTone(987.77, now, 0.12, 0.13);
                        playCleanTone(987.77, now + 0.11, 0.12, 0.13);
                        break;
                    }
                    case 'digital_blip': {
                        // Nada futuristik halus
                        maxDuration = 0.28;
                        const osc = ctx.createOscillator();
                        const noteGain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(650, now);
                        osc.frequency.exponentialRampToValueAtTime(1150, now + 0.12);
                        noteGain.gain.setValueAtTime(0, now);
                        noteGain.gain.linearRampToValueAtTime(0.12, now + 0.01);
                        noteGain.gain.setTargetAtTime(0, now + 0.01, 0.06);
                        osc.connect(noteGain);
                        noteGain.connect(masterGain);
                        osc.start(now);
                        osc.stop(now + 0.25);
                        break;
                    }
                    case 'warm_calypso': {
                        // Arpeggio 4 nada riang bersemangat (G4, C5, E5, G5)
                        const notes = [392.00, 523.25, 659.25, 783.99];
                        maxDuration = 0.55;
                        notes.forEach(function(freq, idx) {
                            playCleanTone(freq, now + (idx * 0.065), 0.28, 0.11);
                        });
                        break;
                    }
                    case 'classic_desk_bell': {
                        // Lonceng meja resepsionis bersih
                        maxDuration = 0.7;
                        playCleanTone(1200.00, now, 0.55, 0.13);
                        playCleanTone(2400.00, now, 0.35, 0.03);
                        break;
                    }
                    default:
                        break;
                }

                // Jadwalkan fade out master gain ke EXACT 0 sebelum disconnect
                masterGain.gain.setValueAtTime(0.75, now + maxDuration);
                masterGain.gain.linearRampToValueAtTime(0, now + maxDuration + 0.04);

                // Setelah suara selesai: Disconnect node & SUSPEND AudioContext
                // Suspend mematikan saluran stream audio ke hardware sound card sehingga 100% hening tanpa dengung / desis / DAC noise!
                audioSuspendTimer = setTimeout(function() {
                    try {
                        masterGain.disconnect();
                        if (activeMasterGain === masterGain) {
                            activeMasterGain = null;
                        }
                    } catch (e) {}

                    try {
                        if (sipadiAudioCtx && sipadiAudioCtx.state === 'running') {
                            sipadiAudioCtx.suspend().catch(function() {});
                        }
                    } catch (e) {}
                }, Math.ceil((maxDuration + 0.08) * 1000));

            } catch (err) {}
        }
        window.playSipadiSound = playSipadiSound;
        window.playSipadiNotificationChime = function() {
            playSipadiSound(currentSipadiSound);
        };

        const url = @json(route('notifications.count'));
        const bellBadge = document.getElementById('navbar-bell-count');
        const notificationFocus = document.getElementById('navbar-notification-focus');
        const notificationNormal = document.getElementById('navbar-notification-normal');
        const memoHeader = document.getElementById('navbar-memo-count');
        const memoDraftItem = document.getElementById('navbar-memo-draft-item');
        const memoDraftBadge = document.getElementById('navbar-memo-draft-badge');
        const memoDraftText = document.getElementById('navbar-memo-draft-text');
        const memoDraftDivider = document.getElementById('navbar-memo-draft-divider');
        const memoRevisiItem = document.getElementById('navbar-memo-revisi-item');
        const memoRevisiBadge = document.getElementById('navbar-memo-revisi-badge');
        const memoRevisiText = document.getElementById('navbar-memo-revisi-text');
        const memoRevisiDivider = document.getElementById('navbar-memo-revisi-divider');
        const memoPemeriksaItem = document.getElementById('navbar-memo-pemeriksa-item');
        const memoPemeriksaBadge = document.getElementById('navbar-memo-pemeriksa-badge');
        const memoPemeriksaText = document.getElementById('navbar-memo-pemeriksa-text');
        const memoPemeriksaDivider = document.getElementById('navbar-memo-pemeriksa-divider');
        const memoTtdItem = document.getElementById('navbar-memo-ttd-item');
        const memoTtdBadge = document.getElementById('navbar-memo-ttd-badge');
        const memoTtdText = document.getElementById('navbar-memo-ttd-text');
        const memoTtdDivider = document.getElementById('navbar-memo-ttd-divider');
        const memoInfoHeader = document.getElementById('navbar-memo-info-count');
        const memoInfoDivider = document.getElementById('navbar-memo-info-divider');
        const memoDisposisiItem = document.getElementById('navbar-memo-disposisi-item');
        const memoDisposisiBadge = document.getElementById('navbar-memo-disposisi-badge');
        const memoDisposisiText = document.getElementById('navbar-memo-disposisi-text');
        const memoDisposisiDivider = document.getElementById('navbar-memo-disposisi-divider');
        const memoMasukItem = document.getElementById('navbar-memo-masuk-item');
        const memoMasukBadge = document.getElementById('navbar-memo-masuk-badge');
        const memoMasukText = document.getElementById('navbar-memo-masuk-text');
        const memoMasukDivider = document.getElementById('navbar-memo-masuk-divider');
        const memoTembusanItem = document.getElementById('navbar-memo-tembusan-item');
        const memoTembusanBadge = document.getElementById('navbar-memo-tembusan-badge');
        const memoTembusanText = document.getElementById('navbar-memo-tembusan-text');
        const memoTembusanDivider = document.getElementById('navbar-memo-tembusan-divider');
        const memoTembusanDisposisiItem = document.getElementById('navbar-memo-tembusan-disposisi-item');
        const memoTembusanDisposisiBadge = document.getElementById('navbar-memo-tembusan-disposisi-badge');
        const memoTembusanDisposisiText = document.getElementById('navbar-memo-tembusan-disposisi-text');
        const memoTembusanDisposisiDivider = document.getElementById('navbar-memo-tembusan-disposisi-divider');
        const suratHeader = document.getElementById('navbar-surat-count');
        const suratDivider = document.getElementById('navbar-surat-divider');
        const suratDraftItem = document.getElementById('navbar-surat-draft-item');
        const suratDraftBadge = document.getElementById('navbar-surat-draft-badge');
        const suratDraftText = document.getElementById('navbar-surat-draft-text');
        const suratDraftDivider = document.getElementById('navbar-surat-draft-divider');
        const suratRevisiItem = document.getElementById('navbar-surat-revisi-item');
        const suratRevisiBadge = document.getElementById('navbar-surat-revisi-badge');
        const suratRevisiText = document.getElementById('navbar-surat-revisi-text');
        const suratRevisiDivider = document.getElementById('navbar-surat-revisi-divider');
        const suratApproveItem = document.getElementById('navbar-surat-approve-item');
        const suratApproveBadge = document.getElementById('navbar-surat-approve-badge');
        const suratApproveTitle = document.getElementById('navbar-surat-approve-title');
        const suratApproveText = document.getElementById('navbar-surat-approve-text');
        const suratApproveDivider = document.getElementById('navbar-surat-approve-divider');
        const suratFinalisasiItem = document.getElementById('navbar-surat-finalisasi-item');
        const suratFinalisasiBadge = document.getElementById('navbar-surat-finalisasi-badge');
        const suratFinalisasiText = document.getElementById('navbar-surat-finalisasi-text');
        const suratFinalisasiDivider = document.getElementById('navbar-surat-finalisasi-divider');
        const suratTugasHeader = document.getElementById('navbar-surat-tugas-count');
        const suratTugasDivider = document.getElementById('navbar-surat-tugas-divider');
        const suratTugasDraftItem = document.getElementById('navbar-surat-tugas-draft-item');
        const suratTugasDraftBadge = document.getElementById('navbar-surat-tugas-draft-badge');
        const suratTugasDraftText = document.getElementById('navbar-surat-tugas-draft-text');
        const suratTugasDraftDivider = document.getElementById('navbar-surat-tugas-draft-divider');
        const suratTugasApproveItem = document.getElementById('navbar-surat-tugas-approve-item');
        const suratTugasApproveBadge = document.getElementById('navbar-surat-tugas-approve-badge');
        const suratTugasApproveText = document.getElementById('navbar-surat-tugas-approve-text');
        const suratTugasApproveDivider = document.getElementById('navbar-surat-tugas-approve-divider');
        const suratTugasFinalisasiItem = document.getElementById('navbar-surat-tugas-finalisasi-item');
        const suratTugasFinalisasiBadge = document.getElementById('navbar-surat-tugas-finalisasi-badge');
        const suratTugasFinalisasiText = document.getElementById('navbar-surat-tugas-finalisasi-text');
        const suratTugasFinalisasiDivider = document.getElementById('navbar-surat-tugas-finalisasi-divider');
        const suratTugasStatusItem = document.getElementById('navbar-surat-tugas-status-item');
        const suratTugasStatusBadge = document.getElementById('navbar-surat-tugas-status-badge');
        const suratTugasStatusText = document.getElementById('navbar-surat-tugas-status-text');
        const suratTugasStatusDivider = document.getElementById('navbar-surat-tugas-status-divider');
        const suratIncomingHeader = document.getElementById('navbar-surat-incoming-count');
        const suratIncomingDivider = document.getElementById('navbar-surat-incoming-divider');
        const suratMasukItem = document.getElementById('navbar-surat-masuk-item');
        const suratMasukBadge = document.getElementById('navbar-surat-masuk-badge');
        const suratMasukText = document.getElementById('navbar-surat-masuk-text');
        const suratMasukDivider = document.getElementById('navbar-surat-masuk-divider');
        const suratTembusanMasukItem = document.getElementById('navbar-surat-tembusan-masuk-item');
        const suratTembusanMasukBadge = document.getElementById('navbar-surat-tembusan-masuk-badge');
        const suratTembusanMasukText = document.getElementById('navbar-surat-tembusan-masuk-text');
        const suratTembusanMasukDivider = document.getElementById('navbar-surat-tembusan-masuk-divider');
        const suratTembusanDisposisiItem = document.getElementById('navbar-surat-tembusan-disposisi-item');
        const suratTembusanDisposisiBadge = document.getElementById('navbar-surat-tembusan-disposisi-badge');
        const suratTembusanDisposisiText = document.getElementById('navbar-surat-tembusan-disposisi-text');
        const suratTembusanDisposisiDivider = document.getElementById('navbar-surat-tembusan-disposisi-divider');
        const suratDisposisiItem = document.getElementById('navbar-surat-disposisi-item');
        const suratDisposisiBadge = document.getElementById('navbar-surat-disposisi-badge');
        const suratDisposisiText = document.getElementById('navbar-surat-disposisi-text');
        const suratDisposisiItemDivider = document.getElementById('navbar-surat-disposisi-item-divider');
        const noNotif = document.getElementById('navbar-no-notif');
        const noNotifDivider = document.getElementById('navbar-no-notif-divider');

        const sidebarSuratParentBadge = document.getElementById('sidebar-surat-parent-count');
        const sidebarSuratMasukBadge = document.getElementById('sidebar-surat-masuk-count');
        const sidebarSuratTembusanMasukBadge = document.getElementById('sidebar-surat-tembusan-masuk-count');
        const sidebarSuratTembusanDisposisiBadge = document.getElementById('sidebar-surat-tembusan-disposisi-count');
        const sidebarSuratDisposisiMasukBadge = document.getElementById('sidebar-surat-disposisi-masuk-count');
        const sidebarMemorandumParentBadge = document.getElementById('sidebar-memorandum-parent-count');
        const sidebarMemorandumMasukBadge = document.getElementById('sidebar-memorandum-masuk-count');
        const sidebarMemorandumTembusanBadge = document.getElementById('sidebar-memorandum-tembusan-count');
        const sidebarMemorandumDisposisiMasukBadge = document.getElementById('sidebar-memorandum-disposisi-masuk-count');
        const sidebarMemorandumTembusanDisposisiBadge = document.getElementById('sidebar-memorandum-tembusan-disposisi-count');
        const sidebarKotakProsesBadge = document.getElementById('sidebar-kotak-proses-count');
        const sidebarSuratKeluarParentBadge = document.getElementById('sidebar-surat-keluar-parent-count');
        const sidebarSuratKeluarDraftBadge = document.getElementById('sidebar-surat-keluar-draft-count');
        const sidebarSuratKeluarApproveBadge = document.getElementById('sidebar-surat-keluar-approve-count');
        const sidebarSuratKeluarFinalisasiBadge = document.getElementById('sidebar-surat-keluar-finalisasi-count');
        const sidebarSuratKeluarStatusBadge = document.getElementById('sidebar-surat-keluar-status-count');
        const sidebarKotakProsesMemoBadge = document.getElementById('sidebar-kotak-proses-memo-count');
        const sidebarMemorandumDraftBadge = document.getElementById('sidebar-memorandum-draft-count');
        const sidebarMemorandumApproveBadge = document.getElementById('sidebar-memorandum-approve-count');
        const sidebarMemorandumFinalisasiBadge = document.getElementById('sidebar-memorandum-finalisasi-count');

        function parseCount(value) {
            const parsed = parseInt(value, 10);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        function toggleBadge(el, count) {
            if (!el) return;
            el.textContent = String(count);
            if (count > 0) {
                el.style.setProperty('display', 'inline-block', 'important');
            } else {
                el.style.setProperty('display', 'none', 'important');
            }
        }

        function toggle(el, show) {
            if (!el) {
                return;
            }
            if (show) {
                if (el.tagName === 'A' || el.classList.contains('dropdown-item')) {
                    el.style.setProperty('display', 'flex', 'important');
                } else {
                    el.style.setProperty('display', 'block', 'important');
                }
                el.classList.remove('d-none');
            } else {
                el.style.setProperty('display', 'none', 'important');
                el.classList.add('d-none');
            }
        }

        function applyCounts(data) {
            const memoRevisiCount = parseCount(data.memo_revisi);
            const memoDraftCount = parseCount(data.memo_draft);
            const memoPersetujuanCount = parseCount(data.memo_persetujuan);
            const memoTtdCount = parseCount(data.memo_ttd);
            const suratDraftCount = parseCount(data.surat_draft);
            const suratRevisiCount = parseCount(data.surat_revisi);
            const suratPersetujuanCount = parseCount(data.surat_persetujuan);
            const suratPersetujuanMenungguGiliranCount = parseCount(data.surat_persetujuan_menunggu_giliran);
            const suratFinalisasiCount = parseCount(data.surat_finalisasi);
            const suratTugasDraftCount = parseCount(data.surat_tugas_draft);
            const suratTugasPersetujuanCount = parseCount(data.surat_tugas_persetujuan);
            const suratTugasFinalisasiCount = parseCount(data.surat_tugas_finalisasi);
            const suratTugasStatusCount = parseCount(data.surat_tugas_status);
            const suratMasukCount = parseCount(data.surat_masuk);
            const suratDisposisiMasukCount = parseCount(data.surat_disposisi_masuk);
            const suratTembusanMasukCount = parseCount(data.surat_tembusan_masuk);
            const suratTembusanDisposisiCount = parseCount(data.surat_tembusan_disposisi);
            const memorandumMasukCount = parseCount(data.memorandum_masuk);
            const memorandumTembusanCount = parseCount(data.memorandum_tembusan);
            const memorandumTembusanDisposisiCount = parseCount(data.memorandum_tembusan_disposisi);
            const memorandumDisposisiMasukCount = parseCount(data.memorandum_disposisi_masuk);
            const total = parseCount(data.total);
            const displayTotal = total;

            // Pemicu Suara Chime: berbunyi hanya jika ada pertambahan notifikasi baru
            if (previousTotalNotificationCount !== null && displayTotal > previousTotalNotificationCount) {
                playSipadiNotificationChime();
            }
            previousTotalNotificationCount = displayTotal;

            if (bellBadge) {
                bellBadge.textContent = String(displayTotal);
                toggle(bellBadge, displayTotal > 0);
            }

            toggle(notificationFocus, false);
            toggle(notificationNormal, true);

            const memoActionTotal = memoDraftCount + memoRevisiCount + memoPersetujuanCount + memoTtdCount + memorandumDisposisiMasukCount;
            const memoInfoTotal = memorandumMasukCount + memorandumTembusanCount + memorandumTembusanDisposisiCount;
            const memoTotal = memoActionTotal + memoInfoTotal;
            const suratTotal = suratDraftCount + suratRevisiCount + suratPersetujuanCount + suratFinalisasiCount;
            const suratTugasTotal = suratTugasDraftCount + suratTugasPersetujuanCount + suratTugasFinalisasiCount;
            const suratIncomingTotal = suratMasukCount + suratDisposisiMasukCount + suratTembusanMasukCount + suratTembusanDisposisiCount;

            if (memoHeader) {
                memoHeader.textContent = memoTotal + ' Notifikasi Memorandum';
            }
            toggle(memoHeader, memoTotal > 0);

            if (memoInfoHeader) {
                memoInfoHeader.textContent = memoInfoTotal + ' Informasi Memorandum';
            }
            toggle(memoInfoHeader, memoInfoTotal > 0);
            toggle(memoInfoDivider, memoInfoTotal > 0);

            if (memoDraftBadge) {
                memoDraftBadge.textContent = String(memoDraftCount);
            }
            if (memoDraftText) {
                memoDraftText.textContent = memoDraftCount + ' draft';
            }
            toggle(memoDraftItem, memoDraftCount > 0);
            toggle(memoDraftDivider, memoDraftCount > 0);

            if (memoRevisiBadge) {
                memoRevisiBadge.textContent = String(memoRevisiCount);
            }
            if (memoRevisiText) {
                memoRevisiText.textContent = memoRevisiCount + ' memo perlu revisi';
            }
            toggle(memoRevisiItem, memoRevisiCount > 0);
            toggle(memoRevisiDivider, memoRevisiCount > 0);

            if (memoPemeriksaBadge) {
                memoPemeriksaBadge.textContent = String(memoPersetujuanCount);
            }
            if (memoPemeriksaText) {
                memoPemeriksaText.textContent = memoPersetujuanCount + ' memo';
            }
            toggle(memoPemeriksaItem, memoPersetujuanCount > 0);
            toggle(memoPemeriksaDivider, memoPersetujuanCount > 0);

            if (memoTtdBadge) {
                memoTtdBadge.textContent = String(memoTtdCount);
            }
            if (memoTtdText) {
                memoTtdText.textContent = memoTtdCount + ' memo final';
            }
            toggle(memoTtdItem, memoTtdCount > 0);
            toggle(memoTtdDivider, memoTtdCount > 0);

            if (memoDisposisiBadge) {
                memoDisposisiBadge.textContent = String(memorandumDisposisiMasukCount);
            }
            if (memoDisposisiText) {
                memoDisposisiText.textContent = memorandumDisposisiMasukCount + ' disposisi memorandum';
            }
            toggle(memoDisposisiItem, memorandumDisposisiMasukCount > 0);
            toggle(memoDisposisiDivider, memorandumDisposisiMasukCount > 0);

            if (memoMasukBadge) {
                memoMasukBadge.textContent = String(memorandumMasukCount);
            }
            if (memoMasukText) {
                memoMasukText.textContent = memorandumMasukCount + ' memorandum masuk';
            }
            toggle(memoMasukItem, memorandumMasukCount > 0);
            toggle(memoMasukDivider, memorandumMasukCount > 0);

            if (memoTembusanBadge) {
                memoTembusanBadge.textContent = String(memorandumTembusanCount);
            }
            if (memoTembusanText) {
                memoTembusanText.textContent = memorandumTembusanCount + ' tembusan memorandum';
            }
            toggle(memoTembusanItem, memorandumTembusanCount > 0);
            toggle(memoTembusanDivider, memorandumTembusanCount > 0);

            if (memoTembusanDisposisiBadge) {
                memoTembusanDisposisiBadge.textContent = String(memorandumTembusanDisposisiCount);
            }
            if (memoTembusanDisposisiText) {
                memoTembusanDisposisiText.textContent = memorandumTembusanDisposisiCount + ' tembusan disposisi memorandum';
            }
            toggle(memoTembusanDisposisiItem, memorandumTembusanDisposisiCount > 0);
            toggle(memoTembusanDisposisiDivider, memorandumTembusanDisposisiCount > 0);

            const suratAllTotal = suratTotal + suratTugasTotal + suratIncomingTotal;
            if (suratHeader) {
                suratHeader.textContent = suratAllTotal + ' Notifikasi Surat';
            }

            if (suratDraftBadge) {
                suratDraftBadge.textContent = String(suratDraftCount);
            }
            if (suratDraftText) {
                suratDraftText.textContent = suratDraftCount + ' draft';
            }
            toggle(suratDraftItem, suratDraftCount > 0);
            toggle(suratDraftDivider, suratDraftCount > 0);

            if (suratRevisiBadge) {
                suratRevisiBadge.textContent = String(suratRevisiCount);
            }
            if (suratRevisiText) {
                suratRevisiText.textContent = suratRevisiCount + ' revisi';
            }
            toggle(suratRevisiItem, suratRevisiCount > 0);
            toggle(suratRevisiDivider, suratRevisiCount > 0);

            if (suratApproveBadge) {
                suratApproveBadge.textContent = String(suratPersetujuanCount);
            }
            if (suratApproveTitle) {
                suratApproveTitle.textContent = suratPersetujuanMenungguGiliranCount > 0 &&
                    suratPersetujuanMenungguGiliranCount === suratPersetujuanCount
                    ? 'Menunggu Giliran'
                    : 'Menunggu Persetujuan';
            }
            if (suratApproveText) {
                suratApproveText.textContent = suratPersetujuanCount + ' surat keluar';
            }
            toggle(suratApproveItem, suratPersetujuanCount > 0);
            toggle(suratApproveDivider, suratPersetujuanCount > 0);

            if (suratFinalisasiBadge) {
                suratFinalisasiBadge.textContent = String(suratFinalisasiCount);
            }
            if (suratFinalisasiText) {
                suratFinalisasiText.textContent = suratFinalisasiCount + ' surat keluar';
            }
            toggle(suratFinalisasiItem, suratFinalisasiCount > 0);
            toggle(suratFinalisasiDivider, suratFinalisasiCount > 0);

            if (suratTugasDraftBadge) {
                suratTugasDraftBadge.textContent = String(suratTugasDraftCount);
            }
            if (suratTugasDraftText) {
                suratTugasDraftText.textContent = suratTugasDraftCount + ' draft';
            }
            toggle(suratTugasDraftItem, suratTugasDraftCount > 0);
            toggle(suratTugasDraftDivider, suratTugasDraftCount > 0);

            if (suratTugasApproveBadge) {
                suratTugasApproveBadge.textContent = String(suratTugasPersetujuanCount);
            }
            if (suratTugasApproveText) {
                suratTugasApproveText.textContent = suratTugasPersetujuanCount + ' surat tugas';
            }
            toggle(suratTugasApproveItem, suratTugasPersetujuanCount > 0);
            toggle(suratTugasApproveDivider, suratTugasPersetujuanCount > 0);

            if (suratTugasFinalisasiBadge) {
                suratTugasFinalisasiBadge.textContent = String(suratTugasFinalisasiCount);
            }
            if (suratTugasFinalisasiText) {
                suratTugasFinalisasiText.textContent = suratTugasFinalisasiCount + ' surat tugas';
            }
            toggle(suratTugasFinalisasiItem, suratTugasFinalisasiCount > 0);
            toggle(suratTugasFinalisasiDivider, suratTugasFinalisasiCount > 0);

            const showSuratSection = (suratTotal + suratTugasTotal + suratIncomingTotal) > 0;
            toggle(suratHeader, showSuratSection);
            toggle(suratDivider, showSuratSection);

            if (suratMasukBadge) {
                suratMasukBadge.textContent = String(suratMasukCount);
            }
            if (suratMasukText) {
                suratMasukText.textContent = suratMasukCount + ' surat masuk';
            }
            toggle(suratMasukItem, suratMasukCount > 0);
            toggle(suratMasukDivider, suratMasukCount > 0);

            if (suratTembusanMasukBadge) {
                suratTembusanMasukBadge.textContent = String(suratTembusanMasukCount);
            }
            if (suratTembusanMasukText) {
                suratTembusanMasukText.textContent = suratTembusanMasukCount + ' tembusan surat masuk';
            }
            toggle(suratTembusanMasukItem, suratTembusanMasukCount > 0);
            toggle(suratTembusanMasukDivider, suratTembusanMasukCount > 0);

            if (suratTembusanDisposisiBadge) {
                suratTembusanDisposisiBadge.textContent = String(suratTembusanDisposisiCount);
            }
            if (suratTembusanDisposisiText) {
                suratTembusanDisposisiText.textContent = suratTembusanDisposisiCount + ' tembusan disposisi';
            }
            toggle(suratTembusanDisposisiItem, suratTembusanDisposisiCount > 0);
            toggle(suratTembusanDisposisiDivider, suratTembusanDisposisiCount > 0);

            if (suratDisposisiBadge) {
                suratDisposisiBadge.textContent = String(suratDisposisiMasukCount);
            }
            if (suratDisposisiText) {
                suratDisposisiText.textContent = suratDisposisiMasukCount + ' disposisi surat';
            }
            toggle(suratDisposisiItem, suratDisposisiMasukCount > 0);
            toggle(suratDisposisiItemDivider, suratDisposisiMasukCount > 0);

            // Update sidebar badges
            const draftRevisiSidebar = suratDraftCount + suratRevisiCount;
            const suratKeluarSidebar = draftRevisiSidebar + suratPersetujuanCount + suratFinalisasiCount;
            const suratMainSidebar = suratMasukCount + suratDisposisiMasukCount + suratTembusanMasukCount + suratTembusanDisposisiCount;
            const suratTugasSidebar = suratTugasDraftCount + suratTugasPersetujuanCount + suratTugasFinalisasiCount;

            toggleBadge(sidebarSuratParentBadge, suratMainSidebar);
            toggleBadge(sidebarSuratMasukBadge, suratMasukCount);
            toggleBadge(sidebarSuratTembusanMasukBadge, suratTembusanMasukCount);
            toggleBadge(sidebarSuratTembusanDisposisiBadge, suratTembusanDisposisiCount);
            toggleBadge(sidebarSuratDisposisiMasukBadge, suratDisposisiMasukCount);
            toggleBadge(sidebarSuratKeluarDraftBadge, draftRevisiSidebar);
            toggleBadge(sidebarSuratKeluarApproveBadge, suratPersetujuanCount);
            toggleBadge(sidebarSuratKeluarFinalisasiBadge, suratFinalisasiCount);
            toggleBadge(sidebarSuratKeluarStatusBadge, 0);
            toggleBadge(sidebarSuratKeluarParentBadge, suratKeluarSidebar);
            toggleBadge(document.getElementById('sidebar-surat-tugas-draft-count'), suratTugasDraftCount);
            toggleBadge(document.getElementById('sidebar-surat-tugas-approve-count'), suratTugasPersetujuanCount);
            toggleBadge(document.getElementById('sidebar-surat-tugas-finalisasi-count'), suratTugasFinalisasiCount);
            toggleBadge(document.getElementById('sidebar-surat-tugas-status-count'), suratTugasStatusCount);
            toggleBadge(document.getElementById('sidebar-surat-tugas-parent-count'), suratTugasSidebar);

            const draftRevisiMemoSidebar = memoDraftCount + memoRevisiCount;
            const memoWorkflowSidebar = draftRevisiMemoSidebar + memoPersetujuanCount + memoTtdCount;
            const memorandumMainSidebar = memorandumMasukCount + memorandumTembusanCount + memorandumTembusanDisposisiCount + memorandumDisposisiMasukCount;

            toggleBadge(sidebarMemorandumParentBadge, memorandumMainSidebar);
            toggleBadge(sidebarMemorandumMasukBadge, memorandumMasukCount);
            toggleBadge(sidebarMemorandumTembusanBadge, memorandumTembusanCount);
            toggleBadge(sidebarMemorandumDisposisiMasukBadge, memorandumDisposisiMasukCount);
            toggleBadge(sidebarMemorandumTembusanDisposisiBadge, memorandumTembusanDisposisiCount);
            toggleBadge(sidebarMemorandumDraftBadge, draftRevisiMemoSidebar);
            toggleBadge(sidebarMemorandumApproveBadge, memoPersetujuanCount);
            toggleBadge(sidebarMemorandumFinalisasiBadge, memoTtdCount);
            toggleBadge(sidebarKotakProsesMemoBadge, memoWorkflowSidebar);

            const ndDraftCount = parseCount(data.nd_draft);
            const ndRevisiCount = parseCount(data.nd_revisi);
            const ndPersetujuanCount = parseCount(data.nd_persetujuan);
            const ndTtdCount = parseCount(data.nd_ttd);
            const ndMasukCount = parseCount(data.nd_masuk);
            const ndTembusanCount = parseCount(data.nd_tembusan);
            const ndDisposisiMasukCount = parseCount(data.nd_disposisi_masuk);
            const ndDraftSidebar = ndDraftCount + ndRevisiCount;
            const ndWorkflowSidebar = ndDraftSidebar + ndPersetujuanCount + ndTtdCount;
            const ndMainSidebar = ndMasukCount + ndTembusanCount + ndDisposisiMasukCount;
            const ndTotalNotif = ndWorkflowSidebar + ndMainSidebar;

            const ndCountHeader = document.getElementById('navbar-nd-count');
            if (ndCountHeader) {
                ndCountHeader.textContent = ndTotalNotif + ' Notifikasi Nota Dinas';
                toggle(ndCountHeader, ndTotalNotif > 0);
            }
            toggle(document.getElementById('navbar-nd-divider-top'), ndTotalNotif > 0);

            const syncNdRow = (key, count, suffix) => {
                const item = document.getElementById('navbar-nd-' + key + '-item');
                const div = document.getElementById('navbar-nd-' + key + '-divider');
                const badge = document.getElementById('navbar-nd-' + key + '-badge');
                const text = document.getElementById('navbar-nd-' + key + '-text');
                if (badge) badge.textContent = String(count);
                if (text) text.textContent = count + ' ' + suffix;
                toggle(item, count > 0);
                toggle(div, count > 0);
            };
            syncNdRow('draft', ndDraftCount, 'draft');
            syncNdRow('revisi', ndRevisiCount, 'perlu revisi');
            syncNdRow('pemeriksa', ndPersetujuanCount, 'nota dinas');
            syncNdRow('ttd', ndTtdCount, 'nota dinas');
            syncNdRow('masuk', ndMasukCount, 'belum dibaca');
            syncNdRow('tembusan', ndTembusanCount, 'belum dibaca');
            syncNdRow('disposisi', ndDisposisiMasukCount, 'belum dibaca');

            toggleBadge(document.getElementById('sidebar-notadinas-parent-count'), ndMainSidebar);
            toggleBadge(document.getElementById('sidebar-notadinas-masuk-count'), ndMasukCount);
            toggleBadge(document.getElementById('sidebar-notadinas-tembusan-count'), ndTembusanCount);
            toggleBadge(document.getElementById('sidebar-notadinas-disposisi-masuk-count'), ndDisposisiMasukCount);
            toggleBadge(document.getElementById('sidebar-notadinas-draft-count'), ndDraftSidebar);
            toggleBadge(document.getElementById('sidebar-notadinas-approve-count'), ndPersetujuanCount);
            toggleBadge(document.getElementById('sidebar-notadinas-finalisasi-count'), ndTtdCount);
            toggleBadge(document.getElementById('sidebar-kotak-proses-nd-count'), ndWorkflowSidebar);

            const totalKotakProses = memoWorkflowSidebar + ndWorkflowSidebar + suratKeluarSidebar + suratTugasSidebar;
            toggleBadge(sidebarKotakProsesBadge, totalKotakProses);

            const showNoNotif = displayTotal === 0;
            toggle(noNotif, showNoNotif);
            toggle(noNotifDivider, showNoNotif);
        }

        let isPolling = false;

        function poll() {
            // Hindari beban berlebih: jika tab sedang tidak aktif/di-minimize, tunda polling
            if (document.hidden) {
                return;
            }
            if (isPolling) {
                return;
            }
            isPolling = true;

            fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(response) {
                    if (!response.ok) {
                        throw new Error('Failed to fetch notifications');
                    }
                    return response.json();
                })
                .then(applyCounts)
                .catch(function() {})
                .finally(function() {
                    isPolling = false;
                });
        }

        window.refreshSipadiNotifications = poll;

        // Polling perdana saat halaman dimuat
        poll();

        // Polling setiap 30 detik (jauh lebih hemat sumber daya server dibanding 5 detik)
        setInterval(poll, 30000);

        // Jika user kembali membuka tab ini setelah berpindah tab, langsung perbarui
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                poll();
            }
        });

        // ========================================================
        // INTERAKSI & AJAX SUBMIT MODAL SUARA NOTIFIKASI
        // ========================================================
        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('radio-suara-choice')) {
                const allCards = document.querySelectorAll('.suara-card-option');
                allCards.forEach(function(card) {
                    card.classList.remove('border-primary', 'bg-light', 'shadow-sm');
                });
                const parentCard = e.target.closest('.suara-card-option');
                if (parentCard) {
                    parentCard.classList.add('border-primary', 'bg-light', 'shadow-sm');
                }
            }
        });

        const formSuara = document.getElementById('formSuaraNotifikasi');
        if (formSuara) {
            formSuara.addEventListener('submit', function(e) {
                e.preventDefault();
                const btnSimpan = document.getElementById('btnSimpanSuara');
                const alertSuccess = document.getElementById('alertSuaraSuccess');
                const alertError = document.getElementById('alertSuaraError');
                const originalHtml = btnSimpan ? btnSimpan.innerHTML : '';

                if (btnSimpan) {
                    btnSimpan.disabled = true;
                    btnSimpan.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
                }
                if (alertSuccess) alertSuccess.classList.add('d-none');
                if (alertError) alertError.classList.add('d-none');

                const selectedRadio = formSuara.querySelector('input[name="suara_notifikasi"]:checked');
                const selectedSoundVal = selectedRadio ? selectedRadio.value : 'arpeggio_harmoni';
                const defaultCheckbox = formSuara.querySelector('input[name="set_as_default"]');
                const isDefaultVal = (defaultCheckbox && defaultCheckbox.checked) ? 1 : 0;
                const tokenInput = formSuara.querySelector('input[name="_token"]');
                const csrfToken = tokenInput ? tokenInput.value : '';

                fetch(formSuara.getAttribute('action'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        _token: csrfToken,
                        suara_notifikasi: selectedSoundVal,
                        set_as_default: isDefaultVal
                    })
                })
                .then(function(res) {
                    return res.json().then(function(data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function(result) {
                    if (btnSimpan) {
                        btnSimpan.disabled = false;
                        btnSimpan.innerHTML = originalHtml;
                    }
                    if (result.ok && result.data && result.data.status === 'success') {
                        currentSipadiSound = selectedSoundVal;
                        playSipadiSound(currentSipadiSound);

                        // Update tampilan icon & badge di menu navbar secara instan
                        const soundIconEl = document.getElementById('navbarSoundIcon');
                        const soundBadgeEl = document.getElementById('navbarSoundBadge');
                        if (soundIconEl && soundBadgeEl) {
                            if (selectedSoundVal === 'mute') {
                                soundIconEl.className = 'fas fa-volume-mute text-muted mr-2';
                                soundBadgeEl.className = 'badge badge-secondary px-2 py-1 font-weight-normal';
                                soundBadgeEl.textContent = 'Mute';
                            } else {
                                soundIconEl.className = 'fas fa-volume-up text-primary mr-2';
                                soundBadgeEl.className = 'badge badge-primary px-2 py-1 font-weight-normal';
                                soundBadgeEl.textContent = 'Aktif';
                            }
                        }

                        if (alertSuccess) {
                            alertSuccess.classList.remove('d-none');
                            alertSuccess.innerHTML = '<i class="fas fa-check-circle mr-1"></i> ' + (result.data.message || 'Preferensi suara notifikasi berhasil disimpan!');
                        }
                        setTimeout(function() {
                            if (window.jQuery) {
                                window.jQuery('#modalSuaraNotifikasi').modal('hide');
                            }
                        }, 1200);
                    } else {
                        const errMsg = (result.data && result.data.message) ? result.data.message : 'Gagal menyimpan preferensi suara.';
                        if (alertError) {
                            alertError.classList.remove('d-none');
                            alertError.textContent = errMsg;
                        }
                    }
                })
                .catch(function(err) {
                    if (btnSimpan) {
                        btnSimpan.disabled = false;
                        btnSimpan.innerHTML = originalHtml;
                    }
                    if (alertError) {
                        alertError.classList.remove('d-none');
                        alertError.textContent = 'Terjadi kesalahan jaringan atau server saat menyimpan.';
                    }
                });
            });
        }

    })();
</script>
@endpush
@endauth

@auth
@if (($navbarAssignments ?? collect())->count() > 1)
{{-- ================================================= --}}
{{-- MODAL GANTI JABATAN / ASSIGNMENT --}}
{{-- ================================================= --}}
<div class="modal fade" id="modalGantiJabatan" tabindex="-1" role="dialog" aria-labelledby="modalGantiJabatanLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('assignment.select.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalGantiJabatanLabel">
                        <i class="fas fa-user-tag mr-1"></i> Ganti Jabatan
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @foreach ($navbarAssignments as $assignment)
                        @php
                            $jabatan = $assignment->jabatan;
                            $direktorat = $jabatan?->direktorat?->nama_direktorat;
                            $jabatanLabel = $assignment->displayJabatanLabel();
                            $checked = (int) ($currentAssignmentId ?? 0) === (int) $assignment->id
                                || ((int) ($currentAssignmentId ?? 0) <= 0 && $loop->first);
                        @endphp
                        <label class="d-flex align-items-start border rounded p-3 mb-2" style="cursor: pointer;">
                            <input type="radio" name="assignment_id" value="{{ $assignment->id }}" class="mt-1 mr-3" @checked($checked) required>
                            <span>
                                <span class="d-block font-weight-bold text-dark">{{ $jabatanLabel }}</span>
                                @if ($direktorat)
                                    <span class="d-block text-muted font-weight-semibold">{{ $direktorat }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="far fa-check-circle mr-1"></i> Gunakan Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endauth

{{-- ================================================= --}}
{{-- MODAL UBAH PASSWORD --}}
{{-- ================================================= --}}
<div class="modal fade" id="modalUbahPassword" tabindex="-1" role="dialog"
    aria-labelledby="modalUbahPasswordLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('profil.updatePassword') }}" id="formUbahPassword">
                @csrf
                @method('PUT')
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalUbahPasswordLabel">
                        <i class="bi bi-key mr-1"></i> Ubah Password
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="alertPasswordSuccess" class="alert alert-success d-none"></div>
                    <div id="alertPasswordError" class="alert alert-danger d-none"></div>

                    <div class="form-group">
                        <label for="password_lama">Password Lama</label>
                        <input type="password" class="form-control" id="password_lama" name="password_lama"
                            required>
                    </div>
                    <div class="form-group">
                        <label for="password_baru">Password Baru</label>
                        <input type="password" class="form-control" id="password_baru" name="password_baru" required
                            minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="password_baru_confirmation">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" id="password_baru_confirmation"
                            name="password_baru_confirmation" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanPassword">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================================================= --}}
{{-- MODAL NO HP / WHATSAPP & PENGKINIAN KONTAK --}}
{{-- ================================================= --}}
@php
    $navbarUser = auth()->user();
    $rawNavbarHp = trim(str_replace(["\r", "\n"], '', (string) ($navbarUser?->no_hp ?? '')));
    $defaultNavbarHp = ($rawNavbarHp === '0' || $rawNavbarHp === '') ? '' : $rawNavbarHp;
    $defaultNavbarEmail = trim((string) ($navbarUser?->email ?? ''));
@endphp
<div class="modal fade" id="modalNoHp" data-backdrop="static" data-keyboard="true" tabindex="-1" role="dialog" aria-labelledby="modalNoHpLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px; margin: 1.75rem auto;" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 14px; overflow: hidden;">
            <form method="POST" action="{{ route('profil.updateNoHp') }}" id="formNoHp">
                @csrf
                @method('PUT')
                
                {{-- Header Kompak --}}
                <div class="modal-header bg-success text-white py-2 px-3 d-flex align-items-center">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" id="modalNoHpLabel" style="font-size: 1rem;">
                        <i class="fab fa-whatsapp mr-2 fa-lg"></i> Ubah Nomor WhatsApp &amp; Email
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 1.25rem;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {{-- Body Kompak (Bebas Scrollbar) --}}
                <div class="modal-body p-3">
                    <div id="alertHpSuccess" class="alert alert-success d-none py-2 px-3 mb-2" style="font-size: 0.84rem;"></div>
                    <div id="alertHpError" class="alert alert-danger d-none py-2 px-3 mb-2" style="font-size: 0.84rem;"></div>

                    {{-- Banner Narasi Singkat --}}
                    <div class="p-2 px-3 rounded mb-3 border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0; font-size: 0.84rem; line-height: 1.45;">
                        <div class="font-weight-bold text-dark mb-1">
                            Halo, Bpk/Ibu {{ $navbarUser?->nama_karyawan }}
                        </div>
                        <div class="text-muted">
                            Perbarui data kontak Anda untuk menerima notifikasi persuratan resmi SIPADI dan Bot WhatsApp asisten <strong>ASRI</strong>:
                        </div>
                    </div>

                    {{-- Form WhatsApp --}}
                    <div class="form-group mb-2">
                        <label for="no_hp" class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem;">
                            Nomor WhatsApp Aktif <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light text-success font-weight-bold">
                                    <i class="fab fa-whatsapp"></i>
                                </span>
                            </div>
                            <input type="text" class="form-control" id="no_hp" name="no_hp"
                                value="{{ $defaultNavbarHp }}" placeholder="Contoh: 081234567890" required
                                maxlength="20" autocomplete="tel" style="font-size: 0.9rem;">
                        </div>
                        <small class="form-text text-muted mt-1" style="font-size: 0.76rem;">
                            <i class="fas fa-info-circle text-info mr-1"></i> Digunakan untuk notifikasi dokumen &amp; bot ASRI
                        </small>
                    </div>

                    {{-- Form Email --}}
                    <div class="form-group mb-2">
                        <label for="navbar_email" class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem;">
                            Alamat Email Aktif <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light text-primary">
                                    <i class="fas fa-envelope"></i>
                                </span>
                            </div>
                            <input type="email" class="form-control" id="navbar_email" name="email"
                                value="{{ $defaultNavbarEmail }}" placeholder="nama.pegawai@ptsanghyangseri.co.id"
                                maxlength="100" autocomplete="email" style="font-size: 0.9rem;">
                        </div>
                        <small class="form-text text-muted mt-1" style="font-size: 0.76rem;">
                            <i class="fas fa-info-circle text-info mr-1"></i> Digunakan untuk pengiriman dokumen dan korespondensi resmi
                        </small>
                    </div>

                    {{-- Catatan Bantuan IT --}}
                    <div class="text-center text-muted mt-2 pt-2 border-top" style="font-size: 0.76rem; line-height: 1.35;">
                        <i class="fas fa-question-circle text-secondary mr-1"></i> Jika ada nama atau jabatan tidak sesuai, hubungi <strong>IT Aplikasi Development</strong>.
                    </div>
                </div>

                {{-- Footer Kompak --}}
                <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-dismiss="modal" id="btnBatalNoHp">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-sm btn-success px-3 font-weight-bold shadow-sm" id="btnSimpanHp">
                        <i class="fas fa-check-circle mr-1"></i> Simpan &amp; Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================================================= --}}
{{-- MODAL SUARA NOTIFIKASI DINAMIS --}}
{{-- ================================================= --}}
<div class="modal fade" id="modalSuaraNotifikasi" data-backdrop="static" data-keyboard="true" tabindex="-1" role="dialog" aria-labelledby="modalSuaraNotifikasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 540px; margin: 1.75rem auto;" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 14px; overflow: hidden;">
            <form method="POST" action="{{ route('profil.updateSuara') }}" id="formSuaraNotifikasi">
                @csrf
                
                {{-- Header --}}
                <div class="modal-header bg-primary text-white py-2 px-3 d-flex align-items-center">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" id="modalSuaraNotifikasiLabel" style="font-size: 1rem;">
                        <i class="fas fa-volume-up mr-2 fa-lg"></i> Pengaturan Karakter Suara Notifikasi
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 1.25rem;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {{-- Body --}}
                <div class="modal-body p-3">
                    <div id="alertSuaraSuccess" class="alert alert-success d-none py-2 px-3 mb-2" style="font-size: 0.84rem;"></div>
                    <div id="alertSuaraError" class="alert alert-danger d-none py-2 px-3 mb-2" style="font-size: 0.84rem;"></div>

                    {{-- Banner Narasi Singkat --}}
                    <div class="p-2 px-3 rounded mb-3 border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0; font-size: 0.82rem; line-height: 1.45;">
                        <div class="d-flex align-items-center mb-1">
                            <i class="fas fa-info-circle text-primary mr-2"></i>
                            <strong>Pilih Karakter Suara Notifikasi</strong>
                        </div>
                        <div class="text-muted">
                            Karakter suara yang Anda pilih akan berbunyi saat ada dokumen masuk, revisi, disposisi, atau persetujuan baru. Klik tombol <strong>Tes</strong> untuk mendengarkan.
                        </div>
                    </div>

                    {{-- Daftar 11 Pilihan Suara --}}
                    <div class="sipadi-suara-list" style="max-height: 380px; overflow-y: auto; padding-right: 4px;">
                        @foreach ($daftarPilihanSuara as $sKey => $sItem)
                        <div class="p-2 border rounded mb-2 d-flex align-items-center justify-content-between suara-card-option {{ $currentActiveSound === $sKey ? 'border-primary bg-light shadow-sm' : '' }}" style="transition: all 0.15s ease-in-out;" data-sound-key="{{ $sKey }}">
                            <div class="custom-control custom-radio flex-grow-1 mr-2" style="cursor: pointer;">
                                <input type="radio" id="suara_opt_{{ $sKey }}" name="suara_notifikasi" value="{{ $sKey }}" class="custom-control-input radio-suara-choice" {{ $currentActiveSound === $sKey ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-dark mb-0 d-block" for="suara_opt_{{ $sKey }}" style="font-size: 0.86rem; cursor: pointer;">
                                    <i class="{{ $sItem['icon'] }} mr-1"></i> {{ $sItem['label'] }}
                                    <span class="d-block font-weight-normal text-muted" style="font-size: 0.75rem; line-height: 1.25;">
                                        {{ $sItem['desc'] }}
                                    </span>
                                </label>
                            </div>
                            @if ($sKey !== 'mute')
                            <button type="button" class="btn btn-sm btn-outline-primary px-2 py-1 shadow-sm font-weight-bold btn-tes-suara" onclick="playSipadiSound('{{ $sKey }}')" title="Pratinjau Suara" style="font-size: 0.78rem; white-space: nowrap; border-radius: 6px;">
                                <i class="fas fa-volume-up mr-1"></i> Tes
                            </button>
                            @else
                            <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.72rem;">Mute</span>
                            @endif
                        </div>
                        @endforeach
                    </div>

                    {{-- Opsi Khusus Superadmin: Setel Default Sistem --}}
                    @if ($isSuperadmin)
                    <div class="mt-3 pt-2 border-top">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="set_as_default_suara" name="set_as_default" value="1">
                            <label class="custom-control-label font-weight-bold text-dark" for="set_as_default_suara" style="font-size: 0.82rem; cursor: pointer;">
                                <i class="fas fa-globe text-primary mr-1"></i> Terapkan juga sebagai suara default seluruh sistem (Superadmin)
                            </label>
                            <small class="form-text text-muted ml-4" style="font-size: 0.74rem;">
                                Menjadikan pilihan ini sebagai suara notifikasi bawaan untuk akun lain yang belum mengatur preferensi pribadi.
                            </small>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary px-3 font-weight-bold shadow-sm" id="btnSimpanSuara">
                        <i class="fas fa-check-circle mr-1"></i> Simpan Pilihan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================================================= --}}
{{-- MODAL PENCARIAN TERPADU DOKUMEN (COMMAND PALETTE) --}}
{{-- ================================================= --}}
<div class="modal fade" id="globalSearchModal" tabindex="-1" role="dialog" aria-labelledby="globalSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="gsearch-input-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="globalSearchInput" class="gsearch-input-field" placeholder="Ketik nomor atau perihal dokumen..." autocomplete="off">
                <span id="gsearchSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status"></span>
                <button type="button" class="close ml-2" data-dismiss="modal" aria-label="Tutup" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div id="globalSearchResults" class="gsearch-results-box">
                <div class="text-center py-4 text-muted" id="gsearchInitialState">
                    <i class="fas fa-search fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>
                    <span style="font-size: 0.85rem; font-weight: 600;">Pencarian Terpadu Dokumen</span>
                    <p class="small text-muted mb-0">Cari Surat Masuk, Surat Keluar, Memorandum, dan Surat Tugas berdasarkan nomor atau perihal.</p>
                </div>
            </div>

            <div class="gsearch-footer">
                <div>
                    <span class="badge badge-light border mr-1">ESC</span> Tutup
                    <span class="badge badge-light border ml-2 mr-1">Ctrl + K</span> Buka
                </div>
                <div id="gsearchResultCount" class="font-weight-600"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchModal = $('#globalSearchModal');
    var searchInput = document.getElementById('globalSearchInput');
    var resultsBox = document.getElementById('globalSearchResults');
    var spinner = document.getElementById('gsearchSpinner');
    var countBox = document.getElementById('gsearchResultCount');
    var searchTimer = null;

    // Shortcut Ctrl+K / Cmd+K
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            searchModal.modal('show');
        }
    });

    // Fokus ke input saat modal terbuka
    searchModal.on('shown.bs.modal', function() {
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    });

    // Reset input saat modal ditutup
    searchModal.on('hidden.bs.modal', function() {
        if (searchInput) {
            searchInput.value = '';
        }
        if (resultsBox) {
            resultsBox.innerHTML = '<div class="text-center py-4 text-muted" id="gsearchInitialState">' +
                '<i class="fas fa-search fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>' +
                '<span style="font-size: 0.85rem; font-weight: 600;">Pencarian Terpadu Dokumen</span>' +
                '<p class="small text-muted mb-0">Cari Surat Masuk, Surat Keluar, Memorandum, dan Surat Tugas berdasarkan nomor atau perihal.</p>' +
                '</div>';
        }
        if (countBox) countBox.textContent = '';
    });

    // Event input dengan debounce 350ms
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var query = this.value.trim();
            clearTimeout(searchTimer);

            if (query.length < 3) {
                if (spinner) spinner.classList.add('d-none');
                if (countBox) countBox.textContent = '';
                resultsBox.innerHTML = '<div class="text-center py-4 text-muted">' +
                    '<i class="far fa-keyboard fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>' +
                    '<span style="font-size: 0.84rem; font-weight: 600;">Ketik minimal 3 karakter...</span>' +
                    '<p class="small text-muted mb-0">Sistem akan mencari nomor atau perihal dokumen secara otomatis.</p>' +
                    '</div>';
                return;
            }

            if (spinner) spinner.classList.remove('d-none');

            searchTimer = setTimeout(function() {
                fetch('{{ route("search.global") }}?q=' + encodeURIComponent(query), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (spinner) spinner.classList.add('d-none');

                    if (!data.success || !data.results || data.results.length === 0) {
                        resultsBox.innerHTML = '<div class="text-center py-4 text-muted">' +
                            '<i class="far fa-folder-open fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>' +
                            '<span style="font-size: 0.84rem; font-weight: 600;">Tidak ditemukan dokumen</span>' +
                            '<p class="small text-muted mb-0">Tidak ada dokumen dengan nomor atau perihal "' + escapeHtml(query) + '" pada riwayat jabatan Anda.</p>' +
                            '</div>';
                        if (countBox) countBox.textContent = '0 dokumen';
                        return;
                    }

                    if (countBox) countBox.textContent = data.results.length + ' dokumen ditemukan';

                    var html = '';
                    data.results.forEach(function(item) {
                        var badgeClass = item.type_badge_class || 'badge-secondary';
                        var kodeLabel = item.kode_label || 'DOK';
                        var isCompleted = item.is_completed;
                        var statusBadgeStyle = isCompleted
                            ? 'background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;'
                            : 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;';

                        var pejabatHtml = '';
                        if (item.pejabat && item.pejabat !== '-') {
                            pejabatHtml = '<span><i class="fas fa-user-tie text-muted mr-1"></i>' + escapeHtml(item.pejabat) + '</span>';
                        }

                        html += '<a href="' + item.url + '" class="gsearch-item">' +
                            '<div class="gsearch-item-top">' +
                                '<div class="d-flex align-items-center" style="gap: 0.4rem;">' +
                                    '<span class="badge ' + badgeClass + ' gsearch-item-type font-weight-bold" style="letter-spacing: 0.04em;">' +
                                        '[' + escapeHtml(kodeLabel) + '] ' + escapeHtml(item.type_label) +
                                    '</span>' +
                                '</div>' +
                                '<span class="badge px-2 py-1" style="' + statusBadgeStyle + ' font-size: 0.68rem; font-weight: 700; border-radius: 4px;">' + escapeHtml(item.status) + '</span>' +
                            '</div>' +
                            '<div class="d-flex align-items-baseline mb-1" style="gap: 0.4rem;">' +
                                '<i class="fas fa-hashtag text-muted" style="font-size: 0.78rem;"></i>' +
                                '<strong class="gsearch-item-no" style="font-size: 0.88rem; color: #0284c7; word-break: break-all;">' + escapeHtml(item.number) + '</strong>' +
                            '</div>' +
                            '<div class="gsearch-item-subject" style="font-size: 0.84rem; margin-bottom: 0.35rem;">' + escapeHtml(item.subject) + '</div>' +
                            '<div class="gsearch-item-meta" style="font-size: 0.72rem; gap: 0.85rem;">' +
                                '<span><i class="far fa-calendar-alt text-muted mr-1"></i>' + escapeHtml(item.date) + '</span>' +
                                pejabatHtml +
                            '</div>' +
                        '</a>';
                    });

                    resultsBox.innerHTML = html;
                })
                .catch(function(err) {
                    if (spinner) spinner.classList.add('d-none');
                    resultsBox.innerHTML = '<div class="text-center py-4 text-danger">' +
                        '<i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>' +
                        '<span style="font-size: 0.84rem; font-weight: 600;">Gagal memuat hasil pencarian</span>' +
                        '<p class="small text-muted mb-0">Silakan coba beberapa saat lagi.</p>' +
                        '</div>';
                });
            }, 350);
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
});
</script>
