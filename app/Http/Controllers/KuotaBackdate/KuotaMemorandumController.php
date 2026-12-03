<?php

namespace App\Http\Controllers\KuotaBackdate;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaMemorandum;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class KuotaMemorandumController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePicBackdate($request);

        $kuotaMemorandumRows = KuotaMemorandum::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_memorandum.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_memorandum.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_memorandum.kuota',
            ]);

        $jabatanOptions = Jabatan::query()
            ->leftJoin('tb_karyawan', function ($join) {
                $join->on('tb_karyawan.jabatan_id', '=', 'tb_jabatan.id_jabatan')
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
                DB::raw('MIN(tb_karyawan.nama_karyawan) as nama_karyawan'),
            ]);

        return view('kuota-backdate.memorandum.index', compact('kuotaMemorandumRows', 'jabatanOptions'));
    }

    public function export(Request $request)
    {
        $this->authorizePicBackdate($request);
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $kuotaMemorandumRows = KuotaMemorandum::query()
            ->join('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kuota_memorandum.jabatan_id')
            ->orderBy('tb_jabatan.urutan')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->get([
                'tb_kuota_memorandum.jabatan_id',
                'tb_jabatan.nama_jabatan as pejabat',
                'tb_kuota_memorandum.kuota',
            ]);

        $rows = [];
        foreach ($kuotaMemorandumRows as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->pejabat ?? '-',
                (int) ($item->kuota ?? 0),
            ];
        }

        $headings = ['No', 'Pejabat Akses', 'Total Kuota'];
        $filename = 'kuota_backdate_memorandum_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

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

        $kuotaMemorandum = KuotaMemorandum::firstOrNew([
            'jabatan_id' => (int) $validated['jabatan_id'],
        ]);

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        if (! $kuotaMemorandum->exists) {
            $kuotaMemorandum->kuota = 0;
            $kuotaMemorandum->created_by = $karyawanId;
        }

        $kuotaSebelum = (int) ($kuotaMemorandum->kuota ?? 0);
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaMemorandum->kuota = (int) ($kuotaMemorandum->kuota ?? 0) + (int) $validated['jumlah'];
        $kuotaMemorandum->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'memorandum',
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

        $kuotaMemorandum->save();

        return redirect()
            ->route('kuota-backdate.memorandum.index')
            ->with('success', 'Kuota Memorandum berhasil ditambahkan.');
    }

    public function kurang(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
            'jumlah' => ['required', 'numeric', 'min:1'],
        ]);

        $kuotaMemorandum = KuotaMemorandum::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaMemorandum) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Memorandum untuk jabatan tersebut belum tersedia.',
            ]);
        }

        if ((int) $validated['jumlah'] > (int) $kuotaMemorandum->kuota) {
            return back()->withErrors([
                'jumlah' => 'Jumlah pengurangan melebihi kuota Memorandum saat ini.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaMemorandum->kuota;
        $jumlahPerubahan = (int) $validated['jumlah'];

        $kuotaMemorandum->kuota = (int) $kuotaMemorandum->kuota - (int) $validated['jumlah'];
        $kuotaMemorandum->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'memorandum',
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

        $kuotaMemorandum->save();

        return redirect()
            ->route('kuota-backdate.memorandum.index')
            ->with('success', 'Kuota Memorandum berhasil dikurangi.');
    }

    public function reset(Request $request)
    {
        $this->authorizePicBackdate($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'numeric'],
        ]);

        $kuotaMemorandum = KuotaMemorandum::query()
            ->where('jabatan_id', (int) $validated['jabatan_id'])
            ->first();

        if (! $kuotaMemorandum) {
            return back()->withErrors([
                'jabatan_id' => 'Kuota Memorandum untuk jabatan tersebut belum tersedia.',
            ]);
        }

        $user = $request->user();
        $karyawanId = $user instanceof Karyawan ? (int) $user->id_karyawan : null;

        $kuotaSebelum = (int) $kuotaMemorandum->kuota;

        $kuotaMemorandum->kuota = 0;
        $kuotaMemorandum->updated_by = $karyawanId;

        HistoryKuotaBackdate::create([
            'modul' => 'memorandum',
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

        $kuotaMemorandum->save();

        return redirect()
            ->route('kuota-backdate.memorandum.index')
            ->with('success', 'Kuota Memorandum berhasil direset.');
    }

    private function authorizePicBackdate(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof Karyawan || ! ($user->loadMissing('lvjabatan')->isPicBackdate() || $user->isSuperAdmin())) {
            abort(403, 'Anda tidak memiliki akses ke Kuota Backdate.');
        }
    }
}
