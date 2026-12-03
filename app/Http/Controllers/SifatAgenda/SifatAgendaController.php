<?php

namespace App\Http\Controllers\SifatAgenda;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\SifatAgenda\StoreSifatAgendaRequest;
use App\Http\Requests\SifatAgenda\UpdateSifatAgendaRequest;
use App\Http\Requests\SifatAgenda\UpdateSifatAgendaStatusRequest;
use App\Models\SifatAgenda\SifatAgenda as MasterSifatAgenda;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class SifatAgendaController extends Controller
{
    public function index(Request $request): View
    {
        $sifatAgendas = MasterSifatAgenda::query()
            ->select(['id_sifatagenda', 'nama_sifatagenda', 'status_id'])
            ->with('status')
            ->orderBy('id_sifatagenda', 'asc')
            ->get();

        return view('sifat-agenda.index', [
            'sifatAgendas' => $sifatAgendas,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $sifatAgendas = MasterSifatAgenda::query()
            ->select(['id_sifatagenda', 'nama_sifatagenda', 'status_id'])
            ->with('status')
            ->orderBy('id_sifatagenda', 'asc')
            ->get();

        $rows = [];
        foreach ($sifatAgendas as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->id_sifatagenda,
                $item->nama_sifatagenda ?? '-',
                $item->status?->nama_status ?? 'Aktif',
            ];
        }

        $headings = ['No', 'ID Sifat Agenda', 'Nama Sifat Agenda', 'Status'];
        $filename = 'sifat_agenda_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('sifat-agenda.create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(StoreSifatAgendaRequest $request): RedirectResponse
    {
        MasterSifatAgenda::create($request->validated());

        return redirect()
            ->route('sifat-agenda.index')
            ->with('success', 'Data sifat agenda berhasil ditambahkan.');
    }

    public function edit(MasterSifatAgenda $sifatAgenda): View
    {
        return view('sifat-agenda.edit', [
            'sifatAgenda' => $sifatAgenda,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateSifatAgendaRequest $request, MasterSifatAgenda $sifatAgenda): RedirectResponse
    {
        $sifatAgenda->update($request->validated());

        return redirect()
            ->route('sifat-agenda.index', $this->indexQueryParams($request))
            ->with('success', 'Data sifat agenda berhasil diperbarui.');
    }

    public function updateStatus(UpdateSifatAgendaStatusRequest $request, MasterSifatAgenda $sifatAgenda): RedirectResponse
    {
        $sifatAgenda->update($request->validated());

        return redirect()
            ->route('sifat-agenda.index', $this->indexQueryParams($request))
            ->with('success', 'Status sifat agenda berhasil diperbarui.');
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
