<?php

namespace App\Http\Controllers\PerintahDisposisi;

use App\Http\Controllers\Controller;
use App\Exports\ArrayExport;
use App\Http\Requests\PerintahDisposisi\StorePerintahDisposisiRequest;
use App\Http\Requests\PerintahDisposisi\UpdatePerintahDisposisiRequest;
use App\Http\Requests\PerintahDisposisi\UpdatePerintahDisposisiStatusRequest;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class PerintahDisposisiController extends Controller
{
    public function index(Request $request): View
    {
        $perintahDisposisis = PerintahDisposisi::query()
            ->select(['id_disposisi', 'nama_perintah', 'status_id'])
            ->with('status')
            ->orderBy('id_disposisi', 'asc')
            ->get();

        return view('perintah-disposisi.index', [
            'perintahDisposisis' => $perintahDisposisis,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): View
    {
        return view('perintah-disposisi.create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = PerintahDisposisi::query()
            ->select(['id_disposisi', 'nama_perintah', 'status_id'])
            ->with('status')
            ->orderBy('id_disposisi', 'asc')
            ->get()
            ->map(static function (PerintahDisposisi $perintahDisposisi): array {
                return [
                    $perintahDisposisi->id_disposisi,
                    $perintahDisposisi->nama_perintah ?? '-',
                    $perintahDisposisi->status?->nama_status ?? '-',
                ];
            })
            ->all();

        $headings = ['ID Perintah', 'Nama Perintah', 'Status'];
        $filename = 'perintah_disposisi_'.now()->format('Ymd_His').'.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function store(StorePerintahDisposisiRequest $request): RedirectResponse
    {
        PerintahDisposisi::create($request->validated());

        return redirect()
            ->route('perintah-disposisi.index')
            ->with('success', 'Data perintah disposisi berhasil ditambahkan.');
    }

    public function edit(PerintahDisposisi $perintahDisposisi): View
    {
        return view('perintah-disposisi.edit', [
            'perintahDisposisi' => $perintahDisposisi,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdatePerintahDisposisiRequest $request, PerintahDisposisi $perintahDisposisi): RedirectResponse
    {
        $perintahDisposisi->update($request->validated());

        return redirect()
            ->route('perintah-disposisi.index', $this->indexQueryParams($request))
            ->with('success', 'Data perintah disposisi berhasil diperbarui.');
    }

    public function updateStatus(UpdatePerintahDisposisiStatusRequest $request, PerintahDisposisi $perintahDisposisi): RedirectResponse
    {
        $perintahDisposisi->update($request->validated());

        return redirect()
            ->route('perintah-disposisi.index', $this->indexQueryParams($request))
            ->with('success', 'Status perintah disposisi berhasil diperbarui.');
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
