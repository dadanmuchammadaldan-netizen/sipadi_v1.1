<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRecipient extends Model
{
    public const GROUP_KEPADA = 'kepada';

    public const GROUP_TEMBUSAN = 'tembusan';

    public const TYPE_ASSIGNMENT = 'assignment';

    public const TYPE_MANUAL = 'manual';

    public const TARGET_INTERNAL = 'internal';

    public const TARGET_EXTERNAL = 'external';

    public const TARGET_INFORMATIONAL = 'informational';

    public const ROLE_SURAT_MASUK_RECIPIENT = 'surat_masuk_recipient';

    public const ROLE_SURAT_MASUK_CC = 'surat_masuk_cc';

    public const ROLE_DOCUMENT_RECIPIENT = 'document_recipient';

    public const ROLE_DOCUMENT_CC = 'document_cc';

    public const ROLE_DISPOSITION_RECIPIENT = 'disposition_recipient';

    public const ROLE_DISPOSITION_CC = 'disposition_cc';

    public const COPY_BEHAVIOR_ARCHIVE_COPY = 'archive_copy';

    public const COPY_BEHAVIOR_TERMINAL_INFORMATION = 'terminal_information';

    protected $table = 'tb_document_recipients';

    protected $fillable = [
        'document_type',
        'document_id',
        'recipient_group',
        'recipient_role',
        'recipient_type',
        'sequence',
        'assignment_id',
        'assignment_snapshot_id',
        'assignment_snapshot',
        'manual_label',
        'display_label',
        'distribution_target',
        'can_generate_inbox',
        'can_dispose',
        'copy_behavior',
        'source_table',
        'source_id',
    ];

    protected $casts = [
        'document_id' => 'integer',
        'sequence' => 'integer',
        'assignment_id' => 'integer',
        'assignment_snapshot_id' => 'integer',
        'assignment_snapshot' => 'array',
        'can_generate_inbox' => 'boolean',
        'can_dispose' => 'boolean',
        'source_id' => 'integer',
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
