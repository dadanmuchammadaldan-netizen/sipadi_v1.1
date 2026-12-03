<?php

namespace App\Http\Controllers;

use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use Illuminate\Support\Facades\Auth;

class ArsipController extends Controller
{
    public function memorandum()
    {
        $user = Auth::user();

        $memos = Memo::with([
            'pembuat.jabatan',
            'penandatanganKaryawan.jabatan',
            'penerima.karyawan.jabatan',
        ])
            ->where('status_memo', Memo::STATUS_SELESAI)
            ->visibleTo($user)
            ->orderByDesc('tanggal_memo')
            ->get();

        return view('arsip.memorandum', compact('memos'));
    }

    public function suratKeluar()
    {
        $user = Auth::user();

        $suratKeluar = SuratKeluar::with(['pembuat.jabatan', 'penandatangan.jabatan'])
            ->where('status_surat', SuratKeluar::STATUS_SELESAI)
            ->orderByDesc('created_at')
            ->get();

        return view('arsip.suratkeluar', compact('suratKeluar'));
    }

    public function suratMasuk()
    {
        $user = Auth::user();

        $userId = (int) $user->id_karyawan;

        $suratMasuk = SuratMasuk::with(['tujuan.jabatan', 'diinputOleh.jabatan'])
            ->where(function ($query) use ($userId): void {
                $query->where('diinput_oleh', $userId)
                    ->orWhere('tujuan_id', $userId)
                    ->orWhereHas('ccSuratMasuk', function ($ccQuery) use ($userId): void {
                        $ccQuery->where('karyawan_id', $userId);
                    });
            })
            ->orderByDesc('tanggal_diterima')
            ->get();

        return view('arsip.suratmasuk', compact('suratMasuk'));
    }

    public function suratTugas()
    {
        $suratTugas = SuratTugas::with(['pembuat.jabatan', 'penandatangan.jabatan'])
            ->where('status_surat', SuratTugas::STATUS_SELESAI)
            ->orderByDesc('tanggal_surat')
            ->get();

        return view('arsip.surattugas', compact('suratTugas'));
    }
}
