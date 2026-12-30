<?php

namespace App\Http\Controllers\KodeNaskah;

use App\Http\Controllers\Controller;
use App\Exports\ArrayExport;
use App\Http\Requests\KodeNaskah\StoreKodeNaskahRequest;
use App\Http\Requests\KodeNaskah\UpdateKodeNaskahRequest;
use App\Http\Requests\KodeNaskah\UpdateKodeNaskahStatusRequest;
use App\Models\KodeNaskah\KodeNaskah as MasterKodeNaskah;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class KodeNaskahController extends Controller
{
    public function index(Request $request): View
    {
        $kodeNaskahs = MasterKodeNaskah::query()
            ->select(['id_kodenaskah', 'kode_naskah', 'nama_kodenaskah', 'deskripsi', 'status_id'])
            ->with('status')
            ->orderBy('id_kodenaskah', 'asc')
            ->get();

        return view('kode-naskah.index', [
            'kodeNaskahs' => $kodeNaskahs,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): View
    {
        return view('kode-naskah.create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = MasterKodeNaskah::query()
            ->select(['id_kodenaskah', 'kode_naskah', 'nama_kodenaskah', 'deskripsi', 'status_id'])
            ->with('status')
            ->orderBy('id_kodenaskah', 'asc')
            ->get()
            ->map(static function (MasterKodeNaskah $kodeNaskah): array {
                return [
                    $kodeNaskah->id_kodenaskah,
                    $kodeNaskah->kode_naskah ?? '-',
                    $kodeNaskah->nama_kodenaskah ?? '-',
                    $kodeNaskah->deskripsi ?? '-',
                    $kodeNaskah->status?->nama_status ?? '-',
                ];
            })
            ->all();

        $headings = ['ID Naskah', 'Kode Naskah', 'Nama Kode Naskah', 'Deskripsi', 'Status'];
        $filename = 'kode_naskah_'.now()->format('Ymd_His').'.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function store(StoreKodeNaskahRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['allowed_modules'] = array_values($request->input('allowed_modules', []));
        MasterKodeNaskah::create($data);

        return redirect()
            ->route('kode-naskah.index')
            ->with('success', 'Data kode naskah berhasil ditambahkan.');
    }

    public function edit(MasterKodeNaskah $kodeNaskah): View
    {
        return view('kode-naskah.edit', [
            'kodeNaskah' => $kodeNaskah,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateKodeNaskahRequest $request, MasterKodeNaskah $kodeNaskah): RedirectResponse
    {
        $data = $request->validated();
        $data['allowed_modules'] = (int) ($data['status_id'] ?? 0) === 1
            ? array_values($data['allowed_modules'] ?? [])
            : [];
        $kodeNaskah->update($data);

        return redirect()
            ->route('kode-naskah.index', $this->indexQueryParams($request))
            ->with('success', 'Data kode naskah berhasil diperbarui.');
    }

    public function updateStatus(UpdateKodeNaskahStatusRequest $request, MasterKodeNaskah $kodeNaskah): RedirectResponse
    {
        $data = $request->validated();
        if ((int) ($data['status_id'] ?? 0) !== 1) {
            $data['allowed_modules'] = [];
        }
        $kodeNaskah->update($data);

        return redirect()
            ->route('kode-naskah.index', $this->indexQueryParams($request))
            ->with('success', 'Status kode naskah berhasil diperbarui.');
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
