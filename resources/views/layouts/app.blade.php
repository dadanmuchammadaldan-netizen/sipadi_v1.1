<!DOCTYPE html>
<html lang="id" translate="no" class="notranslate">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <title>@yield('title', 'SIPADI SHS')</title>


    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}?v=5">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon.png') }}?v=5">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=5">
    <link rel="apple-touch-icon" href="{{ asset('images/APK/apple-icon-180x180.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#15803d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIPADI">

    <!-- Bootstrap 4 -->
    <link href="{{ asset('adminshs/vendor/css/bootstrap.min.css') }}?v={{ filemtime(public_path('adminshs/vendor/css/bootstrap.min.css')) }}" rel="stylesheet" />
    <!-- AdminLTE -->
    <link href="{{ asset('adminshs/vendor/css/adminlte.min.css') }}?v={{ filemtime(public_path('adminshs/vendor/css/adminlte.min.css')) }}" rel="stylesheet" />
    <!-- Select2 -->
    <link href="{{ asset('adminshs/vendor/css/select2.min.css') }}" rel="stylesheet" />
    <!-- Icons -->
    <link href="{{ asset('adminshs/vendor/css/bootstrap-icons.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('adminshs/vendor/css/fontawesome.min.css') }}" />
    <!-- Font Poppins (lokal) -->
    <link href="{{ asset('adminshs/vendor/css/poppins.css') }}?v={{ filemtime(public_path('adminshs/vendor/css/poppins.css')) }}" rel="stylesheet">
    <!-- Font Poppins (Google Fonts CDN) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('adminshs/vendor/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminshs/vendor/css/responsive.bootstrap4.min.css') }}">

    <!-- SIPADI Custom Global -->
    <link rel="stylesheet"
        href="{{ asset('App/css/app-custom.css') }}?v={{ filemtime(public_path('App/css/app-custom.css')) }}">

    <!-- Custom Per Halaman -->
    @stack('styles')

    <!-- Memaksa Poppins Global jika app-custom.css ter-cache -->
    <style>
        .sipadi-global-flash {
            margin-left: 1rem;
            margin-right: 1rem;
        }

        /* Keep labels and colons aligned in the shared three-tab letter details. */
        .surat-detail-info-card .surat-masuk-label,
        .surat-detail-info-card .surat-info-label {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0;
        }

        .surat-detail-info-card .surat-masuk-label::after,
        .surat-detail-info-card .surat-info-label::after {
            content: ":";
            flex: 0 0 auto;
            margin-left: auto;
        }

        html, body, .wrapper, .content-wrapper, .main-header, .main-sidebar, .main-footer, .navbar, .content, .content-header,
        h1, h2, h3, h4, h5, h6, p, span, small, label, a, li, td, th, input, textarea, select, button,
        .card, .table, .form-control, .btn, .badge {
            font-family: 'Poppins' !important;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-responsive > table,
        .table-responsive .table {
            min-width: 900px;
        }

        @media (min-width: 1280px) {
            .kotakproses-density-trial .content-wrapper {
                zoom: 1;
            }

            .kotakproses-density-trial .content-wrapper .content > .container-fluid,
            .kotakproses-density-trial .content-wrapper .content-header > .container-fluid {
                padding-left: 0.95rem;
                padding-right: 0.75rem;
            }

            .kotakproses-density-trial .content-wrapper .content {
                padding-top: 0.85rem;
            }

            .kotakproses-density-trial .content-wrapper .content-header {
                padding-top: 0.85rem;
                padding-bottom: 0.55rem;
            }

            .kotakproses-density-trial .content-wrapper .card {
                border-radius: 0.45rem;
            }
        }

        /* =========================================================
           SIPADI CUSTOM LOADER CARD (NONAKTIF - UJI COBA TANPA POPUP LOADING)
           ========================================================= */
        .dataTables_wrapper {
            position: relative;
        }

        .dataTables_wrapper .dataTables_processing,
        div.dataTables_wrapper div.dataTables_processing {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
            height: 0 !important;
            min-height: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
        }

        .sipadi-custom-loader {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
            width: 100%;
        }

        .sipadi-loader-stage {
            position: relative;
            width: 180px;
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
        }

        .sipadi-doc-paper {
            position: relative;
            z-index: 5;
            width: 64px;
            height: 80px;
            background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
            border-radius: 10px;
            border: 2px solid #bfdbfe;
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.22),
                        0 4px 6px -2px rgba(59, 130, 246, 0.1);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding: 22px 10px 10px 10px;
            animation: sipadiPaperFloat 2.6s ease-in-out infinite;
        }

        .sipadi-doc-corner {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 20px;
            height: 20px;
            background: #dbeafe;
            border-bottom-left-radius: 8px;
            border-left: 2px solid #bfdbfe;
            border-bottom: 2px solid #bfdbfe;
            box-shadow: -2px 2px 4px rgba(37, 99, 235, 0.08);
            border-top-right-radius: 9px;
        }

        .sipadi-doc-corner::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 0;
            height: 0;
            border-style: solid;
            border-width: 0 18px 18px 0;
            border-color: transparent #ffffff transparent transparent;
        }

        .sipadi-doc-line {
            height: 4px;
            background: #93c5fd;
            border-radius: 4px;
            margin-bottom: 5px;
        }
        .sipadi-doc-line.l-1 { width: 75%; background: #60a5fa; }
        .sipadi-doc-line.l-2 { width: 88%; background: #93c5fd; }
        .sipadi-doc-line.l-3 { width: 55%; background: #bfdbfe; }

        .sipadi-doc-shadow {
            position: absolute;
            bottom: 2px;
            width: 56px;
            height: 9px;
            background: radial-gradient(ellipse at center, rgba(37, 99, 235, 0.28) 0%, rgba(37, 99, 235, 0) 70%);
            border-radius: 50%;
            z-index: 1;
            animation: sipadiShadowScale 2.6s ease-in-out infinite;
        }

        .sipadi-speed-lines {
            position: absolute;
            left: 10px;
            top: 36px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            z-index: 4;
        }

        .sipadi-speed-bar {
            height: 4.5px;
            border-radius: 8px;
            background: linear-gradient(90deg, rgba(147, 197, 253, 0) 0%, rgba(96, 165, 250, 0.85) 100%);
            animation: sipadiSpeedDash 1.8s ease-in-out infinite;
        }
        .sipadi-speed-bar:nth-child(1) { width: 30px; animation-delay: 0s; }
        .sipadi-speed-bar:nth-child(2) { width: 40px; animation-delay: 0.22s; }
        .sipadi-speed-bar:nth-child(3) { width: 24px; animation-delay: 0.4s; }

        .sipadi-floating-orb {
            position: absolute;
            border-radius: 50%;
            z-index: 6;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.12));
        }
        .sipadi-floating-orb.orb-1 { width: 12px; height: 12px; background: linear-gradient(135deg, #34d399, #059669); left: 48px; top: 26px; animation: sipadiOrbFloat1 3s ease-in-out infinite; }
        .sipadi-floating-orb.orb-2 { width: 10px; height: 10px; background: linear-gradient(135deg, #38bdf8, #0284c7); left: 52px; bottom: 20px; animation: sipadiOrbFloat2 2.5s ease-in-out infinite; }
        .sipadi-floating-orb.orb-3 { width: 14px; height: 14px; background: linear-gradient(135deg, #10b981, #047857); right: 36px; top: 28px; animation: sipadiOrbFloat3 3.2s ease-in-out infinite; }
        .sipadi-floating-orb.orb-4 { width: 13px; height: 13px; background: linear-gradient(135deg, #34d399, #10b981); right: 42px; bottom: 18px; animation: sipadiOrbFloat4 2.8s ease-in-out infinite; }

        .sipadi-loader-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin-top: 4px;
            letter-spacing: -0.01em;
            white-space: nowrap;
        }

        .sipadi-loader-subtitle {
            font-size: 0.85rem;
            font-weight: 500;
            color: #64748b;
            margin-top: 4px;
            white-space: nowrap;
        }

        @keyframes sipadiPaperFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        @keyframes sipadiShadowScale { 0%, 100% { transform: scale(1); opacity: 0.8; } 50% { transform: scale(0.72); opacity: 0.4; } }
        @keyframes sipadiSpeedDash { 0%, 100% { transform: translateX(0); opacity: 0.6; } 50% { transform: translateX(6px); opacity: 1; } }
        @keyframes sipadiOrbFloat1 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-3px, -5px); } }
        @keyframes sipadiOrbFloat2 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(3px, 4px); } }
        @keyframes sipadiOrbFloat3 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(4px, -6px); } }
        @keyframes sipadiOrbFloat4 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-2px, 3px); } }
    </style>
    <script>
        window.SIPADI_USER_ID = {{ auth()->id() ?? 'null' }};
    </script>
    @vite(['resources/js/app.js'])
</head>



@php
    $isKotakProsesDensityTrial = request()->routeIs(
        'kotakproses.*',
        'memorandum.status',
        'memorandum.status.*',
        'memorandum.persetujuan',
        'memorandum.persetujuan.*',
        'memorandum.pemeriksa',
        'memorandum.pemeriksa.*',
        'memorandum.penandatangan',
        'memorandum.penandatangan.*',
        'memorandum.finalisasi',
        'memorandum.finalisasi.*'
    );
@endphp

<body class="hold-transition sidebar-mini layout-fixed sipadi-app-density {{ $isKotakProsesDensityTrial ? 'kotakproses-density-trial' : '' }}">
    <div class="wrapper">

        @include('partials.navbar')

        @include('partials.sidebar')

        <div class="content-wrapper">
            @if (session('error'))
                <div class="alert alert-danger fade show sipadi-global-flash">
                    <strong>Error:</strong> {{ session('error') }}
                </div>
            @endif

            @if (session('success') && !request()->routeIs('memorandum.penandatangan'))
                <div class="alert alert-success fade show sipadi-global-flash">
                    <strong>Sukses:</strong> {{ session('success') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning fade show sipadi-global-flash" style="font-size: 15px; font-weight: 500;">
                    <i class="fas fa-exclamation-circle mr-2"></i><strong>Perhatian:</strong> {{ session('warning') }}
                </div>
            @endif
            @if (session('info'))
                <div class="alert alert-info fade show sipadi-global-flash">
                    <strong>Info:</strong> {{ session('info') }}
                </div>
            @endif
            @yield('content')

        </div>
        @include('partials.footer')
    </div>

    <!-- JS -->
    <script src="{{ asset('adminshs/vendor/js/jquery.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/select2.min.js') }}"></script>
    <!-- AdminLTE -->
    <script src="{{ asset('adminshs/vendor/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('adminshs/vendor/js/responsive.bootstrap4.min.js') }}"></script>
    <script>
        $(function() {
            if ($.fn.dataTable) {
                const sipadiDatePre = function(data) {
                    if (data === null || data === undefined) {
                        return 0;
                    }

                    const text = $('<div>').html(String(data)).text().replace(/\s+/g, ' ').trim();
                    if (text === '' || text === '-') {
                        return 0;
                    }

                    const match = text.match(/^(\d{2})-\s*(\d{2})-\s*(\d{4})(?:\s+(\d{2}):(\d{2})(?::(\d{2}))?)?/);
                    if (!match) {
                        return 0;
                    }

                    const day = match[1];
                    const month = match[2];
                    const year = match[3];
                    const hour = match[4] || '00';
                    const minute = match[5] || '00';
                    const second = match[6] || '00';

                    return parseInt(year + month + day + hour + minute + second, 10);
                };

                $.fn.dataTable.ext.type.detect.unshift(function(data) {
                    if (data === null || data === undefined) {
                        return null;
                    }

                    const text = $('<div>').html(String(data)).text().replace(/\s+/g, ' ').trim();
                    return /^(\d{2})-\s*(\d{2})-\s*(\d{4})(?:\s+\d{2}:\d{2}(?::\d{2})?)?$/.test(text)
                        ? 'sipadi-date'
                        : null;
                });

                $.fn.dataTable.ext.type.order['sipadi-date-pre'] = sipadiDatePre;

                $.extend(true, $.fn.dataTable.defaults, {
                    responsive: false,
                    autoWidth: false,
                    scrollX: true
                });

                @if (request()->is('memorandum*') || request()->is('surat*') || request()->is('kotakproses*'))
                    const getSipadiContextName = function(tableEl) {
                        let text = '';
                        if (tableEl) {
                            text = $(tableEl).closest('.card').find('.card-title').first().text().trim();
                        }
                        if (!text) {
                            text = $('section.content-header h1').first().text().trim() ||
                                   $('.card-header .card-title').first().text().trim() ||
                                   'dokumen';
                        }
                        text = text.replace(/^Daftar\s+/i, '').trim();
                        return text.toLowerCase() || 'dokumen';
                    };

                    const initialContextName = getSipadiContextName();
                    const sipadiCustomLoaderHtml = `
                        <div class="sipadi-custom-loader">
                            <div class="sipadi-loader-stage">
                                <div class="sipadi-speed-lines">
                                    <div class="sipadi-speed-bar"></div>
                                    <div class="sipadi-speed-bar"></div>
                                    <div class="sipadi-speed-bar"></div>
                                </div>
                                <div class="sipadi-doc-paper">
                                    <div class="sipadi-doc-corner"></div>
                                    <div class="sipadi-doc-line l-1"></div>
                                    <div class="sipadi-doc-line l-2"></div>
                                    <div class="sipadi-doc-line l-3"></div>
                                </div>
                                <div class="sipadi-doc-shadow"></div>
                                <div class="sipadi-floating-orb orb-1"></div>
                                <div class="sipadi-floating-orb orb-2"></div>
                                <div class="sipadi-floating-orb orb-3"></div>
                                <div class="sipadi-floating-orb orb-4"></div>
                            </div>
                            <div class="sipadi-loader-title">Memuat data...</div>
                            <div class="sipadi-loader-subtitle">Menyiapkan data ${initialContextName}</div>
                        </div>
                    `;

                    window.sipadiCustomLoaderHtml = sipadiCustomLoaderHtml;
                    window.getSipadiContextName = getSipadiContextName;

                    $.extend(true, $.fn.dataTable.defaults, {
                        processing: false,
                        language: {
                            processing: ''
                        }
                    });

                    $(document).on('processing.dt', function(e, settings, processing) {
                        if (processing) {
                            const $wrapper = $(settings.nTableWrapper);
                            const $sub = $wrapper.find('.sipadi-loader-subtitle');
                            if ($sub.length) {
                                const ctx = getSipadiContextName(settings.nTable);
                                $sub.text('Menyiapkan data ' + ctx);
                            }

                            const $proc = $wrapper.find('.dataTables_processing');
                            const $resp = $wrapper.closest('.table-responsive');
                            if ($proc.length && $resp.length) {
                                const scrollLeft = $resp.scrollLeft();
                                const visibleWidth = $resp.width();
                                if (visibleWidth > 0 && $wrapper.width() > visibleWidth) {
                                    $proc.css('left', (scrollLeft + (visibleWidth / 2)) + 'px');
                                }
                            }
                        }
                    });

                    $(document).on('scroll', '.table-responsive', function() {
                        const $proc = $(this).find('.dataTables_processing:visible');
                        if ($proc.length) {
                            const scrollLeft = $(this).scrollLeft();
                            const visibleWidth = $(this).width();
                            if (visibleWidth > 0) {
                                $proc.css('left', (scrollLeft + (visibleWidth / 2)) + 'px');
                            }
                        }
                    });
                @endif
            }
        });
    </script>

    @stack('scripts')

    {{-- Emergency isolate: helpdesk floating dimatikan sementara karena sedang diaudit mengganggu inisialisasi editor/layout halaman rekam. --}}
    {{-- @include('partials.helpdesk-floating') --}}

    @if (session('success_password'))
        <script>
            $(function() {
                $('#modalUbahPassword').modal('show');
                $('#alertPasswordSuccess').removeClass('d-none').text('{{ session('success_password') }}');
                $('#formUbahPassword')[0].reset();
            });
        </script>
    @endif
    @if (session('error_password'))
        <script>
            $(function() {
                $('#modalUbahPassword').modal('show');
                $('#alertPasswordError').removeClass('d-none').text('{{ session('error_password') }}');
            });
        </script>
    @endif
    @if (session('success_hp'))
        <script>
            $(function() {
                $('#modalNoHp').modal('show');
                $('#alertHpSuccess').removeClass('d-none').text('{{ session('success_hp') }}');
            });
        </script>
    @endif
    @if (isset($errors) && $errors->any())
        <script>
            $(function() {
                @if ($errors->has('password_lama') || $errors->has('password_baru'))
                    var msgs = [];
                    @foreach ($errors->all() as $err)
                        msgs.push('{{ $err }}');
                    @endforeach
                    $('#modalUbahPassword').modal('show');
                    $('#alertPasswordError').removeClass('d-none').html(msgs.join('<br>'));
                @endif
                @if ($errors->has('no_hp'))
                    $('#modalNoHp').modal('show');
                    $('#alertHpError').removeClass('d-none').text('{{ $errors->first('no_hp') }}');
                @endif
            });
        </script>
    @endif

    @include('partials.modal-kampanye')

    {{-- Registrasi PWA Service Worker --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('{{ asset('sw.js') }}')
                    .then(function(reg) {})
                    .catch(function(err) {});
            });
        }
    </script>
</body>

</html>
