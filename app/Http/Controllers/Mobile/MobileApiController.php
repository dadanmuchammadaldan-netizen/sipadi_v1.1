<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\DisposisiSurat;
use App\Models\DisposisiSuratDetail;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MobileApiController extends Controller
{
    /**
     * Get user profile details
     */
    public function profile(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user->loadMissing(['jabatan.direktorat', 'currentAssignment.jabatan.direktorat', 'currentAssignment.assignmentType']);

        $currentAssignment = $user->currentAssignment;
        $jabatan = $currentAssignment?->jabatan ?? $user->jabatan;
        $direktorat = $jabatan?->direktorat;

        $avatarUrl = '';
        if ($user->foto_profil) {
            $avatarUrl = asset('storage/' . ltrim($user->foto_profil, '/'));
        }

        $activeAssignments = $this->activeAssignmentsFor($user);

        return response()->json([
            'user' => [
                'id_karyawan' => $user->id_karyawan,
                'nama_karyawan' => $user->nama_karyawan,
                'nik' => $user->nik,
                'no_hp' => $user->no_hp ?? '',
                'jabatan_nama' => $jabatan?->nama_jabatan ?? 'Pegawai',
                'direktorat_nama' => $direktorat?->nama_direktorat ?? 'PT Sang Hyang Seri',
                'current_assignment_id' => $user->current_assignment_id,
                'foto_profil' => $avatarUrl,
                'has_multi_assignment' => $activeAssignments->count() > 1,
                'assignments_count' => $activeAssignments->count(),
            ],
        ]);
    }

    /**
     * Update photo profile
     */
    public function updateFotoProfil(Request $request): JsonResponse
    {
        $request->validate([
            'foto_profil' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $oldFoto = $user->foto_profil;
        $file = $request->file('foto_profil');
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = $user->id_karyawan . '_' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $user->nik) . '.' . $extension;
        $storedPath = $file->storeAs('data-karyawan/foto-profil', $filename, 'public');

        if ($storedPath === false) {
            return response()->json(['message' => 'Upload foto profil gagal disimpan.'], 422);
        }

        $user->foto_profil = $storedPath;
        $user->save();

        if (
            $oldFoto &&
            $oldFoto !== 'foto_profil/foto_profil.png' &&
            $oldFoto !== $storedPath &&
            Storage::disk('public')->exists($oldFoto)
        ) {
            Storage::disk('public')->delete($oldFoto);
        }

        return response()->json([
            'message' => 'Foto profil berhasil diperbarui.',
            'foto_profil' => asset('storage/' . $storedPath),
        ]);
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6'],
        ]);

        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (! Hash::check($request->password_lama, $user->password)) {
            return response()->json(['message' => 'Password lama tidak sesuai.'], 422);
        }

        $user->password = Hash::make($request->password_baru);
        $user->save();

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    /**
     * Update phone/wa number
     */
    public function updateNoHp(Request $request): JsonResponse
    {
        $request->validate([
            'no_hp' => ['required', 'string', 'max:20'],
        ]);

        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user->no_hp = $request->no_hp;
        $user->save();

        return response()->json(['message' => 'Nomor HP berhasil diperbarui.']);
    }

    /**
     * Get active assignments list
     */
    public function assignments(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $assignments = $this->activeAssignmentsFor($user)->map(function (JabatanAssignment $assignment) use ($user) {
            $jabatan = $assignment->jabatan;
            $direktorat = $jabatan?->direktorat?->nama_direktorat;
            $typeLabel = $assignment->assignmentType?->display_name;
            $typeCode = strtoupper((string) ($assignment->assignmentType?->code ?? ''));
            $showPrefix = $typeLabel && $typeCode !== 'DEFINITIF' && strtolower((string) $typeLabel) !== 'definitif';
            $label = trim(($showPrefix ? $typeLabel . ' ' : '') . ($jabatan?->nama_jabatan ?? '-'));

            return [
                'id' => $assignment->id,
                'jabatan_id' => $assignment->jabatan_id,
                'nama_jabatan' => $label,
                'direktorat' => $direktorat ?? 'PT Sang Hyang Seri',
                'is_primary' => (bool) $assignment->is_primary,
                'is_current' => (int) $user->current_assignment_id === (int) $assignment->id,
            ];
        });

        return response()->json([
            'assignments' => $assignments,
            'current_assignment_id' => $user->current_assignment_id,
        ]);
    }

    /**
     * Switch / Select assignment
     */
    public function selectAssignment(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'assignment_id' => ['required', 'integer'],
        ]);

        $assignment = $this->activeAssignmentsFor($user)
            ->firstWhere('id', (int) $validated['assignment_id']);

        if (! ($assignment instanceof JabatanAssignment)) {
            return response()->json(['message' => 'Assignment tidak ditemukan atau tidak aktif.'], 404);
        }

        $jabatan = $assignment->jabatan;

        DB::transaction(function () use ($user, $assignment, $jabatan): void {
            $user->forceFill([
                'current_assignment_id' => $assignment->id,
                'jabatan_id' => $assignment->jabatan_id,
                'direktorat_id' => $jabatan?->direktorat_id ?? $user->direktorat_id,
                'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $user->lvjabatan_id,
            ])->save();
        });

        $user->refresh()->loadMissing(['jabatan.direktorat', 'currentAssignment.jabatan.direktorat']);

        return response()->json([
            'message' => 'Jabatan aktif berhasil diubah.',
            'user' => [
                'id_karyawan' => $user->id_karyawan,
                'nama_karyawan' => $user->nama_karyawan,
                'current_assignment_id' => $user->current_assignment_id,
                'jabatan_nama' => $user->currentAssignment?->jabatan?->nama_jabatan ?? $user->jabatan?->nama_jabatan ?? 'Pegawai',
            ],
        ]);
    }

    /**
     * Dashboard Summary & Tracing Workflow
     */
    public function dashboardSummary(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $allowedActorUserIds = $this->allowedActorUserIds($user);

        // 1. Ringkasan Surat
        $suratMasukCount = $this->countSuratMasuk($user);
        $suratKeluarCount = $this->countSuratKeluar($user, $allowedActorUserIds);
        $disposisiMasukCount = $this->countSuratDisposisiMasuk($user);
        $disposisiKeluarCount = $this->countSuratDisposisiKeluar($user);

        // 2. Ringkasan Memorandum
        $memoMasukCount = $this->countMemoMasuk($user);
        $memoKeluarCount = $this->countMemoKeluar($user);
        $disposisiMemoMasukCount = $this->countMemoDisposisiMasuk($user);
        $disposisiMemoKeluarCount = $this->countMemoDisposisiKeluar($user);

        // 3. Tracing Workflow Kotak Proses
        $trackingSurat = $this->getTrackingSuratKeluar($allowedActorUserIds);
        $trackingMemo = $this->getTrackingMemo($allowedActorUserIds);
        $trackingSuratTugas = $this->getTrackingSuratTugas($allowedActorUserIds);

        return response()->json([
            'summary_surat' => [
                'surat_masuk' => $suratMasukCount,
                'surat_keluar' => $suratKeluarCount,
                'disposisi_masuk' => $disposisiMasukCount,
                'disposisi_keluar' => $disposisiKeluarCount,
            ],
            'summary_memo' => [
                'memo_masuk' => $memoMasukCount,
                'memo_keluar' => $memoKeluarCount,
                'disposisi_masuk' => $disposisiMemoMasukCount,
                'disposisi_keluar' => $disposisiMemoKeluarCount,
            ],
            'tracking_workflow' => [
                'surat_keluar' => $trackingSurat,
                'memorandum' => $trackingMemo,
                'surat_tugas' => $trackingSuratTugas,
            ],
        ]);
    }

    private function activeAssignmentsFor(Karyawan $user)
    {
        return JabatanAssignment::query()
            ->with(['jabatan.direktorat', 'assignmentType'])
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();
    }

    private function allowedActorUserIds(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $allowedIds = [$userId];

        if ($user->isCurrentAssignmentSekretaris() || $user->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanIdsForSekretaris());
        }

        return array_values(array_unique(array_filter(array_map('intval', $allowedIds))));
    }

    private function countSuratMasuk(Karyawan $user): int
    {
        try {
            return MobileInboxDisposisiController::visibleSuratMasukQuery($user)->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countSuratKeluar(Karyawan $user, array $allowedActorUserIds): int
    {
        try {
            $query = SuratKeluar::query();
            if (! $user->isSuperAdmin()) {
                $query->where(function (Builder $q) use ($allowedActorUserIds) {
                    $q->whereIn('pembuat_id', $allowedActorUserIds)
                        ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                        ->orWhereIn('penandatangan_id', $allowedActorUserIds);
                });
            }
            $query->where('status_surat', SuratKeluar::STATUS_SELESAI);
            return $query->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countSuratDisposisiMasuk(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return DisposisiSuratDetail::query()->whereIn('kepada_id', $actorIds)->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countSuratDisposisiKeluar(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return DisposisiSurat::query()->whereIn('dibuat_oleh', $actorIds)->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countMemoMasuk(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return Memo::query()
                ->where('status_memo', Memo::STATUS_SELESAI)
                ->whereHas('penerima', function ($q) use ($actorIds) {
                    $q->whereIn('karyawan_id', $actorIds)->where('tipe', 'kepada');
                })
                ->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countMemoKeluar(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return Memo::query()
                ->where('status_memo', Memo::STATUS_SELESAI)
                ->whereIn('pembuat_id', $actorIds)
                ->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countMemoDisposisiMasuk(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return DisposisiDetail::query()->whereIn('tb_disposisi_detail.kepada_id', $actorIds)->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function countMemoDisposisiKeluar(Karyawan $user): int
    {
        try {
            $actorIds = $this->allowedActorUserIds($user);
            return DisposisiMemo::query()->whereIn('dibuat_oleh', $actorIds)->count();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function getTrackingSuratKeluar(array $allowedActorUserIds): array
    {
        try {
            return SuratKeluar::query()
                ->with(['pembuat', 'penandatangan'])
                ->where(function (Builder $q) use ($allowedActorUserIds): void {
                    $q->where(function (Builder $draft) use ($allowedActorUserIds): void {
                        $draft->whereIn('status_surat', ['draft', 'revisi'])
                            ->whereIn('pembuat_id', $allowedActorUserIds);
                    })->orWhere(function (Builder $review) use ($allowedActorUserIds): void {
                        $review->whereIn('status_surat', ['menunggu_persetujuan', 'menunggu_pemeriksa'])
                            ->where(function (Builder $r) use ($allowedActorUserIds): void {
                                $r->whereIn('pemeriksa_id', $allowedActorUserIds)
                                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $allowedActorUserIds));
                            });
                    })->orWhere(function (Builder $sign) use ($allowedActorUserIds): void {
                        $sign->whereIn('status_surat', ['menunggu_ttd', 'menunggu_ttd_asli'])
                            ->whereIn('penandatangan_id', $allowedActorUserIds);
                    });
                })
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($sk) {
                    $status = $sk->status_surat;
                    $statusLabel = 'Draft';
                    $stageColor = '#64748b';
                    $stageTitle = 'Draf Surat';

                    if ($status === 'revisi') {
                        $statusLabel = 'Revisi';
                        $stageColor = '#dc2626';
                        $stageTitle = 'Revisi Surat';
                    } elseif (in_array($status, ['menunggu_persetujuan', 'menunggu_pemeriksa'])) {
                        $statusLabel = 'Persetujuan';
                        $stageColor = '#d97706';
                        $stageTitle = 'Persetujuan Surat';
                    } elseif (in_array($status, ['menunggu_ttd', 'menunggu_ttd_asli'])) {
                        $statusLabel = 'Finalisasi';
                        $stageColor = '#0284c7';
                        $stageTitle = 'Finalisasi TTE';
                    }

                    return [
                        'id' => $sk->id_surat_keluar,
                        'nomor_surat' => $sk->nomor_surat ?? $stageTitle,
                        'perihal' => $sk->perihal ?? '-',
                        'pembuat' => $sk->pembuat?->nama_karyawan ?? '-',
                        'tujuan' => $sk->tujuan_surat ?? '-',
                        'status' => $status,
                        'status_label' => $statusLabel,
                        'stage_color' => $stageColor,
                        'tanggal' => $sk->tanggal_surat ? date('d M Y', strtotime($sk->tanggal_surat)) : date('d M Y', strtotime($sk->created_at)),
                    ];
                })
                ->toArray();
        } catch (Throwable $e) {
            return [];
        }
    }

    private function getTrackingMemo(array $allowedActorUserIds): array
    {
        try {
            return Memo::query()
                ->with(['pembuat'])
                ->where(function (Builder $q) use ($allowedActorUserIds): void {
                    $q->where(function (Builder $draft) use ($allowedActorUserIds): void {
                        $draft->whereIn('status_memo', ['draft', 'revisi'])
                            ->whereIn('pembuat_id', $allowedActorUserIds);
                    })->orWhere(function (Builder $review) use ($allowedActorUserIds): void {
                        $review->where('status_memo', 'menunggu_persetujuan')
                            ->where(function (Builder $r) use ($allowedActorUserIds): void {
                                $r->whereIn('pemeriksa_id', $allowedActorUserIds)
                                    ->orWhereHas('approval', fn (Builder $sub) => $sub->whereIn('karyawan_id', $allowedActorUserIds));
                            });
                    })->orWhere(function (Builder $sign) use ($allowedActorUserIds): void {
                        $sign->where('status_memo', 'menunggu_ttd')
                            ->whereIn('penandatangan_id', $allowedActorUserIds);
                    });
                })
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($memo) {
                    $status = $memo->status_memo;
                    $statusLabel = 'Draft';
                    $stageColor = '#64748b';
                    $stageTitle = 'Draf Memo';

                    if ($status === 'revisi') {
                        $statusLabel = 'Revisi';
                        $stageColor = '#dc2626';
                        $stageTitle = 'Revisi Memo';
                    } elseif ($status === 'menunggu_persetujuan') {
                        $statusLabel = 'Persetujuan';
                        $stageColor = '#d97706';
                        $stageTitle = 'Persetujuan Memo';
                    } elseif ($status === 'menunggu_ttd') {
                        $statusLabel = 'Finalisasi';
                        $stageColor = '#0284c7';
                        $stageTitle = 'Finalisasi TTE Memo';
                    }

                    return [
                        'id' => $memo->id_memo,
                        'nomor_memo' => $memo->nomor_memo ?? $stageTitle,
                        'perihal' => $memo->perihal ?? '-',
                        'pembuat' => $memo->pembuat?->nama_karyawan ?? '-',
                        'status' => $status,
                        'status_label' => $statusLabel,
                        'stage_color' => $stageColor,
                        'tanggal' => $memo->tanggal_memo ? date('d M Y', strtotime($memo->tanggal_memo)) : date('d M Y', strtotime($memo->created_at)),
                    ];
                })
                ->toArray();
        } catch (Throwable $e) {
            return [];
        }
    }

    private function getTrackingSuratTugas(array $allowedActorUserIds): array
    {
        try {
            return SuratTugas::query()
                ->with(['pembuat'])
                ->where(function (Builder $q) use ($allowedActorUserIds): void {
                    $q->where(function (Builder $draft) use ($allowedActorUserIds): void {
                        $draft->whereIn('status_surat', ['draft', 'revisi'])
                            ->whereIn('pembuat_id', $allowedActorUserIds);
                    })->orWhere(function (Builder $review) use ($allowedActorUserIds): void {
                        $review->where('status_surat', 'menunggu_persetujuan')
                            ->where(function (Builder $r) use ($allowedActorUserIds): void {
                                $r->whereIn('pemeriksa_id', $allowedActorUserIds)
                                    ->orWhereHas('pemeriksaRelasi', fn (Builder $sub) => $sub->whereIn('karyawan_id', $allowedActorUserIds));
                            });
                    })->orWhere(function (Builder $sign) use ($allowedActorUserIds): void {
                        $sign->where('status_surat', 'menunggu_ttd')
                            ->whereIn('penandatangan_id', $allowedActorUserIds);
                    });
                })
                ->latest('id_surat_tugas')
                ->take(5)
                ->get()
                ->map(function (SuratTugas $st) {
                    $status = $st->status_surat;
                    $statusLabel = 'Draft';
                    $stageColor = '#64748b';
                    $stageTitle = 'Draf Surat Tugas';

                    if ($status === 'revisi') {
                        $statusLabel = 'Revisi';
                        $stageColor = '#dc2626';
                        $stageTitle = 'Revisi Surat Tugas';
                    } elseif ($status === 'menunggu_persetujuan') {
                        $statusLabel = 'Persetujuan';
                        $stageColor = '#d97706';
                        $stageTitle = 'Persetujuan Surat Tugas';
                    } elseif ($status === 'menunggu_ttd') {
                        $statusLabel = 'Finalisasi';
                        $stageColor = '#0284c7';
                        $stageTitle = 'Finalisasi TTE Surat Tugas';
                    }

                    return [
                        'id' => $st->id_surat_tugas,
                        'nomor_surat' => $st->nomor_surat ?? $stageTitle,
                        'perihal' => $st->perihal ?? '-',
                        'pembuat' => $st->pembuat?->nama_karyawan ?? '-',
                        'status' => $status,
                        'status_label' => $statusLabel,
                        'stage_color' => $stageColor,
                        'tanggal' => $st->tanggal_surat ? $st->tanggal_surat->format('d M Y') : ($st->created_at ? $st->created_at->format('d M Y') : '-'),
                    ];
                })
                ->toArray();
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Index List Surat Masuk
     */
    public function indexSuratMasuk(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $query = SuratMasuk::query();
        if (! $user->isSuperAdmin()) {
            $assignmentId = (int) ($user->current_assignment_id ?? 0);
            $query->where(function (Builder $q) use ($assignmentId, $user): void {
                if ($assignmentId > 0) {
                    $q->where('tujuan_assignment_id', $assignmentId);
                }
                $q->orWhere('tujuan_id', $user->id_karyawan);
            });
        }

        $items = $query->latest('id_surat_masuk')
            ->paginate(15)
            ->through(function ($surat) {
                return [
                    'id' => $surat->id_surat_masuk,
                    'nomor_surat' => $surat->nomor_surat ?? '-',
                    'pengirim' => $surat->pengirim ?? '-',
                    'perihal' => $surat->perihal ?? '-',
                    'tanggal_surat' => $surat->tanggal_surat ? date('d M Y', strtotime($surat->tanggal_surat)) : '-',
                    'sifat_surat' => $surat->sifat_surat ?? 'Umum',
                    'is_read' => $surat->dilihat_tujuan_at !== null,
                ];
            });

        return response()->json($items);
    }

    /**
     * Index List Surat Keluar
     */
    public function indexSuratKeluar(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $allowedActorUserIds = $this->allowedActorUserIds($user);
        $query = SuratKeluar::query();

        if (! $user->isSuperAdmin()) {
            $query->where(function (Builder $q) use ($allowedActorUserIds) {
                $q->whereIn('pembuat_id', $allowedActorUserIds)
                    ->orWhereIn('pemeriksa_id', $allowedActorUserIds)
                    ->orWhereIn('penandatangan_id', $allowedActorUserIds);
            });
        }

        $items = $query->latest('id_surat_keluar')
            ->paginate(15)
            ->through(function ($sk) {
                return [
                    'id' => $sk->id_surat_keluar,
                    'nomor_surat' => $sk->nomor_surat ?? 'Draf Surat',
                    'tujuan' => $sk->tujuan_surat ?? '-',
                    'perihal' => $sk->perihal ?? '-',
                    'status_surat' => $sk->status_surat ?? 'draft',
                    'tanggal_surat' => $sk->tanggal_surat ? date('d M Y', strtotime($sk->tanggal_surat)) : date('d M Y', strtotime($sk->created_at)),
                ];
            });

        return response()->json($items);
    }

    /**
     * Index List Disposisi
     */
    public function indexDisposisi(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $actorIds = $this->allowedActorUserIds($user);
        $query = DisposisiSuratDetail::query()
            ->with(['disposisiSurat.suratMasuk']);

        if (! $user->isSuperAdmin()) {
            $query->whereIn('kepada_id', $actorIds);
        }

        $items = $query->latest('id_disposisi_surat_detail')
            ->paginate(15)
            ->through(function ($detail) {
                $suratMasuk = $detail->disposisiSurat?->suratMasuk;
                return [
                    'id' => $detail->id_disposisi_surat_detail,
                    'nomor_surat' => $suratMasuk?->nomor_surat ?? '-',
                    'pengirim' => $suratMasuk?->pengirim ?? '-',
                    'perihal' => $suratMasuk?->perihal ?? '-',
                    'catatan' => $detail->catatan ?? '-',
                    'status_detail' => $detail->status_detail ?? 'didisposisi',
                    'tanggal' => $detail->tanggal ? date('d M Y', strtotime($detail->tanggal)) : '-',
                ];
            });

        return response()->json($items);
    }

    /**
     * Index List Memorandum
     */
    public function indexMemorandum(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $actorIds = $this->allowedActorUserIds($user);
        $type = $request->input('type', 'all'); // 'inbox', 'outbox', 'all'

        $query = Memo::query();

        if (! $user->isSuperAdmin()) {
            if ($type === 'inbox') {
                $query->whereHas('penerima', function ($q) use ($actorIds) {
                    $q->whereIn('karyawan_id', $actorIds);
                });
            } elseif ($type === 'outbox') {
                $query->whereIn('pembuat_id', $actorIds);
            } else {
                $query->where(function (Builder $q) use ($actorIds) {
                    $q->whereIn('pembuat_id', $actorIds)
                        ->orWhereHas('penerima', function ($sub) use ($actorIds) {
                            $sub->whereIn('karyawan_id', $actorIds);
                        });
                });
            }
        }

        $items = $query->latest('id_memo')
            ->paginate(15)
            ->through(function ($memo) {
                return [
                    'id' => $memo->id_memo,
                    'nomor_memo' => $memo->nomor_memo ?? 'Draf Memo',
                    'perihal' => $memo->perihal ?? '-',
                    'status_memo' => $memo->status_memo ?? 'draft',
                    'tanggal_memo' => $memo->tanggal_memo ? date('d M Y', strtotime($memo->tanggal_memo)) : date('d M Y', strtotime($memo->created_at)),
                ];
            });

        return response()->json($items);
    }
}
