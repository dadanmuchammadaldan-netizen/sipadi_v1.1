<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\UserActivityLog;
use App\Services\Monitoring\UserActivityLogService;
use App\Services\Monitoring\HistoricalActivityLogPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserActivityLogController extends Controller
{
    public function index(Request $request, UserActivityLogService $activityLogService, HistoricalActivityLogPresenter $historicalPresenter): View
    {
        $activityLogService->log(
            'Monitoring',
            'View Activity Log',
            'Superadmin membuka halaman log aktivitas user',
            $request->user(),
            true,
            'route',
            'superadmin.activity-log.index',
        );

        $periode = (string) $request->query('periode', '');

        if ($periode === 'today') {
            $baseQuery = UserActivityLog::query()
                ->whereDate('created_at', \Carbon\Carbon::today());
        } elseif ($periode === '7days') {
            $baseQuery = UserActivityLog::query()
                ->where('created_at', '>=', now()->subDays(7));
        } elseif ($periode === 'all') {
            $baseQuery = UserActivityLog::query();
        } else {
            $windowStart = now()->subDay();
            $baseQuery = UserActivityLog::query()
                ->where('created_at', '>=', $windowStart);
        }

        $defaultModules = [
            'Dashboard',
            'Surat Masuk',
            'Surat Keluar',
            'Disposisi Masuk Surat',
            'Disposisi Keluar Surat',
            'Memorandum Masuk',
            'Memorandum Keluar',
            'Disposisi Masuk Memorandum',
            'Disposisi Keluar Memorandum',
            'Kotak Proses Memorandum',
            'Kotak Proses Surat Keluar',
            'Kotak Proses Surat Tugas',
            'Rekam Naskah',
            'Tembusan Surat',
            'Tembusan Memorandum',
            'Arsip SiPadi',
            'Pembatalan Dokumen',
            'Pengaturan Sistem',
            'Monitoring',
            'Autentikasi',
        ];

        $modulOptions = (clone $baseQuery)
            ->select('modul')
            ->distinct()
            ->pluck('modul')
            ->merge($defaultModules)
            ->unique()
            ->sort()
            ->values();

        $aksiOptions = (clone $baseQuery)
            ->select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $modul = trim((string) $request->string('modul'));
        $aksi = trim((string) $request->string('aksi'));
        $search = trim((string) $request->string('search'));

        $logs = (clone $baseQuery)
            ->when($modul !== '', function ($query) use ($modul): void {
                $query->where('modul', $modul);
            })
            ->when($aksi !== '', function ($query) use ($aksi): void {
                $query->where('aksi', $aksi);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('nama_karyawan_snapshot', 'like', '%' . $search . '%');
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (UserActivityLog $log) use ($historicalPresenter): array {
                $userAgent = $this->summarizeUserAgent($log->user_agent);

                return [
                    'id' => $log->id,
                    'waktu' => optional($log->created_at)->format('Y-m-d H:i:s'),
                    'nama_user' => $log->nama_karyawan_snapshot ?: '-',
                    'modul' => $log->modul,
                    'aksi' => $log->aksi,
                    'deskripsi' => $log->deskripsi ?: '-',
                    'ip_address' => $log->ip_address ?: '-',
                    'browser_device' => $userAgent,
                    'status' => $log->is_success ? 'Sukses' : 'Gagal',
                    'status_badge' => $log->is_success ? 'success' : 'danger',
                    'historical_assignment' => $historicalPresenter->context($log),
                ];
            });

        return view('superadmin.activity-log.index', [
            'logs' => $logs,
            'modulOptions' => $modulOptions,
            'aksiOptions' => $aksiOptions,
            'filters' => [
                'modul' => $modul,
                'aksi' => $aksi,
                'search' => $search,
                'periode' => $periode,
            ],
        ]);
    }

    private function summarizeUserAgent(?string $userAgent): string
    {
        if (blank($userAgent)) {
            return '-';
        }

        $agent = (string) $userAgent;
        $browser = 'Browser';

        if (str_contains($agent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($agent, 'OPR/') || str_contains($agent, 'Opera')) {
            $browser = 'Opera';
        } elseif (str_contains($agent, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($agent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($agent, 'Safari/') && ! str_contains($agent, 'Chrome/')) {
            $browser = 'Safari';
        }

        $device = 'Desktop';

        if (str_contains($agent, 'Android')) {
            $device = 'Android';
        } elseif (str_contains($agent, 'iPhone') || str_contains($agent, 'iPad')) {
            $device = 'iPhone/iPad';
        } elseif (str_contains($agent, 'Windows')) {
            $device = 'Windows';
        } elseif (str_contains($agent, 'Macintosh')) {
            $device = 'macOS';
        } elseif (str_contains($agent, 'Linux')) {
            $device = 'Linux';
        }

        return $browser . ' on ' . $device;
    }

    public function prune(Request $request, UserActivityLogService $activityLogService): RedirectResponse
    {
        $daysInput = (string) $request->input('days', '7');

        if ($daysInput === 'all' || $daysInput === '0') {
            $deleted = UserActivityLog::query()->delete();
            $message = $deleted > 0
                ? "Pembersihan total berhasil: Seluruh riwayat log aktivitas ({$deleted} baris) berhasil dikosongkan."
                : "Tabel log aktivitas sudah kosong, tidak ada data yang perlu dihapus.";
            $logDesc = "Superadmin membersihkan seluruh riwayat log aktivitas ({$deleted} baris)";
        } else {
            $days = (int) $daysInput;
            $days = in_array($days, [1, 3, 7, 14, 30], true) ? $days : 7;

            $cutoff = now()->subDays($days);
            $deleted = UserActivityLog::query()
                ->where('created_at', '<', $cutoff)
                ->delete();

            if ($deleted > 0) {
                $message = "Pembersihan selesai: {$deleted} baris data log lama (> {$days} hari) berhasil dibersihkan.";
            } else {
                $message = "Kondisi database sudah bersih: Tidak ditemukan data log yang lebih lama dari {$days} hari (seluruh data log yang tercatat saat ini masih berusia di bawah {$days} hari).";
            }
            $logDesc = "Superadmin membersihkan {$deleted} baris data log aktivitas yang lebih lama dari {$days} hari";
        }

        $activityLogService->log(
            'Monitoring',
            'Prune Activity Log',
            $logDesc,
            $request->user(),
            true,
            'table',
            'tb_user_activity_logs'
        );

        return redirect()
            ->route('superadmin.activity-log.index')
            ->with('success', $message);
    }
}
