<?php

namespace App\Http\Controllers;

use App\Services\PublicAgendaQueryService;
use Illuminate\Support\Facades\Storage;

class TVController extends Controller
{
    public function __construct(private PublicAgendaQueryService $agenda)
    {
    }

    public function defesas()
    {
        $defesas = $this->agenda->upcomingDefenses();

        return view("tv.defesas", compact("defesas"));
    }

    public function defesasEImagens()
    {
        $defesas = $this->agenda->upcomingDefenses();

        $imagens = [];

        foreach(Storage::disk("local")->files("public/tv/imagens") as $imagem){
            $imagem = explode("/", $imagem);
            array_push($imagens, end($imagem));
        }
        
        return view("tv.defesas-imagens", compact(["defesas", "imagens"]));
    }
}
