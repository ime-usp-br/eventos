<?php

/*
|--------------------------------------------------------------------------
| Ponte temporária para o aviso de privacidade (ETP-022)
|--------------------------------------------------------------------------
|
| O framework resolve o diretório de traduções para `resources/lang` porque
| ele existe neste repositório. A fonte canônica do aviso está em
| `lang/pt_BR/privacy.php`; esta ponte garante o carregamento efetivo até a
| `ETP-026`, que unifica o caminho de locale em `lang/`.
|
*/

return require base_path('lang/pt_BR/privacy.php');
