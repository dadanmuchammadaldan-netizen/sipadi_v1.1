<?php

namespace App\Http\Controllers\KuotaBackdate;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaSuratKeluar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class KuotaSuratKeluarController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePicBackdate($request);

        $kuotaSuratKeluarRows = KuotaSuratKeluar::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_surat_keluar.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_surat_keluar.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_surat_keluar.kuota',
            ]);

        $jabatanOptions = Jabatan::query()
            ->leftJoin('tb_jabatan_assignment', function ($join) {
                $join->on('tb_jabatan_assignment.jabatan_id', '=', 'tb_jabatan.id_jabatan')
                    ->where('tb_jabatan_assignment.status', '=', JabatanAssignment::STATUS_AKTIF);
            })
            ->leftJoin('tb_karyawan', function ($join) {
                $join->on('tb_karyawan.id_karyawan', '=', 'tb_jabatan_assignment.karyawan_id')
                    ->where('tb_karyawan.status_id', '=', 1);
            })
            ->where('tb_jabatan.status_id', 1)
            ->whereNotIn('nama_jabatan', ['Superadmin', '-'])
            ->groupBy('tb_jabatan.id_jabatan', 'tb_jabatan.nama_jabatan', 'tb_jabatan.urutan')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_jabatan.id_jabatan',
                'tb_jabatan.nama_jabatan',
                DB::raw("GROUP_CONCAT(DISTINCT tb_karyawan.nama_karyawan ORDER BY tb_karyawan.nama_karyawan SEPARATOR ', ') as nama_karyawan"),
            ]);

        return view('kuota-backdate.surat-keluar.index', compact('kuotaSuratKeluarRows', 'jabatanOptions'));
    }

    public function export(Request $request)
    {
        $this->authorizePicBackdate($request);
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $kuotaSuratKeluarRows = KuotaSuratKeluar::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_surat_keluar.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_surat_keluar.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_surat_keluar.kuota',
            ]);

        $rows = [];
        foreach ($kuotaSuratKeluarRows as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->pejabat ?? '-',
                (int) ($item->kuota ?? 0),
            ];
        }

        $headings = ['No', 'Pejabat Akses', 'Total Kuota'];
        $filename = 'kuota_backdate_surat_keluar_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function tambah(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
            'jumlah' => ['required', 'numeric', 'min:1'],
        ]);

        $kuotaSuratKeluar = KuotaSuratKeluar::firstOrNew([
            'jabatan_id' => (int) $validated['jabatan_id'],
        ]);

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        if (! $kuotaSuratKeluar->exists) {
            $kuotaSuratKeluar->kuota = 0;
            $kuotaSuratKeluar->created_by = $karyawanId;
        }

        $kuotaSebelum = (int) ($kuotaSuratKeluar->kuota ?? 0);
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaSuratKeluar->kuota = (int) ($kuotaSuratKeluar->kuota ?? 0) + (int) $validated['jumlah'];
        $kuotaSuratKeluar->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_keluar',
            'aksi' => 'tambah',
            'jabatan_id' => (int) $validated['jabatan_id'],
            'kuota_sebelum' => $kuotaSebelum,
            'jumlah_perubahan' => $jumlahPerubahan,
            'kuota_sesudah' => $kuotaSebelum + $jumlahPerubahan,
            'pelaku_id' => $karyawanId,
            'nomor_dokumen' => null,
            'perihal' => null,
            'penandatangan_id' => null,
            'penandatangan_nama' => null,
            'keterangan' => null,
        ]);

        $kuotaSuratKeluar->save();

        return redirect()
            ->route('kuota-backdate.surat-keluar.index')
            ->with('success', 'Kuota Surat Keluar berhasil ditambahkan.');
    }

    public function kurang(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
            'jumlah' => ['required', 'numeric', 'min:1'],
        ]);

        $kuotaSuratKeluar = KuotaSuratKeluar::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaSuratKeluar) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Surat Keluar untuk jabatan tersebut belum tersedia.',
            ]);
        }

        if ((int) $validated['jumlah'] > (int) $kuotaSuratKeluar->kuota) {
            return back()->withErrors([
                'jumlah' => 'Jumlah pengurangan melebihi kuota Surat Keluar saat ini.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaSuratKeluar->kuota;
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaSuratKeluar->kuota = (int) $kuotaSuratKeluar->kuota - (int) $validated['jumlah'];
        $kuotaSuratKeluar->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_keluar',
            'aksi' => 'kurang',
            'jabatan_id' => (int) $validated['jabatan_id'],
            'kuota_sebelum' => $kuotaSebelum,
            'jumlah_perubahan' => $jumlahPerubahan,
            'kuota_sesudah' => $kuotaSebelum - $jumlahPerubahan,
            'pelaku_id' => $karyawanId,
            'nomor_dokumen' => null,
            'perihal' => null,
            'penandatangan_id' => null,
            'penandatangan_nama' => null,
            'keterangan' => null,
        ]);

        $kuotaSuratKeluar->save();

        return redirect()
            ->route('kuota-backdate.surat-keluar.index')
            ->with('success', 'Kuota Surat Keluar berhasil dikurangi.');
    }

    public function reset(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
        ]);

        $kuotaSuratKeluar = KuotaSuratKeluar::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaSuratKeluar) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Surat Keluar untuk jabatan tersebut belum tersedia.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaSuratKeluar->kuota;

        $kuotaSuratKeluar->kuota = 0;
        $kuotaSuratKeluar->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_keluar',
            'aksi' => 'reset',
            'jabatan_id' => (int) $validated['jabatan_id'],
            'kuota_sebelum' => $kuotaSebelum,
            'jumlah_perubahan' => $kuotaSebelum,
            'kuota_sesudah' => 0,
            'pelaku_id' => $karyawanId,
            'nomor_dokumen' => null,
            'perihal' => null,
            'penandatangan_id' => null,
            'penandatangan_nama' => null,
            'keterangan' => null,
        ]);

        $kuotaSuratKeluar->save();

        return redirect()
            ->route('kuota-backdate.surat-keluar.index')
            ->with('success', 'Kuota Surat Keluar berhasil direset.');
    }

    private function authorizePicBackdate(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof Karyawan || ! ($user->loadMissing('lvjabatan')->isPicBackdate() || $user->isSuperAdmin())) {
            abort(403, 'Anda tidak memiliki akses ke Kuota Backdate.');
        }
    }
}
