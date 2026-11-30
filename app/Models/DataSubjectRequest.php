<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataSubjectRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_type',
        'subject_type',
        'subject_id',
        'status',
        'received_at',
        'due_at',
        'extended_due_at',
        'completed_at',
        'operator',
        'scope',
        'notes',
        'evidence_path',
    ];

    protected $casts = [
        'scope' => 'array',
        'received_at' => 'datetime',
        'due_at' => 'datetime',
        'extended_due_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PrivacyAuditLog::class);
    }
}
