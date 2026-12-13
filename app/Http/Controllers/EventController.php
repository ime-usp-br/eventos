<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Requests\IndexEventRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
use App\Services\Privacy\PrivacyQuarantineManager;
use App\Services\PrivacyRetentionService;
use App\Services\PublicAgendaQueryService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use RuntimeException;
use Auth;
use Throwable;

class EventController extends Controller
{
    public const EVENTS_PER_PAGE = 15;

    public const EVENTS_MAX_ROWS = 500;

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

        $query = Event::with(["tipo", "local", "modalidade", "idioma", "criador", "anexos"])
            ->withCount("inscritos");

        if(isset($validated["filtro"])){
            if($validated["filtro"] == "passados"){
                $query->where(function($group){
                    $group->whereNotNull("dataFinal")->where("dataFinal","<", date("Y-m-d"))
                        ->orWhere(function($query){
                            $query->whereNull("dataFinal")->where("dataInicial", "<", date("Y-m-d"));
                        });
                });
            }elseif($validated["filtro"] == "futuros"){
                $query->where(function($group){
                    $group->whereNotNull("dataFinal")->where("dataFinal",">=", date("Y-m-d"))
                        ->orWhere(function($query){
                            $query->whereNull("dataFinal")->where("dataInicial", ">=", date("Y-m-d"));
                        });
                });
            }elseif($validated["filtro"] == "nao_aprovados"){
                $query->where("aprovado", false);
            }
        }

        if(!Auth::user()->hasRole(["Administrador", "Moderador"])){
            $query->where("cadastradorID", Auth::user()->id);
        }

        $eventos = $query->orderBy("id")->limit(self::EVENTS_MAX_ROWS)->get();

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
        })->reverse()->values();

        $page = (int) Paginator::resolveCurrentPage();

        $eventos = new LengthAwarePaginator(
            $eventos->forPage($page, self::EVENTS_PER_PAGE)->values(),
            $eventos->count(),
            self::EVENTS_PER_PAGE,
            $page,
            [
                "path" => Paginator::resolveCurrentPath(),
                "query" => collect($request->query())->except("page")->all(),
            ]
        );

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

        $idempotencyToken = $validated['idempotency_token'] ?? null;
        unset($validated['idempotency_token']);

        $capacidadeMaxima = $validated['capacidadeMaxima'] ?? null;
        unset($validated['capacidadeMaxima']);

        unset($validated['cadastradorID']);
        $validated['cadastradorID'] = Auth::id();

        $validated['inscricaoPeloSistema'] = isset($validated['inscricaoPeloSistema']) ? 1 : 0;

        if (! $validated['inscricaoPeloSistema']) {
            $validated['dataInicioInscricoes'] = null;
            $validated['dataFimInscricoes'] = null;
        }

        $anexos = $validated["anexosNovos"] ?? [];
        unset($validated["anexosNovos"]);

        $validated["localID"] = Location::firstOrCreate(["nome"=>$validated["local"]])->id;
        unset($validated["local"]);

        $validated["tipoID"] = Kind::firstOrCreate(["nome"=>$validated["tipo"]])->id;
        unset($validated["tipo"]);

        $idempotencyKey = null;

        if (is_string($idempotencyToken) && $idempotencyToken !== '') {
            $idempotencyKey = 'events:store:idempotency:'
                .(Auth::id() ?? 'guest')
                .':'.hash('sha256', $idempotencyToken);

            if (! Cache::add($idempotencyKey, true, now()->addHours(6))) {
                return redirect('/events');
            }
        }

        try {
            $evento = DB::transaction(function () use ($validated, $capacidadeMaxima) {
                $evento = Event::firstOrCreate($validated);

                $evento->capacidadeMaxima = $capacidadeMaxima === null || $capacidadeMaxima === ''
                    ? null
                    : (int) $capacidadeMaxima;

                if ($evento->isDirty('capacidadeMaxima')) {
                    $evento->save();
                }

                return $evento;
            });

            foreach($anexos as $anexo){
                $nome = $anexo["arquivo"]->getClientOriginalName();

                if ($evento->anexos()->where("nome", $nome)->exists()) {
                    continue;
                }

                $attachment  = new Attachment;

                $attachment->nome = $nome;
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
        } catch (Throwable $exception) {
            if ($idempotencyKey !== null) {
                Cache::forget($idempotencyKey);
            }

            throw $exception;
        }

        $this->flushPublicAgenda();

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

        $capacidadeMaxima = $validated['capacidadeMaxima'] ?? null;
        unset($validated['capacidadeMaxima']);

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

        $event->capacidadeMaxima = $capacidadeMaxima === null || $capacidadeMaxima === ''
            ? null
            : (int) $capacidadeMaxima;

        if ($event->isDirty('capacidadeMaxima')) {
            $event->save();
        }

        $this->flushPublicAgenda();

        return redirect("/events");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function destroy(
        Event $event,
        PrivacyRetentionService $retention,
        PrivacyQuarantineManager $quarantine
    ) {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $event->criador->id != Auth::user()->id){
                abort(403, "Você não tem permissão para remover este evento.");
            }
        }else{
            return redirect("/login");
        }

        $operator = (string) (Auth::id() ?? 'system');
        $reference = 'event-'.$event->getKey();
        $context = $retention->eventDeletionContext($event);

        $quarantine->begin($reference, [
            'event_id' => (int) $event->getKey(),
            'operator' => $operator,
            'registrations' => $context['registrations']->count(),
            'attachments' => $context['attachments']->count(),
        ]);

        $quarantine->stageFiles($reference, $context['paths']);
        $quarantine->stageLogFiles($reference, $context['log_files']);

        try {
            DB::transaction(function () use ($event, $retention, $quarantine, $reference, $operator, &$context): void {
                $locked = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();
                $stabilized = false;

                for ($attempt = 0; $attempt < 10; $attempt++) {
                    $pending = $retention->eventDeletionContext($locked);

                    $quarantine->stageFiles($reference, $pending['paths']);
                    $quarantine->stageLogFiles($reference, $pending['log_files']);
                    $context = $retention->mergeEventDeletionContext($context, $pending);

                    $retention->anonymizeEventRegistrations($locked, $operator);

                    $lateArrivals = $retention->eventDeletionContext($locked);
                    $quarantine->stageFiles($reference, $lateArrivals['paths']);
                    $quarantine->stageLogFiles($reference, $lateArrivals['log_files']);
                    $context = $retention->mergeEventDeletionContext($context, $lateArrivals);

                    $retention->deleteEventAttachmentRecords($locked);

                    if (! $retention->eventHasPersonalData($locked)) {
                        $stabilized = true;

                        break;
                    }
                }

                if (! $stabilized) {
                    throw new RuntimeException('Não foi possível estabilizar a anonimização das inscrições do evento.');
                }

                $locked->delete();
            });
        } catch (Throwable $exception) {
            $this->rollbackEventDeletionQuarantine($quarantine, $reference, $exception);

            throw $exception;
        }

        try {
            $effects = $retention->finalizeEventDeletion($context, $operator);
            $quarantine->reconcile($reference, $effects);
        } catch (Throwable $exception) {
            Log::warning('Falha ao conciliar efeitos externos da exclusão de evento.', [
                'event_id' => $context['event_id'],
                'error' => $exception->getMessage(),
            ]);
        }

        $this->flushPublicAgenda();

        return redirect("/events");
    }

    /**
     * Restaura os arquivos estagiados quando a transação de banco é revertida.
     */
    private function rollbackEventDeletionQuarantine(
        PrivacyQuarantineManager $quarantine,
        string $reference,
        Throwable $exception
    ): void {
        try {
            if ($quarantine->manifest($reference) !== null) {
                $quarantine->rollback($reference, ['error' => $exception->getMessage()]);
            }
        } catch (Throwable $rollbackError) {
            Log::error('Falha adicional ao reverter a quarentena da exclusão de evento.', [
                'reference' => $reference,
                'error' => $rollbackError->getMessage(),
            ]);
        }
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
            Mail::to($event->criador->email)->queue(new NotifyUserAboutEvent($event));
        }

        $this->flushPublicAgenda();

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

        $this->flushPublicAgenda();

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

    /**
     * Invalida o cache curto da agenda pública após mutações de eventos.
     */
    private function flushPublicAgenda(): void
    {
        app(PublicAgendaQueryService::class)->flush();
    }
}
