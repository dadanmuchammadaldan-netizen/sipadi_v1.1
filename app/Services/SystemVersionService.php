<?php

namespace App\Services;

use Carbon\Carbon;
use Throwable;

class SystemVersionService
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?: storage_path('app/settings/system_version.json');
    }

    /**
     * Mengambil konfigurasi versi sistem saat ini beserta riwayatnya.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $defaults = $this->getDefaultSettings();

        if (! file_exists($this->filePath)) {
            return $defaults;
        }

        try {
            $contents = file_get_contents($this->filePath);
            if ($contents === false) {
                return $defaults;
            }

            $decoded = json_decode($contents, true);
            if (! is_array($decoded)) {
                return $defaults;
            }

            return array_merge($defaults, $decoded);
        } catch (Throwable) {
            return $defaults;
        }
    }

    /**
     * Mengambil data terformat khusus untuk rendering footer.
     *
     * @return array{app_version: string, copyright_text: string, full_footer_text: string}
     */
    public function getFooterData(): array
    {
        $settings = $this->getSettings();
        $version = trim((string) ($settings['app_version'] ?? config('app.version', 'v1.0.dma')));
        $copyright = trim((string) ($settings['copyright_text'] ?? 'All Rights Reserved by IT | SIPADI'));

        $fullText = $version !== '' ? "{$copyright} {$version}" : $copyright;

        return [
            'app_version' => $version,
            'copyright_text' => $copyright,
            'full_footer_text' => $fullText,
        ];
    }

    /**
     * Memperbarui konfigurasi versi dan menambahkan catatan ke histori rilis.
     *
     * @param string $version Nomor versi baru (misal: v1.1.0)
     * @param string $copyrightText Teks hak cipta footer
     * @param string|null $notes Catatan rilis / changelog pembaruan
     * @param string|null $updatedBy Nama superadmin yang memperbarui
     * @return array<string, mixed>
     */
    public function saveSettings(
        string $version,
        string $copyrightText,
        ?string $notes = null,
        ?string $updatedBy = null
    ): array {
        $current = $this->getSettings();
        $cleanVersion = trim($version) ?: config('app.version', 'v1.0.dma');
        $cleanCopyright = trim($copyrightText) ?: 'All Rights Reserved by IT | SIPADI';
        $now = Carbon::now();

        $history = is_array($current['history'] ?? null) ? $current['history'] : [];

        // Tandai seluruh histori sebelumnya sebagai non-aktif
        foreach ($history as &$entry) {
            $entry['is_active'] = false;
        }
        unset($entry);

        // Tambahkan entri baru di posisi paling atas (indeks 0)
        array_unshift($history, [
            'version' => $cleanVersion,
            'copyright_text' => $cleanCopyright,
            'release_date' => $now->toIso8601String(),
            'release_date_formatted' => $now->translatedFormat('d F Y, H:i') . ' WIB',
            'updated_by' => $updatedBy ?: 'Super Admin',
            'notes' => trim((string) $notes) ?: 'Pembaruan versi sistem SIPADI',
            'is_active' => true,
        ]);

        // Simpan maksimal 50 riwayat terakhir
        $history = array_slice($history, 0, 50);

        $payload = [
            'app_version' => $cleanVersion,
            'copyright_text' => $cleanCopyright,
            'updated_at' => $now->toIso8601String(),
            'updated_by' => $updatedBy ?: 'Super Admin',
            'history' => $history,
        ];

        $dir = dirname($this->filePath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
            @chmod($dir, 0777);
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $result = @file_put_contents($this->filePath, $json, LOCK_EX);
        if ($result === false) {
            throw new \RuntimeException("Gagal menyimpan file konfigurasi versi pada {$this->filePath}. Periksa izin akses (write permission) folder storage.");
        }

        @chmod($this->filePath, 0666);

        return $payload;
    }

    /**
     * Pengaturan bawaan sistem jika file belum terbentuk.
     *
     * @return array<string, mixed>
     */
    private function getDefaultSettings(): array
    {
        $defaultVersion = (string) config('app.version', 'v1.0.dma');
        $defaultCopyright = 'All Rights Reserved by IT | SIPADI';

        return [
            'app_version' => $defaultVersion,
            'copyright_text' => $defaultCopyright,
            'updated_at' => null,
            'updated_by' => null,
            'history' => [
                [
                    'version' => $defaultVersion,
                    'copyright_text' => $defaultCopyright,
                    'release_date' => Carbon::now()->toIso8601String(),
                    'release_date_formatted' => Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB',
                    'updated_by' => 'Sistem SIPADI',
                    'notes' => 'Rilis awal sistem persuratan & kearsipan digital SIPADI',
                    'is_active' => true,
                ],
            ],
        ];
    }
}
