<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

final class SuratMasukOfficialDate
{
    public static function resolveTanggalMasuk(object $suratMasuk): ?Carbon
    {
        foreach (['tanggal_diterima', 'tanggal_surat', 'created_at'] as $attribute) {
            if (isset($suratMasuk->{$attribute}) && filled($suratMasuk->{$attribute})) {
                return self::parseCarbon($suratMasuk->{$attribute});
            }
        }

        return null;
    }

    public static function resolveTanggalMasukDateString(object $suratMasuk): ?string
    {
        return self::resolveTanggalMasuk($suratMasuk)?->toDateString();
    }

    public static function resolveCreatedAtForPersistedDate(
        CarbonInterface|string|null $tanggal,
        CarbonInterface|string|null $clockSource = null
    ): Carbon {
        $baseDate = self::parseCarbon($tanggal) ?? Carbon::now();
        $clock = self::parseCarbon($clockSource) ?? Carbon::now();

        return $baseDate->copy()->setTime($clock->hour, $clock->minute, $clock->second);
    }

    public static function resolveDisposisiTransactionTimestamp(
        object $suratMasuk,
        CarbonInterface|string|null $clockSource = null
    ): Carbon {
        $tanggalMasuk = self::resolveTanggalMasuk($suratMasuk);
        $createdAt = isset($suratMasuk->created_at) ? self::parseCarbon($suratMasuk->created_at) : null;

        if ($tanggalMasuk === null) {
            return $createdAt?->copy() ?? Carbon::now();
        }

        if ($createdAt !== null && $createdAt->toDateString() === $tanggalMasuk->toDateString()) {
            return $createdAt->copy();
        }

        return self::resolveCreatedAtForPersistedDate(
            $tanggalMasuk,
            $clockSource ?? $createdAt ?? Carbon::now()
        );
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
