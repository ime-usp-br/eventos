@extends('layouts.app')

@section('title', 'Eventos')

@section('content')
@parent
<div id="layout_conteudo">
    <div class="justify-content-center">
        <div class="col-12">
            <h1 class='text-center mb-5'>Eventos</h1>


            <div class="d-flex justify-content-end">
                <div class="px-1 py-2">
                    <form action="{{ route('events.index') }}" method="GET" style="display: inline-block;">
                        <input type="hidden" name="filtro" value="passados">

                        <button class="btn btn-outline-primary" type="submit">Eventos Passados</button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <form action="{{ route('events.index') }}" method="GET" style="display: inline-block;">
                        <input type="hidden" name="filtro" value="nao_aprovados">

                        <button class="btn btn-outline-primary" type="submit">Não Aprovados</button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <form action="{{ route('events.index') }}" method="GET" style="display: inline-block;">
                        <input type="hidden" name="filtro" value="futuros">

                        <button class="btn btn-outline-primary" type="submit">Eventos Futuros</button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <a  id="btn-addEvent"
                        class="btn btn-outline-primary"
                        title="Cadastrar Novo Evento" 
                        href="{{ route('events.create') }}"
                    >
                        <i class="fas fa-plus-circle"></i>
                        Cadastrar
                    </a>
                </div>
            </div>
            @if (count($eventos) > 0)
                @foreach($eventos as $evento)
                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="row justify-content-between">
                                <div class="row justify-content-start ml-0">
                                    <div class="col-sm-auto pl-2" style="margin-top:5px;">
                                    <b>Aprovado:</b> {{$evento->aprovado ? " Sim" : " Não"}}
                                    </div>
                                    @if(Auth::user()->hasRole(["Administrador", "Moderador"]))
                                        @include('events.modals.emailSendingConfirmation', ['eventoID'=>$evento->id])
                                        <div class="col-sm-auto px-2">
                                            @if(!$evento->aprovado)
                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                    data-toggle="modal"
                                                    data-target="{{ '#emailSendingConfirmationModal' . $evento->id  }}"
                                                    aria-label="Validar evento {{ $evento->titulo }}"
                                                >
                                                        Validar Evento
                                                </button>
                                            @else
                                                <form method="POST"  action="{{ route('events.invalidate',$evento) }}" style="display: inline;"
                                                    id="{{ 'events-invalidate-form-'.$evento->id }}">
                                                    @csrf
                                                    @method('put')
                                                    <button class="btn btn-outline-danger btn-sm" type="button"
                                                        data-destructive-confirm="invalidate"
                                                        data-destructive-kind="invalidate"
                                                        data-destructive-form="{{ 'events-invalidate-form-'.$evento->id }}"
                                                        data-submit-guard
                                                        aria-label="Invalidar evento {{ $evento->titulo }}">
                                                        Invalidar Evento
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                    @if(Auth::user()->hasRole(["Administrador", "Moderador"]) or $evento->cadastradorID==Auth::user()->id)
                                        @if($evento->inscritos_count > 0 or $evento->inscricaoPeloSistema)
                                            <div class="col-sm-auto pl-2">
                                                <a class="btn btn-outline-dark btn-sm"
                                                    data-toggle="tooltip" data-placement="top"
                                                    title="Ver inscritos neste evento"
                                                    href="{{ route('registration.index', $evento) }}"
                                                >
                                                    Inscritos
                                                </a>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                @if(Auth::user()->hasRole(["Administrador", "Moderador"]) or $evento->cadastradorID == Auth::user()->id)
                                    <div class="text-rigth mr-3" style="white-space: nowrap;">
                                        <a class="text-dark text-decoration-none"
                                            data-toggle="tooltip" data-placement="top"
                                            title="Editar"
                                            aria-label="Editar evento {{ $evento->titulo }}"
                                            href="{{ route('events.edit', $evento) }}"
                                        >
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <form method="post"  action="{{ route('events.destroy',$evento) }}" style="display: inline;"
                                            id="{{ 'events-destroy-form-'.$evento->id }}">
                                            @method('delete')
                                            @csrf
                                            <button class="btn p-0" type="button"
                                                data-destructive-confirm="destroy"
                                                data-destructive-kind="destroy"
                                                data-destructive-form="{{ 'events-destroy-form-'.$evento->id }}"
                                                data-submit-guard
                                                aria-label="Excluir evento {{ $evento->titulo }}">
                                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">

                            <div class="custom-form-group">
                                    <label for="titulo">Título:</label> {{$evento->titulo}}
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label>Criado por:</label> {{$evento->criador->name}}
                                </div>
                                <div class="col-lg">
                                    <label>Criado em:</label> {{$evento->created_at}}
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label for="dataInicial">Data Inicial:</label> {{$evento->dataInicial}}
                                </div>
                                <div class="col-lg lg-pb-3">
                                    <label for="dataFinal">Data Final:</label> {{$evento->dataFinal}}
                                </div>
                                <div class="col-lg lg-pb-3">
                                    <label for="horarioInicial">Horário Inicial:</label> {{$evento->horarioInicial}}
                                </div>
                                <div class="col-lg">
                                    <label for="horarioFinal">Horário Final:</label> {{$evento->horarioFinal}}
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label for="local">Local:</label> {{$evento->local->nome}}
                                </div>
                                <div class="col-lg">
                                    <label for="nomeOrganizador">Nome do Organizador:</label> {{$evento->nomeOrganizador}}
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label for="exigeInscricao">Exige Inscrição:</label> {{ $evento->exigeInscricao ? 'Sim' : 'Não' }}
                                </div>
                                <div class="col-lg lg-pb-3">
                                    <label for="gratuito">Gratuito:</label> {{ $evento->gratuito ? 'Sim' : 'Não' }}
                                </div>
                                <div class="col-lg">
                                    <label for="emiteCertificado">Emite Certificado:</label> {{ $evento->emiteCertificado ? 'Sim' : 'Não' }}
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label>Inscrição Pelo Sistema:</label> {{ $evento->inscricaoPeloSistema ? 'Sim' : 'Não' }}
                                </div>
                                <div class="col-lg lg-pb-3">
                                    <label>Data Inicio das Inscrições:</label> {{$evento->dataInicioInscricoes}}
                                </div>
                                <div class="col-lg">
                                    <label>Data Final das Inscrições:</label> {{$evento->dataFimInscricoes}}
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg">
                                    <label>Link de Inscrição:</label> <a href="{{ $evento->inscricaoPeloSistema ? route('registration.create', $evento->slug) : '' }}">{{ $evento->inscricaoPeloSistema ? route('registration.create', $evento->slug) : '' }}</a>
                                </div>
                            </div>

                            <div class="row custom-form-group">
                                <div class="col-lg lg-pb-3">
                                    <label for="idiomaID">Idioma:</label> {{$evento->idioma->nome}}
                                </div>
                                <div class="col-lg lg-pb-3">
                                    <label for="modalidadeID">Modalidade:</label> {{$evento->modalidade->nome}}
                                </div>
                                <div class="col-lg">
                                    <label for="tipoID">Tipo:</label> {{$evento->tipo->nome}}
                                </div>
                            </div>

                            <div class="custom-form-group">
                                <label for="descricao">Descrição:</label> {!! $evento->descricao !!}
                            </div>

                            <div class="custom-form-group">
                                <label for="descricao">Anexos:</label>
                                @foreach($evento->anexos as $anexo)
                                    <div class="col-lg">
                                        <a href="{{ route('attachments.download', $anexo) }}">{{ $anexo->nome }}</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <p class="text-center">Não há eventos cadastrados</p>
            @endif

            @if($eventos->hasPages())
                <div class="d-flex justify-content-center">
                    {{ $eventos->links('pagination::bootstrap-4') }}
                </div>
            @endif

            <div class="modal fade" id="destructiveConfirmationModal" tabindex="-1" role="dialog"
                aria-modal="true"
                aria-labelledby="destructiveConfirmationTitle"
                aria-describedby="destructiveConfirmationDescription"
                aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title" id="destructiveConfirmationTitle">Confirmar ação destrutiva</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar confirmação">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body" id="destructiveConfirmationDescription">
                            <p id="destructiveConfirmationInvalidate">
                                Esta ação desaprova o evento e retira a aprovação registrada. A integração com a
                                agenda Google está descontinuada e não será alterada. Os anexos do evento são
                                preservados.
                            </p>
                            <p id="destructiveConfirmationDestroy" hidden>
                                Esta ação exclui o evento e remove todos os anexos associados do armazenamento.
                                A integração com a agenda Google está descontinuada e não será acionada.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-dark" data-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-outline-danger" id="destructiveConfirmationConfirm">Confirmar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection