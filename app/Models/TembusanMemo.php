<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TembusanMemo extends Model
{
    protected $table = 'tb_tembusan_memo';

    protected $primaryKey = 'id_tembusan_memo';

    protected $fillable = [
        'id_memo',
        'id_karyawan',
        'assignment_id',
        'dilihat_tembusan_at',
    ];

    protected $casts = [
        'dilihat_tembusan_at' => 'datetime',
        'assignment_id' => 'integer',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'id_memo', 'id_memo');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }
}
