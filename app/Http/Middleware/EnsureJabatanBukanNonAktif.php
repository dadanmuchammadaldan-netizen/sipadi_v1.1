<?php

namespace App\Http\Middleware;

use App\Enums\JabatanNama;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureJabatanBukanNonAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // ambil nama jabatan dari relasi tb_jabatan
        $namaJabatan = $user?->jabatan?->nama_jabatan; // sesuaikan field: nama / nama_jabatan

        if ($namaJabatan === JabatanNama::NON_AKTIF) {
            abort(403, 'Jabatan Anda Non aktif. Tidak dapat membuat/kirim memorandum.');
        }

        return $next($request);
    }
}
