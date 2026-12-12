<input type="hidden" name="idempotency_token" value="{{ old('idempotency_token', (string) \Illuminate\Support\Str::uuid()) }}">

<div class="custom-form-group">
        <label for="titulo">Título (nome do evento com o título da apresentação) *:</label>
        <input class="custom-form-control" type="text" name="titulo" id="titulo" placeholder="Exemplo: Colóquio do IME: O cérebro probabilístico "
            value="{{ old('titulo') ?? $evento->titulo ?? ''}}"
            @error('titulo') aria-invalid="true" aria-describedby="titulo-error" @enderror
        />
        @error('titulo')
            <span id="titulo-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
</div>


<div class="custom-form-group">
    <label for="nomeOrganizador">Nome do apresentador *:</label>
    <input class="custom-form-control" type="text" name="nomeOrganizador" id="nomeOrganizador" placeholder="Exemplo: Prof. Antonio Galves"
        value="{{ old('nomeOrganizador') ?? $evento->nomeOrganizador ?? ''}}"
        @error('nomeOrganizador') aria-invalid="true" aria-describedby="nomeOrganizador-error" @enderror
    />
    @error('nomeOrganizador')
        <span id="nomeOrganizador-error" class="text-danger d-block" role="alert">{{ $message }}</span>
    @enderror
</div>



<div class="row custom-form-group">
    <div class="col-lg lg-pb-3">
        <label for="dataInicial">Data Inicial*:</label>
        <div class="col-12 px-0" style="white-space: nowrap;">
            <input class="custom-form-control custom-datepicker"
                type="text" name="dataInicial" id="dataInicial" autocomplete="off"
                value="{{ old('dataInicial') ?? $evento->dataInicial ?? ''}}" style="max-width:200px;"
                @error('dataInicial') aria-invalid="true" aria-describedby="dataInicial-error" @enderror
            />
            @error('dataInicial')
                <span id="dataInicial-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg lg-pb-3">
        <label for="dataFinal" title="Vazio indica evento em dia único">Data Final:</label>
        <div class="col-12 px-0" style="white-space: nowrap;">
            <input class="custom-form-control custom-datepicker"
                type="text" name="dataFinal" id="dataFinal" autocomplete="off"
                value="{{ old('dataFinal') ?? $evento->dataFinal ?? ''}}" style="max-width:200px;"
                @error('dataFinal') aria-invalid="true" aria-describedby="dataFinal-error" @enderror
            />
            @error('dataFinal')
                <span id="dataFinal-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg lg-pb-3">
        <label for="horarioInicial">Horário Inicial*:</label>
        <div class="col-12 px-0">
            <input class="custom-form-control custom-timepicker"
                name="horarioInicial" id="horarioInicial" autocomplete="off" style="max-width:130px;"
                value="{{ old('horarioInicial') ?? $evento->horarioInicial ?? ''}}"
                @error('horarioInicial') aria-invalid="true" aria-describedby="horarioInicial-error" @enderror
            />
            @error('horarioInicial')
                <span id="horarioInicial-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg lg-pb-3">
        <label for="horarioFinal">Horário Final:</label>
        <div class="col-12 px-0">
            <input class="custom-form-control custom-timepicker"
                name="horarioFinal" id="horarioFinal" autocomplete="off" style="max-width:130px;" 
                value="{{ old('horarioFinal') ?? $evento->horarioFinal ?? ''}}"
                @error('horarioFinal') aria-invalid="true" aria-describedby="horarioFinal-error" @enderror
            />
            @error('horarioFinal')
                <span id="horarioFinal-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg">
        <label for="local">Local*:</label>
        <a  class="text-dark text-decoration-none"
            href="#"
            role="button"
            aria-label="Cadastrar novo local"
            data-toggle="modal"
            data-target="#locationCreateModal"
            title="Cadastrar Novo Local"  style="cursor: pointer;"
        >
            <i class="fas fa-plus-circle" aria-hidden="true"></i>
        </a>
        <div class="col-12 px-0">
            <select class="custom-form-control pr-5" name="local" id="local" @error('local') aria-invalid="true" aria-describedby="local-error" @enderror>
                <option value="" ></option>
                @foreach(App\Models\Location::all() as $local)
                    <option value="{{ $local->nome }}" {{ $local->nome==old('local') ? "selected" : ($local->id==$evento->localID  ? "selected" : "" ) }}>{{ $local->nome }}</option>
                @endforeach
            </select>
            @error('local')
                <span id="local-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>


</div>


<div class="row custom-form-group">
    <div class="col-lg lg-pb-3">
        <label for="exigeInscricao">Exige Inscrição:</label>
        <input class="checkbox" type="checkbox" name="exigeInscricao" id="exigeInscricao"
        value="1" {{ old('exigeInscricao') ? 'checked' : ($evento->exigeInscricao ? 'checked' : '')  }} @error('exigeInscricao') aria-invalid="true" aria-describedby="exigeInscricao-error" @enderror/>
        @error('exigeInscricao')
            <span id="exigeInscricao-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-lg lg-pb-3">
        <label for="gratuito">Gratuito:</label>
        <input class="checkbox" type="checkbox" name="gratuito" id="gratuito"
        value="1" {{ old('gratuito') ? 'checked' : ($evento->gratuito ? 'checked' : '')  }} @error('gratuito') aria-invalid="true" aria-describedby="gratuito-error" @enderror/>
        @error('gratuito')
            <span id="gratuito-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-lg">
        <label for="emiteCertificado">Emite Certificado:</label>
        <input class="checkbox" type="checkbox" name="emiteCertificado" id="emiteCertificado"
        value="1" {{ old('emiteCertificado') ? 'checked' : ($evento->emiteCertificado ? 'checked' : '')  }} @error('emiteCertificado') aria-invalid="true" aria-describedby="emiteCertificado-error" @enderror/>
        @error('emiteCertificado')
            <span id="emiteCertificado-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="row custom-form-group">
    <div class="col-lg lg-pb-3 align-self-center">
        <label for="inscricaoPeloSistema">Inscrição Pelo Sistema:</label>
        <input class="checkbox" type="checkbox" id="inscricaoPeloSistema" name="inscricaoPeloSistema" onClick="ckChange(this)"
        value="1" {{ old('inscricaoPeloSistema') ? 'checked' : ($evento->inscricaoPeloSistema ? 'checked' : '')  }} @error('inscricaoPeloSistema') aria-invalid="true" aria-describedby="inscricaoPeloSistema-error" @enderror/>
        @error('inscricaoPeloSistema')
            <span id="inscricaoPeloSistema-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-lg lg-pb-3">
        <label for="dataInicioInscricoes">Data Inicio das Inscrições:</label>
        <div class="col-12 px-0" style="white-space: nowrap;">
            <input class="custom-form-control custom-datepicker"
                type="text" name="dataInicioInscricoes" id="dataInicioInscricoes" autocomplete="off"
                value="{{ old('dataInicioInscricoes') ?? $evento->dataInicioInscricoes ?? ''}}" style="max-width:200px;"
                @error('dataInicioInscricoes') aria-invalid="true" aria-describedby="dataInicioInscricoes-error" @enderror
            />
            @error('dataInicioInscricoes')
                <span id="dataInicioInscricoes-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg">
        <label for="dataFimInscricoes">Data Final das Inscrições:</label>
        <div class="col-12 px-0" style="white-space: nowrap;">
            <input class="custom-form-control custom-datepicker"
                type="text" name="dataFimInscricoes" id="dataFimInscricoes" autocomplete="off"
                value="{{ old('dataFimInscricoes') ?? $evento->dataFimInscricoes ?? ''}}" style="max-width:200px;"
                @error('dataFimInscricoes') aria-invalid="true" aria-describedby="dataFimInscricoes-error" @enderror
            />
            @error('dataFimInscricoes')
                <span id="dataFimInscricoes-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="row custom-form-group">
    <div class="col-lg">
        <label for="capacidadeMaxima">Limite de Vagas (opcional):</label>
        <div class="col-12 px-0">
            <input class="custom-form-control" type="number" name="capacidadeMaxima" id="capacidadeMaxima" min="1"
                value="{{ old('capacidadeMaxima') ?? $evento->capacidadeMaxima ?? ''}}" style="max-width:200px;"
                @error('capacidadeMaxima') aria-invalid="true" aria-describedby="capacidadeMaxima-error" @enderror
            />
            @error('capacidadeMaxima')
                <span id="capacidadeMaxima-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="row custom-form-group">
    <div class="col-lg lg-pb-3">
        <label for="idiomaID">Idioma*:</label>
        <div class="col-12 px-0">
            <select class="custom-form-control" name="idiomaID" id="idiomaID" style="max-width:170px;" @error('idiomaID') aria-invalid="true" aria-describedby="idiomaID-error" @enderror>
                @foreach(App\Models\Language::all() as $idioma)
                    <option value="{{ $idioma->id }}" {{ $idioma->id==old('idiomaID') ? "selected" : ($idioma->id==$evento->idiomaID  ? "selected" : ( $idioma->nome=="Português" ? "selected" : "" ) ) }}>{{ $idioma->nome }}</option>
                @endforeach
            </select>
            @error('idiomaID')
                <span id="idiomaID-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg lg-pb-3">
        <label for="modalidadeID">Modalidade*:</label>
        <div class="col-12 px-0">
            <select class="custom-form-control" name="modalidadeID" id="modalidadeID" style="max-width:170px;" @error('modalidadeID') aria-invalid="true" aria-describedby="modalidadeID-error" @enderror>
                <option value=""></option>
                @foreach(App\Models\Modality::all() as $modalidade)
                    <option value="{{ $modalidade->id }}" {{ $modalidade->id==old('modalidadeID') ? "selected" : ($modalidade->id==$evento->modalidadeID  ? "selected" : "") }}>{{ $modalidade->nome }}</option>
                @endforeach
            </select>
            @error('modalidadeID')
                <span id="modalidadeID-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-lg">
        <label for="tipo">Tipo*:</label>
        <a  class="text-dark text-decoration-none"
            href="#"
            role="button"
            aria-label="Cadastrar novo tipo"
            data-toggle="modal"
            data-target="#kindCreateModal"
            title="Cadastrar Novo Tipo"  style="cursor: pointer;"
        >
            <i class="fas fa-plus-circle" aria-hidden="true"></i>
        </a>
        <div class="col-12 px-0">
            <select class="custom-form-control" name="tipo" id="tipo" style="max-width:170px;" @error('tipo') aria-invalid="true" aria-describedby="tipo-error" @enderror>
                <option value=""></option>
                @foreach(App\Models\Kind::all() as $tipo)
                    <option value="{{ $tipo->nome }}" {{ $tipo->nome==old('tipo') ? "selected" : ($tipo->id==$evento->tipoID  ? "selected" : "") }}>{{ $tipo->nome }}</option>
                @endforeach
            </select>
            @error('tipo')
                <span id="tipo-error" class="text-danger d-block" role="alert">{{ $message }}</span>
            @enderror
        </div>
        <?php Session::forget('_old_input.tipoID') ?>
    </div>
</div>

<div class="custom-form-group">
        <label for="descricaoEvento">Descrição*:</label>
        <textarea class="custom-form-control" type="text" name="descricao" id="descricaoEvento" @error('descricao') aria-invalid="true" aria-describedby="descricao-error" @enderror>{{ old('descricao') ?? $evento->descricao ?? ''}}</textarea>
        @error('descricao')
            <span id="descricao-error" class="text-danger d-block" role="alert">{{ $message }}</span>
        @enderror
</div>

<div class="custom-form-group">
    <span class="font-weight-bold">Anexos:</span>

    <input name="anexosIDs[]" type="hidden">
    @foreach($evento->anexos as $anexo)
        <div class="col-12" id="{{ 'anexo-'.$anexo->id }}">
            <a href="{{ route('attachments.download', $anexo) }}">{{ $anexo->nome }}</a>
            <input name="anexosIDs[]" value="{{ $anexo->id }}" type="hidden">
            <a class="btn btn-link btn-sm text-dark text-decoration-none"
              style="padding-left:0px"
              id="btn-remove-anexo-'+id+'"
              href="#"
              role="button"
              aria-label="Remover anexo {{ $anexo->nome }}"
              onclick="removeAnexo({{$anexo->id}}); return false;"
            >
                <i class="fas fa-trash-alt" aria-hidden="true"></i>
            </a>
        </div>
    @endforeach

    <div class="col-lg px-0">
        <div id="novos-anexos"></div>
            <span class="font-weight-normal">Adicionar anexo</span> 
            <input id="count-new-attachment" value=0 type="hidden" disabled>
            <a class="btn btn-link btn-sm text-dark text-decoration-none" id="btn-addAttachment" 
                href="#" role="button" aria-label="Adicionar novo anexo" title="Adicionar novo anexo">
                <i class="fas fa-plus-circle" aria-hidden="true"></i>
            </a>

            <script>
                function removeAnexo(id){
                    document.getElementById("anexo-"+id).remove();
                }
            </script>
        </div>
    </div>
</div>
        

<div class="row custom-form-group justify-content-center">
    <div class="col-sm-6 text-center text-sm-right my-1">
        <button type="submit" class="btn btn-outline-dark" data-submit-guard>
            {{ $buttonText }}
        </button>
    </div>
    <div class="col-sm-6 text-center text-sm-left my-1">
        <a class="btn btn-outline-dark"
            href="{{ route('events.index') }}"
        >
            Cancelar
        </a>
    </div>
</div>