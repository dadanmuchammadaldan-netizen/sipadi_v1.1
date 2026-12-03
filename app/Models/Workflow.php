<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    public const STATUS_AKTIF = 'Aktif';

    public const STATUS_NONAKTIF = 'Nonaktif';

    protected $table = 'tb_workflow';

    protected $primaryKey = 'id_workflow';

    protected $fillable = [
        'kode_workflow',
        'nama_workflow',
        'deskripsi',
        'urutan',
        'icon',
        'color',
        'status_workflow',
        'is_system',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_system' => 'boolean',
    ];

    public function assignmentSnapshots()
    {
        return $this->hasMany(WorkflowAssignmentSnapshot::class, 'workflow_code', 'kode_workflow');
    }
}
