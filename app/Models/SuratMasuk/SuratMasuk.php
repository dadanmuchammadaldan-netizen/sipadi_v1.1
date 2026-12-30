<?php

namespace App\Models\SuratMasuk;

use App\Models\DisposisiSurat;
use App\Models\DisposisiSuratMasuk;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;
use App\Models\SuratMasukCc;
use App\Models\SuratMasukLampiran;
use App\Models\SuratTugas;
use App\Models\TembusanSuratMasuk;
use App\Models\User;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class SuratMasuk extends Model
{
    public const ASAL_REKAM_SURAT_MASUK = 'rekam_surat_masuk';

    public const ASAL_SURAT_KELUAR = 'surat_keluar';

    public const ASAL_SURAT_TUGAS = 'surat_tugas';

    public const TARGET_BROADCAST_ALL_EMPLOYEES = 'Seluruh Pegawai PT Sang Hyang Seri';

    protected $table = 'tb_surat_masuk';

    protected $primaryKey = 'id_surat_masuk';

    protected $fillable = [
        'nomor_agenda',
        'nomor_surat',
        'tanggal_surat',
        'tanggal_diterima',
        'is_backdate',
        'perihal',
        'pengirim',
        'pengirim_assignment_id',
        'pengirim_nama_snapshot',
        'pengirim_jabatan_snapshot',
        'pengirim_assignment_snapshot',
        'pengirim_display_label',
        'lampiran',
        'sifat_surat',
        'is_broadcast',
        'asal',
        'surat_keluar_id',
        'surat_tugas_id',
        'tujuan_id',
        'tujuan_assignment_id',
        'tujuan_assignment_snapshot_id',
        'tujuan_jabatan_id',
        'tujuan_nama_snapshot',
        'tujuan_jabatan_snapshot',
        'tujuan_assignment_snapshot',
        'tujuan_display_label',
        'tembusan',
        'dilihat_tujuan_at',
        'diinput_oleh',
        'diinput_assignment_id',
        'diinput_nama_snapshot',
        'diinput_jabatan_snapshot',
        'diinput_assignment_snapshot',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_diterima' => 'date',
        'is_backdate' => 'boolean',
        'is_broadcast' => 'boolean',
        'pengirim_assignment_id' => 'integer',
        'pengirim_assignment_snapshot' => 'array',
        'tujuan_assignment_id' => 'integer',
        'tujuan_assignment_snapshot_id' => 'integer',
        'tujuan_jabatan_id' => 'integer',
        'tujuan_assignment_snapshot' => 'array',
        'diinput_assignment_id' => 'integer',
        'diinput_assignment_snapshot' => 'array',
        'dilihat_tujuan_at' => 'datetime',
    ];

    public function getTembusanAttribute($value): ?string
    {
        if ($this->relationLoaded('tembusanSuratMasuk') && $this->tembusanSuratMasuk->isNotEmpty()) {
            return $this->tembusanSuratMasuk
                ->map(function (TembusanSuratMasuk $tembusan): string {
                    if (filled($tembusan->display_label)) {
                        return trim((string) $tembusan->display_label);
                    }

                    if (filled($tembusan->jabatan_snapshot)) {
                        return trim((string) $tembusan->jabatan_snapshot);
                    }

                    $assignment = method_exists($tembusan, 'assignment') ? $tembusan->assignment : null;
                    $assignmentLabel = $assignment?->displayJabatanLabel()
                        ?? $tembusan->karyawan?->currentAssignment?->displayJabatanLabel();
                    if (filled($assignmentLabel)) {
                        return trim($assignmentLabel);
                    }

                    $namaJabatan = trim((string) ($tembusan->karyawan?->jabatan?->nama_jabatan ?? ''));
                    if ($namaJabatan !== '') {
                        return $namaJabatan;
                    }

                    return '-';
                })
                ->filter(fn (string $item): bool => $item !== '' && $item !== '-')
                ->implode("\n");
        }

        $legacyValue = trim((string) $value);
        if ($legacyValue !== '') {
            return collect(preg_split('/\R+/', $legacyValue) ?: [])
                ->map(function (string $line): string {
                    $trimmed = trim($line);
                    if (str_contains($trimmed, ' - ')) {
                        $parts = explode(' - ', $trimmed);
                        return trim($parts[0]);
                    }
                    return $trimmed;
                })
                ->filter()
                ->implode("\n");
        }

        return null;
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'tujuan_id', 'id_karyawan');
    }

    public function tujuanAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'tujuan_assignment_id', 'id');
    }

    public function pengirimAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'pengirim_assignment_id', 'id');
    }

    public function tujuanJabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'tujuan_jabatan_id', 'id_jabatan');
    }

    public function diinputOleh(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'diinput_oleh', 'id_karyawan');
    }

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function suratTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class, 'surat_tugas_id', 'id_surat_tugas');
    }

    public function lampiranFile(): HasMany
    {
        return $this->hasMany(SuratMasukLampiran::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function ccSuratMasuk(): HasMany
    {
        return $this->hasMany(SuratMasukCc::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function disposisiSurat(): HasMany
    {
        return $this->hasMany(DisposisiSurat::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    /**
     * Fondasi baru untuk pemisahan transaksi disposisi Surat Masuk.
     */
    public function disposisiSuratMasuk(): HasMany
    {
        return $this->hasMany(DisposisiSuratMasuk::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function tembusanSuratMasuk(): HasMany
    {
        return $this->hasMany(TembusanSuratMasuk::class, 'id_surat_masuk', 'id_surat_masuk');
    }

    public function scopeTembusanUntuk(Builder $query, Karyawan $user): Builder
    {
        $query->whereHas('tembusanSuratMasuk');

        if (! $user->isSuperAdmin()) {
            $query->whereHas('tembusanSuratMasuk', function (Builder $tembusanQuery) use ($user): void {
                $tembusanQuery->where('id_karyawan', $user->id_karyawan);
            });
        }

        return $query;
    }

    public function getPerihalAttribute(?string $value): string
    {
        return \App\Services\MemoHtmlSanitizer::cleanPlainText($value);
    }
}