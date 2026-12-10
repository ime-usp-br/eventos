<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Requests\IndexEventRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use \Illuminate\Support\Facades\URL;
use App\Mail\NotifyModeratorAboutEvent;
use App\Mail\NotifyUserAboutEvent;
use App\Models\Event;
use App\Models\EventModerationLog;
use App\Models\Attachment;
use App\Models\User;
use App\Models\Location;
use App\Models\Kind;
use App\Services\HtmlSanitizer;
use Carbon\Carbon;
use Auth;

class EventController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(IndexEventRequest $request)
    {
        if(!Auth::check()){
            return redirect("/login");
        }

        $validated = $request->validated();

        if(isset($validated["filtro"])){
            if($validated["filtro"] == "passados"){
                $eventos = Event::whereNotNull("dataFinal")->where("dataFinal","<", date("Y-m-d"))
                                    ->orWhere(function($query){
                                        $query->whereNull("dataFinal")->where("dataInicial", "<", date("Y-m-d"));
                                    })->get();
            }elseif($validated["filtro"] == "futuros"){
                $eventos = Event::whereNotNull("dataFinal")->where("dataFinal",">=", date("Y-m-d"))
                                    ->orWhere(function($query){
                                        $query->whereNull("dataFinal")->where("dataInicial", ">=", date("Y-m-d"));
                                    })->get();
            }elseif($validated["filtro"] == "nao_aprovados"){
                $eventos = Event::where("aprovado", false)->get();
            }
        }else{
            $eventos = Event::all();
        }

        if(!Auth::user()->hasRole(["Administrador", "Moderador"])){
            $eventos = $eventos->where("cadastradorID", Auth::user()->id);
        }

        $eventos = $eventos->sort(function($a,$b){
            $dataInitDeA = Carbon::createFromFormat("d/m/Y", $a->dataInicial)->format("Y-m-d");
            $dataInitDeB = Carbon::createFromFormat("d/m/Y", $b->dataInicial)->format("Y-m-d");
            $dataFimDeA = $a->dataFinal ? Carbon::createFromFormat("d/m/Y", $a->dataFinal)->format("Y-m-d") : null;
            $dataFimDeB = $b->dataFinal ? Carbon::createFromFormat("d/m/Y", $b->dataFinal)->format("Y-m-d") : null;
            
            if($a->dataFinal){
                $aVaiAcontecer = $dataFimDeA >= date("Y-m-d") ? 1 : 0;
            }else{
                $aVaiAcontecer = $dataInitDeA >= date("Y-m-d") ? 1 : 0;
            }

            if($b->dataFinal){
                $bVaiAcontecer = $dataFimDeB >= date("Y-m-d") ? 1 : 0;
            }else{
                $bVaiAcontecer = $dataInitDeB >= date("Y-m-d") ? 1 : 0;
            }

            if($aVaiAcontecer and !$bVaiAcontecer){
                return 1;
            }elseif(!$aVaiAcontecer and $bVaiAcontecer){
                return -1;
            }

            if($aVaiAcontecer and $bVaiAcontecer and !$a->aprovado and $b->aprovado){
                return 1;
            }elseif($aVaiAcontecer and $bVaiAcontecer and $a->aprovado and !$b->aprovado){
                return -1;
            }

            if($aVaiAcontecer and $bVaiAcontecer and $dataInitDeA < $dataInitDeB){
                return 1;
            }elseif($aVaiAcontecer and $bVaiAcontecer and $dataInitDeA > $dataInitDeB){
                return -1;
            }

            if(!$aVaiAcontecer and !$bVaiAcontecer and $dataInitDeA > $dataInitDeB){
                return 1;
            }elseif(!$aVaiAcontecer and !$bVaiAcontecer and $dataInitDeA < $dataInitDeB){
                return -1;
            }
        })->reverse();
        
        return view("events.index", compact(["eventos"]));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if(!Auth::check()){
            return redirect("/login");
        }

        $evento = new Event;

        return view("events.create", compact(["evento"]));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreEventRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreEventRequest $request)
    {
        if(!Auth::check()){
            return redirect("/login");
        }

        $validated = $request->validated();

        $validated['descricao'] = HtmlSanitizer::sanitize($validated['descricao'] ?? '');

        unset($validated['cadastradorID']);
        $validated['cadastradorID'] = Auth::id();

        $validated['inscricaoPeloSistema'] = isset($validated['inscricaoPeloSistema']) ? 1 : 0;

        $anexos = $validated["anexosNovos"] ?? [];
        unset($validated["anexosNovos"]);

        $validated["localID"] = Location::firstOrCreate(["nome"=>$validated["local"]])->id;
        unset($validated["local"]);

        $validated["tipoID"] = Kind::firstOrCreate(["nome"=>$validated["tipo"]])->id;
        unset($validated["tipo"]);

        $evento = Event::firstOrCreate($validated);

        foreach($anexos as $anexo){
            $attachment  = new Attachment;
            
            $attachment->nome = $anexo["arquivo"]->getClientOriginalName();
            $attachment->caminhoArquivo = Storage::disk('local')->putFile((string) $evento->id, $anexo["arquivo"]);

            $evento->anexos()->save($attachment);
        }

        if(Auth::user()->hasRole(["Administrador", "Moderador"])){
            DB::transaction(function () use ($evento) {
                $evento = Event::whereKey($evento->getKey())->lockForUpdate()->firstOrFail();

                $evento->aprovado = true;
                $evento->dataAprovacao = date("d/m/Y");
                $evento->moderadorID = Auth::id();
                $evento->save();

                $this->registrarTransicaoModeracao($evento, EventModerationLog::ACAO_APROVADO, "pendente", null);
            });
        }else{
            $moderadores = User::whereHas("roles", function($query){$query->where("name","Moderador");})->get();
    
            if($moderadores){
                foreach($moderadores as $moderador){
                    Mail::to($moderador->email)->send(new NotifyModeratorAboutEvent($moderador, $evento,
                        URL::temporarySignedRoute("events.show", now()->addDays(7), [
                            "event"=>$evento->id,
                            "usuario"=>$moderador->id,
                        ])));
                }
            }
        }


        return redirect("/events");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, Event $event)
    {
        if($request->has("signature")){
            if(! $request->hasValidSignature()){
                abort(403, "O link de acesso ao evento é inválido ou expirou.");
            }

            $usuarioVinculado = $request->input("usuario");

            if($usuarioVinculado !== null){
                if(! Auth::check()){
                    return redirect("/login");
                }

                if((int) Auth::id() !== (int) $usuarioVinculado){
                    abort(403, "Este link de acesso pertence a outro usuário.");
                }
            }

            $hasValidSignature = true;
        }elseif(Auth::check()){
            if(Auth::user()->hasRole(["Administrador", "Moderador"])){
                $hasValidSignature = false;
            }else{
                abort(403, "Você não tem permissão para acessar este evento.");
            }
        }else{
            return redirect("/login");
        }

        return view("events.show", ["evento"=>$event, "hasValidSignature"=>$hasValidSignature]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function edit(Event $event)
    {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $event->criador->id != Auth::user()->id){
                abort(403, "Você não tem permissão para editar este evento.");
            }
        }else{
            return redirect("/login");
        }

        return view("events.edit", ["evento"=>$event]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateEventRequest  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateEventRequest $request, Event $event)
    {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $event->criador->id != Auth::user()->id){
                abort(403, "Você não tem permissão para atualizar este evento.");
            }
        }else{
            return redirect("/login");
        }

        $validated = $request->validated();

        $validated['descricao'] = HtmlSanitizer::sanitize($validated['descricao'] ?? '');

        unset($validated['cadastradorID']);
        $validated['exigeInscricao'] = isset($validated['exigeInscricao']) ? 1 : 0;
        $validated['gratuito'] = isset($validated['gratuito']) ? 1 : 0;
        $validated['emiteCertificado'] = isset($validated['emiteCertificado']) ? 1 : 0;
        $validated['dataInicioInscricoes'] = isset($validated['inscricaoPeloSistema']) ? $validated['dataInicioInscricoes'] : null;
        $validated['dataFimInscricoes'] = isset($validated['inscricaoPeloSistema']) ? $validated['dataFimInscricoes'] : null;
        $validated['inscricaoPeloSistema'] = isset($validated['inscricaoPeloSistema']) ? 1 : 0;

        $validated["localID"] = Location::firstOrCreate(["nome"=>$validated["local"]])->id;
        unset($validated["local"]);

        $validated["tipoID"] = Kind::firstOrCreate(["nome"=>$validated["tipo"]])->id;
        unset($validated["tipo"]);

        foreach($event->anexos as $anexo){
            if(!in_array($anexo->id, $validated["anexosIDs"])){
                Storage::delete($anexo->caminhoArquivo);
                
                $anexo->delete();
            }
        }

        if(isset($validated["anexosNovos"])){
            foreach($validated["anexosNovos"] as $anexo){
                $attachment  = new Attachment;
                
                $attachment->nome = $anexo["arquivo"]->getClientOriginalName();
                $attachment->caminhoArquivo = Storage::disk('local')->putFile((string) $event->id, $anexo["arquivo"]);

                $event->anexos()->save($attachment);
            }
        }        

        $event->update($validated);

        return redirect("/events");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function destroy(Event $event)
    {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $event->criador->id != Auth::user()->id){
                abort(403, "Você não tem permissão para remover este evento.");
            }
        }else{
            return redirect("/login");
        }

        foreach($event->anexos as $anexo){
            Storage::delete($anexo->caminhoArquivo);
            
            $anexo->delete();
        }

        $event->delete();

        return redirect("/events");
    }

    public function aprovar(Request $request, Event $event)
    {
        $this->autorizarModeracao();

        $validated = $request->validate([
            "sendUserEmail" => "required|bool",
            "justificativa" => "sometimes|nullable|string|max:2000",
        ]);

        $event = DB::transaction(function () use ($event, $validated) {
            $event = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

            $estadoAnterior = $event->aprovado ? "aprovado" : "pendente";

            $event->aprovado = true;
            $event->dataAprovacao = date("d/m/Y");
            $event->moderadorID = Auth::id();

            $event->save();

            $this->registrarTransicaoModeracao(
                $event,
                EventModerationLog::ACAO_APROVADO,
                $estadoAnterior,
                $validated["justificativa"] ?? null
            );

            return $event;
        });

        if($validated["sendUserEmail"]){
            Mail::to($event->criador->email)->send(new NotifyUserAboutEvent($event));
        }

        return back();
    }

    public function desaprovar(Request $request, Event $event)
    {
        $this->autorizarModeracao();

        $validated = $request->validate([
            "justificativa" => "sometimes|nullable|string|max:2000",
        ]);

        DB::transaction(function () use ($event, $validated) {
            $event = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

            $estadoAnterior = $event->aprovado ? "aprovado" : "pendente";

            $event->aprovado = false;
            $event->dataAprovacao = null;
            $event->moderadorID = null;

            $event->save();

            $this->registrarTransicaoModeracao(
                $event,
                EventModerationLog::ACAO_INVALIDADO,
                $estadoAnterior,
                $validated["justificativa"] ?? null
            );
        });

        return back();
    }

    /**
     * Aprovação e invalidação são exclusivas de Moderador e Administrador.
     */
    private function autorizarModeracao(): void
    {
        if(!Auth::check() or !Auth::user()->hasRole(["Administrador", "Moderador"])){
            abort(403, "Você não tem permissão para moderar eventos.");
        }
    }

    /**
     * Registra a transição de moderação com payload histórico congelado.
     */
    private function registrarTransicaoModeracao(
        Event $event,
        string $acao,
        ?string $estadoAnterior,
        ?string $justificativa
    ): void {
        $autor = Auth::user();
        $ocorridoEm = now();
        $estadoNovo = $acao === EventModerationLog::ACAO_APROVADO ? "aprovado" : "invalidado";

        $event->moderationLogs()->create([
            "evento_titulo" => $event->titulo,
            "acao" => $acao,
            "estado_anterior" => $estadoAnterior,
            "estado_novo" => $estadoNovo,
            "autor_id" => $autor?->id,
            "autor_nome" => $autor?->name,
            "justificativa" => $justificativa,
            "payload" => [
                "estado_anterior" => $estadoAnterior,
                "estado_novo" => $estadoNovo,
                "titulo" => $event->titulo,
                "autor" => [
                    "id" => $autor?->id,
                    "nome" => $autor?->name,
                    "email" => $autor?->email,
                ],
                "ocorrido_em" => $ocorridoEm->toIso8601String(),
                "justificativa" => $justificativa,
            ],
            "ocorrido_em" => $ocorridoEm,
        ]);
    }
}
