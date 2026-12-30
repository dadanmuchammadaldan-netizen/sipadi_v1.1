<?php

namespace App\Models\SuratTugas;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratTugas;

use Illuminate\Database\Eloquent\Model;

class SuratTugasPersonil extends Model
{
    protected $table = 'tb_surat_tugas_personil';

    protected $fillable = [
        'surat_tugas_id',
        'assignment_id',
        'karyawan_id',
        'urutan',
    ];

    public function assignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

    public function suratTugas()
    {
        return $this->belongsTo(SuratTugas::class, 'surat_tugas_id', 'id_surat_tugas');
    }
}
