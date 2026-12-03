<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    protected function redirectBackWithWarning(
        string $fallbackRoute,
        string $message,
        array $routeParameters = []
    ): RedirectResponse {
        $referer = request()->headers->get('referer');
        $currentUrl = request()->fullUrl();
        $applicationUrl = rtrim(url('/'), '/');

        if (
            is_string($referer)
            && $referer !== ''
            && str_starts_with($referer, $applicationUrl)
            && $referer !== $currentUrl
        ) {
            return redirect()->to($referer)->with('warning', $message);
        }

        return redirect()->route($fallbackRoute, $routeParameters)->with('warning', $message);
    }

    protected function throwAccessDeniedRedirect(
        string $fallbackRoute,
        string $message,
        array $routeParameters = []
    ): never {
        throw new HttpResponseException(
            $this->redirectBackWithWarning($fallbackRoute, $message, $routeParameters)
        );
    }

    protected function isBod4RestrictedRekam(): bool
    {
        $user = auth()->user();

        return $user instanceof Karyawan
            && trim((string) optional($user->loadMissing('lvjabatan')->lvjabatan)->nama_lvjabatan) === 'Bod-4';
    }

    protected function denyIfBod4Rekam(
        string $fallbackRoute = 'dashboard',
        string $message = 'Akses Rekam tidak tersedia untuk level Bod-4.'
    ): void {
        if ($this->isBod4RestrictedRekam()) {
            $this->throwAccessDeniedRedirect($fallbackRoute, $message);
        }
    }
}
