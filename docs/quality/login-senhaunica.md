# Login pela Senha Única — limitação de teste

- **Fluxo:** `GET /login` → `Uspdev\SenhaunicaSocialite\Http\Controllers\SenhaunicaController::redirectToProvider` → provider OAuth da Senha Única.
- **Callback:** `GET /callback` depende de credenciais reais (`SENHAUNICA_KEY`, `SENHAUNICA_SECRET`, `SENHAUNICA_CALLBACK_ID`) e de um usuário autenticado no provedor USP.

## O que a suíte de aceitação cobre

- Contrato da rota de redirecionamento: `tests/Feature/Auth/AccessControlTest.php` verifica que `GET /login` delega ao driver `senhaunica` e devolve o redirecionamento do provedor. O driver externo é substituído por um duplo de teste; nenhuma chamada real à Senha Única é feita.
- Autorização das rotas internas: visitante é redirecionado para `/login`, usuário sem papel/permissão recebe `403` e papéis autorizados acessam as telas.

## O que a suíte não cobre

- O callback OAuth real (`GET /callback`): não há mock controlado do retorno da Senha Única nesta etapa. Testes de login real contra a Senha Única não fazem parte do escopo e não são declarados como cobertos.
- A criação/atualização do usuário local a partir do payload OAuth, incluindo `setDefaultPermission()`.

A cobertura do callback só pode ser declarada quando houver um fake controlado do provedor que exercite o controller, a persistência do usuário e a sessão autenticada.
