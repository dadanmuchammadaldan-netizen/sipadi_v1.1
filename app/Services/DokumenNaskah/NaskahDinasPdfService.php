<?php

namespace App\Services\DokumenNaskah;

use App\Models\DokumenNaskah\DokumenNaskah;
use Barryvdh\DomPDF\Facade\Pdf;

class NaskahDinasPdfService
{
    public function renderPdfBinary(DokumenNaskah $dokumen): string
    {
        return Pdf::loadView('naskah_dinas.pdf.cetak', [
            'dokumen' => $dokumen,
        ])
            ->setPaper('A4', 'portrait')
            ->output();
    }
}
