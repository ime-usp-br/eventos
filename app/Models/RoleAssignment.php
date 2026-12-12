<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAssignment extends Model
{
    use HasFactory;

    public const SOURCE_REPLICADO_DOCENTE = 'replicado_docente';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CONTESTED = 'contested';

    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'user_id',
        'role',
        'source',
        'status',
        'explanation',
        'criteria',
        'assigned_at',
        'contested_at',
        'contest_reason',
        'contested_by_id',
    ];

    protected $casts = [
        'criteria' => 'array',
        'assigned_at' => 'datetime',
        'contested_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contested_by_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
