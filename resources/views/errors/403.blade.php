@extends('layouts.app')

@section('title', 'Acesso negado')

@section('content')
@parent
@php
    $mensagemPadrao = 'Você não tem permissão para acessar este recurso.';
    $mensagem = isset($exception) && trim($exception->getMessage()) !== ''
        ? $exception->getMessage()
        : $mensagemPadrao;
@endphp
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-11 col-md-9 col-lg-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h1 class="h4 mb-0">403 — Acesso negado</h1>
                </div>
                <div class="card-body">
                    <p class="mb-3" role="alert">{{ $mensagem }}</p>

                    <p class="mb-3">
                        Verifique se o endereço está correto ou, se acredita que deveria ter acesso,
                        entre em contato com o organizador do evento ou com o suporte do sistema.
                    </p>

                    <a class="btn btn-primary" href="{{ route('home') }}">Voltar para a página inicial</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
