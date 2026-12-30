<?php

namespace App\Models\SuratTugas;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\SuratTugasPemeriksa;
use App\Models\SuratTugasPersonil;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratTugas extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_MENUNGGU_TTD = 'menunggu_ttd';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    // Legacy aliases.
    public const STATUS_DIKIRIM = self::STATUS_MENUNGGU_PERSETUJUAN;

    public const STATUS_DIBATALKAN = self::STATUS_BATAL;

    protected $table = 'tb_surat_tugas';

    protected $primaryKey = 'id_surat_tugas';

    protected $fillable = [
        'nomor_surat',
        'tanggal_surat',
        'lokasi_surat',
        'tembusan',
        'perihal',
        'isi_surat',
        'lampiran',
        'kodenaskah_id',
        'kodearsip_id',
        'sifat_surat',
        'status_surat',
        'alasan_batal',
        'pembuat_id',
        'pemeriksa_id',
        'pemeriksa_assignment_id',
        'penandatangan_id',
        'penandatangan_assignment_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'tempat_tugas',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function pembuat()
    {
        return $this->belongsTo(Karyawan::class, 'pembuat_id', 'id_karyawan');
    }

    public function pemeriksa()
    {
        return $this->belongsTo(Karyawan::class, 'pemeriksa_id', 'id_karyawan');
    }

    public function pemeriksaAssignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'pemeriksa_assignment_id', 'id');
    }

    public function penandatangan()
    {
        return $this->belongsTo(Karyawan::class, 'penandatangan_id', 'id_karyawan');
    }

    public function penandatanganAssignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'penandatangan_assignment_id', 'id');
    }

    public function kodeNaskah()
    {
        return $this->belongsTo(KodeNaskah::class, 'kodenaskah_id', 'id_kodenaskah');
    }

    public function kodeArsip()
    {
        return $this->belongsTo(KodeArsip::class, 'kodearsip_id', 'id_kodearsip');
    }

    public function personil()
    {
        return $this->hasMany(SuratTugasPersonil::class, 'surat_tugas_id', 'id_surat_tugas');
    }

    public function pemeriksaRelasi(): HasMany
    {
        return $this->hasMany(SuratTugasPemeriksa::class, 'surat_tugas_id', 'id_surat_tugas')
            ->orderBy('urutan');
    }

    public function canBeViewedBy(Karyawan $user, ?int $activeAssignmentId = null): bool
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        $userId = (int) $user->id_karyawan;
        $userAssignmentId = $activeAssignmentId ?? (int) (session('active_assignment_id') ?? $user->currentAssignment?->id ?? 0);
        $allowedUserIds = [$userId];
        $allowedAssignmentIds = $userAssignmentId > 0 ? [$userAssignmentId] : [];

        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
            if (method_exists($user, 'getAtasanAssignmentIdsForSekretaris')) {
                $allowedAssignmentIds = array_values(array_unique(array_merge($allowedAssignmentIds, $user->getAtasanAssignmentIdsForSekretaris())));
            }
        }

        $canView = in_array((int) ($this->pembuat_id ?? 0), $allowedUserIds, true)
            || in_array((int) ($this->pemeriksa_id ?? 0), $allowedUserIds, true)
            || in_array((int) ($this->penandatangan_id ?? 0), $allowedUserIds, true)
            || in_array((int) ($this->pemeriksa_assignment_id ?? 0), $allowedAssignmentIds, true)
            || in_array((int) ($this->penandatangan_assignment_id ?? 0), $allowedAssignmentIds, true);

        if ($canView) {
            return true;
        }

        if ($this->relationLoaded('pemeriksaRelasi')) {
            $hasPemeriksa = $this->pemeriksaRelasi->contains(
                fn (SuratTugasPemeriksa $row) => in_array((int) $row->karyawan_id, $allowedUserIds, true) || in_array((int) $row->assignment_id, $allowedAssignmentIds, true)
            );
            if ($hasPemeriksa) {
                return true;
            }
        } else {
            $hasPemeriksa = $this->pemeriksaRelasi()
                ->where(function ($query) use ($allowedUserIds, $allowedAssignmentIds) {
                    $query->whereIn('karyawan_id', $allowedUserIds);
                    if (! empty($allowedAssignmentIds)) {
                        $query->orWhereIn('assignment_id', $allowedAssignmentIds);
                    }
                })->exists();
            if ($hasPemeriksa) {
                return true;
            }
        }

        if ($this->relationLoaded('personil')) {
            $hasPersonil = $this->personil->contains(
                fn ($personil) => in_array((int) ($personil->karyawan_id ?? 0), $allowedUserIds, true) || in_array((int) ($personil->assignment_id ?? 0), $allowedAssignmentIds, true)
            );
            if ($hasPersonil) {
                return true;
            }
        } else {
            $hasPersonil = $this->personil()
                ->where(function ($query) use ($allowedUserIds, $allowedAssignmentIds) {
                    $query->whereIn('karyawan_id', $allowedUserIds);
                    if (! empty($allowedAssignmentIds)) {
                        $query->orWhereIn('assignment_id', $allowedAssignmentIds);
                    }
                })->exists();
            if ($hasPersonil) {
                return true;
            }
        }

        return false;
    }

    public function getPerihalAttribute(?string $value): string
    {
        return \App\Services\MemoHtmlSanitizer::cleanPlainText($value);
    }
}
