<?php

namespace App\Models;

use App\Models\Direktorat\Direktorat;
use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'tb_jabatan';

    protected $primaryKey = 'id_jabatan';

    public $timestamps = false;

    protected $fillable = [
        'nama_jabatan',
        'alias_jabatan',
        'status_id',
        'direktorat_id',
        'lvjabatan_id',
        'urutan',
    ];

    public function kodeJabatan()
    {
        return $this->hasMany(KodeJabatan::class, 'pemilik_kode', 'id_jabatan');
    }

    public function direktorat()
    {
        return $this->belongsTo(Direktorat::class, 'direktorat_id', 'id_direktorat');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }

    public function lvjabatan()
    {
        return $this->belongsTo(LvJabatan::class, 'lvjabatan_id', 'id_lvjabatan');
    }

    public function karyawan()
    {
        return $this->hasMany(Karyawan::class, 'jabatan_id', 'id_jabatan');
    }

    public function assignments()
    {
        return $this->hasMany(JabatanAssignment::class, 'jabatan_id', 'id_jabatan');
    }

    public function activeAssignments()
    {
        return $this->assignments()
            ->where('status', JabatanAssignment::STATUS_AKTIF);
    }
}
