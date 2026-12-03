<?php

namespace App\Http\Controllers\Rekam;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rekam\StoreSuratMasukRequest;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\LvJabatan;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaSuratMasuk;
use App\Models\SuratMasuk;
use App\Services\AssignmentSnapshotService;
use App\Services\GenerateNomorAgendaSuratMasuk;
use App\Services\Arsip\ArsipSipadiService;
use App\Services\StoragePathService;
use App\Support\SuratMasukOfficialDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RekamSuratMasukController extends Controller
{
    public function create()
    {
        $this->denyIfBod4Rekam();

        $user = Auth::user()->loadMissing('lvjabatan', 'currentAssignment');
        abort_unless($user instanceof Karyawan && $user->canAccessRekamSuratMasuk(), 403);

        $tujuanAssignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'karyawan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('jabatan', function ($query): void {
                $query->whereIn('lvjabatan_id', LvJabatan::query()
                    ->select('id_lvjabatan')
                    ->whereIn('kel_lvjabatan', ['BOD', 'BOD-1']));
            })
            ->whereHas('karyawan')
            ->get()
            ->sortBy(fn(JabatanAssignment $assignment): string => strtolower($this->assignmentDisplayLabel($assignment)))
            ->values();

        $tembusanOptions = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan', 'karyawan.level'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan')
            ->get()
            ->reject(function (JabatanAssignment $row): bool {
                return $row->karyawan?->isSuperAdmin() ?? false;
            })
            ->sortBy(fn(JabatanAssignment $assignment): string => strtolower($this->assignmentDisplayLabel($assignment)))
            ->values();

        $sekretarisStateByTujuan = $tujuanAssignments
            ->mapWithKeys(function (JabatanAssignment $tujuan): array {
                return [$tujuan->id => $this->resolveSekretarisState((int) ($tujuan->jabatan_id ?? 0))];
            })
            ->all();

        $tujuanMetadata = $tujuanAssignments
            ->mapWithKeys(fn(JabatanAssignment $row) => [
                $row->id => [
                    'kode_jabatan' => $row->jabatan?->kodeJabatan?->first()?->kode_jabatan,
                ],
            ])
            ->all();

        $adminPreview = trim((string) ($user->lvjabatan->nama_lvjabatan ?? '')) === 'Sekretaris'
            ? trim((string) ($user->lvjabatan->nama_lvjabatan ?? ''))
            : null;
        $activeAssignment = $this->currentActiveAssignment($user);
        $kuotaBackdateSuratMasuk = $activeAssignment instanceof JabatanAssignment
            ? (int) (KuotaSuratMasuk::query()
                ->where('jabatan_id', (int) $activeAssignment->jabatan_id)
                ->value('kuota') ?? 0)
            : 0;
        return view('rekam.suratmasuk.create', compact(
            'user',
            'tujuanAssignments',
            'tembusanOptions',
            'tujuanMetadata',
            'sekretarisStateByTujuan',
            'adminPreview',
            'kuotaBackdateSuratMasuk'
        ));
    }

    private function resolveSekretarisState(int $jabatanTujuanId): array
    {
        if ($jabatanTujuanId <= 0) {
            return [
                'options' => [],
                'message' => null,
            ];
        }

        $jabatanBawahanIds = DB::table('tb_hirarki')
            ->where('id_atas', $jabatanTujuanId)
            ->pluck('id_bawah')
            ->map(fn($value): int => (int) $value)
            ->filter(fn(int $value): bool => $value > 0)
            ->values()
            ->all();

        if ($jabatanBawahanIds === []) {
            return [
                'options' => [],
                'message' => 'Bawahan dari tujuan surat tidak ditemukan.',
            ];
        }

        $options = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan', 'karyawan.lvjabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('jabatan_id', $jabatanBawahanIds)
            ->get()
            ->filter(fn(JabatanAssignment $sekretaris): bool => trim((string) ($sekretaris->karyawan?->lvjabatan?->nama_lvjabatan ?? '')) === 'Sekretaris')
            ->sortBy(fn(JabatanAssignment $assignment): string => strtolower($this->assignmentDisplayLabel($assignment)))
            ->map(function (JabatanAssignment $sekretaris): array {
                return [
                    'assignment_id' => (int) $sekretaris->id,
                    'label' => $this->assignmentDisplayLabel($sekretaris, true),
                ];
            })
            ->values()
            ->all();

        return [
            'options' => $options,
            'message' => empty($options)
                ? 'Sekretaris untuk tujuan surat ini tidak ditemukan.'
                : null,
        ];
    }

    public function store(StoreSuratMasukRequest $request)
    {
        $this->denyIfBod4Rekam();

        $user = $request->user();
        abort_unless($user instanceof Karyawan && $user->loadMissing('lvjabatan')->canAccessRekamSuratMasuk(), 403);

        $validated = $request->validated();
        $tanggalOtomatis = $request->input('tanggal_otomatis', 'ya');
        $isBackdate = $tanggalOtomatis === 'tidak';

        if (! in_array($tanggalOtomatis, ['ya', 'tidak'], true)) {
            return back()
                ->withErrors([
                    'tanggal_otomatis' => 'Nilai tanggal_otomatis tidak valid.',
                ])
                ->withInput();
        }

        if ($isBackdate && ! Schema::hasColumn('tb_surat_masuk', 'is_backdate')) {
            throw ValidationException::withMessages([
                'tanggal_otomatis' => 'Kolom backdate Surat Masuk belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
        }

        $petugas = Auth::user()->loadMissing('jabatan', 'currentAssignment');
        $petugasAssignment = $this->activeAssignment((int) ($petugas->current_assignment_id ?? 0), 'petugas input');
        $tujuanAssignment = $this->activeAssignment((int) $validated['tujuan_id'], 'tujuan surat');
        $tujuanSurat = $this->karyawanFromAssignment($tujuanAssignment);
        $sekretarisAssignment = $this->activeAssignment((int) $validated['sekretaris_id'], 'sekretaris');
        $sekretarisKaryawan = $this->karyawanFromAssignment($sekretarisAssignment);
        $tembusanIds = collect($validated['tembusan_ids'] ?? [])
            ->map(fn($value): int => (int) $value)
            ->filter(fn(int $value): bool => $value > 0)
            ->unique()
            ->values();

        $tembusanAssignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan', 'karyawan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('id', $tembusanIds->all())
            ->get()
            ->keyBy('id');

        if ($tembusanAssignments->count() !== $tembusanIds->count()) {
            throw ValidationException::withMessages([
                'tembusan_ids' => 'Semua tembusan harus berupa Assignment aktif.',
            ]);
        }

        $tembusan = $tembusanIds
            ->map(fn(int $assignmentId): string => $this->assignmentDisplayLabel($tembusanAssignments->get($assignmentId)))
            ->implode("\n");

        $generatedNomorAgenda = null;
        $createdSuratMasukId = null;

        try {
            DB::transaction(function () use ($validated, $request, $petugas, $petugasAssignment, $tujuanAssignment, $tujuanSurat, $sekretarisAssignment, $sekretarisKaryawan, $tembusan, $tembusanIds, $tembusanAssignments, &$generatedNomorAgenda, &$createdSuratMasukId, $isBackdate, $user) {
                $persistedCreatedAt = $isBackdate
                    ? SuratMasukOfficialDate::resolveCreatedAtForPersistedDate($validated['tanggal_surat'])
                    : null;

                $suratPayload = [
                    'nomor_agenda' => null,
                    'nomor_surat' => $validated['nomor_surat'],
                    'tanggal_surat' => $validated['tanggal_surat'],
                    'tanggal_diterima' => $isBackdate
                        ? $persistedCreatedAt?->toDateString()
                        : now()->toDateString(),
                    'perihal' => $validated['perihal'],
                    'pengirim' => $validated['pengirim'],
                    'lampiran' => $validated['lampiran'] ?? null,
                    'sifat_surat' => $validated['sifat_surat'] ?? 'Umum',
                    'asal' => SuratMasuk::ASAL_REKAM_SURAT_MASUK,
                    'tujuan_id' => (int) $tujuanSurat->id_karyawan,
                    'tembusan' => $tembusan !== '' ? $tembusan : null,
                    'diinput_oleh' => (int) $petugas->id_karyawan,
                ];

                if (Schema::hasColumn('tb_surat_masuk', 'is_backdate')) {
                    $suratPayload['is_backdate'] = $isBackdate;
                }

                $surat = SuratMasuk::create($suratPayload);

                $snapshotService = app(AssignmentSnapshotService::class);
                $tujuanSnapshot = $snapshotService->createFromAssignment($tujuanAssignment, 'surat_masuk', (int) $surat->id_surat_masuk, 'surat_masuk', 'tujuan');
                $petugasSnapshot = $snapshotService->createFromAssignment($petugasAssignment, 'surat_masuk', (int) $surat->id_surat_masuk, 'surat_masuk', 'diinput');
                $tujuanPayload = $tujuanSnapshot->payload_json ?? [];
                $petugasPayload = $petugasSnapshot->payload_json ?? [];

                $surat->forceFill([
                    'tujuan_assignment_id' => (int) $tujuanAssignment->id,
                    'tujuan_assignment_snapshot_id' => (int) $tujuanSnapshot->id,
                    'tujuan_jabatan_id' => $tujuanPayload['jabatan_id_snapshot'] ?? null,
                    'tujuan_nama_snapshot' => $tujuanPayload['karyawan_nama_snapshot'] ?? null,
                    'tujuan_jabatan_snapshot' => $tujuanPayload['jabatan_nama_snapshot'] ?? null,
                    'tujuan_assignment_snapshot' => $tujuanPayload,
                    'tujuan_display_label' => $tujuanPayload['display_label'] ?? $this->assignmentDisplayLabel($tujuanAssignment),
                    'diinput_assignment_id' => (int) $petugasAssignment->id,
                    'diinput_nama_snapshot' => $petugasPayload['karyawan_nama_snapshot'] ?? null,
                    'diinput_jabatan_snapshot' => $petugasPayload['jabatan_nama_snapshot'] ?? null,
                    'diinput_assignment_snapshot' => $petugasPayload,
                ])->save();

                if ($persistedCreatedAt !== null) {
                    $surat->forceFill([
                        'created_at' => $persistedCreatedAt,
                        'updated_at' => $persistedCreatedAt,
                        'tanggal_diterima' => $persistedCreatedAt->toDateString(),
                    ])->saveQuietly();
                }

                if ($isBackdate) {
                    $kuota = KuotaSuratMasuk::query()
                        ->where('jabatan_id', (int) $petugasAssignment->jabatan_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $kuota || (int) $kuota->kuota <= 0) {
                        throw ValidationException::withMessages([
                            'tanggal_otomatis' => 'Kuota backdate Surat Masuk tidak tersedia atau sudah habis.',
                        ]);
                    }

                    $kuotaSebelum = (int) $kuota->kuota;

                    $kuota->decrement('kuota');

                    $kuotaSesudah = (int) $kuota->fresh()->kuota;

                    if ($kuotaSebelum > $kuotaSesudah) {
                        HistoryKuotaBackdate::create([
                            'modul' => 'surat_masuk',
                            'aksi' => 'pakai',
                            'jabatan_id' => (int) $petugasAssignment->jabatan_id,
                            'kuota_sebelum' => $kuotaSebelum,
                            'jumlah_perubahan' => -1,
                            'kuota_sesudah' => $kuotaSesudah,
                            'pelaku_id' => $petugas->id_karyawan,
                            'nomor_dokumen' => $surat->nomor_agenda ?? $surat->nomor_surat ?? null,
                            'perihal' => $surat->perihal ?? null,
                            'penandatangan_id' => null,
                            'penandatangan_nama' => null,
                            'keterangan' => 'Pemakaian kuota backdate surat masuk',
                        ]);
                    }
                }

                $sekretarisSnapshot = $snapshotService->createFromAssignment($sekretarisAssignment, 'surat_masuk', (int) $surat->id_surat_masuk, 'surat_masuk', 'sekretaris');
                $sekretarisPayload = $sekretarisSnapshot->payload_json ?? [];

                $ccPayload = [
                    'karyawan_id' => (int) $sekretarisKaryawan->id_karyawan,
                    'dilihat_at' => null,
                ];

                if (Schema::hasColumn('tb_surat_masuk_cc', 'assignment_id')) {
                    $ccPayload['assignment_id'] = (int) $sekretarisAssignment->id;
                }

                if (Schema::hasColumn('tb_surat_masuk_cc', 'jabatan_id')) {
                    $ccPayload['jabatan_id'] = $sekretarisPayload['jabatan_id_snapshot'] ?? null;
                }

                if (Schema::hasColumn('tb_surat_masuk_cc', 'nama_snapshot')) {
                    $ccPayload['nama_snapshot'] = $sekretarisPayload['karyawan_nama_snapshot'] ?? null;
                }

                if (Schema::hasColumn('tb_surat_masuk_cc', 'jabatan_snapshot')) {
                    $ccPayload['jabatan_snapshot'] = $sekretarisPayload['jabatan_nama_snapshot'] ?? null;
                }

                if (Schema::hasColumn('tb_surat_masuk_cc', 'assignment_snapshot')) {
                    $ccPayload['assignment_snapshot'] = $sekretarisPayload;
                }

                $surat->ccSuratMasuk()->create($ccPayload);

                $generatedNomorAgenda = GenerateNomorAgendaSuratMasuk::generate($tujuanSurat, $surat->created_at);
                if ($persistedCreatedAt !== null) {
                    SuratMasuk::withoutTimestamps(function () use ($surat, $generatedNomorAgenda, $persistedCreatedAt): void {
                        $surat->forceFill([
                            'nomor_agenda' => $generatedNomorAgenda,
                            'created_at' => $persistedCreatedAt,
                            'updated_at' => $persistedCreatedAt,
                        ])->saveQuietly();
                    });
                } else {
                    $surat->forceFill(['nomor_agenda' => $generatedNomorAgenda])->save();
                }
                $createdSuratMasukId = (int) $surat->id_surat_masuk;

                $this->createDocumentInbox(
                    $surat,
                    (int) $tujuanAssignment->id,
                    (int) $tujuanSnapshot->id,
                    $tujuanPayload,
                    (string) ($tujuanPayload['display_label'] ?? $this->assignmentDisplayLabel($tujuanAssignment)),
                    DocumentInbox::TYPE_SURAT_MASUK,
                    DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT,
                    true,
                    true
                );

                if ($tembusanAssignments->isNotEmpty()) {
                    $surat->tembusanSuratMasuk()->createMany(
                        $tembusanIds
                            ->map(function (int $assignmentId) use ($tembusanAssignments, $snapshotService, $surat): array {
                                $assignment = $tembusanAssignments->get($assignmentId);
                                $karyawan = $this->karyawanFromAssignment($assignment);
                                $snapshot = $snapshotService->createFromAssignment($assignment, 'surat_masuk', (int) $surat->id_surat_masuk, 'surat_masuk', 'tembusan');
                                $payload = $snapshot->payload_json ?? [];

                                $this->createDocumentInbox(
                                    $surat,
                                    (int) $assignment->id,
                                    (int) $snapshot->id,
                                    $payload,
                                    (string) ($payload['display_label'] ?? $this->assignmentDisplayLabel($assignment)),
                                    DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
                                    DocumentInbox::ROLE_SURAT_MASUK_CC,
                                    true,
                                    true,
                                    DocumentInbox::COPY_BEHAVIOR_ARCHIVE_COPY
                                );

                                return [
                                    'id_karyawan' => (int) $karyawan->id_karyawan,
                                    'assignment_id' => (int) $assignment->id,
                                    'assignment_snapshot_id' => (int) $snapshot->id,
                                    'jabatan_id' => $payload['jabatan_id_snapshot'] ?? null,
                                    'nama_snapshot' => $payload['karyawan_nama_snapshot'] ?? null,
                                    'jabatan_snapshot' => $payload['jabatan_nama_snapshot'] ?? null,
                                    'assignment_snapshot' => $payload,
                                    'display_label' => $payload['display_label'] ?? $this->assignmentDisplayLabel($assignment),
                                    'asal' => SuratMasuk::ASAL_REKAM_SURAT_MASUK,
                                ];
                            })
                            ->all()
                    );
                }

                if ($request->hasFile('lampiran_file')) {
                    $lampiranSequence = 0;

                    foreach ($request->file('lampiran_file') as $file) {
                        if (! $file || ! $file->isValid()) {
                            continue;
                        }

                        $lampiranSequence++;
                        $storedPath = $file->storeAs(
                            StoragePathService::targetExternalSuratMasukAttachmentDirectory($surat),
                            StoragePathService::targetExternalSuratMasukAttachmentFilename(
                                $surat,
                                (string) $file->getClientOriginalExtension(),
                                $lampiranSequence
                            ),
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

                        $surat->lampiranFile()->create([
                            'nama_file' => $file->getClientOriginalName(),
                            'path_file' => $storedPath,
                            'tipe_file' => (string) $file->getClientOriginalExtension(),
                            'ukuran_file' => (int) $file->getSize(),
                            'uploaded_by' => $petugas->id_karyawan,
                        ]);
                    }
                }
            });
        } catch (ValidationException $exception) {
            return back()
                ->withErrors($exception->errors())
                ->withInput();
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'nomor_agenda' => $exception->getMessage(),
            ]);
        }

        if ($createdSuratMasukId) {
            try {
                app(ArsipSipadiService::class)->archiveSuratMasuk($createdSuratMasukId, (int) $petugas->id_karyawan);
            } catch (\Throwable $exception) {
                Log::error('Auto archive Surat Masuk failed', [
                    'surat_masuk_id' => $createdSuratMasukId,
                    'error_message' => $exception->getMessage(),
                    'trace' => $exception->getTraceAsString(),
                ]);
            }
        }

        return redirect()->route('rekam.suratmasuk.create')
            ->with('success', 'Surat Masuk berhasil direkam dengan Nomor Agenda ' . $generatedNomorAgenda . '.');
    }

    private function activeAssignment(int $assignmentId, string $context): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw ValidationException::withMessages([
                'assignment_id' => "Assignment aktif untuk {$context} tidak ditemukan.",
            ]);
        }

        $this->karyawanFromAssignment($assignment);

        return $assignment;
    }

    private function currentActiveAssignment(Karyawan $karyawan): ?JabatanAssignment
    {
        $assignment = $karyawan->relationLoaded('currentAssignment')
            ? $karyawan->currentAssignment
            : $karyawan->currentAssignment()
                ->with(['assignmentType', 'jabatan.kodeJabatan', 'karyawan'])
                ->first();

        if (! $assignment instanceof JabatanAssignment) {
            return null;
        }

        return (string) $assignment->status === JabatanAssignment::STATUS_AKTIF
            ? $assignment
            : null;
    }

    private function karyawanFromAssignment(?JabatanAssignment $assignment): Karyawan
    {
        if (! $assignment instanceof JabatanAssignment || ! $assignment->karyawan instanceof Karyawan) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Assignment aktif wajib memiliki karyawan pemegang jabatan.',
            ]);
        }

        return $assignment->karyawan;
    }

    private function assignmentDisplayLabel(?JabatanAssignment $assignment, bool $includeEmployeeName = false): string
    {
        if (! $assignment instanceof JabatanAssignment) {
            return '-';
        }

        $jabatanLabel = trim((string) ($assignment->jabatan?->nama_jabatan ?? '-'));
        $typeCode = strtoupper(trim((string) ($assignment->assignmentType?->code ?? '')));
        $typeLabel = trim((string) ($assignment->assignmentType?->display_name ?? ''));

        if ($typeCode !== '' && $typeCode !== 'DEFINITIF' && $typeLabel !== '') {
            $jabatanLabel = trim($typeLabel . ' ' . $jabatanLabel);
        }

        if (! $includeEmployeeName) {
            return $jabatanLabel;
        }

        $nama = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));

        return trim($jabatanLabel . ($nama !== '' ? ' - ' . $nama : ''));
    }

    /**
     * @param  array<string, mixed>  $snapshotPayload
     */
    private function createDocumentInbox(
        SuratMasuk $surat,
        int $assignmentId,
        int $snapshotId,
        array $snapshotPayload,
        string $displayLabel,
        string $inboxType,
        string $inboxRole,
        bool $isActionable,
        bool $canDispose,
        ?string $copyBehavior = null
    ): void {
        DocumentInbox::query()->updateOrCreate([
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => (int) $surat->id_surat_masuk,
            'recipient_assignment_id' => $assignmentId,
        ], [
            'inbox_type' => $inboxType,
            'inbox_role' => $inboxRole,
            'origin_type' => $inboxType,
            'origin_id' => (int) $surat->id_surat_masuk,
            'origin_reference' => (string) ($surat->nomor_agenda ?: $surat->nomor_surat ?: $surat->id_surat_masuk),
            'recipient_assignment_id' => $assignmentId,
            'recipient_assignment_snapshot_id' => $snapshotId,
            'recipient_assignment_snapshot' => $snapshotPayload,
            'document_recipient_id' => null,
            'display_label' => $displayLabel,
            'is_actionable' => $isActionable,
            'can_dispose' => $canDispose,
            'copy_behavior' => $copyBehavior,
            'status' => DocumentInbox::STATUS_UNREAD,
            'received_at' => $surat->created_at ?? now(),
            'read_at' => null,
        ]);
    }
}
