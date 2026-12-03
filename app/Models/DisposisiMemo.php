<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisposisiMemo extends Model
{
    public const SOURCE_MASUK = 'masuk';

    public const SOURCE_TEMBUSAN = 'tembusan';

    protected $table = 'tb_disposisi_memo';

    protected $primaryKey = 'id_disposisi_memo';

    protected $fillable = [
        'memo_id',
        'dibuat_oleh',
        'source',
        'nama_snapshot',
        'jabatan_snapshot',
        'dibuat_oleh_jabatan_id',
        'assignment_snapshot',
        'tanggal_mulai',
        'urgensi_disposisi_id',
        'status',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'dibuat_oleh_jabatan_id' => 'integer',
        'urgensi_disposisi_id' => 'integer',
        'assignment_snapshot' => 'array',
    ];

    /**
     * DisposisiMemo milik 1 Memo
     */
    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }

    /**
     * Pembuat disposisi (karyawan)
     */
    public function pembuat()
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh', 'id_karyawan');
    }

    public function urgensiDisposisi()
    {
        return $this->belongsTo(UrgensiDisposisi::class, 'urgensi_disposisi_id', 'id_urgensi_disposisi');
    }

    /**
     * Detail riwayat disposisi
     */
    public function detail()
    {
        return $this->hasMany(DisposisiDetail::class, 'disposisi_memo_id', 'id_disposisi_memo');
    }

    public function tembusanDisposisiMemo()
    {
        return $this->hasMany(TembusanDisposisiMemo::class, 'disposisi_memo_id', 'id_disposisi_memo');
    }
}
