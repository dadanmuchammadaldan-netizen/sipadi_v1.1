<?php

namespace App\Http\Middleware;

use App\Models\Karyawan;
use App\Services\Mobile\MobileTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileToken
{
    public function __construct(private readonly MobileTokenService $tokenService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->query('token');
        $payload = $this->tokenService->verify(is_string($token) ? $token : null);

        if ($payload === null) {
            return response()->json([
                'message' => 'Token tidak valid atau sesi telah berakhir. Silakan login kembali.',
            ], 401);
        }

        $karyawan = Karyawan::query()
            ->with(['jabatan.direktorat', 'level', 'currentAssignment.jabatan.direktorat'])
            ->find((int) $payload['sub']);

        if (! ($karyawan instanceof Karyawan) || (int) $karyawan->status_id !== 1 || ! $karyawan->hasValidLoginAccess()) {
            return response()->json([
                'message' => 'Akun tidak aktif atau tidak memiliki akses login yang valid.',
            ], 401);
        }

        Auth::setUser($karyawan);
        $request->setUserResolver(static fn () => $karyawan);

        return $next($request);
    }
}
