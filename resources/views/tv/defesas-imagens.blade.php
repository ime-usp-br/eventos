<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>

        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>IME-USP</title>
        <link rel="icon" type="image/x-icon" href="assets/favicon.ico" />

        <!-- Google fonts-->

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Anybody&family=Inter&family=Mulish&family=Roboto+Mono:wght@400;700&display=swap"
            rel="stylesheet">

        <!-- Core theme CSS (includes Bootstrap)-->
        <link href="{{ asset('css/tv/bootstrap.min.css') }}" rel="stylesheet" />
        <link href="{{ asset('css/tv/styles.css').'?v=2' }}" rel="stylesheet" />

        <style>
            .tv-controle {
                position: fixed;
                top: 0.75rem;
                right: 0.75rem;
                z-index: 1080;
            }

            @media (prefers-reduced-motion: reduce) {
                .carousel-item {
                    transition: none !important;
                }

                .carousel-control-prev,
                .carousel-control-next {
                    transition: none !important;
                }
            }
        </style>


        <!-- JQuery -->
        <script src="{{ asset('js/tv/jquery-3.6.0.min.js') }}"></script>

        <!-- Bootstrap JS -->
        <script src="{{ asset('js/tv/bootstrap.bundle.min.js') }}"></script>

        <!-- scripts -->
        <script src="{{ asset('js/tv/scripts.js') }}"></script>
    </head>
    <body id="page-top">
        <div class="container-fluid p-0">
            <div class="alert alert-dark text-center m-0 rounded-0" role="note" id="aviso-divulgacao-publica">
                <p class="mb-0" style="font-size:14px;">
                    Este é um aviso de divulgação pública dos dados acadêmicos das defesas.
                    A base legal desta divulgação é o cumprimento de obrigação legal ou regulatória de registro
                    acadêmico (LGPD, art. 7º, II) e a execução de políticas públicas de educação e pesquisa
                    (art. 7º, III). Risco de exposição aceito em RRS-003.
                </p>
            </div>
        </div>
        <div class="container-fluid p-0" id="page">
            <main role="main" id="main-content" tabindex="-1">
            <div class="tv-controle">
                <button type="button"
                        id="tv-carousel-toggle"
                        class="btn btn-light"
                        aria-label="Pausar apresentação automática">
                    Pausar
                </button>
            </div>
            <div id="carouselExampleSlidesOnly" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    @php $first = true; @endphp
                    @foreach($defesas as $defesa)
                        <div class="{{ $first ? 'carousel-item active' : 'carousel-item' }}" data-bs-interval="15000">
                            @php $first = false; @endphp
                            <div class="row horizontal">
                                <h1 class="text-center text-white lateral-titulo">DEFESAS AGENDADAS</h1>
                            </div>

                            <div class="row p-5">
                                <table class="table table-striped">
                                    <tr>
                                        <th>Data</th>
                                        <th>Horário</th>
                                        <th>Local</th>
                                        <th>Candidato(a)</th>
                                        <th>Orientador(a)</th>
                                        <th>Nível</th>
                                        <th>Programa</th>
                                    </tr>
                                    @foreach($defesas as $defesa2)
                                        <tr>
                                            <td>{{$defesa2->data}}</td>
                                            <td>{{$defesa2->horario}}</td>
                                            <td>{{$defesa2->local->nome}}</td>
                                            <td>{{$defesa2->aluno->nome}}</td>
                                            @php $orientador = $defesa2->aluno->orientadores->where('tipo', 'Orientador')->first(); @endphp
                                            <td>{{ $orientador?->sexo == "M" ? "Prof. Dr. " : "Profa. Dra. " }}{{ $orientador?->nome }}</td>
                                            <td>{{$defesa2->nivel}}</td>
                                            <td>{{$defesa2->sigla}}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </div>

                            <img src="{{ asset('img/qrcode_defesas.png') }}" class="lateral-qrcode"
                                alt="QR Code com o endereço www.ime.usp.br/defesas" />
                            <p class="text-center">www.ime.usp.br/defesas</p>
                        </div>

                        <div class="carousel-item" data-bs-interval="17000">

                            <div class="row">
                                <div class="col-3 lateral">
                                    <p class="lateral-titulo">DEFESA DE {{$defesa->nivel}}</p>

                                    <p class="lateral-data">{{$defesa->data}}</p>

                                    <p class="lateral-hora">{{$defesa->horario}}</p>

                                    <p class="lateral-local-titulo">{{$defesa->local->nome}}</p>

                                    <img src="{{ asset('img/qrcode_defesas.png') }}" class="lateral-qrcode"
                                        alt="QR Code com o endereço www.ime.usp.br/defesas" />

                                    <p class="lateral-url">www.ime.usp.br/defesas</p>
                                </div>

                                <div class="col-9 corpo">
                                    <p class="txt-nome-autor">{{$defesa->aluno->nome}}</p>

                                    <p class="titulo-trabalho">{{$defesa->trabalho->titulo}}</p>

                                    <p class="txt-banca-titulo">Comissão julgadora</p>

                                    @php
                                        $presidente = $defesa->banca->membros->where('vinculo', 'Presidente')->first();
                                        $titulares = $defesa->banca->membros->where('staptp', true);

                                        if ($titulares->isNotEmpty()) {
                                            $titulares = $titulares->where('vinculo', '!=', 'Presidente');
                                        } else {
                                            $titulares = $defesa->banca->membros->where('vinculo', 'Titular');
                                        }
                                    @endphp

                                    <p class="txt-banca">{{ $presidente?->sexo == "M" ? "Prof. Dr. " : "Profa. Dra. " }}{{ $presidente?->nome }}{{ $presidente?->instituicao ? ", ".$presidente->instituicao->sigla : "" }}</p>

                                    @foreach($titulares as $titular)
                                        <p class="txt-banca">{{ $titular->sexo == "M" ? "Prof. Dr. " : "Profa. Dra. " }}{{ $titular->nome }}{{ $titular->instituicao ? ", ".$titular->instituicao->sigla : "" }}</p>
                                    @endforeach

                                    @if($defesa->programa == "Mestrado Profissional em Ensino de Matemática")
                                        <p class="txt-programa-titulo">{{$defesa->programa}}</p>
                                    @else
                                        <p class="txt-programa-titulo">Programa de Pós-Graduação em {{$defesa->programa}}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                    @foreach($imagens as $imagem)
                        <div class="{{ $first ? 'carousel-item active' : 'carousel-item' }}" data-bs-interval="30000">
                            @php $first = false; @endphp
                            <div class="row">
                                @if(explode(".",$imagem)[1] == "mp4")
                                    <video loop="true" autoplay="autoplay" controls muted
                                        aria-label="Vídeo de divulgação da TV">
                                        <source src="{{ asset('storage/tv/imagens/'.$imagem) }}" type="video/mp4" />
                                    </video>
                                @else
                                    <img src="{{ asset('storage/tv/imagens/'.$imagem) }}"
                                        alt="Imagem de divulgação da TV" style="max-height: 100%;">
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            </main>
            <div id="footer" style="display:none;">
                <div class="row">
                    <div class="col-1"></div>
                    <div class="col-3"><img src="img/assinatura.png" class="assinatura"></div>
                    <div class="col-4 info text-center">Sistema em testes<br>Fale conosco:
                        gt-comunica@ime.usp.br</div>
                    <div class="col-3 p-2" id="clock"></div>
                    <div class="col-1"></div>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var carouselElement = document.getElementById('carouselExampleSlidesOnly');
                var toggle = document.getElementById('tv-carousel-toggle');

                if (!carouselElement || !toggle || !window.bootstrap) {
                    return;
                }

                var carousel = bootstrap.Carousel.getOrCreateInstance(carouselElement, { ride: 'carousel' });
                var reduceMotion = window.matchMedia
                    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function setPaused(paused) {
                    toggle.dataset.paused = paused ? 'true' : 'false';
                    toggle.textContent = paused ? 'Retomar' : 'Pausar';
                    toggle.setAttribute(
                        'aria-label',
                        paused ? 'Retomar apresentação automática' : 'Pausar apresentação automática'
                    );
                }

                if (reduceMotion) {
                    carousel.pause();
                    setPaused(true);
                } else {
                    carousel.cycle();
                    setPaused(false);
                }

                toggle.addEventListener('click', function () {
                    if (toggle.dataset.paused === 'true') {
                        carousel.cycle();
                        toggle.dataset.paused = 'false';
                        setPaused(false);
                    } else {
                        carousel.pause();
                        toggle.dataset.paused = 'true';
                        setPaused(true);
                    }
                });
            })();
        </script>
    </body>
</html>

<script>
    $('#carouselExampleSlidesOnly').on('slide.bs.carousel', function (ev) {
        var target = ev.relatedTarget
        if($(target).find("video").length > 0){
            var video = $(target).find("video")[0];
            video.pause();
            video.currentTime = 0;
            video.load();
        }
    });
</script>