<?php

namespace App\Support;

use App\Models\Karyawan;
use Illuminate\Support\Collection;

class JabatanOrder
{
    /**
     * @return array{0:int,1:string,2:string}
     */
    public static function sortKey(?string $jabatanName, ?string $personName = null): array
    {
        $rank = self::rankJabatan($jabatanName);
        if ($rank === 9000 && ! empty($personName)) {
            $rankFromPerson = self::rankJabatan($personName);
            if ($rankFromPerson < 9000) {
                $rank = $rankFromPerson;
            }
        }

        $namaJabatan = trim((string) $jabatanName);
        $namaJabatanLower = mb_strtolower($namaJabatan);
        $namaPersonLower = mb_strtolower(trim((string) $personName));

        return [
            $rank,
            $namaJabatanLower,
            $namaPersonLower,
        ];
    }

    public static function rankJabatan(?string $jabatanName): int
    {
        $raw = trim((string) $jabatanName);
        if ($raw === '') {
            return 9000;
        }

        $lower = mb_strtolower($raw);
        $lower = preg_replace('/\s+/u', ' ', $lower) ?? $lower;

        // Detect acting / interim (Plh., Plt., Pjs., Pj.)
        $isActing = false;
        if (preg_match('/\b(plh|plt|pjs|pj|penjabat|pelaksana\s+harian|pelaksana\s+tugas)\b/i', $lower)) {
            $isActing = true;
        }

        // Clean prefix and suffix for accurate title matching
        $cleaned = preg_replace('/^\s*(plh|plt|pjs|pj|penjabat|pelaksana\s+harian|pelaksana\s+tugas)\.?\s+/i', '', $lower) ?? $lower;
        $cleaned = preg_replace('/\s*\((plh|plt|pjs|pj)\.?\)\s*$/i', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned);

        // Strip location / division suffix e.g. "pada Divisi Corporate Secretary", "pada Bagian IT"
        $coreTitle = preg_replace('/\s+(pada\s+divisi|pada\s+satuan|pada\s+bagian|pada|bagian)\s+.*$/iu', '', $cleaned) ?? $cleaned;
        $coreTitle = trim($coreTitle);

        if (str_contains($cleaned, ' - ')) {
            $parts = explode(' - ', $cleaned, 2);
            $first = trim($parts[0]);
            $second = trim($parts[1] ?? '');

            $rank1 = self::matchBaseRank($first);
            if ($rank1 < 900) {
                return ($rank1 * 10) + ($isActing ? 1 : 0);
            }

            $rank2 = self::matchBaseRank($second);
            if ($rank2 < 900) {
                return ($rank2 * 10) + ($isActing ? 1 : 0);
            }
        }

        // Try matching core title without division suffix first
        if ($coreTitle !== '') {
            $coreRank = self::matchBaseRank($coreTitle);
            if ($coreRank < 900) {
                return ($coreRank * 10) + ($isActing ? 1 : 0);
            }
        }

        $baseRank = self::matchBaseRank($cleaned);

        return ($baseRank * 10) + ($isActing ? 1 : 0);
    }

    private static function matchBaseRank(string $cleanedTitle): int
    {
        // 0. Subordinate / Assistant / Support roles that might contain words like "Director" or "Secretary"
        // e.g. Personal Assistant Director, Personal Assistant Secretary, Corporate Administration
        if (preg_match('/\b(personal\s+assistant|corporate\s+adminis?tration|asisten\s+pribadi|asisten\s+direktur|sekretaris\s+direksi)\b/i', $cleanedTitle) === 1) {
            return 115; // BOD-4 level (Staf / Asisten)
        }

        return match (true) {
            // 1. Dewan Komisaris
            preg_match('/\bkomisaris\s+utama\b/i', $cleanedTitle) === 1 => 10,
            preg_match('/\b(dewan\s+komisaris|komisaris)\b/i', $cleanedTitle) === 1 => 15,

            // 2. Direktur Utama
            preg_match('/\bdirektur\s+utama\b|\bdirut\b/i', $cleanedTitle) === 1 => 20,

            // 3. Direktur Keuangan & SDM
            preg_match('/\bdirektur\b.*\b(keuangan|sdm|finansial)\b/i', $cleanedTitle) === 1 => 30,

            // 4. Direktur Operasi & Komersial
            preg_match('/\bdirektur\b.*\b(operasi|komersial|operasional)\b/i', $cleanedTitle) === 1 => 40,

            // 5. Direktur lainnya
            preg_match('/\bdirektur\b/i', $cleanedTitle) === 1 => 50,

            // 6. Corporate Secretary / Head of Internal Audit (anchored to prevent false match on suffix "pada Divisi Corporate Secretary")
            preg_match('/^(head\s+of\s+internal\s+audit|corporate\s+secretary|corsec|sekper|sekretaris\s+perusahaan|kepala\s+satuan\s+pengawas(?:an)?\s+intern(?:al)?)\b/i', $cleanedTitle) === 1 => 60,

            // 7. VP (Vice President) - Word boundary to avoid matching AVP/SVP
            preg_match('/\b(vice\s+president|\bvp\b)\b/i', $cleanedTitle) === 1 &&
            preg_match('/\b(assistant|asisten|senior|\bavp\b|\bsvp\b)\b/i', $cleanedTitle) === 0 => 70,

            // 8. AVP (Assistant Vice President) / Plh. AVP / Auditor (Auditor Madya, Auditor Muda, Auditor) / PIC
            preg_match('/\b(assistant\s+vice\s+president|asisten\s+vice\s+president|\bavp\b|auditor\s+madya|auditor\s+muda|auditor|\bpic\b|branch\s+manager\s+operation)\b/i', $cleanedTitle) === 1 => 80,

            // 9. SVP (Senior Vice President)
            preg_match('/\b(senior\s+vice\s+president|\bsvp\b)\b/i', $cleanedTitle) === 1 => 90,

            // 10. General Manager / Manager / Pengawas Madya (excluding assistant manager)
            preg_match('/\b(general\s+manager|\bgm\b|pengawas\s+madya)\b/i', $cleanedTitle) === 1 ||
            (preg_match('/\bmanager\b/i', $cleanedTitle) === 1 && preg_match('/\b(assistant|asisten|\basmen\b)\b/i', $cleanedTitle) === 0) => 100,

            // 11. Supervisor / Spv / Asmen / Koordinator
            preg_match('/\b(supervisor|\bspv\b|assistant\s+manager|asisten\s+manager|\basmen\b|koordinator|unit\s+head)\b/i', $cleanedTitle) === 1 => 110,

            // 12. Staf / Staff / Pelaksana / Cashier / Operator / dsb
            preg_match('/\b(staf|staff|pelaksana|kasir|cashier|operator|administra?si|admin|sekretaris)\b/i', $cleanedTitle) === 1 => 120,

            // Default
            default => 900,
        };
    }

    public static function sortKaryawanCollection(Collection $items, callable $resolver): Collection
    {
        return $items
            ->sortBy(function ($item) use ($resolver): array {
                $resolved = $resolver($item);

                return self::sortKey(
                    $resolved['jabatan'] ?? null,
                    $resolved['nama'] ?? null,
                );
            })
            ->values();
    }

    public static function sortKaryawanModels(Collection $karyawanList): Collection
    {
        return self::sortKaryawanCollection($karyawanList, function (?Karyawan $karyawan): array {
            return [
                'jabatan' => $karyawan?->jabatan?->nama_jabatan,
                'nama' => $karyawan?->nama_karyawan,
            ];
        });
    }
}
