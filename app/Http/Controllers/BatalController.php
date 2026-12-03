<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratTugas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class BatalController extends Controller
{
    public function memorandum()
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $memos = Memo::with([
            'pembuat.jabatan',
            'penandatanganKaryawan.jabatan',
        ])
            ->whereIn('status_memo', [
                Memo::STATUS_BATAL,
                Memo::STATUS_FINAL_DIBATALKAN,
                'batal',
                'dibatalkan',
            ])
            ->visibleTo($user)
            ->orderByDesc('updated_at')
            ->get();

        return view('batal.memorandum', compact('memos'));
    }

    public function suratKeluar()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'hasAdminPrivileges') && $user->hasAdminPrivileges();

        $query = SuratKeluar::with([
            'pembuat.jabatan',
            'penandatangan.jabatan',
            'pemeriksa.jabatan',
        ])
            ->whereIn('status_surat', [
                SuratKeluar::STATUS_BATAL,
                SuratKeluar::STATUS_FINAL_DIBATALKAN,
                'batal',
                'dibatalkan',
            ]);

        if (! $isSuperAdmin) {
            $userId = (int) ($user->id_karyawan ?? 0);
            $superiorIds = method_exists($user, 'isSekretaris') && $user->isSekretaris()
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedActorIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorIds))));

            $query->where(function ($q) use ($allowedActorIds) {
                $q->whereIn('pembuat_id', $allowedActorIds)
                    ->orWhereIn('pemeriksa_id', $allowedActorIds)
                    ->orWhereIn('penandatangan_id', $allowedActorIds);

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $q->orWhereHas('pemeriksaRelasi', function ($chainQuery) use ($allowedActorIds) {
                        $chainQuery->whereIn('karyawan_id', $allowedActorIds);
                    });
                }

                if (Schema::hasTable('tb_surat_keluar_penerima')) {
                    $q->orWhereHas('penerima', function ($penerimaQuery) use ($allowedActorIds) {
                        $penerimaQuery->whereIn('id_karyawan', $allowedActorIds);
                    });
                }

                if (Schema::hasTable('tb_tembusan_suratkeluar')) {
                    $q->orWhereHas('tembusanSuratKeluar', function ($tembusanQuery) use ($allowedActorIds) {
                        $tembusanQuery->whereIn('id_karyawan', $allowedActorIds);
                    });
                }
            });
        }

        $suratKeluar = $query->orderByDesc('updated_at')->get();

        return view('batal.suratkeluar', compact('suratKeluar'));
    }

    public function suratTugas()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $isSuperAdmin = method_exists($user, 'hasAdminPrivileges') && $user->hasAdminPrivileges();

        $query = SuratTugas::with(['pembuat.jabatan', 'penandatangan.jabatan'])
            ->whereIn('status_surat', [
                SuratTugas::STATUS_BATAL,
                'batal',
                'dibatalkan',
            ]);

        if (! $isSuperAdmin) {
            $userId = (int) ($user->id_karyawan ?? 0);
            $query->where(function ($q) use ($userId) {
                $q->where('pembuat_id', $userId)
                    ->orWhere('penandatangan_id', $userId);

                if (Schema::hasTable('tb_surat_tugas_personil')) {
                    $q->orWhereHas('personil', function ($pq) use ($userId) {
                        $pq->where('karyawan_id', $userId);
                    });
                }
            });
        }

        $suratTugas = $query->orderByDesc('updated_at')->get();

        return view('batal.surattugas', compact('suratTugas'));
    }
}
