<?php

namespace App\Models;

use App\Models\Direktorat\Direktorat;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Karyawan extends Authenticatable
{
    use Notifiable;

    protected $table = 'tb_karyawan';

    protected $primaryKey = 'id_karyawan';

    public $timestamps = false;

    public function getAuthIdentifierName(): string
    {
        return 'id_karyawan';
    }

    protected $fillable = [
        'nama_karyawan',
        'nik',
        'password',
        'level_id',
        'jabatan_id',
        'current_assignment_id',
        'status_id',
        'direktorat_id',
        'lvjabatan_id',
        'no_hp',
        'email',
        'foto_profil',
    ];

    protected $hidden = [
        'password',
        'api_token',
    ];

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'id_jabatan');
    }

    public function currentAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'current_assignment_id', 'id');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(JabatanAssignment::class, 'karyawan_id', 'id_karyawan')
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->latest('mulai_at')
            ->latest('id');
    }

    public function latestAssignment(): HasOne
    {
        return $this->hasOne(JabatanAssignment::class, 'karyawan_id', 'id_karyawan')
            ->latest('mulai_at')
            ->latest('id');
    }

    public function latestValidAssignment(): HasOne
    {
        return $this->hasOne(JabatanAssignment::class, 'karyawan_id', 'id_karyawan')
            ->whereHas('jabatan', function ($query) {
                $query->whereRaw('LOWER(nama_jabatan) NOT LIKE ?', ['%non%aktif%'])
                      ->whereRaw('LOWER(nama_jabatan) NOT LIKE ?', ['%tidak%aktif%']);
            })
            ->latest('mulai_at')
            ->latest('id');
    }

    public function getCurrentValidAssignmentAttribute()
    {
        $current = $this->currentAssignment;
        $isCurrentNonAktif = $current 
            && (stripos($current->jabatan?->nama_jabatan ?? '', 'non aktif') !== false
                || stripos($current->jabatan?->nama_jabatan ?? '', 'tidak aktif') !== false);
                
        if (!$current || $isCurrentNonAktif) {
            return $this->latestValidAssignment;
        }
        
        return $current;
    }

    public function jabatanAssignments(): HasMany
    {
        return $this->hasMany(JabatanAssignment::class, 'karyawan_id', 'id_karyawan');
    }

    /**
     * Alias relationship for jabatanAssignments to guarantee backward compatibility
     * and prevent RelationNotFoundException in eager-loading callers.
     */
    public function assignments(): HasMany
    {
        return $this->jabatanAssignments();
    }

    public function direktorat()
    {
        return $this->belongsTo(Direktorat::class, 'direktorat_id', 'id_direktorat');
    }

    public function level()
    {
        return $this->belongsTo(Level::class, 'level_id', 'id_level');
    }

    public function lvjabatan()
    {
        return $this->belongsTo(LvJabatan::class, 'lvjabatan_id', 'id_lvjabatan');
    }

    public function isPicBackdate(): bool
    {
        return optional($this->lvjabatan)->nama_lvjabatan === 'PIC Backdate';
    }

    public function canAccessRekamSuratMasuk(): bool
    {
        return in_array(
            $this->activeLvJabatanName(),
            ['Sekretaris', 'PIC Backdate'],
            true
        );
    }

    public function isSekretaris(): bool
    {
        $activeSecretaryAssignmentExists = $this->jabatanAssignments()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('jabatan.lvjabatan', function ($query): void {
                $query->whereRaw('LOWER(TRIM(nama_lvjabatan)) = ?', ['sekretaris']);
            })
            ->exists();

        return $activeSecretaryAssignmentExists || $this->activeLvJabatanName() === 'Sekretaris';
    }

    /**
     * Resolve the secretary role from the assignment selected at login.
     * A user with another active assignment must keep normal user access
     * while that assignment is selected.
     */
    public function isCurrentAssignmentSekretaris(): bool
    {
        return mb_strtolower(trim((string) $this->activeLvJabatanName())) === 'sekretaris';
    }

    private function activeLvJabatanName(): ?string
    {
        $assignment = $this->relationLoaded('currentAssignment')
            ? $this->currentAssignment
            : $this->currentAssignment()->with('jabatan.lvjabatan')->first();

        if ($assignment instanceof JabatanAssignment) {
            $assignment->loadMissing('jabatan.lvjabatan');
            $assignmentLevelName = trim((string) ($assignment->jabatan?->lvjabatan?->nama_lvjabatan ?? ''));

            if ($assignmentLevelName !== '') {
                return $assignmentLevelName;
            }
        }

        $this->loadMissing('lvjabatan');

        return optional($this->lvjabatan)->nama_lvjabatan;
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }

    public function activeQr()
    {
        return $this->hasOne(KaryawanQr::class, 'karyawan_id', 'id_karyawan')
            ->where('is_active', 1);
    }

    public function suratMasukCc(): HasMany
    {
        return $this->hasMany(SuratMasukCc::class, 'karyawan_id', 'id_karyawan');
    }

    /**
     * Fondasi baru relasi tembusan internal Surat Keluar.
     */
    public function tembusanSuratKeluar(): HasMany
    {
        return $this->hasMany(TembusanSuratKeluar::class, 'id_karyawan', 'id_karyawan');
    }

    public function apksipadiFcms(): HasMany
    {
        return $this->hasMany(ApkSipadiFcm::class, 'user_id', 'id_karyawan');
    }

    public function isSuperAdmin(): bool
    {
        $levelName = strtoupper(str_replace(' ', '', trim((string) optional($this->level)->nama)));

        return $levelName === 'SUPERADMIN';
    }

    public function isAdmin(): bool
    {
        $levelName = strtoupper(str_replace(' ', '', trim((string) optional($this->level)->nama)));

        return $levelName === 'ADMIN' || (int) ($this->level_id ?? 0) === 3;
    }

    public function hasAdminPrivileges(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function hasValidLevelForLogin(): bool
    {
        $level = $this->relationLoaded('level') ? $this->getRelation('level') : $this->level;

        if (! $level instanceof Level) {
            return false;
        }

        return trim((string) ($level->nama ?? '')) !== '';
    }

    public function hasValidLoginAccess(): bool
    {
        return $this->hasValidLevelForLogin() && $this->hasValidJabatanForLogin();
    }

    public function invalidLoginAccessMessage(): string
    {
        if (! $this->hasValidLevelForLogin()) {
            return 'Akun Anda tidak dapat digunakan karena level akses belum tersedia. Silakan hubungi admin.';
        }

        return $this->invalidJabatanLoginMessage();
    }

    public function descendantJabatanIds(): array
    {
        $myJabatan = (int) ($this->jabatan_id ?? 0);
        if ($myJabatan <= 0) {
            return [];
        }

        try {
            $rows = DB::select('
                WITH RECURSIVE tree AS (
                    SELECT id_bawah
                    FROM tb_hirarki
                    WHERE id_atas = ?
                    UNION ALL
                    SELECT h.id_bawah
                    FROM tb_hirarki h
                    JOIN tree t ON h.id_atas = t.id_bawah
                )
                SELECT DISTINCT id_bawah
                FROM tree
            ', [$myJabatan]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to resolve descendant jabatan ids.', [
                'karyawan_id' => $this->id_karyawan,
                'jabatan_id' => $myJabatan,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $ids = array_map(fn($r) => (int) $r->id_bawah, $rows);

        return array_values(array_unique(array_filter($ids)));
    }

    public function descendantKaryawanIds(): array
    {
        $jabatanIds = $this->descendantJabatanIds();
        if (empty($jabatanIds)) {
            return [];
        }

        return self::query()
            ->whereIn('jabatan_id', $jabatanIds)
            ->pluck('id_karyawan')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    public function directChildKaryawanIds(): array
    {
        $myJabatan = (int) ($this->jabatan_id ?? 0);
        if ($myJabatan <= 0) {
            return [];
        }

        try {
            $rows = DB::select('SELECT id_bawah FROM tb_hirarki WHERE id_atas = ?', [$myJabatan]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to resolve direct child karyawan ids.', [
                'karyawan_id' => $this->id_karyawan,
                'jabatan_id' => $myJabatan,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $jabatanIds = array_values(array_unique(array_filter(
            array_map(fn($row) => (int) $row->id_bawah, $rows)
        )));

        if (empty($jabatanIds)) {
            return [];
        }

        return self::query()
            ->aktifDenganJabatan()
            ->whereIn('jabatan_id', $jabatanIds)
            ->pluck('id_karyawan')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    public function resolveActiveJabatanAssignment(): ?JabatanAssignment
    {
        $assignment = $this->relationLoaded('currentAssignment')
            ? $this->currentAssignment
            : $this->currentAssignment()->first();

        if ($assignment instanceof JabatanAssignment && $assignment->status === JabatanAssignment::STATUS_AKTIF) {
            return $assignment;
        }

        $active = $this->relationLoaded('activeAssignment')
            ? $this->activeAssignment
            : $this->activeAssignment()->first();

        return $active instanceof JabatanAssignment ? $active : null;
    }

    public function getResolvedActiveAssignmentAttribute(): ?JabatanAssignment
    {
        if ($this->relationLoaded('resolvedActiveAssignment')) {
            return $this->getRelation('resolvedActiveAssignment');
        }

        return $this->resolveActiveJabatanAssignment();
    }

    public function getAtasanJabatanIdsForSekretaris(): array
    {
        return \App\Services\Surat\SecretaryAccessScope::forAssignment($this->resolveActiveJabatanAssignment())->getAllowedSuperiorJabatanIds();
    }

    public function getAtasanIdsForSekretaris(): array
    {
        return \App\Services\Surat\SecretaryAccessScope::forAssignment($this->resolveActiveJabatanAssignment())->getAllowedSuperiorKaryawanIds();
    }

    public function getAtasanAssignmentIdsForSekretaris(): array
    {
        return \App\Services\Surat\SecretaryAccessScope::forAssignment($this->resolveActiveJabatanAssignment())->getAllowedSuperiorAssignmentIds();
    }

    public function getAtasanKaryawanIdsForSekretaris(): array
    {
        return $this->getAtasanIdsForSekretaris();
    }

    public function isSekretarisUntukAtasan(int $atasanId): bool
    {
        if ($atasanId <= 0) {
            return false;
        }

        return in_array($atasanId, $this->getAtasanIdsForSekretaris(), true);
    }

    public function isSekretarisUntukAtasanAssignment(int $atasanAssignmentId): bool
    {
        if ($atasanAssignmentId <= 0) {
            return false;
        }

        return in_array($atasanAssignmentId, $this->getAtasanAssignmentIdsForSekretaris(), true);
    }

    public function canViewMemoPembuatId(int $pembuatId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ((int) $this->id_karyawan === (int) $pembuatId) {
            return true;
        }

        $bawahan = $this->descendantKaryawanIds();

        return in_array((int) $pembuatId, $bawahan, true);
    }

    public function canCreateMemo(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $namaJabatan = strtoupper(trim(optional($this->jabatan)->nama_jabatan ?? ''));

        return $namaJabatan !== 'NON AKTIF';
    }

    public function hasValidJabatanForLogin(): bool
    {
        $jabatan = $this->relationLoaded('jabatan') ? $this->getRelation('jabatan') : $this->jabatan;

        if (! $jabatan instanceof Jabatan) {
            return false;
        }

        $namaJabatan = trim((string) $jabatan->nama_jabatan);

        if ($namaJabatan === '') {
            return false;
        }

        return (int) ($jabatan->status_id ?? 0) === 1
            && strtolower($namaJabatan) !== 'non aktif';
    }

    public function invalidJabatanLoginMessage(): string
    {
        return 'Akun Anda tidak dapat digunakan karena jabatan aktif belum tersedia. Silakan hubungi admin.';
    }

    public function ancestorJabatanIds(): array
    {
        $myJabatan = (int) ($this->jabatan_id ?? 0);
        if ($myJabatan <= 0 || $this->isSuperAdmin()) {
            return [];
        }

        try {
            $rows = DB::select('
                WITH RECURSIVE up_tree AS (
                    SELECT id_atas
                    FROM tb_hirarki
                    WHERE id_bawah = ?
                    UNION ALL
                    SELECT h.id_atas
                    FROM tb_hirarki h
                    JOIN up_tree ut ON h.id_bawah = ut.id_atas
                )
                SELECT DISTINCT id_atas
                FROM up_tree
            ', [$myJabatan]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to resolve ancestor jabatan ids.', [
                'karyawan_id' => $this->id_karyawan,
                'jabatan_id' => $myJabatan,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        return array_map(fn($r) => (int) $r->id_atas, $rows);
    }

    public function validPemeriksaIds(): array
    {
        $jabatanIds = $this->ancestorJabatanIds();
        if (empty($jabatanIds)) {
            return [];
        }

        return self::query()
            ->whereIn('jabatan_id', $jabatanIds)
            ->where('status_id', 1)
            ->pluck('id_karyawan')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    public function validPenandatanganIds(): array
    {
        $myJabatan = (int) ($this->jabatan_id ?? 0);
        if ($myJabatan <= 0) {
            return [];
        }

        $atasanIds = [];
        $atasanJabatanIds = $this->ancestorJabatanIds();
        if (! empty($atasanJabatanIds)) {
            $atasanIds = self::query()
                ->whereIn('jabatan_id', $atasanJabatanIds)
                ->where('status_id', 1)
                ->pluck('id_karyawan')
                ->map(fn($v) => (int) $v)
                ->all();
        }

        $setaraIds = self::query()
            ->where('jabatan_id', $myJabatan)
            ->where('id_karyawan', '!=', $this->id_karyawan)
            ->where('status_id', 1)
            ->pluck('id_karyawan')
            ->map(fn($v) => (int) $v)
            ->all();

        $bawahanRows = DB::select('SELECT id_bawah FROM tb_hirarki WHERE id_atas = ?', [$myJabatan]);
        $bawahanJabatanIds = array_map(fn($r) => (int) $r->id_bawah, $bawahanRows);
        $bawahanIds = [];
        if (! empty($bawahanJabatanIds)) {
            $bawahanIds = self::query()
                ->whereIn('jabatan_id', $bawahanJabatanIds)
                ->where('status_id', 1)
                ->pluck('id_karyawan')
                ->map(fn($v) => (int) $v)
                ->all();
        }

        return array_values(array_unique(array_merge($atasanIds, $setaraIds, $bawahanIds)));
    }

    public function scopeAktifDenganJabatan($query)
    {
        return $query->where('status_id', 1)
            ->whereHas('jabatan', function ($q) {
                $q->where('status_id', 1)
                    ->where('nama_jabatan', '!=', 'Non aktif');
            });
    }
}
