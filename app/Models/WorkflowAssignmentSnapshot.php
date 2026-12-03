<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowAssignmentSnapshot extends Model
{
    protected $table = 'tb_workflow_assignment_snapshots';

    protected $primaryKey = 'id';

    protected $fillable = [
        'source_type',
        'source_id',
        'workflow_code',
        'workflow_role',
        'assignment_id',
        'karyawan_id_snapshot',
        'karyawan_nama_snapshot',
        'jabatan_id_snapshot',
        'jabatan_nama_snapshot',
        'assignment_type_id_snapshot',
        'assignment_type_code_snapshot',
        'assignment_type_name_snapshot',
        'display_label',
        'direktorat_id_snapshot',
        'direktorat_nama_snapshot',
        'direktorat_slug_snapshot',
        'payload_json',
        'assignment_snapshot',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'assignment_snapshot' => 'array',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }
}
