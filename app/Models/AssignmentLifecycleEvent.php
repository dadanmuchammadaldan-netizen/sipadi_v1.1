<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentLifecycleEvent extends Model
{
    protected $table = 'tb_assignment_lifecycle_events';

    protected $fillable = [
        'event_type',
        'result',
        'assignment_id',
        'source_assignment_id',
        'target_assignment_id',
        'lifecycle_key',
        'payload',
        'occurred_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function sourceAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'source_assignment_id', 'id');
    }

    public function targetAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'target_assignment_id', 'id');
    }
}
