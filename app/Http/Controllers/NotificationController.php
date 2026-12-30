<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __invoke(NotificationService $notificationService): JsonResponse
    {
        if (request()->hasSession()) {
            request()->session()->reflash();
        }

        $counts = $notificationService->countsFor(Auth::user());

        return response()->json([
            'memo_draft' => $counts['memo_draft'],
            'memo_revisi' => $counts['memo_revisi'],
            'memo_persetujuan' => $counts['memo_persetujuan'],
            'memo_ttd' => $counts['memo_ttd'],
            'nd_draft' => $counts['nd_draft'] ?? 0,
            'nd_revisi' => $counts['nd_revisi'] ?? 0,
            'nd_persetujuan' => $counts['nd_persetujuan'] ?? 0,
            'nd_ttd' => $counts['nd_ttd'] ?? 0,
            'nd_masuk' => $counts['nd_masuk'] ?? 0,
            'nd_tembusan' => $counts['nd_tembusan'] ?? 0,
            'nd_disposisi_masuk' => $counts['nd_disposisi_masuk'] ?? 0,
            'nota_dinas' => $counts['nota_dinas'] ?? 0,
            'surat_draft' => $counts['surat_draft'],
            'surat_tugas_draft' => $counts['surat_tugas_draft'],
            'surat_tugas_persetujuan' => $counts['surat_tugas_persetujuan'] ?? 0,
            'surat_tugas_finalisasi' => $counts['surat_tugas_finalisasi'] ?? 0,
            'surat_tugas_status' => $counts['surat_tugas_status'] ?? 0,
            'surat_revisi' => $counts['surat_revisi'],
            'surat_persetujuan' => $counts['surat_persetujuan'],
            'surat_persetujuan_menunggu_giliran' => $counts['surat_persetujuan_menunggu_giliran'] ?? 0,
            'surat_finalisasi' => $counts['surat_finalisasi'],
            'surat_menunggu_ttd_asli' => $counts['surat_menunggu_ttd_asli'],
            'surat_masuk' => $counts['surat_masuk'],
            'surat_disposisi_masuk' => $counts['surat_disposisi_masuk'],
            'surat_tembusan_masuk' => $counts['surat_tembusan_masuk'],
            'surat_tembusan_disposisi' => $counts['surat_tembusan_disposisi'],
            'memorandum_masuk' => $counts['memorandum_masuk'],
            'memorandum_tembusan' => $counts['memorandum_tembusan'],
            'memorandum_tembusan_disposisi' => $counts['memorandum_tembusan_disposisi'],
            'memorandum_disposisi_masuk' => $counts['memorandum_disposisi_masuk'],
            'memorandum' => $counts['memorandum'],
            'surat_keluar' => $counts['surat_keluar'],
            'total' => $counts['total'],
        ]);
    }
}
