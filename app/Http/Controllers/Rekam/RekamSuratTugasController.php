<?php

namespace App\Http\Controllers\Rekam;

use App\Http\Controllers\Controller;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\JabatanAssignment;
use App\Models\SuratTugas;
use App\Models\SuratTugasPemeriksa;
use App\Services\AssignmentSnapshotService;
use App\Services\MemoHtmlSanitizer;
use App\Services\StoragePathService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RekamSuratTugasController extends Controller
{
    public function create()
    {
        $this->denyIfBod4Rekam();

        $user = Auth::user();
        $kodeNaskahList = KodeNaskah::forRekamModule('surat_tugas')->orderBy('kode_naskah')->get();
        $kodeNaskah = $kodeNaskahList->first() ?? KodeNaskah::where('kode_naskah', 'ST')->firstOrFail();
        $kodeArsip = KodeArsip::where('status_id', 1)->orderBy('kode_arsip')->get();
        $assignmentOptions = $this->assignmentOptions();

        return view('rekam.surattugas.create', compact(
            'user',
            'kodeNaskah',
            'kodeNaskahList',
            'kodeArsip',
            'assignmentOptions'
        ));
    }

    public function store(Request $request)
    {
        $this->denyIfBod4Rekam();

        $validated = $request->validate([
            'perihal' => 'required|string|max:255',
            'lampiran' => 'nullable|string|max:100',
            'tanggal_surat' => 'required|date',
            'lokasi_surat' => 'nullable|string|max:255',
            'tembusan_assignment_ids' => ['nullable', 'array'],
            'tembusan_assignment_ids.*' => ['integer'],
            'kodearsip_id' => 'required|integer',
            'sifat_surat' => 'required|string',
            'isi_surat' => 'nullable|string',
            'pemeriksa_assignment_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_assignment_ids.*' => ['integer'],
            'penandatangan_assignment_id' => ['required', 'integer'],
            'personil_assignment_ids' => ['required', 'array', 'min:1'],
            'personil_assignment_ids.*' => ['integer'],
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'tempat_tugas' => 'nullable|string|max:255',
            'lampiran_file' => 'nullable|array',
            'lampiran_file.*' => 'file|max:30720',
        ]);

        $statusSurat = $request->input('tombolsubmit') === 'kirim'
            ? SuratTugas::STATUS_MENUNGGU_PERSETUJUAN
            : SuratTugas::STATUS_DRAFT;

        if ($statusSurat === SuratTugas::STATUS_MENUNGGU_PERSETUJUAN && empty($validated['isi_surat'])) {
            return back()->withErrors(['isi_surat' => 'Isi Surat Tugas wajib diisi jika akan dikirim.'])
                ->withInput();
        }

        $totalLampiranBytes = collect($request->file('lampiran_file', []))
            ->filter(static fn ($file) => $file && $file->isValid())
            ->sum(static fn ($file) => (int) $file->getSize());

        if ($totalLampiranBytes > 104857600) {
            return back()->withErrors(['lampiran_file' => 'Total ukuran seluruh lampiran maksimal 100MB per submit.'])
                ->withInput();
        }

        $kodeNaskah = $request->filled('kodenaskah_id')
            ? KodeNaskah::findOrFail((int) $request->input('kodenaskah_id'))
            : (KodeNaskah::forRekamModule('surat_tugas')->first() ?? KodeNaskah::where('kode_naskah', 'ST')->firstOrFail());
        $assignmentMap = $this->assignmentOptions()->keyBy('id');

        DB::transaction(function () use ($validated, $statusSurat, $kodeNaskah, $request, $assignmentMap) {
            $penandatanganAssignment = $assignmentMap->get((int) $validated['penandatangan_assignment_id']);
            $tembusanLabels = collect($validated['tembusan_assignment_ids'] ?? [])
                ->map(fn (int $assignmentId): ?string => $assignmentMap->get($assignmentId)?->displayJabatanLabel())
                ->filter()
                ->values()
                ->implode("\n");

            $pemeriksaAssignments = collect($validated['pemeriksa_assignment_ids'])
                ->map(fn (int $assignmentId) => $assignmentMap->get($assignmentId))
                ->filter()
                ->unique('id')
                ->values();

            abort_unless($pemeriksaAssignments->isNotEmpty() && $penandatanganAssignment, 422, 'Assignment tidak valid.');

            $surat = SuratTugas::create([
                'perihal' => MemoHtmlSanitizer::cleanPlainText($validated['perihal']),
                'lampiran' => $validated['lampiran'] ?? null,
                'tanggal_surat' => $validated['tanggal_surat'],
                'lokasi_surat' => $validated['lokasi_surat'] ?? null,
                'tembusan' => $tembusanLabels !== '' ? $tembusanLabels : null,
                'kodenaskah_id' => $kodeNaskah->id_kodenaskah,
                'kodearsip_id' => $validated['kodearsip_id'],
                'sifat_surat' => $validated['sifat_surat'],
                'isi_surat' => MemoHtmlSanitizer::cleanSuratKeluar($validated['isi_surat'] ?? ''),
                'status_surat' => $statusSurat,
                'pembuat_id' => Auth::user()->id_karyawan,
                'pemeriksa_id' => (int) $pemeriksaAssignments->first()->karyawan_id,
                'pemeriksa_assignment_id' => (int) $pemeriksaAssignments->first()->id,
                'penandatangan_id' => (int) $penandatanganAssignment->karyawan_id,
                'penandatangan_assignment_id' => (int) $penandatanganAssignment->id,
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
                'tempat_tugas' => $validated['tempat_tugas'] ?? null,
            ]);

            $snapshotService = app(AssignmentSnapshotService::class);
            foreach ($pemeriksaAssignments as $index => $assignment) {
                $snapshot = $snapshotService->createFromAssignment(
                    $assignment,
                    'surat_tugas',
                    (int) $surat->id_surat_tugas,
                    'surat_tugas',
                    'pemeriksa'
                );

                SuratTugasPemeriksa::create([
                    'surat_tugas_id' => (int) $surat->id_surat_tugas,
                    'karyawan_id' => (int) $assignment->karyawan_id,
                    'assignment_id' => (int) $assignment->id,
                    'urutan' => $index + 1,
                    'is_primary' => $index === 0,
                    'status_pemeriksa' => SuratTugasPemeriksa::STATUS_PENDING,
                    'catatan_pemeriksa' => null,
                    'tanggal_keputusan' => null,
                ]);
            }

            $urutan = 1;
            foreach ($validated['personil_assignment_ids'] as $assignmentId) {
                $assignment = $assignmentMap->get((int) $assignmentId);

                if (! $assignment) {
                    continue;
                }

                $surat->personil()->create([
                    'assignment_id' => (int) $assignment->id,
                    'karyawan_id' => (int) $assignment->karyawan_id,
                    'urutan' => $urutan++,
                ]);
            }

            if ($request->hasFile('lampiran_file')) {
                foreach ($request->file('lampiran_file') as $file) {
                    if (! $file || ! $file->isValid()) {
                        continue;
                    }

                    $storedPath = $file->storeAs(
                        StoragePathService::targetSuratTugasAttachmentDirectory($surat->id_surat_tugas),
                        $file->getClientOriginalName(),
                        'public'
                    );

                    $absolutePath = storage_path('app/public/' . $storedPath);
                    $ext = strtolower($file->getClientOriginalExtension());
                    $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];

                    if (in_array($ext, $officeExts, true)) {
                        $dir = dirname($absolutePath);
                        $converterBinary = (new \Symfony\Component\Process\ExecutableFinder())->find('soffice')
                            ?? (new \Symfony\Component\Process\ExecutableFinder())->find('libreoffice')
                            ?? 'soffice';

                        $process = new \Symfony\Component\Process\Process([
                            $converterBinary,
                            '--headless',
                            '--convert-to',
                            'pdf',
                            '--outdir',
                            $dir,
                            $absolutePath,
                        ]);
                        $process->setTimeout(120);
                        $process->run();
                    }
                }
            }
        });

        $msg = $statusSurat === SuratTugas::STATUS_MENUNGGU_PERSETUJUAN
            ? 'Surat Tugas berhasil dikirim.'
            : 'Surat Tugas berhasil disimpan sebagai draft.';

        return redirect()->route('rekam.surattugas.create')->with('success', $msg);
    }

    private function assignmentOptions()
    {
        return JabatanAssignment::query()
            ->with(['jabatan.kodeJabatan', 'karyawan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', function ($query): void {
                $query->where('status_id', 1);
            })
            ->whereHas('jabatan', function ($query): void {
                $query->where('status_id', 1)
                    ->whereRaw("LOWER(REPLACE(nama_jabatan, ' ', '')) != ?", ['superadmin'])
                    ->where('nama_jabatan', '!=', 'Non aktif');
            })
            ->get()
            ->reject(fn (JabatanAssignment $assignment): bool => $assignment->karyawan?->isSuperAdmin() ?? false)
            ->sortBy(function (JabatanAssignment $assignment): array {
                $namaJabatan = trim((string) ($assignment->jabatan?->nama_jabatan ?? ''));
                $namaKaryawan = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));

                return [
                    ...\App\Support\JabatanOrder::sortKey($namaJabatan, $namaKaryawan),
                    strtolower($namaJabatan),
                    strtolower($namaKaryawan),
                    (int) ($assignment->id ?? 0),
                ];
            })
            ->values();
    }
}
