<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpersonationLog extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    public const STATUS_EXPIRED = 'expired';

    public const ENDED_REASON_UNDO = 'undo';

    public const ENDED_REASON_LOGOUT = 'logout';

    public const ENDED_REASON_EXPIRED = 'expired';

    protected $fillable = [
        'impersonator_id',
        'impersonated_id',
        'impersonator_codpes',
        'impersonated_codpes',
        'justification',
        'scope',
        'status',
        'started_at',
        'expires_at',
        'ended_at',
        'ended_reason',
        'notified_at',
    ];

    protected $casts = [
        'scope' => 'array',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'ended_at' => 'datetime',
        'notified_at' => 'datetime',
    ];

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    public function impersonated(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonated_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function scopeDescription(): string
    {
        $scope = $this->scope ?? [];

        if (isset($scope['declared'])) {
            return (string) $scope['declared'];
        }

        return implode('; ', array_map(static fn ($item): string => (string) $item, $scope));
    }
}
