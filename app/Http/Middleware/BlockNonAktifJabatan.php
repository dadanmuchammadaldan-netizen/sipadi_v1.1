<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BlockNonAktifJabatan
{
    public function handle(Request $request, Closure $next)
    {
        $karyawan = $request->user(); // login kamu (tb_karyawan)

        // Sesuaikan kolom jabatan:
        // kalau di tb_jabatan kolomnya "nama" ganti ->nama_jabatan jadi ->nama
        $namaJabatan = $karyawan?->jabatan?->nama_jabatan;

        if (strtolower(trim((string) $namaJabatan)) === 'non aktif') {
            abort(403, 'Jabatan Anda Non aktif. Tidak dapat membuat/kirim memorandum.');
        }

        return $next($request);
    }
}
