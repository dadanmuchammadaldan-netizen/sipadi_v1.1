<?php

namespace App\Models\DokumenNaskah;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DokumenNaskah extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_REVISI = 'revisi';
    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';
    public const STATUS_MENUNGGU_TTD = 'menunggu_ttd';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_BATAL = 'batal';

    protected $table = 'tb_dokumen_naskah';

    protected $primaryKey = 'id_dokumen';

    protected $fillable = [
        'kodenaskah_id',
        'kodearsip_id',
        'nomor_dokumen',
        'tanggal_dokumen',
        'tanggal_draft',
        'perihal',
        'lampiran',
        'isi_dokumen',
        'sifat',
        'status',
        'pembuat_id',
        'pembuat_assignment_id',
        'penandatangan_id',
        'penandatangan_assignment_id',
        'is_backdate',
        'catatan_log',
    ];

    protected $casts = [
        'tanggal_dokumen' => 'date',
        'tanggal_draft' => 'date',
        'is_backdate' => 'boolean',
        'catatan_log' => 'array',
    ];

    public function kodeNaskah(): BelongsTo
    {
        return $this->belongsTo(KodeNaskah::class, 'kodenaskah_id', 'id_kodenaskah');
    }

    public function kodeArsip(): BelongsTo
    {
        return $this->belongsTo(KodeArsip::class, 'kodearsip_id', 'id_kodearsip');
    }

    public function storageFinalDir(): string
    {
        $tahun = $this->tanggal_dokumen
            ? \Carbon\Carbon::parse($this->tanggal_dokumen)->format('Y')
            : now()->format('Y');

        $kode = 'UMUM';
        $assignment = $this->penandatanganAssignment ?? $this->pembuatAssignment;
        $jabatan = $assignment?->jabatan;
        if ($jabatan) {
            $rawKode = trim((string) (
                ($jabatan->kodeJabatan instanceof \Illuminate\Support\Collection
                    ? $jabatan->kodeJabatan->first()?->kode_jabatan
                    : $jabatan->kodeJabatan?->kode_jabatan)
                ?? $jabatan->kode_jabatan
                ?? ''
            ));
            if ($rawKode !== '') {
                $kode = preg_replace('/[^A-Za-z0-9._-]+/', '-', $rawKode);
            }
        }

        return "documents/nota-dinas/{$tahun}/{$kode}/nd-{$this->id_dokumen}/final";
    }

    public function storageLampiranDir(): string
    {
        return $this->storageFinalDir().'/Lampiran';
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pembuat_id', 'id_karyawan');
    }

    public function pembuatAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'pembuat_assignment_id', 'id');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'penandatangan_id', 'id_karyawan');
    }

    public function penandatanganAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'penandatangan_assignment_id', 'id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(DokumenNaskahPenerima::class, 'dokumen_id', 'id_dokumen');
    }

    public function kepada(): HasMany
    {
        return $this->penerima()->where('tipe', DokumenNaskahPenerima::TIPE_KEPADA);
    }

    public function tembusan(): HasMany
    {
        return $this->penerima()->where('tipe', DokumenNaskahPenerima::TIPE_TEMBUSAN);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(DokumenNaskahApproval::class, 'dokumen_id', 'id_dokumen')->orderBy('urutan');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DokumenNaskahFile::class, 'dokumen_id', 'id_dokumen');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(DokumenNaskahDisposisi::class, 'dokumen_id', 'id_dokumen');
    }
}
