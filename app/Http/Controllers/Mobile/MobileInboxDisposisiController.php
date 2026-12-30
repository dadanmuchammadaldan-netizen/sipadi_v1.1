<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\DisposisiSuratMasuk;
use App\Models\DisposisiSuratMasukDetail;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\SuratMasuk;
use App\Services\Surat\BroadcastInboxService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileInboxDisposisiController extends Controller
{
    public static function visibleSuratMasukQuery(Karyawan $user): Builder
    {
        $userId = (int) $user->id_karyawan;
        $superiorUserIds = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            ? $user->getAtasanKaryawanIdsForSekretaris()
            : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $activeAssignmentIds = JabatanAssignment::query()
            ->where('karyawan_id', $userId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($v): int => (int) $v)
            ->filter(fn (int $v): bool => $v > 0)
            ->all();
        if (filled($user->current_assignment_id)) {
            $activeAssignmentIds[] = (int) $user->current_assignment_id;
        }
        $activeAssignmentIds = array_values(array_unique($activeAssignmentIds));

        $assignmentAccessIds = $activeAssignmentIds;
        if (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris() && method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
            $assignmentAccessIds = array_values(array_unique(array_merge($assignmentAccessIds, $user->getAtasanAssignmentIdsForSekretaris())));
        }

        $inboxIds = [];
        if (Schema::hasTable('tb_document_inbox') && ! empty($assignmentAccessIds)) {
            $inboxIds = DocumentInbox::query()
                ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                ->whereIn('recipient_assignment_id', $assignmentAccessIds)
                ->pluck('origin_id')
                ->map(fn ($v): int => (int) $v)
                ->all();
        }

        $hasCcTable = Schema::hasTable('tb_surat_masuk_cc');
        $hasBroadcast = Schema::hasColumn('tb_surat_masuk', 'is_broadcast');

        return SuratMasuk::query()->where(function (Builder $q) use ($inboxIds, $assignmentAccessIds, $allowedUserIds, $user, $hasCcTable, $hasBroadcast): void {
            $q->where(function (Builder $recipientQ) use ($allowedUserIds, $assignmentAccessIds, $inboxIds): void {
                $recipientQ->whereIn('tb_surat_masuk.tujuan_id', $allowedUserIds)
                    ->where(function (Builder $sub) use ($assignmentAccessIds, $inboxIds, $allowedUserIds): void {
                        if (! empty($assignmentAccessIds)) {
                            $sub->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                        }
                        if (! empty($inboxIds)) {
                            $sub->orWhereIn('tb_surat_masuk.id_surat_masuk', $inboxIds);
                        }
                        $sub->orWhereNull('tb_surat_masuk.tujuan_assignment_id');
                        $sub->orWhereIn('tb_surat_masuk.tujuan_id', $allowedUserIds);
                    });
            });

            if (! empty($assignmentAccessIds)) {
                $q->orWhere(function (Builder $assignOnlyQ) use ($assignmentAccessIds): void {
                    $assignOnlyQ->whereNull('tb_surat_masuk.tujuan_id')
                        ->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                });
            }

            if ($hasCcTable) {
                $q->orWhereExists(function ($sub) use ($user, $assignmentAccessIds): void {
                    $sub->selectRaw('1')
                        ->from('tb_surat_masuk_cc')
                        ->whereColumn('tb_surat_masuk_cc.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                        ->where(function ($cc) use ($user, $assignmentAccessIds): void {
                            $cc->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                            if (! empty($assignmentAccessIds)) {
                                $cc->orWhere(function ($acc) use ($assignmentAccessIds, $user): void {
                                    $acc->whereIn('tb_surat_masuk_cc.assignment_id', $assignmentAccessIds)
                                        ->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                });
                            }
                        });
                });
            }

            if (! empty($assignmentAccessIds) && $hasBroadcast) {
                $q->orWhere(function (Builder $broadcastQ): void {
                    $broadcastQ->where('is_broadcast', 1)
                        ->where(function (Builder $subB): void {
                            $subB->where('tujuan_display_label', BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
                                ->orWhere('tujuan_display_label', 'LIKE', '%' . BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES . '%');
                        });
                });
            }
        });
    }

    public function indexSuratMasuk(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $query = self::visibleSuratMasukQuery($user)
            ->withExists('disposisiSuratMasuk');

        $items = $query->latest('id_surat_masuk')
            ->paginate(15)
            ->through(fn (SuratMasuk $surat) => [
                'id' => (int) $surat->id_surat_masuk,
                'jenis' => 'surat-masuk',
                'nomor' => $surat->nomor_surat ?? '-',
                'pengirim' => $surat->pengirim_display_label ?: ($surat->pengirim ?? '-'),
                'perihal' => $surat->perihal ?? '-',
                'tanggal' => $surat->tanggal_surat?->format('d M Y') ?? '-',
                'sifat' => $surat->sifat_surat ?? 'Umum',
                'status' => $surat->dilihat_tujuan_at ? 'Dibaca' : 'Baru',
                'is_read' => $surat->dilihat_tujuan_at !== null,
                'is_disposed' => (bool) ($surat->disposisi_surat_masuk_exists ?? false),
            ]);

        return response()->json($items);
    }

    public function indexTembusanSurat(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $assignmentId = (int) ($user->current_assignment_id ?? 0);
        $query = SuratMasuk::query();
        if (! $user->isSuperAdmin()) {
            $query->whereHas('tembusanSuratMasuk', function (Builder $q) use ($assignmentId, $user): void {
                $q->where('id_karyawan', $user->id_karyawan);
                if ($assignmentId > 0) {
                    $q->orWhere('assignment_id', $assignmentId);
                }
            });
        }

        $items = $query->latest('id_surat_masuk')
            ->paginate(15)
            ->through(fn (SuratMasuk $surat) => [
                'id' => (int) $surat->id_surat_masuk,
                'jenis' => 'surat-masuk',
                'nomor' => $surat->nomor_surat ?? '-',
                'pengirim' => $surat->pengirim_display_label ?: ($surat->pengirim ?? '-'),
                'perihal' => $surat->perihal ?? '-',
                'tanggal' => $surat->tanggal_surat?->format('d M Y') ?? '-',
                'sifat' => $surat->sifat_surat ?? 'Umum',
                'status' => 'Tembusan',
                'is_read' => true,
            ]);

        return response()->json($items);
    }

    public function indexMemorandumMasuk(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $query = Memo::query()->where('status_memo', Memo::STATUS_SELESAI);
        if (! $user->isSuperAdmin()) {
            $query->whereHas('penerima', fn (Builder $q) => $q->where('karyawan_id', $user->id_karyawan));
        }

        $items = $query->latest('id_memo')
            ->paginate(15)
            ->through(fn (Memo $memo) => [
                'id' => (int) $memo->id_memo,
                'jenis' => 'memorandum',
                'nomor' => $memo->nomor_memo ?? '-',
                'pengirim' => $memo->pembuat?->nama_karyawan ?? '-',
                'perihal' => $memo->perihal ?? '-',
                'tanggal' => $memo->tanggal_memo?->format('d M Y') ?? ($memo->created_at?->format('d M Y') ?? '-'),
                'sifat' => $memo->sifat_memo ?? 'Umum',
                'status' => 'Masuk',
                'is_read' => true,
            ]);

        return response()->json($items);
    }

    public function indexTembusanMemo(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $query = Memo::query()->where('status_memo', Memo::STATUS_SELESAI);
        if (! $user->isSuperAdmin()) {
            $query->whereHas('tembusanMemo', fn (Builder $q) => $q->where('id_karyawan', $user->id_karyawan));
        }

        $items = $query->latest('id_memo')
            ->paginate(15)
            ->through(fn (Memo $memo) => [
                'id' => (int) $memo->id_memo,
                'jenis' => 'memorandum',
                'nomor' => $memo->nomor_memo ?? '-',
                'pengirim' => $memo->pembuat?->nama_karyawan ?? '-',
                'perihal' => $memo->perihal ?? '-',
                'tanggal' => $memo->tanggal_memo?->format('d M Y') ?? ($memo->created_at?->format('d M Y') ?? '-'),
                'sifat' => $memo->sifat_memo ?? 'Umum',
                'status' => 'Tembusan',
                'is_read' => true,
            ]);

        return response()->json($items);
    }

    public function indexDisposisiSuratMasuk(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $assignmentId = (int) ($user->current_assignment_id ?? 0);
        $query = DisposisiSuratMasukDetail::query()
            ->with(['disposisiSuratMasuk.suratMasuk', 'disposisiSuratMasuk.pembuat']);

        if (! $user->isSuperAdmin()) {
            $query->where(function (Builder $q) use ($user, $assignmentId): void {
                $q->where('kepada_id', $user->id_karyawan);
                if ($assignmentId > 0) {
                    $q->orWhere('kepada_assignment_id', $assignmentId);
                }
            });
        }

        $items = $query->latest('id_disposisi_suratmasuk_detail')
            ->paginate(15)
            ->through(function (DisposisiSuratMasukDetail $detail) {
                $header = $detail->disposisiSuratMasuk;
                $suratMasuk = $header?->suratMasuk;

                return [
                    'id' => (int) $detail->id_disposisi_suratmasuk_detail,
                    'jenis' => 'disposisi-surat',
                    'nomor' => $suratMasuk?->nomor_surat ?? '-',
                    'pengirim' => $header?->pembuat?->nama_karyawan ?? $suratMasuk?->pengirim ?? '-',
                    'perihal' => $suratMasuk?->perihal ?? '-',
                    'catatan' => $detail->catatanPayload()['catatan'] ?? ($detail->catatan ?? '-'),
                    'status' => $detail->status_detail ?? 'didisposisi',
                    'tanggal' => $detail->tanggal?->format('d M Y') ?? '-',
                    'is_read' => ! empty($detail->ditanggapi_pada) || ($detail->status_detail ?? '') === 'dibaca',
                ];
            });

        return response()->json($items);
    }

    public function indexDisposisiMemoMasuk(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $jabatanId = (int) ($user->currentAssignment?->jabatan_id ?? $user->jabatan_id ?? 0);
        $query = DisposisiDetail::query()
            ->with(['disposisiMemo.memo', 'dari']);

        if (! $user->isSuperAdmin()) {
            $query->where(function (Builder $q) use ($user, $jabatanId): void {
                $q->where('kepada_id', $user->id_karyawan);
                if ($jabatanId > 0) {
                    $q->orWhere('kepada_jabatan_id', $jabatanId);
                }
            });
        }

        $items = $query->latest('id_detail')
            ->paginate(15)
            ->through(function (DisposisiDetail $detail) {
                $memo = $detail->disposisiMemo?->memo;

                return [
                    'id' => (int) $detail->id_detail,
                    'jenis' => 'disposisi-memo',
                    'nomor' => $memo?->nomor_memo ?? '-',
                    'pengirim' => $detail->dari_jabatan_snapshot ?: ($detail->dari?->nama_karyawan ?? '-'),
                    'perihal' => $memo?->perihal ?? '-',
                    'catatan' => $detail->catatanPayload()['catatan'] ?? ($detail->catatan ?? '-'),
                    'status' => $detail->status ?? 'didisposisi',
                    'tanggal' => $detail->tanggal?->format('d M Y') ?? '-',
                    'is_read' => $detail->dilihat_penerima_at !== null,
                ];
            });

        return response()->json($items);
    }

    public function referensiDisposisi(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $tujuan = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', fn (Builder $q) => $q->where('status_id', 1))
            ->where('karyawan_id', '!=', $user->id_karyawan)
            ->orderBy('id')
            ->get()
            ->map(fn (JabatanAssignment $a) => [
                'assignment_id' => (int) $a->id,
                'karyawan_id' => (int) $a->karyawan_id,
                'jabatan_id' => (int) $a->jabatan_id,
                'nama_karyawan' => $a->karyawan?->nama_karyawan ?? '-',
                'nama_jabatan' => $a->displayJabatanLabel() ?: ($a->jabatan?->nama_jabatan ?? '-'),
                'label' => ($a->displayJabatanLabel() ?: ($a->jabatan?->nama_jabatan ?? '-')) . ' — ' . ($a->karyawan?->nama_karyawan ?? '-'),
            ])
            ->values();

        $perintah = PerintahDisposisi::query()
            ->where('status_id', 1)
            ->orderBy('id_disposisi')
            ->get(['id_disposisi', 'nama_perintah']);

        return response()->json([
            'tujuan' => $tujuan,
            'perintah' => $perintah,
        ]);
    }

    public function markRead(string $jenis, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if ($jenis === 'surat-masuk') {
            $surat = SuratMasuk::query()->findOrFail($id);
            if ($surat->dilihat_tujuan_at === null) {
                $surat->update(['dilihat_tujuan_at' => now()]);
            }
        } elseif ($jenis === 'disposisi-surat') {
            $detail = DisposisiSuratMasukDetail::query()->findOrFail($id);
            $detail->update([
                'status_detail' => 'dibaca',
                'ditanggapi_pada' => $detail->ditanggapi_pada ?? now(),
            ]);
        } elseif ($jenis === 'disposisi-memo') {
            $detail = DisposisiDetail::query()->findOrFail($id);
            if ($detail->dilihat_penerima_at === null) {
                $detail->update(['dilihat_penerima_at' => now()]);
            }
        } else {
            return response()->json(['message' => 'Jenis tidak didukung.'], 404);
        }

        return response()->json(['message' => 'Berhasil ditandai sudah dibaca.']);
    }

    public function forwardDisposisi(Request $request, string $jenis, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'tujuan_assignment_id' => ['required', 'integer'],
            'perintah_id' => ['required', 'integer'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetAssignment = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->find((int) $validated['tujuan_assignment_id']);

        if (! $targetAssignment || ! $targetAssignment->karyawan) {
            return response()->json(['message' => 'Tujuan disposisi tidak aktif atau tidak ditemukan.'], 422);
        }

        $perintah = PerintahDisposisi::query()->find((int) $validated['perintah_id']);
        if (! $perintah) {
            return response()->json(['message' => 'Perintah disposisi tidak ditemukan.'], 422);
        }

        if ($jenis === 'surat-masuk' || $jenis === 'disposisi-surat') {
            $suratMasukId = $jenis === 'surat-masuk'
                ? $id
                : (int) DisposisiSuratMasukDetail::query()->findOrFail($id)->disposisiSuratMasuk?->surat_masuk_id;

            abort_if($suratMasukId <= 0, 404, 'Surat masuk tidak ditemukan.');

            DB::transaction(function () use ($user, $suratMasukId, $targetAssignment, $perintah, $validated): void {
                $header = DisposisiSuratMasuk::query()->create([
                    'surat_masuk_id' => $suratMasukId,
                    'dibuat_oleh' => $user->id_karyawan,
                    'assignment_id' => $user->current_assignment_id,
                    'tanggal_mulai' => now()->toDateString(),
                    'status' => 'aktif',
                ]);

                DisposisiSuratMasukDetail::query()->create([
                    'disposisi_suratmasuk_id' => $header->id_disposisi_suratmasuk,
                    'kepada_id' => $targetAssignment->karyawan_id,
                    'kepada_assignment_id' => $targetAssignment->id,
                    'kepada_jabatan_id' => $targetAssignment->jabatan_id,
                    'kepada_nama_snapshot' => $targetAssignment->karyawan->nama_karyawan,
                    'kepada_jabatan_snapshot' => $targetAssignment->displayJabatanLabel() ?? $targetAssignment->jabatan?->nama_jabatan,
                    'perintah_id' => $perintah->id_disposisi,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')),
                    'tanggal' => now()->toDateString(),
                    'status_detail' => 'didisposisi',
                ]);
            });

            return response()->json(['message' => 'Disposisi surat berhasil dikirim.']);
        }

        if ($jenis === 'memorandum' || $jenis === 'disposisi-memo') {
            $memoId = $jenis === 'memorandum'
                ? $id
                : (int) DisposisiDetail::query()->findOrFail($id)->disposisiMemo?->memo_id;

            abort_if($memoId <= 0, 404, 'Memorandum tidak ditemukan.');

            DB::transaction(function () use ($user, $memoId, $targetAssignment, $perintah, $validated): void {
                $header = DisposisiMemo::query()->create([
                    'memo_id' => $memoId,
                    'dari_id' => $user->id_karyawan,
                    'tanggal_disposisi' => now()->toDateString(),
                    'status' => 'aktif',
                ]);

                DisposisiDetail::query()->create([
                    'disposisi_memo_id' => $header->id_disposisi_memo,
                    'dari_id' => $user->id_karyawan,
                    'dari_jabatan_id' => $user->currentAssignment?->jabatan_id ?? $user->jabatan_id,
                    'dari_nama_snapshot' => $user->nama_karyawan,
                    'dari_jabatan_snapshot' => $user->currentAssignment?->displayJabatanLabel() ?? $user->jabatan?->nama_jabatan,
                    'kepada_id' => $targetAssignment->karyawan_id,
                    'kepada_jabatan_id' => $targetAssignment->jabatan_id,
                    'kepada_nama_snapshot' => $targetAssignment->karyawan->nama_karyawan,
                    'kepada_jabatan_snapshot' => $targetAssignment->displayJabatanLabel() ?? $targetAssignment->jabatan?->nama_jabatan,
                    'perintah_id' => $perintah->id_disposisi,
                    'catatan' => DisposisiDetail::buildCatatanPayload(
                        [$perintah->id_disposisi],
                        [$perintah->nama_perintah ?? 'Disposisi'],
                        $validated['catatan'] ?? ''
                    ),
                    'tanggal' => now()->toDateString(),
                    'status' => 'didisposisi',
                ]);
            });

            return response()->json(['message' => 'Disposisi memorandum berhasil dikirim.']);
        }

        return response()->json(['message' => 'Jenis disposisi tidak dikenali.'], 404);
    }
}
