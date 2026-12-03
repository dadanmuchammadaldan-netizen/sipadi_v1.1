<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentActor extends Model
{
    public const ROLE_CREATOR = 'creator';

    public const ROLE_REVIEWER = 'reviewer';

    public const ROLE_APPROVER = 'approver';

    public const ROLE_FINALIZER = 'finalizer';

    public const ROLE_SIGNER = 'signer';

    public const ROLE_SURAT_MASUK_RECIPIENT = 'surat_masuk_recipient';

    public const ROLE_DISPOSITION_SENDER = 'disposition_sender';

    public const ROLE_DISPOSITION_RECIPIENT = 'disposition_recipient';

    protected $table = 'tb_document_actors';

    protected $fillable = [
        'document_type',
        'document_id',
        'actor_role',
        'actor_sequence',
        'assignment_id',
        'assignment_snapshot_id',
        'assignment_snapshot',
        'display_label',
        'acted_at',
    ];

    protected $casts = [
        'document_id' => 'integer',
        'actor_sequence' => 'integer',
        'assignment_id' => 'integer',
        'assignment_snapshot_id' => 'integer',
        'assignment_snapshot' => 'array',
        'acted_at' => 'datetime',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function assignmentSnapshot(): BelongsTo
    {
        return $this->belongsTo(WorkflowAssignmentSnapshot::class, 'assignment_snapshot_id', 'id');
    }
}
