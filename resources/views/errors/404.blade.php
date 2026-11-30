@extends('layouts.app')

@section('title', 'Página não encontrada')

@section('content')
@parent
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-11 col-md-9 col-lg-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h1 class="h4 mb-0">404 — Página não encontrada</h1>
                </div>
                <div class="card-body">
                    <p class="mb-3" role="alert">
                        O endereço acessado não existe ou foi movido.
                    </p>

                    <p class="mb-3">
                        Confira o link digitado e tente novamente, ou utilize a página inicial para
                        encontrar o evento ou a informação desejada.
                    </p>

                    <a class="btn btn-primary" href="{{ route('home') }}">Voltar para a página inicial</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
