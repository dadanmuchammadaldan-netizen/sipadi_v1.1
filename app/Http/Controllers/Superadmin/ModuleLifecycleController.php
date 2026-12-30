<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Services\ModuleLifecycleService;
use App\Services\Monitoring\UserActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleLifecycleController extends Controller
{
    public function index(ModuleLifecycleService $lifecycleService): View
    {
        $settings = $lifecycleService->getSettings();
        $registeredModules = ModuleLifecycleService::registeredModules();
        $modeLabels = ModuleLifecycleService::modeLabels();

        $moduleRows = [];
        foreach ($registeredModules as $key => $meta) {
            $cfg = $lifecycleService->moduleConfig($key);
            $effectiveMode = $lifecycleService->effectiveMode($key);

            $moduleRows[$key] = [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'icon' => $meta['icon'],
                'config' => $cfg,
                'effective_mode' => $effectiveMode,
                'effective_label' => $modeLabels[$effectiveMode] ?? $effectiveMode,
            ];
        }

        return view('superadmin.konfigurasi-sistem.manajemen-modul', [
            'settings' => $settings,
            'moduleRows' => $moduleRows,
            'modeLabels' => $modeLabels,
        ]);
    }

    public function update(
        Request $request,
        ModuleLifecycleService $lifecycleService,
        UserActivityLogService $activityLogService
    ): RedirectResponse {
        $registeredKeys = array_keys(ModuleLifecycleService::registeredModules());
        $validModes = array_keys(ModuleLifecycleService::modeLabels());

        $rules = [
            'notes' => ['nullable', 'string', 'max:500'],
            'modules' => ['required', 'array'],
        ];

        foreach ($registeredKeys as $key) {
            $rules["modules.{$key}.mode"] = ['required', 'string', Rule::in($validModes)];
            $rules["modules.{$key}.start_date"] = ['nullable', 'date'];
            $rules["modules.{$key}.end_date"] = ['nullable', 'date'];
            $rules["modules.{$key}.show_in_sidebar_when_readonly"] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules, [
            'modules.required' => 'Data konfigurasi modul wajib diisi.',
        ]);

        // Validasi tanggal berakhir >= tanggal mulai apabila keduanya diisi
        foreach ($registeredKeys as $key) {
            $start = $validated['modules'][$key]['start_date'] ?? null;
            $end = $validated['modules'][$key]['end_date'] ?? null;
            if (filled($start) && filled($end) && Carbon::parse($end)->lt(Carbon::parse($start))) {
                $label = ModuleLifecycleService::registeredModules()[$key]['label'] ?? $key;

                return back()
                    ->withErrors(["modules.{$key}.end_date" => "Tanggal berakhir pada modul {$label} tidak boleh lebih awal dari tanggal mulai berlaku."])
                    ->withInput();
            }
        }

        $normalizedInput = [];
        foreach ($registeredKeys as $key) {
            $row = $validated['modules'][$key] ?? [];
            $normalizedInput[$key] = [
                'mode' => $row['mode'] ?? ModuleLifecycleService::MODE_ACTIVE,
                'start_date' => $row['start_date'] ?? null,
                'end_date' => $row['end_date'] ?? null,
                'show_in_sidebar_when_readonly' => isset($row['show_in_sidebar_when_readonly']) && (bool) $row['show_in_sidebar_when_readonly'],
            ];
        }

        $currentUser = $request->user();
        $updatedByName = $currentUser?->nama_karyawan ?: 'Super Admin';

        try {
            $lifecycleService->saveModules(
                modulesInput: $normalizedInput,
                updatedBy: $updatedByName,
                notes: $validated['notes'] ?? null
            );

            $activityLogService->log(
                modul: 'Pengaturan Sistem',
                aksi: 'Update Siklus & Periode Modul',
                deskripsi: "Superadmin ({$updatedByName}) memperbarui konfigurasi status & periode berlaku modul sistem.",
                karyawan: $currentUser,
                isSuccess: true,
                subjectType: 'system_configuration',
                subjectId: 'module_lifecycle'
            );

            return redirect()
                ->route('superadmin.manajemen-modul.index')
                ->with('success', 'Konfigurasi status & periode berlaku modul berhasil disimpan dan diterapkan!');
        } catch (\Throwable $e) {
            $activityLogService->log(
                modul: 'Pengaturan Sistem',
                aksi: 'Update Siklus & Periode Modul Gagal',
                deskripsi: 'Gagal memperbarui siklus modul: '.$e->getMessage(),
                karyawan: $currentUser,
                isSuccess: false,
                subjectType: 'system_configuration',
                subjectId: 'module_lifecycle'
            );

            return redirect()
                ->route('superadmin.manajemen-modul.index')
                ->with('error', 'Gagal menyimpan konfigurasi modul: '.$e->getMessage());
        }
    }
}
