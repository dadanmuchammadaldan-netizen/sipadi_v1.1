<?php

namespace App\Http\Controllers\Superadmin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AssignmentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class AssignmentTypeController extends Controller
{
    public function index(): View
    {
        $assignmentTypes = AssignmentType::query()
            ->orderBy('id_assignment_type', 'asc')
            ->get();

        return view('superadmin.assignment-type.index', [
            'assignmentTypes' => $assignmentTypes,
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $assignmentTypes = AssignmentType::query()
            ->orderBy('id_assignment_type', 'asc')
            ->get();

        $rows = [];
        foreach ($assignmentTypes as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->code ?? '-',
                $item->display_name ?? '-',
                $item->is_active ? 'Aktif' : 'Non Aktif',
            ];
        }

        $headings = ['No', 'Kode', 'Nama Penugasan', 'Status'];
        $filename = 'data_assignment_type_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(): View
    {
        return view('superadmin.assignment-type.create');
    }

    public function store(Request $request): RedirectResponse
    {
        AssignmentType::query()->create($this->validated($request));

        return redirect()
            ->route('superadmin.assignment-type.index')
            ->with('success', 'Assignment type berhasil ditambahkan.');
    }

    public function edit(AssignmentType $assignmentType): View
    {
        return view('superadmin.assignment-type.edit', [
            'assignmentType' => $assignmentType,
        ]);
    }

    public function update(Request $request, AssignmentType $assignmentType): RedirectResponse
    {
        $assignmentType->update($this->validated($request, $assignmentType));

        return redirect()
            ->route('superadmin.assignment-type.index')
            ->with('success', 'Assignment type berhasil diperbarui.');
    }

    private function validated(Request $request, ?AssignmentType $assignmentType = null): array
    {
        $id = $assignmentType?->id_assignment_type ?? 'NULL';

        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:tb_assignment_type,code,' . $id . ',id_assignment_type'],
            'display_name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ]) + [
            'display_order' => (int) ($assignmentType->display_order ?? 0),
            'is_prefix' => (bool) ($assignmentType->is_prefix ?? false),
        ];
    }
}
