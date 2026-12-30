<?php

namespace App\Http\Controllers\Rekam;

use App\Events\MemorandumNotificationUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rekam\StoreMemorandumRequest;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaMemorandum;
use App\Models\Memo;
use App\Services\MemoHtmlSanitizer;
use App\Services\Memorandum\MemoPemeriksaChainService;
use App\Services\Memorandum\MemorandumEnterpriseProducer;
use App\Services\StoragePathService;
use App\Support\JabatanOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RekamMemorandumController extends Controller
{
    public function create(): \Illuminate\View\View
    {
        $this->denyIfBod4Rekam();

        $user = Auth::user();
        $punyaKuotaBackdate = \App\Models\KuotaBackdate\KuotaMemorandum::query()
            ->where('jabatan_id', $user->jabatan_id)
            ->where('kuota', '>', 0)
            ->exists();

        $assignmentCandidateList = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', function ($query): void {
                $query->where('status_id', 1);
            })
            ->get()
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligibleMemoAssignment($row))
            ->sortBy(function (JabatanAssignment $row): array {
                $namaJabatan = trim((string) ($row->jabatan?->nama_jabatan ?? ''));
                $namaKaryawan = trim((string) ($row->karyawan?->nama_karyawan ?? ''));

                return JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
            })
            ->values();

        $pemeriksaCandidateList = $assignmentCandidateList;

        $penandatanganCandidateList = $assignmentCandidateList
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligibleMemoPenandatanganAssignment($row))
            ->values();

        return view('rekam.memorandum.create', [
            'kodeNaskahList' => $kodeNaskahList = KodeNaskah::forRekamModule('memorandum')->orderBy('kode_naskah')->get(),
            'kodeNaskah' => $kodeNaskahList->first() ?? KodeNaskah::where('kode_naskah', 'MM')->first(),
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
        $user = Auth::user();
        $tanggalOtomatis = $request->input('tanggal_otomatis', 'ya');
        $isBackdate = $tanggalOtomatis === 'tidak';
        $pemeriksaIds = collect($validated['pemeriksa_assignment_ids_ordered'] ?? $validated['pemeriksa_assignment_ids'] ?? [])
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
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
            $punyaKuota = \App\Models\KuotaBackdate\KuotaMemorandum::query()
                ->where('jabatan_id', $user->jabatan_id)
                ->where('kuota', '>', 0)
                ->exists();

            if (! $punyaKuota) {
                return back()->withErrors([
                    'tanggal_otomatis' => 'Anda tidak memiliki kuota untuk menggunakan tanggal manual.',
                ])->withInput();
            }
        }

        $statusMemo = $request->tombolsubmit === 'kirim'
            ? Memo::STATUS_MENUNGGU_PERSETUJUAN
            : Memo::STATUS_DRAFT;

        $kodeJabatanPenandatangan = $this->resolveMemoPenandatanganKodeJabatan($penandatanganAssignmentId);

        if ($kodeJabatanPenandatangan === null) {
            return back()
                ->withInput()
                ->with('warning', 'Kode jabatan belum tersedia untuk penandatangan yang dipilih.');
        }

        // Anti-duplikasi draft: jika payload identik sudah tersimpan beberapa menit terakhir,
        // kembalikan ke draft yang sama agar klik berulang/retry tidak membuat data tripel.
        if ($statusMemo === Memo::STATUS_DRAFT) {
            // Untuk draft: hindari sanitasi yang merubah struktur/penomoran teks.
            // Bandingkan berdasarkan isi mentah yang sudah di-trim untuk mencegah duplikat
            // akibat klik ganda, tanpa mengubah format yang diketik pengguna.
            $rawIsiMemo = $validated['isi_memo'] ?? '';
            $isiMemoForCompare = trim((string) $rawIsiMemo);
            $tanggalMemo = Memo::normalizeMemoDate($validated['tanggal_memo']);
            $recentDraftThreshold = Memo::timestampForMemoDate($tanggalMemo, now()->subMinutes(5));

            $draftBaruSaja = Memo::query()
                ->where('pembuat_id', (int) $user->id_karyawan)
                ->where('status_memo', Memo::STATUS_DRAFT)
                ->where('perihal', (string) $validated['perihal'])
                ->where('kodenaskah_id', (int) $validated['kodenaskah_id'])
                ->where('kodearsip_id', (int) $validated['kodearsip_id'])
                ->where('sifat_memo', (string) $validated['sifat_memo'])
                ->where('tanggal_memo', $tanggalMemo)
                ->where('pemeriksa_id', (int) ($pemeriksaKaryawanIds[0] ?? 0))
                ->where('penandatangan_id', $penandatanganId)
                ->where('isi_memo', $isiMemoForCompare)
                ->where('created_at', '>=', $recentDraftThreshold)
                ->latest('id_memo')
                ->get()
                ->first(function (Memo $draftMemo) use ($pemeriksaIds): bool {
                    return app(MemoPemeriksaChainService::class)->collectOrderedPemeriksaAssignmentIds($draftMemo) === $pemeriksaIds;
                });

            if ($draftBaruSaja) {
                return redirect()
                    ->route('memorandum.status', ['id' => $draftBaruSaja->id_memo])
                    ->with('success', 'Draft memorandum sudah tersimpan sebelumnya.');
            }
        }

        $memo = null;

        try {
            DB::transaction(function () use ($validated, $request, $statusMemo, &$memo, $tanggalOtomatis, $user, $pemeriksaIds, $pemeriksaKaryawanIds, $penandatanganAssignmentId, $penandatanganId, $isBackdate) {
                $memoDate = Memo::normalizeMemoDate($validated['tanggal_memo']);
                $memoTimestamp = Memo::timestampForMemoDate($memoDate);

                $selectedKepadaRaw = collect($validated['tujuan_memo_assignment_ids'] ?? [])
                    ->map(static fn ($val) => (string) $val);

                $hasAllEmployeeShs = $selectedKepadaRaw->contains('ALL_EMPLOYEE_SHS');

                $kepadaCustomFinal = $hasAllEmployeeShs
                    ? 'Seluruh Pegawai PT Sang Hyang Seri'
                    : ($validated['tujuan_memo_custom'] ?? null);

                $memo = Memo::create([
                    'pembuat_id' => Auth::user()->id_karyawan,
                    'perihal' => $validated['perihal'],
                    'lampiran' => $validated['lampiran'] ?? null,
                    'kodenaskah_id' => $validated['kodenaskah_id'],
                    'kodearsip_id' => $validated['kodearsip_id'],
                    'sifat_memo' => $validated['sifat_memo'],
                    'isi_memo' => MemoHtmlSanitizer::clean($validated['isi_memo'] ?? ''),
                    'nomor_memo' => null,
                    'nomor_urut' => null,
                    'tanggal_memo' => $memoDate,
                    'is_backdate' => $isBackdate,
                    'status_memo' => $statusMemo,
                    'kepada_custom' => $kepadaCustomFinal,
                    'pemeriksa_id' => (int) ($pemeriksaKaryawanIds[0] ?? 0),
                    'penandatangan_id' => $penandatanganId,
                    'created_at' => $memoTimestamp,
                    'updated_at' => $memoTimestamp,
                ]);

                $kepadaAssignmentIds = $selectedKepadaRaw
                    ->reject(fn ($id) => $id === 'ALL_EMPLOYEE_SHS')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values();

                $kepadaAssignments = $this->activeAssignmentsInInputOrder($kepadaAssignmentIds->all(), 'tujuan_memo_assignment_ids');

                $urutan = 1;
                foreach ($kepadaAssignments as $assignment) {
                    $memo->penerima()->create([
                        'karyawan_id' => (int) $assignment->karyawan_id,
                        'assignment_id' => (int) $assignment->id,
                        'tipe' => 'kepada',
                        'urutan' => $urutan++,
                    ]);
                }

                // Tembusan hanya salinan informasi; jangan duplikat dengan penerima utama.
                $tembusanAssignmentIds = collect($validated['tembusan_assignment_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->reject(fn ($id) => $kepadaAssignmentIds->contains($id))
                    ->values();

                $tembusanAssignments = $this->activeAssignmentsInInputOrder($tembusanAssignmentIds->all(), 'tembusan_assignment_ids');
                $savedKaryawanIds = [];
                foreach ($tembusanAssignments as $assignment) {
                    $karyawanId = (int) $assignment->karyawan_id;
                    if ($karyawanId <= 0 || in_array($karyawanId, $savedKaryawanIds, true)) {
                        continue;
                    }
                    $memo->tembusanMemo()->create([
                        'id_karyawan' => $karyawanId,
                        'assignment_id' => (int) $assignment->id,
                    ]);
                    $savedKaryawanIds[] = $karyawanId;
                }

                if ($request->hasFile('lampiran_file')) {
                    $targetDir = StoragePathService::targetMemorandumAttachmentDirectory($memo->id_memo);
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

                        // Simpan dengan nama file acak (UUID) untuk mencegah tabrakan file
                        $randomFilename = Str::uuid()->toString().'.'.$ext;

                        // File baru disimpan di disk privat 'local'
                        $storedPath = $file->storeAs(
                            $targetDir,
                            $randomFilename,
                            'local'
                        );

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

                        $memo->lampiran()->create([
                            'nama_file' => $file->getClientOriginalName(),
                            'path_file' => $storedPath,
                            'tipe_file' => (string) $file->getClientOriginalExtension(),
                            'ukuran_file' => (int) $file->getSize(),
                            'uploaded_by' => Auth::user()->id_karyawan,
                        ]);
                    }
                }

                app(MemoPemeriksaChainService::class)->syncChainFromAssignments(
                    $memo,
                    $pemeriksaIds,
                    $statusMemo === Memo::STATUS_MENUNGGU_PERSETUJUAN
                );

                app(MemorandumEnterpriseProducer::class)->syncDraftFoundation(
                    $memo,
                    $user,
                    $pemeriksaIds,
                    $penandatanganAssignmentId,
                    $kepadaAssignmentIds->all(),
                    filled($kepadaCustomFinal) ? [(string) $kepadaCustomFinal] : [],
                    $tembusanAssignmentIds->all()
                );

                Log::info('AUDIT_KUOTA_MEMO', [
                    'tanggal_otomatis' => $tanggalOtomatis,
                    'id_karyawan' => $user->id_karyawan ?? null,
                    'jabatan_id_karyawan' => $user->jabatan_id ?? null,
                ]);

                if ($tanggalOtomatis === 'tidak') {
                    $kuota = KuotaMemorandum::query()
                        ->where('jabatan_id', $user->jabatan_id)
                        ->lockForUpdate()
                        ->first();

                    Log::info('AUDIT_KUOTA_MEMO_FOUND', [
                        'kuota_found' => $kuota ? true : false,
                        'kuota_id' => $kuota->id ?? null,
                        'jabatan_id_kuota' => $kuota->jabatan_id ?? null,
                        'kuota' => $kuota->kuota ?? null,
                    ]);

                    if (! $kuota || (int) $kuota->kuota <= 0) {
                        throw new \RuntimeException('Anda tidak memiliki kuota untuk menggunakan tanggal manual.');
                    }

                    $kuotaSebelum = (int) $kuota->kuota;

                    $kuota->decrement('kuota');

                    $kuotaSesudah = (int) $kuota->fresh()->kuota;

                    if ($tanggalOtomatis === 'tidak' && $kuotaSebelum > $kuotaSesudah) {
                        HistoryKuotaBackdate::create([
                            'modul' => 'memorandum',
                            'aksi' => 'pakai',
                            'jabatan_id' => $user->jabatan_id,
                            'kuota_sebelum' => $kuotaSebelum,
                            'jumlah_perubahan' => -1,
                            'kuota_sesudah' => $kuotaSesudah,
                            'pelaku_id' => $user->id_karyawan,
                            'nomor_dokumen' => $memo->nomor_memo ?? $memo->nomor_memorandum ?? null,
                            'perihal' => $memo->perihal ?? null,
                            'penandatangan_id' => $memo->penandatangan_id ?? null,
                            'penandatangan_nama' => null,
                            'keterangan' => 'Pemakaian kuota backdate memorandum',
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($statusMemo === Memo::STATUS_DRAFT) {
                return redirect()
                    ->route('rekam.memorandum.create')
                    ->withInput()
                    ->with('error', 'Draft memorandum gagal disimpan: '.$e->getMessage());
            }

            throw $e;
        }

        if (! $memo instanceof Memo) {
            abort(500, 'Gagal menyimpan memorandum.');
        }

        if ($statusMemo === Memo::STATUS_MENUNGGU_PERSETUJUAN) {
            $this->dispatchMemorandumNotificationRefresh($memo);

            return redirect()
                ->route('memorandum.status', ['id' => $memo->id_memo])
                ->with('success', 'Memorandum berhasil dikirim.');
        }

        rescue(
            static fn () => event(new MemorandumNotificationUpdated((int) $memo->pembuat_id)),
            report: false
        );

        return redirect()
            ->route('memorandum.status', ['id' => $memo->id_memo])
            ->with('success', 'Memorandum berhasil disimpan sebagai draft.');
    }

    private function dispatchMemorandumNotificationRefresh(Memo $memo): void
    {
        foreach ($this->memoNotificationAudienceIds($memo) as $targetUserId) {
            rescue(static fn () => event(new MemorandumNotificationUpdated($targetUserId)), report: false);
        }
    }

    /**
     * @return list<int>
     */
    private function memoNotificationAudienceIds(Memo $memo): array
    {
        $approvals = $memo->relationLoaded('pemeriksaApprovals')
            ? $memo->pemeriksaApprovals
            : $memo->pemeriksaApprovals()->get();

        $pemeriksaIds = $approvals
            ->pluck('karyawan_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($pemeriksaIds === [] && filled($memo->pemeriksa_id)) {
            $pemeriksaIds = [(int) $memo->pemeriksa_id];
        }

        return collect([
            (int) $memo->pembuat_id,
            ...$pemeriksaIds,
            (int) $memo->penandatangan_id,
        ])
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function isEligibleMemoAssignment(JabatanAssignment $assignment): bool
    {
        $karyawan = $assignment->karyawan;
        $jabatan = $assignment->jabatan;
        $assignmentType = $assignment->assignmentType;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        return (string) $assignment->status === JabatanAssignment::STATUS_AKTIF
            && $karyawan instanceof Karyawan
            && (int) ($karyawan->status_id ?? 0) === 1
            && ! $karyawan->isSuperAdmin()
            && $jabatan !== null
            && (int) ($jabatan->status_id ?? 0) === 1
            && $namaJabatan !== ''
            && $namaJabatan !== '-'
            && ! in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)
            && $assignmentType !== null
            && (int) ($assignmentType->id_assignment_type ?? 0) > 0
            && filled($assignmentType->code);
    }

    private function isEligibleMemoPenandatanganAssignment(JabatanAssignment $assignment): bool
    {
        if (! $this->isEligibleMemoAssignment($assignment)) {
            return false;
        }

        return $assignment->jabatan?->kodeJabatan?->contains(
            static fn ($kode): bool => (int) ($kode->status_id ?? 0) === 1 && filled($kode->kode_jabatan)
        ) === true;
    }

    private function resolveMemoPenandatanganKodeJabatan(int $penandatanganAssignmentId): ?string
    {
        if ($penandatanganAssignmentId <= 0) {
            return null;
        }

        $penandatangan = JabatanAssignment::with(['jabatan.kodeJabatan', 'karyawan'])
            ->whereKey($penandatanganAssignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $penandatangan instanceof JabatanAssignment || ! $this->isEligibleMemoPenandatanganAssignment($penandatangan)) {
            return null;
        }

        $kodeJabatan = $penandatangan->jabatan?->kodeJabatan
            ?->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        $kode = trim((string) ($kodeJabatan->kode_jabatan ?? ''));

        return $kode !== '' ? $kode : null;
    }

    /**
     * @param  array<int, int|string>  $assignmentIds
     */
    private function activeAssignmentsInInputOrder(array $assignmentIds, string $errorKey = 'pemeriksa_assignment_ids')
    {
        $ids = collect($assignmentIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $assignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
            ->whereIn('id', $ids->all())
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        if ($assignments->count() !== $ids->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $errorKey => 'Semua pilihan harus berupa assignment jabatan aktif yang valid.',
            ]);
        }

        return $ids->map(static fn (int $id) => $assignments->get($id))->values();
    }

    private function activeAssignmentById(int $assignmentId): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'penandatangan_assignment_id' => 'Assignment penandatangan aktif tidak ditemukan.',
            ]);
        }

        return $assignment;
    }

    /**
     * @return array{0:int,1:string,2:string}
     */
}
