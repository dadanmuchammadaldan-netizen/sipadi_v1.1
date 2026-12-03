<?php

namespace App\Http\Controllers\Superadmin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\JabatanAssignment;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Level;
use App\Models\Status;
use App\Models\LvJabatan;
use App\Models\Direktorat\Direktorat;
use App\Services\JabatanAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Maatwebsite\Excel\Facades\Excel;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = (string) $request->query('status', '');

        $query = Karyawan::with([
            'currentAssignment.jabatan.direktorat',
            'currentAssignment.jabatan.lvjabatan',
            'currentAssignment.assignmentType',
            'activeAssignment.jabatan.direktorat',
            'activeAssignment.jabatan.lvjabatan',
            'activeAssignment.assignmentType',
            'latestValidAssignment.jabatan.direktorat',
            'latestValidAssignment.jabatan.lvjabatan',
            'latestValidAssignment.assignmentType',
            'level',
            'status',
        ]);

        if ($statusFilter === 'aktif') {
            $query->where('status_id', 1);
        } elseif ($statusFilter === 'tidak_aktif') {
            $query->where('status_id', '!=', 1);
        }

        $karyawans = $query
            ->orderBy('id_karyawan', 'asc')
            ->get()
            ->each(function (Karyawan $karyawan): void {
                $karyawan->setRelation(
                    'resolvedActiveAssignment',
                    $karyawan->resolveActiveJabatanAssignment()
                );
            });

        return view('superadmin.karyawan.index', [
            'karyawans' => $karyawans,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $statusFilter = (string) $request->query('status', '');

        $query = Karyawan::with([
            'currentAssignment.jabatan.direktorat',
            'currentAssignment.jabatan.lvjabatan',
            'currentAssignment.assignmentType',
            'activeAssignment.jabatan.direktorat',
            'activeAssignment.jabatan.lvjabatan',
            'activeAssignment.assignmentType',
            'latestValidAssignment.jabatan.direktorat',
            'latestValidAssignment.jabatan.lvjabatan',
            'latestValidAssignment.assignmentType',
            'level',
            'status',
        ]);

        if ($statusFilter === 'aktif') {
            $query->where('status_id', 1);
        } elseif ($statusFilter === 'tidak_aktif') {
            $query->where('status_id', '!=', 1);
        }

        $karyawans = $query->orderBy('id_karyawan', 'asc')->get();

        $rows = [];
        foreach ($karyawans as $karyawan) {
            $assignment = $karyawan->resolveActiveJabatanAssignment();
            $jabatan = $assignment?->jabatan;

            $rows[] = [
                $karyawan->id_karyawan,
                $karyawan->nik ? " " . $karyawan->nik : '-',
                $karyawan->nama_karyawan ?? '-',
                $karyawan->email ?? '-',
                $karyawan->no_hp ? " " . $karyawan->no_hp : '-',
                $jabatan?->nama_jabatan ?? '-',
                $assignment?->assignmentType?->display_name ?? '-',
                $jabatan?->direktorat?->nama_direktorat ?? '-',
                $jabatan?->lvjabatan?->nama_lvjabatan ?? '-',
                (int) $karyawan->status_id === 1 ? 'Aktif' : 'Non Aktif',
            ];
        }

        $headings = [
            'ID',
            'NIK',
            'Nama Karyawan',
            'Email',
            'No HP',
            'Jabatan Aktif',
            'Jenis Penugasan',
            'Direktorat',
            'Level Jabatan',
            'Status Akun',
        ];

        $filename = 'data_karyawan_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        \Illuminate\Support\Facades\Log::info('Audit Export: Data Karyawan diunduh', [
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->nama_karyawan,
            'format' => $format,
            'total_rows' => count($rows),
            'ip' => $request->ip(),
        ]);

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    public function create()
    {
        $levels = Level::all();
        $statuses = Status::all();
        $jabatans = Jabatan::query()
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
            ->get();

        return view('superadmin.karyawan.create', compact('levels', 'statuses', 'jabatans'));
    }

    public function show($id)
    {
        $karyawan = Karyawan::with(['jabatan', 'direktorat', 'level', 'status'])
            ->findOrFail($id);
        $assignments = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan', 'assignmentType'])
            ->where('karyawan_id', (int) $karyawan->id_karyawan)
            ->orderByRaw('mulai_at IS NULL')
            ->orderBy('mulai_at')
            ->orderBy('id')
            ->get();

        return view('superadmin.karyawan.show', compact('karyawan', 'assignments'));
    }

    public function store(Request $request, JabatanAssignmentService $assignmentService)
    {
        $validated = $request->validate([
            'nama_karyawan' => 'required|string|max:255',
            'nik' => 'required|string|max:50|unique:tb_karyawan,nik',
            'email' => 'nullable|email|max:255|unique:tb_karyawan,email',
            'password' => 'required|string|min:6',
            'level_id' => 'required|integer',
            'status_id' => 'required|integer',
            'no_hp' => 'nullable|string|max:20',
            'jabatan_id' => 'nullable|integer|exists:tb_jabatan,id_jabatan',
        ], [
            'nama_karyawan.required' => 'Nama Karyawan wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan karyawan lain.',
            'email.unique' => 'Email sudah digunakan karyawan lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $jabatanId = !empty($validated['jabatan_id']) ? (int) $validated['jabatan_id'] : null;
        unset($validated['jabatan_id']);

        $validated['password'] = Hash::make($validated['password']);
        $validated['updateindb'] = now();
        $validated['foto_profil'] = 'foto_profil/foto_profil.png';

        $nextId = (DB::table('tb_karyawan')->max('id_karyawan') ?? 0) + 1;

        $karyawan = Karyawan::create(array_merge($validated, ['id_karyawan' => $nextId]));

        if ($jabatanId) {
            $assignmentService->changeJabatan($karyawan, $jabatanId);
            $message = 'Data Karyawan dan penugasan jabatan awal berhasil disimpan.';
        } else {
            $message = 'Data Karyawan berhasil disimpan.';
        }

        return redirect()->route('superadmin.karyawan.index')
            ->with('success', $message);
    }

    public function edit($id)
    {
        $karyawan = Karyawan::with(['currentAssignment.jabatan.direktorat', 'currentAssignment.jabatan.lvjabatan', 'currentAssignment.assignmentType'])
            ->findOrFail($id);
        $activeAssignments = JabatanAssignment::query()
            ->with(['jabatan.direktorat', 'jabatan.lvjabatan', 'assignmentType'])
            ->where('karyawan_id', (int) $karyawan->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [(int) ($karyawan->current_assignment_id ?? 0)])
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();
        $assignmentHistory = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan.direktorat', 'jabatan.lvjabatan', 'assignmentType'])
            ->where('karyawan_id', (int) $karyawan->id_karyawan)
            ->whereNotIn('id', $activeAssignments->modelKeys())
            ->orderByRaw("CASE WHEN status != ? OR selesai_at IS NOT NULL THEN 0 ELSE 1 END", [JabatanAssignment::STATUS_AKTIF])
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();
        $levels = Level::all();
        $statuses = Status::all();
        $lvJabatans = LvJabatan::query()
            ->orderBy('squence_lvjabatan')
            ->orderBy('nama_lvjabatan')
            ->get();
        $direktorats = Direktorat::query()
            ->orderBy('squence_direktorat')
            ->orderBy('nama_direktorat')
            ->get();

        return view('superadmin.karyawan.edit', compact('karyawan', 'activeAssignments', 'assignmentHistory', 'levels', 'statuses', 'lvJabatans', 'direktorats'));
    }

    public function update(Request $request, $id)
    {
        $karyawan = Karyawan::findOrFail($id);

        $validated = $request->validate([
            'nama_karyawan' => 'required|string|max:255',
            'nik' => 'required|string|max:50|unique:tb_karyawan,nik,' . $id . ',id_karyawan',
            'email' => 'nullable|email|max:255|unique:tb_karyawan,email,' . $id . ',id_karyawan',
            'password' => 'nullable|string|min:6',
            'level_id' => 'required|integer',
            'status_id' => 'required|integer',
            'no_hp' => 'nullable|string|max:20',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'lvjabatan_id' => 'nullable|integer|exists:tb_lvjabatan,id_lvjabatan',
            'direktorat_id' => 'nullable|integer|exists:tb_direktorat,id_direktorat',
        ], [
            'nama_karyawan.required' => 'Nama Karyawan wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan karyawan lain.',
            'email.unique' => 'Email sudah digunakan karyawan lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Format gambar yang diperbolehkan: jpeg, png, jpg, webp.',
            'foto_profil.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['updateindb'] = now();

        if ($request->has('lvjabatan_id')) {
            $validated['lvjabatan_id'] = $request->input('lvjabatan_id') ? (int) $request->input('lvjabatan_id') : null;
        }
        if ($request->has('direktorat_id')) {
            $validated['direktorat_id'] = $request->input('direktorat_id') ? (int) $request->input('direktorat_id') : null;
        }

        if ($request->hasFile('foto_profil')) {
            $oldFoto = trim((string) ($karyawan->foto_profil ?? ''));
            $file = $request->file('foto_profil');
            $extension = strtolower((string) $file->getClientOriginalExtension());
            $filename = $karyawan->id_karyawan . '_' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $karyawan->nik) . '.' . $extension;
            $storedPath = $file->storeAs('data-karyawan/foto-profil', $filename, 'public');

            if ($storedPath === false) {
                return back()->withErrors([
                    'foto_profil' => 'Upload foto profil gagal disimpan. Silakan coba lagi.',
                ])->withInput();
            }

            $validated['foto_profil'] = $storedPath;

            if (
                $oldFoto !== '' &&
                $oldFoto !== 'foto_profil/foto_profil.png' &&
                $oldFoto !== $storedPath &&
                Storage::disk('public')->exists($oldFoto)
            ) {
                Storage::disk('public')->delete($oldFoto);
            }
        }

        $karyawan->update($validated);

        // Sinkronisasi otomatis ke Master Jabatan yang sedang aktif dipegang oleh karyawan
        $activeAssignment = $karyawan->currentAssignment ?? $karyawan->activeAssignment;
        $jabatan = $activeAssignment?->jabatan ?? $karyawan->jabatan;

        if ($jabatan) {
            $jabatanUpdates = [];
            if (array_key_exists('lvjabatan_id', $validated) && $validated['lvjabatan_id'] !== null) {
                $jabatanUpdates['lvjabatan_id'] = $validated['lvjabatan_id'];
            }
            if (array_key_exists('direktorat_id', $validated) && $validated['direktorat_id'] !== null) {
                $jabatanUpdates['direktorat_id'] = $validated['direktorat_id'];
            }
            if (!empty($jabatanUpdates)) {
                $jabatan->update($jabatanUpdates);
            }
        }

        return redirect()->route('superadmin.karyawan.edit', $karyawan->id_karyawan)
            ->with('success', 'Data Karyawan berhasil diperbarui dan diselaraskan dengan Master Jabatan.');
    }

    public function destroy($id, ?Karyawan $karyawan = null)
    {
        if (! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah status karyawan.');
        }

        $karyawan = $karyawan ?? Karyawan::findOrFail($id);

        if ((int) $karyawan->id_karyawan === (int) auth()->id()) {
            return redirect()->route('superadmin.karyawan.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $hasUnresolved = false;

        DB::transaction(function () use ($karyawan, &$hasUnresolved): void {
            $karyawan->update([
                'status_id' => 2,
                'updateindb' => now(),
            ]);

            $assignmentService = app(\App\Services\JabatanAssignmentService::class);
            $activeAssignments = JabatanAssignment::query()
                ->where('karyawan_id', (int) $karyawan->id_karyawan)
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->get();

            foreach ($activeAssignments as $assignment) {
                $event = $assignmentService->endAssignment($assignment, now());
                if ($event->result !== 'resolved') {
                    $hasUnresolved = true;
                }
            }

            if ($karyawan->current_assignment_id !== null) {
                $karyawan->forceFill(['current_assignment_id' => null])->save();
            }
        });

        $redirect = redirect()->route('superadmin.karyawan.index')
            ->with('success', "Karyawan '{$karyawan->nama_karyawan}' berhasil dinonaktifkan dan seluruh penugasan jabatannya telah diakhiri.");

        if ($hasUnresolved) {
            $redirect->with('warning', 'Ada pekerjaan terbuka yang belum bisa dialihkan otomatis karena jabatan belum memiliki pemegang aktif pengganti.');
        }

        return $redirect;
    }
}
