<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DashboardAlert extends Model
{
    protected $table = 'tb_dashboard_alerts';

    protected $fillable = [
        'judul',
        'pesan',
        'tipe',
        'is_active',
        'start_at',
        'end_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'created_by', 'id_karyawan');
    }

    public function scopeActiveForDisplay(Builder $query, Carbon|string|null $moment = null): Builder
    {
        $moment = $moment instanceof Carbon ? $moment : Carbon::parse($moment ?? now());

        return $query
            ->where('is_active', true)
            ->where('start_at', '<=', $moment)
            ->where('end_at', '>=', $moment)
            ->orderByDesc('start_at')
            ->orderByDesc('id');
    }

    public function getDisplayStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        $now = now();

        if ($this->start_at instanceof Carbon && $now->lt($this->start_at)) {
            return 'Terjadwal';
        }

        if ($this->end_at instanceof Carbon && $now->gt($this->end_at)) {
            return 'Berakhir';
        }

        return 'Aktif';
    }

    public function getDisplayStatusBadgeClassAttribute(): string
    {
        return match ($this->display_status) {
            'Terjadwal' => 'info',
            'Aktif' => 'success',
            'Berakhir' => 'secondary',
            default => 'danger',
        };
    }
}
