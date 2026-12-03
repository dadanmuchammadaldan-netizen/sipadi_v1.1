<?php

namespace App\Http\Controllers;

use App\Models\ArsipSipadi;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

class GlobalSearchController extends Controller
{
    /**
     * Cari dokumen terpadu berdasarkan nomor atau perihal
     * dengan pembatasan hak akses berbasis penugasan / assignment jabatan.
     */
    public function search(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid.',
                'results' => [],
            ], 401);
        }

        $queryStr = trim((string) $request->input('q', ''));
        if (mb_strlen($queryStr) < 3) {
            return response()->json([
                'success' => true,
                'results' => [],
                'message' => 'Ketik minimal 3 karakter untuk mencari dokumen.',
            ]);
        }

        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->currentAssignment;
        $assignmentId = (int) ($activeAssignment?->id ?? 0);
        $isSuperAdmin = (bool) $user->isSuperAdmin();

        $results = [];

        try {
            // 1. DOKUMEN ARSIP SIPADI (tb_arsip_sipadi)
            $arsipResults = $this->searchArsipSipadi($queryStr, $user, $isSuperAdmin);
            foreach ($arsipResults as $item) {
                $results[] = $item;
            }

            // 2. MEMORANDUM (tb_memo)
            $memoResults = $this->searchMemorandum($queryStr, $user, $userId, $assignmentId, $isSuperAdmin);
            foreach ($memoResults as $item) {
                // Hindari duplikasi jika sudah ditemukan di Arsip SIPADI
                if (! $this->hasMatchingNumber($results, $item['number'])) {
                    $results[] = $item;
                }
            }

            // 3. SURAT KELUAR (tb_surat_keluar)
            $skResults = $this->searchSuratKeluar($queryStr, $user, $userId, $assignmentId, $isSuperAdmin);
            foreach ($skResults as $item) {
                if (! $this->hasMatchingNumber($results, $item['number'])) {
                    $results[] = $item;
                }
            }

            // 4. SURAT MASUK (tb_surat_masuk)
            $smResults = $this->searchSuratMasuk($queryStr, $user, $userId, $assignmentId, $isSuperAdmin);
            foreach ($smResults as $item) {
                if (! $this->hasMatchingNumber($results, $item['number'])) {
                    $results[] = $item;
                }
            }

            // 5. SURAT TUGAS (tb_surat_tugas)
            $stResults = $this->searchSuratTugas($queryStr, $user, $userId, $assignmentId, $isSuperAdmin);
            foreach ($stResults as $item) {
                if (! $this->hasMatchingNumber($results, $item['number'])) {
                    $results[] = $item;
                }
            }
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pencarian dokumen: ' . $e->getMessage(),
                'results' => [],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'query' => $queryStr,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    private function hasMatchingNumber(array $results, ?string $number): bool
    {
        if (empty($number) || $number === 'Nomor Belum Terbit' || $number === '(Tanpa Nomor Surat)') {
            return false;
        }

        foreach ($results as $r) {
            if (! empty($r['number']) && strcasecmp(trim((string) $r['number']), trim($number)) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Search Arsip SIPADI (Direktorat Archives)
     */
    private function searchArsipSipadi(string $q, Karyawan $user, bool $isSuperAdmin): array
    {
        if (! Schema::hasTable('tb_arsip_sipadi')) {
            return [];
        }

        $query = ArsipSipadi::query()
            ->select([
                'id_arsip_sipadi',
                'sumber_modul',
                'sumber_id',
                'nomor_dokumen',
                'sumber_nomor',
                'perihal',
                'tanggal_dokumen',
                'tanggal_arsip',
                'penandatangan_nama_snapshot',
                'jabatan_penandatangan_snapshot',
                'direktorat_nama_snapshot',
                'direktorat_slug_snapshot',
                'arsip_status',
            ])
            ->where(function (Builder $b) use ($q): void {
                $b->where('nomor_dokumen', 'like', "%{$q}%")
                    ->orWhere('sumber_nomor', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%");
            });

        if (! $isSuperAdmin) {
            $query->whereHas('akses', function ($ak) use ($user): void {
                $ak->where('karyawan_id', $user->id_karyawan)
                    ->where('can_view', true)
                    ->where('is_active', true);
            });
        }

        $rows = $query->orderByDesc('tanggal_arsip')->take(5)->get();

        $items = [];
        foreach ($rows as $row) {
            $nomor = (string) ($row->nomor_dokumen ?: $row->sumber_nomor ?: '-');
            $direktoratSlug = $row->direktorat_slug_snapshot ?: 'keuangan-sdm';
            $direktoratNama = $row->direktorat_nama_snapshot ?: 'Direktorat';

            // Menentukan tipe dokumen & badge kode naskah
            $typeLabel = 'Arsip Dokumen';
            $typeBadgeClass = 'badge-primary';
            $kodeLabel = 'ARSIP';
            $targetUrl = route('arsip.sipadi.show', ['direktorat' => $direktoratSlug]);

            if ($row->sumber_modul === 'memorandum') {
                $typeLabel = 'Memorandum';
                $kodeLabel = 'MM';
                $typeBadgeClass = 'badge-primary';
                if ($row->sumber_id) {
                    $targetUrl = route('memorandum.status.show', $row->sumber_id);
                }
            } elseif ($row->sumber_modul === 'surat_keluar') {
                $typeLabel = 'Surat Keluar';
                $kodeLabel = 'SKL';
                $typeBadgeClass = 'badge-danger';
                if ($row->sumber_id) {
                    $targetUrl = route('kotakproses.suratkeluar.show', $row->sumber_id);
                }
            } elseif ($row->sumber_modul === 'surat_masuk') {
                $typeLabel = 'Surat Masuk';
                $kodeLabel = 'SM';
                $typeBadgeClass = 'badge-success';
                if ($row->sumber_id) {
                    $targetUrl = route('kotakproses.suratmasuk.show', $row->sumber_id);
                }
            }

            $tgl = $row->tanggal_dokumen ? Carbon::parse($row->tanggal_dokumen)->locale('id')->translatedFormat('d M Y')
                : ($row->tanggal_arsip ? Carbon::parse($row->tanggal_arsip)->locale('id')->translatedFormat('d M Y') : '-');

            $pejabat = trim(($row->jabatan_penandatangan_snapshot ? $row->jabatan_penandatangan_snapshot . ' — ' : '') . ($row->penandatangan_nama_snapshot ?: ''));

            $items[] = [
                'type' => $row->sumber_modul ?: 'arsip',
                'type_label' => $typeLabel,
                'kode_label' => $kodeLabel,
                'type_badge_class' => $typeBadgeClass,
                'number' => $nomor,
                'subject' => $row->perihal ?: '(Tanpa Perihal)',
                'date' => $tgl,
                'pejabat' => $pejabat ?: '-',
                'status' => 'Arsip ' . $direktoratNama,
                'is_completed' => true,
                'url' => $targetUrl,
            ];
        }

        return $items;
    }

    /**
     * Search Memorandum
     */
    private function searchMemorandum(string $q, Karyawan $user, int $userId, int $assignmentId, bool $isSuperAdmin): array
    {
        if (! Schema::hasTable('tb_memo')) {
            return [];
        }

        $query = Memo::query()
            ->with(['penandatanganKaryawan.jabatan'])
            ->select([
                'id_memo',
                'nomor_memo',
                'perihal',
                'status_memo',
                'tanggal_memo',
                'created_at',
                'penandatangan_id',
            ])
            ->where(function (Builder $b) use ($q): void {
                $b->where('nomor_memo', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%");
            });

        if (! $isSuperAdmin) {
            $query->visibleToStatus($user);
        }

        $rows = $query->orderByDesc('updated_at')->take(4)->get();

        $items = [];
        foreach ($rows as $row) {
            $isSelesai = $row->status_memo === Memo::STATUS_SELESAI;
            $url = $isSelesai
                ? route('memorandum.status.show', $row->id_memo)
                : route('kotakproses.memorandum.show', $row->id_memo);

            $statusText = match ($row->status_memo) {
                Memo::STATUS_SELESAI => 'Arsip Selesai',
                Memo::STATUS_DRAFT => 'Kotak Proses (Draf)',
                Memo::STATUS_REVISI => 'Kotak Proses (Revisi)',
                Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim' => 'Kotak Proses (Pemeriksaan)',
                Memo::STATUS_MENUNGGU_TTD => 'Kotak Proses (Menunggu TTD)',
                default => 'Kotak Proses (' . ucfirst(str_replace('_', ' ', $row->status_memo)) . ')',
            };

            $tgl = $row->tanggal_memo ? Carbon::parse($row->tanggal_memo)->locale('id')->translatedFormat('d M Y')
                : ($row->created_at ? $row->created_at->locale('id')->translatedFormat('d M Y') : '-');

            $pejabat = trim(($row->penandatanganKaryawan?->jabatan?->nama_jabatan ? $row->penandatanganKaryawan->jabatan->nama_jabatan . ' — ' : '') . ($row->penandatanganKaryawan?->nama_karyawan ?: ''));

            $items[] = [
                'type' => 'memorandum',
                'type_label' => 'Memorandum',
                'kode_label' => 'MM',
                'type_badge_class' => 'badge-primary',
                'number' => $row->nomor_memo ?: 'Nomor Belum Terbit',
                'subject' => $row->perihal ?: '(Tanpa Perihal)',
                'date' => $tgl,
                'pejabat' => $pejabat ?: '-',
                'status' => $statusText,
                'is_completed' => $isSelesai,
                'url' => $url,
            ];
        }

        return $items;
    }

    /**
     * Search Surat Keluar
     */
    private function searchSuratKeluar(string $q, Karyawan $user, int $userId, int $assignmentId, bool $isSuperAdmin): array
    {
        if (! Schema::hasTable('tb_surat_keluar')) {
            return [];
        }

        $query = SuratKeluar::query()
            ->with(['penandatangan.jabatan'])
            ->select([
                'id_surat_keluar',
                'nomor_surat',
                'perihal',
                'status_surat',
                'tanggal_surat',
                'created_at',
                'penandatangan_id',
            ])
            ->where(function (Builder $b) use ($q): void {
                $b->where('nomor_surat', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%");
            });

        if (! $isSuperAdmin) {
            $query->where(function (Builder $b) use ($userId, $assignmentId): void {
                $b->where('pembuat_id', $userId)
                    ->orWhere('pemeriksa_id', $userId)
                    ->orWhere('penandatangan_id', $userId);

                if (Schema::hasTable('tb_surat_keluar_penerima')) {
                    $b->orWhereHas('penerima', fn ($pq) => $pq->where('karyawan_id', $userId));
                }

                if (Schema::hasTable('tb_document_recipients') && $assignmentId > 0) {
                    $b->orWhereHas('documentRecipients', function ($dr) use ($assignmentId): void {
                        $dr->where('assignment_id', $assignmentId);
                    });
                }

                if (Schema::hasTable('tb_document_actors') && $assignmentId > 0) {
                    $b->orWhereHas('documentActors', function ($da) use ($assignmentId): void {
                        $da->where('assignment_id', $assignmentId);
                    });
                }
            });
        }

        $rows = $query->orderByDesc('updated_at')->take(4)->get();

        $items = [];
        foreach ($rows as $row) {
            $isSelesai = $row->status_surat === SuratKeluar::STATUS_SELESAI;
            $url = $isSelesai
                ? route('arsip.suratkeluar')
                : route('kotakproses.suratkeluar.show', $row->id_surat_keluar);

            $statusText = match ($row->status_surat) {
                SuratKeluar::STATUS_SELESAI => 'Arsip Selesai',
                SuratKeluar::STATUS_DRAFT => 'Kotak Proses (Draf)',
                SuratKeluar::STATUS_REVISI => 'Kotak Proses (Revisi)',
                SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim' => 'Kotak Proses (Pemeriksaan)',
                SuratKeluar::STATUS_MENUNGGU_TTD => 'Kotak Proses (Menunggu TTD)',
                default => 'Kotak Proses (' . ucfirst(str_replace('_', ' ', $row->status_surat)) . ')',
            };

            $tgl = $row->tanggal_surat ? Carbon::parse($row->tanggal_surat)->locale('id')->translatedFormat('d M Y')
                : ($row->created_at ? $row->created_at->locale('id')->translatedFormat('d M Y') : '-');

            $pejabat = trim(($row->penandatangan?->jabatan?->nama_jabatan ? $row->penandatangan->jabatan->nama_jabatan . ' — ' : '') . ($row->penandatangan?->nama_karyawan ?: ''));

            $items[] = [
                'type' => 'surat_keluar',
                'type_label' => 'Surat Keluar',
                'kode_label' => 'SKL',
                'type_badge_class' => 'badge-danger',
                'number' => $row->nomor_surat ?: 'Nomor Belum Terbit',
                'subject' => $row->perihal ?: '(Tanpa Perihal)',
                'date' => $tgl,
                'pejabat' => $pejabat ?: '-',
                'status' => $statusText,
                'is_completed' => $isSelesai,
                'url' => $url,
            ];
        }

        return $items;
    }

    /**
     * Search Surat Masuk
     */
    private function searchSuratMasuk(string $q, Karyawan $user, int $userId, int $assignmentId, bool $isSuperAdmin): array
    {
        if (! Schema::hasTable('tb_surat_masuk')) {
            return [];
        }

        $query = SuratMasuk::query()
            ->select([
                'id_surat_masuk',
                'nomor_surat',
                'perihal',
                'tanggal_diterima',
                'created_at',
            ])
            ->where(function (Builder $b) use ($q): void {
                $b->where('nomor_surat', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%");
            });

        if (! $isSuperAdmin) {
            $query->where(function (Builder $b) use ($user, $userId, $assignmentId): void {
                $b->where('diinput_oleh', $userId)
                    ->orWhere('tujuan_id', $userId);

                if (Schema::hasColumn('tb_surat_masuk', 'tujuan_assignment_id') && $assignmentId > 0) {
                    $b->orWhere('tujuan_assignment_id', $assignmentId);
                }

                if (Schema::hasTable('tb_surat_masuk_tembusan')) {
                    $b->orWhereHas('tembusanSuratMasuk', fn ($tq) => $tq->where('karyawan_id', $userId));
                }

                if ($user->isSekretaris()) {
                    $atasanIds = $user->getAtasanIdsForSekretaris();
                    $atasanAssignmentIds = $user->getAtasanAssignmentIdsForSekretaris();
                    if ($atasanIds !== []) {
                        $b->orWhereIn('tujuan_id', $atasanIds);
                    }
                    if ($atasanAssignmentIds !== []) {
                        $b->orWhereIn('tujuan_assignment_id', $atasanAssignmentIds);
                    }
                }
            });
        }

        $rows = $query->orderByDesc('created_at')->take(4)->get();

        $items = [];
        foreach ($rows as $row) {
            $tgl = $row->tanggal_diterima ? Carbon::parse($row->tanggal_diterima)->locale('id')->translatedFormat('d M Y')
                : ($row->created_at ? $row->created_at->locale('id')->translatedFormat('d M Y') : '-');

            $items[] = [
                'type' => 'surat_masuk',
                'type_label' => 'Surat Masuk',
                'kode_label' => 'SM',
                'type_badge_class' => 'badge-success',
                'number' => $row->nomor_surat ?: '(Tanpa Nomor Surat)',
                'subject' => $row->perihal ?: '(Tanpa Perihal)',
                'date' => $tgl,
                'pejabat' => '-',
                'status' => 'Surat Masuk',
                'is_completed' => true,
                'url' => route('kotakproses.suratmasuk.show', $row->id_surat_masuk),
            ];
        }

        return $items;
    }

    /**
     * Search Surat Tugas
     */
    private function searchSuratTugas(string $q, Karyawan $user, int $userId, int $assignmentId, bool $isSuperAdmin): array
    {
        if (! Schema::hasTable('tb_surat_tugas')) {
            return [];
        }

        $query = SuratTugas::query()
            ->with(['penandatangan.jabatan'])
            ->select([
                'id_surat_tugas',
                'nomor_surat',
                'perihal',
                'status_surat',
                'tanggal_surat',
                'created_at',
                'penandatangan_id',
            ])
            ->where(function (Builder $b) use ($q): void {
                $b->where('nomor_surat', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%");
            });

        if (! $isSuperAdmin) {
            $query->where(function (Builder $b) use ($userId, $assignmentId): void {
                $b->where('pembuat_id', $userId)
                    ->orWhere('pemeriksa_id', $userId)
                    ->orWhere('penandatangan_id', $userId);

                if (Schema::hasTable('tb_surat_tugas_personil')) {
                    $b->orWhereHas('personil', fn ($pq) => $pq->where('karyawan_id', $userId));
                }

                if (Schema::hasTable('tb_surat_tugas_pemeriksa')) {
                    $b->orWhereHas('pemeriksaRelasi', function ($pr) use ($userId, $assignmentId): void {
                        $pr->where('karyawan_id', $userId);
                        if ($assignmentId > 0) {
                            $pr->orWhere('assignment_id', $assignmentId);
                        }
                    });
                }
            });
        }

        $rows = $query->orderByDesc('updated_at')->take(4)->get();

        $items = [];
        foreach ($rows as $row) {
            $isSelesai = $row->status_surat === SuratTugas::STATUS_SELESAI;
            $url = route('kotakproses.surattugas.show', $row->id_surat_tugas);

            $statusText = match ($row->status_surat) {
                SuratTugas::STATUS_SELESAI => 'Arsip Selesai',
                SuratTugas::STATUS_DRAFT => 'Kotak Proses (Draf)',
                SuratTugas::STATUS_REVISI => 'Kotak Proses (Revisi)',
                SuratTugas::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim' => 'Kotak Proses (Pemeriksaan)',
                SuratTugas::STATUS_MENUNGGU_TTD => 'Kotak Proses (Menunggu TTD)',
                default => 'Kotak Proses (' . ucfirst(str_replace('_', ' ', $row->status_surat)) . ')',
            };

            $tgl = $row->tanggal_surat ? Carbon::parse($row->tanggal_surat)->locale('id')->translatedFormat('d M Y')
                : ($row->created_at ? $row->created_at->locale('id')->translatedFormat('d M Y') : '-');

            $pejabat = trim(($row->penandatangan?->jabatan?->nama_jabatan ? $row->penandatangan->jabatan->nama_jabatan . ' — ' : '') . ($row->penandatangan?->nama_karyawan ?: ''));

            $items[] = [
                'type' => 'surat_tugas',
                'type_label' => 'Surat Tugas',
                'kode_label' => 'ST',
                'type_badge_class' => 'badge-warning',
                'number' => $row->nomor_surat ?: 'Nomor Belum Terbit',
                'subject' => $row->perihal ?: '(Tanpa Perihal)',
                'date' => $tgl,
                'pejabat' => $pejabat ?: '-',
                'status' => $statusText,
                'is_completed' => $isSelesai,
                'url' => $url,
            ];
        }

        return $items;
    }
}
