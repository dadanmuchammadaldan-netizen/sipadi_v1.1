<?php

namespace App\Http\Controllers\Superadmin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\FormatSurat;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class FormatSuratController extends Controller
{
    public function index()
    {
        $formats = FormatSurat::orderBy('id_format_surat', 'asc')->get();
        return view('superadmin.format-surat.index', compact('formats'));
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $formats = FormatSurat::orderBy('id_format_surat', 'asc')->get();

        $rows = [];
        foreach ($formats as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->id_format_surat,
                $item->kode_format ?? '-',
                $item->nama_format ?? '-',
                $item->keterangan ?? '-',
            ];
        }

        $headings = ['No', 'ID Format', 'Kode Format', 'Nama Format', 'Keterangan'];
        $filename = 'format_surat_keluar_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create()
    {
        return view('superadmin.format-surat.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_format' => 'required|string|max:50|unique:tb_format_surat,kode_format',
            'nama_format' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
        ], [
            'kode_format.required' => 'Kode Format wajib diisi.',
            'kode_format.unique' => 'Kode Format sudah terdaftar.',
            'nama_format.required' => 'Nama Format wajib diisi.',
        ]);

        FormatSurat::create($validated);

        return redirect()->route('superadmin.format-surat.index')
            ->with('success', 'Format Surat Keluar berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $format = FormatSurat::findOrFail($id);
        return view('superadmin.format-surat.edit', compact('format'));
    }

    public function update(Request $request, $id)
    {
        $format = FormatSurat::findOrFail($id);

        $validated = $request->validate([
            'kode_format' => 'required|string|max:50|unique:tb_format_surat,kode_format,' . $id . ',id_format_surat',
            'nama_format' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
        ], [
            'kode_format.required' => 'Kode Format wajib diisi.',
            'kode_format.unique' => 'Kode Format sudah terdaftar.',
            'nama_format.required' => 'Nama Format wajib diisi.',
        ]);

        $format->update($validated);

        return redirect()->route('superadmin.format-surat.index')
            ->with('success', 'Format Surat Keluar berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $format = FormatSurat::findOrFail($id);
        $format->delete();

        return redirect()->route('superadmin.format-surat.index')
            ->with('success', 'Format Surat Keluar berhasil dihapus.');
    }
}
