<?php

namespace App\Http\Controllers\Memorandum;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\FileMemo;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\TembusanDisposisiMemo;
use App\Models\UrgensiDisposisi;
use App\Services\AssignmentSnapshotService;
use App\Services\StoragePathService;
use App\Support\DatePeriodFilterHelper;
use App\Support\JabatanOrder;
use App\Support\TimeAwareAssignmentResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class DisposisiMemoController extends Controller
{
    private function memoDisposisiBusinessDate(?Memo $memo): ?string
    {
        if (! $memo) {
            return null;
        }

        if (filled($memo->tanggal_memo)) {
            return $memo->tanggal_memo instanceof \DateTimeInterface
                ? $memo->tanggal_memo->format('Y-m-d')
                : \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->toDateString();
        }

        return null;
    }

    protected function isNotaDinasContext(): bool
    {
        return false;
    }

    private function resolveDisposisiSource(Request $request): string
    {
        /*
         SIPADI LOCK

         Alur:
         - Memorandum Masuk -> Disposisi Keluar
         - Tembusan Memo -> Tembusan Disposisi Memo

         Sumber tetap membedakan konteks alur, sedangkan penerima
         tembusan dapat dipilih pada kedua form disposisi.
        */
        $source = trim((string) $request->input('source', $request->query('source', 'masuk')));

        return in_array($source, ['masuk', 'tembusan'], true) ? $source : 'masuk';
    }

    public function createForm(Request $request, int $memoId): View
    {
        $memo = Memo::with([
            'penerima.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.activeAssignment.assignmentType',
            'penandatanganKaryawan.activeAssignment.jabatan',
            'pembuat.jabatan',
        ])->where('id_memo', $memoId)->firstOrFail();
        $user = Auth::user();

        abort_unless($memo->status_memo === Memo::STATUS_SELESAI, 403);
        abort_unless($this->canCreateDisposisiFromMemo($memo, $user), 403);

        $karyawanList = $this->allowedKepadaListForUser($user);
        $tembusanList = $this->allowedTembusanListForUser($user);
        abort_unless($karyawanList->isNotEmpty() || $tembusanList->isNotEmpty(), 403);

        $perintahList = PerintahDisposisi::query()->orderBy('nama_perintah')->get();
        $urgensiDisposisiList = UrgensiDisposisi::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_urgensi')
            ->get();

        if ($urgensiDisposisiList->where('nama_urgensi', 'Umum')->isEmpty()) {
            UrgensiDisposisi::query()->updateOrCreate(
                ['kode' => 'UMUM'],
                ['nama_urgensi' => 'Umum', 'urutan' => 1, 'aktif' => true]
            );

            $urgensiDisposisiList = UrgensiDisposisi::query()
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('nama_urgensi')
                ->get();
        }

        $disposisiSource = $this->resolveDisposisiSource($request);
        $showTembusanDisposisiMemo = false;
        $isNotaDinasDoc = $this->isNotaDinasContext() || $memo->isNotaDinas();

        return view('memorandum.disposisi.create', compact(
            'memo',
            'karyawanList',
            'tembusanList',
            'perintahList',
            'urgensiDisposisiList',
            'disposisiSource',
            'showTembusanDisposisiMemo',
            'isNotaDinasDoc'
        ));
    }

    private function allowedKepadaListForUser(Karyawan $user): Collection
    {
        if (! Schema::hasTable('tb_hirarki')) {
            return collect();
        }

        // Kepada disposisi memo mengikuti seluruh bawahan hirarki, tetapi
        // kandidatnya harus berasal dari assignment jabatan yang masih aktif.
        $bawahanJabatanIds = $this->descendantJabatanIdsForCurrentAssignment($user);

        if (empty($bawahanJabatanIds)) {
            return collect();
        }

        return $this->karyawanListFromActiveAssignments(
            $user,
            JabatanAssignment::query()->whereIn('jabatan_id', $bawahanJabatanIds)
        );
    }

    /**
     * Keep the legacy employee payload, but resolve its displayed position
     * from canonical active assignments only.
     */
    private function karyawanListFromActiveAssignments(Karyawan $user, $query): Collection
    {
        $assignments = $query
            ->with(['assignmentType', 'jabatan', 'karyawan.jabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('assignmentType', fn ($typeQuery) => $typeQuery->where('is_active', 1))
            ->whereHas('jabatan', function ($jabatanQuery): void {
                $jabatanQuery
                    ->where('status_id', 1)
                    ->whereRaw("LOWER(TRIM(nama_jabatan)) <> 'non aktif'");
            })
            ->whereHas('karyawan', fn ($karyawanQuery) => $karyawanQuery->where('status_id', 1))
            ->where('karyawan_id', '!=', (int) $user->id_karyawan)
            ->get()
            ->reject(fn (JabatanAssignment $assignment): bool => $assignment->karyawan?->isSuperAdmin() ?? true)
            ->groupBy('karyawan_id');

        return $assignments
            ->map(function (Collection $employeeAssignments): ?Karyawan {
                $assignment = $this->preferredActiveAssignment($employeeAssignments);
                $karyawan = $assignment?->karyawan;

                if (! $assignment instanceof JabatanAssignment || ! $karyawan instanceof Karyawan) {
                    return null;
                }

                $karyawan->setRelation('activeAssignment', $assignment);
                $karyawan->setRelation('jabatanAssignments', $employeeAssignments->values());

                return $karyawan;
            })
            ->filter()
            ->sortBy(fn (Karyawan $karyawan): array => JabatanOrder::sortKey(
                $karyawan->activeAssignment?->displayJabatanLabel(),
                $karyawan->nama_karyawan
            ))
            ->values();
    }

    private function preferredActiveAssignment(Collection $assignments): ?JabatanAssignment
    {
        return $assignments
            ->sort(function (JabatanAssignment $left, JabatanAssignment $right): int {
                $leftCode = strtoupper(trim((string) ($left->assignmentType?->code ?? '')));
                $rightCode = strtoupper(trim((string) ($right->assignmentType?->code ?? '')));
                $leftPriority = in_array($leftCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;
                $rightPriority = in_array($rightCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;

                if ($leftPriority !== $rightPriority) {
                    return $leftPriority <=> $rightPriority;
                }

                if ((bool) $left->is_primary !== (bool) $right->is_primary) {
                    return (bool) $right->is_primary <=> (bool) $left->is_primary;
                }

                $leftStartedAt = $left->mulai_at?->getTimestamp() ?? 0;
                $rightStartedAt = $right->mulai_at?->getTimestamp() ?? 0;

                return $rightStartedAt <=> $leftStartedAt ?: ((int) $right->id <=> (int) $left->id);
            })
            ->first();
    }

    private function currentDispositionAssignment(Karyawan $user): ?JabatanAssignment
    {
        $assignmentId = (int) ($user->current_assignment_id ?? 0);

        if ($assignmentId <= 0) {
            return null;
        }

        return JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();
    }

    private function dispositionCreatorContext(Karyawan $user): array
    {
        $assignment = $this->currentDispositionAssignment($user);

        if (! $assignment instanceof JabatanAssignment) {
            abort_unless($user->isSuperAdmin(), 403, 'Assignment aktif belum dipilih.');

            return [
                'assignment' => null,
                'assignment_id' => 0,
                'payload' => [],
            ];
        }

        $payload = app(AssignmentSnapshotService::class)->buildPayload($assignment);

        return [
            'assignment' => $assignment,
            'assignment_id' => (int) $assignment->id,
            'payload' => $payload,
        ];
    }

    private function findActiveDispositionHeader(
        int $memoId,
        int $userId,
        string $source,
        int $assignmentId = 0
    ): ?DisposisiMemo {
        $query = DisposisiMemo::query()
            ->where('memo_id', $memoId)
            ->where('dibuat_oleh', $userId)
            ->where('source', $source)
            ->where('status', 'aktif');

        if ($assignmentId > 0) {
            $exactHeader = (clone $query)
                ->whereRaw(
                    "JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) = ?",
                    [(string) $assignmentId]
                )
                ->orderBy('id_disposisi_memo')
                ->first();

            if ($exactHeader) {
                return $exactHeader;
            }

            $assignment = JabatanAssignment::query()->select('id', 'jabatan_id')->find($assignmentId);

            if (! $assignment) {
                return null;
            }

            return $query
                ->whereNull('assignment_snapshot')
                ->where('dibuat_oleh_jabatan_id', (int) $assignment->jabatan_id)
                ->orderBy('id_disposisi_memo')
                ->first();
        }

        return $query->orderBy('id_disposisi_memo')->first();
    }

    private function fillDispositionCreatorContext(DisposisiMemo $header, array $context): void
    {
        $payload = $context['payload'] ?? [];

        if (! is_array($payload) || $payload === []) {
            return;
        }

        $header->forceFill([
            'nama_snapshot' => $payload['karyawan_nama_snapshot'] ?? null,
            'jabatan_snapshot' => $payload['display_label'] ?? ($payload['jabatan_nama_snapshot'] ?? null),
            'dibuat_oleh_jabatan_id' => $payload['jabatan_id_snapshot'] ?? null,
            'assignment_snapshot' => $payload,
        ])->save();
    }

    /**
     * Resolve the follow-up created by the recipient represented by a detail.
     * The original incoming header must not be treated as the follow-up itself.
     */
    private function findFollowUpDispositionForDetail(DisposisiDetail $detail): ?DisposisiMemo
    {
        $memoId = (int) ($detail->disposisiMemo?->memo_id ?? 0);
        $recipientId = (int) ($detail->kepada_id ?? 0);
        $source = (string) ($detail->disposisiMemo?->source ?? DisposisiMemo::SOURCE_MASUK);
        $assignmentId = (int) data_get($detail->kepada_assignment_snapshot, 'assignment_id', 0);

        if ($memoId <= 0 || $recipientId <= 0) {
            return null;
        }

        return DisposisiMemo::query()
            ->with([
                'detail.perintah',
                'detail.kepada.jabatan',
                'detail.kepada.jabatanAssignments.assignmentType',
                'detail.kepada.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.assignment.assignmentType',
                'tembusanDisposisiMemo.assignment.jabatan',
                'tembusanDisposisiMemo.perintah',
            ])
            ->where('memo_id', $memoId)
            ->where('dibuat_oleh', $recipientId)
            ->where('source', $source)
            ->where('status', 'aktif')
            ->where('id_disposisi_memo', '!=', (int) ($detail->disposisi_memo_id ?? 0))
            ->when($assignmentId > 0, function ($query) use ($assignmentId): void {
                $query->where(function ($scope) use ($assignmentId): void {
                    $scope
                        ->whereRaw(
                            "JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) = ?",
                            [(string) $assignmentId]
                        )
                        // Keep legacy rows readable when no assignment snapshot exists.
                        ->orWhereNull('assignment_snapshot');
                });
            })
            ->where(function ($query) use ($recipientId): void {
                $query
                    ->whereHas('detail', function ($detailQuery) use ($recipientId): void {
                        $detailQuery->where('dari_id', $recipientId);
                    })
                    ->orWhereHas('tembusanDisposisiMemo');
            })
            ->orderByDesc('id_disposisi_memo')
            ->first();
    }

    private function followUpRecipientLabels(?DisposisiMemo $header): Collection
    {
        if (! $header) {
            return collect();
        }

        $labels = $header->detail
            ->map(function (DisposisiDetail $detail): string {
                $assignment = $this->preferredActiveAssignment(
                    collect($detail->kepada?->jabatanAssignments ?? [])
                        ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                        ->values() ?? collect()
                );

                return trim((string) (
                    $assignment?->displayJabatanLabel()
                    ?: data_get($detail->kepada_assignment_snapshot, 'display_label')
                    ?: $detail->kepada_jabatan_snapshot
                    ?: $detail->kepada?->jabatan?->nama_jabatan
                    ?: $detail->kepada?->nama_karyawan
                    ?: ''
                ));
            })
            ->filter()
            ->unique()
            ->values();

        if ($labels->isNotEmpty()) {
            return $labels;
        }

        return $header->tembusanDisposisiMemo
            ->map(function (TembusanDisposisiMemo $tembusan): string {
                return trim($tembusan->assignmentDisplayLabel());
            })
            ->filter()
            ->unique()
            ->values();
    }

    private function descendantJabatanIdsForCurrentAssignment(Karyawan $user): array
    {
        $currentAssignment = $user->relationLoaded('currentAssignment')
            ? $user->currentAssignment
            : $user->currentAssignment()->first();
        $sourceJabatanId = (int) ($currentAssignment?->jabatan_id ?? $user->jabatan_id ?? 0);

        if ($sourceJabatanId <= 0) {
            return [];
        }

        try {
            $rows = DB::select('
                WITH RECURSIVE tree AS (
                    SELECT id_bawah
                    FROM tb_hirarki
                    WHERE id_atas = ?
                    UNION ALL
                    SELECT h.id_bawah
                    FROM tb_hirarki h
                    JOIN tree t ON h.id_atas = t.id_bawah
                )
                SELECT DISTINCT id_bawah
                FROM tree
            ', [$sourceJabatanId]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to resolve memorandum disposition descendant assignments.', [
                'karyawan_id' => $user->id_karyawan,
                'jabatan_id' => $sourceJabatanId,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($row): int => (int) $row->id_bawah, $rows),
            fn (int $id): bool => $id > 0
        )));
    }

    private function canCreateDisposisiFromMemo(Memo $memo, Karyawan $user): bool
    {
        if ($memo->status_memo !== Memo::STATUS_SELESAI) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $userId = (int) $user->id_karyawan;

        $isPenerimaUtama = $memo->penerima()
            ->where('tipe', 'kepada')
            ->where('karyawan_id', $userId)
            ->exists();

        if ($isPenerimaUtama) {
            return true;
        }

        $isPenerimaTembusan = $memo->tembusanMemo()
            ->where('id_karyawan', $userId)
            ->exists();

        if ($isPenerimaTembusan) {
            return $this->allowedKepadaListForUser($user)->isNotEmpty()
                || $this->allowedTembusanListForUser($user)->isNotEmpty();
        }

        return DisposisiDetail::query()
            ->where('kepada_id', $userId)
            ->whereHas('disposisiMemo', function ($query) use ($memo) {
                $query->where('memo_id', $memo->id_memo)
                    ->where('status', 'aktif');
            })
            ->exists();
    }

    private function allowedTembusanListForUser(Karyawan $user): Collection
    {
        // Tembusan memakai hirarki yang sama dengan penerima utama agar
        // pengguna hanya dapat memilih jabatan pada jalur bawahannya.
        return $this->allowedKepadaListForUser($user);
    }

    private function tembusanRecipientSnapshot(Karyawan $recipient): array
    {
        $recipient->loadMissing([
            'jabatan',
            'jabatanAssignments.assignmentType',
            'jabatanAssignments.jabatan',
        ]);

        $assignment = $this->preferredActiveAssignment(
            $recipient->jabatanAssignments
                ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                ->values()
        );
        $payload = $assignment instanceof JabatanAssignment
            ? app(AssignmentSnapshotService::class)->buildPayload($assignment)
            : [];

        return [
            'assignment_id' => $assignment?->id,
            'jabatan_id' => $payload['jabatan_id_snapshot'] ?? $recipient->jabatan_id,
            'nama_snapshot' => $payload['karyawan_nama_snapshot'] ?? $recipient->nama_karyawan,
            'jabatan_snapshot' => $payload['display_label']
                ?? ($payload['jabatan_nama_snapshot'] ?? $recipient->jabatan?->nama_jabatan),
            'assignment_snapshot' => $payload !== [] ? $payload : null,
        ];
    }

    private function resolvePerintahDisposisiPayload(
        Request $request,
        string $inputName = 'perintah_disposisi',
        bool $required = true
    ): array {
        $perintahIds = collect($request->input($inputName, []))
            ->when($inputName === 'perintah_disposisi' && $request->filled('perintah_id'), fn (Collection $ids) => $ids->prepend($request->input('perintah_id')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        return $this->resolvePerintahDisposisiPayloadFromIds(
            $perintahIds,
            $request->input('catatan'),
            $inputName === 'perintah_disposisi',
            $required
        );
    }

    private function resolvePerintahDisposisiPayloadFromIds(
        mixed $perintahIds,
        ?string $catatan,
        bool $withCatatanPayload = true,
        bool $required = true
    ): array {
        $perintahIds = collect($perintahIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $perintahList = PerintahDisposisi::query()
            ->whereIn('id_disposisi', $perintahIds->all())
            ->orderBy('nama_perintah')
            ->get();

        $validIds = $perintahList
            ->pluck('id_disposisi')
            ->map(fn ($id) => (int) $id)
            ->all();

        $orderedValidIds = $perintahIds
            ->filter(fn (int $id) => in_array($id, $validIds, true))
            ->values();

        if ($orderedValidIds->isEmpty() && ! $required) {
            return [
                'primary_id' => null,
                'catatan_payload' => null,
                'snapshot_payload' => null,
            ];
        }

        abort_unless($orderedValidIds->isNotEmpty(), 422);

        $labelsById = $perintahList->mapWithKeys(function (PerintahDisposisi $perintah) {
            return [(int) $perintah->id_disposisi => trim(mb_substr((string) $perintah->nama_perintah, 0, 150))];
        });

        $perintahLabels = $orderedValidIds
            ->map(fn (int $id) => (string) ($labelsById[$id] ?? ''))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'primary_id' => (int) $orderedValidIds->first(),
            'catatan_payload' => $withCatatanPayload
                ? DisposisiDetail::buildCatatanPayload(
                    $orderedValidIds->all(),
                    $perintahLabels,
                    $catatan
                )
                : null,
            'snapshot_payload' => [
                'perintah_ids' => $orderedValidIds->all(),
                'perintah_labels' => $perintahLabels,
            ],
        ];
    }

    private function resolvePerRowDisposisiPayloads(Request $request): Collection
    {
        $rowInput = collect($request->input('disposisi_rows', []));
        if ($rowInput->isNotEmpty()) {
            return $rowInput
                ->map(function ($row): ?array {
                    $decoded = json_decode((string) $row, true);
                    if (! is_array($decoded)) {
                        return null;
                    }

                    $recipientId = (int) ($decoded['recipient_id'] ?? 0);
                    $commandIds = collect($decoded['command_ids'] ?? [])
                        ->map(fn ($id): int => (int) $id)
                        ->filter(fn (int $id): bool => $id > 0)
                        ->unique()
                        ->values()
                        ->all();

                    if ($recipientId <= 0 || $commandIds === []) {
                        return null;
                    }

                    return [
                        'kepada_id' => $recipientId,
                        'perintah_payload' => $this->resolvePerintahDisposisiPayloadFromIds(
                            $commandIds,
                            filled($decoded['catatan'] ?? null)
                                ? (string) $decoded['catatan']
                                : request()->input('catatan'),
                            true,
                            true
                        ),
                    ];
                })
                ->filter()
                ->values();
        }

        $recipientInputIds = collect($request->input('kepada_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();
        $commandInputIds = collect($request->input('perintah_disposisi', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();

        if ($request->filled('perintah_id') && $commandInputIds->isEmpty()) {
            $commandInputIds = $commandInputIds
                ->prepend((int) $request->input('perintah_id'))
                ->values();
        }

        $isPairedRowSubmit = $recipientInputIds->count() > 0
            && $recipientInputIds->count() === $commandInputIds->count();

        if ($isPairedRowSubmit) {
            return $recipientInputIds->values()->map(fn (int $recipientId, int $index): array => [
                'kepada_id' => $recipientId,
                'perintah_payload' => $this->resolvePerintahDisposisiPayloadFromIds(
                    [$commandInputIds[$index]],
                    $request->input('catatan'),
                    true,
                    true
                ),
            ]);
        }

        $globalCommandIds = $commandInputIds->unique()->values();

        return $recipientInputIds->values()->map(fn (int $recipientId): array => [
            'kepada_id' => $recipientId,
            'perintah_payload' => $this->resolvePerintahDisposisiPayloadFromIds(
                $globalCommandIds->all(),
                $request->input('catatan'),
                true,
                true
            ),
        ]);
    }

    public function storeFromMemo(Request $request, int $memoId)
    {
        $request->validate([
            'kepada_ids' => ['nullable', 'array'],
            'kepada_ids.*' => ['integer', 'exists:tb_karyawan,id_karyawan'],
            'perintah_id' => ['nullable', 'integer', 'exists:tb_disposisi,id_disposisi'],
            'perintah_disposisi' => ['nullable', 'array'],
            'perintah_disposisi.*' => ['integer', 'exists:tb_disposisi,id_disposisi'],
            'disposisi_rows' => ['nullable', 'array'],
            'disposisi_rows.*' => ['string'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'urgensi_disposisi_id' => ['required', 'integer', 'exists:tb_urgensi_disposisi,id_urgensi_disposisi'],
        ], [
            'urgensi_disposisi_id.required' => 'Urgensi disposisi wajib dipilih.',
            'urgensi_disposisi_id.exists' => 'Urgensi disposisi yang dipilih tidak valid.',
        ]);

        $user = Auth::user();
        $userId = $user->id_karyawan;
        $memo = Memo::with(['penerima'])->where('id_memo', $memoId)->firstOrFail();
        abort_unless($memo->status_memo === Memo::STATUS_SELESAI, 403);
        abort_unless($this->canCreateDisposisiFromMemo($memo, $user), 403);

        $kepadaIds = collect($request->input('kepada_ids', []))
            ->map(fn ($id) => (int) $id)
            ->values();
        $kepadaIdsForValidation = $kepadaIds
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $hasPrimaryCommand = $request->filled('perintah_id')
            || collect($request->input('perintah_disposisi', []))->filter(fn ($id) => filled($id))->isNotEmpty();

        if ($kepadaIds->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'kepada_ids' => 'Pilih minimal satu penerima disposisi.',
            ]);
        }

        if ($kepadaIds->isNotEmpty() && ! $hasPrimaryCommand) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'perintah_disposisi' => 'Perintah disposisi wajib dipilih jika penerima disposisi utama diisi.',
            ]);
        }

        $allowedKepadaIds = $this->allowedKepadaListForUser($user)
            ->pluck('id_karyawan')
            ->map(fn ($id) => (int) $id)
            ->all();

        abort_unless($kepadaIdsForValidation->every(fn (int $id) => in_array($id, $allowedKepadaIds, true)), 403);

        $urgensiDisposisi = UrgensiDisposisi::query()
            ->where('aktif', true)
            ->whereKey((int) $request->input('urgensi_disposisi_id'))
            ->first();

        if (! $urgensiDisposisi) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'urgensi_disposisi_id' => 'Urgensi disposisi yang dipilih tidak aktif.',
            ]);
        }
        $disposisiSource = $this->resolveDisposisiSource($request);
        $tanggalDisposisi = $this->memoDisposisiBusinessDate($memo);
        $memoTimestamp = (bool) ($memo->is_backdate ?? false) ? $memo->memoTimestamp() : null;
        $creatorContext = $this->dispositionCreatorContext($user);

        $header = $this->findActiveDispositionHeader(
            (int) $memo->id_memo,
            (int) $userId,
            $disposisiSource,
            (int) ($creatorContext['assignment_id'] ?? 0)
        );

        if (! $header) {
            $creatorPayload = $creatorContext['payload'] ?? [];
            $header = DisposisiMemo::create([
                'memo_id' => $memo->id_memo,
                'dibuat_oleh' => $userId,
                'source' => $disposisiSource,
                'nama_snapshot' => $creatorPayload['karyawan_nama_snapshot'] ?? null,
                'jabatan_snapshot' => $creatorPayload['display_label'] ?? ($creatorPayload['jabatan_nama_snapshot'] ?? null),
                'dibuat_oleh_jabatan_id' => $creatorPayload['jabatan_id_snapshot'] ?? null,
                'assignment_snapshot' => $creatorPayload,
                'tanggal_mulai' => $tanggalDisposisi,
                'urgensi_disposisi_id' => (int) $urgensiDisposisi->id_urgensi_disposisi,
                'status' => 'aktif',
            ]);

            if ($memoTimestamp) {
                $header->forceFill([
                    'created_at' => $memoTimestamp,
                    'updated_at' => $memoTimestamp,
                ])->saveQuietly();
            }
        } else {
            $this->fillDispositionCreatorContext($header, $creatorContext);
        }

        if ((int) $header->urgensi_disposisi_id !== (int) $urgensiDisposisi->id_urgensi_disposisi) {
            $header->update(['urgensi_disposisi_id' => (int) $urgensiDisposisi->id_urgensi_disposisi]);
        }

        $creatorPayload = $creatorContext['payload'] ?? [];
        $kepadaIds = collect($request->input('kepada_ids', []))
            ->map(fn ($id) => (int) $id)
            ->values();
        $perRowDisposisiPayloads = $this->resolvePerRowDisposisiPayloads($request);

        foreach ($kepadaIds as $rowIndex => $kepadaId) {
            $rowDisposisiPayload = $perRowDisposisiPayloads->get($rowIndex);
            $perintahPayload = $rowDisposisiPayload['perintah_payload'] ?? null;

            abort_unless(is_array($perintahPayload), 422);

            $recipient = Karyawan::with([
                'jabatanAssignments.assignmentType',
                'jabatanAssignments.jabatan',
            ])->findOrFail($kepadaId);
            $recipientAssignment = $this->preferredActiveAssignment(
                $recipient->jabatanAssignments
                    ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                    ->values()
            );
            $recipientPayload = $recipientAssignment instanceof JabatanAssignment
                ? app(AssignmentSnapshotService::class)->buildPayload($recipientAssignment)
                : [];
            $detail = DisposisiDetail::firstOrCreate(
                [
                    'disposisi_memo_id' => $header->id_disposisi_memo,
                    'dari_id' => $userId,
                    'kepada_id' => $kepadaId,
                    'perintah_id' => $perintahPayload['primary_id'],
                ],
                [
                    'dari_jabatan_id' => $creatorPayload['jabatan_id_snapshot'] ?? null,
                    'dari_nama_snapshot' => $creatorPayload['karyawan_nama_snapshot'] ?? null,
                    'dari_jabatan_snapshot' => $creatorPayload['display_label'] ?? ($creatorPayload['jabatan_nama_snapshot'] ?? null),
                    'dari_assignment_snapshot' => $creatorPayload,
                    'kepada_jabatan_id' => $recipientPayload['jabatan_id_snapshot'] ?? null,
                    'kepada_nama_snapshot' => $recipientPayload['karyawan_nama_snapshot'] ?? null,
                    'kepada_jabatan_snapshot' => $recipientPayload['display_label'] ?? ($recipientPayload['jabatan_nama_snapshot'] ?? null),
                    'kepada_assignment_snapshot' => $recipientPayload,
                    'perintah_id' => $perintahPayload['primary_id'],
                    'catatan' => $perintahPayload['catatan_payload'],
                    'tanggal' => $tanggalDisposisi,
                    'status' => 'didisposisi',
                ]
            );

            if (! is_array($detail->dari_assignment_snapshot) || $detail->dari_assignment_snapshot === []) {
                $detail->forceFill([
                    'dari_jabatan_id' => $creatorPayload['jabatan_id_snapshot'] ?? null,
                    'dari_nama_snapshot' => $creatorPayload['karyawan_nama_snapshot'] ?? null,
                    'dari_jabatan_snapshot' => $creatorPayload['display_label'] ?? ($creatorPayload['jabatan_nama_snapshot'] ?? null),
                    'dari_assignment_snapshot' => $creatorPayload,
                    'kepada_jabatan_id' => $recipientPayload['jabatan_id_snapshot'] ?? null,
                    'kepada_nama_snapshot' => $recipientPayload['karyawan_nama_snapshot'] ?? null,
                    'kepada_jabatan_snapshot' => $recipientPayload['display_label'] ?? ($recipientPayload['jabatan_nama_snapshot'] ?? null),
                    'kepada_assignment_snapshot' => $recipientPayload,
                ])->save();
            }

            if ($memoTimestamp) {
                $detail->forceFill([
                    'created_at' => $memoTimestamp,
                    'updated_at' => $memoTimestamp,
                ])->saveQuietly();
            }
        }

        if (Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at')) {
            $memo->penerima()
                ->where('karyawan_id', $userId)
                ->where('tipe', 'kepada')
                ->whereNull('dilihat_penerima_at')
                ->update(['dilihat_penerima_at' => now()]);
        }

        $isNd = $this->isNotaDinasContext() || $memo->isNotaDinas();
        if ($isNd) {
            return redirect()->route(
                $disposisiSource === DisposisiMemo::SOURCE_TEMBUSAN
                    ? 'nota-dinas.tembusan'
                    : 'nota-dinas.disposisi.keluar'
            )->with('success', 'Disposisi Nota Dinas berhasil dibuat.');
        }

        return redirect()->route(
            $disposisiSource === DisposisiMemo::SOURCE_TEMBUSAN
                ? 'memorandum.tembusan.disposisi'
                : 'memorandum.disposisi.keluar'
        )
            ->with('success', 'Disposisi berhasil dibuat.');
    }

    /**
     * Buat header disposisi dari memo yang sudah selesai.
     * Boleh dibuat oleh pembuat memo, penandatangan, atau penerima utama (kepada).
     */
    public function createFromMemo(Request $request, int $memoId)
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $disposisiSource = $this->resolveDisposisiSource($request);
        $creatorContext = $this->dispositionCreatorContext($user);

        $shouldOpenCreateForm = DB::transaction(function () use ($memoId, $userId, $disposisiSource, $creatorContext) {
            $memo = Memo::where('id_memo', $memoId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($memo->status_memo !== 'selesai') {
                abort(403, 'Disposisi hanya dapat dibuat untuk memo yang sudah selesai.');
            }

            if (! $this->canCreateDisposisiFromMemo($memo, Auth::user())) {
                abort(403, 'Anda tidak memiliki akses untuk membuat disposisi memo ini.');
            }

            $allowedKepadaList = $this->allowedKepadaListForUser(Auth::user());
            $allowedTembusanList = $this->allowedTembusanListForUser(Auth::user());
            abort_unless($allowedKepadaList->isNotEmpty() || $allowedTembusanList->isNotEmpty(), 403);

            $existingHeader = $this->findActiveDispositionHeader(
                (int) $memo->id_memo,
                (int) $userId,
                $disposisiSource,
                (int) ($creatorContext['assignment_id'] ?? 0)
            );

            if ($existingHeader) {
                $this->fillDispositionCreatorContext($existingHeader, $creatorContext);

                return ! $existingHeader->detail()->exists()
                    && ! $existingHeader->tembusanDisposisiMemo()->exists();
            }

            // The create page must not create a database header. The header is
            // persisted only after the form is submitted successfully.
            return true;
        });

        $isNd = $this->isNotaDinasContext() || Memo::where('id_memo', $memoId)->first()?->isNotaDinas() === true;

        if ($shouldOpenCreateForm) {
            $createFrom = trim((string) $request->input('from', ''));
            if (! in_array($createFrom, ['memorandum_masuk', 'nota_dinas_masuk', 'tembusan', 'disposisi_masuk', 'tembusan_disposisi'], true)) {
                $createFrom = $disposisiSource === 'tembusan'
                    ? 'tembusan'
                    : ($isNd ? 'nota_dinas_masuk' : 'memorandum_masuk');
            }

            return redirect()
                ->route($isNd ? 'nota-dinas.disposisi.memo.create' : 'memorandum.disposisi.memo.create', [
                    'memoId' => $memoId,
                    'source' => $disposisiSource,
                    'from' => $createFrom,
                ]);
        }

        return redirect()
            ->route($isNd ? 'nota-dinas.status.show' : 'memorandum.status.show', ['id' => $memoId, 'tab' => 'tab-disposisi'])
            ->with('info', 'Disposisi untuk '.($isNd ? 'nota dinas' : 'memo').' ini sudah dibuat.');
    }

    /**
     * Daftar disposisi yang diterima oleh user yang sedang login.
     */
    public function masuk(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->masukDataTablesJson($request);
        }

        $initialData = $this->buildMasukData($request, false);

        return view('memorandum.disposisi.masuk.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function masukDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildMasukData($request));
    }

    private function incomingDisposisiFollowUpSql(): string
    {
        return "EXISTS (
            SELECT 1 FROM tb_disposisi_memo AS dm_fu
            JOIN tb_disposisi_memo AS dm_parent ON dm_parent.id_disposisi_memo = tb_disposisi_detail.disposisi_memo_id
            WHERE dm_fu.memo_id = dm_parent.memo_id
              AND dm_fu.dibuat_oleh = tb_disposisi_detail.kepada_id
              AND dm_fu.source = dm_parent.source
              AND dm_fu.status = 'aktif'
              AND dm_fu.id_disposisi_memo != tb_disposisi_detail.disposisi_memo_id
              AND (
                  EXISTS (SELECT 1 FROM tb_disposisi_detail AS dd_fu WHERE dd_fu.disposisi_memo_id = dm_fu.id_disposisi_memo AND dd_fu.dari_id = tb_disposisi_detail.kepada_id)
                  OR EXISTS (SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_fu WHERE tdm_fu.disposisi_memo_id = dm_fu.id_disposisi_memo)
              )
        )";
    }

    private function incomingDisposisiPrioritySql(): string
    {
        $fuSql = $this->incomingDisposisiFollowUpSql();

        return "CASE
            WHEN tb_disposisi_detail.dilihat_penerima_at IS NULL AND NOT ({$fuSql}) THEN 1
            ELSE 2
        END";
    }

    public function buildMasukData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);
        $hasActiveAssignment = $userAssignmentId > 0;
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $isSekretaris = $scope->isSekretaris();
        $atasanIds = $isSekretaris ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $atasanAssignmentIds = $isSekretaris ? $scope->getAllowedSuperiorAssignmentIds() : [];
        $userAssignmentIds = $hasActiveAssignment ? [$userAssignmentId] : $this->allUserAssignmentIds($user);

        $allowedRecipientIds = array_values(array_unique(array_filter(array_merge([$userId], $atasanIds))));
        $allowedRecipientAssignmentIds = array_values(array_unique(array_filter(array_merge(
            $userAssignmentIds,
            $atasanAssignmentIds
        ))));

        $followUpSql = $this->incomingDisposisiFollowUpSql();
        $prioritySql = $this->incomingDisposisiPrioritySql();

        // Base query
        $baseQuery = DisposisiDetail::query()
            ->select('tb_disposisi_detail.*')
            ->when(! $this->isNotaDinasContext(), function ($q) {
                $q->whereHas('disposisiMemo.memo', fn ($m) => $m->excludeNotaDinas());
            });

        if (! $user->isSuperAdmin()) {
            $baseQuery->whereIn('tb_disposisi_detail.kepada_id', $allowedRecipientIds);

            if (! empty($allowedRecipientAssignmentIds)) {
                $baseQuery->where(function ($q) use ($allowedRecipientAssignmentIds, $hasActiveAssignment) {
                    $q->whereIn(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"), $allowedRecipientAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallbackQ) {
                            $fallbackQ->whereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                        });
                    } else {
                        $q->orWhereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                    }
                });
            } else {
                $baseQuery->where(function ($q) {
                    $q->whereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                });
            }
        }

        $recordsTotal = (clone $baseQuery)->count();

        // Search filtering
        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate  = trim((string) $request->input('start_date', ''));
        $endDate    = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_disposisi_detail.tanggal', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('tb_disposisi_detail.tanggal', 'like', "%{$searchValue}%")
                    ->orWhere('tb_disposisi_detail.catatan', 'like', "%{$searchValue}%")
                    ->orWhereHas('disposisiMemo.memo', function ($m) use ($searchValue) {
                        $m->where('nomor_memo', 'like', "%{$searchValue}%")
                            ->orWhere('perihal', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('dari', function ($d) use ($searchValue) {
                        $d->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereHas('kepada', function ($k) use ($searchValue) {
                        $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.dari_assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"]);
            });
        }

        // Action filter
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter !== '') {
            if ($actionFilter === 'read:unread') {
                $filteredQuery->whereNull('tb_disposisi_detail.dilihat_penerima_at');
            } elseif ($actionFilter === 'read:read') {
                $filteredQuery->whereNotNull('tb_disposisi_detail.dilihat_penerima_at');
            } elseif ($actionFilter === 'disposition:done') {
                $filteredQuery->whereRaw($followUpSql);
            } elseif ($actionFilter === 'disposition:undone') {
                $filteredQuery->whereRaw("NOT ({$followUpSql})");
            }
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        // Include priority_group and is_responded_flag
        $filteredQuery->selectRaw("{$prioritySql} AS priority_group")
            ->selectRaw("({$followUpSql}) AS is_responded_flag");

        // Ordering
        $columnIndex = $request->input('order.0.column');
        $columnDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($columnIndex !== null && $columnIndex !== '') {
            $colIdx = (int) $columnIndex;
            if ($colIdx === 0) {
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderBy('tb_disposisi_detail.tanggal', $columnDir)
                    ->orderBy('tb_disposisi_detail.id_detail', $columnDir);
            } elseif ($colIdx === 1) {
                $filteredQuery->leftJoin('tb_disposisi_memo as dm_order', 'dm_order.id_disposisi_memo', '=', 'tb_disposisi_detail.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_order', 'm_order.id_memo', '=', 'dm_order.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderBy('m_order.nomor_memo', $columnDir)
                    ->orderBy('tb_disposisi_detail.id_detail', $columnDir);
            } elseif ($colIdx === 3) {
                $filteredQuery->leftJoin('tb_disposisi_memo as dm_order', 'dm_order.id_disposisi_memo', '=', 'tb_disposisi_detail.disposisi_memo_id')
                    ->leftJoin('tb_memo as m_order', 'm_order.id_memo', '=', 'dm_order.memo_id')
                    ->orderBy('priority_group', 'asc')
                    ->orderBy('m_order.perihal', $columnDir)
                    ->orderBy('tb_disposisi_detail.id_detail', $columnDir);
            } else {
                $filteredQuery->orderBy('priority_group', 'asc')
                    ->orderByDesc('tb_disposisi_detail.tanggal')
                    ->orderByDesc('tb_disposisi_detail.created_at')
                    ->orderByDesc('tb_disposisi_detail.id_detail');
            }
        } else {
            $filteredQuery->orderBy('priority_group', 'asc')
                ->orderByDesc('tb_disposisi_detail.tanggal')
                ->orderByDesc('tb_disposisi_detail.created_at')
                ->orderByDesc('tb_disposisi_detail.id_detail');
        }

        // Pagination (hanya bila dipanggil via AJAX / diminta paginasi)
        $start = 0;
        $length = 10;
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $details = $filteredQuery
            ->with([
                'disposisiMemo.memo',
                'dari.jabatan',
                'dari.jabatanAssignments.assignmentType',
                'dari.jabatanAssignments.jabatan',
                'kepada.jabatan',
                'kepada.jabatanAssignments.assignmentType',
                'kepada.jabatanAssignments.jabatan',
                'perintah',
            ])
            ->get();

        foreach ($details as $detail) {
            foreach ([$detail->dari, $detail->kepada] as $karyawan) {
                if (! $karyawan) {
                    continue;
                }

                $assignment = $this->preferredActiveAssignment(
                    $karyawan->jabatanAssignments
                        ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                        ->values()
                );

                $karyawan->setRelation('activeAssignment', $assignment);
            }
        }

        $data = $details->map(function (DisposisiDetail $d) use ($user, $userId, $allowedRecipientIds, $isSekretaris): array {
            $dateFormatted = filled($d->tanggal) ? Carbon::parse($d->tanggal)->format('d-m-Y') : '-';
            $dateHtml = '<span class="disposisi-masuk-date-text">' . e($dateFormatted) . '</span>';

            $memoNumber = $d->disposisiMemo?->memo?->nomor_memo ?? '-';
            $numberHtml = '<div class="disposisi-masuk-number-text disposisi-masuk-text-clamp-2" title="' . e($memoNumber) . '">' . e($memoNumber) . '</div>';

            $refDate = $d->tanggal ?? $d->disposisiMemo?->tanggal_mulai ?? $d->disposisiMemo?->memo?->tanggal_memo ?? $d->created_at;

            $dariJabatan = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $d->dari,
                assignment: $d->dari?->activeAssignment,
                snapshotLabel: $d->dari_jabatan_snapshot,
                referenceDate: $refDate
            );
            if ($dariJabatan === '' || $dariJabatan === '-') {
                $dariAssignment = trim((string) ($d->dari?->activeAssignment?->displayJabatanLabel() ?? ''));
                $dariJabatan = $dariAssignment !== ''
                    ? $dariAssignment
                    : ($d->dari_jabatan_snapshot ?: ($d->dari?->jabatan?->nama_jabatan ?: ($d->dari?->nama_karyawan ?? '-')));
            }
            $fromHtml = '<span class="disposisi-masuk-from-role">' . e($dariJabatan) . '</span>';

            $perihal = $d->disposisiMemo?->memo?->perihal ?? '-';
            $subjectHtml = '<div class="disposisi-masuk-subject-text" title="' . e($perihal) . '">' . e($perihal) . '</div>';

            $incomingRecipientSnapshot = is_array($d->kepada_assignment_snapshot)
                ? $d->kepada_assignment_snapshot
                : [];
            $incomingRecipientLabel = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $d->kepada,
                assignment: $d->kepada?->activeAssignment,
                snapshotLabel: data_get($incomingRecipientSnapshot, 'display_label') ?: $d->kepada_jabatan_snapshot,
                referenceDate: $refDate
            );
            if ($incomingRecipientLabel === '' || $incomingRecipientLabel === '-') {
                $incomingRecipientLabel = trim((string) (
                    $d->kepada?->activeAssignment?->displayJabatanLabel()
                    ?: data_get($incomingRecipientSnapshot, 'display_label')
                    ?: $d->kepada_jabatan_snapshot
                    ?: $d->kepada?->jabatan?->nama_jabatan
                    ?: $d->kepada?->nama_karyawan
                    ?: '-'
                ));
            }
            $recipientHtml = '<div class="disposisi-masuk-recipient-text" title="' . e($incomingRecipientLabel) . '">' . e($incomingRecipientLabel) . '</div>';

            $isRead = $d->dilihat_penerima_at !== null;
            $isResponded = (bool) ($d->is_responded_flag ?? false);
            $isSecretaryMonitoring = $isSekretaris
                && (int) $d->kepada_id !== (int) $userId
                && in_array((int) $d->kepada_id, $allowedRecipientIds, true);
            $canCreateFollowUp = ! $isResponded
                && ! $isSecretaryMonitoring
                && (int) $userId === (int) $d->kepada_id
                && (string) ($d->disposisiMemo?->status ?? '') === 'aktif'
                && (string) ($d->disposisiMemo?->memo?->status_memo ?? '') === Memo::STATUS_SELESAI;
            $disposisiSource = in_array(
                (string) ($d->disposisiMemo?->source ?? ''),
                ['masuk', 'tembusan'],
                true
            ) ? $d->disposisiMemo->source : 'masuk';

            $eyeClass = $isRead ? 'is-read' : 'is-unread';
            $eyeTitle = $isRead ? 'Lihat detail disposisi' : 'Lihat dan tandai dibaca';
            $showUrl = route('memorandum.disposisi.detail.show', ['detailId' => $d->id_detail, 'context' => 'masuk']);
            $eyeBtn = '<a href="' . $showUrl . '" class="btn btn-sm disposisi-masuk-indicator ' . $eyeClass . '" title="' . $eyeTitle . '" aria-label="' . $eyeTitle . '"><i class="fas fa-eye"></i></a>';

            if ($isResponded) {
                $modalUrl = route('memorandum.disposisi.masuk.modal-followup', $d->id_detail);
                $replyBtn = '<button type="button" class="btn btn-sm disposisi-masuk-indicator is-done btn-show-disposisi-masuk-followup" data-detail-id="' . $d->id_detail . '" data-url="' . $modalUrl . '" title="Disposisi lanjutan sudah dibuat" aria-label="Disposisi lanjutan sudah dibuat"><i class="fas fa-reply"></i></button>';
            } elseif ($canCreateFollowUp) {
                $createUrl = route('memorandum.disposisi.memo.create', [
                    'memoId' => $d->disposisiMemo?->memo_id,
                    'source' => $disposisiSource,
                    'from' => $disposisiSource === 'tembusan' ? 'tembusan_disposisi' : 'disposisi_masuk',
                ]);
                $replyBtn = '<a href="' . $createUrl . '" class="btn btn-sm disposisi-masuk-indicator is-pending" title="Buat disposisi lanjutan" aria-label="Buat disposisi lanjutan"><i class="fas fa-reply"></i></a>';
            } else {
                $replyBtn = '<a href="' . $showUrl . '" class="btn btn-sm disposisi-masuk-indicator is-pending" title="Lihat detail disposisi" aria-label="Lihat detail disposisi"><i class="fas fa-reply"></i></a>';
            }

            $printUrl = route('memorandum.disposisi.detail.cetak-memo', $d->id_detail);
            $printBtn = '<a href="' . $printUrl . '" class="btn btn-sm btn-outline-primary disposisi-masuk-detail-button" title="Unduh PDF memorandum" aria-label="Unduh PDF memorandum" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

            $actionHtml = '<div class="disposisi-masuk-action-icons justify-content-center">' . $eyeBtn . $replyBtn . $printBtn . '</div>';

            return [
                'date' => $dateHtml,
                'date_raw' => filled($d->tanggal) ? Carbon::parse($d->tanggal)->format('Y-m-d') : ($d->created_at ? Carbon::parse($d->created_at)->format('Y-m-d') : ''),
                'date_order' => filled($d->tanggal) ? Carbon::parse($d->tanggal)->format('Y-m-d') : ($d->created_at ? Carbon::parse($d->created_at)->format('Y-m-d') : ''),
                'number' => $numberHtml,
                'from' => $fromHtml,
                'subject' => $subjectHtml,
                'recipient' => $recipientHtml,
                'action' => $actionHtml,
                'read_status' => $isRead ? 'read' : 'unread',
                'disposition_status' => $isResponded ? 'done' : 'undone',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function modalFollowUp(int $detailId): View
    {
        $detail = $this->loadDetailForViewer($detailId);
        $followUpHeader = $this->findFollowUpDispositionForDetail($detail);
        $followUpPenerimaLabels = $this->followUpRecipientLabels($followUpHeader);
        $followUpPenerimaPreview = $followUpPenerimaLabels->take(3);
        $followUpPenerimaSisa = max($followUpPenerimaLabels->count() - $followUpPenerimaPreview->count(), 0);

        return view('memorandum.disposisi.masuk.partials.modal-followup-content', compact(
            'detail',
            'followUpHeader',
            'followUpPenerimaPreview',
            'followUpPenerimaSisa'
        ));
    }

    public function exportMasukExcel()
    {
        $details = $this->incomingDisposisiDetailsForCurrentUser();
        $rows = $details->map(function ($detail): array {
            $tanggal = filled($detail->tanggal) ? $detail->tanggal->format('d/m/Y') : '-';
            $nomorMemo = $detail->disposisiMemo?->memo?->nomor_memo ?? '-';
            $dari = $detail->dari?->nama_karyawan ?? '-';
            $perihal = $detail->disposisiMemo?->memo?->perihal ?? '-';
            $kepada = (string) max(1, (int) ($detail->disposisiMemo?->detail?->count() ?? 1)).' Penerima';

            return [$tanggal, $nomorMemo, $dari, $perihal, $kepada];
        })->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Dari', 'Perihal', 'Kepada']), 'disposisi_memo_masuk_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportMasukPdf(): Response
    {
        $details = $this->incomingDisposisiDetailsForCurrentUser();

        $pdf = Pdf::loadView('memorandum.disposisi.masuk.export-pdf', compact('details'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('disposisi_memo_masuk.pdf');
    }

    /**
     * Daftar disposisi yang dibuat / dikirim oleh user yang sedang login.
     */
    public function keluar(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->keluarDataTablesJson($request);
        }

        $initialData = $this->buildKeluarData($request, false);

        return view('memorandum.disposisi.keluar.index', [
            'initialRows' => $initialData['data'] ?? [],
            'recordsTotal' => $initialData['recordsTotal'] ?? 0,
            'recordsFiltered' => $initialData['recordsFiltered'] ?? 0,
        ]);
    }

    public function keluarDataTablesJson(Request $request): JsonResponse
    {
        return response()->json($this->buildKeluarData($request));
    }

    private function outgoingDisposisiStatusReadSql(): string
    {
        return "CASE
            WHEN EXISTS (SELECT 1 FROM tb_disposisi_detail AS dd_chk WHERE dd_chk.disposisi_memo_id = tb_disposisi_memo.id_disposisi_memo) THEN
                CASE WHEN NOT EXISTS (
                    SELECT 1 FROM tb_disposisi_detail AS dd_unread
                    WHERE dd_unread.disposisi_memo_id = tb_disposisi_memo.id_disposisi_memo
                      AND dd_unread.dilihat_penerima_at IS NULL
                ) THEN 1 ELSE 0 END
            WHEN EXISTS (SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_chk WHERE tdm_chk.disposisi_memo_id = tb_disposisi_memo.id_disposisi_memo) THEN
                CASE WHEN NOT EXISTS (
                    SELECT 1 FROM tb_tembusan_disposisi_memo AS tdm_unread
                    WHERE tdm_unread.disposisi_memo_id = tb_disposisi_memo.id_disposisi_memo
                      AND tdm_unread.dilihat_tembusan_at IS NULL
                ) THEN 1 ELSE 0 END
            ELSE 0
        END";
    }

    public function buildKeluarData(Request $request, ?bool $paginate = null): array
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $atasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $atasanAssignmentIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorAssignmentIds() : [];

        $allowedActorIds = array_values(array_unique(array_filter(array_merge(
            [$userId],
            $atasanIds
        ))));

        $userAssignmentIds = $this->allUserAssignmentIds($user);

        $allowedAssignmentIds = array_values(array_unique(array_filter([
            ...$userAssignmentIds,
            ...$atasanAssignmentIds,
        ])));

        $currentJabatanId = (int) ($user->currentAssignment?->jabatan_id ?? 0);

        $baseQuery = DisposisiMemo::query()
            ->select('tb_disposisi_memo.*')
            ->where('tb_disposisi_memo.source', DisposisiMemo::SOURCE_MASUK);

        if (! $user->isSuperAdmin()) {
            $baseQuery->whereIn('tb_disposisi_memo.dibuat_oleh', $allowedActorIds);

            $baseQuery->where(function ($q) use ($allowedAssignmentIds, $currentJabatanId) {
                if (! empty($allowedAssignmentIds)) {
                    $q->where(function ($hasAssignment) use ($allowedAssignmentIds) {
                        $hasAssignment->whereNotNull('tb_disposisi_memo.assignment_snapshot')
                            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) IS NOT NULL")
                            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) != ''")
                            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) != '0'")
                            ->whereIn(
                                DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"),
                                $allowedAssignmentIds
                            );
                    });
                } else {
                    $q->whereRaw('0 = 1');
                }

                $q->orWhere(function ($legacy) use ($currentJabatanId) {
                    $legacy->where(function ($noAssignment) {
                        $noAssignment->whereNull('tb_disposisi_memo.assignment_snapshot')
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) IS NULL")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) = ''")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) = '0'")
                            ->orWhereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.assignment_id')) AS UNSIGNED) <= 0");
                    });

                    if ($currentJabatanId > 0) {
                        $legacy->where(function ($j) use ($currentJabatanId) {
                            $j->whereNull('tb_disposisi_memo.dibuat_oleh_jabatan_id')
                                ->orWhere('tb_disposisi_memo.dibuat_oleh_jabatan_id', '<=', 0)
                                ->orWhere('tb_disposisi_memo.dibuat_oleh_jabatan_id', $currentJabatanId);
                        });
                    } else {
                        $legacy->where(function ($j) {
                            $j->whereNull('tb_disposisi_memo.dibuat_oleh_jabatan_id')
                                ->orWhere('tb_disposisi_memo.dibuat_oleh_jabatan_id', '<=', 0);
                        });
                    }
                });
            });
        }

        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = clone $baseQuery;

        // Date period filtering
        $datePeriod = trim((string) $request->input('date_period', ''));
        $startDate  = trim((string) $request->input('start_date', ''));
        $endDate    = trim((string) $request->input('end_date', ''));
        DatePeriodFilterHelper::applyToQuery($filteredQuery, 'tb_disposisi_memo.tanggal_mulai', $datePeriod, $startDate, $endDate);

        $searchValue = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('tb_disposisi_memo.tanggal_mulai', 'like', "%{$searchValue}%")
                    ->orWhereHas('memo', function ($m) use ($searchValue) {
                        $m->where('nomor_memo', 'like', "%{$searchValue}%")
                            ->orWhere('perihal', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('pembuat', function ($p) use ($searchValue) {
                        $p->where('nama_karyawan', 'like', "%{$searchValue}%")
                            ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                    })
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_memo.assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"])
                    ->orWhereHas('detail', function ($d) use ($searchValue) {
                        $d->whereHas('kepada', function ($k) use ($searchValue) {
                            $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                                ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                        })
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"]);
                    })
                    ->orWhereHas('tembusanDisposisiMemo', function ($t) use ($searchValue) {
                        $t->whereHas('karyawan', function ($k) use ($searchValue) {
                            $k->where('nama_karyawan', 'like', "%{$searchValue}%")
                                ->orWhereHas('jabatan', fn ($j) => $j->where('nama_jabatan', 'like', "%{$searchValue}%"));
                        })
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_tembusan_disposisi_memo.assignment_snapshot, '$.display_label')) LIKE ?", ["%{$searchValue}%"]);
                    });
            });
        }

        $readSql = $this->outgoingDisposisiStatusReadSql();
        $actionFilter = trim((string) $request->input('action_filter', ''));
        if ($actionFilter === 'read:unread') {
            $filteredQuery->whereRaw("({$readSql}) = 0");
        } elseif ($actionFilter === 'read:read') {
            $filteredQuery->whereRaw("({$readSql}) = 1");
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        switch ($orderColumnIndex) {
            case 0:
                $filteredQuery
                    ->orderBy('tb_disposisi_memo.tanggal_mulai', $orderDirection)
                    ->orderBy('tb_disposisi_memo.created_at', $orderDirection);
                break;
            case 1:
                $filteredQuery
                    ->orderBy('tb_disposisi_memo.dibuat_oleh', $orderDirection)
                    ->orderBy('tb_disposisi_memo.id_disposisi_memo', $orderDirection);
                break;
            case 2:
                $filteredQuery
                    ->leftJoin('tb_memo as m_sort', 'm_sort.id_memo', '=', 'tb_disposisi_memo.memo_id')
                    ->orderBy('m_sort.perihal', $orderDirection)
                    ->select('tb_disposisi_memo.*');
                break;
            case 4:
                $filteredQuery
                    ->orderByRaw("({$readSql}) {$orderDirection}")
                    ->orderBy('tb_disposisi_memo.tanggal_mulai', 'desc');
                break;
            default:
                $filteredQuery
                    ->orderByDesc('tb_disposisi_memo.tanggal_mulai')
                    ->orderByDesc('tb_disposisi_memo.created_at');
                break;
        }

        // Pagination (hanya bila dipanggil via AJAX / diminta paginasi)
        $start = 0;
        $length = 10;
        $paginate = $paginate ?? ($request->ajax() || $request->wantsJson());
        if ($paginate) {
            $start = max((int) $request->input('start', 0), 0);
            $length = (int) $request->input('length', 10);
            if ($length < 1 || $length > 100) {
                $length = 10;
            }
            $filteredQuery->skip($start)->take($length);
        }

        $disposisiList = $filteredQuery
            ->with([
                'memo',
                'pembuat.jabatan',
                'pembuat.jabatanAssignments.assignmentType',
                'pembuat.jabatanAssignments.jabatan',
                'detail.kepada.jabatan',
                'detail.kepada.jabatanAssignments.assignmentType',
                'detail.kepada.jabatanAssignments.jabatan',
                'detail.perintah',
                'tembusanDisposisiMemo.karyawan.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.assignment.assignmentType',
                'tembusanDisposisiMemo.assignment.jabatan',
            ])
            ->get();

        $karyawanList = $disposisiList->flatMap(function (DisposisiMemo $dm) {
            return collect([$dm->pembuat])
                ->merge($dm->detail->pluck('kepada'))
                ->merge($dm->tembusanDisposisiMemo->pluck('karyawan'));
        })->filter()->unique(fn (Karyawan $k): int => (int) $k->id_karyawan);

        $karyawanList->each(function (Karyawan $karyawan): void {
            $assignment = $this->preferredActiveAssignment(
                $karyawan->jabatanAssignments
                    ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                    ->values()
            );

            if ($assignment instanceof JabatanAssignment) {
                $karyawan->setRelation('activeAssignment', $assignment);
            }
        });

        $data = $disposisiList->map(function (DisposisiMemo $dm): array {
            $detailRows = $dm->detail ?? collect([]);

            $refDate = $detailRows->first()?->tanggal ?? $dm->tanggal_mulai ?? $dm->memo?->tanggal_memo ?? $dm->created_at;

            $recipientLabels = $detailRows
                ->map(function ($detail) use ($refDate) {
                    $detailRefDate = $detail->tanggal ?? $refDate;
                    $resolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                        karyawan: $detail->kepada,
                        assignment: $detail->kepada?->activeAssignment,
                        snapshotLabel: data_get($detail->kepada_assignment_snapshot, 'display_label') ?: $detail->kepada_jabatan_snapshot,
                        referenceDate: $detailRefDate
                    );

                    if ($resolved !== '' && $resolved !== '-') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $resolved) ?: $resolved;
                    }

                    $assignmentLabel = trim((string) ($detail->kepada?->activeAssignment?->displayJabatanLabel() ?? ''));
                    if ($assignmentLabel !== '') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $assignmentLabel) ?: $assignmentLabel;
                    }

                    $snapshotLabel = trim((string) data_get($detail->kepada_assignment_snapshot, 'display_label', ''));
                    if ($snapshotLabel !== '') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $snapshotLabel) ?: $snapshotLabel;
                    }

                    $jabatanSnapshot = trim((string) ($detail->kepada_jabatan_snapshot ?? ''));
                    if ($jabatanSnapshot !== '') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $jabatanSnapshot) ?: $jabatanSnapshot;
                    }

                    $namaJabatan = trim((string) ($detail->kepada?->jabatan?->nama_jabatan ?? ''));
                    if ($namaJabatan !== '') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $namaJabatan) ?: $namaJabatan;
                    }

                    $namaKaryawan = trim((string) ($detail->kepada?->nama_karyawan ?? ''));
                    if ($namaKaryawan !== '') {
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $namaKaryawan) ?: $namaKaryawan;
                    }

                    return '-';
                })
                ->filter(fn ($label): bool => trim((string) $label) !== '')
                ->values();

            if ($recipientLabels->isEmpty()) {
                $recipientLabels = ($dm->tembusanDisposisiMemo ?? collect([]))
                    ->map(function (TembusanDisposisiMemo $tembusan) use ($refDate): string {
                        $resolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                            karyawan: $tembusan->karyawan,
                            assignment: $tembusan->assignment,
                            snapshotLabel: data_get($tembusan->assignment_snapshot, 'display_label') ?: $tembusan->jabatan_snapshot,
                            referenceDate: $refDate
                        );

                        if ($resolved !== '' && $resolved !== '-') {
                            return preg_replace('/^\s*\d+[.)]\s*/', '', $resolved) ?: $resolved;
                        }

                        $label = trim($tembusan->assignmentDisplayLabel());
                        return preg_replace('/^\s*\d+[.)]\s*/', '', $label) ?: '-';
                    })
                    ->filter(fn ($label): bool => trim((string) $label) !== '')
                    ->values();
            }

            $dariResolved = TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $dm->pembuat,
                assignment: $dm->pembuat?->activeAssignment,
                snapshotLabel: data_get($dm->assignment_snapshot, 'display_label') ?: $dm->jabatan_snapshot,
                referenceDate: $refDate
            );

            if ($dariResolved !== '' && $dariResolved !== '-') {
                $dariJabatanLabel = $dariResolved;
            } else {
                $dariAssignmentLabel = trim((string) data_get($dm->assignment_snapshot, 'display_label', ''))
                    ?: trim((string) ($dm->jabatan_snapshot ?? ''));
                $dariAssignmentLabel = $dariAssignmentLabel !== ''
                    ? $dariAssignmentLabel
                    : trim((string) ($dm->pembuat?->activeAssignment?->displayJabatanLabel() ?? ''));
                $dariAliasJabatan = trim((string) ($dm->pembuat?->jabatan?->alias_jabatan ?? ''));
                $dariJabatan = trim((string) ($dm->pembuat?->jabatan?->nama_jabatan ?? ''));
                $dariJabatanLabel = $dariAssignmentLabel !== ''
                    ? $dariAssignmentLabel
                    : ($dariAliasJabatan !== '' ? $dariAliasJabatan : $dariJabatan);
                $dariJabatanLabel = $dariJabatanLabel !== '' ? $dariJabatanLabel : '-';
            }

            $perihal = $dm->memo?->perihal ?? '-';
            $perihalRingkas = Str::limit($perihal, 40);
            $tanggalRow = $detailRows->first()?->tanggal ?? $dm->tanggal_mulai ?? $dm->memo?->tanggal_memo ?? null;
            $tanggalRowOrder = $tanggalRow
                ? Carbon::parse($tanggalRow)->format('Y-m-d H:i:s')
                : '';
            $tanggalRowLabel = $tanggalRow
                ? Carbon::parse($tanggalRow)->format('d-m-Y')
                : '-';

            $isRead = $detailRows->isNotEmpty()
                ? $detailRows->every(fn ($detail): bool => $detail->dilihat_penerima_at !== null)
                : ($dm->tembusanDisposisiMemo->isNotEmpty()
                    && $dm->tembusanDisposisiMemo->every(
                        fn ($tembusan): bool => $tembusan->dilihat_tembusan_at !== null
                    ));

            $statusLabel = $isRead ? 'Selesai' : 'Belum Dibaca';
            $statusClass = $isRead ? 'is-done' : 'is-cancelled';

            $dateHtml = '<span class="disposisi-keluar-date-text">' . e($tanggalRowLabel) . '</span>';
            $fromHtml = '<span class="disposisi-keluar-number-text disposisi-keluar-sender-stack" title="' . e($dariJabatanLabel) . '"><span class="disposisi-keluar-sender-jabatan">' . e($dariJabatanLabel) . '</span></span>';
            $subjectHtml = '<div class="disposisi-keluar-subject-text disposisi-keluar-text-clamp-3" title="' . e($perihal) . '">' . e($perihalRingkas) . '</div>';

            if ($recipientLabels->isNotEmpty()) {
                $count = $recipientLabels->count();
                if ($count > 1) {
                    $visibleLabels = $recipientLabels->take(3);
                    $recipientItems = $visibleLabels->map(fn ($r) => '<li>' . e($r) . '</li>')->implode('');
                    $recipientHtml = '<ol class="disposisi-keluar-recipient-list mb-0 pl-3">' . $recipientItems . '</ol>';
                    if ($count > 3) {
                        $recipientHtml .= '<span class="text-muted font-italic mt-1 d-block">+' . ($count - 3) . ' lainnya</span>';
                    }
                } else {
                    $recipientHtml = e($recipientLabels->first());
                }
            } else {
                $recipientHtml = '<span class="disposisi-keluar-recipient-text text-muted">Belum ada tujuan</span>';
            }

            $statusHtml = '<span class="disposisi-keluar-status-badge ' . $statusClass . '">' . $statusLabel . '</span>';

            $actionHtml = '';
            if ($dm->memo) {
                $eyeUrl = route('memorandum.disposisi.keluar.show', ['id' => $dm->memo->id_memo, 'disposisi_memo_id' => $dm->id_disposisi_memo]);
                $eyeIndicatorClass = $isRead ? 'is-active' : 'is-cancelled';
                $eyeTitle = $isRead ? 'Lihat detail disposisi' : 'Lihat dan tandai dibaca';
                $eyeBtn = '<a href="' . $eyeUrl . '" class="btn btn-sm disposisi-keluar-indicator ' . $eyeIndicatorClass . '" title="' . $eyeTitle . '" aria-label="' . $eyeTitle . '"><i class="fas fa-eye"></i></a>';

                if ($detailRows->isNotEmpty()) {
                    $firstDetail = $detailRows->first();
                    $historyUrl = route('memorandum.disposisi.detail.history', $firstDetail->id_detail);
                    $historyBtn = '<a href="' . $historyUrl . '" class="btn btn-sm disposisi-keluar-indicator ' . $eyeIndicatorClass . '" title="Lihat riwayat disposisi" aria-label="Lihat riwayat disposisi"><i class="fas fa-share-square"></i></a>';

                    $printUrl = route('memorandum.disposisi.detail.cetak-memo', $firstDetail->id_detail);
                    $printBtn = '<a href="' . $printUrl . '" class="btn btn-sm btn-outline-primary disposisi-keluar-detail-button" title="Unduh PDF memorandum" aria-label="Unduh PDF memorandum" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

                    $actionHtml = '<div class="disposisi-keluar-action-icons justify-content-center">' . $eyeBtn . $historyBtn . $printBtn . '</div>';
                } else {
                    $mutedBtn = '<span class="btn btn-sm disposisi-keluar-indicator is-muted" title="Tidak ada bawahan untuk disposisi lanjutan" aria-label="Tidak ada bawahan untuk disposisi lanjutan"><i class="fas fa-reply"></i></span>';
                    $printUrl = route('kotakproses.memorandum.cetak', $dm->memo->id_memo);
                    $printBtn = '<a href="' . $printUrl . '" class="btn btn-sm btn-outline-primary disposisi-keluar-detail-button" title="Unduh PDF memorandum" aria-label="Unduh PDF memorandum" target="_blank" rel="noopener"><i class="fas fa-download"></i></a>';

                    $actionHtml = '<div class="disposisi-keluar-action-icons justify-content-center">' . $eyeBtn . $mutedBtn . $printBtn . '</div>';
                }
            }

            return [
                'date' => $dateHtml,
                'date_order' => $tanggalRowOrder,
                'date_raw' => $tanggalRowOrder,
                'from' => $fromHtml,
                'subject' => $subjectHtml,
                'recipient' => $recipientHtml,
                'status' => $statusHtml,
                'action' => $actionHtml,
                'read_status' => $isRead ? 'read' : 'unread',
            ];
        });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function exportKeluarExcel()
    {
        $disposisiList = $this->outgoingDisposisiForCurrentUser();
        $rows = $disposisiList->flatMap(function ($dm) {
            if ($dm->detail->isEmpty()) {
                $tanggal = $dm->tanggal_mulai ?? $dm->memo?->tanggal_memo ?? null;

                return [[
                    filled($tanggal) ? \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') : '-',
                    $dm->memo?->nomor_memo ?? '-',
                    $dm->memo?->perihal ?? '-',
                    'Belum ada penerima',
                    'Belum Dibaca',
                ]];
            }

            return $dm->detail->map(function ($detail) use ($dm): array {
                $isRead = $detail->dilihat_penerima_at !== null;
                $tanggal = $detail->tanggal
                    ?? $dm->tanggal_mulai
                    ?? $dm->memo?->tanggal_memo
                    ?? null;

                return [
                    filled($tanggal) ? \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') : '-',
                    $dm->memo?->nomor_memo ?? '-',
                    $dm->memo?->perihal ?? '-',
                    (string) max(1, (int) ($dm->detail?->count() ?? 1)).' Penerima',
                    $isRead ? 'Selesai' : 'Belum Dibaca',
                ];
            })->all();
        })->values()->all();

        return Excel::download(new ArrayExport($rows, ['Tanggal', 'Nomor Memo', 'Perihal', 'Penerima Disposisi', 'Status']), 'disposisi_memo_keluar_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportKeluarPdf(): Response
    {
        $disposisiList = $this->outgoingDisposisiForCurrentUser();

        $pdf = Pdf::loadView('memorandum.disposisi.keluar.export-pdf', compact('disposisiList'))
            ->setPaper('A4', 'landscape');

        return $pdf->stream('disposisi_memo_keluar.pdf');
    }

    /**
     * Detail disposisi untuk penerima/pengirim yang terlibat.
     */
    public function showDetail(Request $request, int $detailId): View
    {
        $detail = $this->loadDetailForViewer($detailId);
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;
        $context = (string) $request->query('context', '');
        $isRecipient = (int) $detail->kepada_id === $userId;
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        $userAssignmentIds = $this->allUserAssignmentIds($user);
        $senderAssignmentId = (int) data_get(
            $detail->dari_assignment_snapshot,
            'assignment_id',
            data_get($detail->disposisiMemo?->assignment_snapshot, 'assignment_id', 0)
        );
        $isCurrentSenderAssignment = $currentAssignmentId <= 0
            || ($senderAssignmentId > 0 && in_array($senderAssignmentId, $userAssignmentIds, true));
        $isSender = $isCurrentSenderAssignment && ((int) $detail->dari_id === $userId
            || (int) ($detail->disposisiMemo?->dibuat_oleh ?? 0) === $userId);

        $view = 'memorandum.disposisi.masuk.show';
        if ($context === 'keluar' || (! $isRecipient && $isSender)) {
            $view = 'memorandum.disposisi.keluar.show';
        }

        $isNotaDinasDoc = $this->isNotaDinasContext() || ($detail->disposisiMemo?->memo?->isNotaDinas() ?? false);

        return view($view, compact('detail', 'isNotaDinasDoc'));
    }

    /**
     * Cetak history disposisi menggunakan template PDF existing.
     */
    public function printHistory(int $detailId): Response
    {
        $detail = $this->loadDetailForViewer($detailId);
        $memo = $detail->disposisiMemo?->memo;

        abort_if(! $memo, 404);

        $memo->loadMissing([
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'penandatangan.karyawan.jabatan',
            'penandatangan.karyawan.jabatanAssignments.assignmentType',
            'penandatangan.karyawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
        ]);

        $historyScope = (string) request()->query('history_scope', 'memo');
        $history = $historyScope === 'header'
            ? $this->prepareMemoDisposisiHistory($memo, (int) $detail->disposisi_memo_id)
            : $this->prepareMemoDisposisiHistory($memo);

        $pdf = Pdf::loadView(
            'kotakproses.memorandum.pdf.history-disposisi',
            compact('memo', 'history')
        );

        $filename = "history_disposisi_{$memo->id_memo}.pdf";

        try {
            $this->persistHistoryDisposisiPdf($memo, $pdf->output());
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan salinan PDF history disposisi memorandum dari detail disposisi.', [
                'memo_id' => $memo->id_memo,
                'detail_id' => $detailId,
                'exception' => $exception,
            ]);
        }

        return $pdf->stream($filename);
    }

    private function persistHistoryDisposisiPdf(Memo $memo, string $pdfContent): void
    {
        $filename = "history_disposisi_{$memo->id_memo}.pdf";
        $directory = $memo->isNotaDinas()
            ? StoragePathService::targetNotaDinasFinalDirectory((int) $memo->id_memo).'/disposisi'
            : StoragePathService::targetMemorandumFinalDirectory((int) $memo->id_memo).'/disposisi';
        $relativePath = $directory.'/'.$filename;
        $stored = Storage::disk('public')->put($relativePath, $pdfContent);

        if (! $stored) {
            throw new \RuntimeException('Gagal menyimpan file history disposisi memorandum ke storage.');
        }

        $actorId = Auth::user()?->id_karyawan;

        FileMemo::updateOrCreate(
            [
                'memo_id' => $memo->id_memo,
                'jenis_file' => 'history_disposisi',
            ],
            [
                'nama_file' => $filename,
                'path_file' => $relativePath,
                'mime_type' => 'application/pdf',
                'ukuran_file' => strlen($pdfContent),
                'created_by' => $actorId ? (int) $actorId : null,
            ]
        );
    }

    /**
     * Cetak memo menggunakan template PDF existing.
     */
    public function printMemo(int $detailId): Response
    {
        $detail = $this->loadDetailForViewer($detailId);
        $memo = $detail->disposisiMemo?->memo;

        abort_if(! $memo, 404);

        $memo->loadMissing([
            'pembuat.jabatan',
            'pemeriksaKaryawan.jabatan',
            'penerima.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'approval',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'penandatangan.karyawan.jabatan',
            'penandatanganKaryawan.jabatan',
            'lampiran',
            'disposisiDetail.perintah',
        ]);

        $isNd = $this->isNotaDinasContext() || $memo->isNotaDinas();
        $pdf = Pdf::loadView(
            $isNd ? 'nota_dinas.pdf.cetak_nota_dinas' : 'kotakproses.memorandum.pdf.cetak_memo',
            compact('memo')
        )->setPaper('A4', 'portrait');

        $prefix = $isNd ? 'nota-dinas' : 'memo';
        $filename = $memo->status_memo === 'selesai' && $memo->nomor_memo
            ? $prefix.'-'.str_replace('/', '-', $memo->nomor_memo).'.pdf'
            : $prefix.'-preview.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Tambah entri disposisi detail (mendisposisikan ke seseorang).
     */
    public function storeDetail(Request $request, int $disposisiMemoId)
    {
        $request->validate([
            'kepada_id' => ['required', 'exists:tb_karyawan,id_karyawan'],
            'perintah_id' => ['nullable', 'integer', 'exists:tb_disposisi,id_disposisi'],
            'perintah_disposisi' => ['required_without:perintah_id', 'array', 'min:1'],
            'perintah_disposisi.*' => ['integer', 'exists:tb_disposisi,id_disposisi'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tembusan_disposisi_ids' => ['nullable', 'array'],
            'tembusan_disposisi_ids.*' => ['integer', 'exists:tb_karyawan,id_karyawan'],
            'perintah_tembusan_disposisi' => ['nullable', 'array'],
            'perintah_tembusan_disposisi.*' => ['integer', 'exists:tb_disposisi,id_disposisi'],
        ]);

        $tembusanInputIds = collect($request->input('tembusan_disposisi_ids', []))
            ->filter(fn ($id) => filled($id));
        if (
            $tembusanInputIds->isNotEmpty()
            && collect($request->input('perintah_tembusan_disposisi', []))->filter(fn ($id) => filled($id))->isEmpty()
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'perintah_tembusan_disposisi' => 'Perintah tembusan wajib dipilih jika penerima tembusan diisi.',
            ]);
        }

        $user = Auth::user();
        $userId = $user->id_karyawan;
        $creatorContext = $this->dispositionCreatorContext($user);
        $creatorAssignmentId = (int) ($creatorContext['assignment_id'] ?? 0);

        $disposisiMemo = DisposisiMemo::with('memo')
            ->where('id_disposisi_memo', $disposisiMemoId)
            ->where('dibuat_oleh', $userId)
            ->where('status', 'aktif')
            ->when(! $user->isSuperAdmin() && $creatorAssignmentId > 0, function ($query) use ($creatorAssignmentId): void {
                $query->where(function ($scope) use ($creatorAssignmentId): void {
                    $scope
                        ->whereRaw(
                            "JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) = ?",
                            [(string) $creatorAssignmentId]
                        )
                        ->orWhereNull('assignment_snapshot');
                });
            })
            ->whereHas('memo', function ($query) {
                $query->where('status_memo', Memo::STATUS_SELESAI);
            })
            ->firstOrFail();

        $perintahPayload = $this->resolvePerintahDisposisiPayload($request);
        $perintahTembusanPayload = $this->resolvePerintahDisposisiPayload(
            $request,
            'perintah_tembusan_disposisi',
            $tembusanInputIds->isNotEmpty()
        );
        $tanggalDisposisi = $this->memoDisposisiBusinessDate($disposisiMemo->memo);
        $creatorPayload = $creatorContext['payload'] ?? [];

        if (! is_array($disposisiMemo->assignment_snapshot) || $disposisiMemo->assignment_snapshot === []) {
            $this->fillDispositionCreatorContext($disposisiMemo, $creatorContext);
        } else {
            $creatorPayload = $disposisiMemo->assignment_snapshot;
        }

        $recipient = Karyawan::with([
            'jabatanAssignments.assignmentType',
            'jabatanAssignments.jabatan',
        ])->findOrFail((int) $request->kepada_id);
        $recipientAssignment = $this->preferredActiveAssignment(
            $recipient->jabatanAssignments
                ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                ->values()
        );
        $recipientPayload = $recipientAssignment instanceof JabatanAssignment
            ? app(AssignmentSnapshotService::class)->buildPayload($recipientAssignment)
            : [];

        DisposisiDetail::create([
            'disposisi_memo_id' => $disposisiMemo->id_disposisi_memo,
            'dari_id' => $userId,
            'dari_jabatan_id' => $creatorPayload['jabatan_id_snapshot'] ?? null,
            'dari_nama_snapshot' => $creatorPayload['karyawan_nama_snapshot'] ?? null,
            'dari_jabatan_snapshot' => $creatorPayload['display_label'] ?? ($creatorPayload['jabatan_nama_snapshot'] ?? null),
            'dari_assignment_snapshot' => $creatorPayload,
            'kepada_id' => $request->kepada_id,
            'kepada_jabatan_id' => $recipientPayload['jabatan_id_snapshot'] ?? null,
            'kepada_nama_snapshot' => $recipientPayload['karyawan_nama_snapshot'] ?? null,
            'kepada_jabatan_snapshot' => $recipientPayload['display_label'] ?? ($recipientPayload['jabatan_nama_snapshot'] ?? null),
            'kepada_assignment_snapshot' => $recipientPayload,
            'perintah_id' => $perintahPayload['primary_id'],
            'catatan' => $perintahPayload['catatan_payload'],
            'tanggal' => $tanggalDisposisi,
            'status' => 'didisposisi',
        ]);

        $allowedTembusanRecipients = $this->allowedTembusanListForUser($user)
            ->keyBy('id_karyawan');
        $allowedTembusanIds = $allowedTembusanRecipients
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        $tembusanIds = collect($request->input('tembusan_disposisi_ids', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => in_array($id, $allowedTembusanIds, true))
            ->unique()
            ->values();

        foreach ($tembusanIds as $tembusanId) {
            $tembusanRecipient = $allowedTembusanRecipients->get($tembusanId);
            $tembusanSnapshot = $tembusanRecipient instanceof Karyawan
                ? $this->tembusanRecipientSnapshot($tembusanRecipient)
                : [];

            $tembusanMemoPayload = [
                'perintah_id' => $perintahTembusanPayload['primary_id'],
                'perintah_snapshot' => $perintahTembusanPayload['snapshot_payload'],
            ];

            if (Schema::hasColumn('tb_tembusan_disposisi_memo', 'assignment_id')) {
                $tembusanMemoPayload['assignment_id'] = $tembusanSnapshot['assignment_id'] ?? null;
                $tembusanMemoPayload['jabatan_id'] = $tembusanSnapshot['jabatan_id'] ?? null;
                $tembusanMemoPayload['nama_snapshot'] = $tembusanSnapshot['nama_snapshot'] ?? null;
                $tembusanMemoPayload['jabatan_snapshot'] = $tembusanSnapshot['jabatan_snapshot'] ?? null;
                $tembusanMemoPayload['assignment_snapshot'] = $tembusanSnapshot['assignment_snapshot'] ?? null;
            }

            // Source of truth penerima salinan disposisi memorandum disimpan di tb_tembusan_disposisi_memo.
            TembusanDisposisiMemo::updateOrCreate(
                [
                    'disposisi_memo_id' => $disposisiMemo->id_disposisi_memo,
                    'id_karyawan' => $tembusanId,
                ],
                $tembusanMemoPayload
            );
        }

        $isNd = $this->isNotaDinasContext() || ($disposisiMemo->memo?->isNotaDinas() ?? false);

        return redirect()
            ->route($isNd ? 'nota-dinas.status.show' : 'memorandum.status.show', ['id' => $disposisiMemo->memo_id, 'tab' => 'tab-disposisi'])
            ->with('success', 'Disposisi berhasil dikirim.');
    }

    /**
     * Tandai disposisi detail sebagai selesai oleh penerima.
     */
    public function selesaiDetail(Request $request, int $detailId)
    {
        $request->validate([
            'tanggapan' => ['nullable', 'string', 'max:1000'],
        ]);

        $userId = Auth::user()->id_karyawan;

        $detail = DisposisiDetail::where('id_detail', $detailId)
            ->where('kepada_id', $userId)
            ->whereHas('disposisiMemo', function ($query) {
                $query->where('status', 'aktif')
                    ->whereHas('memo', function ($memoQuery) {
                        $memoQuery->where('status_memo', Memo::STATUS_SELESAI);
                    });
            })
            ->firstOrFail();

        $detail->update([
            'tanggapan' => $request->tanggapan,
        ]);

        return back()->with('success', 'Disposisi berhasil ditandai selesai.');
    }

    /**
     * Batalkan seluruh disposisi memo (header).
     */
    public function batalDisposisi(int $disposisiMemoId)
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $creatorContext = $this->dispositionCreatorContext($user);
        $creatorAssignmentId = (int) ($creatorContext['assignment_id'] ?? 0);

        $disposisiMemo = DisposisiMemo::with('memo')
            ->where('id_disposisi_memo', $disposisiMemoId)
            ->where('dibuat_oleh', $userId)
            ->where('status', 'aktif')
            ->when(! $user->isSuperAdmin() && $creatorAssignmentId > 0, function ($query) use ($creatorAssignmentId): void {
                $query->where(function ($scope) use ($creatorAssignmentId): void {
                    $scope
                        ->whereRaw(
                            "JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) = ?",
                            [(string) $creatorAssignmentId]
                        )
                        ->orWhereNull('assignment_snapshot');
                });
            })
            ->whereHas('memo', function ($query) {
                $query->where('status_memo', Memo::STATUS_SELESAI);
            })
            ->firstOrFail();

        $disposisiMemo->update(['status' => 'batal']);

        return back()->with('success', 'Disposisi berhasil dibatalkan.');
    }

    private function loadDetailForViewer(int $detailId): DisposisiDetail
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $atasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $atasanAssignmentIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorAssignmentIds() : [];

        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);
        $hasActiveAssignment = $userAssignmentId > 0;
        $userAssignmentIds = $hasActiveAssignment ? [$userAssignmentId] : $this->allUserAssignmentIds($user);
        $allowedRecipientIds = array_values(array_unique(array_filter(array_merge(
            [$userId],
            $atasanIds
        ))));
        $allowedRecipientAssignmentIds = array_values(array_unique(array_filter(array_merge(
            $userAssignmentIds,
            $atasanAssignmentIds
        ))));

        $relations = [
            'dari.jabatan',
            'kepada.jabatan',
            'perintah',
            'disposisiMemo.detail.perintah',
            'disposisiMemo.detail.dari.jabatan',
            'disposisiMemo.detail.kepada.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.assignment.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.perintah',
            'disposisiMemo.urgensiDisposisi',
            'disposisiMemo.pembuat.jabatan',
            'disposisiMemo.memo.pembuat.jabatan',
            'disposisiMemo.memo.pemeriksa.karyawan.jabatan',
            'disposisiMemo.memo.penandatangan.karyawan.jabatan',
            'disposisiMemo.memo.pemeriksaKaryawan.jabatan',
            'disposisiMemo.memo.penandatanganKaryawan.jabatan',
            'disposisiMemo.memo.documentActors.assignment.assignmentType',
            'disposisiMemo.memo.documentActors.assignment.jabatan',
            'disposisiMemo.memo.documentActors.assignment.karyawan',
            'disposisiMemo.memo.documentRecipients.assignment.assignmentType',
            'disposisiMemo.memo.documentRecipients.assignment.jabatan',
            'disposisiMemo.memo.documentRecipients.assignment.karyawan',
        ];

        if (Schema::hasTable('tb_memo_penerima')) {
            $relations[] = 'disposisiMemo.memo.penerima.karyawan.jabatan';
        }

        if (Schema::hasTable('tb_memo_approval')) {
            $relations[] = 'disposisiMemo.memo.approval.karyawan.jabatan';
            $relations[] = 'disposisiMemo.memo.approval.karyawan.jabatanAssignments.assignmentType';
            $relations[] = 'disposisiMemo.memo.approval.karyawan.jabatanAssignments.jabatan';
        }

        if (Schema::hasTable('tb_memo_catatan')) {
            $relations[] = 'disposisiMemo.memo.catatan.karyawan.jabatan';
        }

        if (Schema::hasTable('tb_memo_lampiran')) {
            $relations[] = 'disposisiMemo.memo.lampiran';
        }

        $detail = DisposisiDetail::with($relations)->findOrFail($detailId);
        $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
        $recipientAssignmentId = (int) data_get($detail->kepada_assignment_snapshot, 'assignment_id', 0);
        $senderAssignmentId = (int) data_get(
            $detail->dari_assignment_snapshot,
            'assignment_id',
            data_get($detail->disposisiMemo?->assignment_snapshot, 'assignment_id', 0)
        );
        $isCurrentRecipientAssignment = $recipientAssignmentId <= 0
            || $currentAssignmentId <= 0
            || $recipientAssignmentId === $currentAssignmentId
            || in_array($recipientAssignmentId, $allowedRecipientAssignmentIds, true);
        $isCurrentSenderAssignment = $senderAssignmentId <= 0
            || $currentAssignmentId <= 0
            || $senderAssignmentId === $currentAssignmentId
            || in_array($senderAssignmentId, $allowedRecipientAssignmentIds, true);
        $isSekretarisPendampingDisposisiMasuk = $user->isCurrentAssignmentSekretaris()
            && (int) $detail->kepada_id !== (int) $userId
            && in_array((int) $detail->kepada_id, $allowedRecipientIds, true)
            && $isCurrentRecipientAssignment;
        $isSekretarisPendampingDisposisiKeluar = $user->isCurrentAssignmentSekretaris()
            && (int) ($detail->disposisiMemo?->dibuat_oleh ?? 0) !== (int) $userId
            && in_array((int) ($detail->disposisiMemo?->dibuat_oleh ?? 0), $allowedRecipientIds, true)
            && $isCurrentSenderAssignment;

        // Detail Disposisi Memorandum: superadmin, penerima/pengirim disposisi,
        // atau penerima tembusan disposisi pada header yang sama.
        $canView = $user->isSuperAdmin()
            || ((int) $detail->kepada_id === (int) $userId && $isCurrentRecipientAssignment)
            || $isSekretarisPendampingDisposisiMasuk
            // Sekretaris pendamping boleh monitoring Disposisi Keluar atasan.
            // Sekretaris tidak mewakili atasan dan tidak mengubah status baca penerima.
            || $isSekretarisPendampingDisposisiKeluar
            || ((int) $detail->dari_id === (int) $userId && $isCurrentSenderAssignment)
            || ((int) ($detail->disposisiMemo?->dibuat_oleh ?? 0) === (int) $userId && $isCurrentSenderAssignment)
            || ($detail->disposisiMemo?->tembusanDisposisiMemo?->contains(
                fn ($tembusan) => (int) $tembusan->id_karyawan === (int) $userId
            ) ?? false)
            || ($detail->disposisiMemo?->memo?->canBeViewedAsTembusanDisposisiBy($user) ?? false);

        if (! $canView) {
            $this->throwAccessDeniedRedirect(
                $this->disposisiDetailFallbackRoute(),
                'Anda tidak memiliki akses ke memorandum ini.'
            );
        }

        if (
            (int) $detail->kepada_id === (int) $userId
            && $isCurrentRecipientAssignment
            && ! $isSekretarisPendampingDisposisiMasuk
            && ! $user->isCurrentAssignmentSekretaris()
        ) {
            $payload = [];

            if (
                Schema::hasColumn('tb_disposisi_detail', 'dilihat_penerima_at')
                && $detail->dilihat_penerima_at === null
            ) {
                $payload['dilihat_penerima_at'] = now();
            }

            if ($payload !== []) {
                $detail->forceFill($payload)->save();
            }
        }

        $memo = $detail->disposisiMemo?->memo;

        if ($memo && ! Schema::hasTable('tb_memo_penerima')) {
            $memo->setRelation('penerima', collect());
        }

        if ($memo && ! Schema::hasTable('tb_memo_approval')) {
            $memo->setRelation('approval', collect());
        }

        if ($memo && ! Schema::hasTable('tb_memo_catatan')) {
            $memo->setRelation('catatan', collect());
        }

        if ($memo && ! Schema::hasTable('tb_memo_lampiran')) {
            $memo->setRelation('lampiran', collect());
        }

        if ($memo) {
            $historyDetails = $this->prepareMemoDisposisiHistory($memo);
            $memo->setRelation('globalDisposisiHistory', $historyDetails);

            $activeHistoryDetail = $historyDetails->firstWhere('id_detail', $detail->id_detail);
            $followUpHeader = $this->findFollowUpDispositionForDetail($detail);

            $detail->setAttribute(
                'sudah_membuat_disposisi_lanjutan',
                $followUpHeader instanceof DisposisiMemo
            );
            $detail->setAttribute('follow_up_disposisi_memo', $followUpHeader);
            $detail->setAttribute(
                'follow_up_recipient_labels',
                $this->followUpRecipientLabels($followUpHeader)
            );
            $detail->setAttribute(
                'history_read',
                (bool) ($activeHistoryDetail?->history_read ?? ($detail->dilihat_penerima_at !== null))
            );
            $detail->setAttribute(
                'history_disposition_done',
                (bool) ($activeHistoryDetail?->history_disposition_done ?? false)
            );
            $detail->setAttribute(
                'history_responded_at',
                $activeHistoryDetail?->history_responded_at
            );
        } else {
            $detail->setAttribute('sudah_membuat_disposisi_lanjutan', false);
            $detail->setAttribute('history_read', $detail->dilihat_penerima_at !== null);
            $detail->setAttribute(
                'history_disposition_done',
                (string) $detail->status === 'selesai' || filled($detail->tanggapan)
            );
            $detail->setAttribute(
                'history_responded_at',
                $this->resolveHistoryRespondedAt($detail)
            );
        }

        $detail->setAttribute('is_sekretaris_pendamping_disposisi_masuk', $isSekretarisPendampingDisposisiMasuk);

        return $detail;
    }

    public function prepareMemoDisposisiHistory(Memo $memo, ?int $disposisiMemoId = null): Collection
    {
        $history = $memo->disposisiDetail()
            ->with($this->memoDisposisiHistoryRelations())
            ->whereHas('disposisiMemo', function ($query): void {
                $query->where('source', '!=', DisposisiMemo::SOURCE_TEMBUSAN);
            })
            ->when($disposisiMemoId !== null, function ($query) use ($disposisiMemoId) {
                $query->where('disposisi_memo_id', $disposisiMemoId);
            })
            ->orderBy('created_at')
            ->orderBy('id_detail')
            ->get();

        $followUpHeaders = DisposisiMemo::query()
            ->where('memo_id', $memo->id_memo)
            ->where('status', 'aktif')
            ->where(function ($query): void {
                $query
                    ->whereHas('detail')
                    ->orWhereHas('tembusanDisposisiMemo');
            })
            ->with([
                'detail.kepada.jabatan',
                'detail.kepada.jabatanAssignments.assignmentType',
                'detail.kepada.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.assignment.assignmentType',
                'tembusanDisposisiMemo.assignment.jabatan',
            ])
            ->orderByDesc('id_disposisi_memo')
            ->get()
            ->groupBy(function (DisposisiMemo $disposisiMemo): string {
                $assignmentId = (int) data_get($disposisiMemo->assignment_snapshot, 'assignment_id', 0);

                return (int) $disposisiMemo->dibuat_oleh.':'.$assignmentId.':'.(string) $disposisiMemo->source;
            })
            ->map(static fn (Collection $headers): ?DisposisiMemo => $headers->sortByDesc('id_disposisi_memo')->first())
            ->filter()
            ->all();

        return DisposisiDetail::applyPerRowPerintahHistory(
            $history->map(function (DisposisiDetail $historyDetail) use ($followUpHeaders): DisposisiDetail {
                $historyRecipientId = (int) ($historyDetail->kepada_id ?? 0);
                $historyRecipientAssignmentId = (int) data_get($historyDetail->kepada_assignment_snapshot, 'assignment_id', 0);
                $historySource = (string) ($historyDetail->disposisiMemo?->source ?? DisposisiMemo::SOURCE_MASUK);
                $historyFollowUpKey = $historyRecipientId.':'.$historyRecipientAssignmentId.':'.$historySource;
                $historyRead = $historyDetail->dilihat_penerima_at !== null;
                $followUpHeader = $historyRecipientId > 0
                    ? ($followUpHeaders[$historyFollowUpKey]
                        ?? $followUpHeaders[$historyRecipientId.':0:'.$historySource]
                        ?? null)
                    : null;
                $sudahMembuatDisposisiLanjutan = $followUpHeader instanceof DisposisiMemo;

                $historyDetail->setAttribute('history_read', $historyRead);
                $historyDetail->setAttribute(
                    'sudah_membuat_disposisi_lanjutan',
                    $sudahMembuatDisposisiLanjutan
                );
                $historyDetail->setAttribute(
                    'history_disposition_done',
                    $sudahMembuatDisposisiLanjutan
                    || (string) $historyDetail->status === 'selesai'
                    || filled($historyDetail->tanggapan)
                );
                $historyDetail->setAttribute(
                    'history_responded_at',
                    $this->resolveHistoryRespondedAt($historyDetail)
                );
                $historyDetail->setAttribute('follow_up_disposisi_memo', $followUpHeader);
                $historyDetail->setAttribute(
                    'follow_up_recipient_labels',
                    $this->followUpRecipientLabels($followUpHeader)
                );
                $historyDetail->setAttribute(
                    'tembusan_follow_up_rows',
                    $this->memoTembusanFollowUpRows($historyDetail, $followUpHeaders)
                );

                return $historyDetail;
            })
        );
    }

    /**
     * Attach follow-up headers to each CC disposition row without mixing them
     * with the primary recipient's disposition history.
     */
    private function memoTembusanFollowUpRows(DisposisiDetail $historyDetail, array $followUpHeaders): Collection
    {
        $parentHeaderId = (int) ($historyDetail->disposisi_memo_id ?? 0);

        return collect($historyDetail->disposisiMemo?->tembusanDisposisiMemo ?? [])
            ->map(function (TembusanDisposisiMemo $tembusan) use ($followUpHeaders, $parentHeaderId): TembusanDisposisiMemo {
                $employeeId = (int) ($tembusan->id_karyawan ?? 0);
                $assignmentId = (int) ($tembusan->assignment_id ?? 0);
                $jabatanId = (int) ($tembusan->jabatan_id ?? 0);

                $followUpHeader = collect($followUpHeaders)
                    ->filter(function ($candidate) use ($employeeId, $assignmentId, $jabatanId, $parentHeaderId): bool {
                        if (! $candidate instanceof DisposisiMemo
                            || (int) $candidate->dibuat_oleh !== $employeeId
                            || (string) $candidate->source !== DisposisiMemo::SOURCE_TEMBUSAN
                            || (int) $candidate->id_disposisi_memo === $parentHeaderId
                        ) {
                            return false;
                        }

                        $candidateAssignmentId = (int) data_get($candidate->assignment_snapshot, 'assignment_id', 0);

                        if ($assignmentId > 0) {
                            return $candidateAssignmentId === $assignmentId
                                || ($candidateAssignmentId <= 0
                                    && $jabatanId > 0
                                    && (int) $candidate->dibuat_oleh_jabatan_id === $jabatanId);
                        }

                        return $candidateAssignmentId <= 0
                            && ($jabatanId <= 0 || (int) $candidate->dibuat_oleh_jabatan_id === $jabatanId);
                    })
                    ->sortByDesc('id_disposisi_memo')
                    ->first();

                $tembusan->setAttribute('follow_up_disposisi_memo', $followUpHeader);
                $tembusan->setAttribute(
                    'follow_up_disposition_done',
                    $followUpHeader instanceof DisposisiMemo
                );

                return $tembusan;
            })
            ->filter(fn (TembusanDisposisiMemo $tembusan): bool => $tembusan->follow_up_disposisi_memo instanceof DisposisiMemo)
            ->values();
    }

    private function memoDisposisiHistoryRelations(): array
    {
        return [
            'dari.jabatan',
            'dari.jabatanAssignments.assignmentType',
            'dari.jabatanAssignments.jabatan',
            'kepada.jabatan',
            'kepada.jabatanAssignments.assignmentType',
            'kepada.jabatanAssignments.jabatan',
            'perintah',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.assignment.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.perintah',
            'disposisiMemo.urgensiDisposisi',
        ];
    }

    private function resolveHistoryRespondedAt(DisposisiDetail $detail): ?\Illuminate\Support\Carbon
    {
        if (! filled($detail->tanggapan) || ! $detail->updated_at || ! $detail->created_at) {
            return null;
        }

        return $detail->updated_at->gt($detail->created_at)
            ? $detail->updated_at
            : null;
    }

    private function incomingDisposisiDetailsForCurrentUser()
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $atasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $atasanAssignmentIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorAssignmentIds() : [];

        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);
        $hasActiveAssignment = $userAssignmentId > 0;
        $userAssignmentIds = $hasActiveAssignment ? [$userAssignmentId] : $this->allUserAssignmentIds($user);
        $allowedRecipientIds = array_values(array_unique(array_filter(array_merge(
            [$userId],
            $atasanIds
        ))));
        $allowedRecipientAssignmentIds = array_values(array_unique(array_filter(array_merge(
            $userAssignmentIds,
            $atasanAssignmentIds
        ))));

        $followUpSql = $this->incomingDisposisiFollowUpSql();
        $prioritySql = $this->incomingDisposisiPrioritySql();

        $query = DisposisiDetail::query()
            ->select('tb_disposisi_detail.*')
            ->selectRaw("{$prioritySql} AS priority_group")
            ->selectRaw("({$followUpSql}) AS is_responded_flag")
            ->with([
                'disposisiMemo.memo.pembuat.jabatan',
                'dari.jabatan',
                'dari.jabatanAssignments.assignmentType',
                'dari.jabatanAssignments.jabatan',
                'kepada.jabatan',
                'kepada.jabatanAssignments.assignmentType',
                'kepada.jabatanAssignments.jabatan',
                'perintah',
                'disposisiMemo.detail',
                'disposisiMemo.detail.kepada.jabatan',
                'disposisiMemo.detail.kepada.jabatanAssignments.assignmentType',
                'disposisiMemo.detail.kepada.jabatanAssignments.jabatan',
            ]);

        if (! $user->isSuperAdmin()) {
            $query->whereIn('tb_disposisi_detail.kepada_id', $allowedRecipientIds);

            if (! empty($allowedRecipientAssignmentIds)) {
                $query->where(function ($q) use ($allowedRecipientAssignmentIds, $hasActiveAssignment) {
                    $q->whereIn(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"), $allowedRecipientAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallbackQ) {
                            $fallbackQ->whereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                        });
                    } else {
                        $q->orWhereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                    }
                });
            } else {
                $query->where(function ($q) {
                    $q->whereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                });
            }
        }

        $details = $query
            ->orderBy('priority_group', 'asc')
            ->orderByDesc('tb_disposisi_detail.tanggal')
            ->orderByDesc('tb_disposisi_detail.created_at')
            ->orderByDesc('tb_disposisi_detail.id_detail')
            ->get();

        return $details->map(function (DisposisiDetail $detail) use ($user, $userId, $allowedRecipientIds): DisposisiDetail {
            foreach ([$detail->dari, $detail->kepada] as $karyawan) {
                if (! $karyawan) {
                    continue;
                }

                $assignment = $this->preferredActiveAssignment(
                    $karyawan->jabatanAssignments
                        ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                        ->values()
                );

                if ($assignment instanceof JabatanAssignment) {
                    $karyawan->setRelation('activeAssignment', $assignment);
                }
            }

            $detail->disposisiMemo?->detail?->each(function (DisposisiDetail $recipientDetail): void {
                $recipient = $recipientDetail->kepada;

                if (! $recipient) {
                    return;
                }

                $assignment = $this->preferredActiveAssignment(
                    $recipient->jabatanAssignments
                        ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                        ->values()
                );

                if ($assignment instanceof JabatanAssignment) {
                    $recipient->setRelation('activeAssignment', $assignment);
                }
            });

            $recipientId = (int) ($detail->kepada_id ?? 0);
            $sudahMembuatDisposisi = (bool) ($detail->is_responded_flag ?? false);

            $detail->setAttribute('sudah_membuat_disposisi_lanjutan', $sudahMembuatDisposisi);
            $detail->setAttribute('is_sekretaris_pendamping_disposisi_masuk',
                $user->isCurrentAssignmentSekretaris()
                    && $recipientId !== (int) $userId
                    && in_array($recipientId, $allowedRecipientIds, true)
            );

            return $detail;
        });
    }

    private function compareIncomingDisposisiPriority(DisposisiDetail $a, DisposisiDetail $b): int
    {
        $priorityComparison = $this->incomingDisposisiPriorityGroup($a)
            <=> $this->incomingDisposisiPriorityGroup($b);

        if ($priorityComparison !== 0) {
            return $priorityComparison;
        }

        $tanggalComparison = $this->incomingDisposisiSortTimestamp($b->tanggal)
            <=> $this->incomingDisposisiSortTimestamp($a->tanggal);

        if ($tanggalComparison !== 0) {
            return $tanggalComparison;
        }

        $createdComparison = $this->incomingDisposisiSortTimestamp($b->created_at)
            <=> $this->incomingDisposisiSortTimestamp($a->created_at);

        if ($createdComparison !== 0) {
            return $createdComparison;
        }

        return (int) $b->id_detail <=> (int) $a->id_detail;
    }

    private function incomingDisposisiPriorityGroup(DisposisiDetail $detail): int
    {
        if ($detail->dilihat_penerima_at === null) {
            return 1;
        }

        if (! (bool) ($detail->sudah_membuat_disposisi_lanjutan ?? false)) {
            return 2;
        }

        return 3;
    }

    private function incomingDisposisiSortTimestamp($value): int
    {
        if (blank($value)) {
            return 0;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        return \Illuminate\Support\Carbon::parse($value)->getTimestamp();
    }

    private function outgoingDisposisiForCurrentUser()
    {
        $user = Auth::user();
        $userId = $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $atasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $atasanAssignmentIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorAssignmentIds() : [];

        $allowedActorIds = array_values(array_unique(array_filter(array_merge(
            [$userId],
            $atasanIds
        ))));

        $disposisiList = DisposisiMemo::with([
            'memo.pembuat.jabatan',
            'memo.pembuat.jabatanAssignments.assignmentType',
            'memo.pembuat.jabatanAssignments.jabatan',
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'pembuat.jabatanAssignments.jabatan',
            'detail.kepada.jabatan',
            'detail.kepada.jabatanAssignments.assignmentType',
            'detail.kepada.jabatanAssignments.jabatan',
            'detail.perintah',
            'tembusanDisposisiMemo.karyawan.jabatan',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'tembusanDisposisiMemo.assignment.assignmentType',
            'tembusanDisposisiMemo.assignment.jabatan',
        ])
            ->where('source', DisposisiMemo::SOURCE_MASUK)
            ->when(! $this->isNotaDinasContext(), function ($query) {
                $query->whereHas('memo', fn ($m) => $m->excludeNotaDinas());
            })
            ->when(! $user->isSuperAdmin(), function ($query) use ($allowedActorIds) {
                // Disposisi keluar memorandum mengikuti pembuat header disposisi di tb_disposisi_memo.
                $query->whereIn('dibuat_oleh', $allowedActorIds);
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('created_at')
            ->get();

        $userAssignmentIds = $this->allUserAssignmentIds($user);

        $allowedAssignmentIds = array_values(array_unique(array_filter([
            ...$userAssignmentIds,
            ...$atasanAssignmentIds,
        ])));

        $disposisiList = $disposisiList
            ->filter(function (DisposisiMemo $disposisiMemo) use ($user, $allowedAssignmentIds): bool {
                if ($user->isSuperAdmin()) {
                    return true;
                }

                $storedAssignmentId = (int) data_get($disposisiMemo->assignment_snapshot, 'assignment_id', 0);

                if ($storedAssignmentId <= 0) {
                    $currentAssignment = $user->currentAssignment;
                    $currentJabatanId = (int) ($currentAssignment?->jabatan_id ?? 0);
                    $legacyJabatanId = (int) ($disposisiMemo->dibuat_oleh_jabatan_id ?? 0);

                    return $legacyJabatanId <= 0
                        || ($currentJabatanId > 0 && $currentJabatanId === $legacyJabatanId);
                }

                return $storedAssignmentId > 0
                    && in_array($storedAssignmentId, $allowedAssignmentIds, true);
            })
            ->values();

        $disposisiList->each(function (DisposisiMemo $disposisiMemo): void {
            $creatorLabel = trim((string) data_get($disposisiMemo->assignment_snapshot, 'display_label', ''))
                ?: trim((string) ($disposisiMemo->jabatan_snapshot ?? ''));
            $disposisiMemo->setAttribute('disposisi_creator_label', $creatorLabel);

            $karyawanList = collect([$disposisiMemo->pembuat])
                ->merge($disposisiMemo->detail->pluck('kepada'))
                ->merge($disposisiMemo->tembusanDisposisiMemo->pluck('karyawan'))
                ->filter()
                ->unique(fn (Karyawan $karyawan): int => (int) $karyawan->id_karyawan);

            $karyawanList->each(function (Karyawan $karyawan): void {
                $assignment = $this->preferredActiveAssignment(
                    $karyawan->jabatanAssignments
                        ->filter(fn (JabatanAssignment $item): bool => $item->status === JabatanAssignment::STATUS_AKTIF)
                        ->values()
                );

                if ($assignment instanceof JabatanAssignment) {
                    $karyawan->setRelation('activeAssignment', $assignment);
                }
            });

            $disposisiMemo->detail->each(function (DisposisiDetail $detail): void {
                $recipientLabel = trim((string) data_get($detail->kepada_assignment_snapshot, 'display_label', ''))
                    ?: trim((string) ($detail->kepada_jabatan_snapshot ?? ''));
                $detail->setAttribute('disposisi_recipient_label', $recipientLabel);
            });

            $tembusanLabels = $disposisiMemo->tembusanDisposisiMemo
                ->map(function (TembusanDisposisiMemo $tembusan): string {
                    return trim($tembusan->assignmentDisplayLabel());
                })
                ->filter()
                ->values();

            $disposisiMemo->setAttribute('disposisi_tembusan_recipient_labels', $tembusanLabels);
        });

        return $disposisiList;
    }

    private function disposisiDetailFallbackRoute(): string
    {
        $prefix = $this->isNotaDinasContext() ? 'nota-dinas' : 'memorandum';

        return request()->query('context') === 'keluar'
            ? $prefix.'.disposisi.keluar'
            : $prefix.'.disposisi.masuk';
    }

    /**
     * @return array<int>
     */
    private function allUserAssignmentIds(Karyawan $user): array
    {
        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $ids[] = (int) $user->current_assignment_id;
        }

        return array_values(array_unique($ids));
    }
}
