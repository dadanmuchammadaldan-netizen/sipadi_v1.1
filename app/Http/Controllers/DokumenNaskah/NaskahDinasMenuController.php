<?php

namespace App\Http\Controllers\DokumenNaskah;

use App\Http\Controllers\Controller;
use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\DokumenNaskah\DokumenNaskahPenerima;
use App\Models\KodeNaskah;
use App\Models\NotaDinas\NotaDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NaskahDinasMenuController extends Controller
{
    public function masuk(Request $request)
    {
        return $this->renderList($request, 'masuk', 'Nota Dinas Masuk');
    }

    public function keluar(Request $request)
    {
        return $this->renderList($request, 'keluar', 'Nota Dinas Keluar');
    }

    public function tembusan(Request $request)
    {
        return $this->renderList($request, 'tembusan', 'Tembusan Nota Dinas');
    }

    private function renderList(Request $request, string $mode, string $title)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $filterStatus = trim((string) $request->query('status', ''));
        $filterTanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $filterTanggalSampai = trim((string) $request->query('tanggal_sampai', ''));

        $kodeNaskahOptions = KodeNaskah::query()
            ->where('status_id', 1)
            ->orderBy('kode_naskah')
            ->get();

        $query = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'kodeArsip',
                'disposisi',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'penerima' => static function ($q) use ($mode, $allowedAssignmentIds): void {
                    if ($mode === 'masuk') {
                        $q->where('tipe', DokumenNaskahPenerima::TIPE_KEPADA);
                    } elseif ($mode === 'tembusan') {
                        $q->where('tipe', DokumenNaskahPenerima::TIPE_TEMBUSAN);
                    }
                    if (! empty($allowedAssignmentIds)) {
                        $q->where(static function ($sub) use ($allowedAssignmentIds): void {
                            $sub->whereIn('assignment_id', $allowedAssignmentIds)
                                ->orWhereNotNull('assignment_id')
                                ->orWhereNotNull('nama_custom');
                        });
                    }
                },
            ])
            ->where('status', DokumenNaskah::STATUS_SELESAI);

        if (! $user->isSuperAdmin()) {
            $ids = $allowedAssignmentIds ?: [0];
            if ($mode === 'masuk') {
                $query->whereHas('penerima', static function ($q) use ($ids): void {
                    $q->where('tipe', DokumenNaskahPenerima::TIPE_KEPADA)
                        ->whereIn('assignment_id', $ids);
                });
            } elseif ($mode === 'tembusan') {
                $query->whereHas('penerima', static function ($q) use ($ids): void {
                    $q->where('tipe', DokumenNaskahPenerima::TIPE_TEMBUSAN)
                        ->whereIn('assignment_id', $ids);
                });
            } else {
                $query->where(static function ($w) use ($ids): void {
                    $w->whereIn('pembuat_assignment_id', $ids)
                        ->orWhereIn('penandatangan_assignment_id', $ids);
                });
            }
        } elseif ($mode === 'masuk') {
            $query->whereHas('penerima', static fn ($q) => $q->where('tipe', DokumenNaskahPenerima::TIPE_KEPADA));
        } elseif ($mode === 'tembusan') {
            $query->whereHas('penerima', static fn ($q) => $q->where('tipe', DokumenNaskahPenerima::TIPE_TEMBUSAN));
        }

        $rows = $query
            ->when($filterStatus !== '', static function ($q) use ($filterStatus, $mode, $allowedAssignmentIds): void {
                $targetTipe = $mode === 'tembusan'
                    ? DokumenNaskahPenerima::TIPE_TEMBUSAN
                    : DokumenNaskahPenerima::TIPE_KEPADA;

                if ($filterStatus === 'belum_dibaca') {
                    $q->whereHas('penerima', static function ($sub) use ($targetTipe, $allowedAssignmentIds): void {
                        $sub->where('tipe', $targetTipe)->whereNull('dilihat_at');
                        if (! empty($allowedAssignmentIds)) {
                            $sub->whereIn('assignment_id', $allowedAssignmentIds);
                        }
                    });
                } elseif ($filterStatus === 'sudah_dibaca') {
                    $q->whereHas('penerima', static function ($sub) use ($targetTipe, $allowedAssignmentIds): void {
                        $sub->where('tipe', $targetTipe)->whereNotNull('dilihat_at');
                        if (! empty($allowedAssignmentIds)) {
                            $sub->whereIn('assignment_id', $allowedAssignmentIds);
                        }
                    });
                } elseif ($filterStatus === 'belum_disposisi') {
                    $q->whereDoesntHave('disposisi');
                } elseif ($filterStatus === 'sudah_disposisi') {
                    $q->whereHas('disposisi');
                }
            })
            ->when($filterTanggalDari !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '>=', $filterTanggalDari))
            ->when($filterTanggalSampai !== '', static fn ($q) => $q->whereDate('tanggal_dokumen', '<=', $filterTanggalSampai))
            ->orderByDesc('tanggal_dokumen')
            ->orderByDesc('id_dokumen')
            ->get();

        if (in_array($mode, ['masuk', 'tembusan'], true)) {
            $targetTipe = $mode === 'tembusan'
                ? DokumenNaskahPenerima::TIPE_TEMBUSAN
                : DokumenNaskahPenerima::TIPE_KEPADA;

            $rows = $rows->sort(function (DokumenNaskah $a, DokumenNaskah $b) use ($targetTipe, $allowedAssignmentIds, $user): int {
                $isUnread = static function (DokumenNaskah $doc) use ($targetTipe, $allowedAssignmentIds, $user): bool {
                    $penerima = $doc->penerima->where('tipe', $targetTipe);
                    if (! $user->isSuperAdmin() && ! empty($allowedAssignmentIds)) {
                        $penerima = $penerima->whereIn('assignment_id', $allowedAssignmentIds);
                    }
                    if ($penerima->isEmpty()) {
                        return false;
                    }

                    return $penerima->contains(static fn ($p) => empty($p->dilihat_at));
                };

                $aPrio = $isUnread($a) ? 0 : 1;
                $bPrio = $isUnread($b) ? 0 : 1;
                if ($aPrio !== $bPrio) {
                    return $aPrio <=> $bPrio;
                }

                $aTs = $a->tanggal_dokumen ? strtotime((string) $a->tanggal_dokumen) : 0;
                $bTs = $b->tanggal_dokumen ? strtotime((string) $b->tanggal_dokumen) : 0;
                if ($aTs !== $bTs) {
                    return $bTs <=> $aTs;
                }

                return ((int) $b->id_dokumen) <=> ((int) $a->id_dokumen);
            })->values();
        }

        return view('naskah_dinas.menu.index', compact(
            'rows',
            'mode',
            'title',
            'kodeNaskahOptions',
            'filterStatus',
            'filterTanggalDari',
            'filterTanggalSampai',
            'allowedAssignmentIds'
        ));
    }
}
