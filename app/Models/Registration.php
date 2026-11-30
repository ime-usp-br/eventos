<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Event;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'eventoID',
        'fullName',
        'nickname',
        'email',
        'passport',
        'rg',
        'phone',
        'affiliation',
        'position',
        'department',
        'cep',
        'address',
        'city',
        'state',
        'country',
        'consent_version',
        'consent_at',
    ];

    protected $casts = [
        'consent_at' => 'datetime',
    ];

    /**
     * Versão vigente do aviso de privacidade da inscrição.
     *
     * A versão é lida do arquivo de tradução pt_BR para permanecer ligada ao
     * texto efetivamente exibido ao titular, mesmo antes da troca do locale
     * padrão da aplicação.
     */
    public static function privacyNoticeVersion(): string
    {
        return (string) trans('privacy.version', [], 'pt_BR');
    }

    public function evento()
    {
        return $this->belongsTo(Event::class, "eventoID");
    }
}
