<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Services\Monitoring\UserActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, UserActivityLogService $activityLogService): RedirectResponse|JsonResponse
    {
        $request->authenticate();

        $karyawan = Auth::user();
        $invalidJabatanMessage = $karyawan instanceof Karyawan
            ? $karyawan->invalidLoginAccessMessage()
            : 'Akun Anda tidak memiliki akses login yang valid. Silakan hubungi admin.';

        if (! ($karyawan instanceof Karyawan) || ! $karyawan->loadMissing('jabatan', 'level')->hasValidLoginAccess()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'nik' => $invalidJabatanMessage,
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget(['kontak_dismissed', 'kontak_verified']);

        $activityLogService->log(
            'Auth',
            'Login',
            'User berhasil login',
            $karyawan,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login berhasil.',
                'user' => [
                    'id_karyawan' => $karyawan->id_karyawan,
                    'nama_karyawan' => $karyawan->nama_karyawan,
                    'nik' => $karyawan->nik,
                    'is_super_admin' => $karyawan->isSuperAdmin(),
                ],
            ]);
        }

        if ($karyawan->hasAdminPrivileges()) {
            return redirect()->route('superadmin.dashboard');
        }

        $activeAssignments = JabatanAssignment::query()
            ->with('jabatan')
            ->where('karyawan_id', (int) $karyawan->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();

        if ($activeAssignments->count() > 1) {
            return redirect()->route('assignment.select');
        }

        if ($activeAssignments->count() === 1) {
            $assignment = $activeAssignments->first();
            $jabatan = $assignment->jabatan;

            $karyawan->forceFill([
                'current_assignment_id' => $assignment->id,
                'jabatan_id' => $assignment->jabatan_id,
                'direktorat_id' => $jabatan?->direktorat_id ?? $karyawan->direktorat_id,
                'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $karyawan->lvjabatan_id,
            ])->save();
        }

        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request, UserActivityLogService $activityLogService): RedirectResponse
    {
        $activityLogService->log(
            'Auth',
            'Logout',
            'User logout',
            $request->user(),
        );

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
