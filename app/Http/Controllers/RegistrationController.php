<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Mail\NotifyAboutRegistration;
use App\Models\Registration;
use App\Models\Event;
use App\Services\PrivacyRetentionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Session;
use Auth;

class RegistrationController extends Controller
{
    /**
     * Forma canônica que a anonimização de retenção e a deduplicação da
     * migração gravam para uma inscrição. A inscrição é considerada
     * anonimizada apenas quando o endereço corresponde exatamente ao formato
     * derivado do próprio id, o que não pode ser forjado por um participante
     * (novos endereços no domínio sintético são rejeitados na entrada).
     */
    private const ANONYMIZED_SELF_EXPRESSION =
        "email = CONCAT('anonimizado+', id, '@anonimizado.local')";

    public const REGISTRATIONS_PER_PAGE = 20;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Event $event)
    {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $event->criador->id != Auth::user()->id){
                abort(403);
            }
        }else{
            return redirect("/login");
        }

        $inscritos = $event->inscritos()
            ->orderByDesc("created_at")
            ->orderByDesc("id")
            ->paginate(self::REGISTRATIONS_PER_PAGE);

        return view("registration.index", ["evento"=>$event,"inscritos"=>$inscritos]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($slug)
    {
        $publicoParaInscricao = Event::where("slug", $slug)
                        ->where("inscricaoPeloSistema",1);

        $evento = (clone $publicoParaInscricao)
                        ->where("dataInicioInscricoes","<=",now())
                        ->where("dataFimInscricoes",">=", now())->first();
        
        if(!$evento){
            $this->abortInscricaoIndisponivel($publicoParaInscricao);
        }

        $html = view("registration.create", compact("evento"))->render();

        Session::forget("_old_input");

        return response($html);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreRegistrationRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreRegistrationRequest $request, $slug)
    {
        $publicoParaInscricao = Event::where("slug", $slug)
                        ->where("inscricaoPeloSistema",1);

        $evento = (clone $publicoParaInscricao)
                        ->where("dataInicioInscricoes","<=",now())
                        ->where("dataFimInscricoes",">=", now())->first();

        if(!$evento){
            $this->abortInscricaoIndisponivel($publicoParaInscricao);
        }

        $validated = $request->validated();
        $validated["email"] = mb_strtolower(trim((string) $validated["email"]));
        $emailNormalizado = $validated["email"];

        if (str_ends_with($emailNormalizado, "@anonimizado.local")) {
            throw ValidationException::withMessages([
                "email" => "Informe um endereço de e-mail válido.",
            ]);
        }

        $validated["eventoID"] = $evento->id;
        $validated["consent_version"] = Registration::privacyNoticeVersion();
        $validated["consent_at"] = now();
        unset($validated["privacy_consent"]);

        $registration = null;

        try {
            $registration = DB::transaction(function () use ($evento, $validated, $emailNormalizado) {
                $eventId = (int) $evento->getKey();

                $lockedEvent = Event::whereKey($eventId)->lockForUpdate()->firstOrFail();

                $existing = $this->activeRegistrationFor($eventId, $emailNormalizado);

                if ($existing) {
                    return null;
                }

                if ($lockedEvent->capacidadeMaxima !== null
                    && $this->activeRegistrationCount($eventId) >= (int) $lockedEvent->capacidadeMaxima) {
                    throw ValidationException::withMessages([
                        "email" => "As vagas para este evento estão esgotadas.",
                    ]);
                }

                $registration = $this->anonymizedRegistrationFor($eventId, $emailNormalizado) ?? new Registration;
                $registration->fill($validated);
                $registration->email_normalizado = $emailNormalizado;
                $registration->save();

                return $registration;
            });
        } catch (QueryException $exception) {
            if (! $this->isDuplicateRegistration($exception)) {
                throw $exception;
            }
        }

        if ($registration !== null) {
            Mail::to($validated["email"])->queue(new NotifyAboutRegistration($evento));
        }

        Session::flash(
            "alert-success",
            $registration !== null
                ? "Inscrição realizada com sucesso"
                : "Sua inscrição já está registrada para este evento"
        );

        return redirect("/");
    }

    /**
     * Identifica violação do índice único de inscrição por evento e e-mail.
     */
    private function isDuplicateRegistration(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062
            || str_contains((string) $exception->getMessage(), "Duplicate entry");
    }

    /**
     * Recupera a inscrição ativa (não anonimizada) do evento para o e-mail
     * normalizado, base da resposta idempotente a reenvios.
     */
    private function activeRegistrationFor(int $eventId, string $emailNormalizado): ?Registration
    {
        return Registration::where("eventoID", $eventId)
            ->where("email_normalizado", $emailNormalizado)
            ->whereRaw("NOT (".self::ANONYMIZED_SELF_EXPRESSION.")")
            ->first();
    }

    /**
     * Conta apenas inscrições ativas, discriminando a anonimização pela forma
     * canônica derivada do próprio id — e não por um padrão de correio
     * eletrônico que um participante poderia forjar para escapar da capacidade.
     */
    private function activeRegistrationCount(int $eventId): int
    {
        return Registration::where("eventoID", $eventId)
            ->whereRaw("NOT (".self::ANONYMIZED_SELF_EXPRESSION.")")
            ->count();
    }

    /**
     * Localiza uma inscrição anonimizada que ainda ocupe o slot único do e-mail
     * normalizado. Reaproveitá-la permite que a mesma pessoa volte a se inscrever
     * sem colidir com o índice único nem manter dados anonimizados contando como
     * inscrição ativa.
     */
    private function anonymizedRegistrationFor(int $eventId, string $emailNormalizado): ?Registration
    {
        return Registration::where("eventoID", $eventId)
            ->where("email_normalizado", $emailNormalizado)
            ->whereRaw(self::ANONYMIZED_SELF_EXPRESSION)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Registration  $registration
     * @return \Illuminate\Http\Response
     */
    public function show(Registration $registration)
    {
        if(Auth::check()){
            if(!Auth::user()->hasRole(["Administrador", "Moderador"]) and $registration->evento->criador->id != Auth::user()->id){
                abort(403);
            }
        }else{
            return redirect("/login");
        }

        return view("registration.show", ["inscrito"=>$registration]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Registration  $registration
     * @return \Illuminate\Http\Response
     */
    public function edit(Registration $registration)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateRegistrationRequest  $request
     * @param  \App\Models\Registration  $registration
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateRegistrationRequest $request, Registration $registration)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Registration  $registration
     * @return \Illuminate\Http\Response
     */
    public function destroy(Registration $registration, PrivacyRetentionService $retention)
    {
        if (! Auth::check()) {
            return redirect("/login");
        }

        $eventOwner = optional($registration->evento)->criador;

        if (! Auth::user()->hasRole(["Administrador", "Moderador"]) and optional($eventOwner)->id != Auth::user()->id) {
            abort(403);
        }

        $retention->deleteRegistration($registration, false, "user:" . Auth::id());

        Session::flash("alert-success", "Inscrição removida");

        return redirect("/");
    }

    /**
     * Aborta a inscrição com mensagem de negócio adequada ao motivo da indisponibilidade.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $publicoParaInscricao
     * @return void
     */
    private function abortInscricaoIndisponivel($publicoParaInscricao)
    {
        if ($publicoParaInscricao->exists()) {
            abort(403, "As inscrições para este evento estão fora do prazo.");
        }

        abort(403, "Slug de inscrição inválido. Verifique o endereço acessado.");
    }
}
