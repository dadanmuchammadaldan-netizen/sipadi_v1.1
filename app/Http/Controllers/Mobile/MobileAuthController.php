<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Services\Mobile\MobileTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MobileAuthController extends Controller
{
    public function __construct(private readonly MobileTokenService $tokenService)
    {
    }

    /**
     * Authenticate mobile user and issue stateless Bearer token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $karyawan = Karyawan::query()
            ->with(['jabatan.direktorat', 'level', 'currentAssignment.jabatan.direktorat'])
            ->where('nik', trim($validated['nik']))
            ->first();

        if (! ($karyawan instanceof Karyawan) || ! Hash::check($validated['password'], (string) $karyawan->password)) {
            return response()->json([
                'message' => 'NIK atau password salah.',
            ], 401);
        }

        if ((int) $karyawan->status_id !== 1 || ! $karyawan->hasValidLoginAccess()) {
            return response()->json([
                'message' => $karyawan->invalidLoginAccessMessage(),
            ], 403);
        }

        $activeAssignments = JabatanAssignment::query()
            ->with(['jabatan.direktorat', 'assignmentType'])
            ->where('karyawan_id', (int) $karyawan->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();

        if ($activeAssignments->count() === 1) {
            $assignment = $activeAssignments->first();
            $jabatan = $assignment->jabatan;
            if ((int) $karyawan->current_assignment_id !== (int) $assignment->id) {
                $karyawan->forceFill([
                    'current_assignment_id' => $assignment->id,
                    'jabatan_id' => $assignment->jabatan_id,
                    'direktorat_id' => $jabatan?->direktorat_id ?? $karyawan->direktorat_id,
                    'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $karyawan->lvjabatan_id,
                ])->save();
                $karyawan->load(['jabatan.direktorat', 'currentAssignment.jabatan.direktorat']);
            }
        }

        $token = $this->tokenService->issue($karyawan);
        $currentAssignment = $karyawan->currentAssignment;
        $jabatan = $currentAssignment?->jabatan ?? $karyawan->jabatan;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => MobileTokenService::DEFAULT_TTL_SECONDS,
            'user' => [
                'id_karyawan' => (int) $karyawan->id_karyawan,
                'nama_karyawan' => $karyawan->nama_karyawan,
                'nik' => $karyawan->nik,
                'no_hp' => $karyawan->no_hp ?? '',
                'jabatan_nama' => $jabatan?->nama_jabatan ?? 'Pegawai',
                'direktorat_nama' => $jabatan?->direktorat?->nama_direktorat ?? 'PT Sang Hyang Seri',
                'current_assignment_id' => $karyawan->current_assignment_id,
                'is_super_admin' => $karyawan->isSuperAdmin(),
                'has_multi_assignment' => $activeAssignments->count() > 1,
                'assignments_count' => $activeAssignments->count(),
            ],
        ]);
    }

    /**
     * Stateless logout endpoint for mobile clients.
     */
    public function logout(): JsonResponse
    {
        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Return currently authenticated mobile user.
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return app(MobileApiController::class)->profile();
    }
}
