<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicDefenseResource;
use App\Http\Resources\PublicEventResource;
use App\Models\Defense;
use App\Models\Event;

class ApiController extends Controller
{
    public function getAllEvents()
    {
        $eventos = Event::with(["local","idioma","modalidade","tipo","anexos"])->where("aprovado", true)->where(function($query){
            $query->whereNotNull("dataFinal")->where("dataFinal",">=", date("Y-m-d"))
                ->orWhere(function($query2){
                    $query2->whereNull("dataFinal")->where("dataInicial", ">=", date("Y-m-d"));
                });
        })
            ->orderBy("dataInicial")
            ->orderBy("horarioInicial")
            ->orderBy("id")
            ->get();

        return response()->json(PublicEventResource::collection($eventos), 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Divulgação pública de defesas (RGN-013 / CTN-013).
     *
     * O payload é congelado e não pode ser ampliado sem base legal. O aviso e a
     * base legal estão em docs/privacy/divulgacao-publica.md e o risco de
     * exposição dos campos mantidos (incluindo sexo) em RRS-003.
     */
    public function getAllDefenses()
    {
        $defesas = Defense::with(["aluno.orientadores", "trabalho", "banca.membros.instituicao", "local"])->whereHas("local")
            ->whereNotNull(["data","horario"])->where("data", ">=", date("Y-m-d"))
            ->orderBy("data")
            ->orderBy("horario")
            ->orderBy("id")
            ->get();

        return response()->json(PublicDefenseResource::collection($defesas), 200, [], JSON_PRETTY_PRINT);
    }
}
