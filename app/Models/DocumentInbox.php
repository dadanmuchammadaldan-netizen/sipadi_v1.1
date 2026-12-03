<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentInbox extends Model
{
    public const TYPE_SURAT_MASUK = 'surat_masuk';

    public const TYPE_TEMBUSAN_SURAT_MASUK = 'tembusan_surat_masuk';

    public const TYPE_DISPOSISI_MASUK = 'disposisi_masuk';

    public const TYPE_TEMBUSAN_DISPOSISI = 'tembusan_disposisi';

    public const ROLE_SURAT_MASUK_RECIPIENT = 'surat_masuk_recipient';

    public const ROLE_SURAT_MASUK_CC = 'surat_masuk_cc';

    public const ROLE_DISPOSITION_RECIPIENT = 'disposition_recipient';

    public const ROLE_DISPOSITION_CC = 'disposition_cc';

    public const STATUS_UNREAD = 'unread';

    public const STATUS_READ = 'read';

    public const COPY_BEHAVIOR_ARCHIVE_COPY = 'archive_copy';

    public const COPY_BEHAVIOR_TERMINAL_INFORMATION = 'terminal_information';

    protected $table = 'tb_document_inbox';

    protected $fillable = [
        'inbox_type',
        'inbox_role',
        'origin_type',
        'origin_id',
        'origin_reference',
        'recipient_assignment_id',
        'recipient_assignment_snapshot_id',
        'recipient_assignment_snapshot',
        'document_recipient_id',
        'display_label',
        'is_actionable',
        'can_dispose',
        'copy_behavior',
        'status',
        'received_at',
        'read_at',
    ];

    protected $casts = [
        'origin_id' => 'integer',
        'recipient_assignment_id' => 'integer',
        'recipient_assignment_snapshot_id' => 'integer',
        'recipient_assignment_snapshot' => 'array',
        'document_recipient_id' => 'integer',
        'is_actionable' => 'boolean',
        'can_dispose' => 'boolean',
        'received_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function recipientAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'recipient_assignment_id', 'id');
    }

    public function recipientAssignmentSnapshot(): BelongsTo
    {
        return $this->belongsTo(WorkflowAssignmentSnapshot::class, 'recipient_assignment_snapshot_id', 'id');
    }

    public function documentRecipient(): BelongsTo
    {
        return $this->belongsTo(DocumentRecipient::class, 'document_recipient_id', 'id');
    }
}
