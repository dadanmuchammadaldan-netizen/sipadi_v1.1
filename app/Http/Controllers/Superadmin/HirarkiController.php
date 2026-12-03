<?php

namespace App\Http\Controllers\Superadmin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Hirarki;
use App\Models\Jabatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class HirarkiController extends Controller
{
    public function index()
    {
        $hirarkis = Hirarki::with([
            'jabatanAtas.direktorat',
            'jabatanBawah.direktorat',
        ])
            ->leftJoin('tb_jabatan as jabatan_atas', 'tb_hirarki.id_atas', '=', 'jabatan_atas.id_jabatan')
            ->leftJoin('tb_jabatan as jabatan_bawah', 'tb_hirarki.id_bawah', '=', 'jabatan_bawah.id_jabatan')
            ->leftJoin('tb_direktorat as direktorat_atas', 'jabatan_atas.direktorat_id', '=', 'direktorat_atas.id_direktorat')
            ->leftJoin('tb_direktorat as direktorat_bawah', 'jabatan_bawah.direktorat_id', '=', 'direktorat_bawah.id_direktorat')
            ->select('tb_hirarki.*')
            ->orderBy('tb_hirarki.id_hirarki', 'asc')
            ->get();

        return view('superadmin.hirarki.index', compact('hirarkis'));
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $hirarkis = Hirarki::with([
            'jabatanAtas.direktorat',
            'jabatanBawah.direktorat',
        ])
            ->leftJoin('tb_jabatan as jabatan_atas', 'tb_hirarki.id_atas', '=', 'jabatan_atas.id_jabatan')
            ->leftJoin('tb_jabatan as jabatan_bawah', 'tb_hirarki.id_bawah', '=', 'jabatan_bawah.id_jabatan')
            ->leftJoin('tb_direktorat as direktorat_atas', 'jabatan_atas.direktorat_id', '=', 'direktorat_atas.id_direktorat')
            ->leftJoin('tb_direktorat as direktorat_bawah', 'jabatan_bawah.direktorat_id', '=', 'direktorat_bawah.id_direktorat')
            ->select('tb_hirarki.*')
            ->orderBy('tb_hirarki.id_hirarki', 'asc')
            ->get();

        $rows = [];
        foreach ($hirarkis as $h) {
            $namaDirektorat = $h->jabatanBawah?->direktorat?->nama_direktorat
                ?? $h->jabatanAtas?->direktorat?->nama_direktorat
                ?? '-';

            $rows[] = [
                $h->id_hirarki,
                $h->jabatanAtas?->nama_jabatan ?? '-',
                $h->jabatanBawah?->nama_jabatan ?? '-',
                $namaDirektorat,
            ];
        }

        $headings = ['ID Hirarki', 'Jabatan Atasan', 'Jabatan Bawahan', 'Direktorat'];
        $filename = 'data_hirarki_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create()
    {
        $jabatans = Jabatan::orderBy('nama_jabatan')->get();
        return view('superadmin.hirarki.create', compact('jabatans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_atas' => 'required|exists:tb_jabatan,id_jabatan',
            'id_bawah' => 'required|exists:tb_jabatan,id_jabatan|different:id_atas',
        ], [
            'id_atas.required' => 'Jabatan Atasan wajib dipilih.',
            'id_bawah.required' => 'Jabatan Bawahan wajib dipilih.',
            'id_bawah.different' => 'Jabatan Atasan dan Bawahan tidak boleh sama.',
        ]);

        $nextId = (DB::table('tb_hirarki')->max('id_hirarki') ?? 0) + 1;

        Hirarki::create([
            'id_hirarki' => $nextId,
            'id_atas' => $validated['id_atas'],
            'id_bawah' => $validated['id_bawah'],
            'updateindb' => now(),
        ]);

        return redirect()->route('superadmin.hirarki.index')
            ->with('success', 'Data Hirarki berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $hirarki = Hirarki::findOrFail($id);
        $jabatans = Jabatan::orderBy('nama_jabatan')->get();
        return view('superadmin.hirarki.edit', compact('hirarki', 'jabatans'));
    }

    public function update(Request $request, $id)
    {
        $hirarki = Hirarki::findOrFail($id);

        $validated = $request->validate([
            'id_atas' => 'required|exists:tb_jabatan,id_jabatan',
            'id_bawah' => 'required|exists:tb_jabatan,id_jabatan|different:id_atas',
        ], [
            'id_atas.required' => 'Jabatan Atasan wajib dipilih.',
            'id_bawah.required' => 'Jabatan Bawahan wajib dipilih.',
            'id_bawah.different' => 'Jabatan Atasan dan Bawahan tidak boleh sama.',
        ]);

        $hirarki->update([
            'id_atas' => $validated['id_atas'],
            'id_bawah' => $validated['id_bawah'],
            'updateindb' => now(),
        ]);

        return redirect()->route('superadmin.hirarki.index')
            ->with('success', 'Data Hirarki berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $hirarki = Hirarki::findOrFail($id);
        $hirarki->delete();

        return redirect()->route('superadmin.hirarki.index')
            ->with('success', 'Data Hirarki berhasil dihapus.');
    }
}
