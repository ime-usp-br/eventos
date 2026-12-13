@extends('layouts.app')

@section('content')
  @parent
  <div id="layout_conteudo">
    <div class="justify-content-center">
      <div class="col-12">
        <div class="alert alert-light border" role="note" id="aviso-divulgacao-publica">
          <p class="mb-1">
            Este é um aviso de divulgação pública dos dados acadêmicos das defesas: nome do(a) candidato(a),
            orientação, banca, programa, local, data, horário e título/resumo do trabalho.
          </p>
          <p class="mb-0">
            A base legal desta divulgação é o cumprimento de obrigação legal ou regulatória de registro acadêmico
            (LGPD, art. 7º, II) e a execução de políticas públicas de educação e pesquisa (art. 7º, III).
            O risco da exposição dos campos mantidos foi aceito em RRS-003. Mais detalhes em
            <code>docs/privacy/divulgacao-publica.md</code>.
          </p>
        </div>

        @php
          $agenda = app(\App\Services\PublicAgendaQueryService::class);
          $eventos = $agenda->upcomingEvents();
          $defesas = $agenda->upcomingDefenses();
        @endphp

        @if($eventos->isNotEmpty() or $defesas->isNotEmpty())
          <h1 class='text-center mb-5'>Próximas defesas e eventos</h1>

          <table class="table table-bordered table-hover" style="font-size:12px;">
            <tr style="background-color: rgba(0,0,0,.075);vertical-align: middle;text-align: center;">
              <th style="width:800px;"><b>Titulo</b></th>
              <th class="d-none d-sm-table-cell">Autor/Organizador</th>
              <th>Tipo</th>
              <th>Data</th>
              <th>Horário</th>
              <th class="d-none d-sm-table-cell">Local</th>
            </tr>

            @foreach($eventos as $evento)
              <tr>
                <td style="vertical-align: middle;">
                  <button type="button" class="btn btn-link btn-sm accordion-toggle p-0 text-left"
                    data-toggle="collapse"
                    data-target="{{ '#collapse-evento'.$evento->id }}"
                    aria-expanded="false"
                    aria-controls="{{ 'collapse-evento'.$evento->id }}"
                    aria-label="Expandir detalhes do evento {{ $evento->titulo }}"
                  >
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    {{ $evento->titulo }}
                  </button>
                </td>
                <td class="d-none d-sm-table-cell">{{ $evento->nomeOrganizador }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ $evento->tipo->nome }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ $evento->dataInicial . ( $evento->dataFinal ? " à " . $evento->dataFinal : "") }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ $evento->horarioInicial . ( $evento->horarioFinal ? " às " . $evento->horarioFinal : "" ) }}</td>
                <td class="d-none d-sm-table-cell">{{ $evento->local->nome }}</td>
              </tr>

              <tr>
                <td colspan="6" style="padding: 0 !important;background-color: white;">
                  <div id="{{ 'collapse-evento'.$evento->id }}" class="collapse">

                  <div class="card mb-3">
                        <div class="card-body">

                            <div class="d-block d-sm-none">
                                <div class="row custom-form-group ">
                                    <div class="row col-lg lg-pb-3">
                                        <div class="col-lg-auto pr-0">
                                            <label>Autor/Organizador:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                        {{ $evento->nomeOrganizador }}
                                        </div>
                                    </div>
                                    <div class="row col-lg">
                                        <div class="col-lg-auto pr-0">
                                            <label>Local:</label>
                                        </div>
                                        <div class="col-lg-auto">
                                        {{ $evento->local->nome }}
                                        </div>
                                    </div>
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
                                    <label for="idiomaID">Idioma:</label> {{$evento->idioma->nome}}
                                </div>
                                <div class="col-lg">
                                    <label for="modalidadeID">Modalidade:</label> {{$evento->modalidade->nome}}
                                </div>
                            </div>

                            <div class="custom-form-group">
                                <label for="descricao">Descrição:</label> {!! \App\Services\HtmlSanitizer::sanitize($evento->descricao) !!}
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

                  </div>
                </td>
              </tr>
            @endforeach

            @foreach($defesas as $defesa)
              <tr>
                <td style="vertical-align: middle;">
                  <button type="button" class="btn btn-link btn-sm accordion-toggle p-0 text-left"
                    data-toggle="collapse"
                    data-target="{{ '#collapse-defesa'.$defesa->id }}"
                    aria-expanded="false"
                    aria-controls="{{ 'collapse-defesa'.$defesa->id }}"
                    aria-label="Expandir detalhes da defesa de {{ $defesa->aluno->nome }}"
                  >
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    {!! $defesa->trabalho->titulo !!}
                  </button>
                </td>
                <td class="d-none d-sm-table-cell">{{ $defesa->aluno->nome }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ str_contains($defesa->nivel, "Doutorado") ? "Defesa de Doutorado" : "Defesa de Mestrado" }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ $defesa->data }}</td>
                <td style="vertical-align: middle;text-align: center;">{{ $defesa->horario }}</td>
                <td class="d-none d-sm-table-cell">{{ $defesa->local->nome }}</td>
              </tr>

              <tr>
                <td colspan="6" style="padding: 0 !important;background-color: white;">

                  <div id="{{ 'collapse-defesa'.$defesa->id }}" class="collapse">

                  <div class="card mb-3">
                    <div class="card-body">

                        <div class="d-block d-sm-none">
                            <div class="row custom-form-group ">
                                <div class="row col-lg">
                                    <div class="col-lg-auto pr-0">
                                        <label>{{ $defesa->aluno->sexo == "F" ? "Candidata:" : "Candidato:"}}</label>
                                    </div>
                                    <div class="col-lg-auto">
                                    {{ $defesa->aluno->nome }}
                                    </div>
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
                            <div class="row col-lg">
                                <div class="col-lg-auto pr-0">
                                    <label>Programa:</label>
                                </div>
                                <div class="col-lg-auto">
                                {{$defesa->programa}}
                                </div>
                            </div>
                        </div>

                        <div class="d-block d-sm-none">
                            <div class="row custom-form-group ">
                                <div class="row col-lg">
                                    <div class="col-lg-auto pr-0">
                                        <label>Local:</label>
                                    </div>
                                    <div class="col-lg-auto">
                                    {{ $defesa->local->nome }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row custom-form-group">
                            <div class="row col-lg">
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
              </td>
            </tr>          
            @endforeach

          </table>
        @endif
      </div>
    </div>
  </div>
@endsection