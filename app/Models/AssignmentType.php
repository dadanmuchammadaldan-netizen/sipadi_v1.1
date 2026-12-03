<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentType extends Model
{
    public const STATUS_AKTIF = 1;

    public const STATUS_NONAKTIF = 0;

    protected $table = 'tb_assignment_type';

    protected $primaryKey = 'id_assignment_type';

    protected $fillable = [
        'code',
        'display_name',
        'display_order',
        'is_prefix',
        'is_active',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'is_prefix' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(JabatanAssignment::class, 'assignment_type_id', 'id_assignment_type');
    }
}
