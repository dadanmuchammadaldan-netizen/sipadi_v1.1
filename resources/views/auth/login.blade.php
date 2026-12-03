@extends('layouts.guest')

@section('title', 'SiPadi SHS | Login')

@push('styles')
<style>
@keyframes shake {
    0% {
        transform: translateX(0);
    }

    15% {
        transform: translateX(-5px);
    }

    30% {
        transform: translateX(5px);
    }

    45% {
        transform: translateX(-4px);
    }

    60% {
        transform: translateX(4px);
    }

    75% {
        transform: translateX(-2px);
    }

    90% {
        transform: translateX(2px);
    }

    100% {
        transform: translateX(0);
    }
}

.login-error.shake {
    animation: shake .35s ease;
}
</style>
@endpush

@section('content')
<div class="login-box">

    <div class="login-box-logo">
        <img src="{{ asset('login-sipadi/img/loginbox2.png') }}?v={{ filemtime(public_path('login-sipadi/img/loginbox2.png')) }}"
            alt="SiPadi SHS">
    </div>

    <h3 class="login-heading">Silakan login untuk melanjutkan</h3>
    @if (session('warning'))
    <div class="login-error login-text-chip">
        {{ session('warning') }}
    </div>
    @endif
    @error('nik')
    <div class="login-error login-text-chip shake">
        {{ $message }}
    </div>
    @enderror




    <form id="loginForm" method="POST" action="{{ route('login') }}">

        @csrf

        {{-- NIK --}}
        <input type="text" name="nik" placeholder="NIK" value="{{ old('nik') }}" required autofocus>



        {{-- PASSWORD --}}
        <div style="position:relative;">

            <input type="password" id="password" name="password" placeholder="Password" required>

            {{-- BUTTON SHOW --}}
            <span onclick="togglePassword()" style="
                    position:absolute;
                    right:15px;
                    top:10px;
                    cursor:pointer;
                    font-size:14px;
                    color:#555;
                  ">
                👁️
            </span>
        </div>

        @error('password')
        <div style="color:rgb(0, 0, 0);font-size:12px;margin-bottom:8px">
            {{ $message }}
        </div>
        @enderror


        {{-- BUTTON --}}
        <div class="row">
            <button type="submit">Masuk</button>
        </div>
    </form>


    {{-- LUPA PASSWORD --}}
    <a href="#" class="forgot login-text-chip"
        onclick="document.getElementById('forgotModal').style.display='flex';return false;">
        Lupa password?
    </a>

    <footer class="login-text-chip login-footer-chip">2026 © IT PT SANG HYANG SERI</footer>
</div>


{{-- MODAL LUPA PASSWORD --}}
<div id="forgotModal" onclick="if(event.target===this)this.style.display='none'"
    style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div
        style="background:#fff;border-radius:12px;padding:30px 35px;max-width:400px;width:90%;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,0.25);animation:fadeInModal .25s ease;">
        <div style="font-size:40px;margin-bottom:12px;">🔒</div>
        <h4 style="margin:0 0 10px;font-weight:600;color:#333;">Lupa Password?</h4>
        <p style="color:#666;font-size:14px;line-height:1.6;margin-bottom:20px;">
            Silakan hubungi <strong>Administrator IT</strong> untuk melakukan reset password akun Anda.
        </p>
        <button onclick="document.getElementById('forgotModal').style.display='none'"
            style="background:#0d6efd;color:#fff;border:none;padding:10px 30px;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;">Mengerti</button>
    </div>
</div>
<style>
@keyframes fadeInModal {
    from {
        opacity: 0;
        transform: scale(.9)
    }

    to {
        opacity: 1;
        transform: scale(1)
    }
}
</style>

{{-- SCRIPT SHOW/HIDE PASSWORD --}}
<script>
function togglePassword() {
    let input = document.getElementById("password");

    if (input.type === "password") {
        input.type = "text";
    } else {
        input.type = "password";
    }
}

// Reload otomatis jika halaman dipulihkan dari cache browser agar CSRF token selalu segar
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});
</script>
@endsection
