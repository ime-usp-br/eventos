@extends('layouts.app')

@section('title', 'Logar Como')

@section('content')
@parent
<div id="layout_conteudo">
    <div class="justify-content-center">
        <div class="col-md-8 offset-md-2">
            <h1 class='text-center mb-4'>Logar Como</h1>

            <p class="alert alert-info rounded-0">
                A impersonação é registrada em trilha persistente com justificativa,
                escopo e expiração. O titular é comunicado por e-mail e pode contestar
                a atribuição automática de papel.
            </p>

            <form method="POST" action="{{ route('SenhaunicaLoginAs') }}">
                @csrf

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="codpes">Número USP</label>
                    </div>
                    <div class="col-md-6">
                        <input class="custom-form-control" type="text" name="codpes"
                            id="codpes" value="{{ old('codpes') }}" required
                        />
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="justification">Justificativa *</label>
                    </div>
                    <div class="col-md-6">
                        <textarea class="custom-form-control" name="justification"
                            id="justification" rows="3" maxlength="512" required
                        >{{ old('justification') }}</textarea>
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="scope">Escopo autorizado *</label>
                    </div>
                    <div class="col-md-6">
                        <textarea class="custom-form-control" name="scope"
                            id="scope" rows="2" maxlength="1024" required
                        >{{ old('scope') }}</textarea>
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="expires_in_minutes">Expira em (minutos) *</label>
                    </div>
                    <div class="col-md-6">
                        <select class="custom-form-control" name="expires_in_minutes"
                            id="expires_in_minutes" required
                        >
                            @foreach ([15, 30, 60, 120, 240, 480] as $minutes)
                                <option value="{{ $minutes }}"
                                    @selected((int) old('expires_in_minutes', 30) === $minutes)
                                >
                                    {{ $minutes }} minutos
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4"></div>
                    <div class="col-md-6">
                        <button class="btn btn-outline-primary" type="submit">Logar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
