@extends('layouts.app')

@section('title', 'Usuários')

@section('content')
@parent
<div id="layout_conteudo">
    <div class="justify-content-center">
        <div class="col-12">
            <h1 class='text-center mb-5'>Usuários</h1>

            @if (count($users) > 0)
                <table class="table table-bordered table-striped table-hover">
                    <caption class="sr-only">Usuários cadastrados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nome</th>
                            <th scope="col">Número USP</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Perfil</th>
                            <th scope="col"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->codpes }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->getRoleNames()->implode(', ') }}</td>
                                <td class="text-center">
                                    <a class="text-dark text-decoration-none"
                                        data-toggle="tooltip" data-placement="top"
                                        title="Editar"
                                        aria-label="Editar usuário {{ $user->name }}"
                                        href="{{ route('users.edit', $user) }}"
                                    >
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-center">Não há usuários cadastrados</p>
            @endif
        </div>
    </div>
</div>
@endsection