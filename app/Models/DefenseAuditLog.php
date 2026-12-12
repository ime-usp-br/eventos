<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefenseAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'defesaID',
        'aluno_id',
        'acao',
        'autor_id',
        'autor_nome',
        'aluno_nome',
        'payload',
        'ocorrido_em',
    ];

    protected $casts = [
        'payload' => 'array',
        'ocorrido_em' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function defesa(): BelongsTo
    {
        return $this->belongsTo(Defense::class, 'defesaID');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'aluno_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }
}
