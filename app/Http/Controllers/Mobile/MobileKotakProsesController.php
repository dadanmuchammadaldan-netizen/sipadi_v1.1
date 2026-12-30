<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kotakproses\Memorandum\MemoApprovalController;
use App\Http\Controllers\Kotakproses\SuratKeluarController;
use App\Http\Controllers\Kotakproses\SuratTugasController;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class MobileKotakProsesController extends Controller
{
    public function indexSuratKeluar(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $filter = (string) $request->query('filter', 'all');
        $actorIds = $this->actorIds($user);

        $query = SuratKeluar::query();
        $query->where(function (Builder $q) use ($actorIds, $filter): void {
            if ($filter === 'draft') {
                $q->whereIn('pembuat_id', $actorIds);
            } elseif ($filter === 'persetujuan') {
                $q->whereIn('pemeriksa_id', $actorIds)
                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            } elseif ($filter === 'finalisasi') {
                $q->whereIn('penandatangan_id', $actorIds);
            } else {
                $q->whereIn('pembuat_id', $actorIds)
                    ->orWhereIn('pemeriksa_id', $actorIds)
                    ->orWhereIn('penandatangan_id', $actorIds)
                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            }
        });

        $this->applySuratKeluarFilter($query, $filter);

        $items = $query->latest('id_surat_keluar')
            ->paginate(15)
            ->through(fn (SuratKeluar $sk) => [
                'id' => (int) $sk->id_surat_keluar,
                'jenis' => 'surat-keluar',
                'nomor' => $sk->nomor_surat ?? 'Draf Surat Keluar',
                'tujuan' => $sk->tujuan_surat ?? '-',
                'perihal' => $sk->perihal ?? '-',
                'status' => $sk->status_surat ?? 'draft',
                'tanggal' => $sk->tanggal_surat?->format('d M Y') ?? ($sk->created_at?->format('d M Y') ?? '-'),
            ]);

        return response()->json($items);
    }

    public function indexMemorandum(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $filter = (string) $request->query('filter', 'all');
        $actorIds = $this->actorIds($user);

        $query = Memo::query();
        $query->where(function (Builder $q) use ($actorIds, $filter): void {
            if ($filter === 'draft') {
                $q->whereIn('pembuat_id', $actorIds);
            } elseif ($filter === 'persetujuan') {
                $q->whereIn('pemeriksa_id', $actorIds)
                    ->orWhereHas('approval', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            } elseif ($filter === 'finalisasi') {
                $q->whereIn('penandatangan_id', $actorIds);
            } else {
                $q->whereIn('pembuat_id', $actorIds)
                    ->orWhereIn('pemeriksa_id', $actorIds)
                    ->orWhereIn('penandatangan_id', $actorIds)
                    ->orWhereHas('approval', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            }
        });

        $this->applyMemoFilter($query, $filter);

        $items = $query->latest('id_memo')
            ->paginate(15)
            ->through(fn (Memo $memo) => [
                'id' => (int) $memo->id_memo,
                'jenis' => 'memorandum',
                'nomor' => $memo->nomor_memo ?? 'Draf Memorandum',
                'tujuan' => $memo->kepada_label ?? '-',
                'perihal' => $memo->perihal ?? '-',
                'status' => $memo->status_memo ?? 'draft',
                'tanggal' => $memo->tanggal_memo?->format('d M Y') ?? ($memo->created_at?->format('d M Y') ?? '-'),
            ]);

        return response()->json($items);
    }

    public function indexSuratTugas(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $filter = (string) $request->query('filter', 'all');
        $actorIds = $this->actorIds($user);

        $query = SuratTugas::query();
        $query->where(function (Builder $q) use ($actorIds, $filter): void {
            if ($filter === 'draft') {
                $q->whereIn('pembuat_id', $actorIds);
            } elseif ($filter === 'persetujuan') {
                $q->whereIn('pemeriksa_id', $actorIds)
                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            } elseif ($filter === 'finalisasi') {
                $q->whereIn('penandatangan_id', $actorIds);
            } else {
                $q->whereIn('pembuat_id', $actorIds)
                    ->orWhereIn('pemeriksa_id', $actorIds)
                    ->orWhereIn('penandatangan_id', $actorIds)
                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $actorIds));
            }
        });

        $this->applySuratTugasFilter($query, $filter);

        $items = $query->latest('id_surat_tugas')
            ->paginate(15)
            ->through(fn (SuratTugas $st) => [
                'id' => (int) $st->id_surat_tugas,
                'jenis' => 'surat-tugas',
                'nomor' => $st->nomor_surat ?? 'Draf Surat Tugas',
                'tujuan' => $st->tempat_tugas ?? '-',
                'perihal' => $st->perihal ?? '-',
                'status' => $st->status_surat ?? 'draft',
                'tanggal' => $st->tanggal_surat?->format('d M Y') ?? ($st->created_at?->format('d M Y') ?? '-'),
            ]);

        return response()->json($items);
    }

    public function approve(Request $request, string $jenis, int $id): JsonResponse
    {
        return $this->dispatchWorkflowAction($jenis, 'approve', $request, $id);
    }

    public function reject(Request $request, string $jenis, int $id): JsonResponse
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        return $this->dispatchWorkflowAction($jenis, 'reject', $request, $id);
    }

    public function sign(Request $request, string $jenis, int $id): JsonResponse
    {
        return $this->dispatchWorkflowAction($jenis, 'sign', $request, $id);
    }

    private function dispatchWorkflowAction(string $jenis, string $action, Request $request, int $id): JsonResponse
    {
        $map = [
            'surat-keluar' => [
                'approve' => [SuratKeluarController::class, 'approvePemeriksa'],
                'reject' => [SuratKeluarController::class, 'returnKonseptor'],
                'sign' => [SuratKeluarController::class, 'approvePenandatangan'],
            ],
            'memorandum' => [
                'approve' => [MemoApprovalController::class, 'approvePemeriksa'],
                'reject' => [MemoApprovalController::class, 'returnKonseptor'],
                'sign' => [MemoApprovalController::class, 'approveTtd'],
            ],
            'surat-tugas' => [
                'approve' => [SuratTugasController::class, 'approvePemeriksa'],
                'reject' => [SuratTugasController::class, 'returnKonseptor'],
                'sign' => [SuratTugasController::class, 'approvePenandatangan'],
            ],
        ];

        $target = $map[$jenis][$action] ?? null;
        if ($target === null) {
            return response()->json(['message' => 'Aksi atau jenis naskah tidak didukung.'], 404);
        }

        try {
            [$controllerClass, $method] = $target;
            $result = app()->call([app($controllerClass), $method], [
                'request' => $request,
                'id' => $id,
            ]);

            if ($result instanceof RedirectResponse) {
                $session = $result->getSession();
                $error = $session?->get('error');
                if (is_string($error) && $error !== '') {
                    return response()->json(['message' => $error], 422);
                }

                $success = $session?->get('success');

                return response()->json([
                    'message' => is_string($success) && $success !== '' ? $success : 'Proses berhasil dijalankan.',
                ]);
            }

            return response()->json(['message' => 'Proses berhasil dijalankan.']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (HttpExceptionInterface $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Anda tidak memiliki akses untuk melakukan aksi ini.',
            ], $e->getStatusCode());
        }
    }

    private function applySuratKeluarFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'draft' => $query->whereIn('status_surat', [SuratKeluar::STATUS_DRAFT, SuratKeluar::STATUS_REVISI]),
            'persetujuan' => $query->where('status_surat', SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN),
            'finalisasi' => $query->whereIn('status_surat', [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI]),
            'selesai' => $query->where('status_surat', SuratKeluar::STATUS_SELESAI),
            default => null,
        };
    }

    private function applyMemoFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'draft' => $query->whereIn('status_memo', [Memo::STATUS_DRAFT, Memo::STATUS_REVISI]),
            'persetujuan' => $query->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN),
            'finalisasi' => $query->where('status_memo', Memo::STATUS_MENUNGGU_TTD),
            'selesai' => $query->where('status_memo', Memo::STATUS_SELESAI),
            default => null,
        };
    }

    private function applySuratTugasFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'draft' => $query->whereIn('status_surat', [SuratTugas::STATUS_DRAFT, SuratTugas::STATUS_REVISI]),
            'persetujuan' => $query->where('status_surat', SuratTugas::STATUS_MENUNGGU_PERSETUJUAN),
            'finalisasi' => $query->where('status_surat', SuratTugas::STATUS_MENUNGGU_TTD),
            'selesai' => $query->where('status_surat', SuratTugas::STATUS_SELESAI),
            default => null,
        };
    }

    /**
     * @return list<int>
     */
    private function actorIds(Karyawan $user): array
    {
        $ids = [(int) $user->id_karyawan];

        if ($user->isSekretaris()) {
            $ids = array_merge($ids, $user->getAtasanKaryawanIdsForSekretaris());
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
