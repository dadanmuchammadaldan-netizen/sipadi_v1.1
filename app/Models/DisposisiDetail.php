<?php

namespace App\Models;

use App\Models\PerintahDisposisi\PerintahDisposisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DisposisiDetail extends Model
{
    private const CATATAN_META_KEY = 'sipadi_disposisi_memo';

    protected $table = 'tb_disposisi_detail';

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'disposisi_memo_id',
        'dari_id',
        'dari_jabatan_id',
        'dari_nama_snapshot',
        'dari_jabatan_snapshot',
        'dari_assignment_snapshot',
        'kepada_id',
        'kepada_jabatan_id',
        'kepada_nama_snapshot',
        'kepada_jabatan_snapshot',
        'kepada_assignment_snapshot',
        'dilihat_penerima_at',
        'perintah_id',
        'catatan',
        'tanggal',
        'status',
        'tanggapan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'dari_jabatan_id' => 'integer',
        'kepada_jabatan_id' => 'integer',
        'dilihat_penerima_at' => 'datetime',
        'dari_assignment_snapshot' => 'array',
        'kepada_assignment_snapshot' => 'array',
    ];

    /**
     * Detail milik header disposisi memo
     */
    public function disposisiMemo()
    {
        return $this->belongsTo(DisposisiMemo::class, 'disposisi_memo_id', 'id_disposisi_memo');
    }

    /**
     * Dari siapa (karyawan)
     */
    public function dari()
    {
        return $this->belongsTo(Karyawan::class, 'dari_id', 'id_karyawan');
    }

    /**
     * Kepada siapa (karyawan)
     */
    public function kepada()
    {
        return $this->belongsTo(Karyawan::class, 'kepada_id', 'id_karyawan');
    }

    /**
     * Perintah disposisi (master)
     */
    public function perintah()
    {
        return $this->belongsTo(PerintahDisposisi::class, 'perintah_id', 'id_disposisi');
    }

    public static function buildCatatanPayload(array $perintahIds, array $perintahLabels, ?string $catatan): string
    {
        return (string) json_encode([
            self::CATATAN_META_KEY => true,
            'perintah_ids' => array_values(array_unique(array_map('intval', $perintahIds))),
            'perintah_labels' => array_values(array_unique(array_filter(array_map(function ($label) {
                return trim(substr((string) $label, 0, 150));
            }, $perintahLabels)))),
            'catatan' => trim((string) $catatan),
        ], JSON_UNESCAPED_UNICODE);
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

        if ($perintah === '') {
            return [];
        }

        return array_values(array_filter(preg_split('/\s*;\s*|\r\n|\r|\n/', $perintah)));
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

    public static function applyPerRowPerintahHistory(Collection $details): Collection
    {
        $details
            ->groupBy(fn (DisposisiDetail $detail): int => (int) ($detail->disposisi_memo_id ?? 0))
            ->each(function (Collection $groupedDetails): void {
                $directDetails = $groupedDetails
                    ->filter(fn (DisposisiDetail $detail): bool => ! (bool) $detail->getAttribute('is_tembusan_history'))
                    ->sortBy(fn (DisposisiDetail $detail): array => [
                        $detail->created_at?->getTimestamp() ?? PHP_INT_MAX,
                        (int) $detail->id_detail,
                    ])
                    ->values();

                if ($directDetails->count() <= 1) {
                    return;
                }

                $payloads = $directDetails
                    ->map(fn (DisposisiDetail $detail): ?array => $detail->catatanPayload())
                    ->filter();

                if ($payloads->count() !== $directDetails->count()) {
                    return;
                }

                $firstPayload = $payloads->first();
                $firstIds = array_values(array_map('intval', $firstPayload['perintah_ids'] ?? []));
                $firstLabels = array_values(array_filter(array_map('strval', $firstPayload['perintah_labels'] ?? [])));

                if (
                    count($firstIds) !== $directDetails->count()
                    || count($firstLabels) !== count($firstIds)
                ) {
                    return;
                }

                $payloadsAreSame = $payloads->every(function (array $payload) use ($firstIds): bool {
                    $payloadIds = array_values(array_map('intval', $payload['perintah_ids'] ?? []));

                    return $payloadIds === $firstIds;
                });

                if (! $payloadsAreSame) {
                    return;
                }

                $directDetails->each(function (DisposisiDetail $detail, int $index) use ($firstLabels): void {
                    $detail->setAttribute('history_perintah_items', [$firstLabels[$index]]);
                });
            });

        return $details;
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

        // Handle escaped / double-escaped JSON strings in database (e.g. {\"sipadi_disposisi_memo\":...)
        while (is_string($raw) && str_contains($raw, '\"')) {
            $raw = stripslashes($raw);
            $payload = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($payload)) {
                return ($payload[self::CATATAN_META_KEY] ?? false) === true ? $payload : null;
            }
        }

        return null;
    }
}
