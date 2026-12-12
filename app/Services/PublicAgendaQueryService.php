<?php

namespace App\Services;

use App\Models\Defense;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Centraliza as leituras da agenda pública com carregamento antecipado,
 * limite superior explícito e cache curto invalidado em mutações.
 *
 * O estado de cache permanece local (arquivo/array), coerente com a topologia
 * declarada de servidor único; não há dependência de Redis ou armazenamento
 * externo.
 */
class PublicAgendaQueryService
{
    public const EVENTS_LIMIT = 100;

    public const DEFENSES_LIMIT = 20;

    private const EVENTS_CACHE_KEY = 'public_agenda.events';

    private const DEFENSES_CACHE_KEY = 'public_agenda.defenses';

    private const CACHE_TTL_SECONDS = 60;

    public function upcomingEvents(): Collection
    {
        return Cache::remember(self::EVENTS_CACHE_KEY, self::CACHE_TTL_SECONDS, function (): Collection {
            $today = now()->toDateString();

            return Event::with(['local', 'idioma', 'modalidade', 'tipo', 'anexos'])
                ->where('aprovado', true)
                ->where(function (Builder $query) use ($today): void {
                    $query->where(function (Builder $upcoming) use ($today): void {
                        $upcoming->whereNotNull('dataFinal')->where('dataFinal', '>=', $today);
                    })->orWhere(function (Builder $openEnded) use ($today): void {
                        $openEnded->whereNull('dataFinal')->where('dataInicial', '>=', $today);
                    });
                })
                ->orderBy('dataInicial')
                ->orderBy('horarioInicial')
                ->orderBy('id')
                ->limit(self::EVENTS_LIMIT)
                ->get();
        });
    }

    public function upcomingDefenses(): Collection
    {
        return Cache::remember(self::DEFENSES_CACHE_KEY, self::CACHE_TTL_SECONDS, function (): Collection {
            return Defense::with(['aluno.orientadores', 'trabalho', 'banca.membros.instituicao', 'local'])
                ->whereHas('local')
                ->whereNotNull(['data', 'horario'])
                ->where('data', '>=', now()->toDateString())
                ->orderBy('data')
                ->orderBy('horario')
                ->orderBy('id')
                ->limit(self::DEFENSES_LIMIT)
                ->get();
        });
    }

    /**
     * Consulta base da listagem administrativa de defesas, já com carregamento
     * antecipado das relações consumidas pela view.
     */
    public function defenseListing(): Builder
    {
        return Defense::with(['aluno.orientadores', 'trabalho', 'banca.membros.instituicao', 'local'])
            ->whereHas('trabalho');
    }

    /**
     * Invalida imediatamente as leituras públicas após qualquer mutação de
     * eventos ou defesas.
     */
    public function flush(): void
    {
        Cache::forget(self::EVENTS_CACHE_KEY);
        Cache::forget(self::DEFENSES_CACHE_KEY);
    }
}
