<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * User boleh akses form login
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * ============================
     * VALIDASI FORM LOGIN
     * ============================
     */
    public function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * ============================
     * LOGIN PROCESS (MD5 + HASH)
     * ============================
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $nik = $this->input('nik');
        $password = $this->input('password');

        /**
         * ==========================================
         * STEP 1: Cari user berdasarkan NIK
         * dan hanya user aktif (id_status = 1)
         * ==========================================
         */
        $user = \App\Models\Karyawan::query()
            ->with(['jabatan', 'level'])
            ->where('nik', $nik)
            ->where('status_id', 1)
            ->first();

        if (! $user) {
            RateLimiter::hit($this->throttleKey());

            $this->logFailedAttempt(
                nik: (string) $nik,
                user: null,
                reason: 'User tidak ditemukan atau akun tidak aktif'
            );

            throw ValidationException::withMessages([
                'nik' => 'User tidak ditemukan atau akun tidak aktif.',
            ]);
        }

        /**
         * ==========================================
         * STEP 2: SUPPORT PASSWORD LAMA MD5
         * Kalau password panjangnya 32 → itu MD5
         * ==========================================
         */
        if (strlen($user->password) === 32) {

            // cek apakah input cocok dengan MD5 lama
            if (md5($password) === $user->password) {

                /**
                 * Upgrade otomatis ke bcrypt Laravel
                 * supaya setelah login pertama password aman
                 */
                $user->password = Hash::make($password);
                $user->save();
            }
        }

        /**
         * ==========================================
         * STEP 3: CEK PASSWORD HASH MODERN
         * ==========================================
         */
        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($this->throttleKey());

            $this->logFailedAttempt(
                nik: (string) $nik,
                user: $user,
                reason: 'Password salah'
            );

            throw ValidationException::withMessages([
                'nik' => 'Password salah.',
            ]);
        }

        if (! $user->hasValidLoginAccess()) {
            $this->logFailedAttempt(
                nik: (string) $nik,
                user: $user,
                reason: 'Akun tidak memiliki hak akses login aktif'
            );

            throw ValidationException::withMessages([
                'nik' => $user->invalidLoginAccessMessage(),
            ]);
        }

        /**
         * ==========================================
         * STEP 4: LOGIN USER KE SYSTEM
         * ==========================================
         */
        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());

        // Bersihkan data lockout di cache jika sebelumnya tercatat
        $cleanNik = Str::lower((string) $nik);
        $lockouts = \Illuminate\Support\Facades\Cache::get('sipadi_active_lockouts', []);
        if (isset($lockouts[$cleanNik])) {
            unset($lockouts[$cleanNik]);
            \Illuminate\Support\Facades\Cache::put('sipadi_active_lockouts', $lockouts, now()->addMinutes(15));
            \Illuminate\Support\Facades\Cache::forget('sipadi_lockout:' . $cleanNik);
        }
    }

    /**
     * ============================
     * RATE LIMITER
     * ============================
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $nik = (string) $this->input('nik');
        $cleanNik = Str::lower($nik);

        $user = \App\Models\Karyawan::where('nik', $nik)->first();

        // Simpan metadata lockout ke Cache agar dapat dimonitor dan dibuka oleh Super Admin
        $lockouts = \Illuminate\Support\Facades\Cache::get('sipadi_active_lockouts', []);
        $lockouts[$cleanNik] = [
            'nik' => $nik,
            'nama' => $user?->nama_karyawan ?? 'User Tidak Dikenal',
            'ip' => (string) $this->ip(),
            'user_agent' => (string) $this->userAgent(),
            'locked_at' => now()->toIso8601String(),
            'seconds' => $seconds,
            'expires_at' => now()->addSeconds($seconds)->toIso8601String(),
        ];
        \Illuminate\Support\Facades\Cache::put('sipadi_active_lockouts', $lockouts, now()->addMinutes(15));
        \Illuminate\Support\Facades\Cache::put('sipadi_lockout:' . $cleanNik, $lockouts[$cleanNik], now()->addMinutes(15));

        try {
            app(\App\Services\Monitoring\UserActivityLogService::class)->log(
                modul: 'Auth',
                aksi: 'Login Terkunci',
                deskripsi: "Akun NIK: {$nik}" . ($user ? " ({$user->nama_karyawan})" : '') . " terkunci sementara dari IP {$this->ip()} (melebihi batas 5x percobaan salah password)",
                karyawan: $user,
                isSuccess: false,
                subjectType: 'karyawan',
                subjectId: $user ? (string) $user->id_karyawan : $nik
            );
        } catch (\Throwable) {
            // Abaikan kesalahan logging
        }

        throw ValidationException::withMessages([
            'nik' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Catat log aktivitas ketika autentikasi gagal.
     */
    protected function logFailedAttempt(string $nik, ?\App\Models\Karyawan $user, string $reason): void
    {
        try {
            app(\App\Services\Monitoring\UserActivityLogService::class)->log(
                modul: 'Auth',
                aksi: 'Login',
                deskripsi: "Percobaan login gagal untuk NIK: {$nik}" . ($user ? " ({$user->nama_karyawan})" : '') . " - {$reason}",
                karyawan: $user,
                isSuccess: false,
                subjectType: 'karyawan',
                subjectId: $user ? (string) $user->id_karyawan : $nik
            );
        } catch (\Throwable) {
            // Jangan gagalkan validasi jika logging gagal
        }
    }

    /**
     * ============================
     * THROTTLE KEY LOGIN
     * ============================
     */
    public function throttleKey(): string
    {
        return Str::lower($this->string('nik')).'|'.$this->ip();
    }
}
