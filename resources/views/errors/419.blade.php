@extends('layouts.guest')

@section('title', 'Sesi Berakhir | SiPadi SHS')

@section('content')
    <style>
        .session-expired-box.login-box {
            background: #ffffff;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
    </style>

    <div class="login-box session-expired-box">
        <h3>Sesi Telah Berakhir</h3>
        <p style="color:#666;font-size:14px;line-height:1.6;margin:12px 0 20px;">
            Sesi keamanan Anda telah berakhir. Sistem akan mengalihkan Anda kembali ke halaman login secara otomatis...
        </p>
        <a href="{{ route('login') }}"
            style="display:inline-block;background:#15803d;color:#fff;border:none;padding:10px 18px;border-radius:6px;font-size:14px;font-weight:600;text-decoration:none;">
            Kembali ke Halaman Login
        </a>
    </div>

    <script>
        setTimeout(function() {
            window.location.replace("{{ route('login') }}");
        }, 1500);
    </script>
@endsection
