<?php

namespace App\Http\Middleware;

use App\Services\ModuleLifecycleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleLifecycleMiddleware
{
    public function __construct(
        private ModuleLifecycleService $lifecycleService
    ) {
    }

    /**
     * Mengawal akses route modul agar tidak dapat ditembak langsung lewat URL
     * ketika modul berstatus Nonaktif, Masa Transisi (stop rekam baru),
     * atau Berakhir / Hanya-Lihat (Read-Only).
     */
    public function handle(
        Request $request,
        Closure $next,
        string $moduleKey,
        string $scope = 'access'
    ): Response {
        // 1. Jika modul Nonaktif Penuh (atau belum masuk Tanggal Mulai Berlaku) -> blokir semua akses modul ini
        if (! $this->lifecycleService->canRead($moduleKey)) {
            return $this->deny($request, $this->lifecycleService->blockMessage($moduleKey, $scope));
        }

        // 2. Scope 'create' (Rekam Dokumen Baru) -> wajib mode Aktif Penuh
        if ($scope === 'create' && ! $this->lifecycleService->canCreate($moduleKey)) {
            return $this->deny($request, $this->lifecycleService->blockMessage($moduleKey, 'create'));
        }

        // 3. Jika modul berada di Mode Hanya-Lihat (Read-Only) -> hanya boleh GET baca/cetak/unduh
        if (! $this->lifecycleService->canMutate($moduleKey)) {
            if (! $request->isMethodSafe() || $this->isFormCreationOrEditRoute($request)) {
                return $this->deny($request, $this->lifecycleService->blockMessage($moduleKey, 'mutate'));
            }
        }

        return $next($request);
    }

    private function isFormCreationOrEditRoute(Request $request): bool
    {
        $routeName = (string) ($request->route()?->getName() ?? '');
        $path = strtolower(trim($request->path(), '/'));

        if ($routeName !== '') {
            $blockedSuffixes = [
                '.create',
                '.edit',
                '.edit-isi',
                '.editIsi',
                '.upload-signed.form',
            ];

            foreach ($blockedSuffixes as $suffix) {
                if (str_ends_with($routeName, $suffix)) {
                    return true;
                }
            }
        }

        return (bool) preg_match('#/(create|edit|edit-isi|upload-signed)$#i', '/'.$path);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $message,
            ], 403);
        }

        return redirect()
            ->route('dashboard')
            ->with('warning', $message);
    }
}
