<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JabatanAssignment extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_SELESAI = 'tidak_aktif';

    private const HIDDEN_DISPLAY_TYPE_CODES = [
        'DEFINITIF',
        'NONAKTIF',
        'TIDAK_AKTIF',
        'TIDAK AKTIF',
    ];

    protected $table = 'tb_jabatan_assignment';

    protected $primaryKey = 'id';

    protected $fillable = [
        'karyawan_id',
        'jabatan_id',
        'assignment_type_id',
        'replaced_assignment_id',
        'status',
        'is_primary',
        'mulai_at',
        'selesai_at',
        'jenis_sk',
        'nomor_sk',
        'tanggal_sk',
        'document_path',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'mulai_at' => 'datetime',
        'selesai_at' => 'datetime',
        'tanggal_sk' => 'date',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'id_jabatan');
    }

    public function assignmentType(): BelongsTo
    {
        return $this->belongsTo(AssignmentType::class, 'assignment_type_id', 'id_assignment_type');
    }

    public function replacedAssignment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_assignment_id', 'id');
    }

    public function lifecycleEvents(): HasMany
    {
        return $this->hasMany(AssignmentLifecycleEvent::class, 'assignment_id', 'id');
    }

    public function displayJabatanLabel(): string
    {
        $jabatanLabel = trim((string) ($this->jabatan?->nama_jabatan ?? ''));

        if ($jabatanLabel === '') {
            return '-';
        }

        $typeCode = strtoupper(trim((string) ($this->assignmentType?->code ?? '')));
        $typeLabel = trim((string) ($this->assignmentType?->display_name ?? ''));
        $normalizedTypeLabel = strtoupper(str_replace(['.', '-'], '', $typeLabel));

        $showPrefix = (bool) ($this->assignmentType?->is_prefix ?? false)
            && $typeLabel !== ''
            && ! in_array($typeCode, self::HIDDEN_DISPLAY_TYPE_CODES, true)
            && ! in_array($normalizedTypeLabel, self::HIDDEN_DISPLAY_TYPE_CODES, true);

        if (! $showPrefix) {
            return $jabatanLabel;
        }

        return trim($typeLabel . ' ' . $jabatanLabel);
    }

    public function secretaryAccessScope(): \App\Services\Surat\SecretaryAccessScope
    {
        return \App\Services\Surat\SecretaryAccessScope::forAssignment($this);
    }
}
