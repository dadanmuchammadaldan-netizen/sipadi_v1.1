<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Services\Monitoring\UserActivityLogService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class MonitoringLoginController extends Controller
{
    public function index(Request $request, UserActivityLogService $activityLogService): View
    {
        $activityLogService->log(
            'Monitoring',
            'View User Online',
            'Superadmin membuka halaman monitoring user online',
            $request->user(),
            true,
            'route',
            'superadmin.monitoring-login.index',
        );

        $windowMinutes = 60; // 1 Jam
        $windowStart = now()->subMinutes($windowMinutes)->timestamp;

        $sessions = DB::table('sessions as s')
            ->join('tb_karyawan as k', 's.user_id', '=', 'k.id_karyawan')
            ->leftJoin('tb_jabatan as j', 'k.jabatan_id', '=', 'j.id_jabatan')
            ->leftJoin('tb_direktorat as d', 'k.direktorat_id', '=', 'd.id_direktorat')
            ->whereNotNull('s.user_id')
            ->where('s.last_activity', '>=', $windowStart)
            ->orderByDesc('s.last_activity')
            ->orderByDesc('s.id')
            ->select([
                's.id as session_id',
                's.user_id',
                's.ip_address',
                's.user_agent',
                's.last_activity',
                'k.id_karyawan',
                'k.nama_karyawan',
                'k.nik',
                'j.nama_jabatan as jabatan_nama',
                'd.nama_direktorat as direktorat_nama',
            ])
            ->get()
            ->unique('user_id')
            ->values()
            ->map(function ($row) {
                $lastActivity = Carbon::createFromTimestamp((int) $row->last_activity);

                return [
                    'session_id' => $row->session_id,
                    'id_karyawan' => (int) $row->id_karyawan,
                    'nama_karyawan' => (string) $row->nama_karyawan,
                    'nik' => (string) $row->nik,
                    'jabatan' => (string) ($row->jabatan_nama ?? '-'),
                    'direktorat' => (string) ($row->direktorat_nama ?? '-'),
                    'ip_address' => (string) ($row->ip_address ?? '-'),
                    'user_agent' => $this->summarizeUserAgent($row->user_agent),
                    'last_activity_at' => $lastActivity->format('Y-m-d H:i:s'),
                    'idle_duration' => $this->formatIdleDuration($lastActivity),
                    'last_activity_raw' => (int) $row->last_activity,
                ];
            });

        // Ambil daftar akun yang saat ini terblokir / terkunci Rate Limiter
        $rawLockouts = Cache::get('sipadi_active_lockouts', []);
        $activeLockouts = [];
        $hasCleaned = false;

        foreach ($rawLockouts as $key => $lockout) {
            $expiresAt = isset($lockout['expires_at']) ? Carbon::parse($lockout['expires_at']) : null;
            if ($expiresAt && $expiresAt->isPast()) {
                unset($rawLockouts[$key]);
                $hasCleaned = true;
                continue;
            }
            $activeLockouts[] = $lockout;
        }

        if ($hasCleaned) {
            Cache::put('sipadi_active_lockouts', $rawLockouts, now()->addMinutes(15));
        }

        return view('superadmin.monitoring-login.index', [
            'windowMinutes' => $windowMinutes,
            'totalOnline' => $sessions->count(),
            'sessions' => $sessions,
            'activeLockouts' => $activeLockouts,
        ]);
    }

    /**
     * Membuka kunci RateLimiter akun karyawan secara manual oleh Super Admin.
     */
    public function unlock(Request $request, UserActivityLogService $activityLogService): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:50'],
        ]);

        $nik = trim($validated['nik']);
        $cleanNik = Str::lower($nik);

        $lockouts = Cache::get('sipadi_active_lockouts', []);
        $lockoutData = $lockouts[$cleanNik] ?? Cache::get('sipadi_lockout:' . $cleanNik);

        // 1. Bersihkan rate limiter untuk IP pengguna yang tersimpan saat terkunci
        if (! empty($lockoutData['ip'])) {
            RateLimiter::clear($cleanNik . '|' . $lockoutData['ip']);
        }

        // 2. Bersihkan rate limiter untuk IP admin & IP gateway standar
        RateLimiter::clear($cleanNik . '|' . $request->ip());
        RateLimiter::clear($cleanNik . '|127.0.0.1');
        RateLimiter::clear($cleanNik . '|172.18.0.1');

        // 3. Bersihkan cache pelacakan lockout
        unset($lockouts[$cleanNik]);
        Cache::put('sipadi_active_lockouts', $lockouts, now()->addMinutes(15));
        Cache::forget('sipadi_lockout:' . $cleanNik);

        $adminUser = $request->user();
        $adminName = $adminUser?->nama_karyawan ?: 'Super Admin';

        $karyawan = Karyawan::where('nik', $nik)->first();
        $targetName = $karyawan?->nama_karyawan ?? ($lockoutData['nama'] ?? 'User NIK ' . $nik);

        $activityLogService->log(
            modul: 'Auth',
            aksi: 'Buka Kunci Akun',
            deskripsi: "Superadmin ({$adminName}) membuka kunci akun NIK {$nik} ({$targetName})",
            karyawan: $adminUser,
            isSuccess: true,
            subjectType: 'karyawan',
            subjectId: $karyawan ? (string) $karyawan->id_karyawan : $nik
        );

        return redirect()
            ->route('superadmin.monitoring-login.index')
            ->with('success', "Kunci akun untuk NIK {$nik} ({$targetName}) berhasil dibuka. Karyawan dapat langsung mencoba login kembali.");
    }

    private function summarizeUserAgent(?string $userAgent): string
    {
        if (blank($userAgent)) {
            return '-';
        }

        $agent = (string) $userAgent;
        $browser = 'Browser';

        if (Str::contains($agent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (Str::contains($agent, 'OPR/') || Str::contains($agent, 'Opera')) {
            $browser = 'Opera';
        } elseif (Str::contains($agent, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (Str::contains($agent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (Str::contains($agent, 'Safari/') && ! Str::contains($agent, 'Chrome/')) {
            $browser = 'Safari';
        }

        $device = 'Desktop';

        if (Str::contains($agent, 'Android')) {
            $device = 'Android';
        } elseif (Str::contains($agent, 'iPhone') || Str::contains($agent, 'iPad')) {
            $device = 'iPhone/iPad';
        } elseif (Str::contains($agent, 'Windows')) {
            $device = 'Windows';
        } elseif (Str::contains($agent, 'Macintosh')) {
            $device = 'macOS';
        } elseif (Str::contains($agent, 'Linux')) {
            $device = 'Linux';
        }

        return $browser . ' on ' . $device;
    }

    private function formatIdleDuration(Carbon $lastActivity): string
    {
        $seconds = $lastActivity->diffInSeconds(now());

        if ($seconds < 60) {
            return $seconds . ' detik';
        }

        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        if ($minutes < 60) {
            return $minutes . ' menit ' . $remainingSeconds . ' detik';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return $hours . ' jam ' . $remainingMinutes . ' menit';
    }
}
