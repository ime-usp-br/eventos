<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lista de permissão do contrato público de eventos.
 *
 * A serialização é desacoplada do modelo de persistência: somente os campos
 * aqui declarados compõem o payload congelado consumido externamente.
 */
class PublicEventResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'titulo' => $this->titulo,
            'dataInicial' => $this->dataInicial,
            'dataFinal' => $this->dataFinal,
            'horarioInicial' => $this->horarioInicial,
            'horarioFinal' => $this->horarioFinal,
            'exigeInscricao' => (int) $this->exigeInscricao,
            'gratuito' => (int) $this->gratuito,
            'emiteCertificado' => (int) $this->emiteCertificado,
            'nomeOrganizador' => $this->nomeOrganizador,
            'descricao' => $this->descricao,
            'inscricaoPeloSistema' => (int) $this->inscricaoPeloSistema,
            'dataInicioInscricoes' => $this->dataInicioInscricoes,
            'dataFimInscricoes' => $this->dataFimInscricoes,
            'linkInscricao' => $this->linkInscricao,
            'local' => $this->local ? ['nome' => $this->local->nome] : null,
            'idioma' => $this->idioma ? ['nome' => $this->idioma->nome] : null,
            'modalidade' => $this->modalidade ? ['nome' => $this->modalidade->nome] : null,
            'tipo' => $this->tipo ? ['nome' => $this->tipo->nome] : null,
            'anexos' => $this->anexos->map(function ($anexo) {
                return [
                    'nome' => $anexo->nome,
                    'link' => $anexo->link,
                ];
            })->values()->all(),
        ];
    }
}
