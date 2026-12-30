<?php

namespace App\Http\Controllers\NotaDinas;

use App\Http\Controllers\Memorandum\DisposisiMemoController as BaseDisposisiMemoController;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\Karyawan;
use App\Models\NotaDinas\NotaDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class DisposisiNotaDinasController extends BaseDisposisiMemoController
{
    protected function isNotaDinasContext(): bool
    {
        return true;
    }

    public function masuk(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $secretaryScope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $allowedRecipientIds = array_values(array_unique(array_filter(array_merge(
            [(int) $user->id_karyawan],
            $secretaryScope->isSekretaris() ? $secretaryScope->getAllowedSuperiorKaryawanIds() : []
        ))));
        $allowedAssignmentIds = array_values(array_unique(array_filter(array_merge(
            NotaDinas::allowedAssignmentIdsForUser($user),
            $secretaryScope->isSekretaris() ? $secretaryScope->getAllowedSuperiorAssignmentIds() : []
        ))));
        $ndKodeId = (int) NotaDinas::resolveKodeNaskahId();

        $rows = $allowedAssignmentIds === [] && ! $user->isSuperAdmin()
            ? collect()
            : DisposisiDetail::query()
                ->with(['disposisiMemo.memo.penandatanganAssignment.jabatan', 'perintah', 'kepada.jabatan', 'dari.jabatan'])
                ->whereHas('disposisiMemo.memo', static fn ($q) => $q->where('kodenaskah_id', $ndKodeId))
                ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedRecipientIds, $allowedAssignmentIds): void {
                    $q->whereIn('kepada_id', $allowedRecipientIds);
                    if ($allowedAssignmentIds !== []) {
                        $q->where(function ($assign) use ($allowedAssignmentIds): void {
                            foreach ($allowedAssignmentIds as $aid) {
                                $assign->orWhereRaw(
                                    "JSON_UNQUOTE(JSON_EXTRACT(kepada_assignment_snapshot, '$.assignment_id')) = ?",
                                    [(string) $aid]
                                );
                            }
                            $assign->orWhereNull('kepada_assignment_snapshot');
                        });
                    }
                })
                ->orderByDesc('id_detail')
                ->get();

        return view('nota_dinas.disposisi.masuk', compact('rows'));
    }

    public function keluar(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $ndKodeId = (int) NotaDinas::resolveKodeNaskahId();

        $rows = $allowedAssignmentIds === [] && ! $user->isSuperAdmin()
            ? collect()
            : DisposisiMemo::query()
                ->with(['memo.penandatanganAssignment.jabatan', 'detail.perintah', 'detail.kepada.jabatan', 'tembusanDisposisiMemo.karyawan.jabatan'])
                ->whereHas('memo', static fn ($q) => $q->where('kodenaskah_id', $ndKodeId))
                ->when(! $user->isSuperAdmin(), static function ($q) use ($user, $allowedAssignmentIds): void {
                    $q->where('dibuat_oleh', $user->id_karyawan);
                    if ($allowedAssignmentIds !== []) {
                        $q->where(function ($assign) use ($allowedAssignmentIds): void {
                            foreach ($allowedAssignmentIds as $aid) {
                                $assign->orWhereRaw(
                                    "JSON_UNQUOTE(JSON_EXTRACT(assignment_snapshot, '$.assignment_id')) = ?",
                                    [(string) $aid]
                                );
                            }
                            $assign->orWhereNull('assignment_snapshot');
                        });
                    }
                })
                ->orderByDesc('id_disposisi_memo')
                ->get();

        $memoIds = $rows->pluck('memo_id')->filter()->unique()->values()->all();
        $followUpCreatorsByMemo = $memoIds === []
            ? collect()
            : DisposisiMemo::query()
                ->whereIn('memo_id', $memoIds)
                ->where('status', 'aktif')
                ->get(['memo_id', 'dibuat_oleh'])
                ->groupBy('memo_id')
                ->map(static fn ($items) => $items->pluck('dibuat_oleh')->map(static fn ($id) => (int) $id)->all());

        return view('nota_dinas.disposisi.keluar', compact('rows', 'followUpCreatorsByMemo'));
    }

    public function createForm(Request $request, int $memoId): \Illuminate\View\View
    {
        NotaDinas::where('id_memo', $memoId)->firstOrFail();

        return parent::createForm($request, $memoId);
    }

    public function storeFromMemo(Request $request, int $memoId)
    {
        NotaDinas::where('id_memo', $memoId)->firstOrFail();

        $fallbackParams = [
            'memoId' => $memoId,
            'source' => $request->input('source', 'masuk'),
            'from' => $request->input('from', 'nota_dinas_masuk'),
        ];

        try {
            return parent::storeFromMemo($request, $memoId);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first()
                ?? 'Gagal membuat disposisi. Periksa kembali isian Anda.';

            return redirect()
                ->route('nota-dinas.disposisi.memo.create', $fallbackParams)
                ->withInput()
                ->withErrors($e->validator)
                ->with('info', $firstMessage);
        } catch (\Throwable $e) {
            return redirect()
                ->route('nota-dinas.disposisi.memo.create', $fallbackParams)
                ->withInput()
                ->with('info', $e->getMessage() ?: 'Gagal mengirim disposisi Nota Dinas.');
        }
    }
}
