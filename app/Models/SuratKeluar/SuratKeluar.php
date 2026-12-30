<?php

namespace App\Models\SuratKeluar;

use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\FileSurat;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\SuratKeluarCatatan;
use App\Models\SuratKeluarLampiran;
use App\Models\SuratKeluarPemeriksa;
use App\Models\SuratKeluarPenerima;
use App\Models\SuratMasuk;
use App\Models\TembusanSuratKeluar;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratKeluar extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_MENUNGGU_TTD = 'menunggu_ttd';

    public const STATUS_MENUNGGU_TTD_ASLI = 'menunggu_ttd_asli';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    public const STATUS_FINAL_DIBATALKAN_SOURCE = self::STATUS_SELESAI;

    public const STATUS_FINAL_DIBATALKAN = 'dibatalkan';

    // Legacy aliases (old statuses used across existing code/data).
    public const STATUS_DIKIRIM = self::STATUS_MENUNGGU_PERSETUJUAN;

    public const STATUS_MENUNGGU_PEMERIKSA = self::STATUS_MENUNGGU_PERSETUJUAN;

    public const STATUS_MENUNGGU_PENANDATANGAN = self::STATUS_MENUNGGU_TTD;

    public const STATUS_REVISI_KONSEPTOR = self::STATUS_REVISI;

    public const STATUS_DIBATALKAN = self::STATUS_BATAL;

    protected $table = 'tb_surat_keluar';

    protected $primaryKey = 'id_surat_keluar';

    protected $fillable = [
        'nomor_surat',
        'nomor_urut',
        'tanggal_surat',
        'is_backdate',
        'perihal',
        'isi_surat',
        'lampiran',
        'kodenaskah_id',
        'kodearsip_id',
        'sifat_surat',
        'lokasi',
        'format_surat',
        'alamat_tujuan',
        'nama_tempat_tujuan',
        'kota_tujuan',
        'tembusan_eksternal',
        'tembusan_internal',
        'kode_jabatan_penandatangan',
        'penandatangan_lain_id',
        'status_surat',
        'catatan_pemeriksa',
        'alasan_batal',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'alasan_pembatalan',
        'tujuan_surat',
        'pembuat_id',
        'pemeriksa_id',
        'pemeriksa_ids',
        'penandatangan_id',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'is_backdate' => 'boolean',
        'dibatalkan_pada' => 'datetime',
        'pemeriksa_ids' => 'array',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pembuat_id', 'id_karyawan');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pemeriksa_id', 'id_karyawan');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'penandatangan_id', 'id_karyawan');
    }

    public function pembatalFinal(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'dibatalkan_oleh', 'id_karyawan');
    }

    public function penandatanganLain(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'penandatangan_lain_id', 'id_karyawan');
    }

    public function pemeriksaRelasi(): HasMany
    {
        return $this->hasMany(SuratKeluarPemeriksa::class, 'surat_keluar_id', 'id_surat_keluar')
            ->orderBy('urutan');
    }

    public function kodeNaskah(): BelongsTo
    {
        return $this->belongsTo(KodeNaskah::class, 'kodenaskah_id', 'id_kodenaskah');
    }

    public function kodeArsip(): BelongsTo
    {
        return $this->belongsTo(KodeArsip::class, 'kodearsip_id', 'id_kodearsip');
    }

    public function suratMasuk(): HasMany
    {
        return $this->hasMany(SuratMasuk::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function documentActors(): HasMany
    {
        return $this->hasMany(DocumentActor::class, 'document_id', 'id_surat_keluar')
            ->where('document_type', 'surat_keluar')
            ->orderBy('actor_sequence');
    }

    public function documentRecipients(): HasMany
    {
        return $this->hasMany(DocumentRecipient::class, 'document_id', 'id_surat_keluar')
            ->where('document_type', 'surat_keluar')
            ->orderBy('sequence');
    }

    public function lampiranFile(): HasMany
    {
        return $this->hasMany(SuratKeluarLampiran::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(SuratKeluarPenerima::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function tembusanSuratKeluar(): HasMany
    {
        return $this->hasMany(TembusanSuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    public function tembusanKaryawan(): BelongsToMany
    {
        return $this->belongsToMany(
            Karyawan::class,
            'tb_tembusan_suratkeluar',
            'id_surat_keluar',
            'id_karyawan',
            'id_surat_keluar',
            'id_karyawan'
        )->withTimestamps();
    }

    public function catatan(): HasMany
    {
        return $this->hasMany(SuratKeluarCatatan::class, 'surat_keluar_id', 'id_surat_keluar')
            ->orderByDesc('created_at');
    }

    public function fileSurat(): HasMany
    {
        return $this->hasMany(FileSurat::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function isExternalFormat(): bool
    {
        return in_array(
            (string) $this->format_surat,
            ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
            true
        );
    }

    public function hasLegacyWetSignatureStatus(): bool
    {
        return $this->isExternalFormat()
            && (string) $this->status_surat === self::STATUS_MENUNGGU_TTD_ASLI;
    }

    public function workflowStatus(): string
    {
        if ($this->hasLegacyWetSignatureStatus()) {
            return self::STATUS_MENUNGGU_TTD;
        }

        return (string) $this->status_surat;
    }

    public function isWorkflowSelesai(): bool
    {
        return $this->workflowStatus() === self::STATUS_SELESAI;
    }

    public function getPerihalAttribute(?string $value): string
    {
        return \App\Services\MemoHtmlSanitizer::cleanPlainText($value);
    }
}
