<?php

namespace App\Support;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MemoPemeriksaOrder
{
    /**
     * @return array{0:int,1:int,2:string,3:string,4:int}
     */
    public static function sortKey(?Karyawan $contextUser, Karyawan|JabatanAssignment $candidate): array
    {
        $candidateJabatanId = (int) ($candidate instanceof JabatanAssignment
            ? ($candidate->jabatan_id ?? 0)
            : ($candidate->jabatan_id ?? 0));

        $candidateJabatanName = trim((string) (
            $candidate instanceof JabatanAssignment
                ? $candidate->displayJabatanLabel()
                : ($candidate->jabatan?->nama_jabatan ?? '')
        ));
        $candidatePersonName = trim((string) ($candidate instanceof JabatanAssignment
            ? ($candidate->karyawan?->nama_karyawan ?? '')
            : ($candidate->nama_karyawan ?? '')));

        $inHierarchy = self::isHierarchyNode($candidateJabatanId);
        $hierarchyDepth = $inHierarchy ? self::hierarchyDepthFromRoot($candidateJabatanId) : null;
        $outsideHierarchy = ! $inHierarchy;

        $fallback = JabatanOrder::sortKey(
            $candidateJabatanName,
            $candidatePersonName
        );

        return [
            $outsideHierarchy ? 0 : 1,
            $hierarchyDepth === null ? PHP_INT_MAX : -$hierarchyDepth,
            strtolower((string) $fallback[1]),
            strtolower((string) $fallback[2]),
            (int) ($candidate instanceof JabatanAssignment ? $candidate->id : $candidate->id_karyawan),
        ];
    }

    public static function uiSortRank(?Karyawan $contextUser, Karyawan|JabatanAssignment $candidate): int
    {
        $key = self::sortKey($contextUser, $candidate);

        if ($key[0] === 0) {
            return 3_000_000;
        }

        $depth = (int) $key[1];

        return 1_000_000 + (999_999 - min($depth, 999_999));
    }

    /**
     * @return list<int>
     */
    public static function ancestorJabatanIds(int $jabatanId): array
    {
        if ($jabatanId <= 0 || ! Schema::hasTable('tb_hirarki')) {
            return [];
        }

        $parentsByChild = [];

        DB::table('tb_hirarki')
            ->select(['id_atas', 'id_bawah'])
            ->get()
            ->each(static function ($edge) use (&$parentsByChild): void {
                $parent = (int) ($edge->id_atas ?? 0);
                $child = (int) ($edge->id_bawah ?? 0);

                if ($parent > 0 && $child > 0) {
                    $parentsByChild[$child][] = $parent;
                }
            });

        $ancestors = [];
        $queue = $parentsByChild[$jabatanId] ?? [];

        while ($queue !== []) {
            $current = (int) array_shift($queue);

            if ($current <= 0 || in_array($current, $ancestors, true)) {
                continue;
            }

            $ancestors[] = $current;

            foreach ($parentsByChild[$current] ?? [] as $parent) {
                $queue[] = $parent;
            }
        }

        return $ancestors;
    }

    private static function isHierarchyNode(int $jabatanId): bool
    {
        if ($jabatanId <= 0 || ! Schema::hasTable('tb_hirarki')) {
            return false;
        }

        return DB::table('tb_hirarki')
            ->where('id_atas', $jabatanId)
            ->orWhere('id_bawah', $jabatanId)
            ->exists();
    }

    private static function hierarchyDepthFromRoot(int $candidateJabatanId): ?int
    {
        if ($candidateJabatanId <= 0 || ! Schema::hasTable('tb_hirarki')) {
            return null;
        }

        $edges = DB::table('tb_hirarki')
            ->select(['id_atas', 'id_bawah'])
            ->get();

        $parentsByChild = [];
        $childrenByParent = [];
        $allParents = [];
        $allChildren = [];
        foreach ($edges as $edge) {
            $parent = (int) ($edge->id_atas ?? 0);
            $child = (int) ($edge->id_bawah ?? 0);

            if ($parent > 0 && $child > 0) {
                $parentsByChild[$child][] = $parent;
                $childrenByParent[$parent][] = $child;
                $allParents[$parent] = true;
                $allChildren[$child] = true;
            }
        }

        $rootIds = array_values(array_diff(array_keys($allParents), array_keys($allChildren)));
        if ($rootIds === []) {
            $rootIds = array_keys($allParents);
        }

        $queue = [];
        foreach ($rootIds as $rootId) {
            $queue[] = [$rootId, 0];
        }

        $visited = [];

        while ($queue !== []) {
            [$current, $depth] = array_shift($queue);

            if (isset($visited[$current]) && $visited[$current] <= $depth) {
                continue;
            }

            $visited[$current] = $depth;

            if ($current === $candidateJabatanId) {
                return $depth;
            }

            foreach ($childrenByParent[$current] ?? [] as $child) {
                $queue[] = [$child, $depth + 1];
            }
        }

        return null;
    }
}
