<?php

namespace App\Support;

class PdfUrlHelper
{
    public static function nomorSlug(?string $nomor): string
    {
        $trimmed = trim((string) $nomor);
        if ($trimmed === '') {
            return 'draft';
        }

        $slug = preg_replace('/[^A-Za-z0-9._-]+/', '-', $trimmed);
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'draft';
    }
}
