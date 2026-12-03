<?php

namespace App\Http\Controllers\LevelJabatan;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\LevelJabatan\StoreLevelJabatanRequest;
use App\Http\Requests\LevelJabatan\UpdateLevelJabatanRequest;
use App\Models\LevelJabatan\LevelJabatan;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class LevelJabatanController extends Controller
{
    public function index(): View
    {
        $levelJabatans = LevelJabatan::query()
            ->with('status')
            ->orderBy('id_lvjabatan', 'asc')
            ->get();

        return view('level-jabatan.index', [
            'levelJabatans' => $levelJabatans,
            'statusOptions' => $this->statusOptions(),
            'kelompokOptions' => $this->kelompokOptions(),
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $levelJabatans = LevelJabatan::query()
            ->with('status')
            ->orderBy('id_lvjabatan', 'asc')
            ->get();

        $rows = [];
        foreach ($levelJabatans as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->id_lvjabatan,
                $item->nama_lvjabatan ?? '-',
                $item->kel_lvjabatan ?: '-',
                $item->status?->nama_status ?? 'Aktif',
            ];
        }

        $headings = ['No', 'ID Level', 'Nama Level Jabatan', 'Kelompok', 'Status'];
        $filename = 'data_level_jabatan_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('level-jabatan.create', [
            'statusOptions' => $this->statusOptions(),
            'kelompokOptions' => $this->kelompokOptions(),
        ]);
    }

    public function store(StoreLevelJabatanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['squence_lvjabatan'] = (int) ($validated['squence_lvjabatan'] ?? 0);
        $validated['kel_lvjabatan'] = $this->normalizeKelompok($validated['kel_lvjabatan'] ?? null);

        LevelJabatan::create($validated);

        return redirect()
            ->route('level-jabatan.index')
            ->with('success', 'Data level jabatan berhasil ditambahkan.');
    }

    public function edit(LevelJabatan $levelJabatan): View
    {
        return view('level-jabatan.edit', [
            'levelJabatan' => $levelJabatan,
            'statusOptions' => $this->statusOptions(),
            'kelompokOptions' => $this->kelompokOptions(),
        ]);
    }

    public function update(UpdateLevelJabatanRequest $request, LevelJabatan $levelJabatan): RedirectResponse
    {
        $validated = $request->validated();
        $validated['kel_lvjabatan'] = $this->normalizeKelompok($validated['kel_lvjabatan'] ?? null);

        $levelJabatan->update($validated);

        return redirect()
            ->route('level-jabatan.index')
            ->with('success', 'Data level jabatan berhasil diperbarui.');
    }

    private function statusOptions(): Collection
    {
        return Status::query()
            ->orderBy('id_status')
            ->get(['id_status', 'nama_status']);
    }

    private function kelompokOptions(): array
    {
        return [
            'Super Admin',
            'Admin',
            'BOD',
            'BOD-1',
            'BOD-2',
            'BOD-3',
            'BOD-4',
            '-',
        ];
    }

    private function normalizeKelompok(?string $kelompok): ?string
    {
        if ($kelompok === '-' || $kelompok === null) {
            return null;
        }

        return $kelompok;
    }
}
