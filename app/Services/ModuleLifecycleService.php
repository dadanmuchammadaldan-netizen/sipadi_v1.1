<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Throwable;

class ModuleLifecycleService
{
    public const MODE_ACTIVE = 'active';

    public const MODE_TRANSITION = 'transition';

    public const MODE_READONLY = 'readonly';

    public const MODE_INACTIVE = 'inactive';

    /**
     * Daftar modul utama persuratan yang dapat diatur siklus & periode berlakunya.
     *
     * @return array<string, array{label: string, description: string, icon: string}>
     */
    public static function registeredModules(): array
    {
        return [
            'nota_dinas' => [
                'label' => 'Nota Dinas (ND)',
                'description' => 'Modul naskah dinas internal berbasis Assignment Jabatan (kode ND).',
                'icon' => 'fas fa-file-signature',
            ],
            'memorandum' => [
                'label' => 'Memorandum (MM)',
                'description' => 'Modul memorandum internal eksisting & histori (kode MM).',
                'icon' => 'fas fa-folder-open',
            ],
            'surat_tugas' => [
                'label' => 'Surat Tugas (ST)',
                'description' => 'Modul perekaman, persetujuan, dan penomoran Surat Tugas.',
                'icon' => 'fas fa-briefcase',
            ],
            'surat_keluar' => [
                'label' => 'Surat Keluar / Edaran (SKL/SE)',
                'description' => 'Modul persuratan dinas keluar internal maupun eksternal.',
                'icon' => 'fas fa-paper-plane',
            ],
            'surat_masuk' => [
                'label' => 'Surat Masuk',
                'description' => 'Modul pencatatan agenda surat masuk, distribusi, dan disposisi.',
                'icon' => 'fas fa-inbox',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function modeLabels(): array
    {
        return [
            self::MODE_ACTIVE => 'Aktif Penuh',
            self::MODE_TRANSITION => 'Masa Transisi (Stop Buat Baru)',
            self::MODE_READONLY => 'Berakhir / Hanya-Lihat (Read-Only)',
            self::MODE_INACTIVE => 'Nonaktif Penuh (Sembunyikan)',
        ];
    }

    private string $filePath;

    /** @var array<string, mixed>|null */
    private ?array $cachedPayload = null;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?: storage_path('app/settings/module_lifecycle.json');
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        if ($this->cachedPayload !== null) {
            return $this->cachedPayload;
        }

        $defaults = $this->defaultSettings();

        if (! is_file($this->filePath)) {
            return $this->cachedPayload = $defaults;
        }

        try {
            $raw = file_get_contents($this->filePath);
            if ($raw === false) {
                return $this->cachedPayload = $defaults;
            }

            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                return $this->cachedPayload = $defaults;
            }

            $modules = $defaults['modules'];
            if (is_array($decoded['modules'] ?? null)) {
                foreach ($modules as $key => $defaultModule) {
                    if (is_array($decoded['modules'][$key] ?? null)) {
                        $modules[$key] = $this->normalizeModuleConfig(
                            array_merge($defaultModule, $decoded['modules'][$key])
                        );
                    }
                }
            }

            return $this->cachedPayload = [
                'updated_at' => $decoded['updated_at'] ?? null,
                'updated_by' => $decoded['updated_by'] ?? null,
                'modules' => $modules,
                'history' => is_array($decoded['history'] ?? null) ? $decoded['history'] : [],
            ];
        } catch (Throwable) {
            return $this->cachedPayload = $defaults;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function moduleConfig(string $moduleKey): array
    {
        $settings = $this->getSettings();

        return $settings['modules'][$moduleKey] ?? [
            'mode' => self::MODE_ACTIVE,
            'start_date' => null,
            'end_date' => null,
            'show_in_sidebar_when_readonly' => true,
        ];
    }

    public function effectiveMode(string $moduleKey, ?Carbon $referenceDate = null): string
    {
        $config = $this->moduleConfig($moduleKey);
        $configuredMode = (string) ($config['mode'] ?? self::MODE_ACTIVE);

        if ($configuredMode === self::MODE_INACTIVE) {
            return self::MODE_INACTIVE;
        }

        $today = ($referenceDate ?: Carbon::now())->copy()->startOfDay();

        if (! empty($config['start_date'])) {
            $startDate = Carbon::parse((string) $config['start_date'])->startOfDay();
            if ($today->lt($startDate)) {
                return self::MODE_INACTIVE;
            }
        }

        if (! empty($config['end_date'])) {
            $endDate = Carbon::parse((string) $config['end_date'])->startOfDay();
            if ($today->gt($endDate)) {
                return self::MODE_READONLY;
            }
        }

        return in_array($configuredMode, [
            self::MODE_ACTIVE,
            self::MODE_TRANSITION,
            self::MODE_READONLY,
            self::MODE_INACTIVE,
        ], true) ? $configuredMode : self::MODE_ACTIVE;
    }

    public function canCreate(string $moduleKey): bool
    {
        return $this->effectiveMode($moduleKey) === self::MODE_ACTIVE;
    }

    public function canMutate(string $moduleKey): bool
    {
        return in_array($this->effectiveMode($moduleKey), [
            self::MODE_ACTIVE,
            self::MODE_TRANSITION,
        ], true);
    }

    public function canRead(string $moduleKey): bool
    {
        return $this->effectiveMode($moduleKey) !== self::MODE_INACTIVE;
    }

    public function isVisibleInSidebar(string $moduleKey): bool
    {
        $mode = $this->effectiveMode($moduleKey);

        if ($mode === self::MODE_INACTIVE) {
            return false;
        }

        if ($mode === self::MODE_READONLY) {
            return (bool) ($this->moduleConfig($moduleKey)['show_in_sidebar_when_readonly'] ?? true);
        }

        return true;
    }

    public function blockMessage(string $moduleKey, string $attemptedAction = 'access'): string
    {
        $meta = self::registeredModules()[$moduleKey] ?? ['label' => ucfirst(str_replace('_', ' ', $moduleKey))];
        $label = $meta['label'];
        $config = $this->moduleConfig($moduleKey);
        $mode = $this->effectiveMode($moduleKey);

        if ($mode === self::MODE_INACTIVE) {
            if (! empty($config['start_date']) && Carbon::now()->startOfDay()->lt(Carbon::parse((string) $config['start_date'])->startOfDay())) {
                return "Modul {$label} belum aktif dan baru mulai berlaku pada ".Carbon::parse((string) $config['start_date'])->format('d-m-Y').'.';
            }

            return "Modul {$label} saat ini sedang dinonaktifkan melalui Konfigurasi Sistem.";
        }

        if ($mode === self::MODE_TRANSITION && $attemptedAction === 'create') {
            return "Pembuatan dokumen baru pada modul {$label} telah dihentikan (Masa Transisi). Dokumen yang sedang berjalan tetap dapat diselesaikan.";
        }

        if ($mode === self::MODE_READONLY) {
            $endInfo = ! empty($config['end_date'])
                ? ' sejak berakhirnya periode berlaku ('.Carbon::parse((string) $config['end_date'])->format('d-m-Y').')'
                : '';

            return "Modul {$label} kini berstatus Hanya-Lihat (Read-Only){$endInfo}. Anda tetap dapat melihat dan mencetak dokumen lama, namun tidak dapat menambah atau mengubah data.";
        }

        return "Akses ke modul {$label} dibatasi oleh Konfigurasi Sistem.";
    }

    /**
     * @param  array<string, array<string, mixed>>  $modulesInput
     * @return array<string, mixed>
     */
    public function saveModules(array $modulesInput, ?string $updatedBy = null, ?string $notes = null): array
    {
        $current = $this->getSettings();
        $modules = $current['modules'];

        foreach (array_keys(self::registeredModules()) as $key) {
            if (isset($modulesInput[$key]) && is_array($modulesInput[$key])) {
                $modules[$key] = $this->normalizeModuleConfig(
                    array_merge($modules[$key] ?? [], $modulesInput[$key])
                );
            }
        }

        $now = Carbon::now();
        $actor = trim((string) $updatedBy) ?: 'Super Admin';
        $history = is_array($current['history'] ?? null) ? $current['history'] : [];

        array_unshift($history, [
            'updated_at' => $now->toIso8601String(),
            'updated_at_formatted' => $now->translatedFormat('d F Y, H:i').' WIB',
            'updated_by' => $actor,
            'notes' => trim((string) $notes) ?: 'Pembaruan konfigurasi siklus & periode berlaku modul',
        ]);
        $history = array_slice($history, 0, 50);

        $payload = [
            'updated_at' => $now->toIso8601String(),
            'updated_by' => $actor,
            'modules' => $modules,
            'history' => $history,
        ];

        $dir = dirname($this->filePath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
            @chmod($dir, 0777);
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $written = @file_put_contents($this->filePath, $json, LOCK_EX);
        if ($written === false) {
            throw new \RuntimeException("Gagal menyimpan konfigurasi siklus modul pada {$this->filePath}.");
        }

        @chmod($this->filePath, 0666);
        $this->cachedPayload = $payload;

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultSettings(): array
    {
        $modules = [];
        foreach (array_keys(self::registeredModules()) as $key) {
            $modules[$key] = [
                'mode' => self::MODE_ACTIVE,
                'start_date' => null,
                'end_date' => null,
                'show_in_sidebar_when_readonly' => true,
            ];
        }

        return [
            'updated_at' => null,
            'updated_by' => null,
            'modules' => $modules,
            'history' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{mode: string, start_date: string|null, end_date: string|null, show_in_sidebar_when_readonly: bool}
     */
    private function normalizeModuleConfig(array $raw): array
    {
        $mode = (string) ($raw['mode'] ?? self::MODE_ACTIVE);
        if (! array_key_exists($mode, self::modeLabels())) {
            $mode = self::MODE_ACTIVE;
        }

        $startDate = filled($raw['start_date'] ?? null)
            ? Carbon::parse((string) $raw['start_date'])->toDateString()
            : null;
        $endDate = filled($raw['end_date'] ?? null)
            ? Carbon::parse((string) $raw['end_date'])->toDateString()
            : null;

        return [
            'mode' => $mode,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'show_in_sidebar_when_readonly' => filter_var(
                $raw['show_in_sidebar_when_readonly'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }
}
