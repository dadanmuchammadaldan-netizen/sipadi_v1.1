<?php

namespace App\Services\SuratKeluar;

use App\Models\Karyawan;
use App\Support\JabatanOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuratKeluarPemeriksaOrderResolver
{
    /**
     * @param  iterable<int, mixed>  $selectedPemeriksaIds
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function order(?Karyawan $konseptor, iterable $selectedPemeriksaIds): Collection
    {
        $selectedIds = collect($selectedPemeriksaIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($selectedIds->isEmpty()) {
            return collect();
        }

        $konseptor?->loadMissing('jabatan');

        $pemeriksaById = Karyawan::query()
            ->with('jabatan')
            ->whereIn('id_karyawan', $selectedIds->all())
            ->get()
            ->keyBy('id_karyawan');

        $chainRankByJabatanId = $this->rankByKonseptorHierarchy((int) ($konseptor?->jabatan_id ?? 0));
        $direksiRankByJabatanId = $this->rankByDireksiHierarchy();
        $konseptorKaryawanId = (int) ($konseptor?->id_karyawan ?? 0);

        $selectedPemeriksa = $selectedIds
            ->map(static fn (int $id): ?Karyawan => $pemeriksaById->get($id))
            ->filter()
            ->values();

        $konseptorGroup = $selectedPemeriksa
            ->filter(static fn (Karyawan $pemeriksa): bool => (int) ($pemeriksa->id_karyawan ?? 0) === $konseptorKaryawanId)
            ->values();

        $konseptorGroupIds = $konseptorGroup
            ->pluck('id_karyawan')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $remaining = $selectedPemeriksa
            ->reject(static fn (Karyawan $pemeriksa): bool => in_array((int) ($pemeriksa->id_karyawan ?? 0), $konseptorGroupIds, true))
            ->values();

        $chainGroup = $remaining
            ->filter(fn (Karyawan $pemeriksa): bool => $this->isChainPemeriksa($pemeriksa, $chainRankByJabatanId, $direksiRankByJabatanId))
            ->sort(fn (Karyawan $left, Karyawan $right): int => $this->compareChain($left, $right, $chainRankByJabatanId))
            ->values();

        $chainGroupIds = $chainGroup
            ->pluck('id_karyawan')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $direksiGroup = $remaining
            ->reject(static fn (Karyawan $pemeriksa): bool => in_array((int) ($pemeriksa->id_karyawan ?? 0), $chainGroupIds, true))
            ->filter(fn (Karyawan $pemeriksa): bool => $this->isDireksi($pemeriksa, $direksiRankByJabatanId))
            ->sort(fn (Karyawan $left, Karyawan $right): int => $this->compareDireksi($left, $right, $direksiRankByJabatanId))
            ->values();

        $direksiGroupIds = $direksiGroup
            ->pluck('id_karyawan')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $nonHierarchyGroup = $remaining
            ->reject(static fn (Karyawan $pemeriksa): bool => in_array((int) ($pemeriksa->id_karyawan ?? 0), $chainGroupIds, true))
            ->reject(static fn (Karyawan $pemeriksa): bool => in_array((int) ($pemeriksa->id_karyawan ?? 0), $direksiGroupIds, true))
            ->sort(fn (Karyawan $left, Karyawan $right): int => $this->compareFallback($left, $right))
            ->values();

        return $konseptorGroup
            ->concat($chainGroup)
            ->concat($nonHierarchyGroup)
            ->concat($direksiGroup)
            ->pluck('id_karyawan')
            ->map(static fn ($id): int => (int) $id)
            ->values();
    }

    public function uiSortRank(?Karyawan $konseptor, Karyawan $pemeriksa): int
    {
        $konseptor?->loadMissing('jabatan');
        $pemeriksa->loadMissing('jabatan');

        $chainRankByJabatanId = $this->rankByKonseptorHierarchy((int) ($konseptor?->jabatan_id ?? 0));
        $direksiRankByJabatanId = $this->rankByDireksiHierarchy();
        $pemeriksaId = (int) ($pemeriksa->id_karyawan ?? 0);
        $konseptorId = (int) ($konseptor?->id_karyawan ?? 0);
        $jabatanId = (int) ($pemeriksa->jabatan_id ?? 0);

        if ($pemeriksaId > 0 && $pemeriksaId === $konseptorId) {
            return 4_000_000;
        }

        if ($this->isChainPemeriksa($pemeriksa, $chainRankByJabatanId, $direksiRankByJabatanId)) {
            $chainRank = $chainRankByJabatanId[$jabatanId] ?? PHP_INT_MAX;

            return 3_000_000 - min($chainRank, 999_999);
        }

        if ($this->isDireksi($pemeriksa, $direksiRankByJabatanId)) {
            if ($this->isDirekturUtama($pemeriksa)) {
                return 1_000_000;
            }

            $direksiRank = $direksiRankByJabatanId[$jabatanId] ?? PHP_INT_MAX;

            return 1_500_000 - min($direksiRank, 499_999);
        }

        return 2_000_000 + (int) (JabatanOrder::sortKey($pemeriksa->jabatan?->nama_jabatan, $pemeriksa->nama_karyawan)[0] ?? 0);
    }
    /**
     * @return array<int, int>
     */
    private function rankByKonseptorHierarchy(int $konseptorJabatanId): array
    {
        if ($konseptorJabatanId <= 0 || ! Schema::hasTable('tb_hirarki')) {
            return $konseptorJabatanId > 0 ? [$konseptorJabatanId => 0] : [];
        }

        $parentsByChild = $this->loadParentsByChild();
        $rankByJabatanId = [];
        $queue = [[$konseptorJabatanId, 0]];

        while ($queue !== []) {
            [$currentJabatanId, $rank] = array_shift($queue);

            if ($currentJabatanId <= 0) {
                continue;
            }

            if (isset($rankByJabatanId[$currentJabatanId]) && $rankByJabatanId[$currentJabatanId] <= $rank) {
                continue;
            }

            $rankByJabatanId[$currentJabatanId] = $rank;

            foreach ($parentsByChild[$currentJabatanId] ?? [] as $parentJabatanId) {
                $queue[] = [$parentJabatanId, $rank + 1];
            }
        }

        return $rankByJabatanId;
    }

    /**
     * @return array<int, int>
     */
    private function rankByDireksiHierarchy(): array
    {
        $direksi = Karyawan::query()
            ->with('jabatan')
            ->where('status_id', 1)
            ->whereHas('jabatan', function ($query): void {
                $query
                    ->where('status_id', 1)
                    ->where(function ($jabatanQuery): void {
                        $jabatanQuery
                            ->whereRaw('LOWER(nama_jabatan) LIKE ?', ['%direktur%'])
                            ->orWhereRaw('LOWER(nama_jabatan) LIKE ?', ['%director%']);
                    });
            })
            ->get()
            ->pluck('jabatan')
            ->filter()
            ->unique('id_jabatan')
            ->sort(function ($left, $right): int {
                $leftName = (string) ($left->nama_jabatan ?? '');
                $rightName = (string) ($right->nama_jabatan ?? '');
                $leftKey = JabatanOrder::sortKey($leftName, null);
                $rightKey = JabatanOrder::sortKey($rightName, null);

                return $leftKey <=> $rightKey;
            })
            ->values();

        return $direksi
            ->pluck('id_jabatan')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->map(static fn ($rank): int => (int) $rank)
            ->all();
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function loadParentsByChild(): array
    {
        if (! Schema::hasTable('tb_hirarki')) {
            return [];
        }

        $parentsByChild = [];

        DB::table('tb_hirarki')
            ->select(['id_atas', 'id_bawah'])
            ->orderBy('id_hirarki')
            ->get()
            ->each(static function ($row) use (&$parentsByChild): void {
                $parent = (int) ($row->id_atas ?? 0);
                $child = (int) ($row->id_bawah ?? 0);

                if ($parent <= 0 || $child <= 0) {
                    return;
                }

                $parentsByChild[$child][$parent] = $parent;
            });

        return $parentsByChild;
    }

    /**
     * @param  array<int, int>  $chainRankByJabatanId
     * @param  array<int, int>  $direksiRankByJabatanId
     */
    private function isChainPemeriksa(Karyawan $pemeriksa, array $chainRankByJabatanId, array $direksiRankByJabatanId): bool
    {
        $jabatanId = (int) ($pemeriksa->jabatan_id ?? 0);

        return $jabatanId > 0
            && array_key_exists($jabatanId, $chainRankByJabatanId)
            && ! $this->isDireksi($pemeriksa, $direksiRankByJabatanId);
    }

    /**
     * @param  array<int, int>  $direksiRankByJabatanId
     */
    private function isDireksi(Karyawan $pemeriksa, array $direksiRankByJabatanId): bool
    {
        $jabatanId = (int) ($pemeriksa->jabatan_id ?? 0);
        $jabatanName = $this->normalizedJabatanName($pemeriksa);

        if ($this->isJabatanMerangkapDirektur($jabatanName)) {
            return false;
        }

        if ($jabatanId > 0 && array_key_exists($jabatanId, $direksiRankByJabatanId)) {
            return true;
        }

        return str_contains($jabatanName, 'direktur')
            || str_contains($jabatanName, 'director');
    }

    /**
     * @param  array<int, int>  $chainRankByJabatanId
     */
    private function compareChain(Karyawan $left, Karyawan $right, array $chainRankByJabatanId): int
    {
        $leftRank = $chainRankByJabatanId[(int) ($left->jabatan_id ?? 0)] ?? PHP_INT_MAX;
        $rightRank = $chainRankByJabatanId[(int) ($right->jabatan_id ?? 0)] ?? PHP_INT_MAX;

        if ($leftRank !== $rightRank) {
            return $leftRank <=> $rightRank;
        }

        return $this->compareFallback($left, $right);
    }

    /**
     * @param  array<int, int>  $direksiRankByJabatanId
     */
    private function compareDireksi(Karyawan $left, Karyawan $right, array $direksiRankByJabatanId): int
    {
        $leftIsDirekturUtama = $this->isDirekturUtama($left);
        $rightIsDirekturUtama = $this->isDirekturUtama($right);

        if ($leftIsDirekturUtama !== $rightIsDirekturUtama) {
            return $leftIsDirekturUtama ? 1 : -1;
        }

        $leftRank = $direksiRankByJabatanId[(int) ($left->jabatan_id ?? 0)] ?? PHP_INT_MAX;
        $rightRank = $direksiRankByJabatanId[(int) ($right->jabatan_id ?? 0)] ?? PHP_INT_MAX;

        if ($leftRank !== $rightRank) {
            return $leftRank <=> $rightRank;
        }

        return $this->compareFallback($left, $right);
    }

    private function isDirekturUtama(Karyawan $pemeriksa): bool
    {
        $jabatanName = $this->normalizedJabatanName($pemeriksa);

        if ($this->isJabatanMerangkapDirektur($jabatanName)) {
            return false;
        }

        return str_contains($jabatanName, 'direktur utama')
            || str_contains($jabatanName, 'director utama')
            || str_contains($jabatanName, 'president director')
            || str_contains($jabatanName, 'chief executive officer');
    }

    private function normalizedJabatanName(Karyawan $pemeriksa): string
    {
        $jabatanName = strtolower(trim((string) ($pemeriksa->jabatan?->nama_jabatan ?? '')));
        $normalized = preg_replace('/[^a-z0-9]+/i', ' ', $jabatanName) ?? $jabatanName;

        return preg_replace('/\s+/', ' ', trim($normalized)) ?? trim($normalized);
    }

    private function isJabatanMerangkapDirektur(string $normalizedJabatanName): bool
    {
        return str_contains($normalizedJabatanName, 'merangkap direktur')
            || str_contains($normalizedJabatanName, 'merangkap director');
    }

    private function compareFallback(Karyawan $left, Karyawan $right): int
    {
        $comparisons = [
            $this->compareDesc((int) ($left->jabatan?->urutan ?? 0), (int) ($right->jabatan?->urutan ?? 0)),
            $this->compareDesc(
                (int) ($left->jabatan?->lvjabatan_id ?? $left->lvjabatan_id ?? 0),
                (int) ($right->jabatan?->lvjabatan_id ?? $right->lvjabatan_id ?? 0)
            ),
            $this->compareDesc(
                (int) (JabatanOrder::sortKey($left->jabatan?->nama_jabatan, $left->nama_karyawan)[0] ?? 0),
                (int) (JabatanOrder::sortKey($right->jabatan?->nama_jabatan, $right->nama_karyawan)[0] ?? 0)
            ),
            strtolower(trim((string) ($left->jabatan?->nama_jabatan ?? ''))) <=> strtolower(trim((string) ($right->jabatan?->nama_jabatan ?? ''))),
            strtolower(trim((string) ($left->nama_karyawan ?? ''))) <=> strtolower(trim((string) ($right->nama_karyawan ?? ''))),
            (int) ($left->id_karyawan ?? 0) <=> (int) ($right->id_karyawan ?? 0),
        ];

        foreach ($comparisons as $comparison) {
            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return 0;
    }

    private function compareDesc(int $left, int $right): int
    {
        $leftMissing = $left <= 0;
        $rightMissing = $right <= 0;

        if ($leftMissing && $rightMissing) {
            return 0;
        }

        if ($leftMissing) {
            return 1;
        }

        if ($rightMissing) {
            return -1;
        }

        return $right <=> $left;
    }
}