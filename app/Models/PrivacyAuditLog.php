<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivacyAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'data_subject_request_id',
        'action',
        'entity',
        'subject_type',
        'subject_id',
        'operator',
        'result',
        'scope',
        'details',
        'evidence_path',
        'occurred_at',
    ];

    protected $casts = [
        'scope' => 'array',
        'details' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DataSubjectRequest::class, 'data_subject_request_id');
    }
}
