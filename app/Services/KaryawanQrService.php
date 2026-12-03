<?php

namespace App\Services;

use App\Models\KaryawanQr;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KaryawanQrService
{
    public static function generateOrGet($karyawan)
    {
        $payload = json_encode([
            'karyawan_id' => $karyawan->id_karyawan,
            'nik' => $karyawan->nik,
            'nama' => $karyawan->nama_karyawan,
            'jabatan' => optional($karyawan->jabatan)->nama_jabatan,
        ]);

        $nikClean = preg_replace('/[^A-Za-z0-9]/', '', (string) $karyawan->nik);
        $namaSlug = Str::slug($karyawan->nama_karyawan);
        $filename = $nikClean.'-'.$namaSlug.'.svg';

        $qr = KaryawanQr::where('karyawan_id', $karyawan->id_karyawan)
            ->where('is_active', 1)
            ->first();

        if ($qr) {
            $path = filled($qr->qr_path)
                ? (string) $qr->qr_path
                : StoragePathService::legacyQrKaryawanPath($filename);

            if (! Storage::disk('public')->exists($path)) {
                self::writeQrFile($path, $payload);
            }

            $updates = [];

            if ((string) $qr->qr_path !== $path) {
                $updates['qr_path'] = $path;
            }

            if ((string) $qr->payload !== $payload) {
                $updates['payload'] = $payload;
            }

            if ((int) $qr->is_active !== 1) {
                $updates['is_active'] = 1;
            }

            if ($updates !== []) {
                $qr->forceFill($updates)->save();
            }

            return $qr->fresh();
        }
        $path = StoragePathService::legacyQrKaryawanPath($filename);

        if (! Storage::disk('public')->exists($path)) {
            self::writeQrFile($path, $payload);
        }

        return KaryawanQr::create([
            'karyawan_id' => $karyawan->id_karyawan,
            'qr_path' => $path,
            'payload' => $payload,
            'is_active' => 1,
        ]);
    }

    private static function writeQrFile(string $path, string $payload): void
    {
        $renderer = new ImageRenderer(
            new RendererStyle(250),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);
        $svg = $writer->writeString($payload);

        Storage::disk('public')->put($path, $svg);
    }
}
