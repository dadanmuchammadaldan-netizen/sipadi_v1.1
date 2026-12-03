<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use Illuminate\Http\Request;

class AksesMenuConceptController extends Controller
{
    public function index()
    {
        $karyawans = Karyawan::with(['jabatan', 'status'])->orderBy('id_karyawan', 'desc')->get();
        return view('superadmin.akses-menu.index', compact('karyawans'));
    }

    public function show($id)
    {
        $karyawan = Karyawan::with(['jabatan', 'status'])->findOrFail($id);
        
        // Mock data menu for UI layout concept
        $menus = [
            ['name' => 'Dashboard', 'active' => true],
            ['name' => 'Memorandum', 'active' => false],
            ['name' => 'Surat', 'active' => false],
            ['name' => 'Kotak Proses', 'active' => false],
            ['name' => 'Kuota Backdate', 'active' => false],
            ['name' => 'Akses Menu', 'active' => false],
        ];

        return view('superadmin.akses-menu.show', compact('karyawan', 'menus'));
    }
}
