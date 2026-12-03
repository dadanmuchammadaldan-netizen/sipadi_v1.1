<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoCatatan extends Model
{
    protected $table = 'tb_memo_catatan';

    protected $primaryKey = 'id_catatan';

    protected $fillable = [
        'memo_id',
        'karyawan_id',
        'catatan',
        'jenis',
        'visibility',
    ];

    public function isVisibleForPenerima(): bool
    {
        return (string) ($this->visibility ?? 'internal') === 'penerima';
    }

    public function isApprovalNote(): bool
    {
        return in_array((string) ($this->visibility ?? 'internal'), ['approval', 'internal'], true);
    }

    // ===============================
    // RELATIONSHIP
    // ===============================

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

}
