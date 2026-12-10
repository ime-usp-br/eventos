<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventModerationLog extends Model
{
    use HasFactory;

    public const ACAO_APROVADO = 'aprovado';

    public const ACAO_INVALIDADO = 'invalidado';

    protected $fillable = [
        'eventoID',
        'evento_titulo',
        'acao',
        'estado_anterior',
        'estado_novo',
        'autor_id',
        'autor_nome',
        'justificativa',
        'payload',
        'ocorrido_em',
    ];

    protected $casts = [
        'payload' => 'array',
        'ocorrido_em' => 'datetime',
    ];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'eventoID');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }
}
