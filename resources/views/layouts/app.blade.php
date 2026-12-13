@extends('laravel-usp-theme::master')

{{-- Tema USP congelado em 2022.11.28 (commit ea1b3df76a84602f631dc1c77221f48759618b88).
     Risco RRS-001 aceito; registro em docs/governance/tema-usp-congelado.md. --}}

@section('title') 
  @parent 
@endsection

@section('styles')
  @parent
    <link rel="stylesheet" href="{{ asset('css/app.css').'?version=2' }}" />
    <link rel="stylesheet" href="{{ asset('css/listmenu_v.css').'?version=2' }}" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-material-datetimepicker/2.7.1/css/bootstrap-material-datetimepicker.min.css" integrity="sha512-uLI05NEY4Yj4tbrsvcBHTcRJBT4gZaxENUHwjWMcLIK0xaVzpr4ScBA5Wc7dgw/wVTzKLGWsq0MeXQp0SkXpIQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
@endsection

@section('javascripts_bottom')
  @parent
    <script type="text/javascript">
      let baseURL = "{{ env('APP_URL') }}";
    </script>
    <script type="text/javascript" src="{{ asset('js/app.js').'?version=2' }}"></script>
    <script src="https://cdn.tiny.cloud/1/fluxyozlgidop2o9xx3484rluezjjiwtcodjylbuwavcfnjg/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-material-datetimepicker/2.7.1/js/bootstrap-material-datetimepicker.min.js" integrity="sha512-LRkOtikKE2LFHPWiWh0/bfFynswxRwCZ5O7PkXTVFPcprw376xfOemiEHEOmCCmiwS6eLFUh2fb+Gqxc0waTSg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <script>
        $( "#menulateral" ).menu();
    </script>

    {{-- Trava global de duplo envio (CTN-018/RGN-018). --}}
    <script>
        (function () {
            document.addEventListener('submit', function (event) {
                var form = event.target;

                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                if (event.defaultPrevented) {
                    return;
                }

                if (form.getAttribute('data-submitting') === 'true') {
                    event.preventDefault();
                    return;
                }

                form.setAttribute('data-submitting', 'true');

                var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"], button[data-submit-guard]');
                Array.prototype.forEach.call(buttons, function (button) {
                    button.disabled = true;
                    button.setAttribute('aria-disabled', 'true');
                });
            }, false);
        })();
    </script>
@endsection


@section('navigation')
<a class="skip-link" href="#main-content">Pular para o conteúdo principal</a>
@if(Auth::check())
  <nav id="layout_menu" aria-label="Menu de navegação principal">
      <ul id="menulateral" class="menulist mb-5">
          <li class="menuHeader">Acesso Restrito</li>
          <li>
              <a href="{{ route('home') }}">Página Inicial</a>
          </li>
          @can("editar usuario")
              <li>
                  <a href="{{ route('users.index') }}">Usuários</a>
                  <ul class="sub-menu-ul">
                      <li>
                          <a href="{{ route('users.loginas') }}">Logar Como</a>
                      </li>
                  </ul>
              </li>
          @endcan
        <li>
            <a href="{{ route('events.index') }}">Eventos</a>
        </li>
        @if(Auth::user()->hasRole(["Moderador", "Administrador", "Secretario da Pós-Graduação"]))
            <li>
                <a href="{{ route('defenses.index') }}">Defesas</a>
            </li>
        @endif
        <li>
            <form style="padding:0px;" action="{{ route('logout') }}" method="POST" id="logout_form2">
                @csrf
                <button type="submit" class="button-link" aria-label="Sair do sistema">Sair</button>
            </form>
        </li>
      </ul>
  </nav>
@endif
@endsection

@section('content')
    <div id="layout_conteudo">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" aria-live="assertive" aria-atomic="true">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flash-message" role="status" aria-live="polite" aria-atomic="true">
            @foreach (['danger', 'warning', 'success', 'info'] as $msg)
                @if(Session::has('alert-' . $msg))
                    <p class="alert alert-{{ $msg }}">{{ Session::get('alert-' . $msg) }}</p>
                    <?php Session::forget('alert-' . $msg) ?>
                @endif
            @endforeach
        </div>
    </div>
@endsection