<?php

namespace App\Http\Controllers\NotaDinas;

use App\Events\MemorandumNotificationUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rekam\StoreMemorandumRequest;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaMemorandum;
use App\Models\NotaDinas\NotaDinas;
use App\Services\MemoHtmlSanitizer;
use App\Services\Memorandum\MemoPemeriksaChainService;
use App\Services\Memorandum\MemorandumEnterpriseProducer;
use App\Services\StoragePathService;
use App\Support\JabatanOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RekamNotaDinasController extends Controller
{
    public function create(): \Illuminate\View\View
    {
        $this->denyIfBod4Rekam();

        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $activeJabatanId = (int) ($activeAssignment?->jabatan_id ?? $user->jabatan_id ?? 0);

        $punyaKuotaBackdate = $activeJabatanId > 0 && KuotaMemorandum::query()
            ->where('jabatan_id', $activeJabatanId)
            ->where('kuota', '>', 0)
            ->exists();

        $assignmentCandidateList = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', static function ($query): void {
                $query->where('status_id', 1);
            })
            ->get()
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligibleNotaDinasAssignment($row))
            ->sortBy(static function (JabatanAssignment $row): array {
                $namaJabatan = trim((string) ($row->jabatan?->nama_jabatan ?? ''));
                $namaKaryawan = trim((string) ($row->karyawan?->nama_karyawan ?? ''));

                return JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
            })
            ->values();

        $pemeriksaCandidateList = $assignmentCandidateList;
        $penandatanganCandidateList = $assignmentCandidateList
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligiblePenandatanganAssignment($row))
            ->values();

        return view('nota_dinas.rekam.create', [
            'kodeNaskahList' => $kodeNaskahList = KodeNaskah::forRekamModule('nota_dinas')->orderBy('kode_naskah')->get(),
            'kodeNaskah' => $kodeNaskahList->first() ?? KodeNaskah::where('kode_naskah', NotaDinas::KODE_NASKAH)->first(),
            'kodeArsip' => KodeArsip::where('status_id', 1)->orderBy('kode_arsip', 'asc')->get(),
            'assignmentCandidateList' => $assignmentCandidateList,
            'pemeriksaCandidateList' => $pemeriksaCandidateList,
            'penandatanganCandidateList' => $penandatanganCandidateList,
            'punyaKuotaBackdate' => $punyaKuotaBackdate,
        ]);
    }

    public function store(StoreMemorandumRequest $request): \Illuminate\Http\RedirectResponse
    {
        $this->denyIfBod4Rekam();

        $validated = $request->validated();
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        abort_unless($activeAssignment instanceof JabatanAssignment, 403, 'Assignment jabatan aktif tidak ditemukan.');

        $activeAssignmentId = (int) $activeAssignment->id;
        $activeJabatanId = (int) $activeAssignment->jabatan_id;

        $tanggalOtomatis = $request->input('tanggal_otomatis', 'ya');
        $isBackdate = $tanggalOtomatis === 'tidak';

        $pemeriksaIds = collect($validated['pemeriksa_assignment_ids_ordered'] ?? $validated['pemeriksa_assignment_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $pemeriksaAssignments = $this->activeAssignmentsInInputOrder($pemeriksaIds, 'pemeriksa_assignment_ids');
        $pemeriksaKaryawanIds = $pemeriksaAssignments
            ->pluck('karyawan_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $penandatanganAssignmentId = (int) $validated['penandatangan_assignment_id'];
        $penandatanganAssignment = $this->activeAssignmentById($penandatanganAssignmentId);
        $penandatanganId = (int) $penandatanganAssignment->karyawan_id;

        if ($isBackdate) {
            $punyaKuota = KuotaMemorandum::query()
                ->where('jabatan_id', $activeJabatanId)
                ->where('kuota', '>', 0)
                ->exists();

            if (! $punyaKuota) {
                return back()->withErrors([
                    'tanggal_otomatis' => 'Assignment jabatan Anda tidak memiliki kuota untuk menggunakan tanggal manual.',
                ])->withInput();
            }
        }

        $kodeNaskahNdId = NotaDinas::resolveKodeNaskahId();
        if ($kodeNaskahNdId === null) {
            return back()->withInput()->with('warning', 'Master Kode Naskah ND (Nota Dinas) belum tersedia di database.');
        }

        $kodeJabatanPenandatangan = $this->resolveKodeJabatanByAssignment($penandatanganAssignment);
        if ($kodeJabatanPenandatangan === null) {
            return back()
                ->withInput()
                ->with('warning', 'Kode jabatan belum tersedia untuk assignment penandatangan yang dipilih.');
        }

        $statusNotaDinas = $request->tombolsubmit === 'kirim'
            ? NotaDinas::STATUS_MENUNGGU_PERSETUJUAN
            : NotaDinas::STATUS_DRAFT;

        if ($statusNotaDinas === NotaDinas::STATUS_DRAFT) {
            $isiForCompare = trim((string) ($validated['isi_memo'] ?? ''));
            $tanggalNd = NotaDinas::normalizeMemoDate($validated['tanggal_memo']);
            $recentThreshold = NotaDinas::timestampForMemoDate($tanggalNd, now()->subMinutes(5));

            $existingDraft = NotaDinas::query()
                ->where('pembuat_assignment_id', $activeAssignmentId)
                ->where('status_memo', NotaDinas::STATUS_DRAFT)
                ->where('perihal', (string) $validated['perihal'])
                ->where('kodearsip_id', (int) $validated['kodearsip_id'])
                ->where('sifat_memo', (string) $validated['sifat_memo'])
                ->where('tanggal_memo', $tanggalNd)
                ->where('penandatangan_assignment_id', $penandatanganAssignmentId)
                ->where('isi_memo', $isiForCompare)
                ->where('created_at', '>=', $recentThreshold)
                ->latest('id_memo')
                ->get()
                ->first(function (NotaDinas $draft) use ($pemeriksaIds): bool {
                    return app(MemoPemeriksaChainService::class)->collectOrderedPemeriksaAssignmentIds($draft) === $pemeriksaIds;
                });

            if ($existingDraft) {
                return redirect()
                    ->route('nota-dinas.status', ['id' => $existingDraft->id_memo])
                    ->with('success', 'Draft Nota Dinas sudah tersimpan sebelumnya.');
            }
        }

        $notaDinas = null;

        try {
            DB::transaction(function () use (
                $validated,
                $request,
                $statusNotaDinas,
                &$notaDinas,
                $tanggalOtomatis,
                $user,
                $activeAssignmentId,
                $activeJabatanId,
                $kodeNaskahNdId,
                $pemeriksaIds,
                $pemeriksaKaryawanIds,
                $penandatanganAssignmentId,
                $penandatanganAssignment,
                $penandatanganId,
                $isBackdate
            ): void {
                $ndDate = NotaDinas::normalizeMemoDate($validated['tanggal_memo']);
                $ndTimestamp = NotaDinas::timestampForMemoDate($ndDate);

                $selectedKepadaRaw = collect($validated['tujuan_memo_assignment_ids'] ?? [])
                    ->map(static fn ($val): string => (string) $val);

                $hasAllEmployeeShs = $selectedKepadaRaw->contains('ALL_EMPLOYEE_SHS');
                $kepadaCustomFinal = $hasAllEmployeeShs
                    ? 'Seluruh Pegawai PT Sang Hyang Seri'
                    : ($validated['tujuan_memo_custom'] ?? null);

                $notaDinas = NotaDinas::create([
                    'pembuat_id' => (int) $user->id_karyawan,
                    'pembuat_assignment_id' => $activeAssignmentId,
                    'perihal' => $validated['perihal'],
                    'lampiran' => $validated['lampiran'] ?? null,
                    'kodenaskah_id' => $kodeNaskahNdId,
                    'kodearsip_id' => (int) $validated['kodearsip_id'],
                    'sifat_memo' => $validated['sifat_memo'],
                    'isi_memo' => MemoHtmlSanitizer::clean($validated['isi_memo'] ?? ''),
                    'nomor_memo' => null,
                    'nomor_urut' => null,
                    'tanggal_memo' => $ndDate,
                    'is_backdate' => $isBackdate,
                    'status_memo' => $statusNotaDinas,
                    'kepada_custom' => $kepadaCustomFinal,
                    'pemeriksa_id' => (int) ($pemeriksaKaryawanIds[0] ?? 0),
                    'pemeriksa_assignment_id' => (int) ($pemeriksaIds[0] ?? 0),
                    'penandatangan_id' => $penandatanganId,
                    'penandatangan_assignment_id' => $penandatanganAssignmentId,
                    'created_at' => $ndTimestamp,
                    'updated_at' => $ndTimestamp,
                ]);

                $kepadaAssignmentIds = $selectedKepadaRaw
                    ->reject(static fn (string $id): bool => $id === 'ALL_EMPLOYEE_SHS')
                    ->map(static fn (string $id): int => (int) $id)
                    ->filter(static fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values();

                $kepadaAssignments = $this->activeAssignmentsInInputOrder($kepadaAssignmentIds->all(), 'tujuan_memo_assignment_ids');
                $urutan = 1;
                foreach ($kepadaAssignments as $assignment) {
                    $notaDinas->penerima()->create([
                        'karyawan_id' => (int) $assignment->karyawan_id,
                        'assignment_id' => (int) $assignment->id,
                        'tipe' => 'kepada',
                        'urutan' => $urutan++,
                    ]);
                }

                $tembusanAssignmentIds = collect($validated['tembusan_assignment_ids'] ?? [])
                    ->map(static fn ($id): int => (int) $id)
                    ->filter(static fn (int $id): bool => $id > 0)
                    ->unique()
                    ->reject(static fn (int $id): bool => $kepadaAssignmentIds->contains($id))
                    ->values();

                $tembusanAssignments = $this->activeAssignmentsInInputOrder($tembusanAssignmentIds->all(), 'tembusan_assignment_ids');
                $savedAssignmentIds = [];
                foreach ($tembusanAssignments as $assignment) {
                    $assignId = (int) $assignment->id;
                    if ($assignId <= 0 || in_array($assignId, $savedAssignmentIds, true)) {
                        continue;
                    }
                    $notaDinas->tembusanMemo()->create([
                        'id_karyawan' => (int) $assignment->karyawan_id,
                        'assignment_id' => $assignId,
                    ]);
                    $savedAssignmentIds[] = $assignId;
                }

                if ($request->hasFile('lampiran_file')) {
                    $targetDir = StoragePathService::targetNotaDinasDirectoryForAssignment(
                        (int) $notaDinas->id_memo,
                        $penandatanganAssignment,
                        $ndDate,
                        'attachments'
                    );
                    $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'csv', 'txt', 'zip'];
                    $forbiddenExtensions = ['php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'bat', 'cmd', 'sh'];

                    foreach ($request->file('lampiran_file') as $file) {
                        if (! $file || ! $file->isValid()) {
                            continue;
                        }

                        $ext = strtolower($file->getClientOriginalExtension());
                        if (! in_array($ext, $allowedExtensions, true) || in_array($ext, $forbiddenExtensions, true)) {
                            continue;
                        }

                        $randomFilename = Str::uuid()->toString().'.'.$ext;
                        $storedPath = $file->storeAs($targetDir, $randomFilename, 'local');

                        $absolutePath = StoragePathService::resolveExistingAbsolutePath($storedPath)
                            ?: storage_path('app/private/'.$storedPath);

                        $officeExts = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf'];
                        if (in_array($ext, $officeExts, true)) {
                            $dir = dirname($absolutePath);
                            $converterBinary = (new \Symfony\Component\Process\ExecutableFinder)->find('soffice')
                                ?? (new \Symfony\Component\Process\ExecutableFinder)->find('libreoffice')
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

                        $notaDinas->lampiran()->create([
                            'nama_file' => $file->getClientOriginalName(),
                            'path_file' => $storedPath,
                            'tipe_file' => (string) $file->getClientOriginalExtension(),
                            'ukuran_file' => (int) $file->getSize(),
                            'uploaded_by' => (int) $user->id_karyawan,
                        ]);
                    }
                }

                app(MemoPemeriksaChainService::class)->syncChainFromAssignments(
                    $notaDinas,
                    $pemeriksaIds,
                    $statusNotaDinas === NotaDinas::STATUS_MENUNGGU_PERSETUJUAN
                );

                app(MemorandumEnterpriseProducer::class)->syncDraftFoundation(
                    $notaDinas,
                    $user,
                    $pemeriksaIds,
                    $penandatanganAssignmentId,
                    $kepadaAssignmentIds->all(),
                    filled($kepadaCustomFinal) ? [(string) $kepadaCustomFinal] : [],
                    $tembusanAssignmentIds->all()
                );

                if ($tanggalOtomatis === 'tidak') {
                    $kuota = KuotaMemorandum::query()
                        ->where('jabatan_id', $activeJabatanId)
                        ->lockForUpdate()
                        ->first();

                    if (! $kuota || (int) $kuota->kuota <= 0) {
                        throw new \RuntimeException('Assignment jabatan Anda tidak memiliki kuota untuk menggunakan tanggal manual.');
                    }

                    $kuotaSebelum = (int) $kuota->kuota;
                    $kuota->decrement('kuota');
                    $kuotaSesudah = (int) $kuota->fresh()->kuota;

                    if ($kuotaSebelum > $kuotaSesudah) {
                        HistoryKuotaBackdate::create([
                            'modul' => 'nota_dinas',
                            'aksi' => 'pakai',
                            'jabatan_id' => $activeJabatanId,
                            'kuota_sebelum' => $kuotaSebelum,
                            'jumlah_perubahan' => -1,
                            'kuota_sesudah' => $kuotaSesudah,
                            'pelaku_id' => (int) $user->id_karyawan,
                            'nomor_dokumen' => $notaDinas->nomor_memo ?? null,
                            'perihal' => $notaDinas->perihal ?? null,
                            'penandatangan_id' => $notaDinas->penandatangan_id ?? null,
                            'penandatangan_nama' => null,
                            'keterangan' => 'Pemakaian kuota backdate Nota Dinas',
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($statusNotaDinas === NotaDinas::STATUS_DRAFT) {
                return redirect()
                    ->route('rekam.notadinas.create')
                    ->withInput()
                    ->with('error', 'Draft Nota Dinas gagal disimpan: '.$e->getMessage());
            }

            throw $e;
        }

        if (! $notaDinas instanceof NotaDinas) {
            abort(500, 'Gagal menyimpan Nota Dinas.');
        }

        foreach (array_unique(array_filter([(int) $notaDinas->pembuat_id, ...$pemeriksaKaryawanIds, $penandatanganId])) as $uid) {
            rescue(static fn () => event(new MemorandumNotificationUpdated($uid)), report: false);
        }

        $msg = $statusNotaDinas === NotaDinas::STATUS_MENUNGGU_PERSETUJUAN
            ? 'Nota Dinas berhasil dikirim.'
            : 'Nota Dinas berhasil disimpan sebagai draft.';

        return redirect()
            ->route('nota-dinas.status', ['id' => $notaDinas->id_memo])
            ->with('success', $msg);
    }

    private function isEligibleNotaDinasAssignment(JabatanAssignment $assignment): bool
    {
        $jabatan = $assignment->jabatan;
        $karyawan = $assignment->karyawan;

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (! $karyawan || (int) ($karyawan->status_id ?? 0) !== 1 || $karyawan->isSuperAdmin()) {
            return false;
        }

        $namaJabatan = trim((string) ($jabatan->nama_jabatan ?? ''));
        if ($namaJabatan === '' || $namaJabatan === '-' || in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        return ! in_array(strtoupper(trim((string) ($karyawan->level?->nama_level ?? ''))), ['BOD-4', 'BOD 4'], true);
    }

    private function isEligiblePenandatanganAssignment(JabatanAssignment $assignment): bool
    {
        if (! $this->isEligibleNotaDinasAssignment($assignment)) {
            return false;
        }

        return $this->resolveKodeJabatanByAssignment($assignment) !== null;
    }

    private function resolveKodeJabatanByAssignment(JabatanAssignment $assignment): ?string
    {
        $jabatan = $assignment->jabatan;
        if (! $jabatan) {
            return null;
        }

        $kode = $jabatan->kodeJabatan
            ->first(static fn ($row): bool => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        $val = trim((string) ($kode->kode_jabatan ?? ''));

        return $val !== '' ? $val : null;
    }

    private function activeAssignmentById(int $assignmentId): JabatanAssignment
    {
        return JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->firstOrFail();
    }

    /**
     * @param  list<int>  $orderedIds
     */
    private function activeAssignmentsInInputOrder(array $orderedIds, string $field): \Illuminate\Support\Collection
    {
        if ($orderedIds === []) {
            return collect();
        }

        $rows = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'karyawan'])
            ->whereIn('id', $orderedIds)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        if ($rows->count() !== count($orderedIds)) {
            abort(422, "Assignment jabatan pada {$field} tidak valid atau sudah tidak aktif.");
        }

        return collect($orderedIds)->map(static fn (int $id) => $rows->get($id))->filter()->values();
    }
}
