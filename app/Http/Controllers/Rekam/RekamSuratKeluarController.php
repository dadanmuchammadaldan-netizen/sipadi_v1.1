<?php

namespace App\Http\Controllers\Rekam;

use App\Http\Controllers\Controller;
use App\Models\FileSurat;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use App\Models\KuotaBackdate\KuotaSuratKeluar;
use App\Models\SuratKeluar;
use App\Models\SuratKeluarPemeriksa;
use App\Models\TembusanSuratKeluar;
use App\Services\AssignmentSnapshotService;
use App\Services\GenerateNomorSurat;
use App\Services\MemoHtmlSanitizer;
use App\Services\StoragePathService;
use App\Services\SuratKeluar\SuratKeluarEnterpriseProducer;
use App\Services\SuratKeluarLampiranConverter;
use App\Support\SuratKeluarLampiranUpload;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RekamSuratKeluarController extends Controller
{
    private const INTERNAL_ALL_EMPLOYEE_SHS = 'ALL_EMPLOYEE_SHS';

    private const INTERNAL_ALL_EMPLOYEE_SHS_LABEL = 'Seluruh Pegawai PT Sang Hyang Seri';

    public function __construct(
        private SuratKeluarLampiranConverter $lampiranConverter,
        private SuratKeluarEnterpriseProducer $enterpriseProducer
    ) {}

    public function create()
    {
        $this->denyIfBod4Rekam();

        $user = Auth::user();
        $activeAssignment = $user instanceof Karyawan
            ? $this->currentActiveAssignment($user)
            : null;
        $kuotaSuratKeluar = $activeAssignment instanceof JabatanAssignment
            ? (int) (KuotaSuratKeluar::query()
                ->where('jabatan_id', (int) $activeAssignment->jabatan_id)
                ->value('kuota') ?? 0)
            : 0;
        $kodeNaskah = KodeNaskah::forRekamModule('surat_keluar')
            ->orderBy('kode_naskah')
            ->get();
        $kodeArsip = KodeArsip::where('status_id', 1)->orderBy('kode_arsip')->get();
        $karyawan = $this->suratKeluarInternalCandidates();
        $penandatanganKaryawanList = $this->suratKeluarActiveAssignmentCandidates()
            ->filter(fn (JabatanAssignment $row): bool => $this->isEligiblePenandatanganAssignment($row))
            ->sortBy(fn (JabatanAssignment $row): array => $this->suratKeluarAssignmentSortKey($row))
            ->values();
        $tembusanKaryawanList = $this->suratKeluarTembusanCandidates();

        return view('rekam.suratkeluar.create', compact(
            'user',
            'kuotaSuratKeluar',
            'kodeNaskah',
            'kodeArsip',
            'karyawan',
            'penandatanganKaryawanList',
            'tembusanKaryawanList'
        ));
    }

    public function store(Request $request)
    {
        $this->denyIfBod4Rekam();

        $startedAt = microtime(true);
        $validateCompletedAt = $startedAt;
        $sanitizeCompletedAt = $startedAt;
        $dbSaveMs = 0.0;
        $relationSyncMs = 0.0;
        $attachmentMs = 0.0;
        $redirectPrepareMs = 0.0;

        $karyawan = Auth::user()->loadMissing('currentAssignment');

        $request->merge([
            'tanggal_surat' => $request->input('tanggal_surat') ?: now()->toDateString(),
        ]);

        $validated = $request->validate([
            'perihal' => 'required|string|max:255',
            'lampiran' => 'nullable|string|max:100',
            'tanggal_surat' => 'required|date',
            'kodenaskah_id' => 'required|integer|exists:tb_kodenaskah,id_kodenaskah',
            'kodearsip_id' => 'required|integer',
            'sifat_surat' => 'required|string',
            'kepada_custom' => 'nullable|string|max:500',
            'lokasi' => 'nullable|string|max:255',
            'format_surat' => 'nullable|string',
            'alamat_tujuan' => 'nullable|string|max:500',
            'nama_tempat_tujuan' => 'nullable|string|max:255',
            'kota_tujuan' => 'nullable|string|max:255',
            'kepada' => 'nullable|array',
            'kepada.*' => [function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = trim((string) $value);

                if ($normalized === self::INTERNAL_ALL_EMPLOYEE_SHS) {
                    return;
                }

                if (str_starts_with($normalized, 'custom:')) {
                    $customText = trim(substr($normalized, 7));
                    if ($customText === '') {
                        $fail('Nama tujuan custom tidak boleh kosong.');
                    } elseif (mb_strlen($customText) > 500) {
                        $fail('Nama tujuan custom maksimal 500 karakter.');
                    }

                    return;
                }

                if (! ctype_digit($normalized)) {
                    if (mb_strlen($normalized) > 500) {
                        $fail('Nama tujuan custom maksimal 500 karakter.');
                    }

                    return;
                }

                if (! $this->assignmentOptionExists((int) $normalized)) {
                    $fail('Kepada yang dipilih tidak valid.');
                }
            }],
            'tembusan_ids' => 'nullable|array',
            'tembusan_ids.*' => [function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = trim((string) $value);

                if (str_starts_with($normalized, 'custom:')) {
                    $customText = trim(substr($normalized, 7));
                    if ($customText === '') {
                        $fail('Nama tembusan custom tidak boleh kosong.');
                    } elseif (mb_strlen($customText) > 500) {
                        $fail('Nama tembusan custom maksimal 500 karakter.');
                    }

                    return;
                }

                if (! ctype_digit($normalized)) {
                    if (mb_strlen($normalized) > 500) {
                        $fail('Nama tembusan custom maksimal 500 karakter.');
                    }

                    return;
                }

                if (! $this->assignmentOptionExists((int) $normalized)) {
                    $fail('Tembusan yang dipilih tidak valid.');
                }
            }],
            'tembusan_eksternal' => 'nullable|string',
            'tembusan_internal_custom' => 'nullable|string|max:500',
            'kode_jabatan_penandatangan' => 'nullable|string|max:100',
            'penandatangan_lain_id' => 'nullable|integer',
            'isi_surat' => 'required|string',
            'pemeriksa_ids' => 'nullable|array|min:1',
            'pemeriksa_ids.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_ids_ordered' => 'nullable|array',
            'pemeriksa_ids_ordered.*' => ['integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Urutan pemeriksa yang dipilih tidak valid.');
                }
            }],
            'pemeriksa_id' => 'nullable|integer',
            'penandatangan_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->assignmentOptionExists((int) $value)) {
                    $fail('Penandatangan yang dipilih tidak valid.');
                }
            }],
            ...SuratKeluarLampiranUpload::multipleFileRules('lampiran_file'),
            'surat_final_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], SuratKeluarLampiranUpload::messages('lampiran_file'));

        SuratKeluarLampiranUpload::assertTotalSizeWithinLimit(
            $request->file('lampiran_file', []),
            'lampiran_file'
        );

        $selectedPemeriksaIds = $this->resolveSelectedPemeriksaIds(
            $validated['pemeriksa_ids_ordered'] ?? [],
            $validated['pemeriksa_ids'] ?? [],
            $validated['pemeriksa_id'] ?? null
        );
        $selectedPemeriksaAssignmentIds = $selectedPemeriksaIds;
        $selectedPemeriksaAssignments = $this->activeAssignmentsInInputOrder($selectedPemeriksaAssignmentIds->all());
        $selectedPemeriksaKaryawanIds = $selectedPemeriksaAssignments
            ->pluck('karyawan_id')
            ->map(static fn ($id): int => (int) $id)
            ->values();

        $selectedKepada = collect($validated['kepada'] ?? [])
            ->map(static fn ($value): string => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        $hasAllEmployeeShs = $selectedKepada->contains(self::INTERNAL_ALL_EMPLOYEE_SHS);

        $tujuanInternalAssignmentIds = $selectedKepada
            ->reject(static fn (string $value): bool => $value === self::INTERNAL_ALL_EMPLOYEE_SHS)
            ->filter(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $customFromKepada = $selectedKepada
            ->reject(static fn (string $value): bool => $value === self::INTERNAL_ALL_EMPLOYEE_SHS || (ctype_digit($value) && ! str_starts_with($value, 'custom:')))
            ->map(static function (string $value): string {
                return str_starts_with($value, 'custom:') ? trim(substr($value, 7)) : trim($value);
            })
            ->filter()
            ->values()
            ->all();

        $tujuanInternalAssignments = $this->activeAssignmentsInInputOrder($tujuanInternalAssignmentIds->all());
        $tujuanInternalKaryawan = $this->karyawansFromAssignments($tujuanInternalAssignments);

        $tujuanCustomItems = $this->uniqueTextItems(array_merge(
            $this->splitTextareaLines($validated['kepada_custom'] ?? null),
            $customFromKepada
        ));

        $selectedTembusan = collect($validated['tembusan_ids'] ?? [])
            ->map(static fn ($value): string => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        $tembusanAssignmentIdsForSync = $selectedTembusan
            ->filter(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $customFromTembusan = $selectedTembusan
            ->reject(static fn (string $value): bool => ctype_digit($value) && ! str_starts_with($value, 'custom:'))
            ->map(static function (string $value): string {
                return str_starts_with($value, 'custom:') ? trim(substr($value, 7)) : trim($value);
            })
            ->filter()
            ->values()
            ->all();

        $tembusanInternalCustomItems = $this->uniqueTextItems(array_merge(
            $this->splitTextareaLines($validated['tembusan_internal_custom'] ?? null),
            $customFromTembusan
        ));

        $formatSurat = $this->normalizeFormatSurat($validated['format_surat'] ?? null) ?? 'internal';

        if ($tujuanInternalAssignmentIds->isEmpty() && ! $hasAllEmployeeShs && empty($tujuanCustomItems)) {
            throw ValidationException::withMessages([
                'kepada' => 'Kepada wajib diisi.',
            ]);
        }

        $tujuanInternalKaryawanForSync = $tujuanInternalKaryawan;
        $tujuanCustomJenis = $formatSurat === 'external' ? 'external' : 'internal';
        $tujuanCustomItemsForSync = $tujuanCustomItems;
        $tembusanAssignments = $this->activeAssignmentsInInputOrder($tembusanAssignmentIdsForSync->all());

        $tujuanInternalLabels = $this->uniqueTextItems(array_merge(
            $hasAllEmployeeShs ? [self::INTERNAL_ALL_EMPLOYEE_SHS_LABEL] : [],
            $tujuanInternalKaryawanForSync->pluck('nama_karyawan')->all(),
            $tujuanCustomItems
        ));

        $tujuanSurat = $formatSurat === 'external'
            ? $this->buildJoinedValue($tujuanInternalLabels)
            : $this->buildMultilineValue($tujuanInternalLabels);

        if ($selectedPemeriksaAssignmentIds->isEmpty()) {
            return back()
                ->withErrors(['pemeriksa_ids' => 'Pilih minimal satu pemeriksa.'])
                ->withInput();
        }

        $statusSurat = $request->input('tombolsubmit') === 'kirim'
            ? SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            : SuratKeluar::STATUS_DRAFT;
        $tanggalOtomatis = $request->input('tanggal_otomatis', 'ya');
        $isBackdate = $tanggalOtomatis === 'tidak';

        if ($isBackdate && ! Schema::hasColumn('tb_surat_keluar', 'is_backdate')) {
            throw ValidationException::withMessages([
                'tanggal_surat' => 'Kolom backdate Surat Keluar belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
        }

        $backdateQuotaJabatanId = $isBackdate
            ? $this->backdateQuotaJabatanId($karyawan)
            : null;

        if ($statusSurat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN && empty($validated['isi_surat'])) {
            return back()->withErrors(['isi_surat' => 'Isi Surat wajib diisi jika akan dikirim.'])
                ->withInput();
        }

        $validateCompletedAt = microtime(true);
        $sanitizedIsiSurat = MemoHtmlSanitizer::cleanSuratKeluar($validated['isi_surat'] ?? '');
        $sanitizeCompletedAt = microtime(true);

        $kodeJabatanPenandatangan = $this->resolveKodeJabatanPenandatangan(
            (int) $validated['penandatangan_id'],
            $validated['kode_jabatan_penandatangan'] ?? null
        );
        $penandatanganAssignment = $this->activeAssignment((int) $validated['penandatangan_id']);
        $penandatanganKaryawanId = (int) $penandatanganAssignment->karyawan_id;

        if (
            $statusSurat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            && ! GenerateNomorSurat::isValidKodeJabatan($kodeJabatanPenandatangan)
        ) {
            return back()
                ->with('warning', 'Surat belum dapat dikirim karena Kode Jabatan Penandatangan belum tersedia. Silakan pilih penandatangan yang memiliki kode jabatan atau lengkapi master kode jabatan terlebih dahulu.')
                ->withInput();
        }

        $kodeNaskah = KodeNaskah::forRekamModule('surat_keluar')
            ->orderBy('kode_naskah')
            ->firstOrFail();

        try {
            DB::transaction(function () use ($validated, $statusSurat, $kodeNaskah, $request, $selectedPemeriksaAssignmentIds, $selectedPemeriksaKaryawanIds, $tujuanSurat, $tujuanInternalAssignments, $tujuanInternalAssignmentIds, $tujuanCustomItemsForSync, $tujuanCustomJenis, $tembusanAssignmentIdsForSync, $tembusanAssignments, $formatSurat, $karyawan, $isBackdate, $backdateQuotaJabatanId, $kodeJabatanPenandatangan, $penandatanganKaryawanId, $tembusanInternalCustomItems, $sanitizedIsiSurat, &$dbSaveMs, &$relationSyncMs, &$attachmentMs) {
                $dbStartedAt = microtime(true);
                $payload = [
                    'perihal' => $validated['perihal'],
                    'lampiran' => $validated['lampiran'] ?? null,
                    'tanggal_surat' => $validated['tanggal_surat'],
                    'kodenaskah_id' => $validated['kodenaskah_id'] ?? $kodeNaskah->id_kodenaskah,
                    'kodearsip_id' => $validated['kodearsip_id'],
                    'sifat_surat' => $validated['sifat_surat'],
                    'tujuan_surat' => $tujuanSurat,
                    'lokasi' => $validated['lokasi'] ?? null,
                    'format_surat' => $formatSurat,
                    'alamat_tujuan' => $validated['alamat_tujuan'] ?? null,
                    'nama_tempat_tujuan' => $validated['nama_tempat_tujuan'] ?? null,
                    'kota_tujuan' => $validated['kota_tujuan'] ?? null,
                    'kode_jabatan_penandatangan' => $kodeJabatanPenandatangan,
                    'penandatangan_lain_id' => $validated['penandatangan_lain_id'] ?? null,
                    'isi_surat' => $sanitizedIsiSurat,
                    'status_surat' => $statusSurat,
                    'pembuat_id' => Auth::user()->id_karyawan,
                    'nomor_urut' => null,
                    'pemeriksa_id' => $selectedPemeriksaKaryawanIds->first(),
                    'penandatangan_id' => $penandatanganKaryawanId,
                ];

                if (Schema::hasColumn('tb_surat_keluar', 'is_backdate')) {
                    $payload['is_backdate'] = $isBackdate;
                }

                if (Schema::hasColumn('tb_surat_keluar', 'pemeriksa_ids')) {
                    $payload['pemeriksa_ids'] = $selectedPemeriksaKaryawanIds->all();
                }

                $surat = SuratKeluar::create($payload);

                if ($isBackdate) {
                    $backdatedCreatedAt = Carbon::parse($validated['tanggal_surat'])->setTime(
                        (int) now()->format('H'),
                        (int) now()->format('i'),
                        (int) now()->format('s')
                    );

                    $surat->forceFill([
                        'created_at' => $backdatedCreatedAt,
                        'updated_at' => $backdatedCreatedAt,
                    ])->saveQuietly();
                }

                $dbSaveMs += (microtime(true) - $dbStartedAt) * 1000;

                if ($isBackdate) {
                    $kuotaStartedAt = microtime(true);
                    $kuota = KuotaSuratKeluar::where('jabatan_id', $backdateQuotaJabatanId)
                        ->lockForUpdate()
                        ->first();

                    if (! $kuota || (int) $kuota->kuota <= 0) {
                        throw ValidationException::withMessages([
                            'tanggal_surat' => 'Kuota backdate tidak tersedia.',
                        ]);
                    }

                    $kuotaSebelum = (int) $kuota->kuota;

                    $kuota->decrement('kuota');

                    $kuotaSesudah = (int) $kuota->fresh()->kuota;

                    if ($kuotaSebelum > $kuotaSesudah) {
                        HistoryKuotaBackdate::create([
                            'modul' => 'surat_keluar',
                            'aksi' => 'pakai',
                            'jabatan_id' => $backdateQuotaJabatanId,
                            'kuota_sebelum' => $kuotaSebelum,
                            'jumlah_perubahan' => -1,
                            'kuota_sesudah' => $kuotaSesudah,
                            'pelaku_id' => $karyawan->id_karyawan,
                            'nomor_dokumen' => $surat->nomor_surat ?? null,
                            'perihal' => $surat->perihal ?? null,
                            'penandatangan_id' => $surat->penandatangan_id ?? null,
                            'penandatangan_nama' => null,
                            'keterangan' => 'Pemakaian kuota backdate surat keluar',
                        ]);
                    }

                    $dbSaveMs += (microtime(true) - $kuotaStartedAt) * 1000;
                }

                if ($request->hasFile('surat_final_file')) {
                    $attachmentStartedAt = microtime(true);
                    $file = $request->file('surat_final_file');
                    if ($file && $file->isValid()) {
                        $storedPath = $file->storeAs(
                            StoragePathService::targetSuratKeluarFinalDirectory($surat->id_surat_keluar),
                            $file->getClientOriginalName(),
                            'public'
                        );

                        FileSurat::create([
                            'surat_keluar_id' => $surat->id_surat_keluar,
                            'jenis_file' => 'final_upload',
                            'nama_file' => $file->getClientOriginalName(),
                            'path_file' => $storedPath,
                            'mime_type' => $file->getClientMimeType(),
                            'ukuran_file' => (int) $file->getSize(),
                            'created_by' => Auth::user()->id_karyawan,
                        ]);
                    }
                    $attachmentMs += (microtime(true) - $attachmentStartedAt) * 1000;
                }

                if ($request->hasFile('lampiran_file')) {
                    $attachmentStartedAt = microtime(true);
                    foreach ($request->file('lampiran_file') as $file) {
                        if (! $file || ! $file->isValid()) {
                            continue;
                        }

                        $originalName = $file->getClientOriginalName();
                        $fileSize = (int) $file->getSize();
                        $extension = (string) $file->getClientOriginalExtension();
                        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                        $safeBaseName = Str::slug($baseName, '-') ?: 'lampiran';
                        $safeExtension = strtolower($extension);
                        $storedFilename = $safeBaseName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6));

                        if ($safeExtension !== '') {
                            $storedFilename .= '.'.$safeExtension;
                        }

                        $storedPath = Storage::disk('public')->putFileAs(
                            StoragePathService::targetSuratKeluarLampiranDirectory(),
                            $file,
                            $storedFilename
                        );

                        if (! $storedPath) {
                            continue;
                        }

                        $lampiran = $surat->lampiranFile()->create([
                            'nama_file' => $originalName,
                            'path_file' => $storedPath,
                            'tipe_file' => $extension,
                            'ukuran_file' => $fileSize,
                            'uploaded_by' => Auth::user()->id_karyawan,
                        ]);

                        $this->lampiranConverter->tryConvertOfficeToPdf($lampiran);
                    }
                    $attachmentMs += (microtime(true) - $attachmentStartedAt) * 1000;
                }

                $relationSyncStartedAt = microtime(true);
                $this->syncPenerimaRows($surat, $tujuanInternalAssignments, $tujuanCustomItemsForSync, $tujuanCustomJenis);
                $this->syncTembusan(
                    $surat,
                    $tembusanAssignments
                );

                if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
                    $this->syncSuratKeluarPemeriksaRelations($surat, $selectedPemeriksaAssignmentIds->all());
                }

                $this->enterpriseProducer->syncDraftFoundation(
                    $surat,
                    Auth::user(),
                    $selectedPemeriksaAssignmentIds->all(),
                    (int) $validated['penandatangan_id'],
                    $tujuanInternalAssignmentIds->all(),
                    $tujuanCustomItemsForSync,
                    $tembusanAssignmentIdsForSync->all(),
                    array_merge(
                        $tembusanInternalCustomItems,
                        $this->splitLines($validated['tembusan_eksternal'] ?? null)
                    )
                );
                $relationSyncMs += (microtime(true) - $relationSyncStartedAt) * 1000;
            });
        } catch (\Throwable $exception) {
            report($exception);

            Log::info('surat_keluar.rekam_store_timing', [
                'status' => 'failed',
                'submit_action' => $request->input('tombolsubmit', 'draft'),
                'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
                'sanitize_ms' => round(($sanitizeCompletedAt - $validateCompletedAt) * 1000, 2),
                'db_save_ms' => round($dbSaveMs, 2),
                'relation_sync_ms' => round($relationSyncMs, 2),
                'attachment_ms' => round($attachmentMs, 2),
                'redirect_prepare_ms' => round($redirectPrepareMs, 2),
                'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ]);

            return back()->with('error', $this->rekamStoreErrorMessage($exception))
                ->withInput();
        }

        $msg = $statusSurat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            ? 'Surat Keluar berhasil dikirim.'
            : 'Surat Keluar berhasil disimpan sebagai draft.';

        $redirectStartedAt = microtime(true);
        $redirectRoute = $statusSurat === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            ? 'kotakproses.suratkeluar.status'
            : 'kotakproses.suratkeluar.draft';
        $response = redirect()->route($redirectRoute)->with('success', $msg);
        $redirectPrepareMs = (microtime(true) - $redirectStartedAt) * 1000;

        Log::info('surat_keluar.rekam_store_timing', [
            'status' => 'success',
            'submit_action' => $request->input('tombolsubmit', 'draft'),
            'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
            'validate_ms' => round(($validateCompletedAt - $startedAt) * 1000, 2),
            'sanitize_ms' => round(($sanitizeCompletedAt - $validateCompletedAt) * 1000, 2),
            'db_save_ms' => round($dbSaveMs, 2),
            'relation_sync_ms' => round($relationSyncMs, 2),
            'attachment_ms' => round($attachmentMs, 2),
            'redirect_prepare_ms' => round($redirectPrepareMs, 2),
            'total_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return $response;
    }

    private function normalizeFormatSurat(?string $format): ?string
    {
        if (! $format) {
            return null;
        }

        if ($format === 'Surat kepada External' || $format === 'Surat kepada Eksternal') {
            return 'external';
        }

        if ($format === 'Surat kepada Internal') {
            return 'internal';
        }

        if (in_array($format, ['internal', 'external'], true)) {
            return $format;
        }

        return null;
    }

    private function splitLines(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $items = preg_split('/[\r\n,;]+/', $value) ?: [];

        return array_values(array_filter(array_map('trim', $items), static function ($item) {
            return $item !== '';
        }));
    }

    private function splitTextareaLines(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $items = preg_split('/\r\n|\r|\n/', $value) ?: [];

        return $this->uniqueTextItems($items);
    }

    private function buildJoinedValue(array $items): ?string
    {
        $items = $this->uniqueTextItems($items);

        return $items === [] ? null : implode(', ', $items);
    }

    private function buildMultilineValue(array $items): ?string
    {
        $items = $this->uniqueTextItems($items);

        return $items === [] ? null : implode("\n", $items);
    }

    private function uniqueTextItems(array $items): array
    {
        $normalized = [];
        $results = [];

        foreach ($items as $item) {
            $item = trim((string) $item);

            if ($item === '') {
                continue;
            }

            $key = mb_strtolower($item);

            if (isset($normalized[$key])) {
                continue;
            }

            $normalized[$key] = true;
            $results[] = $item;
        }

        return array_values($results);
    }

    private function syncPenerimaRows(SuratKeluar $surat, iterable $internalAssignments, array $customItems, string $customJenis): void
    {
        if (! Schema::hasTable('tb_penerima_surat_keluar')) {
            return;
        }

        $surat->penerima()->delete();

        $hasKaryawanColumn = Schema::hasColumn('tb_penerima_surat_keluar', 'id_karyawan');
        $hasAssignmentId = Schema::hasColumn('tb_penerima_surat_keluar', 'assignment_id');
        $hasRecipientType = Schema::hasColumn('tb_penerima_surat_keluar', 'recipient_type');
        $hasDisplayLabel = Schema::hasColumn('tb_penerima_surat_keluar', 'display_label');
        $hasNamaSnapshot = Schema::hasColumn('tb_penerima_surat_keluar', 'nama_snapshot');
        $hasJabatanSnapshot = Schema::hasColumn('tb_penerima_surat_keluar', 'jabatan_snapshot');
        $hasAssignmentSnapshot = Schema::hasColumn('tb_penerima_surat_keluar', 'assignment_snapshot');
        $hasJabatanId = Schema::hasColumn('tb_penerima_surat_keluar', 'jabatan_id');

        $savedKaryawanIds = [];

        foreach ($internalAssignments as $assignment) {
            if (! $assignment instanceof JabatanAssignment) {
                continue;
            }

            $karyawan = $assignment->karyawan;
            $karyawanId = (int) ($karyawan?->id_karyawan ?? 0);

            if ($karyawanId > 0 && in_array($karyawanId, $savedKaryawanIds, true)) {
                continue;
            }

            $displayLabel = $assignment->displayJabatanLabel();
            $karyawanNama = trim((string) ($karyawan?->nama_karyawan ?? ''));

            $payload = [
                'nama_penerima' => $karyawanNama,
                'jenis_penerima' => 'internal',
            ];

            if ($hasKaryawanColumn) {
                $payload['id_karyawan'] = $karyawanId;
            }

            if ($hasAssignmentId) {
                $payload['assignment_id'] = (int) $assignment->id;
            }

            if ($hasRecipientType) {
                $payload['recipient_type'] = 'assignment';
            }

            if ($hasDisplayLabel) {
                $payload['display_label'] = $displayLabel;
            }

            if ($hasNamaSnapshot) {
                $payload['nama_snapshot'] = $karyawanNama;
            }

            if ($hasJabatanSnapshot) {
                $payload['jabatan_snapshot'] = $displayLabel;
            }

            if ($hasAssignmentSnapshot) {
                $payload['assignment_snapshot'] = [
                    'assignment_id' => (int) $assignment->id,
                    'karyawan_id_snapshot' => $karyawanId,
                    'karyawan_nama_snapshot' => $karyawanNama,
                    'jabatan_id_snapshot' => (int) ($assignment->jabatan_id ?? 0),
                    'jabatan_nama_snapshot' => $displayLabel,
                    'assignment_type_id_snapshot' => (int) ($assignment->assignment_type_id ?? 0),
                    'display_label' => $displayLabel,
                ];
            }

            if ($hasJabatanId) {
                $payload['jabatan_id'] = (int) ($assignment->jabatan_id ?? 0);
            }

            $surat->penerima()->create($payload);

            if ($karyawanId > 0) {
                $savedKaryawanIds[] = $karyawanId;
            }
        }

        foreach ($customItems as $item) {
            $item = trim((string) $item);

            if ($item === '') {
                continue;
            }

            $payload = [
                'nama_penerima' => $item,
                'jenis_penerima' => $customJenis,
            ];

            if ($hasKaryawanColumn) {
                $payload['id_karyawan'] = null;
            }

            if ($hasRecipientType) {
                $payload['recipient_type'] = 'manual';
            }

            if (Schema::hasColumn('tb_penerima_surat_keluar', 'manual_label')) {
                $payload['manual_label'] = $item;
            }

            if ($hasDisplayLabel) {
                $payload['display_label'] = $item;
            }

            $surat->penerima()->create($payload);
        }
    }

    private function resolveKodeJabatanPenandatangan(int $penandatanganId, ?string $fallback): ?string
    {
        if (! Schema::hasTable('tb_jabatan') || ! Schema::hasTable('tb_kodejabatan')) {
            return $fallback;
        }

        $penandatangan = JabatanAssignment::query()
            ->with('jabatan.kodeJabatan')
            ->whereKey($penandatanganId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        $kodeJabatan = $penandatangan?->jabatan?->kodeJabatan?->first()?->kode_jabatan;

        return $kodeJabatan ?: $fallback;
    }

    private function assignmentOptionExists(int $assignmentId): bool
    {
        if ($assignmentId <= 0 || ! Schema::hasTable('tb_jabatan_assignment')) {
            return false;
        }

        $assignment = JabatanAssignment::query()
            ->with('karyawan.level')
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        return $assignment instanceof JabatanAssignment
            && $assignment->karyawan instanceof Karyawan
            && ! $assignment->karyawan->isSuperAdmin();
    }

    private function currentActiveAssignment(Karyawan $karyawan): ?JabatanAssignment
    {
        $assignment = $karyawan->relationLoaded('currentAssignment')
            ? $karyawan->currentAssignment
            : $karyawan->currentAssignment()
                ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
                ->first();

        if (! $assignment instanceof JabatanAssignment) {
            return null;
        }

        return (string) $assignment->status === JabatanAssignment::STATUS_AKTIF
            ? $assignment
            : null;
    }

    private function backdateQuotaJabatanId(Karyawan $karyawan): int
    {
        $assignment = $this->currentActiveAssignment($karyawan);

        if (! $assignment instanceof JabatanAssignment || (int) ($assignment->jabatan_id ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'tanggal_surat' => 'Kuota backdate harus memakai assignment jabatan aktif.',
            ]);
        }

        return (int) $assignment->jabatan_id;
    }

    private function activeAssignment(int $assignmentId): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Assignment aktif tidak ditemukan.',
            ]);
        }

        return $assignment;
    }

    private function activeAssignmentsInInputOrder(array $assignmentIds)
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
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan'])
            ->whereIn('id', $ids->all())
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        if ($assignments->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'assignment_id' => 'Semua pilihan harus berupa assignment aktif yang valid.',
            ]);
        }

        return $ids
            ->map(static fn (int $id) => $assignments->get($id))
            ->values();
    }

    private function karyawansFromAssignments($assignments)
    {
        return collect($assignments)
            ->map(function (JabatanAssignment $assignment): ?Karyawan {
                $karyawan = $assignment->karyawan;

                if (! $karyawan instanceof Karyawan) {
                    return null;
                }

                if ($assignment->relationLoaded('jabatan') && $assignment->jabatan) {
                    $karyawan->setRelation('jabatan', $assignment->jabatan);
                    $karyawan->forceFill([
                        'jabatan_id' => $assignment->jabatan_id,
                    ]);
                }

                return $karyawan;
            })
            ->filter()
            ->values();
    }

    private function syncPenerima(SuratKeluar $surat, ?string $tujuan, string $jenis): void
    {
        $surat->penerima()->delete();

        $items = $this->splitLines($tujuan);

        foreach ($items as $item) {
            $surat->penerima()->create([
                'nama_penerima' => $item,
                'jenis_penerima' => $jenis,
            ]);
        }
    }

    private function syncTembusan(SuratKeluar $surat, iterable $assignments): void
    {
        TembusanSuratKeluar::query()
            ->where('id_surat_keluar', $surat->id_surat_keluar)
            ->delete();

        $assignmentList = collect($assignments)
            ->filter(static fn ($assignment): bool => $assignment instanceof JabatanAssignment)
            ->values();

        if ($assignmentList->isEmpty()) {
            return;
        }

        $hasAssignmentId = Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_id');
        $hasRecipientType = Schema::hasColumn('tb_tembusan_suratkeluar', 'recipient_type');
        $hasDisplayLabel = Schema::hasColumn('tb_tembusan_suratkeluar', 'display_label');
        $hasNamaSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'nama_snapshot');
        $hasJabatanSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'jabatan_snapshot');
        $hasAssignmentSnapshot = Schema::hasColumn('tb_tembusan_suratkeluar', 'assignment_snapshot');
        $hasJabatanId = Schema::hasColumn('tb_tembusan_suratkeluar', 'jabatan_id');

        $savedKaryawanIds = [];
        $rowsToInsert = [];

        foreach ($assignmentList as $assignment) {
            $karyawanId = (int) $assignment->karyawan_id;
            if ($karyawanId <= 0 || in_array($karyawanId, $savedKaryawanIds, true)) {
                continue;
            }

            $displayLabel = $assignment->displayJabatanLabel();
            $karyawanNama = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));
            $jabatanNama = trim((string) ($assignment->jabatan?->nama_jabatan ?? ''));

            $row = [
                'id_surat_keluar' => $surat->id_surat_keluar,
                'id_karyawan' => $karyawanId,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($hasAssignmentId) {
                $row['assignment_id'] = (int) $assignment->id;
            }

            if ($hasRecipientType) {
                $row['recipient_type'] = 'assignment';
            }

            if ($hasDisplayLabel) {
                $row['display_label'] = $displayLabel;
            }

            if ($hasNamaSnapshot) {
                $row['nama_snapshot'] = $karyawanNama;
            }

            if ($hasJabatanSnapshot) {
                $row['jabatan_snapshot'] = $displayLabel;
            }

            if ($hasAssignmentSnapshot) {
                $row['assignment_snapshot'] = json_encode([
                    'assignment_id' => (int) $assignment->id,
                    'karyawan_id_snapshot' => $karyawanId,
                    'karyawan_nama_snapshot' => $karyawanNama,
                    'jabatan_id_snapshot' => (int) $assignment->jabatan_id,
                    'jabatan_nama_snapshot' => $jabatanNama,
                    'assignment_type_id_snapshot' => (int) ($assignment->assignmentType?->id_assignment_type ?? 0),
                    'assignment_type_code_snapshot' => trim((string) ($assignment->assignmentType?->code ?? '')),
                    'assignment_type_name_snapshot' => trim((string) ($assignment->assignmentType?->display_name ?? '')),
                    'display_label' => $displayLabel,
                ], JSON_UNESCAPED_UNICODE);
            }

            if ($hasJabatanId) {
                $row['jabatan_id'] = (int) $assignment->jabatan_id;
            }

            $rowsToInsert[] = $row;
            $savedKaryawanIds[] = $karyawanId;
        }

        if (! empty($rowsToInsert)) {
            TembusanSuratKeluar::query()->insert($rowsToInsert);
        }
    }

    private function syncSuratKeluarPemeriksaRelations(SuratKeluar $surat, array $selectedPemeriksaAssignmentIds): void
    {
        $normalizedIds = collect($selectedPemeriksaAssignmentIds)
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values();

        SuratKeluarPemeriksa::query()
            ->where('surat_keluar_id', $surat->id_surat_keluar)
            ->delete();

        if ($normalizedIds->isEmpty()) {
            return;
        }

        $now = now();
        $snapshotService = app(AssignmentSnapshotService::class);
        $assignments = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereIn('id', $normalizedIds->all())
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        $hasNamaSnapshot = Schema::hasColumn('tb_surat_keluar_pemeriksa', 'nama_snapshot');
        $hasJabatanSnapshot = Schema::hasColumn('tb_surat_keluar_pemeriksa', 'jabatan_snapshot');
        $hasAssignmentSnapshot = Schema::hasColumn('tb_surat_keluar_pemeriksa', 'assignment_snapshot');
        $hasJabatanId = Schema::hasColumn('tb_surat_keluar_pemeriksa', 'jabatan_id');

        SuratKeluarPemeriksa::query()->insert(
            $normalizedIds->map(function (int $assignmentId, int $index) use ($surat, $now, $assignments, $snapshotService, $hasNamaSnapshot, $hasJabatanSnapshot, $hasAssignmentSnapshot, $hasJabatanId) {
                $assignment = $assignments->get($assignmentId);

                if (! $assignment instanceof JabatanAssignment) {
                    throw new \RuntimeException('Producer pemeriksa Surat Keluar membutuhkan assignment aktif yang valid.');
                }

                $snapshot = $snapshotService->createFromAssignment($assignment, 'surat_keluar', (int) $surat->id_surat_keluar, 'surat_keluar', 'pemeriksa');

                $row = [
                    'surat_keluar_id' => $surat->id_surat_keluar,
                    'karyawan_id' => (int) $assignment->karyawan_id,
                    'assignment_id' => (int) $assignment->id,
                    'urutan' => $index + 1,
                    'is_primary' => $index === 0,
                    'status_pemeriksa' => SuratKeluarPemeriksa::STATUS_PENDING,
                    'catatan_pemeriksa' => null,
                    'tanggal_keputusan' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($hasNamaSnapshot) {
                    $row['nama_snapshot'] = $snapshot->karyawan_nama_snapshot;
                }

                if ($hasJabatanSnapshot) {
                    $row['jabatan_snapshot'] = $snapshot->display_label;
                }

                if ($hasAssignmentSnapshot) {
                    $row['assignment_snapshot'] = json_encode($snapshot->payload_json);
                }

                if ($hasJabatanId) {
                    $row['jabatan_id'] = $snapshot->jabatan_id_snapshot;
                }

                return $row;
            })->all()
        );
    }

    /**
     * @param  array<int, mixed>  $orderedPemeriksaIds
     * @param  array<int, mixed>  $fallbackPemeriksaIds
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function resolveSelectedPemeriksaIds(
        array $orderedPemeriksaIds,
        array $fallbackPemeriksaIds,
        mixed $singlePemeriksaId = null
    ): \Illuminate\Support\Collection {
        $candidateIds = collect($orderedPemeriksaIds)
            ->merge($fallbackPemeriksaIds)
            ->merge($singlePemeriksaId !== null ? [$singlePemeriksaId] : [])
            ->map(static fn ($pemeriksaId) => (int) $pemeriksaId)
            ->filter(static fn (int $pemeriksaId): bool => $pemeriksaId > 0)
            ->unique()
            ->values();

        if ($candidateIds->isEmpty()) {
            return collect();
        }

        return $candidateIds;
    }

    private function suratKeluarNomorUrutExists(
        string $tanggalSurat,
        string $kodeJabatanPenandatangan,
        int $nomorUrut,
        ?int $ignoreSuratId = null
    ): bool {
        $query = SuratKeluar::query()
            ->whereDate('tanggal_surat', $tanggalSurat)
            ->where('kode_jabatan_penandatangan', $kodeJabatanPenandatangan)
            ->where('nomor_urut', $nomorUrut);

        if ($ignoreSuratId !== null) {
            $query->where('id_surat_keluar', '!=', $ignoreSuratId);
        }

        return $query->exists();
    }

    private function isEligiblePenandatanganSuratKeluar(Karyawan $karyawan): bool
    {
        if ((int) ($karyawan->status_id ?? 0) !== 1) {
            return false;
        }

        if ($karyawan->isSuperAdmin()) {
            return false;
        }

        $jabatan = $karyawan->jabatan;
        $namaJabatan = trim((string) ($karyawan->jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return false;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        $kodeJabatan = $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        return $kodeJabatan !== null;
    }

    private function isEligiblePenandatanganAssignment(JabatanAssignment $assignment): bool
    {
        $karyawan = $assignment->karyawan;

        if (! $karyawan instanceof Karyawan || (int) ($karyawan->status_id ?? 0) !== 1) {
            return false;
        }

        if ($karyawan->isSuperAdmin()) {
            return false;
        }

        $jabatan = $assignment->jabatan;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return false;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        return $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan)) !== null;
    }

    private function suratKeluarTembusanCandidates()
    {
        return $this->suratKeluarActiveAssignmentCandidates();
    }

    private function suratKeluarInternalCandidates()
    {
        return $this->suratKeluarActiveAssignmentCandidates();
    }

    private function suratKeluarActiveAssignmentCandidates()
    {
        return JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.lvjabatan', 'karyawan.level', 'karyawan.lvjabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', function ($query): void {
                $query->where('status_id', 1);
            })
            ->whereHas('jabatan', function ($query) {
                $query
                    ->where('status_id', 1)
                    ->where('nama_jabatan', '!=', 'Non aktif')
                    ->whereRaw("LOWER(REPLACE(nama_jabatan, ' ', '')) != ?", ['superadmin']);
            })
            ->get()
            ->reject(fn (JabatanAssignment $row): bool => $row->karyawan?->isSuperAdmin() ?? false)
            ->sortBy(fn (JabatanAssignment $row): array => $this->suratKeluarAssignmentSortKey($row))
            ->values();
    }

    /**
     * @return array{0:int,1:string,2:string}
     */
    private function suratKeluarJabatanSortKey(Karyawan $karyawan): array
    {
        $namaJabatan = trim((string) ($karyawan->jabatan?->nama_jabatan ?? ''));
        $namaKaryawan = trim((string) ($karyawan->nama_karyawan ?? ''));

        return \App\Support\JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
    }

    /**
     * @return array{0:int,1:int,2:string,3:string,4:int}
     */
    private function suratKeluarAssignmentSortKey(JabatanAssignment $assignment): array
    {
        $namaJabatan = trim((string) ($assignment->displayJabatanLabel() ?: ($assignment->jabatan?->nama_jabatan ?? '')));
        $namaKaryawan = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));

        $jabatanOrderKey = \App\Support\JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
        $rank = $jabatanOrderKey[0];

        $lvSeq = (int) ($assignment->jabatan?->lvjabatan?->squence_lvjabatan
            ?? ($assignment->karyawan?->lvjabatan?->squence_lvjabatan ?? 99));
        $effectiveLvSeq = $lvSeq > 0 ? $lvSeq : 99;

        return [
            $rank,
            $effectiveLvSeq,
            $jabatanOrderKey[1],
            $jabatanOrderKey[2],
            (int) ($assignment->id ?? 0),
        ];
    }

    private function rekamStoreErrorMessage(\Throwable $exception): string
    {
        if ($exception instanceof ValidationException) {
            $messages = collect($exception->errors())
                ->flatten()
                ->filter()
                ->values();

            if ($messages->isNotEmpty()) {
                return 'Draft Surat Keluar gagal disimpan: '.$messages->implode(' ');
            }
        }

        if ($exception instanceof QueryException) {
            $databaseMessage = $exception->getPrevious()?->getMessage() ?: $exception->getMessage();

            if (preg_match("/Unknown column '([^']+)'/i", $databaseMessage, $matches) === 1) {
                return "Draft Surat Keluar gagal disimpan: field database '{$matches[1]}' belum tersedia atau sudah tidak dipakai.";
            }

            if (preg_match('/Column \'([^\']+)\' cannot be null/i', $databaseMessage, $matches) === 1) {
                return "Draft Surat Keluar gagal disimpan: field '{$matches[1]}' wajib terisi.";
            }

            if (preg_match('/Data too long for column \'([^\']+)\'/i', $databaseMessage, $matches) === 1) {
                return "Draft Surat Keluar gagal disimpan: isi field '{$matches[1]}' terlalu panjang.";
            }
        }

        return 'Draft Surat Keluar gagal disimpan. Silakan cek field wajib dan ulangi kembali.';
    }
}
