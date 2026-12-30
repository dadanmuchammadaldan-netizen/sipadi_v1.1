<?php

namespace App\Http\Controllers\DokumenNaskah;

use App\Http\Controllers\Controller;
use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\DokumenNaskah\DokumenNaskahDisposisi;
use App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail;
use App\Models\JabatanAssignment;
use App\Models\NotaDinas\NotaDinas;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\UrgensiDisposisi;
use App\Support\JabatanOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NaskahDinasDisposisiController extends Controller
{
    public function masuk(Request $request): View
    {
        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = DokumenNaskahDisposisiDetail::query()
            ->with([
                'disposisi.dokumen.kodeNaskah',
                'disposisi.dokumen.pembuatAssignment.jabatan',
                'disposisi.dokumen.penerima',
                'disposisi.urgensi',
                'dari',
                'dariAssignment.jabatan',
                'kepada',
                'kepadaAssignment.jabatan',
            ])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedIds): void {
                $q->whereIn('kepada_assignment_id', $allowedIds ?: [0]);
            })
            ->when($request->query('status') === 'belum_dibaca', static fn ($q) => $q->whereNull('dilihat_at'))
            ->when($request->query('status') === 'sudah_dibaca', static fn ($q) => $q->whereNotNull('dilihat_at'))
            ->when($request->query('status') === 'selesai', static fn ($q) => $q->where('status', DokumenNaskahDisposisiDetail::STATUS_SELESAI))
            ->when($request->query('status') === 'didisposisi', static fn ($q) => $q->where('status', DokumenNaskahDisposisiDetail::STATUS_DIDISPOSISI))
            ->orderByRaw('CASE WHEN dilihat_at IS NULL THEN 0 ELSE 1 END ASC')
            ->latest('id')
            ->get();

        return view('naskah_dinas.disposisi.index', [
            'mode' => 'masuk',
            'title' => 'Disposisi Masuk Nota Dinas',
            'rows' => $rows,
        ]);
    }

    public function keluar(Request $request): View
    {
        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = DokumenNaskahDisposisiDetail::query()
            ->with([
                'disposisi.dokumen.kodeNaskah',
                'disposisi.dokumen.pembuatAssignment.jabatan',
                'disposisi.dokumen.penerima',
                'disposisi.urgensi',
                'dari',
                'dariAssignment.jabatan',
                'kepada',
                'kepadaAssignment.jabatan',
            ])
            ->when(! $user->isSuperAdmin(), static function ($q) use ($allowedIds): void {
                $q->whereIn('dari_assignment_id', $allowedIds ?: [0]);
            })
            ->when($request->query('status') === 'selesai', static fn ($q) => $q->where('status', DokumenNaskahDisposisiDetail::STATUS_SELESAI))
            ->when($request->query('status') === 'didisposisi', static fn ($q) => $q->where('status', DokumenNaskahDisposisiDetail::STATUS_DIDISPOSISI))
            ->orderByRaw('CASE WHEN dilihat_at IS NULL THEN 0 ELSE 1 END ASC')
            ->latest('id')
            ->get();

        return view('naskah_dinas.disposisi.index', [
            'mode' => 'keluar',
            'title' => 'Disposisi Keluar Nota Dinas',
            'rows' => $rows,
        ]);
    }

    public function create(int $id): View|RedirectResponse
    {
        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $dokumen = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'kodeArsip',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
            ])
            ->where('status', DokumenNaskah::STATUS_SELESAI)
            ->findOrFail($id);

        $sumber = request('from') === 'tembusan'
            ? DokumenNaskahDisposisi::SUMBER_TEMBUSAN
            : DokumenNaskahDisposisi::SUMBER_MASUK;

        $alreadyDisposed = DokumenNaskahDisposisi::query()
            ->where('dokumen_id', $dokumen->id_dokumen)
            ->where('status', DokumenNaskahDisposisi::STATUS_AKTIF)
            ->where('sumber', $sumber)
            ->where(static function ($q) use ($user, $allowedIds): void {
                $q->where('dibuat_oleh', $user->id_karyawan);
                if (! empty($allowedIds)) {
                    $q->orWhereIn('assignment_id', $allowedIds);
                }
            })
            ->exists();

        if ($alreadyDisposed) {
            $warningMsg = $sumber === DokumenNaskahDisposisi::SUMBER_TEMBUSAN
                ? 'Tembusan Nota Dinas ini sudah pernah didisposisikan. Silakan cek.'
                : 'Nota Dinas ini sudah pernah didisposisikan. Silakan cek.';

            return redirect()
                ->route('naskah-dinas.disposisi.keluar')
                ->with('warning', $warningMsg);
        }

        $bawahanJabatanIds = $this->descendantJabatanIdsForUser($user);

        $assignmentOptions = empty($bawahanJabatanIds) && ! $user->isSuperAdmin()
            ? collect()
            : JabatanAssignment::query()
                ->with(['karyawan', 'jabatan'])
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('jabatan_id', $bawahanJabatanIds))
                ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
                ->get()
                ->sortBy(static fn (JabatanAssignment $a): array => JabatanOrder::sortKey(
                    $a->displayJabatanLabel(),
                    (string) ($a->karyawan?->nama_karyawan ?? '')
                ))
                ->values();

        return view('naskah_dinas.disposisi.create', [
            'dokumen' => $dokumen,
            'assignmentOptions' => $assignmentOptions,
            'urgensiOptions' => UrgensiDisposisi::query()->orderBy('id_urgensi_disposisi')->get(),
            'perintahOptions' => PerintahDisposisi::query()->where('status_id', 1)->orderBy('id_disposisi')->get(),
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kepada_assignment_ids' => ['required', 'array', 'min:1'],
            'kepada_assignment_ids.*' => ['integer', 'distinct'],
            'urgensi_disposisi_id' => ['required', 'integer'],
            'perintah_ids' => ['nullable', 'array'],
            'perintah_ids.*' => ['integer', 'distinct'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $dokumen = DokumenNaskah::query()
            ->where('status', DokumenNaskah::STATUS_SELESAI)
            ->findOrFail($id);

        $dariAssignmentId = $allowedIds[0] ?? (int) ($user->currentAssignment?->id ?? 0);
        if ($dariAssignmentId <= 0 && ! $user->isSuperAdmin()) {
            return back()->with('error', 'Jabatan aktif pengirim disposisi tidak ditemukan.');
        }

        $sumber = request('from') === 'tembusan'
            ? DokumenNaskahDisposisi::SUMBER_TEMBUSAN
            : DokumenNaskahDisposisi::SUMBER_MASUK;

        $alreadyDisposed = DokumenNaskahDisposisi::query()
            ->where('dokumen_id', $dokumen->id_dokumen)
            ->where('status', DokumenNaskahDisposisi::STATUS_AKTIF)
            ->where('sumber', $sumber)
            ->where(static function ($q) use ($user, $allowedIds): void {
                $q->where('dibuat_oleh', $user->id_karyawan);
                if (! empty($allowedIds)) {
                    $q->orWhereIn('assignment_id', $allowedIds);
                }
            })
            ->exists();

        if ($alreadyDisposed) {
            $warningMsg = $sumber === DokumenNaskahDisposisi::SUMBER_TEMBUSAN
                ? 'Tembusan Nota Dinas ini sudah pernah didisposisikan. Silakan cek.'
                : 'Nota Dinas ini sudah pernah didisposisikan. Silakan cek.';

            return redirect()
                ->route('naskah-dinas.disposisi.keluar')
                ->with('warning', $warningMsg);
        }

        $targetAssignments = JabatanAssignment::query()
            ->whereIn('id', $validated['kepada_assignment_ids'])
            ->get()
            ->keyBy('id');

        if ($targetAssignments->isEmpty()) {
            return back()->with('error', 'Penerima disposisi tidak valid.');
        }

        DB::transaction(static function () use ($dokumen, $user, $dariAssignmentId, $validated, $targetAssignments, $sumber): void {
            $disposisi = DokumenNaskahDisposisi::create([
                'dokumen_id' => $dokumen->id_dokumen,
                'dibuat_oleh' => $user->id_karyawan,
                'assignment_id' => $dariAssignmentId > 0 ? $dariAssignmentId : null,
                'urgensi_disposisi_id' => $validated['urgensi_disposisi_id'] ?? null,
                'status' => DokumenNaskahDisposisi::STATUS_AKTIF,
                'sumber' => $sumber,
            ]);

            foreach ($targetAssignments as $assignment) {
                DokumenNaskahDisposisiDetail::create([
                    'disposisi_id' => $disposisi->id,
                    'dari_id' => $user->id_karyawan,
                    'dari_assignment_id' => $dariAssignmentId > 0 ? $dariAssignmentId : null,
                    'kepada_id' => $assignment->karyawan_id,
                    'kepada_assignment_id' => $assignment->id,
                    'perintah_ids' => array_values(array_map('intval', $validated['perintah_ids'] ?? [])),
                    'catatan' => $validated['catatan'] ?? null,
                    'status' => DokumenNaskahDisposisiDetail::STATUS_DIDISPOSISI,
                ]);
            }
        });

        return redirect()
            ->route('naskah-dinas.disposisi.keluar')
            ->with('success', 'Disposisi Nota Dinas berhasil dikirim.');
    }

    public function show(int $detailId): View
    {
        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $detail = DokumenNaskahDisposisiDetail::query()
            ->with([
                'disposisi.dokumen.kodeNaskah',
                'disposisi.dokumen.kodeArsip',
                'disposisi.dokumen.pembuat',
                'disposisi.dokumen.pembuatAssignment.jabatan',
                'disposisi.dokumen.penandatangan',
                'disposisi.dokumen.penandatanganAssignment.jabatan',
                'disposisi.dokumen.penerima.karyawan',
                'disposisi.dokumen.penerima.assignment.jabatan',
                'disposisi.dokumen.approvals.karyawan',
                'disposisi.dokumen.approvals.assignment.jabatan',
                'disposisi.dokumen.files',
                'disposisi.dokumen.disposisi.urgensi',
                'disposisi.dokumen.disposisi.details.dari',
                'disposisi.dokumen.disposisi.details.dariAssignment.jabatan',
                'disposisi.dokumen.disposisi.details.kepada',
                'disposisi.dokumen.disposisi.details.kepadaAssignment.jabatan',
                'disposisi.urgensi',
                'disposisi.details.dariAssignment.jabatan',
                'disposisi.details.kepadaAssignment.jabatan',
                'dari',
                'dariAssignment.jabatan',
                'kepada',
                'kepadaAssignment.jabatan',
            ])
            ->findOrFail($detailId);

        if (
            in_array((int) $detail->kepada_assignment_id, $allowedIds, true)
            && $detail->dilihat_at === null
        ) {
            $detail->update(['dilihat_at' => now()]);
        }

        return view('naskah_dinas.disposisi.show', [
            'detail' => $detail,
            'dokumen' => $detail->disposisi?->dokumen,
            'urgensiOptions' => UrgensiDisposisi::query()->orderBy('id_urgensi_disposisi')->get(),
            'perintahOptions' => PerintahDisposisi::query()->where('status_id', 1)->orderBy('id_disposisi')->get(),
        ]);
    }

    public function storeTanggapan(Request $request, int $detailId): RedirectResponse
    {
        $validated = $request->validate([
            'tanggapan' => ['required', 'string', 'max:2000'],
        ]);

        $user = Auth::user();
        $allowedIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $detail = DokumenNaskahDisposisiDetail::findOrFail($detailId);
        abort_unless(
            $user->isSuperAdmin() || in_array((int) $detail->kepada_assignment_id, $allowedIds, true),
            403
        );

        $detail->update([
            'tanggapan' => $validated['tanggapan'],
            'status' => DokumenNaskahDisposisiDetail::STATUS_SELESAI,
        ]);

        return back()->with('success', 'Tanggapan disposisi berhasil disimpan.');
    }

    public function cetakRiwayat(int $dokumenId)
    {
        $dokumen = DokumenNaskah::query()
            ->with([
                'kodeNaskah',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'disposisi.urgensi',
                'disposisi.details.dari',
                'disposisi.details.dariAssignment.jabatan',
                'disposisi.details.kepada',
                'disposisi.details.kepadaAssignment.jabatan',
            ])
            ->findOrFail($dokumenId);

        $perintahMap = PerintahDisposisi::query()
            ->pluck('nama_perintah', 'id_disposisi')
            ->all();

        $riwayatRows = $dokumen->disposisi
            ->flatMap(static fn ($d) => $d->details->map(static function ($det) use ($d) {
                $det->setRelation('disposisi', $d);
                return $det;
            }))
            ->sortBy(static fn ($det): array => JabatanOrder::sortKey(
                (string) ($det->dariAssignment?->jabatan?->nama_jabatan ?? ''),
                (string) ($det->dari?->nama_karyawan ?? '')
            ))
            ->values();

        $pdf = Pdf::loadView('naskah_dinas.disposisi.cetak_riwayat', [
            'dokumen' => $dokumen,
            'riwayatRows' => $riwayatRows,
            'perintahMap' => $perintahMap,
        ])->setPaper('A4', 'portrait');

        $safeNomor = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($dokumen->nomor_dokumen ?: ('ND-'.$dokumen->id_dokumen)));

        return $pdf->stream('Riwayat-Disposisi-'.$safeNomor.'.pdf');
    }

    private function descendantJabatanIdsForUser($user): array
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

            return array_values(array_unique(array_map(static fn ($r): int => (int) $r->id_bawah, $rows)));
        } catch (\Throwable) {
            return [];
        }
    }
}
