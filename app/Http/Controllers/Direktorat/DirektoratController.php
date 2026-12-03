<?php

namespace App\Http\Controllers\Direktorat;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Direktorat\StoreDirektoratRequest;
use App\Http\Requests\Direktorat\UpdateDirektoratRequest;
use App\Models\Direktorat\Direktorat;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class DirektoratController extends Controller
{
    public function index(): View
    {
        $direktorats = Direktorat::query()
            ->with('status')
            ->orderBy('id_direktorat', 'asc')
            ->get();

        return view('direktorat.index', [
            'direktorats' => $direktorats,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $direktorats = Direktorat::query()
            ->with('status')
            ->orderBy('id_direktorat', 'asc')
            ->get();

        $rows = [];
        foreach ($direktorats as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->id_direktorat,
                $item->nama_direktorat ?? '-',
                $item->status?->nama_status ?? 'Aktif',
            ];
        }

        $headings = ['No', 'ID Direktorat', 'Nama Direktorat', 'Status'];
        $filename = 'data_direktorat_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('direktorat.create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(StoreDirektoratRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['squence_direktorat'] = (int) ($validated['squence_direktorat'] ?? 0);

        Direktorat::create($validated);

        return redirect()
            ->route('direktorat.index')
            ->with('success', 'Data direktorat berhasil ditambahkan.');
    }

    public function edit(Direktorat $direktorat): View
    {
        return view('direktorat.edit', [
            'direktorat' => $direktorat,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateDirektoratRequest $request, Direktorat $direktorat): RedirectResponse
    {
        $direktorat->update($request->validated());

        return redirect()
            ->route('direktorat.index')
            ->with('success', 'Data direktorat berhasil diperbarui.');
    }

    private function statusOptions(): Collection
    {
        return Status::query()
            ->orderBy('id_status')
            ->get(['id_status', 'nama_status']);
    }
}
