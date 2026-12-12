<div class="row custom-form-group justify-content-center">
    <div class="col-12 col-md-6 text-md-right">
        <label for="name">Nome *</label>
    </div>
    <div class="col-12 col-md-6">
        <input class="custom-form-control" type="text" name="name" id="name" style="max-width:400px;"
            required maxlength="255"
            value="{{ old('name', $user->name ?? '') }}"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
        />
    </div>
</div>

@error('name')
    <div class="row mb-2">
        <div class="col-4 d-none d-lg-block"></div>
        <div class="col-12 col-md-5">
            <div id="name-error" class="alert alert-danger rounded-0" role="alert">
                * Campo obrigatório.
            </div>
        </div>
    </div>
@enderror

<div class="row custom-form-group justify-content-center">
    <div class="col-12 col-md-6 text-md-right">
        <label for="email">E-mail *</label>
    </div>
    <div class="col-12 col-md-6">
        <input class="custom-form-control" type="email" name="email" style="max-width:400px;"
            id="email" required maxlength="255"
            value="{{ old('email', $user->email ?? '') }}"
            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
        />
    </div>
</div>


@error('email')
    <div class="row mb-2">
        <div class="col-4 d-none d-lg-block"></div>
        <div class="col-12 col-md-5">
            <div id="email-error" class="alert alert-danger rounded-0" role="alert">
                * Campo obrigatório.
            </div>
        </div>
    </div>
@enderror

<div class="row custom-form-group justify-content-center">
    <div class="col-12 col-md-6 text-md-right">
        <label id="roles-label">Perfis *</label>
    </div>
    <div class="col-12 col-md-6" role="group" aria-labelledby="roles-label">
        @php
            $selectedRoles = (array) old('roles', $user->roles->pluck('name')->all());
        @endphp
        @foreach ($roles as $role)
            <div>
                <input class="checkbox" type="checkbox" name="roles[]" id="check-box-{{$role->id}}" 
                value="{{ $role->name }}" {{ in_array($role->name, $selectedRoles, true) ? "checked" : "" }}
                @error('roles') aria-invalid="true" aria-describedby="roles-error" @enderror />
                <label for="check-box-{{$role->id}}">{{$role->name}}</label>
            </div>
        @endforeach 
    </div>
</div>


@error('roles')
    <div class="row mb-2">
        <div class="col-4 d-none d-lg-block"></div>
        <div class="col-12 col-md-5">
            <div id="roles-error" class="alert alert-danger rounded-0" role="alert">
                * Você deve escolher ao menos um perfil.
            </div>
        </div>
    </div>
@enderror


<div class="row custom-form-group justify-content-center">
    <div class="col-sm-6 text-center text-sm-right my-1">
        <button type="submit" class="btn btn-outline-dark" data-submit-guard>
            {{ $buttonText }}
        </button>
    </div>
    <div class="col-sm-6 text-center text-sm-left my-1">
        <a class="btn btn-outline-dark"
            href="{{ route('users.index') }}"
        >
            Cancelar
        </a>
    </div>
</div>