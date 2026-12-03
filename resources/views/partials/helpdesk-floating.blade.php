@if (auth()->check() || ($forceHelpdesk ?? false))
    @php
        $isErrorMode = $errorMode ?? false;
        $helpdeskUser = auth()->user()?->loadMissing([
            'jabatan',
            'direktorat',
            'currentAssignment.jabatan.direktorat',
            'currentAssignment.assignmentType',
        ]);
        $helpdeskAssignment = $helpdeskUser?->currentAssignment;
        $helpdeskNama = $helpdeskUser?->nama_karyawan ?: '-';
        $helpdeskJabatan = $helpdeskAssignment?->displayJabatanLabel()
            ?: ($helpdeskUser?->jabatan?->nama_jabatan ?: '-');
        $helpdeskUnit = $helpdeskAssignment?->jabatan?->direktorat?->nama_direktorat
            ?: ($helpdeskUser?->direktorat?->nama_direktorat ?: '-');
    @endphp

    <style>
        /*
        |--------------------------------------------------------------------------
        | SIPADI ASSISTANT
        | FLOATING POSITION - DESKTOP
        |--------------------------------------------------------------------------
        |
        | Mengatur posisi robot assistant pada desktop.
        | Naikkan nilai bottom jika terlalu dekat footer.
        | Kurangi nilai bottom jika ingin lebih ke bawah.
        |
        */
        .sipadi-helpdesk-float {
            position: fixed;

            /* Jarak dari kanan layar */
            right: 24px;

            /* Desktop: posisi floating dibuat lebih rendah agar tidak terlihat menempel ke card dashboard */
            /* Posisi vertikal desktop */
            bottom: 30px;

            z-index: 1040;
        }

        .sipadi-helpdesk-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
            padding: 0;
            border: none;
            background: transparent;
            line-height: 1;
            box-shadow: none;
            transition: all .2s ease;
        }

        .sipadi-helpdesk-button:hover,
        .sipadi-helpdesk-button:focus {
            background: transparent;
            box-shadow: none;
            transform: scale(1.05);
        }

        .sipadi-helpdesk-button:focus {
            outline: 3px solid rgba(132, 199, 37, .35);
            outline-offset: 3px;
        }

        /*
        |--------------------------------------------------------------------------
        | ROBOT SIZE - DESKTOP
        |--------------------------------------------------------------------------
        |
        | Mengatur ukuran gambar robot pada desktop.
        |
        */
        .sipadi-helpdesk-button-icon {
            display: block;

            /* Ukuran robot desktop */
            width: 170px;

            height: auto;
            object-fit: contain;
            filter: drop-shadow(
                0 4px 12px rgba(0, 0, 0, .20)
            );
        }

        .sipadi-helpdesk-panel {
            position: fixed;
            right: 24px;
            bottom: 82px;
            z-index: 1041;
            width: 336px;
            max-width: calc(100vw - 32px);
            overflow: hidden;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 18px 44px rgba(15, 23, 42, .2);
            transform: translateY(8px);
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease, transform .18s ease;
        }

        .sipadi-helpdesk-panel.sipadi-helpdesk-is-open {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        .sipadi-helpdesk-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 14px;
            background: #0067AC;
            color: #fff;
        }

        .sipadi-helpdesk-panel-brand {
            display: inline-flex;
            align-items: center;
            min-width: 0;
            font-size: 15px;
            font-weight: 700;
        }

        .sipadi-helpdesk-panel-icon {
            width: 56px;
            height: 56px;
            margin-right: 12px;
            object-fit: contain;
        }

        .sipadi-helpdesk-panel-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .14);
            color: #fff;
            font-size: 18px;
            line-height: 1;
        }

        .sipadi-helpdesk-panel-close:hover,
        .sipadi-helpdesk-panel-close:focus {
            background: rgba(255, 255, 255, .22);
            color: #fff;
            outline: none;
        }

        .sipadi-helpdesk-panel-body {
            padding: 16px;
        }

        .sipadi-helpdesk-message {
            display: inline-block;
            max-width: 92%;
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            background: #f3f8fc;
            color: #314155;
            font-size: 13px;
            line-height: 1.45;
        }

        .sipadi-helpdesk-choice-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 9px;
        }

        .sipadi-helpdesk-choice {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 42px;
            padding: 10px 12px;
            border: 1px solid #d9e2ec;
            border-radius: 8px;
            background: #fff;
            color: #314155;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            transition: border-color .16s ease, color .16s ease, background-color .16s ease;
        }

        .sipadi-helpdesk-choice:hover,
        .sipadi-helpdesk-choice:focus {
            border-color: #0067AC;
            background: #f7fbff;
            color: #0067AC;
            outline: none;
        }

        .sipadi-helpdesk-choice i {
            color: #84C725;
        }

        .sipadi-helpdesk-view {
            display: none;
        }

        .sipadi-helpdesk-view.sipadi-helpdesk-is-active {
            display: block;
        }

        .sipadi-helpdesk-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 12px;
            padding: 0;
            border: 0;
            background: transparent;
            color: #0067AC;
            font-size: 13px;
            font-weight: 600;
        }

        .sipadi-helpdesk-back:hover,
        .sipadi-helpdesk-back:focus {
            color: #00558f;
            outline: none;
        }

        .sipadi-helpdesk-status-form label {
            color: #314155;
            font-size: 13px;
            font-weight: 600;
        }

        .sipadi-helpdesk-status-form .form-control {
            border-color: #d9e2ec;
            border-radius: 6px;
            font-size: 13px;
        }

        .sipadi-helpdesk-status-action {
            background: #0067AC;
            border-color: #0067AC;
            font-size: 13px;
            font-weight: 600;
        }

        .sipadi-helpdesk-error-info {
            margin-top: 10px;
            padding: 12px;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            background: #fff3cd;
            color: #856404;
            font-size: 13px;
            line-height: 1.45;
        }

        .sipadi-helpdesk-error-info-title {
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: 700;
        }

        .sipadi-helpdesk-error-info-label {
            margin-top: 8px;
            font-weight: 700;
        }

        .sipadi-helpdesk-modal .modal-content {
            border: 0;
            border-radius: 8px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .18);
        }

        .sipadi-helpdesk-modal .modal-header {
            align-items: center;
            border-bottom: 1px solid #e9eef3;
            background: #0067AC;
            color: #fff;
            border-radius: 8px 8px 0 0;
        }

        .sipadi-helpdesk-title-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            margin-right: 8px;
            border-radius: 50%;
            background: rgba(132, 199, 37, .22);
            color: #fff;
        }

        .sipadi-helpdesk-modal .modal-title {
            display: flex;
            align-items: center;
            font-size: 16px;
            font-weight: 700;
        }

        .sipadi-helpdesk-modal .close {
            color: #fff;
            opacity: .9;
            text-shadow: none;
        }

        .sipadi-helpdesk-section-label {
            margin-bottom: 10px;
            color: #0067AC;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .sipadi-helpdesk-modal label {
            color: #314155;
            font-size: 13px;
            font-weight: 600;
        }

        .sipadi-helpdesk-modal .form-control {
            border-color: #d9e2ec;
            border-radius: 6px;
            font-size: 13px;
        }

        .sipadi-helpdesk-modal .form-control:focus {
            border-color: #0067AC;
            box-shadow: 0 0 0 .2rem rgba(0, 103, 172, .12);
        }

        .sipadi-helpdesk-modal .form-control[readonly] {
            background: #f7fafc;
            color: #52616f;
        }

        .sipadi-helpdesk-accent {
            width: 42px;
            height: 3px;
            margin-bottom: 14px;
            border-radius: 999px;
            background: #84C725;
        }

        .sipadi-helpdesk-submit {
            background: #0067AC;
            border-color: #0067AC;
            font-weight: 600;
        }

        .sipadi-helpdesk-submit:hover,
        .sipadi-helpdesk-submit:focus {
            background: #00558f;
            border-color: #00558f;
        }

        @media (max-width: 767.98px) {
            /*
            |--------------------------------------------------------------------------
            | FLOATING POSITION - MOBILE
            |--------------------------------------------------------------------------
            |
            | Jangan terlalu rendah agar tidak menutupi bottom navigation.
            |
            */
            .sipadi-helpdesk-float {
                right: 20px;
                bottom: 45px;
            }

            .sipadi-helpdesk-panel {
                right: 16px;
                bottom: 144px;
                width: calc(100vw - 32px);
            }

            .sipadi-helpdesk-button {
                width: auto;
                height: auto;
                box-shadow: none;
            }

            /*
            |--------------------------------------------------------------------------
            | ROBOT SIZE - MOBILE
            |--------------------------------------------------------------------------
            */
            .sipadi-helpdesk-button-icon {
                width: 120px;
                height: auto;
            }

            .sipadi-helpdesk-modal .modal-dialog {
                margin: 12px;
            }
        }
    </style>

    <div class="sipadi-helpdesk-float">
        <button type="button" class="sipadi-helpdesk-button" id="sipadiHelpdeskToggle"
            aria-controls="sipadiHelpdeskPanel" aria-expanded="false" aria-label="SIPADI Assistant">
            <img src="{{ asset('images/helpdesk_ai.png') }}" alt="" class="sipadi-helpdesk-button-icon">
        </button>
    </div>

    <div class="sipadi-helpdesk-panel" id="sipadiHelpdeskPanel" aria-hidden="true">
        <div class="sipadi-helpdesk-panel-header">
            <div class="sipadi-helpdesk-panel-brand">
                <img src="{{ asset('images/helpdesk2.png') }}" alt="" class="sipadi-helpdesk-panel-icon">
                <span>SIPADI Assistant</span>
            </div>
            <button type="button" class="sipadi-helpdesk-panel-close" id="sipadiHelpdeskClose" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="sipadi-helpdesk-panel-body">
            <div class="sipadi-helpdesk-view sipadi-helpdesk-is-active" data-sipadi-helpdesk-view="menu">
                <div class="sipadi-helpdesk-message">Halo, ada yang bisa dibantu?</div>
                <div class="sipadi-helpdesk-choice-grid">
                    <button type="button" class="sipadi-helpdesk-choice" id="sipadiHelpdeskOpenTicket">
                        <span>Open Ticket</span>
                        <i class="fas fa-ticket-alt" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="sipadi-helpdesk-choice" id="sipadiHelpdeskStatusMenu">
                        <span>Cek Status Ticket</span>
                        <i class="fas fa-search" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="sipadi-helpdesk-view" data-sipadi-helpdesk-view="status">
                <button type="button" class="sipadi-helpdesk-back" data-sipadi-helpdesk-back>
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </button>
                <div class="sipadi-helpdesk-message">Masukkan nomor ticket untuk melihat status.</div>
                <form class="sipadi-helpdesk-status-form" id="sipadiHelpdeskStatusForm">
                    <div class="form-group">
                        <label for="sipadiHelpdeskNomorTicket">Nomor Ticket</label>
                        <input type="text" class="form-control" id="sipadiHelpdeskNomorTicket"
                            placeholder="Contoh: HD-0001">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block sipadi-helpdesk-status-action">
                        Cek Status
                    </button>
                </form>
            </div>

            @if ($isErrorMode)
                <div class="sipadi-helpdesk-view" data-sipadi-helpdesk-view="error">
                    <button type="button" class="sipadi-helpdesk-back" id="sipadiHelpdeskErrorBack">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i>
                        Kembali ke Halaman Sebelumnya
                    </button>
                    <div class="sipadi-helpdesk-error-info">
                        <div class="sipadi-helpdesk-error-info-title">⚠ Error Terdeteksi</div>
                        <div class="sipadi-helpdesk-error-info-label">Halaman:</div>
                        <div id="sipadiHelpdeskErrorPath">-</div>
                        <div class="sipadi-helpdesk-error-info-label">Status:</div>
                        <div>404 Not Found</div>
                        <div class="mt-2">
                            Silakan screenshot halaman ini dan laporkan kepada Administrator SIPADI.
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if (! $isErrorMode)
        <div class="modal fade sipadi-helpdesk-modal" id="sipadiHelpdeskModal" tabindex="-1" role="dialog"
            aria-labelledby="sipadiHelpdeskModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form id="sipadiHelpdeskForm" enctype="multipart/form-data">
                        <div class="modal-header">
                            <h5 class="modal-title" id="sipadiHelpdeskModalLabel">
                                <span class="sipadi-helpdesk-title-icon">
                                    <i class="fas fa-headset" aria-hidden="true"></i>
                                </span>
                                Buat Ticket Helpdesk
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="modal-body">
                            <div class="sipadi-helpdesk-section-label">Data Pelapor</div>
                            <div class="sipadi-helpdesk-accent"></div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="sipadiHelpdeskNama">Nama User Login</label>
                                    <input type="text" class="form-control" id="sipadiHelpdeskNama"
                                        value="{{ $helpdeskNama }}" readonly>
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="sipadiHelpdeskJabatan">Jabatan</label>
                                    <input type="text" class="form-control" id="sipadiHelpdeskJabatan"
                                        value="{{ $helpdeskJabatan }}" readonly>
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="sipadiHelpdeskUnit">Unit/Direktorat</label>
                                    <input type="text" class="form-control" id="sipadiHelpdeskUnit"
                                        value="{{ $helpdeskUnit }}" readonly>
                                </div>
                            </div>

                            <div class="sipadi-helpdesk-section-label mt-2">Detail Kendala</div>
                            <div class="sipadi-helpdesk-accent"></div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="sipadiHelpdeskKategori">Kategori Kendala</label>
                                    <select class="form-control" id="sipadiHelpdeskKategori" name="kategori_kendala">
                                        <option value="">Pilih kategori</option>
                                        <option>Akses/Login</option>
                                        <option>Surat Masuk</option>
                                        <option>Surat Keluar</option>
                                        <option>Memorandum</option>
                                        <option>Disposisi</option>
                                        <option>Lainnya</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="sipadiHelpdeskPrioritas">Prioritas</label>
                                    <select class="form-control" id="sipadiHelpdeskPrioritas" name="prioritas">
                                        <option value="">Pilih prioritas</option>
                                        <option value="biasa">Biasa</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="sipadiHelpdeskJudul">Judul Kendala</label>
                                <input type="text" class="form-control" id="sipadiHelpdeskJudul" name="judul_kendala"
                                    placeholder="Ringkas kendala yang dialami">
                            </div>

                            <div class="form-group">
                                <label for="sipadiHelpdeskDeskripsi">Deskripsi Kendala</label>
                                <textarea class="form-control" id="sipadiHelpdeskDeskripsi" name="deskripsi_kendala" rows="4"
                                    placeholder="Tuliskan detail kendala, langkah yang dilakukan, atau pesan error yang muncul"></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="sipadiHelpdeskLampiran">Upload Lampiran</label>
                                    <input type="file" class="form-control" id="sipadiHelpdeskLampiran"
                                        name="lampiran">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="sipadiHelpdeskHalaman">Halaman Saat Ini</label>
                                    <input type="text" class="form-control" id="sipadiHelpdeskHalaman"
                                        name="halaman_saat_ini" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary sipadi-helpdesk-submit">
                                <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i>
                                Kirim Ticket
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var isErrorMode = @json($isErrorMode);
            var form = document.getElementById('sipadiHelpdeskForm');
            var toggleButton = document.getElementById('sipadiHelpdeskToggle');
            var panel = document.getElementById('sipadiHelpdeskPanel');
            var closeButton = document.getElementById('sipadiHelpdeskClose');
            var openTicketButton = document.getElementById('sipadiHelpdeskOpenTicket');
            var statusMenuButton = document.getElementById('sipadiHelpdeskStatusMenu');
            var statusForm = document.getElementById('sipadiHelpdeskStatusForm');
            var halamanInput = document.getElementById('sipadiHelpdeskHalaman');
            var errorPath = document.getElementById('sipadiHelpdeskErrorPath');
            var errorBackButton = document.getElementById('sipadiHelpdeskErrorBack');
            var views = document.querySelectorAll('[data-sipadi-helpdesk-view]');
            var backButtons = document.querySelectorAll('[data-sipadi-helpdesk-back]');

            function syncCurrentPath() {
                if (halamanInput) {
                    halamanInput.value = window.location.pathname || '/';
                }

                if (errorPath) {
                    errorPath.textContent = window.location.pathname || '/';
                }
            }

            function setPanelOpen(isOpen) {
                if (!panel || !toggleButton) {
                    return;
                }

                panel.classList.toggle('sipadi-helpdesk-is-open', isOpen);
                panel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
                toggleButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

                if (isOpen) {
                    showView('menu');
                }
            }

            function showView(name) {
                Array.prototype.forEach.call(views, function(view) {
                    view.classList.toggle('sipadi-helpdesk-is-active', view.getAttribute('data-sipadi-helpdesk-view') === name);
                });
            }

            syncCurrentPath();

            if (toggleButton) {
                toggleButton.addEventListener('click', function() {
                    setPanelOpen(!(panel && panel.classList.contains('sipadi-helpdesk-is-open')));
                });
            }

            if (closeButton) {
                closeButton.addEventListener('click', function() {
                    setPanelOpen(false);
                });
            }

            if (openTicketButton) {
                openTicketButton.addEventListener('click', function() {
                    syncCurrentPath();
                    setPanelOpen(false);

                    if (isErrorMode) {
                        setPanelOpen(true);
                        showView('error');
                        return;
                    }

                    if (window.jQuery) {
                        $('#sipadiHelpdeskModal').modal('show');
                    }
                });
            }

            if (statusMenuButton) {
                statusMenuButton.addEventListener('click', function() {
                    showView('status');
                });
            }

            Array.prototype.forEach.call(backButtons, function(button) {
                button.addEventListener('click', function() {
                    showView('menu');
                });
            });

            if (errorBackButton) {
                errorBackButton.addEventListener('click', function() {
                    if (window.history.length > 1) {
                        window.history.back();
                    } else {
                        window.location.href = '/dashboard';
                    }
                });
            }

            if (statusForm) {
                statusForm.addEventListener('submit', function(event) {
                    event.preventDefault();

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            icon: 'info',
                            title: 'Preview UI',
                            text: 'Fitur cek status ticket belum aktif. Ini masih preview UI.',
                            confirmButtonColor: '#0067AC'
                        });
                    } else {
                        alert('Fitur cek status ticket belum aktif. Ini masih preview UI.');
                    }
                });
            }

            if (window.jQuery) {
                $('#sipadiHelpdeskModal').on('show.bs.modal', syncCurrentPath);
            }

            if (form) {
                form.addEventListener('submit', function(event) {
                    event.preventDefault();

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Preview UI berhasil. Ticket belum disimpan.',
                            confirmButtonColor: '#0067AC'
                        });
                    } else {
                        alert('Preview UI berhasil. Ticket belum disimpan.');
                    }

                    if (window.jQuery) {
                        $('#sipadiHelpdeskModal').modal('hide');
                    }
                });
            }
        });
    </script>
@endif
