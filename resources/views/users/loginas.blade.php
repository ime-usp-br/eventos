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
                            @error('codpes') aria-invalid="true" aria-describedby="codpes-error" @enderror
                        />
                        @error('codpes')
                            <span id="codpes-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="justification">Justificativa *</label>
                    </div>
                    <div class="col-md-6">
                        <textarea class="custom-form-control" name="justification"
                            id="justification" rows="3" maxlength="512" required
                            @error('justification') aria-invalid="true" aria-describedby="justification-error" @enderror
                        >{{ old('justification') }}</textarea>
                        @error('justification')
                            <span id="justification-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="scope">Escopo autorizado *</label>
                    </div>
                    <div class="col-md-6">
                        <textarea class="custom-form-control" name="scope"
                            id="scope" rows="2" maxlength="1024" required
                            @error('scope') aria-invalid="true" aria-describedby="scope-error" @enderror
                        >{{ old('scope') }}</textarea>
                        @error('scope')
                            <span id="scope-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4 text-lg-right">
                        <label for="expires_in_minutes">Expira em (minutos) *</label>
                    </div>
                    <div class="col-md-6">
                        <select class="custom-form-control" name="expires_in_minutes"
                            id="expires_in_minutes" required
                            @error('expires_in_minutes') aria-invalid="true" aria-describedby="expires_in_minutes-error" @enderror
                        >
                            @foreach ([15, 30, 60, 120, 240, 480] as $minutes)
                                <option value="{{ $minutes }}"
                                    @selected((int) old('expires_in_minutes', 30) === $minutes)
                                >
                                    {{ $minutes }} minutos
                                </option>
                            @endforeach
                        </select>
                        @error('expires_in_minutes')
                            <span id="expires_in_minutes-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="row custom-form-group justify-content-md-center">
                    <div class="col col-md-4"></div>
                    <div class="col-md-6">
                        <button class="btn btn-outline-primary" type="submit" data-submit-guard>Logar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
