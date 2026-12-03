<?php

namespace App\Http\Controllers\KodeJabatan;

use App\Http\Controllers\Controller;
use App\Http\Requests\KodeJabatan\StoreKodeJabatanRequest;
use App\Http\Requests\KodeJabatan\UpdateKodeJabatanRequest;
use App\Http\Requests\KodeJabatan\UpdateKodeJabatanStatusRequest;
use App\Exports\ArrayExport;
use App\Models\Jabatan\Jabatan as MasterJabatan;
use App\Models\KodeJabatan\KodeJabatan as MasterKodeJabatan;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class KodeJabatanController extends Controller
{
    public function index(Request $request): View
    {
        $kodeJabatans = MasterKodeJabatan::query()
            ->select('tb_kodejabatan.*')
            ->leftJoin('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kodejabatan.pemilik_kode')
            ->with(['jabatan.direktorat', 'jabatan.levelJabatan', 'status'])
            ->orderBy('tb_kodejabatan.id_kodejabatan', 'asc')
            ->get();

        return view('kode-jabatan.index', [
            'kodeJabatans' => $kodeJabatans,
            'jabatanOptions' => $this->jabatanOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = MasterKodeJabatan::query()
            ->select('tb_kodejabatan.*')
            ->leftJoin('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_kodejabatan.pemilik_kode')
            ->with(['jabatan', 'status'])
            ->orderBy('tb_kodejabatan.id_kodejabatan', 'asc')
            ->get()
            ->map(static function (MasterKodeJabatan $kodeJabatan): array {
                return [
                    $kodeJabatan->id_kodejabatan,
                    $kodeJabatan->kode_jabatan ?? '-',
                    $kodeJabatan->jabatan?->nama_jabatan ?? '-',
                    $kodeJabatan->status?->nama_status ?? '-',
                ];
            })
            ->all();

        $headings = ['ID', 'Kode Jabatan', 'Jabatan', 'Status'];
        $filename = 'kode_jabatan_'.now()->format('Ymd_His').'.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('kode-jabatan.create', [
            'jabatanOptions' => $this->jabatanOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(StoreKodeJabatanRequest $request): RedirectResponse
    {
        MasterKodeJabatan::create($request->validated());

        return redirect()
            ->route('kode-jabatan.index')
            ->with('success', 'Data kode jabatan berhasil ditambahkan.');
    }

    public function edit(MasterKodeJabatan $kodeJabatan): View
    {
        return view('kode-jabatan.edit', [
            'kodeJabatan' => $kodeJabatan,
            'jabatanOptions' => $this->jabatanOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateKodeJabatanRequest $request, MasterKodeJabatan $kodeJabatan): RedirectResponse
    {
        $kodeJabatan->update($request->validated());

        return redirect()
            ->route('kode-jabatan.index', $this->indexQueryParams($request))
            ->with('success', 'Data kode jabatan berhasil diperbarui.');
    }

    public function updateStatus(UpdateKodeJabatanStatusRequest $request, MasterKodeJabatan $kodeJabatan): RedirectResponse
    {
        $kodeJabatan->update($request->validated());

        return redirect()
            ->route('kode-jabatan.index', $this->indexQueryParams($request))
            ->with('success', 'Status kode jabatan berhasil diperbarui.');
    }

    public function destroy(Request $request, MasterKodeJabatan $kodeJabatan): RedirectResponse
    {
        $kodeJabatan->delete();

        return redirect()
            ->route('kode-jabatan.index', $this->indexQueryParams($request))
            ->with('success', 'Data kode jabatan berhasil dihapus.');
    }

    private function jabatanOptions(): Collection
    {
        return MasterJabatan::query()
            ->select('tb_jabatan.*')
            ->leftJoin('tb_direktorat', 'tb_direktorat.id_direktorat', '=', 'tb_jabatan.direktorat_id')
            ->leftJoin('tb_lvjabatan', 'tb_lvjabatan.id_lvjabatan', '=', 'tb_jabatan.lvjabatan_id')
            ->where('tb_jabatan.status_id', 1)
            ->whereRaw('LOWER(TRIM(tb_jabatan.nama_jabatan)) <> ?', ['superadmin'])
            ->with(['direktorat', 'levelJabatan'])
            ->orderByRaw('CASE WHEN tb_direktorat.squence_direktorat IS NULL OR tb_direktorat.squence_direktorat = 0 THEN 999999 ELSE tb_direktorat.squence_direktorat END ASC')
            ->orderByRaw('CASE WHEN tb_lvjabatan.squence_lvjabatan IS NULL OR tb_lvjabatan.squence_lvjabatan = 0 THEN 999999 ELSE tb_lvjabatan.squence_lvjabatan END ASC')
            ->orderByRaw('CASE WHEN tb_jabatan.urutan IS NULL OR tb_jabatan.urutan = 0 THEN 999999 ELSE tb_jabatan.urutan END ASC')
            ->orderBy('tb_jabatan.nama_jabatan')
            ->orderBy('tb_jabatan.id_jabatan')
            ->get();
    }

    private function statusOptions(): Collection
    {
        return Status::query()
            ->orderBy('id_status')
            ->get(['id_status', 'nama_status']);
    }

    private function indexQueryParams(Request $request): array
    {
        return array_filter([
            'page' => $request->input('page'),
            'per_page' => $request->input('per_page'),
        ], static fn ($value) => filled($value));
    }
}
