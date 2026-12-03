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

        $items = array_values(array_filter([
            $this->item(
                key: 'surat_masuk',
                title: 'Surat Masuk',
                message: $counts['surat_masuk'] > 0
                    ? 'Ada ' . $counts['surat_masuk'] . ' surat masuk baru.'
                    : 'Tidak ada surat masuk baru.',
                count: $counts['surat_masuk'],
                url: route('kuota-backdate.surat-masuk.index'),
                icon: 'inbox',
                color: '#1E7CF9',
                createdAt: $now
            ),
            $this->item(
                key: 'surat_disposisi_masuk',
                title: 'Disposisi Masuk',
                message: $counts['surat_disposisi_masuk'] > 0
                    ? 'Ada ' . $counts['surat_disposisi_masuk'] . ' disposisi masuk baru.'
                    : 'Tidak ada disposisi masuk baru.',
                count: $counts['surat_disposisi_masuk'],
                url: route('surat.disposisi.masuk'),
                icon: 'send',
                color: '#63B934',
                createdAt: $now
            ),
            $this->item(
                key: 'surat_tembusan_masuk',
                title: 'Tembusan Surat Masuk',
                message: $counts['surat_tembusan_masuk'] > 0
                    ? 'Ada ' . $counts['surat_tembusan_masuk'] . ' tembusan surat masuk baru.'
                    : 'Tidak ada tembusan surat masuk baru.',
                count: $counts['surat_tembusan_masuk'],
                url: route('surat.tembusan.masuk'),
                icon: 'mail',
                color: '#8B5CF6',
                createdAt: $now
            ),
            $this->item(
                key: 'surat_persetujuan',
                title: 'Surat Menunggu Persetujuan',
                message: $counts['surat_persetujuan'] > 0
                    ? 'Ada ' . $counts['surat_persetujuan'] . ' surat menunggu persetujuan.'
                    : 'Tidak ada surat yang menunggu persetujuan.',
                count: $counts['surat_persetujuan'],
                url: route('kuota-backdate.surat-keluar.index'),
                icon: 'fact_check',
                color: '#3B82F6',
                createdAt: $now
            ),
            $this->item(
                key: 'surat_finalisasi',
                title: 'Surat Finalisasi',
                message: $counts['surat_finalisasi'] > 0
                    ? 'Ada ' . $counts['surat_finalisasi'] . ' surat menunggu finalisasi.'
                    : 'Tidak ada surat yang menunggu finalisasi.',
                count: $counts['surat_finalisasi'],
                url: route('kuota-backdate.surat-keluar.index'),
                icon: 'checklist',
                color: '#10B981',
                createdAt: $now
            ),
            $this->item(
                key: 'surat_menunggu_ttd_asli',
                title: 'Surat Menunggu TTD Asli',
                message: $counts['surat_menunggu_ttd_asli'] > 0
                    ? 'Ada ' . $counts['surat_menunggu_ttd_asli'] . ' surat menunggu TTD asli.'
                    : 'Tidak ada surat yang menunggu TTD asli.',
                count: $counts['surat_menunggu_ttd_asli'],
                url: route('kuota-backdate.surat-keluar.index'),
                icon: 'signature',
                color: '#F97316',
                createdAt: $now
            ),
            $this->item(
                key: 'memorandum_masuk',
                title: 'Memorandum Masuk',
                message: $counts['memorandum_masuk'] > 0
                    ? 'Ada ' . $counts['memorandum_masuk'] . ' memorandum masuk baru.'
                    : 'Tidak ada memorandum masuk baru.',
                count: $counts['memorandum_masuk'],
                url: route('memorandum.masuk'),
                icon: 'note',
                color: '#8847E8',
                createdAt: $now
            ),
            $this->item(
                key: 'memorandum_tembusan',
                title: 'Tembusan Memorandum',
                message: $counts['memorandum_tembusan'] > 0
                    ? 'Ada ' . $counts['memorandum_tembusan'] . ' tembusan memorandum baru.'
                    : 'Tidak ada tembusan memorandum baru.',
                count: $counts['memorandum_tembusan'],
                url: route('memorandum.tembusan'),
                icon: 'mail',
                color: '#8B5CF6',
                createdAt: $now
            ),
            $this->item(
                key: 'memorandum_disposisi_masuk',
                title: 'Disposisi Memorandum Masuk',
                message: $counts['memorandum_disposisi_masuk'] > 0
                    ? 'Ada ' . $counts['memorandum_disposisi_masuk'] . ' disposisi memorandum masuk baru.'
                    : 'Tidak ada disposisi memorandum masuk baru.',
                count: $counts['memorandum_disposisi_masuk'],
                url: route('memorandum.disposisi.masuk'),
                icon: 'approval',
                color: '#F59E0B',
                createdAt: $now
            ),
            $this->item(
                key: 'memorandum_tembusan_disposisi',
                title: 'Tembusan Disposisi Memorandum',
                message: $counts['memorandum_tembusan_disposisi'] > 0
                    ? 'Ada ' . $counts['memorandum_tembusan_disposisi'] . ' tembusan disposisi memorandum baru.'
                    : 'Tidak ada tembusan disposisi memorandum baru.',
                count: $counts['memorandum_tembusan_disposisi'],
                url: route('memorandum.tembusan.disposisi'),
                icon: 'mail',
                color: '#6366F1',
                createdAt: $now
            ),
            $this->item(
                key: 'memo_persetujuan',
                title: 'Memo Menunggu Persetujuan',
                message: $counts['memo_persetujuan'] > 0
                    ? 'Ada ' . $counts['memo_persetujuan'] . ' memo menunggu persetujuan.'
                    : 'Tidak ada memo yang menunggu persetujuan.',
                count: $counts['memo_persetujuan'],
                url: route('kuota-backdate.memorandum.index'),
                icon: 'approval',
                color: '#EAB308',
                createdAt: $now
            ),
            $this->item(
                key: 'memo_ttd',
                title: 'Memo Menunggu TTD',
                message: $counts['memo_ttd'] > 0
                    ? 'Ada ' . $counts['memo_ttd'] . ' memo menunggu tanda tangan.'
                    : 'Tidak ada memo yang menunggu tanda tangan.',
                count: $counts['memo_ttd'],
                url: route('kuota-backdate.memorandum.index'),
                icon: 'signature',
                color: '#F59E0B',
                createdAt: $now
            ),
        ], static fn(array $item): bool => $item['count'] > 0));

        return response()->json([
            'items' => $items,
            'total' => $counts['total'],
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
