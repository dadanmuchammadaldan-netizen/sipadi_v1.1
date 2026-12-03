<?php

namespace App\Services\Surat;

use App\Models\DisposisiSuratMasuk;
use App\Models\DisposisiSuratMasukDetail;
use App\Models\SuratMasuk;
use App\Models\TembusanDisposisiSuratMasuk;
use Illuminate\Support\Collection;

class DisposisiHistoryService
{
    /**
     * Build one chronological history containing direct recipients and CC recipients.
     *
     * @return Collection<int, DisposisiSuratMasukDetail>
     */
    public function forSuratMasuk(?SuratMasuk $suratMasuk): Collection
    {
        if (! $suratMasuk) {
            return collect();
        }

        $suratMasukList = collect([$suratMasuk]);

        if (filled($suratMasuk->surat_keluar_id)) {
            $suratMasukList = SuratMasuk::query()
                ->where('surat_keluar_id', $suratMasuk->surat_keluar_id)
                ->get();
        }

        return $suratMasukList
            ->flatMap(function (SuratMasuk $suratMasukItem): Collection {
                $disposisiList = DisposisiSuratMasuk::query()
                    ->with([
                        'pembuat.jabatan',
                        'detail.kepada.jabatan',
                        'detail.perintah',
                        'tembusanDisposisiSuratMasuk.karyawan.jabatan',
                        'tembusanDisposisiSuratMasuk.perintah',
                    ])
                    ->where('surat_masuk_id', $suratMasukItem->id_surat_masuk)
                    ->orderBy('id_disposisi_suratmasuk')
                    ->get();

                return $disposisiList->flatMap(function (DisposisiSuratMasuk $disposisi) use ($suratMasukItem, $disposisiList): Collection {
                    $disposisi->setRelation('suratMasuk', $suratMasukItem);

                    $followUpAssignmentIds = $this->followUpAssignmentIds($disposisiList);

                    $directHistory = collect($disposisi->detail ?? [])->map(function (DisposisiSuratMasukDetail $detail) use ($disposisi, $followUpAssignmentIds): DisposisiSuratMasukDetail {
                        $detail->setRelation('disposisiSuratMasuk', $disposisi);
                        $detail->setAttribute('history_type', 'penerima');
                        $detail->setAttribute('sudah_dibaca_penerima', $detail->status_detail !== 'didisposisi');
                        $detail->setAttribute(
                            'sudah_membuat_disposisi_lanjutan',
                            $followUpAssignmentIds->contains((int) $detail->kepada_assignment_id)
                        );

                        return $detail;
                    });

                    $tembusanHistory = collect($disposisi->tembusanDisposisiSuratMasuk ?? [])
                        ->map(fn(TembusanDisposisiSuratMasuk $tembusan): DisposisiSuratMasukDetail => $this->toHistoryDetail(
                            $tembusan,
                            $disposisi,
                            $followUpAssignmentIds
                        ));

                    return $directHistory->concat($tembusanHistory);
                });
            })
            ->sortBy(function (DisposisiSuratMasukDetail $historyDetail): string {
                $tanggal = $historyDetail->tanggal?->format('Y-m-d')
                    ?? $historyDetail->created_at?->format('Y-m-d')
                    ?? '9999-12-31';
                $createdAt = $historyDetail->created_at?->format('H:i:s') ?? '23:59:59';

                return $tanggal . ' ' . $createdAt;
            })
            ->values();
    }

    /**
     * @param Collection<int, DisposisiSuratMasuk> $disposisiList
     * @return Collection<int, int>
     */
    private function followUpAssignmentIds(Collection $disposisiList): Collection
    {
        return $disposisiList
            ->filter(function (DisposisiSuratMasuk $disposisi): bool {
                if ((string) ($disposisi->status ?? '') !== 'aktif'
                    || (string) ($disposisi->workflow_context ?? DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                        !== DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK) {
                    return false;
                }

                return collect($disposisi->detail ?? [])
                    ->contains(fn(DisposisiSuratMasukDetail $detail): bool => filled($detail->kepada_assignment_id) && filled($detail->perintah_id));
            })
            ->pluck('assignment_id')
            ->map(fn($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Keep the shared history view contract while preserving CC-specific data.
     *
     * @param Collection<int, int> $followUpAssignmentIds
     */
    private function toHistoryDetail(
        TembusanDisposisiSuratMasuk $tembusan,
        DisposisiSuratMasuk $disposisi,
        Collection $followUpAssignmentIds
    ): DisposisiSuratMasukDetail {
        $historyDetail = new DisposisiSuratMasukDetail();
        $createdAt = $disposisi->created_at ?? $tembusan->created_at;
        $tanggal = $disposisi->tanggal_mulai?->toDateString()
            ?? $disposisi->created_at?->toDateString()
            ?? $tembusan->created_at?->toDateString();

        $historyDetail->forceFill([
            'disposisi_suratmasuk_id' => (int) $disposisi->getKey(),
            'kepada_assignment_id' => (int) $tembusan->assignment_id,
            'kepada_jabatan_id' => $tembusan->jabatan_id,
            'kepada_nama_snapshot' => $tembusan->nama_snapshot,
            'kepada_jabatan_snapshot' => $tembusan->jabatan_snapshot,
            'kepada_assignment_snapshot' => $tembusan->assignment_snapshot ?? [],
            'perintah_id' => $tembusan->perintah_id,
            'status_detail' => $tembusan->dilihat_at ? 'dibaca' : 'didisposisi',
            'tanggal' => $tanggal,
            'created_at' => $createdAt,
            'updated_at' => $tembusan->updated_at ?? $createdAt,
        ]);

        $historyDetail->setRelation('disposisiSuratMasuk', $disposisi);
        $historyDetail->setAttribute('history_type', 'tembusan');
        $historyDetail->setAttribute('history_perintah_items', $tembusan->perintahDisposisiItems());
        $historyDetail->setAttribute('sudah_dibaca_penerima', $tembusan->dilihat_at !== null);
        $historyDetail->setAttribute(
            'sudah_membuat_disposisi_lanjutan',
            $followUpAssignmentIds->contains((int) $tembusan->assignment_id)
        );

        return $historyDetail;
    }
}