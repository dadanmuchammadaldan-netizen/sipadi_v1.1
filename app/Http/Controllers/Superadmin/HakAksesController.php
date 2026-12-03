<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Level;
use App\Models\LvJabatan;
use Illuminate\Http\Request;

class HakAksesController extends Controller
{
    public function index()
    {
        $karyawans = Karyawan::with(['level', 'lvjabatan'])->orderBy('id_karyawan', 'desc')->get();
        return view('superadmin.hak-akses.index', compact('karyawans'));
    }

    public function edit($id)
    {
        $karyawan = Karyawan::findOrFail($id);
        $levels = Level::all();
        $lvjabatans = LvJabatan::query()
            ->orderBy('squence_lvjabatan')
            ->orderBy('nama_lvjabatan')
            ->get(['id_lvjabatan', 'nama_lvjabatan']);
        return view('superadmin.hak-akses.edit', compact('karyawan', 'levels', 'lvjabatans'));
    }

    public function update(Request $request, $id)
    {
        $karyawan = Karyawan::findOrFail($id);

        $validated = $request->validate([
            'level_id' => 'required|integer',
            'lvjabatan_id' => 'required|integer|exists:tb_lvjabatan,id_lvjabatan',
        ], [
            'level_id.required' => 'Level akses wajib dipilih.',
            'lvjabatan_id.required' => 'Level jabatan wajib dipilih.',
            'lvjabatan_id.exists' => 'Level jabatan yang dipilih tidak valid.',
        ]);

        $karyawan->update([
            'level_id' => $validated['level_id'],
            'lvjabatan_id' => $validated['lvjabatan_id'],
            'updateindb' => now()
        ]);

        return redirect()->route('superadmin.hak-akses.index')
            ->with('success', 'Hak akses karyawan berhasil diperbarui.');
    }
}
