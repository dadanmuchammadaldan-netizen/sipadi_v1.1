<!DOCTYPE html>
<html lang="id" translate="no" class="notranslate">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>@yield('title', 'Login | SiPadi SHS')</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}?v=5">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon.png') }}?v=5">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=5">
    <link rel="apple-touch-icon" href="{{ asset('images/APK/apple-icon-180x180.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#15803d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="google" content="notranslate">

    <!-- FONT -->
    <link href="{{ asset('adminshs/vendor/css/poppins.css') }}" rel="stylesheet">

    <!-- CSS LOGIN SIPADI -->
    <link rel="stylesheet"
        href="{{ asset('login-sipadi/css/style.css') }}?v={{ filemtime(public_path('login-sipadi/css/style.css')) }}">
    @stack('styles')
</head>

<body>

    <div class="page">
        <div class="bg"></div>

        @yield('content')
    </div>

    @unless (request()->routeIs('assignment.select'))
        @include('partials.helpdesk-floating')
    @endunless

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
