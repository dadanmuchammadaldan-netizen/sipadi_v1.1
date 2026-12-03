<?php

namespace App\Support;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TimeAwareAssignmentResolver
{
    /**
     * Resolve the most appropriate assignment display label for a given employee and reference date.
     *
     * Priority:
     * 1. Snapshot Text (if already finalized / immutable)
     * 2. Assignment directly passed (if valid within the reference date)
     * 3. Assignment from employee's history where (mulai_at <= refDate <= selesai_at)
     * 4. Current active assignment of the employee
     * 5. Legacy label (if provided)
     * 6. Master jabatan fallback (as absolute last resort if no assignments exist)
     */
    public static function resolveDisplayLabel(
        $karyawan = null,
        $assignment = null,
        ?string $snapshotLabel = null,
        ?string $legacyLabel = null,
        $referenceDate = null
    ): string {
        $snapshotText = trim((string) $snapshotLabel);
        if ($snapshotText !== '' && $snapshotText !== '-') {
            return $snapshotText;
        }

        $dateCarbon = $referenceDate ? Carbon::parse($referenceDate) : null;

        // 1. If an explicit assignment is provided, check if it belongs to this employee and matches the reference date
        if ($assignment instanceof JabatanAssignment) {
            $assignmentOwnerId = (int) ($assignment->karyawan_id ?? 0);
            $targetKaryawanId = (int) ($karyawan?->id_karyawan ?? 0);
            $belongsToEmployee = $targetKaryawanId <= 0 || $assignmentOwnerId <= 0 || $assignmentOwnerId === $targetKaryawanId;

            if ($belongsToEmployee && self::isAssignmentValidOnDate($assignment, $dateCarbon)) {
                $directLabel = trim((string) $assignment->displayJabatanLabel());
                if ($directLabel !== '' && $directLabel !== '-') {
                    return $directLabel;
                }
            }
        }

        // 2. Search employee's assignment history (active + non-active)
        $allAssignments = collect($karyawan?->jabatanAssignments ?? []);

        if ($allAssignments->isEmpty() && $karyawan instanceof Karyawan && method_exists($karyawan, 'jabatanAssignments')) {
            $allAssignments = $karyawan->jabatanAssignments()->with(['jabatan', 'assignmentType'])->get();
        }

        if ($dateCarbon !== null && $allAssignments->isNotEmpty()) {
            // Sort to give precedence to PLH/PLT on that specific date if any
            $matched = $allAssignments
                ->filter(fn ($item) => self::isAssignmentValidOnDate($item, $dateCarbon))
                ->sort(function ($left, $right): int {
                    $leftCode = strtoupper(trim((string) ($left->assignmentType?->code ?? '')));
                    $rightCode = strtoupper(trim((string) ($right->assignmentType?->code ?? '')));
                    $leftPriority = in_array($leftCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;
                    $rightPriority = in_array($rightCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;

                    if ($leftPriority !== $rightPriority) {
                        return $leftPriority <=> $rightPriority;
                    }

                    return (bool) ($right->is_primary ?? false) <=> (bool) ($left->is_primary ?? false);
                })
                ->first();

            if ($matched) {
                $matchedLabel = trim((string) $matched->displayJabatanLabel());
                if ($matchedLabel !== '' && $matchedLabel !== '-') {
                    return $matchedLabel;
                }
            }
        }

        // 3. Fallback to current active assignment
        if ($allAssignments->isNotEmpty()) {
            $activeAssignment = $allAssignments
                ->when($assignment, fn ($items) => $items->prepend($assignment))
                ->filter(fn ($item) => (string) ($item->status ?? '') === JabatanAssignment::STATUS_AKTIF)
                ->unique(fn ($item) => (int) ($item->id ?? 0))
                ->sort(function ($left, $right): int {
                    $leftCode = strtoupper(trim((string) ($left->assignmentType?->code ?? '')));
                    $rightCode = strtoupper(trim((string) ($right->assignmentType?->code ?? '')));
                    $leftPriority = in_array($leftCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;
                    $rightPriority = in_array($rightCode, ['PLH', 'PLT', 'PJS'], true) ? 0 : 1;

                    if ($leftPriority !== $rightPriority) {
                        return $leftPriority <=> $rightPriority;
                    }

                    return (bool) ($right->is_primary ?? false) <=> (bool) ($left->is_primary ?? false);
                })
                ->first();

            if ($activeAssignment) {
                $activeLabel = trim((string) $activeAssignment->displayJabatanLabel());
                if ($activeLabel !== '' && $activeLabel !== '-') {
                    return $activeLabel;
                }
            }
        }

        // 4. Legacy label or master jabatan fallback
        $legacy = trim((string) $legacyLabel);
        if ($legacy !== '' && $legacy !== '-' && ! in_array(strtoupper($legacy), ['NON AKTIF', 'NON-AKTIF', 'TIDAK AKTIF', 'TIDAK_AKTIF'], true)) {
            return $legacy;
        }

        $masterJabatan = trim((string) ($karyawan?->jabatan?->nama_jabatan ?? '-'));
        if (in_array(strtoupper($masterJabatan), ['NON AKTIF', 'NON-AKTIF', 'TIDAK AKTIF', 'TIDAK_AKTIF'], true)) {
            // Guard: if master jabatan is literally "Non aktif" (legacy deactivated placeholder),
            // fallback to the employee's most recent valid historical assignment.
            $latestHistoricalAssignment = $allAssignments
                ->filter(fn ($item) => ! in_array(strtoupper(trim((string) ($item->assignmentType?->code ?? ''))), ['NONAKTIF', 'TIDAK_AKTIF', 'TIDAK AKTIF', 'NON AKTIF'], true))
                ->sortByDesc('mulai_at')
                ->first();

            if ($latestHistoricalAssignment) {
                $histLabel = trim((string) $latestHistoricalAssignment->displayJabatanLabel());
                if ($histLabel !== '' && $histLabel !== '-') {
                    return $histLabel;
                }
            }

            return '-';
        }

        return $masterJabatan ?: '-';
    }

    /**
     * Check if an assignment is valid on a given date.
     */
    public static function isAssignmentValidOnDate(JabatanAssignment $assignment, ?Carbon $date): bool
    {
        if ($date === null) {
            return (string) ($assignment->status ?? '') === JabatanAssignment::STATUS_AKTIF;
        }

        $mulai = $assignment->mulai_at ? Carbon::parse($assignment->mulai_at)->startOfDay() : null;
        $selesai = $assignment->selesai_at ? Carbon::parse($assignment->selesai_at)->endOfDay() : null;
        $target = $date->copy()->startOfDay();

        if ($mulai && $mulai->gt($target)) {
            return false;
        }

        if ($selesai && $selesai->lt($target)) {
            return false;
        }

        return true;
    }
}
