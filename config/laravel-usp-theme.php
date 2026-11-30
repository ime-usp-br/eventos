<?php

# Tema USP congelado (ETP-007 / RGN-007 / RRS-001).
# Pacote fixado no commit ea1b3df76a84602f631dc1c77221f48759618b88 do fork
# ayrtonnotrya/laravel-usp-theme (versão 2022.11.28), sem patches.
# Não declarar compatibilidade com Laravel 13 sem evidência.
# Registro: docs/governance/tema-usp-congelado.md

$admin = [

];

$submenu2 = [

];

$menu = [

];

$right_menu = [

];


return [
    # valor default para a tag title, dentro da section title.
    # valor pode ser substituido pela aplicação.
    'title' => config('app.name'),

    # USP_THEME_SKIN deve ser colocado no .env da aplicação 
    'skin' => env('USP_THEME_SKIN', 'uspdev'),

    # chave da sessão. Troque em caso de colisão com outra variável de sessão.
    'session_key' => 'laravel-usp-theme',

    # usado na tag base, permite usar caminhos relativos nos menus e demais elementos html
    # na versão 1 era dashboard_url
    'app_url' => config('app.url'),

    # login e logout
    'logout_method' => 'POST',
    'logout_url' => 'logout',
    'login_url' => 'login',

    # menus
    'menu' => $menu,
    'right_menu' => $right_menu,
];
