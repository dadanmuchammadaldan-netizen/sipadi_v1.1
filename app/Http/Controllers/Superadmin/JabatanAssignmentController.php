<?php

namespace App\Http\Controllers\Superadmin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AssignmentType;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Services\JabatanAssignmentService;
use App\Support\SuratKeluarLampiranUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JabatanAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', '');
        $now = \Carbon\Carbon::now();

        $query = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan.direktorat', 'assignmentType']);

        if ($statusFilter === 'aktif') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->where(function ($q) use ($now): void {
                    $q->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now);
                });
        } elseif ($statusFilter === 'akan_berakhir') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereNotNull('selesai_at')
                ->whereBetween('selesai_at', [$now, $now->copy()->addDays(30)]);
        } elseif ($statusFilter === 'sudah_berakhir') {
            $query->where(function ($q) use ($now): void {
                $q->where('status', '!=', JabatanAssignment::STATUS_AKTIF)
                    ->orWhere(function ($sub) use ($now): void {
                        $sub->whereNotNull('selesai_at')->where('selesai_at', '<', $now);
                    });
            });
        } elseif ($statusFilter === 'tanpa_user') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereNull('karyawan_id');
        }

        $assignments = $query
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();

        return view('superadmin.jabatan-assignment.index', [
            'assignments' => $assignments,
            'statusFilter' => $statusFilter,
            ...$this->formData(),
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $statusFilter = (string) $request->query('status', '');
        $now = \Carbon\Carbon::now();

        $query = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan.direktorat', 'assignmentType']);

        if ($statusFilter === 'aktif') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->where(function ($q) use ($now): void {
                    $q->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now);
                });
        } elseif ($statusFilter === 'akan_berakhir') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereNotNull('selesai_at')
                ->whereBetween('selesai_at', [$now, $now->copy()->addDays(30)]);
        } elseif ($statusFilter === 'sudah_berakhir') {
            $query->where(function ($q) use ($now): void {
                $q->where('status', '!=', JabatanAssignment::STATUS_AKTIF)
                    ->orWhere(function ($sub) use ($now): void {
                        $sub->whereNotNull('selesai_at')->where('selesai_at', '<', $now);
                    });
            });
        } elseif ($statusFilter === 'tanpa_user') {
            $query->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereNull('karyawan_id');
        }

        $assignments = $query
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($assignments as $a) {
            $masaBerlaku = ($a->mulai_at ? $a->mulai_at->format('d/m/Y') : '-')
                . ' s/d '
                . ($a->selesai_at ? $a->selesai_at->format('d/m/Y') : 'Sekarang');

            $rows[] = [
                $a->id,
                $a->jabatan?->nama_jabatan ?? '-',
                $a->jabatan?->direktorat?->nama_direktorat ?? '-',
                $a->karyawan?->nama_karyawan ?? '-',
                $a->karyawan?->nik ? " " . $a->karyawan->nik : '-',
                $a->assignmentType?->display_name ?? '-',
                $a->is_primary ? 'Utama' : 'Tambahan',
                $a->status ?? '-',
                $masaBerlaku,
                $a->nomor_sk ?? '-',
                $a->tanggal_sk ? $a->tanggal_sk->format('d/m/Y') : '-',
            ];
        }

        $headings = [
            'ID',
            'Jabatan',
            'Direktorat',
            'Nama Pemegang',
            'NIK Pemegang',
            'Jenis Assignment',
            'Prioritas',
            'Status',
            'Masa Berlaku',
            'Nomor SK',
            'Tanggal SK',
        ];

        $filename = 'data_assignment_jabatan_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create(Request $request): View
    {
        $formData = $this->formData();
        $selectedKaryawanId = (int) $request->query('karyawan_id', 0);
        $returnContext = (string) $request->query('return_context', '');
        $contextKaryawan = null;

        if ($selectedKaryawanId > 0) {
            $contextKaryawan = $formData['karyawans']->first(fn (Karyawan $karyawan): bool => (int) $karyawan->id_karyawan === $selectedKaryawanId)
                ?? Karyawan::query()->with('jabatan')->find($selectedKaryawanId);
        }

        return view('superadmin.jabatan-assignment.create', [
            ...$formData,
            'selectedKaryawanId' => $selectedKaryawanId,
            'contextKaryawan' => $contextKaryawan,
            'returnContext' => $returnContext,
            'storeUrl' => route('superadmin.jabatan-assignment.store', array_filter([
                'karyawan_id' => $selectedKaryawanId > 0 ? $selectedKaryawanId : null,
                'return_context' => $returnContext !== '' ? $returnContext : null,
            ])),
        ]);
    }

    public function currentHolders(Request $request): JsonResponse
    {
        $jabatanId = (int) $request->query('jabatan_id', 0);
        $now = now();

        if ($jabatanId <= 0) {
            return response()->json(['holders' => []]);
        }

        $holders = JabatanAssignment::query()
            ->with(['karyawan', 'assignmentType'])
            ->where('jabatan_id', $jabatanId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('jabatan', fn ($query) => $query->where('status_id', 1))
            ->where(fn ($query) => $query->whereNull('mulai_at')->orWhere('mulai_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now))
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (JabatanAssignment $assignment): array => [
                'nama' => $assignment->karyawan?->nama_karyawan ?? '-',
                'jenis' => $assignment->assignmentType?->display_name ?? '-',
                'status' => $assignment->status === JabatanAssignment::STATUS_AKTIF ? 'Aktif' : 'Tidak Aktif',
                'mulai' => $assignment->mulai_at?->format('d/m/Y H:i') ?? '-',
                'selesai' => $assignment->selesai_at?->format('d/m/Y H:i') ?? '-',
            ])
            ->values();

        return response()->json(['holders' => $holders]);
    }

    public function store(Request $request, JabatanAssignmentService $assignmentService): RedirectResponse
    {
        $contextKaryawanId = (int) $request->query('karyawan_id', 0);
        $returnContext = (string) $request->query('return_context', '');
        $validated = $request->validate([
            'karyawan_id' => ['required', 'integer', 'exists:tb_karyawan,id_karyawan'],
            'jabatan_id' => ['required', 'integer', 'exists:tb_jabatan,id_jabatan'],
            'assignment_type_id' => ['required', 'integer', 'exists:tb_assignment_type,id_assignment_type'],
            'replaced_assignment_id' => ['nullable', 'integer', 'exists:tb_jabatan_assignment,id'],
            'jenis_sk' => ['nullable', 'string', 'max:1000'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'document_path' => ['nullable', 'string', 'max:255'],
            'sk_file' => ['nullable', 'file', 'mimes:pdf', 'max:' . SuratKeluarLampiranUpload::MAX_FILE_KB],
            'mulai_at' => ['nullable', 'date'],
            'selesai_at' => ['nullable', 'date'],
        ]);

        if ($contextKaryawanId > 0) {
            $validated['karyawan_id'] = $contextKaryawanId;
        }

        $karyawan = Karyawan::query()->findOrFail((int) $validated['karyawan_id']);
        $assignment = $assignmentService->changeJabatan(
            $karyawan,
            (int) $validated['jabatan_id'],
            (int) $validated['assignment_type_id'],
            isset($validated['replaced_assignment_id']) ? (int) $validated['replaced_assignment_id'] : null
        );
        $documentPath = $validated['document_path'] ?? null;

        if ($request->hasFile('sk_file')) {
            $documentPath = $request
                ->file('sk_file')
                ->storeAs('data-karyawan', $this->assignmentSkFilename($request), 'public');
        }

        $updatePayload = [
            'jenis_sk' => $validated['jenis_sk'] ?? null,
            'nomor_sk' => $validated['nomor_sk'] ?? null,
            'tanggal_sk' => $validated['tanggal_sk'] ?? null,
            'document_path' => $documentPath,
            'mulai_at' => $validated['mulai_at'] ?? $assignment->mulai_at,
            'selesai_at' => $validated['selesai_at'] ?? null,
        ];

        if (isset($validated['replaced_assignment_id'])) {
            $updatePayload['replaced_assignment_id'] = (int) $validated['replaced_assignment_id'];
        }

        $assignment?->update($updatePayload);

        $redirect = match ($returnContext) {
            'edit_karyawan' => redirect()->route('superadmin.karyawan.edit', $validated['karyawan_id']),
            'show_karyawan' => redirect()->route('superadmin.karyawan.show', $validated['karyawan_id']),
            default => redirect()->route('superadmin.jabatan-assignment.index'),
        };

        return $redirect->with('success', 'Assignment berhasil ditambahkan.');
    }

    public function edit(JabatanAssignment $jabatanAssignment): View
    {
        $jabatanAssignment->load(['karyawan.jabatan', 'jabatan', 'assignmentType']);

        return view('superadmin.jabatan-assignment.edit', [
            'assignment' => $jabatanAssignment,
            ...$this->formData($jabatanAssignment),
        ]);
    }

    public function show(JabatanAssignment $jabatanAssignment): View
    {
        $jabatanAssignment->load([
            'karyawan.direktorat',
            'karyawan.lvjabatan',
            'jabatan.direktorat',
            'jabatan.lvjabatan',
            'assignmentType',
        ]);

        $assignmentTimeline = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan', 'assignmentType'])
            ->where(function ($query) use ($jabatanAssignment): void {
                $query->where('jabatan_id', $jabatanAssignment->jabatan_id)
                    ->orWhere('karyawan_id', $jabatanAssignment->karyawan_id);
            })
            ->orderByRaw('mulai_at IS NULL')
            ->orderBy('mulai_at')
            ->orderBy('id')
            ->get();

        return view('superadmin.jabatan-assignment.show', [
            'assignment' => $jabatanAssignment,
            'assignmentTimeline' => $assignmentTimeline,
        ]);
    }

    public function update(
        Request $request,
        JabatanAssignment $jabatanAssignment,
        JabatanAssignmentService $assignmentService
    ): RedirectResponse {
        $validated = $request->validate([
            'jabatan_id' => ['required', 'integer', 'exists:tb_jabatan,id_jabatan'],
            'assignment_type_id' => ['required', 'integer', 'exists:tb_assignment_type,id_assignment_type'],
            'status' => ['required', 'string', 'in:aktif,tidak_aktif'],
            'jenis_sk' => ['nullable', 'string', 'max:1000'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'document_path' => ['nullable', 'string', 'max:255'],
            'sk_file' => ['nullable', 'file', 'mimes:pdf', 'max:' . SuratKeluarLampiranUpload::MAX_FILE_KB],
            'mulai_at' => ['nullable', 'date'],
            'selesai_at' => ['nullable', 'date'],
        ]);

        $karyawan = Karyawan::query()->findOrFail((int) $jabatanAssignment->karyawan_id);
        $oldDocumentPath = (string) ($jabatanAssignment->document_path ?? '');
        $documentPath = $oldDocumentPath;

        if ($request->hasFile('sk_file')) {
            $documentPath = $request
                ->file('sk_file')
                ->storeAs('data-karyawan', $this->assignmentSkFilename($request), 'public');
        }

        $unresolvedWarning = null;

        if ($validated['status'] === JabatanAssignment::STATUS_AKTIF) {
            DB::transaction(function () use ($jabatanAssignment, $assignmentService, $karyawan, $validated, $documentPath, &$unresolvedWarning): void {
                $now = now();
                $jabatan = Jabatan::query()->findOrFail((int) $validated['jabatan_id']);
                $assignmentType = AssignmentType::query()->findOrFail((int) $validated['assignment_type_id']);
                $preserveExistingAssignments = $assignmentService->allowsConcurrentAssignments($assignmentType);

                if (! $preserveExistingAssignments) {
                    $otherActiveAssignments = JabatanAssignment::query()
                        ->where('karyawan_id', (int) $jabatanAssignment->karyawan_id)
                        ->where('id', '!=', (int) $jabatanAssignment->id)
                        ->where('status', JabatanAssignment::STATUS_AKTIF)
                        ->get();

                    foreach ($otherActiveAssignments as $otherAssignment) {
                        $event = $assignmentService->endAssignment($otherAssignment, $now);
                        if ($event->result !== 'resolved') {
                            $unresolvedWarning = 'Ada pekerjaan terbuka yang belum bisa dialihkan otomatis karena jabatan terdahulu belum memiliki pemegang aktif pengganti.';
                        }
                    }
                }

                $jabatanAssignment->update([
                    'jabatan_id' => (int) $jabatan->id_jabatan,
                    'assignment_type_id' => (int) $assignmentType->id_assignment_type,
                    'status' => JabatanAssignment::STATUS_AKTIF,
                    'is_primary' => ! $preserveExistingAssignments,
                    'mulai_at' => $validated['mulai_at'] ?? $jabatanAssignment->mulai_at,
                    'selesai_at' => $validated['selesai_at'] ?? null,
                    'jenis_sk' => $validated['jenis_sk'] ?? null,
                    'nomor_sk' => $validated['nomor_sk'] ?? null,
                    'tanggal_sk' => $validated['tanggal_sk'] ?? null,
                    'document_path' => $documentPath ?: null,
                ]);

                $karyawan->forceFill([
                    'jabatan_id' => (int) $jabatan->id_jabatan,
                    'direktorat_id' => $jabatan->direktorat_id,
                    'lvjabatan_id' => $jabatan->lvjabatan_id,
                    'current_assignment_id' => $jabatanAssignment->id,
                ])->save();

                $assignmentService->catchUpUnresolvedWork($jabatanAssignment);
            });
        } else {
            DB::transaction(function () use ($jabatanAssignment, $assignmentService, $karyawan, $validated, $documentPath, &$unresolvedWarning): void {
                $endedAt = ! empty($validated['selesai_at']) ? \Carbon\Carbon::parse($validated['selesai_at']) : ($jabatanAssignment->selesai_at ?? now());

                $jabatanAssignment->update([
                    'assignment_type_id' => (int) $validated['assignment_type_id'],
                    'mulai_at' => $validated['mulai_at'] ?? $jabatanAssignment->mulai_at,
                    'jenis_sk' => $validated['jenis_sk'] ?? null,
                    'nomor_sk' => $validated['nomor_sk'] ?? null,
                    'tanggal_sk' => $validated['tanggal_sk'] ?? null,
                    'document_path' => $documentPath ?: null,
                ]);

                $event = $assignmentService->endAssignment($jabatanAssignment, $endedAt);
                if ($event->result !== 'resolved') {
                    $unresolvedWarning = 'Assignment telah diakhiri, namun belum ada pemegang aktif pengganti pada jabatan tersebut sehingga pekerjaan terbuka saat ini berstatus tertahan.';
                }

                if ((int) ($karyawan->current_assignment_id ?? 0) === (int) $jabatanAssignment->id) {
                    $karyawan->forceFill(['current_assignment_id' => null])->save();
                }
            });
        }

        $jabatanAssignment->refresh();
        if ((int) $jabatanAssignment->assignment_type_id !== (int) $validated['assignment_type_id']) {
            return back()
                ->withErrors(['assignment_type_id' => 'Jenis Assignment gagal diperbarui. Perubahan tidak terverifikasi.'])
                ->withInput();
        }

        if ($request->hasFile('sk_file') && $oldDocumentPath !== '' && $oldDocumentPath !== $documentPath) {
            Storage::disk('public')->delete($oldDocumentPath);
        }

        $redirect = redirect()
            ->route('superadmin.karyawan.edit', $karyawan->id_karyawan)
            ->with('success', 'Assignment berhasil diperbarui.');

        if ($unresolvedWarning !== null) {
            $redirect->with('warning', $unresolvedWarning);
        }

        return $redirect;
    }

    public function previewSk(JabatanAssignment $jabatanAssignment): BinaryFileResponse
    {
        return $this->respondSkDocument($jabatanAssignment, false);
    }

    public function downloadSk(JabatanAssignment $jabatanAssignment): BinaryFileResponse
    {
        return $this->respondSkDocument($jabatanAssignment, true);
    }

    private function respondSkDocument(JabatanAssignment $jabatanAssignment, bool $download): BinaryFileResponse
    {
        $documentPath = trim((string) ($jabatanAssignment->document_path ?? ''));

        abort_if($documentPath === '', 404);
        abort_unless(str_starts_with($documentPath, 'data-karyawan/'), 404);
        abort_unless(Storage::disk('public')->exists($documentPath), 404);

        $absolutePath = Storage::disk('public')->path($documentPath);
        $filename = basename($documentPath);

        return $download
            ? response()->download($absolutePath, $filename, ['Content-Type' => 'application/pdf'])
            : response()->file($absolutePath, ['Content-Type' => 'application/pdf']);
    }

    private function assignmentSkFilename(Request $request): string
    {
        $file = $request->file('sk_file');
        $baseName = pathinfo((string) $file?->getClientOriginalName(), PATHINFO_FILENAME);

        return now()->format('YmdHis') . '-sk-assignment-' . Str::slug($baseName ?: 'dokumen') . '.pdf';
    }

    private function formData(?JabatanAssignment $assignment = null): array
    {
        $now = now();
        $activeAssignments = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan', 'assignmentType'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('jabatan', fn ($query) => $query->where('status_id', 1))
            ->where(fn ($query) => $query->whereNull('mulai_at')->orWhere('mulai_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now))
            ->orderByDesc('is_primary')->orderByDesc('mulai_at')->get();
        $assignmentHistories = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan', 'assignmentType'])
            ->when($assignment, fn ($query) => $query->where('karyawan_id', $assignment->karyawan_id))
            ->orderByDesc('mulai_at')->orderByDesc('id')->get();
        $holderConflicts = $activeAssignments->groupBy('jabatan_id')
            ->filter(fn ($rows) => $rows->count() > 1)->keys()->flip()->all();
        $currentHolders = $assignment
            ? $activeAssignments->where('jabatan_id', (int) $assignment->jabatan_id)->values()
            : collect();
        $jabatanHistories = $assignment
            ? JabatanAssignment::query()
                ->with(['karyawan', 'jabatan', 'assignmentType'])
                ->where('jabatan_id', (int) $assignment->jabatan_id)
                ->orderByDesc('mulai_at')->orderByDesc('id')->get()
            : collect();
        $targetJabatanIsActive = $assignment?->jabatan?->status_id === 1;
        return [
            'karyawans' => Karyawan::query()
                ->with('jabatan')
                ->where('status_id', 1)
                ->orderBy('nama_karyawan')
                ->get(),
            'jabatans' => Jabatan::query()
                ->select('tb_jabatan.*')
                ->leftJoin('tb_lvjabatan', 'tb_lvjabatan.id_lvjabatan', '=', 'tb_jabatan.lvjabatan_id')
                ->leftJoin('tb_direktorat', 'tb_direktorat.id_direktorat', '=', 'tb_jabatan.direktorat_id')
                ->where('tb_jabatan.status_id', 1)
                ->whereRaw("LOWER(REPLACE(tb_jabatan.nama_jabatan, ' ', '')) != ?", ['superadmin'])
                ->where('tb_jabatan.nama_jabatan', '!=', 'Non aktif')
                ->with(['direktorat', 'lvjabatan'])
                ->orderByRaw('CASE WHEN tb_lvjabatan.squence_lvjabatan IS NULL OR tb_lvjabatan.squence_lvjabatan = 0 THEN 999999 ELSE tb_lvjabatan.squence_lvjabatan END ASC')
                ->orderByRaw('CASE WHEN tb_direktorat.squence_direktorat IS NULL OR tb_direktorat.squence_direktorat = 0 THEN 999999 ELSE tb_direktorat.squence_direktorat END ASC')
                ->orderByRaw('CASE WHEN tb_jabatan.urutan IS NULL OR tb_jabatan.urutan = 0 THEN 999999 ELSE tb_jabatan.urutan END ASC')
                ->orderBy('tb_jabatan.nama_jabatan')
                ->get(),
            'assignmentTypes' => AssignmentType::query()
                ->where('is_active', AssignmentType::STATUS_AKTIF)
                ->orderBy('display_order')
                ->orderBy('display_name')
                ->get(),
            'activeAssignments' => $activeAssignments,
            'assignmentHistories' => $assignmentHistories,
            'holderConflicts' => $holderConflicts,
            'currentHolders' => $currentHolders,
            'jabatanHistories' => $jabatanHistories,
            'targetJabatanIsActive' => $targetJabatanIsActive,
        ];
    }
}
