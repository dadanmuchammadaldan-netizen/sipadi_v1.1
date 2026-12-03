<?php

namespace App\Services\Surat;

use App\Models\JabatanAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SecretaryAccessScope
{
    private const LV_SEKRETARIS_ID = 7;
    private const KELOMPOK_BOD = 'BOD';

    private ?bool $isSekretarisCache = null;
    private ?bool $isPACache = null;
    private ?array $allowedSuperiorJabatanIds = null;
    private ?array $allowedSuperiorAssignmentIds = null;
    private ?array $allowedSuperiorKaryawanIds = null;

    public function __construct(
        private readonly ?JabatanAssignment $activeAssignment
    ) {}

    public static function forAssignment(?JabatanAssignment $assignment): self
    {
        return new self($assignment);
    }

    /**
     * Memeriksa apakah active assignment berlevel Sekretaris berdasarkan relasi:
     * activeAssignment -> jabatan -> lvjabatan
     */
    public function isSekretaris(): bool
    {
        if ($this->isSekretarisCache !== null) {
            return $this->isSekretarisCache;
        }

        if (! $this->activeAssignment instanceof JabatanAssignment) {
            return $this->isSekretarisCache = false;
        }

        if ($this->activeAssignment->status !== JabatanAssignment::STATUS_AKTIF) {
            return $this->isSekretarisCache = false;
        }

        $jabatan = $this->activeAssignment->relationLoaded('jabatan')
            ? $this->activeAssignment->jabatan
            : $this->activeAssignment->jabatan()->with('lvjabatan')->first();

        if (! $jabatan) {
            return $this->isSekretarisCache = false;
        }

        $lvjabatanId = (int) ($jabatan->lvjabatan_id ?? 0);
        $namaLv = mb_strtolower(trim((string) ($jabatan->lvjabatan?->nama_lvjabatan ?? '')));

        return $this->isSekretarisCache = ($lvjabatanId === self::LV_SEKRETARIS_ID || $namaLv === 'sekretaris');
    }

    /**
     * Memeriksa apakah sekretaris ini adalah Personal Assistant (PA),
     * yaitu jika di tb_hirarki direct parent (atasan langsung) memiliki kel_lvjabatan = 'BOD'.
     */
    public function isPersonalAssistant(): bool
    {
        if ($this->isPACache !== null) {
            return $this->isPACache;
        }

        if (! $this->isSekretaris()) {
            return $this->isPACache = false;
        }

        $jabatanId = (int) ($this->activeAssignment?->jabatan_id ?? 0);
        if ($jabatanId <= 0) {
            return $this->isPACache = false;
        }

        $hasBodParent = DB::table('tb_hirarki as h')
            ->join('tb_jabatan as j', 'h.id_atas', '=', 'j.id_jabatan')
            ->join('tb_lvjabatan as lv', 'j.lvjabatan_id', '=', 'lv.id_lvjabatan')
            ->where('h.id_bawah', $jabatanId)
            ->where(function ($q): void {
                $q->where('lv.kel_lvjabatan', self::KELOMPOK_BOD)
                  ->orWhere('lv.id_lvjabatan', 2);
            })
            ->exists();

        return $this->isPACache = $hasBodParent;
    }

    /**
     * Mengambil ID Jabatan atasan yang diizinkan:
     * - Jika PA: Seluruh atasan langsung (mencakup BOD dan BOD-1)
     * - Jika Sekretaris Biasa: HANYA atasan dengan level non-BOD (maksimal BOD-1)
     *
     * @return array<int>
     */
    public function getAllowedSuperiorJabatanIds(): array
    {
        if ($this->allowedSuperiorJabatanIds !== null) {
            return $this->allowedSuperiorJabatanIds;
        }

        if (! $this->isSekretaris()) {
            return $this->allowedSuperiorJabatanIds = [];
        }

        $jabatanId = (int) ($this->activeAssignment?->jabatan_id ?? 0);
        if ($jabatanId <= 0) {
            return $this->allowedSuperiorJabatanIds = [];
        }

        $query = DB::table('tb_hirarki as h')
            ->join('tb_jabatan as j', 'h.id_atas', '=', 'j.id_jabatan')
            ->join('tb_lvjabatan as lv', 'j.lvjabatan_id', '=', 'lv.id_lvjabatan')
            ->where('h.id_bawah', $jabatanId);

        // Jika BUKAN Personal Assistant, potong akses ke BOD (exclude BOD)
        if (! $this->isPersonalAssistant()) {
            $query->where(function ($q): void {
                $q->where('lv.kel_lvjabatan', '!=', self::KELOMPOK_BOD)
                  ->where('lv.id_lvjabatan', '!=', 2);
            });
        }

        $ids = $query->pluck('h.id_atas')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        return $this->allowedSuperiorJabatanIds = $ids;
    }

    /**
     * Mengambil ID Assignment atasan aktif yang berada di dalam scope.
     *
     * @return array<int>
     */
    public function getAllowedSuperiorAssignmentIds(): array
    {
        if ($this->allowedSuperiorAssignmentIds !== null) {
            return $this->allowedSuperiorAssignmentIds;
        }

        $jabatanIds = $this->getAllowedSuperiorJabatanIds();
        if ($jabatanIds === []) {
            return $this->allowedSuperiorAssignmentIds = [];
        }

        $assignmentIds = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('jabatan_id', $jabatanIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        return $this->allowedSuperiorAssignmentIds = $assignmentIds;
    }

    /**
     * Mengambil ID Karyawan atasan sebagai PROJECTION dari assignment scope.
     *
     * @return array<int>
     */
    public function getAllowedSuperiorKaryawanIds(): array
    {
        if ($this->allowedSuperiorKaryawanIds !== null) {
            return $this->allowedSuperiorKaryawanIds;
        }

        $jabatanIds = $this->getAllowedSuperiorJabatanIds();
        if ($jabatanIds === []) {
            return $this->allowedSuperiorKaryawanIds = [];
        }

        $karyawanIds = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('jabatan_id', $jabatanIds)
            ->pluck('karyawan_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        return $this->allowedSuperiorKaryawanIds = $karyawanIds;
    }
}
