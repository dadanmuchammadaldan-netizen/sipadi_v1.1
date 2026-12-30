<?php

namespace App\Models\SuratKeluar;

use App\Models\DisposisiSurat;
use App\Models\Karyawan;

use App\Models\PerintahDisposisi\PerintahDisposisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposisiSuratDetail extends Model
{
    private const CATATAN_META_KEY = 'sipadi_disposisi_surat';

    protected $table = 'tb_disposisi_surat_detail';

    protected $primaryKey = 'id_disposisi_surat_detail';

    protected $fillable = [
        'disposisi_surat_id',
        'kepada_id',
        'perintah_id',
        'catatan',
        'tanggal',
        'status_detail',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function disposisiSurat(): BelongsTo
    {
        return $this->belongsTo(DisposisiSurat::class, 'disposisi_surat_id', 'id_disposisi_surat');
    }

    public function kepada(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'kepada_id', 'id_karyawan');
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
}
