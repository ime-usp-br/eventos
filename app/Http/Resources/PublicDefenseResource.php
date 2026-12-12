<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lista de permissão do contrato público de defesas.
 *
 * Preserva os campos consumidos pelo shortcode WordPress versionado — incluindo
 * `aluno.sexo` — sem expor identificadores internos, pivôs ou timestamps.
 */
class PublicDefenseResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'nivel' => $this->nivel,
            'programa' => $this->programa,
            'data' => $this->data,
            'horario' => $this->horario,
            'link' => $this->link,
            'sigla' => $this->sigla,
            'aluno' => [
                'nome' => $this->aluno?->nome,
                'sexo' => $this->aluno?->sexo,
                'orientadores' => $this->aluno
                    ? $this->aluno->orientadores->map(function ($orientador) {
                        return [
                            'nome' => $orientador->nome,
                            'tipo' => $orientador->tipo,
                            'sexo' => $orientador->sexo,
                        ];
                    })->values()->all()
                    : [],
            ],
            'trabalho' => $this->trabalho ? [
                'titulo' => $this->trabalho->titulo,
                'resumo' => $this->trabalho->resumo,
                'palavrasChave' => $this->trabalho->palavrasChave,
                'title' => $this->trabalho->title,
                'abstract' => $this->trabalho->abstract,
                'keyWords' => $this->trabalho->keyWords,
            ] : null,
            'banca' => $this->banca ? [
                'membros' => $this->banca->membros->map(function ($membro) {
                    return [
                        'vinculo' => $membro->vinculo,
                        'nome' => $membro->nome,
                        'sexo' => $membro->sexo,
                        'staptp' => (int) $membro->staptp,
                        'instituicao' => $membro->instituicao ? [
                            'nome' => $membro->instituicao->nome,
                            'sigla' => $membro->instituicao->sigla,
                        ] : null,
                    ];
                })->values()->all(),
            ] : null,
            'local' => $this->local ? ['nome' => $this->local->nome] : null,
        ];
    }
}
