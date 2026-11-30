@extends('layouts.app')

@section('title', 'Erro interno')

@section('content')
@parent
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-11 col-md-9 col-lg-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h1 class="h4 mb-0">500 — Erro interno</h1>
                </div>
                <div class="card-body">
                    <p class="mb-3" role="alert">
                        Ocorreu um erro inesperado ao processar sua solicitação.
                    </p>

                    <p class="mb-3">
                        Tente novamente em alguns instantes. Se o problema persistir, entre em contato
                        com o suporte do sistema informando o horário da ocorrência.
                    </p>

                    <a class="btn btn-primary" href="{{ route('home') }}">Voltar para a página inicial</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
