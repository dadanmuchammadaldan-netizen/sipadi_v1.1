<?php

namespace App\Http\Controllers\KlasifikasiArsip;

use App\Http\Controllers\Controller;
use App\Exports\ArrayExport;
use App\Http\Requests\KlasifikasiArsip\StoreKlasifikasiArsipRequest;
use App\Http\Requests\KlasifikasiArsip\UpdateKlasifikasiArsipRequest;
use App\Http\Requests\KlasifikasiArsip\UpdateKlasifikasiArsipStatusRequest;
use App\Models\KlasifikasiArsip\KlasifikasiArsip as MasterKlasifikasiArsip;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class KlasifikasiArsipController extends Controller
{
    public function index(Request $request): View
    {
        $klasifikasiArsips = MasterKlasifikasiArsip::query()
            ->select(['id_kodearsip', 'kode_arsip', 'nama_kodearsip', 'deskripsi', 'status_id'])
            ->with('status')
            ->orderBy('id_kodearsip', 'asc')
            ->get();

        return view('klasifikasi-arsip.index', [
            'klasifikasiArsips' => $klasifikasiArsips,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): View
    {
        return view('klasifikasi-arsip.create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = MasterKlasifikasiArsip::query()
            ->select(['id_kodearsip', 'kode_arsip', 'nama_kodearsip', 'deskripsi', 'status_id'])
            ->with('status')
            ->orderBy('id_kodearsip', 'asc')
            ->get()
            ->map(static function (MasterKlasifikasiArsip $klasifikasiArsip): array {
                return [
                    $klasifikasiArsip->id_kodearsip,
                    $klasifikasiArsip->kode_arsip ?? '-',
                    $klasifikasiArsip->nama_kodearsip_display ?? '-',
                    $klasifikasiArsip->deskripsi ?? '-',
                    $klasifikasiArsip->status?->nama_status ?? '-',
                ];
            })
            ->all();

        $headings = ['ID Arsip', 'Kode Arsip', 'Nama Klasifikasi Arsip', 'Deskripsi', 'Status'];
        $filename = 'klasifikasi_arsip_'.now()->format('Ymd_His').'.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function store(StoreKlasifikasiArsipRequest $request): RedirectResponse
    {
        MasterKlasifikasiArsip::create($request->validated());

        return redirect()
            ->route('klasifikasi-arsip.index')
            ->with('success', 'Data klasifikasi arsip berhasil ditambahkan.');
    }

    public function edit(MasterKlasifikasiArsip $klasifikasiArsip): View
    {
        return view('klasifikasi-arsip.edit', [
            'klasifikasiArsip' => $klasifikasiArsip,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateKlasifikasiArsipRequest $request, MasterKlasifikasiArsip $klasifikasiArsip): RedirectResponse
    {
        $klasifikasiArsip->update($request->validated());

        return redirect()
            ->route('klasifikasi-arsip.index', $this->indexQueryParams($request))
            ->with('success', 'Data klasifikasi arsip berhasil diperbarui.');
    }

    public function updateStatus(UpdateKlasifikasiArsipStatusRequest $request, MasterKlasifikasiArsip $klasifikasiArsip): RedirectResponse
    {
        $klasifikasiArsip->update($request->validated());

        return redirect()
            ->route('klasifikasi-arsip.index', $this->indexQueryParams($request))
            ->with('success', 'Status klasifikasi arsip berhasil diperbarui.');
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
