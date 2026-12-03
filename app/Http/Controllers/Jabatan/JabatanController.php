<?php

namespace App\Http\Controllers\Jabatan;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Jabatan\StoreJabatanRequest;
use App\Http\Requests\Jabatan\UpdateJabatanRequest;
use App\Http\Requests\Jabatan\UpdateJabatanStatusRequest;
use App\Models\Direktorat\Direktorat;
use App\Models\Jabatan\Jabatan as MasterJabatan;
use App\Models\LevelJabatan\LevelJabatan;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class JabatanController extends Controller
{
    public function index(Request $request): View
    {
        $query = MasterJabatan::query()
            ->select('tb_jabatan.*')
            ->leftJoin('tb_direktorat', 'tb_direktorat.id_direktorat', '=', 'tb_jabatan.direktorat_id')
            ->leftJoin('tb_lvjabatan', 'tb_lvjabatan.id_lvjabatan', '=', 'tb_jabatan.lvjabatan_id')
            ->with(['direktorat', 'levelJabatan', 'status'])
            ->withCount([
                'assignments as total_assignments_count',
                'assignments as active_assignments_count' => function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                },
            ]);

        $filterAssignment = $request->input('filter') ?? $request->input('assignment_status');

        if ($filterAssignment === 'belum_pernah') {
            // Belum Pernah Ada Assignment: Jabatan aktif tanpa record assignment
            $query->where('tb_jabatan.status_id', 1)
                ->whereDoesntHave('assignments');
        } elseif ($filterAssignment === 'tidak_aktif') {
            // Assignment Tidak Aktif: Jabatan aktif pernah punya record assignment, tapi saat ini tidak ada yang aktif
            $query->where('tb_jabatan.status_id', 1)
                ->whereHas('assignments')
                ->whereDoesntHave('assignments', function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                });
        } elseif ($filterAssignment === 'tanpa_assignment') {
            // Total Tanpa Assignment Aktif (Dashboard 296 = 291 + 5)
            $query->where('tb_jabatan.status_id', 1)
                ->whereDoesntHave('assignments', function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                });
        }

        $jabatans = $query
            ->orderBy('tb_jabatan.id_jabatan', 'asc')
            ->get();

        return view('jabatan.index', [
            'jabatans' => $jabatans,
            'direktoratOptions' => $this->direktoratOptions(),
            'levelJabatanOptions' => $this->levelJabatanOptions(),
            'statusOptions' => $this->statusOptions(),
            'activeAssignmentFilter' => in_array($filterAssignment, ['belum_pernah', 'tidak_aktif', 'tanpa_assignment'], true) ? $filterAssignment : null,
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filterAssignment = $request->query('filter');

        $query = MasterJabatan::query()
            ->select('tb_jabatan.*')
            ->leftJoin('tb_direktorat', 'tb_direktorat.id_direktorat', '=', 'tb_jabatan.direktorat_id')
            ->leftJoin('tb_lvjabatan', 'tb_lvjabatan.id_lvjabatan', '=', 'tb_jabatan.lvjabatan_id')
            ->with(['direktorat', 'levelJabatan', 'status', 'assignments.karyawan'])
            ->withCount([
                'assignments as total_assignments_count',
                'assignments as active_assignments_count' => function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                },
            ]);

        if ($filterAssignment === 'belum_pernah') {
            $query->where('tb_jabatan.status_id', 1)->doesntHave('assignments');
        } elseif ($filterAssignment === 'tidak_aktif') {
            $query->where('tb_jabatan.status_id', 1)
                ->whereDoesntHave('assignments', function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                })
                ->has('assignments');
        } elseif ($filterAssignment === 'tanpa_assignment') {
            $query->where('tb_jabatan.status_id', 1)
                ->whereDoesntHave('assignments', function ($q): void {
                    $q->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
                });
        }

        $jabatans = $query->orderBy('tb_jabatan.id_jabatan', 'asc')->get();

        $rows = [];
        foreach ($jabatans as $j) {
            $activeAss = $j->assignments->firstWhere('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
            $assignmentStatus = $activeAss
                ? 'Aktif (' . ($activeAss->karyawan?->nama_karyawan ?? 'User #' . $activeAss->karyawan_id) . ')'
                : ($j->total_assignments_count > 0 ? 'Assignment Tidak Aktif' : 'Belum Pernah Ada');

            $rows[] = [
                $j->id_jabatan,
                $j->nama_jabatan ?? '-',
                $j->alias_jabatan ?? '-',
                $j->levelJabatan?->nama_lvjabatan ?? '-',
                $j->direktorat?->nama_direktorat ?? '-',
                $j->status?->nama_status ?? 'Aktif',
                $assignmentStatus,
            ];
        }

        $headings = ['ID Jabatan', 'Nama Jabatan', 'Alias', 'Level Jabatan', 'Direktorat', 'Status', 'Status Assignment'];
        $filename = 'data_master_jabatan_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('jabatan.create', [
            'direktoratOptions' => $this->direktoratOptions(),
            'levelJabatanOptions' => $this->levelJabatanOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(StoreJabatanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['urutan'] = (int) ($validated['urutan'] ?? 0);

        MasterJabatan::create($validated);

        return redirect()
            ->route('jabatan.index')
            ->with('success', 'Data jabatan berhasil ditambahkan.');
    }

    public function edit(MasterJabatan $jabatan): View
    {
        return view('jabatan.edit', [
            'jabatan' => $jabatan,
            'direktoratOptions' => $this->direktoratOptions(),
            'levelJabatanOptions' => $this->levelJabatanOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdateJabatanRequest $request, MasterJabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()
            ->route('jabatan.index', $this->indexQueryParams($request))
            ->with('success', 'Data jabatan berhasil diperbarui.');
    }

    public function updateStatus(UpdateJabatanStatusRequest $request, MasterJabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()
            ->route('jabatan.index', $this->indexQueryParams($request))
            ->with('success', 'Status jabatan berhasil diperbarui.');
    }

    private function direktoratOptions(): Collection
    {
        return Direktorat::query()
            ->orderBy('nama_direktorat')
            ->get(['id_direktorat', 'nama_direktorat']);
    }

    private function levelJabatanOptions(): Collection
    {
        return LevelJabatan::query()
            ->orderBy('nama_lvjabatan')
            ->get(['id_lvjabatan', 'nama_lvjabatan']);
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
            'filter' => $request->input('filter'),
            'assignment_status' => $request->input('assignment_status'),
        ], static fn ($value) => filled($value));
    }
}
