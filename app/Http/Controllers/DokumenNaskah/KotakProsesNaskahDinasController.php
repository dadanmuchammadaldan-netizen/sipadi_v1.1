<?php

namespace App\Http\Controllers\DokumenNaskah;

use App\Http\Controllers\Controller;
use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\DokumenNaskah\DokumenNaskahApproval;
use App\Models\DokumenNaskah\DokumenNaskahFile;
use App\Models\DokumenNaskah\DokumenNaskahPenerima;
use App\Models\JabatanAssignment;
use App\Models\NotaDinas\NotaDinas;
use App\Models\SifatAgenda\SifatAgenda;
use App\Services\DokumenNaskah\GenerateNomorDokumenNaskah;
use App\Services\DokumenNaskah\NaskahDinasPdfService;
use App\Services\DokumenNaskah\NaskahHtmlSanitizer;
use App\Support\JabatanOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KotakProsesNaskahDinasController extends Controller
{
    public function draft()
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = DokumenNaskah::query()
            ->with(['kodeNaskah', 'kodeArsip', 'penandatanganAssignment.jabatan'])
            ->whereIn('status', [DokumenNaskah::STATUS_DRAFT, DokumenNaskah::STATUS_REVISI])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                $q->whereIn('pembuat_assignment_id', $allowedAssignmentIds ?: [0]);
            })
            ->orderByDesc('id_dokumen')
            ->get();

        return view('naskah_dinas.kotakproses.draft', compact('rows'));
    }

    public function status(Request $request)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $filterStatus = trim((string) $request->query('status', ''));
        $filterTanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $filterTanggalSampai = trim((string) $request->query('tanggal_sampai', ''));

        $rows = DokumenNaskah::query()
            ->with(['kodeNaskah', 'kodeArsip', 'penandatanganAssignment.jabatan', 'approvals.assignment.jabatan'])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                $ids = $allowedAssignmentIds ?: [0];
                $q->where(static function ($w) use ($ids): void {
                    $w->whereIn('pembuat_assignment_id', $ids)
                        ->orWhereIn('penandatangan_assignment_id', $ids)
                        ->orWhereHas('approvals', static fn ($a) => $a->whereIn('assignment_id', $ids));
                });
            })
            ->when($filterStatus !== '', static fn ($q) => $q->where('status', $filterStatus))
            ->when($filterTanggalDari !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '>=', $filterTanggalDari))
            ->when($filterTanggalSampai !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '<=', $filterTanggalSampai))
            ->orderByDesc('id_dokumen')
            ->get();

        return view('naskah_dinas.kotakproses.status', compact(
            'rows',
            'filterStatus',
            'filterTanggalDari',
            'filterTanggalSampai'
        ));
    }

    public function exportStatusZip(Request $request)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $filterStatus = trim((string) $request->query('status', ''));
        $filterTanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $filterTanggalSampai = trim((string) $request->query('tanggal_sampai', ''));

        $rows = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'kodeArsip',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'penerima.karyawan',
                'penerima.assignment.jabatan',
                'files',
            ])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                $ids = $allowedAssignmentIds ?: [0];
                $q->where(static function ($w) use ($ids): void {
                    $w->whereIn('pembuat_assignment_id', $ids)
                        ->orWhereIn('penandatangan_assignment_id', $ids)
                        ->orWhereHas('approvals', static fn ($a) => $a->whereIn('assignment_id', $ids));
                });
            })
            ->when($filterStatus !== '', static fn ($q) => $q->where('status', $filterStatus))
            ->when($filterTanggalDari !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '>=', $filterTanggalDari))
            ->when($filterTanggalSampai !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '<=', $filterTanggalSampai))
            ->orderByDesc('id_dokumen')
            ->get();

        if ($rows->isEmpty()) {
            return redirect()
                ->route('naskah-dinas.kotakproses.status', request()->query())
                ->with('error', 'Tidak ada data Nota Dinas untuk diunduh dalam ZIP.');
        }

        if (! class_exists(\ZipArchive::class)) {
            return redirect()
                ->route('naskah-dinas.kotakproses.status', request()->query())
                ->with('error', 'Ekstensi ZipArchive tidak tersedia di server.');
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $zipFilename = 'rekap-nota-dinas-' . now()->format('Ymd-His') . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()
                ->route('naskah-dinas.kotakproses.status', request()->query())
                ->with('error', 'Gagal membuat file arsip ZIP.');
        }

        $pdfService = app(NaskahDinasPdfService::class);
        foreach ($rows as $index => $dokumen) {
            $kode = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($dokumen->kodeNaskah?->kode_naskah ?? 'ND')) ?: 'ND';
            $nomorSlug = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($dokumen->nomor_dokumen ?: 'DRAFT_' . $dokumen->id_dokumen)) ?: ('DOC_' . $dokumen->id_dokumen);
            $folder = sprintf('%02d_%s_%s', $index + 1, $kode, $nomorSlug);

            $pdfBinary = $pdfService->renderPdfBinary($dokumen);
            $zip->addFromString("{$folder}/{$kode}_{$nomorSlug}.pdf", $pdfBinary);

            $lampiranFiles = $dokumen->files
                ->where('jenis', DokumenNaskahFile::JENIS_LAMPIRAN)
                ->values();
            foreach ($lampiranFiles as $fIdx => $file) {
                if ($file->path_file && Storage::disk('public')->exists($file->path_file)) {
                    $absPath = Storage::disk('public')->path($file->path_file);
                    $safeName = basename((string) ($file->nama_file ?: $absPath));
                    $zip->addFile($absPath, "{$folder}/Lampiran_" . ($fIdx + 1) . "_{$safeName}");
                }
            }
        }

        $zip->close();

        return response()->download($zipPath, $zipFilename)->deleteFileAfterSend(true);
    }

    public function show(int $id)
    {
        $dokumen = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'kodeArsip',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'penerima.karyawan',
                'penerima.assignment.jabatan',
                'approvals.karyawan',
                'approvals.assignment.jabatan',
                'files',
                'disposisi.urgensi',
                'disposisi.details.dari',
                'disposisi.details.dariAssignment.jabatan',
                'disposisi.details.kepada',
                'disposisi.details.kepadaAssignment.jabatan',
            ])
            ->findOrFail($id);

        $sifatOptions = SifatAgenda::query()
            ->where('status_id', 1)
            ->orderBy('id_sifatagenda')
            ->get();

        $assignmentOptions = Cache::remember('nd_kotakproses_assignment_options_v1', 60, static function () {
            return JabatanAssignment::query()
                ->with(['karyawan', 'jabatan.direktorat', 'assignmentType'])
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
                ->get()
                ->sortBy(static fn (JabatanAssignment $a): array => JabatanOrder::sortKey(
                    $a->displayJabatanLabel(),
                    (string) ($a->karyawan?->nama_karyawan ?? '')
                ))
                ->values();
        });

        $previewNomor = GenerateNomorDokumenNaskah::preview($dokumen);

        // Tandai sudah dibaca HANYA jika dibuka dari menu Masuk/Tembusan sesuai tipe penerima
        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $fromContext = (string) request()->query('from', '');
        if ($dokumen->status === DokumenNaskah::STATUS_SELESAI && ! empty($allowedIds) && in_array($fromContext, ['masuk', 'tembusan'], true)) {
            $targetTipe = $fromContext === 'tembusan'
                ? \App\Models\DokumenNaskah\DokumenNaskahPenerima::TIPE_TEMBUSAN
                : \App\Models\DokumenNaskah\DokumenNaskahPenerima::TIPE_KEPADA;
            $dokumen->penerima()
                ->where('tipe', $targetTipe)
                ->whereIn('assignment_id', $allowedIds)
                ->whereNull('dilihat_at')
                ->update(['dilihat_at' => now()]);
        }

        $expectedSumber = $fromContext === 'tembusan'
            ? \App\Models\DokumenNaskah\DokumenNaskahDisposisi::SUMBER_TEMBUSAN
            : \App\Models\DokumenNaskah\DokumenNaskahDisposisi::SUMBER_MASUK;

        $hasCreatedDisposisi = $dokumen->disposisi
            ->where('status', \App\Models\DokumenNaskah\DokumenNaskahDisposisi::STATUS_AKTIF)
            ->where('sumber', $expectedSumber)
            ->contains(static function ($d) use ($user, $allowedIds): bool {
                return (int) $d->dibuat_oleh === (int) $user->id_karyawan
                    || (! empty($allowedIds) && in_array((int) $d->assignment_id, $allowedIds, true));
            });

        return view('naskah_dinas.kotakproses.show', compact(
            'dokumen',
            'sifatOptions',
            'assignmentOptions',
            'previewNomor',
            'hasCreatedDisposisi'
        ));
    }

    public function kirim(int $id)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        DB::transaction(function () use ($id, $user, $allowedAssignmentIds): void {
            $dokumen = DokumenNaskah::query()
                ->whereIn('status', [DokumenNaskah::STATUS_DRAFT, DokumenNaskah::STATUS_REVISI])
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                $user->isSuperAdmin() || in_array((int) $dokumen->pembuat_assignment_id, $allowedAssignmentIds, true),
                403
            );

            $dokumen->update(['status' => DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN]);

            $firstPemeriksa = $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)
                ->orderBy('urutan')
                ->first();

            if ($firstPemeriksa) {
                $firstPemeriksa->update(['status' => DokumenNaskahApproval::STATUS_PENDING]);
                $dokumen->approvals()
                    ->where('id', '!=', $firstPemeriksa->id)
                    ->update(['status' => DokumenNaskahApproval::STATUS_MENUNGGU_GILIRAN]);
            }
        });

        return redirect()
            ->route('naskah-dinas.kotakproses.show', $id)
            ->with('success', 'Naskah Dinas berhasil dikirim ke pemeriksa.');
    }

    public function batalkan(Request $request, int $id)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $dokumen = DokumenNaskah::with('approvals')->findOrFail($id);
        abort_if(in_array($dokumen->status, [DokumenNaskah::STATUS_SELESAI, DokumenNaskah::STATUS_BATAL], true), 403);

        $isCreator = in_array((int) $dokumen->pembuat_assignment_id, $allowedAssignmentIds, true);
        $isSigner = in_array((int) $dokumen->penandatangan_assignment_id, $allowedAssignmentIds, true);
        $isActiveApprover = $dokumen->approvals
            ->where('status', DokumenNaskahApproval::STATUS_PENDING)
            ->whereIn('assignment_id', $allowedAssignmentIds)
            ->isNotEmpty();

        abort_unless($user->isSuperAdmin() || $isCreator || $isSigner || $isActiveApprover, 403);

        $alasan = trim((string) $request->input('alasan_batal', ''));

        DB::transaction(function () use ($dokumen, $alasan): void {
            if ($alasan !== '') {
                $activeApproval = $dokumen->approvals()
                    ->where('status', DokumenNaskahApproval::STATUS_PENDING)
                    ->first();
                if ($activeApproval) {
                    $activeApproval->update([
                        'catatan' => '[DIBATALKAN] ' . $alasan,
                        'approved_at' => now(),
                    ]);
                }
            }

            $dokumen->update(['status' => DokumenNaskah::STATUS_BATAL]);
        });

        return redirect()
            ->route('naskah-dinas.kotakproses.status')
            ->with('warning', 'Nota Dinas telah dibatalkan.');
    }

    public function storeCatatan(Request $request, int $id)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:2000'],
        ]);

        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $dokumen = DokumenNaskah::with('approvals')->findOrFail($id);

        $approval = $dokumen->approvals()
            ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $allowedAssignmentIds ?: [0]))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('urutan')
            ->first();

        if (! $approval) {
            $approval = $dokumen->approvals()->orderBy('urutan')->firstOrFail();
        }

        $newNote = trim($validated['catatan']);
        $existing = trim((string) ($approval->catatan ?? ''));
        $combined = $existing !== '' ? ($existing . "\n" . $newNote) : $newNote;

        $approval->update(['catatan' => $combined]);

        return redirect()
            ->route('naskah-dinas.kotakproses.show', ['id' => $id, 'tab' => 'tab-catatan'])
            ->with('success', 'Catatan berhasil disimpan.');
    }

    public function updateSifat(Request $request, int $id)
    {
        $validated = $request->validate(['sifat' => ['required', 'string', 'max:50']]);
        $dokumen = $this->findEditableDokumen($id);
        $dokumen->update(['sifat' => $validated['sifat']]);

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Sifat Nota Dinas berhasil diperbarui.');
    }

    public function updatePerihal(Request $request, int $id)
    {
        $validated = $request->validate(['perihal' => ['required', 'string', 'max:500']]);
        $dokumen = $this->findEditableDokumen($id);
        $dokumen->update(['perihal' => trim($validated['perihal'])]);

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Perihal Nota Dinas berhasil diperbarui.');
    }

    public function updatePenandatangan(Request $request, int $id)
    {
        $validated = $request->validate(['penandatangan_assignment_id' => ['required', 'integer']]);
        $dokumen = $this->findEditableDokumen($id);
        $assign = JabatanAssignment::findOrFail((int) $validated['penandatangan_assignment_id']);

        DB::transaction(function () use ($dokumen, $assign): void {
            $dokumen->update([
                'penandatangan_id' => (int) $assign->karyawan_id,
                'penandatangan_assignment_id' => (int) $assign->id,
            ]);

            $ttdApproval = $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
                ->first();

            if ($ttdApproval) {
                $ttdApproval->update([
                    'karyawan_id' => (int) $assign->karyawan_id,
                    'assignment_id' => (int) $assign->id,
                ]);
            }
        });

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function updateKepada(Request $request, int $id)
    {
        $validated = $request->validate([
            'kepada_items' => ['required', 'array', 'min:1'],
            'kepada_items.*' => ['required', 'string', 'max:255'],
        ]);

        $dokumen = $this->findEditableDokumen($id);

        DB::transaction(function () use ($dokumen, $validated): void {
            $dokumen->penerima()->where('tipe', DokumenNaskahPenerima::TIPE_KEPADA)->delete();
            $this->syncPenerima($dokumen, $validated['kepada_items'], DokumenNaskahPenerima::TIPE_KEPADA);
        });

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Tujuan Nota Dinas berhasil diperbarui.');
    }

    public function updateTembusan(Request $request, int $id)
    {
        $validated = $request->validate([
            'tembusan_items' => ['nullable', 'array'],
            'tembusan_items.*' => ['nullable', 'string', 'max:255'],
        ]);

        $dokumen = $this->findEditableDokumen($id);

        DB::transaction(function () use ($dokumen, $validated): void {
            $dokumen->penerima()->where('tipe', DokumenNaskahPenerima::TIPE_TEMBUSAN)->delete();
            $this->syncPenerima($dokumen, $validated['tembusan_items'] ?? [], DokumenNaskahPenerima::TIPE_TEMBUSAN);
        });

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Tembusan Nota Dinas berhasil diperbarui.');
    }

    public function updatePemeriksa(Request $request, int $id)
    {
        $validated = $request->validate([
            'pemeriksa_assignment_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_assignment_ids.*' => ['integer'],
        ]);

        $dokumen = $this->findEditableDokumen($id);

        DB::transaction(function () use ($dokumen, $validated): void {
            $dokumen->approvals()->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)->delete();

            $urutan = 1;
            foreach (array_values(array_unique(array_map('intval', $validated['pemeriksa_assignment_ids']))) as $assignId) {
                $assign = JabatanAssignment::findOrFail($assignId);
                DokumenNaskahApproval::create([
                    'dokumen_id' => $dokumen->id_dokumen,
                    'role' => DokumenNaskahApproval::ROLE_PEMERIKSA,
                    'urutan' => $urutan,
                    'karyawan_id' => (int) $assign->karyawan_id,
                    'assignment_id' => (int) $assign->id,
                    'status' => ($dokumen->status === DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN && $urutan === 1)
                        ? DokumenNaskahApproval::STATUS_PENDING
                        : DokumenNaskahApproval::STATUS_MENUNGGU_GILIRAN,
                ]);
                $urutan++;
            }

            $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
                ->update(['urutan' => $urutan]);
        });

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Daftar pemeriksa berhasil diperbarui.');
    }

    public function updatePemeriksaUrutan(Request $request, int $id)
    {
        $validated = $request->validate([
            'approval_ids' => ['required', 'array', 'min:1'],
            'approval_ids.*' => ['integer'],
        ]);

        $dokumen = $this->findEditableDokumen($id);

        DB::transaction(function () use ($dokumen, $validated): void {
            $urutan = 1;
            foreach (array_values(array_unique(array_map('intval', $validated['approval_ids']))) as $approvalId) {
                $updated = $dokumen->approvals()
                    ->where('id', $approvalId)
                    ->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)
                    ->update(['urutan' => $urutan]);

                if ($updated > 0) {
                    $urutan++;
                }
            }

            $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
                ->update(['urutan' => $urutan]);
        });

        return redirect()->route('naskah-dinas.kotakproses.show', $id)->with('success', 'Urutan pemeriksa berhasil diperbarui.');
    }

    public function storeLampiran(Request $request, int $id)
    {
        $request->validate([
            'lampiran' => ['required', 'array', 'min:1'],
            'lampiran.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png'],
        ]);

        $dokumen = $this->findEditableDokumen($id);
        $user = Auth::user();

        foreach ($request->file('lampiran') as $file) {
            if (! $file->isValid()) {
                continue;
            }
            $path = $file->store($dokumen->storageLampiranDir(), 'public');
            DokumenNaskahFile::create([
                'dokumen_id' => $dokumen->id_dokumen,
                'jenis' => DokumenNaskahFile::JENIS_LAMPIRAN,
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'mime_type' => $file->getMimeType(),
                'ukuran_file' => $file->getSize(),
                'created_by' => (int) $user->id_karyawan,
            ]);
        }

        return redirect()
            ->route('naskah-dinas.kotakproses.show', ['id' => $id, 'tab' => 'tab-isi'])
            ->with('success', 'Lampiran berhasil ditambahkan.');
    }

    public function destroyLampiran(int $id, int $fileId)
    {
        $dokumen = $this->findEditableDokumen($id);
        $file = $dokumen->files()->where('id', $fileId)->firstOrFail();

        if ($file->path_file && Storage::disk('public')->exists($file->path_file)) {
            Storage::disk('public')->delete($file->path_file);
        }
        $file->delete();

        return redirect()
            ->route('naskah-dinas.kotakproses.show', ['id' => $id, 'tab' => 'tab-isi'])
            ->with('success', 'Lampiran berhasil dihapus.');
    }

    public function editIsi(int $id)
    {
        $dokumen = $this->findEditableDokumen($id);

        return view('naskah_dinas.kotakproses.edit-isi', compact('dokumen'));
    }

    public function updateIsi(Request $request, int $id)
    {
        $validated = $request->validate([
            'isi_dokumen' => ['required', 'string'],
        ]);

        $dokumen = $this->findEditableDokumen($id);

        $dokumen->update([
            'isi_dokumen' => NaskahHtmlSanitizer::clean($validated['isi_dokumen']),
        ]);

        return redirect()
            ->route('naskah-dinas.kotakproses.show', ['id' => $id, 'tab' => 'tab-isi'])
            ->with('success', 'Isi Naskah Dinas berhasil diperbarui.');
    }

    public function cetakPdf(int $id)
    {
        $dokumen = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'kodeArsip',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'penerima.karyawan',
                'penerima.assignment.jabatan',
                'files',
            ])
            ->findOrFail($id);

        $kode = strtolower((string) ($dokumen->kodeNaskah?->kode_naskah ?? 'naskah-dinas'));
        $filename = "{$kode}-{$dokumen->id_dokumen}.pdf";

        // Jika sudah Selesai dan file PDF final sudah tersedia di disk, langsung kirim tanpa render ulang DomPDF
        if ($dokumen->status === DokumenNaskah::STATUS_SELESAI) {
            $finalFile = $dokumen->files
                ->where('jenis', DokumenNaskahFile::JENIS_PDF_FINAL)
                ->first();

            if ($finalFile && $finalFile->path_file && Storage::disk('public')->exists($finalFile->path_file)) {
                return response()->file(Storage::disk('public')->path($finalFile->path_file), [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.($finalFile->nama_file ?: $filename).'"',
                ]);
            }
        }

        $pdfBinary = app(NaskahDinasPdfService::class)->renderPdfBinary($dokumen);

        // Fallback: jika status Selesai namun file PDF final belum terbentuk, simpan 1 kali ke disk
        if ($dokumen->status === DokumenNaskah::STATUS_SELESAI && ! empty($dokumen->nomor_dokumen)) {
            $finalFilename = $kode.'-'.str_replace('/', '-', (string) $dokumen->nomor_dokumen).'.pdf';
            $path = $dokumen->storageFinalDir()."/{$finalFilename}";
            Storage::disk('public')->put($path, $pdfBinary);
            DokumenNaskahFile::updateOrCreate(
                ['dokumen_id' => $dokumen->id_dokumen, 'jenis' => DokumenNaskahFile::JENIS_PDF_FINAL],
                [
                    'nama_file' => $finalFilename,
                    'path_file' => $path,
                    'mime_type' => 'application/pdf',
                    'ukuran_file' => strlen($pdfBinary),
                    'created_by' => (int) (Auth::user()?->id_karyawan ?? 0),
                ]
            );
            $filename = $finalFilename;
        }

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    private function findEditableDokumen(int $id): DokumenNaskah
    {
        $dokumen = DokumenNaskah::with('kodeNaskah')->findOrFail($id);
        abort_if(in_array($dokumen->status, [DokumenNaskah::STATUS_SELESAI, DokumenNaskah::STATUS_BATAL], true), 403);

        return $dokumen;
    }

    private function syncPenerima(DokumenNaskah $dokumen, array $items, string $tipe): void
    {
        $seenAssignmentIds = [];

        foreach ($items as $raw) {
            $val = trim((string) $raw);
            if ($val === '') {
                continue;
            }

            if ($val === 'broadcast:all' || strcasecmp($val, 'Seluruh Pegawai PT Sang Hyang Seri') === 0) {
                $allActive = JabatanAssignment::query()
                    ->with(['karyawan', 'jabatan', 'assignmentType'])
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
                    ->get();

                foreach ($allActive as $assign) {
                    if (isset($seenAssignmentIds[$assign->id])) {
                        continue;
                    }
                    $seenAssignmentIds[$assign->id] = true;
                    DokumenNaskahPenerima::create([
                        'dokumen_id' => $dokumen->id_dokumen,
                        'tipe' => $tipe,
                        'karyawan_id' => (int) $assign->karyawan_id,
                        'assignment_id' => (int) $assign->id,
                        'jabatan_snapshot' => $assign->displayJabatanLabel(),
                    ]);
                }

                continue;
            }

            if (str_starts_with($val, 'assign:')) {
                $assignId = (int) substr($val, 7);
                if (isset($seenAssignmentIds[$assignId])) {
                    continue;
                }
                $assign = JabatanAssignment::with(['jabatan', 'assignmentType'])->find($assignId);
                if ($assign) {
                    $seenAssignmentIds[$assignId] = true;
                    DokumenNaskahPenerima::create([
                        'dokumen_id' => $dokumen->id_dokumen,
                        'tipe' => $tipe,
                        'karyawan_id' => (int) $assign->karyawan_id,
                        'assignment_id' => (int) $assign->id,
                        'jabatan_snapshot' => $assign->displayJabatanLabel(),
                    ]);
                }

                continue;
            }

            DokumenNaskahPenerima::create([
                'dokumen_id' => $dokumen->id_dokumen,
                'tipe' => $tipe,
                'nama_custom' => $val,
            ]);
        }
    }
}
