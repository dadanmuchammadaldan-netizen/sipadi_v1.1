<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FileMemo extends Model
{
    protected $table = 'tb_file_memo';

    protected $fillable = [
        'memo_id',
        'jenis_file',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
        'created_by',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }
}
