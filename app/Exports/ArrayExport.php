<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ArrayExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(
        private readonly array $rows,
        private readonly array $headings
    ) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return array_map(fn (array $row): array => array_map(
            fn ($v) => is_string($v) && $v !== '-' && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v,
            $row
        ), $this->rows);
    }
}

