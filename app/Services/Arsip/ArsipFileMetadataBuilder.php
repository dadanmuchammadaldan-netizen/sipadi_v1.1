<?php

namespace App\Services\Arsip;

class ArsipFileMetadataBuilder
{
    /**
     * TODO: Build archive file metadata rows from source files.
     *
     * @param array<int, array<string, mixed>> $sourceFiles
     * @return array<int, array<string, mixed>>
     */
    public function buildMany(array $sourceFiles): array
    {
        return [];
    }

    /**
     * TODO: Build single archive file metadata row.
     *
     * @param array<string, mixed> $sourceFile
     * @return array<string, mixed>
     */
    public function buildOne(array $sourceFile): array
    {
        return [];
    }
}
