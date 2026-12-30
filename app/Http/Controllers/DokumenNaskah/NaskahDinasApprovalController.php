<?php

namespace App\Http\Controllers\DokumenNaskah;

use App\Http\Controllers\Controller;
use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\DokumenNaskah\DokumenNaskahApproval;
use App\Models\DokumenNaskah\DokumenNaskahFile;
use App\Models\NotaDinas\NotaDinas;
use App\Services\DokumenNaskah\GenerateNomorDokumenNaskah;
use App\Services\DokumenNaskah\NaskahDinasPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NaskahDinasApprovalController extends Controller
{
    public function pemeriksa()
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = DokumenNaskahApproval::query()
            ->with([
                'dokumen.kodeNaskah',
                'dokumen.penandatangan',
                'dokumen.penandatanganAssignment.jabatan',
                'dokumen.penandatanganAssignment.assignmentType',
                'dokumen.penerima.assignment.jabatan',
            ])
            ->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)
            ->whereIn('status', [DokumenNaskahApproval::STATUS_PENDING, DokumenNaskahApproval::STATUS_MENUNGGU_GILIRAN])
            ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $allowedAssignmentIds ?: [0]))
            ->whereHas('dokumen', static fn ($q) => $q->where('status', DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN))
            ->orderByDesc('id')
            ->get();

        return view('naskah_dinas.kotakproses.persetujuan', compact('rows'));
    }

    public function penandatangan()
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $rows = DokumenNaskahApproval::query()
            ->with([
                'dokumen.kodeNaskah',
                'dokumen.pembuat',
                'dokumen.pembuatAssignment.jabatan',
                'dokumen.pembuatAssignment.assignmentType',
                'dokumen.penerima.assignment.jabatan',
            ])
            ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
            ->where('status', DokumenNaskahApproval::STATUS_PENDING)
            ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $allowedAssignmentIds ?: [0]))
            ->whereHas('dokumen', static fn ($q) => $q->where('status', DokumenNaskah::STATUS_MENUNGGU_TTD))
            ->orderByDesc('id')
            ->get();

        return view('naskah_dinas.kotakproses.finalisasi', compact('rows'));
    }

    public function approvePemeriksa(Request $request, int $id)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        DB::transaction(function () use ($request, $id, $user, $allowedAssignmentIds): void {
            $dokumen = DokumenNaskah::lockForUpdate()->findOrFail($id);
            $approval = $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)
                ->where('status', DokumenNaskahApproval::STATUS_PENDING)
                ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $allowedAssignmentIds ?: [0]))
                ->firstOrFail();

            $approval->update([
                'status' => DokumenNaskahApproval::STATUS_DISETUJUI,
                'catatan' => $request->input('catatan'),
                'approved_at' => now(),
            ]);

            $nextPemeriksa = $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PEMERIKSA)
                ->where('urutan', '>', $approval->urutan)
                ->orderBy('urutan')
                ->first();

            if ($nextPemeriksa) {
                $nextPemeriksa->update(['status' => DokumenNaskahApproval::STATUS_PENDING]);
            } else {
                $dokumen->update(['status' => DokumenNaskah::STATUS_MENUNGGU_TTD]);
                $dokumen->approvals()
                    ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
                    ->update(['status' => DokumenNaskahApproval::STATUS_PENDING]);
            }
        });

        return redirect()
            ->route('naskah-dinas.kotakproses.persetujuan')
            ->with('success', 'Naskah Dinas berhasil disetujui.');
    }

    public function returnKonseptor(Request $request, int $id)
    {
        $request->validate(['catatan' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $id): void {
            $dokumen = DokumenNaskah::lockForUpdate()->findOrFail($id);
            $approval = $dokumen->approvals()
                ->where('status', DokumenNaskahApproval::STATUS_PENDING)
                ->firstOrFail();

            $approval->update([
                'status' => DokumenNaskahApproval::STATUS_DIKEMBALIKAN,
                'catatan' => $request->input('catatan'),
                'approved_at' => now(),
            ]);

            $dokumen->update(['status' => DokumenNaskah::STATUS_REVISI]);
        });

        return redirect()
            ->route('naskah-dinas.kotakproses.show', $id)
            ->with('warning', 'Naskah Dinas dikembalikan ke konseptor untuk revisi.');
    }

    public function approveTtd(Request $request, int $id)
    {
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        $dokumen = DB::transaction(function () use ($request, $id, $user, $allowedAssignmentIds): DokumenNaskah {
            $dokumen = DokumenNaskah::with('kodeNaskah')->lockForUpdate()->findOrFail($id);
            $approval = $dokumen->approvals()
                ->where('role', DokumenNaskahApproval::ROLE_PENANDATANGAN)
                ->where('status', DokumenNaskahApproval::STATUS_PENDING)
                ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $allowedAssignmentIds ?: [0]))
                ->firstOrFail();

            $tanggalResmi = $dokumen->tanggal_dokumen?->toDateString() ?? now()->toDateString();
            $urut = GenerateNomorDokumenNaskah::nextUrutForAssignment(
                (int) $dokumen->penandatangan_assignment_id,
                $tanggalResmi
            );
            $nomor = GenerateNomorDokumenNaskah::formatNomor(
                (int) $dokumen->kodenaskah_id,
                (int) $dokumen->kodearsip_id,
                (int) $dokumen->penandatangan_assignment_id,
                $tanggalResmi,
                $urut
            );

            $approval->update([
                'status' => DokumenNaskahApproval::STATUS_DISETUJUI,
                'catatan' => $request->input('catatan'),
                'approved_at' => now(),
            ]);

            $dokumen->update([
                'nomor_dokumen' => $nomor,
                'tanggal_dokumen' => $tanggalResmi,
                'status' => DokumenNaskah::STATUS_SELESAI,
            ]);

            return $dokumen->fresh([
                'kodeNaskah',
                'kodeArsip',
                'pembuat',
                'pembuatAssignment.jabatan',
                'penandatangan',
                'penandatanganAssignment.jabatan',
                'penerima.karyawan',
                'penerima.assignment.jabatan',
            ]);
        });

        // File PDF final dibuat otomatis 1 kali saat pertama kali dibuka di endpoint cetakPdf()
        // lalu disimpan ke disk agar klik Setujui (TTE) selalu instan tanpa menunggu DomPDF.
        return redirect()
            ->route('naskah-dinas.kotakproses.finalisasi')
            ->with('success', "Naskah Dinas berhasil ditandatangani dengan nomor {$dokumen->nomor_dokumen}.");
    }
}
