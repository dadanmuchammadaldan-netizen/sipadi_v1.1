<?php

namespace App\Http\Controllers\KuotaBackdate;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaSuratMasuk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class KuotaSuratMasukController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePicBackdate($request);

        $kuotaSuratMasukRows = KuotaSuratMasuk::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_surat_masuk.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_surat_masuk.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_surat_masuk.kuota',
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
            ->where('tb_jabatan.nama_jabatan', '!=', 'Superadmin')
            ->groupBy('tb_jabatan.id_jabatan', 'tb_jabatan.nama_jabatan', 'tb_jabatan.urutan')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_jabatan.id_jabatan',
                'tb_jabatan.nama_jabatan',
                DB::raw("GROUP_CONCAT(DISTINCT tb_karyawan.nama_karyawan ORDER BY tb_karyawan.nama_karyawan SEPARATOR ', ') as nama_karyawan"),
            ]);

        return view('kuota-backdate.surat-masuk.index', compact('kuotaSuratMasukRows', 'jabatanOptions'));
    }

    public function export(Request $request)
    {
        $this->authorizePicBackdate($request);
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $kuotaSuratMasukRows = KuotaSuratMasuk::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_surat_masuk.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_surat_masuk.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_surat_masuk.kuota',
            ]);

        $rows = [];
        foreach ($kuotaSuratMasukRows as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->pejabat ?? '-',
                (int) ($item->kuota ?? 0),
            ];
        }

        $headings = ['No', 'Pejabat Akses', 'Total Kuota'];
        $filename = 'kuota_backdate_surat_masuk_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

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

        $kuotaSuratMasuk = KuotaSuratMasuk::firstOrNew([
            'jabatan_id' => (int) $validated['jabatan_id'],
        ]);

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        if (! $kuotaSuratMasuk->exists) {
            $kuotaSuratMasuk->kuota = 0;
            $kuotaSuratMasuk->created_by = $karyawanId;
        }

        $kuotaSebelum = (int) ($kuotaSuratMasuk->kuota ?? 0);
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaSuratMasuk->kuota = (int) ($kuotaSuratMasuk->kuota ?? 0) + (int) $validated['jumlah'];
        $kuotaSuratMasuk->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_masuk',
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

        $kuotaSuratMasuk->save();

        return redirect()
            ->route('kuota-backdate.surat-masuk.index')
            ->with('success', 'Kuota Surat Masuk berhasil ditambahkan.');
    }

    public function kurang(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
            'jumlah' => ['required', 'numeric', 'min:1'],
        ]);

        $kuotaSuratMasuk = KuotaSuratMasuk::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaSuratMasuk) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Surat Masuk untuk jabatan tersebut belum tersedia.',
            ]);
        }

        if ((int) $validated['jumlah'] > (int) $kuotaSuratMasuk->kuota) {
            return back()->withErrors([
                'jumlah' => 'Jumlah pengurangan melebihi kuota Surat Masuk saat ini.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaSuratMasuk->kuota;
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaSuratMasuk->kuota = (int) $kuotaSuratMasuk->kuota - (int) $validated['jumlah'];
        $kuotaSuratMasuk->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_masuk',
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

        $kuotaSuratMasuk->save();

        return redirect()
            ->route('kuota-backdate.surat-masuk.index')
            ->with('success', 'Kuota Surat Masuk berhasil dikurangi.');
    }

    public function reset(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
        ]);

        $kuotaSuratMasuk = KuotaSuratMasuk::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaSuratMasuk) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Surat Masuk untuk jabatan tersebut belum tersedia.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaSuratMasuk->kuota;

        $kuotaSuratMasuk->kuota = 0;
        $kuotaSuratMasuk->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'surat_masuk',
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

        $kuotaSuratMasuk->save();

        return redirect()
            ->route('kuota-backdate.surat-masuk.index')
            ->with('success', 'Kuota Surat Masuk berhasil direset menjadi 0.');
    }

    private function authorizePicBackdate(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof Karyawan || ! ($user->loadMissing('lvjabatan')->isPicBackdate() || $user->isSuperAdmin())) {
            abort(403, 'Anda tidak memiliki akses ke Kuota Backdate.');
        }
    }
}
