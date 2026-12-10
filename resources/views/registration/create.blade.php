@extends('layouts.app')

@section('title', 'Ficha de Inscriçao')

@section('content')
@parent
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-11 col-md-10 col-lg-9 col-xl-8">
            <div class="card mb-3">
                <div class="card-header">
                    <h5><b>{{$evento->titulo}}</b></h5>
                </div>
                <div class="card-body">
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
                            <label for="url">URL:</label> {{$evento->url}}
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
                            <label>Data Inicio das Inscrições:</label> {{$evento->dataInicioInscricoes}}
                        </div>
                        <div class="col-lg">
                            <label>Data Final das Inscrições:</label> {{$evento->dataFimInscricoes}}
                        </div>
                    </div>

                    <div class="custom-form-group">
                            <label for="nomeOrganizador">Nome do Organizador:</label> {{$evento->nomeOrganizador}}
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
                        <label for="descricao">Descrição:</label> {!! \App\Services\HtmlSanitizer::sanitize($evento->descricao) !!}
                    </div>
                </div>
            </div>

            <h1 class='text-center my-5'>Ficha de Inscriçao</h1>

            @php
                $privacy = trans('privacy.registration', [], 'pt_BR');
                $privacyVersion = \App\Models\Registration::privacyNoticeVersion();
            @endphp

            <form method="POST" enctype="multipart/form-data" id="inscricaoForm"
                action="{{ route('registration.store', $evento->slug) }}"
            >
                @csrf
                <input type="hidden" name="consent_version" value="{{ $privacyVersion }}">

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="fullName">Nome Completo (Full Name):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="fullName" id="fullName" required maxlength="255" value="{{ old('fullName') ?? '' }}" @error('fullName') aria-invalid="true" aria-describedby="fullName-error" @enderror>
                        @error('fullName')
                            <span id="fullName-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="nickname">Apelido (Nickname):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="nickname" id="nickname" placeholder="Will be used on the badge" required maxlength="255" value="{{ old('nickname') ?? '' }}" @error('nickname') aria-invalid="true" aria-describedby="nickname-error" @enderror>
                        @error('nickname')
                            <span id="nickname-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="email">E-mail:</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="email" name="email" id="email" required maxlength="255" value="{{ old('email') ?? '' }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                            <span id="email-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="passport">Passport:</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="passport" id="passport" placeholder="Non-brazilians only" maxlength="255" value="{{ old('passport') ?? '' }}" @error('passport') aria-invalid="true" aria-describedby="passport-error" @enderror>
                        @error('passport')
                            <span id="passport-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="rg">RG:</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="rg" id="rg" placeholder="Brazilians only" maxlength="255" value="{{ old('rg') ?? '' }}" @error('rg') aria-invalid="true" aria-describedby="rg-error" @enderror>
                        @error('rg')
                            <span id="rg-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="phone">Telefone (Phone number):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="phone" id="phone" required maxlength="255" value="{{ old('phone') ?? '' }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                        @error('phone')
                            <span id="phone-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="affiliation">Instituição (Affiliation):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="affiliation" id="affiliation" required maxlength="255" value="{{ old('affiliation') ?? '' }}" @error('affiliation') aria-invalid="true" aria-describedby="affiliation-error" @enderror>
                        @error('affiliation')
                            <span id="affiliation-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="position">Vínculo (Position):</label>
                    </div>
                    <div class="col-12 col-md">
                        <select class="custom-form-control" name="position" id="position" required style="max-width:200px;" @error('position') aria-invalid="true" aria-describedby="position-error" @enderror>
                            <option value=""></option>
                            <option value="Professor" {{ "Professor"==old('position') ? "selected" : "" }}>Professor</option>
                            <option value="Graduate student" {{ "Graduate student"==old('position') ? "selected" : "" }}>Graduate student</option>
                            <option value="Undergraduate student" {{ "Undergraduate student"==old('position') ? "selected" : "" }}>Undergraduate student</option>
                            <option value="Other" {{ "Other"==old('position') ? "selected" : "" }}>Other</option>
                        </select>
                        @error('position')
                            <span id="position-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="department">Departamento (Department):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="department" id="department" required maxlength="255" value="{{ old('department') ?? '' }}" @error('department') aria-invalid="true" aria-describedby="department-error" @enderror>
                        @error('department')
                            <span id="department-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="cep">CEP (Postal Code):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="cep" id="cep" required maxlength="255" value="{{ old('cep') ?? '' }}" @error('cep') aria-invalid="true" aria-describedby="cep-error" @enderror>
                        @error('cep')
                            <span id="cep-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="address">Endereço (Address):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="address" id="address" required maxlength="255" value="{{ old('address') ?? '' }}" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                        @error('address')
                            <span id="address-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="city">Cidade (City):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="city" id="city" required maxlength="255" value="{{ old('city') ?? '' }}" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                        @error('city')
                            <span id="city-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="state">Estado (State):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="state" id="state" required maxlength="255" value="{{ old('state') ?? '' }}" @error('state') aria-invalid="true" aria-describedby="state-error" @enderror>
                        @error('state')
                            <span id="state-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>

                <div class="row custom-form-group d-flex align-items-center">
                    <div class="col-12 col-md-auto text-md-right">
                        <label for="country">País (Country):</label>
                    </div>
                    <div class="col-12 col-md">
                        <input class="custom-form-control" type="text" name="country" id="country" required maxlength="255" value="{{ old('country') ?? '' }}" @error('country') aria-invalid="true" aria-describedby="country-error" @enderror>
                        @error('country')
                            <span id="country-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>        
                </div>


                <div class="custom-form-group border rounded p-3 my-4" id="privacy-notice">
                    <h5>{{ $privacy['title'] }}</h5>
                    <p class="mb-2">{{ $privacy['intro'] }}</p>
                    <p class="mb-2"><strong>{{ $privacy['purpose_label'] }}:</strong> {{ $privacy['purpose'] }}</p>
                    <p class="mb-2"><strong>{{ $privacy['legal_basis_label'] }}:</strong> {{ $privacy['legal_basis'] }}</p>
                    <p class="mb-2"><strong>{{ $privacy['retention_label'] }}:</strong> {{ $privacy['retention'] }}</p>
                    <p class="mb-3"><strong>{{ $privacy['rights_label'] }}:</strong> {{ $privacy['rights'] }}</p>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="privacy_consent" id="privacy_consent"
                            value="1" {{ old('privacy_consent') ? 'checked' : '' }} @error('privacy_consent') aria-invalid="true" aria-describedby="privacy_consent-error" @enderror>
                        <label class="form-check-label" for="privacy_consent">
                            {{ $privacy['consent_label'] }}
                        </label>
                        @error('privacy_consent')
                            <span id="privacy_consent-error" class="text-danger d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                    <small class="text-muted">{{ $privacy['version_label'] }}: {{ $privacyVersion }}</small>
                </div>

                <div class="row custom-form-group justify-content-center mt-5">
                    <button id="btn-submit" type="submit" class="btn btn-outline-dark">
                        Enviar Inscrição
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.0/jquery.validate.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.8/jquery.inputmask.min.js"></script>
<script src="{{ asset('js/jquery-captcha.min.js').'?version=1' }}"></script>

<script>
$(document).ready(function() {
    $.validator.addMethod("rg", function(value, element) {
        return this.optional(element) || /^[0-9]{2}\.[0-9]{3}\.[0-9]{3}-[0-9A-Za-z]{1}$/.test(value);
    }, "Por favor, digite um RG válido");
    $('#rg').inputmask("99.999.999-*", {
        definitions: {
        '*': {
            validator: "[0-9A-Za-z]",
            casing: "upper"
        }
        }
    });
  $('#inscricaoForm').validate({
    rules: {
      fullName: {
        required: true
      },
      nickname: {
        required: true
      },
      email: {
        required: true,
        email: true
      },
      passport: {
        required: {
            depends: function(){
                return $("#rg").val().length == 0
            }
        }
      },
      rg: {
        required: {
            depends: function(){
                return $("#passport").val().length == 0
            }
        },
        rg: true
      },
      phone: {
        required: true
      },
      affiliation: {
        required: true
      },
      position: {
        required: true
      },
      department: {
        required: true
      },
      cep: {
        required: true
      },
      address: {
        required: true
      },
      city: {
        required: true
      },
      state: {
        required: true
      },
      country: {
        required: true
      },
      privacy_consent: {
        required: true
      }
    },
    messages: {
      fullName: {
        required: "Por favor, informe o nome completo"
      },
      nickname: {
        required: "Por favor, informe o apelido"
      },
      email: {
        required: "Por favor, informe o e-mail",
        email: "Por favor, informe um e-mail válido"
      },
      passport: {
        required: "Por favor, informe o passaporte"
      },
      rg: {
        required: "Por favor, digite seu RG",
        rg: "Por favor, digite um RG válido"
      },
      phone: {
        required: "Por favor, digite seu número de celular",
      },
      affiliation: {
        required: "Por favor, informe a instituição"
      },
      position: {
        required: "Por favor, informe o vínculo"
      },
      department: {
        required: "Por favor, informe o departamento"
      },
      cep: {
        required: "Por favor, informe o CEP"
      },
      address: {
        required: "Por favor, informe o endereço"
      },
      city: {
        required: "Por favor, informe a cidade"
      },
      state: {
        required: "Por favor, informe o estado"
      },
      country: {
        required: "Por favor, informe o país"
      },
      privacy_consent: {
        required: "É necessário aceitar o aviso de privacidade para concluir a inscrição"
      }
    },
    errorPlacement: function(error, element) {
        element.attr("data-toggle", "tooltip");
        element.attr("data-placement", "top");
        element.attr("title", error.text());
        $(element).tooltip("show");   
    },
    success: function(label,element){
        element.removeAttribute("data-toggle");
        element.removeAttribute("data-placement");
        element.removeAttribute("title");     
        element.removeAttribute("data-original-title");   
        $(element).tooltip("hide");   
    },
    submitHandler: function(form) {
        $("#btn-submit").attr('disabled', true);
        form.submit();
    }
  });
});

</script>
@endsection