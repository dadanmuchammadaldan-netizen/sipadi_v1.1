<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationFeedController extends Controller
{
    public function __invoke(NotificationService $notificationService): JsonResponse
    {
        $now = now()->toISOString();
        $counts = $notificationService->countsFor(Auth::user());

        $c = static fn (string $key): int => (int) ($counts[$key] ?? 0);

        $items = array_values(array_filter([
            // 1. MODUL MEMORANDUM
            $this->item('memo_draft', 'Draft Memorandum', 'Ada ' . $c('memo_draft') . ' draft memorandum.', $c('memo_draft'), route('memorandum.masuk'), 'note', '#64748B', $now),
            $this->item('memo_revisi', 'Revisi Memorandum', 'Ada ' . $c('memo_revisi') . ' memorandum perlu revisi.', $c('memo_revisi'), route('memorandum.masuk'), 'note', '#EF4444', $now),
            $this->item('memo_persetujuan', 'Memo Menunggu Persetujuan', 'Ada ' . $c('memo_persetujuan') . ' memorandum menunggu persetujuan.', $c('memo_persetujuan'), route('memorandum.masuk'), 'approval', '#EAB308', $now),
            $this->item('memo_ttd', 'Memo Menunggu TTE', 'Ada ' . $c('memo_ttd') . ' memorandum menunggu TTE.', $c('memo_ttd'), route('memorandum.masuk'), 'signature', '#F59E0B', $now),
            $this->item('memorandum_masuk', 'Memorandum Masuk', 'Ada ' . $c('memorandum_masuk') . ' memorandum masuk baru.', $c('memorandum_masuk'), route('memorandum.masuk'), 'note', '#8847E8', $now),
            $this->item('memorandum_disposisi_masuk', 'Disposisi Masuk Memo', 'Ada ' . $c('memorandum_disposisi_masuk') . ' disposisi masuk memorandum.', $c('memorandum_disposisi_masuk'), route('memorandum.disposisi.masuk'), 'send', '#F59E0B', $now),
            $this->item('memorandum_tembusan', 'Tembusan Masuk Memo', 'Ada ' . $c('memorandum_tembusan') . ' tembusan masuk memorandum.', $c('memorandum_tembusan'), route('memorandum.tembusan'), 'mail', '#8B5CF6', $now),
            $this->item('memorandum_tembusan_disposisi', 'Tembusan Disposisi Memo', 'Ada ' . $c('memorandum_tembusan_disposisi') . ' tembusan disposisi memorandum.', $c('memorandum_tembusan_disposisi'), route('memorandum.tembusan.disposisi'), 'mail', '#6366F1', $now),

            // 2. MODUL SURAT (KELUAR & MASUK)
            $this->item('surat_draft', 'Draft Surat Keluar', 'Ada ' . $c('surat_draft') . ' draft surat keluar.', $c('surat_draft'), route('kuota-backdate.surat-keluar.index'), 'send', '#64748B', $now),
            $this->item('surat_revisi', 'Revisi Surat Keluar', 'Ada ' . $c('surat_revisi') . ' surat keluar perlu revisi.', $c('surat_revisi'), route('kuota-backdate.surat-keluar.index'), 'send', '#EF4444', $now),
            $this->item('surat_persetujuan', 'Surat Menunggu Persetujuan', 'Ada ' . $c('surat_persetujuan') . ' surat menunggu persetujuan.', $c('surat_persetujuan'), route('kuota-backdate.surat-keluar.index'), 'fact_check', '#3B82F6', $now),
            $this->item('surat_finalisasi', 'Surat Menunggu TTE', 'Ada ' . $c('surat_finalisasi') . ' surat menunggu TTE / finalisasi.', $c('surat_finalisasi'), route('kuota-backdate.surat-keluar.index'), 'signature', '#10B981', $now),
            $this->item('surat_menunggu_ttd_asli', 'Surat Menunggu TTD Asli', 'Ada ' . $c('surat_menunggu_ttd_asli') . ' surat menunggu TTD asli.', $c('surat_menunggu_ttd_asli'), route('kuota-backdate.surat-keluar.index'), 'signature', '#F97316', $now),
            $this->item('surat_masuk', 'Surat Masuk', 'Ada ' . $c('surat_masuk') . ' surat masuk baru.', $c('surat_masuk'), route('kuota-backdate.surat-masuk.index'), 'inbox', '#1E7CF9', $now),
            $this->item('surat_disposisi_masuk', 'Disposisi Masuk Surat', 'Ada ' . $c('surat_disposisi_masuk') . ' disposisi masuk surat.', $c('surat_disposisi_masuk'), route('surat.disposisi.masuk'), 'send', '#63B934', $now),
            $this->item('surat_tembusan_masuk', 'Tembusan Surat Masuk', 'Ada ' . $c('surat_tembusan_masuk') . ' tembusan surat masuk.', $c('surat_tembusan_masuk'), route('surat.tembusan.masuk'), 'mail', '#8B5CF6', $now),
            $this->item('surat_tembusan_disposisi', 'Tembusan Disposisi Surat', 'Ada ' . $c('surat_tembusan_disposisi') . ' tembusan disposisi surat.', $c('surat_tembusan_disposisi'), route('surat.disposisi.masuk'), 'mail', '#6366F1', $now),

            // 3. MODUL SURAT TUGAS
            $this->item('surat_tugas_draft', 'Draft Surat Tugas', 'Ada ' . $c('surat_tugas_draft') . ' draft surat tugas.', $c('surat_tugas_draft'), route('kotakproses.surattugas.draft'), 'checklist', '#64748B', $now),
            $this->item('surat_tugas_persetujuan', 'Surat Tugas Persetujuan', 'Ada ' . $c('surat_tugas_persetujuan') . ' surat tugas menunggu persetujuan.', $c('surat_tugas_persetujuan'), route('kotakproses.surattugas.persetujuan'), 'fact_check', '#0D9488', $now),
            $this->item('surat_tugas_finalisasi', 'Surat Tugas Menunggu TTE', 'Ada ' . $c('surat_tugas_finalisasi') . ' surat tugas menunggu TTE.', $c('surat_tugas_finalisasi'), route('kotakproses.surattugas.finalisasi'), 'signature', '#0284C7', $now),
        ], static fn (array $item): bool => $item['count'] > 0));

        return response()->json([
            'items' => $items,
            'total' => $c('total'),
        ]);
    }

    /**
     * @return array{id:string,key:string,type:string,title:string,message:string,url:string,is_read:bool,created_at:string,count:int,icon:string,badge_color:string,color:string,time_label:string}
     */
    private function item(
        string $key,
        string $title,
        string $message,
        int $count,
        string $url,
        string $icon,
        string $color,
        string $createdAt,
    ): array {
        return [
            'id' => $key,
            'key' => $key,
            'type' => $key,
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'is_read' => $count <= 0,
            'created_at' => $createdAt,
            'count' => $count,
            'icon' => $icon,
            'badge_color' => $color,
            'color' => $color,
            'time_label' => 'Baru saja',
        ];
    }
}
