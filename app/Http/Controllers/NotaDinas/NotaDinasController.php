<?php

namespace App\Http\Controllers\NotaDinas;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\DocumentRecipient;
use App\Models\Karyawan;
use App\Models\NotaDinas\NotaDinas;
use App\Services\NotaDinas\PreviewNomorNotaDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class NotaDinasController extends Controller
{
    public function masuk(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = $allowedAssignmentIds === [] && ! $user->isSuperAdmin()
            ? collect()
            : NotaDinas::query()
                ->with([
                    'penandatanganAssignment.jabatan',
                    'penandatanganKaryawan.jabatan',
                    'documentActors.assignment.jabatan',
                    'penerima',
                    'disposisiMemo.detail',
                    'disposisiMemo.tembusanDisposisiMemo',
                ])
                ->whereIn('status_memo', [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN])
                ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                    $q->where(static function ($w) use ($allowedAssignmentIds): void {
                        $w->whereHas('penerima', static function ($p) use ($allowedAssignmentIds): void {
                            $p->where('tipe', 'kepada')->whereIn('assignment_id', $allowedAssignmentIds);
                        })->orWhereHas('documentRecipients', static function ($dr) use ($allowedAssignmentIds): void {
                            $dr->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                                ->whereIn('assignment_id', $allowedAssignmentIds);
                        });
                    });
                })
                ->orderByDesc('tanggal_memo')
                ->orderByDesc('id_memo')
                ->get();

        return view('nota_dinas.masuk.index', compact('rows', 'allowedAssignmentIds'));
    }

    public function keluar(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = $allowedAssignmentIds === [] && ! $user->isSuperAdmin()
            ? collect()
            : NotaDinas::query()
                ->with([
                    'penandatanganAssignment.jabatan',
                    'penerima.assignment.jabatan',
                    'documentRecipients',
                    'disposisiMemo.detail',
                    'disposisiMemo.tembusanDisposisiMemo',
                ])
                ->whereIn('status_memo', [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN])
                ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                    $q->where(static function ($w) use ($allowedAssignmentIds): void {
                        $w->whereIn('pembuat_assignment_id', $allowedAssignmentIds)
                            ->orWhereIn('pemeriksa_assignment_id', $allowedAssignmentIds)
                            ->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds)
                            ->orWhereHas('documentActors', static fn ($da) => $da->whereIn('assignment_id', $allowedAssignmentIds))
                            ->orWhereHas('approval', static fn ($a) => $a->whereIn('assignment_id', $allowedAssignmentIds));
                    });
                })
                ->orderByDesc('tanggal_memo')
                ->orderByDesc('id_memo')
                ->get();

        return view('nota_dinas.keluar.index', compact('rows', 'allowedAssignmentIds'));
    }

    public function tembusan(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = $allowedAssignmentIds === [] && ! $user->isSuperAdmin()
            ? collect()
            : NotaDinas::query()
                ->with([
                    'penandatanganAssignment.jabatan',
                    'documentActors.assignment.jabatan',
                    'tembusanMemo',
                    'disposisiMemo.detail',
                ])
                ->whereIn('status_memo', [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN])
                ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                    $q->where(static function ($w) use ($allowedAssignmentIds): void {
                        $w->whereHas('tembusanMemo', static fn ($t) => $t->whereIn('assignment_id', $allowedAssignmentIds))
                            ->orWhereHas('documentRecipients', static function ($dr) use ($allowedAssignmentIds): void {
                                $dr->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                                    ->whereIn('assignment_id', $allowedAssignmentIds);
                            });
                    });
                })
                ->orderByDesc('tanggal_memo')
                ->orderByDesc('id_memo')
                ->get();

        return view('nota_dinas.tembusan.index', compact('rows', 'allowedAssignmentIds'));
    }

    public function exportMasukExcel()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = NotaDinas::query()
            ->with(['penandatanganAssignment.jabatan'])
            ->whereIn('status_memo', [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                if ($allowedAssignmentIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->whereHas('penerima', static fn ($p) => $p->where('tipe', 'kepada')->whereIn('assignment_id', $allowedAssignmentIds));
            })
            ->orderByDesc('tanggal_memo')
            ->get()
            ->values()
            ->map(static fn (NotaDinas $nd, int $idx): array => [
                $idx + 1,
                \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y'),
                $nd->nomor_memo ?: PreviewNomorNotaDinas::makeForNotaDinas($nd),
                $nd->perihal,
                $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-',
                strtoupper((string) $nd->status_memo),
            ])
            ->all();

        return Excel::download(
            new ArrayExport($rows, ['No', 'Tanggal', 'Nomor Nota Dinas', 'Perihal', 'Dari / Penandatangan', 'Status']),
            'nota-dinas-masuk-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportKeluarExcel()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = NotaDinas::query()
            ->with(['penandatanganAssignment.jabatan'])
            ->whereIn('status_memo', [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedAssignmentIds): void {
                if ($allowedAssignmentIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->where(static function ($w) use ($allowedAssignmentIds): void {
                    $w->whereIn('pembuat_assignment_id', $allowedAssignmentIds)
                        ->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                });
            })
            ->orderByDesc('tanggal_memo')
            ->get()
            ->values()
            ->map(static fn (NotaDinas $nd, int $idx): array => [
                $idx + 1,
                \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y'),
                $nd->nomor_memo ?: PreviewNomorNotaDinas::makeForNotaDinas($nd),
                $nd->perihal,
                $nd->penandatanganAssignment?->displayJabatanLabel() ?: '-',
                strtoupper((string) $nd->status_memo),
            ])
            ->all();

        return Excel::download(
            new ArrayExport($rows, ['No', 'Tanggal', 'Nomor Nota Dinas', 'Perihal', 'Penandatangan', 'Status']),
            'nota-dinas-keluar-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function modalDisposisiInfo(int $id)
    {
        NotaDinas::where('id_memo', $id)->firstOrFail();

        return app(\App\Http\Controllers\Memorandum\MemorandumController::class)->modalDisposisiInfo($id);
    }
}
