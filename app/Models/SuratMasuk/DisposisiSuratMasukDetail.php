<?php

namespace App\Models\SuratMasuk;

use App\Models\DisposisiSuratMasuk;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;

use App\Models\PerintahDisposisi\PerintahDisposisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposisiSuratMasukDetail extends Model
{
    private const CATATAN_META_KEY = 'sipadi_disposisi_surat';

    protected $table = 'tb_disposisi_suratmasuk_detail';

    protected $primaryKey = 'id_disposisi_suratmasuk_detail';

    protected $fillable = [
        'disposisi_suratmasuk_id',
        'kepada_id',
        'kepada_assignment_id',
        'kepada_jabatan_id',
        'kepada_nama_snapshot',
        'kepada_jabatan_snapshot',
        'kepada_assignment_snapshot',
        'perintah_id',
        'catatan',
        'tanggal',
        'status_detail',
        'tanggapan',
        'ditanggapi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kepada_assignment_id' => 'integer',
            'kepada_jabatan_id' => 'integer',
            'kepada_assignment_snapshot' => 'array',
            'ditanggapi_pada' => 'datetime',
        ];
    }

    /**
     * Fondasi baru khusus transaksi disposisi Surat Masuk.
     */
    public function disposisiSuratMasuk(): BelongsTo
    {
        return $this->belongsTo(DisposisiSuratMasuk::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }

    public function kepada(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'kepada_id', 'id_karyawan');
    }

    public function kepadaAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'kepada_assignment_id', 'id');
    }

    public function perintah(): BelongsTo
    {
        return $this->belongsTo(PerintahDisposisi::class, 'perintah_id', 'id_disposisi');
    }

    public function catatanPayload(): ?array
    {
        if (! is_string($this->catatan) || trim($this->catatan) === '') {
            return null;
        }

        $raw = $this->catatan;
        $payload = json_decode($raw, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($payload)) {
            return ($payload[self::CATATAN_META_KEY] ?? false) === true ? $payload : null;
        }

        // Handle escaped / double-escaped JSON strings in database (e.g. {\"sipadi_disposisi_surat\":...)
        while (is_string($raw) && str_contains($raw, '\"')) {
            $raw = stripslashes($raw);
            $payload = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($payload)) {
                return ($payload[self::CATATAN_META_KEY] ?? false) === true ? $payload : null;
            }
        }

        return null;
    }

    public function perintahDisposisiItems(): array
    {
        $historyItems = $this->getAttribute('history_perintah_items');
        if (is_array($historyItems)) {
            return array_values(array_filter(array_map('strval', $historyItems)));
        }

        $payload = $this->catatanPayload();

        if ($payload !== null) {
            return array_values(array_filter(array_map('strval', $payload['perintah_labels'] ?? [])));
        }

        $perintah = trim((string) ($this->perintah?->nama_perintah ?? ''));

        return $perintah === '' ? [] : [$perintah];
    }

    public function perintahLabelText(): string
    {
        return implode(', ', $this->perintahDisposisiItems());
    }

    public function catatanDisposisiText(): string
    {
        $payload = $this->catatanPayload();

        if ($payload !== null) {
            return trim((string) ($payload['catatan'] ?? ''));
        }

        $rawCatatan = trim((string) ($this->catatan ?? ''));

        // Prevent leaking raw JSON meta strings if JSON decode fails completely
        if (str_contains($rawCatatan, self::CATATAN_META_KEY)) {
            return '';
        }

        return $rawCatatan;
    }

    /**
     * Alias transisi untuk kompatibilitas route/view lama.
     */
    public function getIdDisposisiSuratDetailAttribute(): int
    {
        return (int) $this->id_disposisi_suratmasuk_detail;
    }
}