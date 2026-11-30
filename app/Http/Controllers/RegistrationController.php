<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Mail\NotifyAboutRegistration;
use App\Models\Registration;
use App\Models\Event;
use App\Services\PrivacyRetentionService;
use Illuminate\Support\Facades\Mail;
use Session;
use Auth;

class RegistrationController extends Controller
{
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

        $inscritos = $event->inscritos;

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
        $validated["eventoID"] = $evento->id;
        $validated["consent_version"] = Registration::privacyNoticeVersion();
        $validated["consent_at"] = now();
        unset($validated["privacy_consent"]);

        Registration::create($validated);

        Mail::to($validated["email"])->queue(new NotifyAboutRegistration($evento));

        Session::flash("alert-success", "Inscrição realizada com sucesso");
        
        return redirect("/");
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
