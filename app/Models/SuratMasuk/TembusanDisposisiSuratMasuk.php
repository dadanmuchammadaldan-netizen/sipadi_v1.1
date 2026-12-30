<?php

namespace App\Models\SuratMasuk;

use App\Models\DisposisiSuratMasuk;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\PerintahDisposisi\PerintahDisposisi;

class TembusanDisposisiSuratMasuk extends Model
{
    protected $table = 'tb_tembusan_disposisi_suratmasuk';

    protected $primaryKey = 'id_tembusan_disposisi_suratmasuk';

    protected $fillable = [
        'disposisi_suratmasuk_id',
        'id_karyawan',
        'assignment_id',
        'jabatan_id',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'perintah_id',
        'perintah_snapshot',
        'dilihat_at',
    ];

    protected function casts(): array
    {
        return [
            'assignment_id' => 'integer',
            'jabatan_id' => 'integer',
            'assignment_snapshot' => 'array',
            'perintah_id' => 'integer',
            'perintah_snapshot' => 'array',
            'dilihat_at' => 'datetime',
        ];
    }

    public function disposisiSuratMasuk(): BelongsTo
    {
        return $this->belongsTo(DisposisiSuratMasuk::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function perintah(): BelongsTo
    {
        return $this->belongsTo(PerintahDisposisi::class, 'perintah_id', 'id_disposisi');
    }

    public function perintahDisposisiItems(): array
    {
        $snapshot = $this->perintah_snapshot;

        if (is_array($snapshot)) {
            return array_values(array_filter(array_map('strval', $snapshot['perintah_labels'] ?? [])));
        }

        $perintah = trim((string) ($this->perintah?->nama_perintah ?? ''));

        return $perintah === '' ? [] : [$perintah];
    }
}