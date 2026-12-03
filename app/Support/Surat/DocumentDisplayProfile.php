<?php

namespace App\Support\Surat;

enum DocumentDisplayProfile: string
{
    case INFORMATION_ONLY = 'information_only';
    case INFORMATION_CONTENT_NOTES = 'information_content_notes';

    /**
     * @return array<int, string>
     */
    public function tabs(): array
    {
        return match ($this) {
            self::INFORMATION_ONLY => ['informasi'],
            self::INFORMATION_CONTENT_NOTES => ['informasi', 'isi_surat', 'catatan'],
        };
    }
}
