<?php

namespace App\Support;

use App\Models\SuratKeluar;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final class SuratKeluarOfficialDate
{
    public static function resolveOfficialTanggalSurat(object $surat): ?Carbon
    {
        if (! self::isFinished($surat)) {
            return null;
        }

        if (self::isBackdated($surat) && isset($surat->tanggal_surat) && filled($surat->tanggal_surat)) {
            return self::parseCarbon($surat->tanggal_surat);
        }

        $workflowTimestamp = self::resolveWorkflowApprovalTimestamp($surat);
        if ($workflowTimestamp !== null) {
            return $workflowTimestamp;
        }

        if (isset($surat->tanggal_surat) && filled($surat->tanggal_surat)) {
            return self::parseCarbon($surat->tanggal_surat);
        }

        if (isset($surat->updated_at) && filled($surat->updated_at)) {
            return self::parseCarbon($surat->updated_at);
        }

        if (isset($surat->created_at) && filled($surat->created_at)) {
            return self::parseCarbon($surat->created_at);
        }

        return null;
    }

    public static function resolveOfficialTanggalSuratDateString(object $surat): ?string
    {
        return self::resolveOfficialTanggalSurat($surat)?->toDateString();
    }

    public static function resolveNomorScopeTanggal(object $surat): Carbon
    {
        $officialTanggal = self::resolveOfficialTanggalSurat($surat);
        if ($officialTanggal !== null) {
            return $officialTanggal->copy();
        }

        if (isset($surat->tanggal_surat) && filled($surat->tanggal_surat)) {
            return self::parseCarbon($surat->tanggal_surat) ?? Carbon::now();
        }

        if (isset($surat->created_at) && filled($surat->created_at)) {
            return self::parseCarbon($surat->created_at) ?? Carbon::now();
        }

        return Carbon::now();
    }

    private static function resolveWorkflowApprovalTimestamp(object $surat): ?Carbon
    {
        foreach ([
            'approved_at',
            'signed_at',
            'finalized_at',
            'approved_on',
            'signed_on',
            'finalized_on',
            'tanggal_approval',
            'tanggal_persetujuan',
            'tanggal_penandatanganan',
            'tanggal_finalisasi',
            'tanggal_keputusan',
        ] as $attribute) {
            if (isset($surat->{$attribute}) && filled($surat->{$attribute})) {
                return self::parseCarbon($surat->{$attribute});
            }
        }

        foreach (['approval', 'approvals', 'penandatanganApproval', 'penandatanganApprovals'] as $relation) {
            if (! isset($surat->{$relation}) || ! is_iterable($surat->{$relation})) {
                continue;
            }

            $approvedAt = collect($surat->{$relation})
                ->filter(function ($row): bool {
                    $role = strtolower(trim((string) ($row->role ?? '')));
                    $status = strtolower(trim((string) ($row->status ?? '')));

                    return $role === 'penandatangan'
                        && in_array($status, ['approved', 'disetujui', 'selesai'], true);
                })
                ->map(function ($row): ?Carbon {
                    foreach ([
                        'tanggal',
                        'tanggal_keputusan',
                        'approved_at',
                        'signed_at',
                        'finalized_at',
                        'updated_at',
                    ] as $attribute) {
                        if (isset($row->{$attribute}) && filled($row->{$attribute})) {
                            return self::parseCarbon($row->{$attribute});
                        }
                    }

                    return null;
                })
                ->filter()
                ->sortByDesc(fn (Carbon $timestamp): int => $timestamp->getTimestamp())
                ->first();

            if ($approvedAt instanceof Carbon) {
                return $approvedAt;
            }
        }

        return null;
    }

    private static function isFinished(object $surat): bool
    {
        // Khusus Surat Keluar Eksternal Non-QR: jika sudah ada nomor resmi dan berstatus menunggu_ttd,
        // tanggal resmi sudah berlaku untuk cetak fisik sebelum TTD basah
        $isExternal = false;
        if (method_exists($surat, 'isExternalFormat')) {
            $isExternal = $surat->isExternalFormat();
        } elseif (isset($surat->format_surat)) {
            $isExternal = in_array(
                (string) $surat->format_surat,
                ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
                true
            );
        }

        $status = method_exists($surat, 'workflowStatus')
            ? (string) $surat->workflowStatus()
            : (string) ($surat->status_surat ?? '');

        if ($isExternal && $status === SuratKeluar::STATUS_MENUNGGU_TTD && filled($surat->nomor_surat ?? null) && ($surat->nomor_surat ?? '') !== 'DRAFT') {
            return true;
        }

        return $status === SuratKeluar::STATUS_SELESAI;
    }

    private static function isBackdated(object $surat): bool
    {
        return (bool) ($surat->is_backdate ?? false);
    }

    private static function parseCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy();
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value);
        }

        if (! filled($value)) {
            return null;
        }

        return Carbon::parse($value);
    }
}
