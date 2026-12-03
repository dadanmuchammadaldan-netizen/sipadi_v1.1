<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\UserActivityLogService;
use App\Services\SystemVersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemVersionController extends Controller
{
    public function index(SystemVersionService $versionService): View
    {
        $settings = $versionService->getSettings();

        return view('superadmin.konfigurasi-sistem.index', [
            'settings' => $settings,
            'footerData' => $versionService->getFooterData(),
        ]);
    }

    public function update(
        Request $request,
        SystemVersionService $versionService,
        UserActivityLogService $activityLogService
    ): RedirectResponse {
        $validated = $request->validate([
            'app_version' => ['required', 'string', 'max:50'],
            'copyright_text' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'app_version.required' => 'Nomor versi sistem wajib diisi.',
            'copyright_text.required' => 'Teks hak cipta footer wajib diisi.',
            'notes.max' => 'Catatan rilis maksimal 500 karakter.',
        ]);

        $currentUser = $request->user();
        $updatedByName = $currentUser?->nama_karyawan ?: 'Super Admin';

        try {
            $versionService->saveSettings(
                version: $validated['app_version'],
                copyrightText: $validated['copyright_text'],
                notes: $validated['notes'] ?? null,
                updatedBy: $updatedByName
            );

            $activityLogService->log(
                modul: 'Pengaturan Sistem',
                aksi: 'Update Versi Sistem',
                deskripsi: "Superadmin ({$updatedByName}) memperbarui versi sistem menjadi {$validated['app_version']}",
                karyawan: $currentUser,
                isSuccess: true,
                subjectType: 'system_configuration',
                subjectId: 'system_version'
            );

            return redirect()
                ->route('superadmin.konfigurasi-sistem.index')
                ->with('success', 'Konfigurasi versi sistem dan footer berhasil diperbarui!');
        } catch (\Throwable $e) {
            $activityLogService->log(
                modul: 'Pengaturan Sistem',
                aksi: 'Update Versi Sistem Gagal',
                deskripsi: "Gagal memperbarui versi sistem: " . $e->getMessage(),
                karyawan: $currentUser,
                isSuccess: false,
                subjectType: 'system_configuration',
                subjectId: 'system_version'
            );

            return redirect()
                ->route('superadmin.konfigurasi-sistem.index')
                ->with('error', 'Gagal memperbarui versi sistem: ' . $e->getMessage());
        }
    }
}
