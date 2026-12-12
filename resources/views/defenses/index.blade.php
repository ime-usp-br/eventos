@extends('layouts.app')

@section('title', 'Defesas')

@section('content')
@parent
<div id="layout_conteudo">
    <div class="justify-content-center">
        <div class="col-12">
            <h1 class='text-center mb-5'>Defesas</h1>

            <div class="d-flex justify-content-end">

                <div class="px-1 py-2">
                    <form action="{{ route('defenses.import') }}" method="POST"
                        onsubmit="return confirm('Confirma a importação de defesas do Replicado?')"
                    >
                        @csrf
                        <button class="btn btn-outline-primary" type="submit"
                            data-toggle="tooltip" data-placement="top"
                            title="Importar do Replicado"
                        >
                            Importar do Replicado
                        </button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <form action="{{ route('defenses.index') }}" method="GET">
                        <input type="hidden" name="filtro" value="passados">

                        <button class="btn btn-outline-primary" type="submit">Defesas Passadas</button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <form action="{{ route('defenses.index') }}" method="GET">
                        <input type="hidden" name="filtro" value="nao_agendadas">

                        <button class="btn btn-outline-primary" type="submit">Não Agendadas</button>
                    </form>
                </div>
                <div class="px-1 py-2">
                    <form action="{{ route('defenses.index') }}" method="GET">
                        <input type="hidden" name="filtro" value="futuros">

                        <button class="btn btn-outline-primary" type="submit">Defesas Futuras</button>
                    </form>
                </div>
            </div>

            @if (count($defesas) > 0)
                @foreach($defesas as $defesa)
                    <div class="card mb-3">


                        <div class="card-header">
                            <div class="row justify-content-between">
                                <div class="row justify-content-start ml-0">
                                    <div class="col-sm-auto pl-2" style="margin-top:5px;">
                                        <b>{{$defesa->aluno->nome}}</b>
                                    </div>
                                    <div class="col-sm-auto px-2 align-self-center">
                                        <button type="button" class="btn btn-link btn-sm accordion-toggle p-0"
                                            data-toggle="collapse"
                                            data-target="{{ '#collapse-'.$defesa->id }}"
                                            aria-expanded="false"
                                            aria-controls="{{ 'collapse-'.$defesa->id }}"
                                            aria-label="Expandir detalhes da defesa de {{ $defesa->aluno->nome }}"
                                        >
                                            <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                                @if(Auth::user()->hasRole(["Administrador", "Secretario da Pós-Graduação"]))
                                    <div class="text-rigth mr-3" style="white-space: nowrap;">
                                        <a class="text-dark text-decoration-none"
                                            data-toggle="tooltip" data-placement="top"
                                            title="Editar"
                                            aria-label="Editar defesa de {{ $defesa->aluno->nome }}"
                                            href="{{ route('defenses.edit', $defesa) }}"
                                        >
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <form method="post"  action="{{ route('defenses.destroy',$defesa) }}" style="display: inline;"
                                            id="{{ 'defenses-destroy-form-'.$defesa->id }}">
                                            @method('delete')
                                            @csrf
                                            <button class="btn p-0" type="button"
                                                data-destructive-confirm="destroy"
                                                data-destructive-kind="destroy"
                                                data-destructive-form="{{ 'defenses-destroy-form-'.$defesa->id }}"
                                                data-submit-guard
                                                aria-label="Excluir defesa de {{ $defesa->aluno->nome }}" >
                                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>


                        <div id="{{ 'collapse-'.$defesa->id }}" class="collapse">
                            <div class="card-body">

                                <div class="row custom-form-group">
                                    <div class="row col-lg lg-pb-3">
                                        <div class="col-lg-auto pr-0">
                                            <label>Programa:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                        {{$defesa->programa}}
                                        </div>
                                    </div>
                                    <div class="row col-lg">
                                        <div class="col-lg-auto pr-0">
                                            <label>Nível:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                        {!! $defesa->nivel !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row custom-form-group">
                                    <div class="row col-lg {{ $defesa->aluno->orientadores->where('tipo', 'Coorientador')->isNotEmpty() ? 'lg-pb-3' : '' }}">
                                        <div class="col-lg-auto pr-0">
                                            <label for="dataInicial">Orientador{!! $defesa->aluno->orientadores->where("tipo", "Orientador")->count() > 1 ? "es" : "" !!}:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            @foreach($defesa->aluno->orientadores->where("tipo", "Orientador") as $orientador)
                                                {!! $orientador->nome !!}<br>
                                            @endforeach
                                        </div>
                                    </div>
                                    @if($defesa->aluno->orientadores->where('tipo', 'Coorientador')->isNotEmpty())
                                    <div class="row col-lg">
                                        <div class="col-lg-auto pr-0">
                                            <label for="dataInicial">Coorientador{!! $defesa->aluno->orientadores->where("tipo", "Coorientador")->count() > 1 ? "es" : "" !!}:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            @foreach($defesa->aluno->orientadores->where("tipo", "Coorientador") as $coorientador)
                                                {!! $coorientador->nome !!}<br>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                <div class="row custom-form-group">
                                    <div class="row col-lg lg-pb-3">
                                        <div class="col-lg-auto pr-0">
                                            <label for="dataInicial">Data:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            {{ $defesa->data ?? "Não informado"}}
                                        </div>
                                    </div>
                                    <div class="row col-lg lg-pb-3">
                                        <div class="col-lg-auto pr-0">
                                            <label for="dataFinal">Horário:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            {{ $defesa->horario ?? "Não informado"}}
                                        </div>
                                    </div>
                                    <div class="row col-lg">
                                        <div class="col-lg-auto pr-0">
                                            <label for="dataFinal">Local:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            {{ $defesa->local->nome ?? "Não informado"}}
                                        </div>
                                    </div>
                                </div>

                                <div class="row custom-form-group">
                                    <div class="row col-lg lg-pb-3">
                                        <div class="col-lg-auto">
                                            <label for="link">link:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                            {{ $defesa->link ?? "Não informado"}}
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header">
                                        <b>Banca</b>
                                    </div>

                                    <div class="card-body">
                                        <div class="row custom-form-group">
                                            <div class="row col-lg lg-pb-3">
                                                <div class="col-lg-auto pr-0">
                                                    <label>Presidente:</label>
                                                </div>
                                                <div class="col-lg-auto">
                                                    @foreach($defesa->banca->membros->where("vinculo", "Presidente") as $membro)
                                                        {!! $membro->nome.( $membro->staptp ? " (P) " : " " ).( $membro->instituicao->sigla ?? "" ) !!}<br>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="row col-lg lg-pb-3">
                                                <div class="col-lg-auto pr-0">
                                                    <label>Titulares:</label>
                                                </div>
                                                <div class="col-lg-auto">
                                                    @foreach($defesa->banca->membros->where("vinculo", "Titular") as $membro)
                                                        {!! $membro->nome.( $membro->staptp ? " (P) " : " " ).( $membro->instituicao->sigla ?? "" ) !!}<br>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="row col-lg {{ $defesa->banca->membros->where('vinculo', 'Substituto')->isNotEmpty() ? 'lg-pb-3' : '' }}">
                                                <div class="col-lg-auto pr-0">
                                                    <label>Suplentes:</label>
                                                </div>
                                                <div class="col-lg-auto">
                                                    @foreach($defesa->banca->membros->where("vinculo", "Suplente") as $membro)
                                                        {!! $membro->nome.( $membro->staptp ? " (P) " : " " ).( $membro->instituicao->sigla ?? "" ) !!}<br>
                                                    @endforeach
                                                </div>
                                            </div>
                                            @if($defesa->banca->membros->where('vinculo', 'Substituto')->isNotEmpty())
                                                <div class="row col-lg">
                                                    <div class="col-lg-auto pr-0">
                                                        <label>Substitutos:</label>
                                                    </div>
                                                    <div class="col-lg-auto">
                                                        @foreach($defesa->banca->membros->where("vinculo", "Substituto") as $membro)
                                                        {!! $membro->nome.( $membro->staptp ? " (P) " : " " ).( $membro->instituicao->sigla ?? "" ) !!}<br>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header">
                                        <b>{!! $defesa->nivel == "Mestrado" ? "Dissertação" : "Tese" !!}</b>
                                    </div>

                                    <div class="card-body">
                                        <div class="custom-form-group">
                                            <label for="titulo">Título:</label> {!! $defesa->trabalho ? $defesa->trabalho->titulo : ( $defesa->nivel == "Mestrado" ? "Dissertação " : "Tese " ) . "não encontrada." !!}
                                        </div>

                                        <div class="custom-form-group">
                                            <label for="titulo">Resumo:</label> {!! $defesa->trabalho ? $defesa->trabalho->resumo : ( $defesa->nivel == "Mestrado" ? "Dissertação " : "Tese " ) . "não encontrada." !!}
                                        </div>

                                        <div class="custom-form-group">
                                            <label for="titulo">Palavras-chave:</label> {!! $defesa->trabalho ? $defesa->trabalho->palavrasChave : ( $defesa->nivel == "Mestrado" ? "Dissertação " : "Tese " ) . "não encontrada." !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                    </div>
                @endforeach
            @else
                <p class="text-center">Não há defesas cadastradas</p>
            @endif

            @if($defesas->hasPages())
                <div class="d-flex justify-content-center">
                    {{ $defesas->links('pagination::bootstrap-4') }}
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
                            <h4 class="modal-title" id="destructiveConfirmationTitle">Excluir defesa</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar confirmação">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body" id="destructiveConfirmationDescription">
                            <p>
                                Esta ação remove permanentemente a defesa, a banca, todos os membros da banca e o
                                trabalho associado. A exclusão é registrada com autoria e data para auditoria.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-dark" data-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-outline-danger" id="destructiveConfirmationConfirm">Excluir defesa</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection