# ESPECIFICAÇÃO NORMATIVA VIGENTE — Eventos IME

## Cabeçalho de Vigência

- **Último ciclo consolidado:** Ciclo 01
- **Data de consolidação:** 2026-11-29 20:48:48
- **Deliberação de origem deste ciclo:** `docs/auditoria/consolidado/deliberacao-ciclo-01.md`
- **Escopo da reforma deste ciclo:** 23 `DOS-xxx` (15 deliberações de política, 0 diretrizes homologadas, 8 correções técnicas unânimes); atualização para PHP 8.5/Laravel 13 por etapas, com patches de segurança e preservação de fluxos prioritários, contratos e dados.
- **Regras ativas:** 5 INV, 24 RGN, 10 DTC e 24 CTN ativos.
- **Itens pendentes fora da vigência:** `DOS-016` a `DOS-029` aguardam homologação técnica em lote e não geram regra vigente neste ciclo.

## 1. Invariantes Canônicas Globais (`INV-001` a `INV-005`)

### INV-001 — Runtime e framework alvo do programa de atualização

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O programa de atualização tem PHP 8.5 e Laravel 13 como versões-alvo finais, executado em etapas com versões intermediárias testáveis.
- **Gatilhos e pré-condições:** Qualquer atividade de atualização, build ou implantação do sistema.
- **Comportamento obrigatório:** Adotar sequência faseada; cada etapa deve ter critério de saída verificável; PHP 8.4 só pode ser usado como etapa de separação de variáveis quando a matriz de extensões exigir.
- **Vedações:** Declarar a atualização concluída sem PHP 8.5 e Laravel 13; desligar a verificação de plataforma para forçar instalação; tratar versão intermediária como destino final.
- **DOS de origem:** `DOS-001`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`, `Dockerfile`, `docs/deploy/README.md`

### INV-002 — Preservação dos fluxos prioritários e dos contratos públicos

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** "Compatível" significa instala, inicializa, preserva os fluxos P1 e recebe patches da linha suportada; nenhuma etapa do programa pode quebrar login, inscrição, evento, defesa, importação, API pública ou notificações.
- **Gatilhos e pré-condições:** Avaliação de qualquer dependência, versão ou etapa do upgrade.
- **Comportamento obrigatório:** Verificar os fluxos P1 e os contratos públicos em cada salto, antes de avançar.
- **Vedações:** Classificar como interno ou dispensável qualquer fluxo P1 para reduzir esforço de teste; aceitar quebra de contrato público sem teste e sem versão do consumidor.
- **DOS de origem:** `DOS-001`, `DOS-002`, `DOS-007`
- **Arquivos/componentes afetados:** `tests/`, `app/Http/Controllers/ApiController.php`, `routes/web.php`, shortcode WordPress

### INV-003 — Nenhuma distribuição sem decisão de licença

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O sistema é mantido para uso interno documentado e não pode ser distribuído nem ofertado de modo que configure distribuição enquanto a incompatibilidade entre a licença MIT declarada e as dependências GPL não for formalmente resolvida.
- **Gatilhos e pré-condições:** Qualquer intenção de distribuir, publicar ou ofertar o sistema como serviço.
- **Comportamento obrigatório:** Registrar o uso interno; submeter a decisão de distribuição a parecer e a nova deliberação antes de qualquer publicação ou oferta.
- **Vedações:** Distribuir ou ofertar como serviço sem decisão registrada; relicenciar ou substituir bibliotecas sem aprovação formal.
- **DOS de origem:** `DOS-004`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`

### INV-004 — Minimização e ciclo de vida de dados pessoais

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Dados pessoais coletados pela inscrição pública devem ter finalidade e base legal documentadas, minimização de campos, prazo de retenção e mecanismo de atendimento a pedidos de acesso e exclusão.
- **Gatilhos e pré-condições:** Coleta, armazenamento, exportação, anonimização ou descarte de dados pessoais.
- **Comportamento obrigatório:** Aplicar retenção e descarte por entidade, com trilha de DSAR e SLA, abrangendo registros, anexos, logs, filas e backups.
- **Vedações:** Retenção indefinida sem justificativa; coleta sem aviso; exclusão que deixe dependentes órfãos.
- **DOS de origem:** `DOS-010`, `DOS-011`
- **Arquivos/componentes afetados:** `registrations`, `users`, `attachments`, `defenses`, `theses`, backups, `resources/views/registration/create.blade.php`

### INV-005 — Integração Google Calendar descontinuada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A integração com o Google Calendar é descontinuada e não pode permanecer ativa como fonte de escrita ou de credencial no sistema.
- **Gatilhos e pré-condições:** Qualquer rota, job, model ou credencial relacionada ao Google Calendar.
- **Comportamento obrigatório:** Impedir novas conexões, revogar tokens existentes e remover a exposição pública do fluxo OAuth.
- **Vedações:** Manter `/google/login` ou `/google/callback` públicos; manter refresh token ativo em texto claro; reativar a integração sem nova deliberação.
- **DOS de origem:** `DOS-008`
- **Arquivos/componentes afetados:** `app/Http/Controllers/GoogleController.php`, `app/Models/GoogleCalendar.php`, `routes/web.php`, migration `2022_11_22_164433`

## 2. Regras Normativas Vigentes (`RGN-001` a `RGN-024`)

### RGN-001 — Estratégia de atualização faseada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A atualização será executada em etapas, com versões intermediárias testáveis e uma linha de base por salto, até PHP 8.5 e Laravel 13.
- **Gatilhos e pré-condições:** Início e execução do programa de atualização.
- **Comportamento obrigatório:** Criar etapas com critério de saída; isolar regressões por salto; validar fluxos externos antes do salto seguinte.
- **Vedações:** Salto único e direto para a versão final; manutenção de duas aplicações em paralelo; abandono de etapa intermediária em versão sem suporte.
- **DOS de origem:** `DOS-001`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`, `Dockerfile`, `docs/deploy/README.md`

### RGN-002 — Definição normativa de "compatível" e "corrigido"

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** "Compatível" significa que o pacote instala, inicializa, preserva os fluxos P1 e recebe patches da linha suportada; "corrigido" significa a última patch da major compatível com Laravel 13, sem dependência abandonada.
- **Gatilhos e pré-condições:** Avaliação e aceite de qualquer dependência no programa de atualização.
- **Comportamento obrigatório:** Aplicar as duas definições de forma verificável na matriz de dependências e no critério de pronto.
- **Vedações:** Declarar "corrigido" um pacote sem patch disponível ou com dependência abandonada; declarar "compatível" um pacote que não inicializa ou quebra fluxo P1.
- **DOS de origem:** `DOS-001`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`

### RGN-003 — Escopo mínimo de testes de aceitação e critério de pronto

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O critério de pronto do upgrade exige testes de aceitação para os fluxos P1 (Opção A) e testes para os fluxos P2 (Opção B), incluindo teste de contrato JSON de `/api/defesas` e `/api/eventos`, teste de leitura de anexo/imagem e teste de envio de e-mail em ambiente controlado.
- **Gatilhos e pré-condições:** Declaração de conclusão de qualquer etapa ou do corte final.
- **Comportamento obrigatório:** Exercitar login, autorização, evento, inscrição, defesa, API, anexos e notificações; bloquear o pronto quando qualquer fluxo P1 falhar.
- **Vedações:** Substituir a suíte por checklist manual; declarar pronto sem os testes de contrato e de integração exigidos.
- **DOS de origem:** `DOS-002`
- **Arquivos/componentes afetados:** `tests/`, `phpunit.xml`, `.env.testing`, `docker-compose.test.yml`

### RGN-004 — Cutover com janela, backup e rollback

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O cutover será feito em janela programada, com backup de banco e storage, retenção da imagem N-1 e rollback por tag; o primeiro deploy do Laravel 13 usará canário ou azul/verde e haverá critério explícito de abortar.
- **Gatilhos e pré-condições:** Qualquer implantação de versão candidata ou corte do programa.
- **Comportamento obrigatório:** Ensaiar o procedimento em homologação; executar backup antes da mudança de schema; reter a imagem anterior; definir e comunicar o critério de abortar.
- **Vedações:** Deploy direto sem janela dedicada; migration sem backup; promoção de canário sem métricas confiáveis.
- **DOS de origem:** `DOS-003`
- **Arquivos/componentes afetados:** `docker/entrypoint.sh`, `docker-compose.yml`, `scripts/backup-db.sh`, `docs/deploy/README.md`

### RGN-005 — Uso interno e não distribuição sob licenças GPL

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O sistema é mantido para uso interno documentado, sem distribuição; a decisão sobre licença precede qualquer distribuição e não é substituída pelo upgrade técnico.
- **Gatilhos e pré-condições:** Qualquer mudança de uso, publicação ou oferta do sistema.
- **Comportamento obrigatório:** Documentar a restrição de uso interno e registrar a dependência de decisão formal para distribuição.
- **Vedações:** Distribuir, publicar ou ofertar como serviço sem parecer e deliberação; tratar o uso interno como autorização permanente e implícita para distribuir.
- **DOS de origem:** `DOS-004`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`

### RGN-006 — Ownership, pinagem e revisão das bibliotecas USP

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** As bibliotecas institucionais USP terão time interno responsável, versões fixadas em tags e revisão trimestral, com monitoramento de advisories.
- **Gatilhos e pré-condições:** Inclusão, atualização ou correção de biblioteca USP no projeto.
- **Comportamento obrigatório:** Nomear responsável, fixar tag, revisar trimestralmente e acompanhar correções de segurança.
- **Vedações:** Dependência em `dev-master` ou referência não determinística; fork sem owner; postergação indefinida de correção.
- **DOS de origem:** `DOS-005`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`, repositórios VCS USP

### RGN-007 — Congelamento do tema USP e aceitação de risco

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A cópia atual do tema USP é congelada, com o risco formalmente aceito em `RRS-001`, e não pode ser declarada compatível com Laravel 13 sem evidência.
- **Gatilhos e pré-condições:** Uso, atualização ou avaliação de compatibilidade do tema.
- **Comportamento obrigatório:** Manter a cópia estável e documentada; registrar que o tema não recebe patches; reavaliar a decisão se houver necessidade de correção de segurança.
- **Vedações:** Atualizar o tema silenciosamente; declarar compatibilidade ou suporte sem teste; tratar o congelamento como solução definitiva de segurança.
- **DOS de origem:** `DOS-006`
- **Arquivos/componentes afetados:** `composer.json`, `vendor/uspdev/laravel-usp-theme`, `resources/views/layouts/app.blade.php`

### RGN-008 — Contrato das APIs públicas congelado e testado

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O formato atual de `/api/defesas` e `/api/eventos` é congelado como contrato, coberto por teste de contrato, e o consumidor (shortcode WordPress) é versionado.
- **Gatilhos e pré-condições:** Alteração de serialização, campos, tipos, ordenação ou datas nas APIs públicas.
- **Comportamento obrigatório:** Congelar o payload antes do upgrade; criar teste de contrato; versionar o consumidor no repositório.
- **Vedações:** Alterar o payload sem teste e sem versão do consumidor; remover campo consumido; manter consumidor fora do controle de versão.
- **DOS de origem:** `DOS-007`
- **Arquivos/componentes afetados:** `app/Http/Controllers/ApiController.php`, `routes/web.php`, shortcode WordPress

### RGN-009 — Descontinuação da integração Google Calendar

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A integração com o Google Calendar é descontinuada, com bloqueio de novas conexões, revogação dos tokens existentes e remoção da exposição pública do fluxo OAuth.
- **Gatilhos e pré-condições:** Rotas, jobs, models ou credenciais da integração Google.
- **Comportamento obrigatório:** Remover ou bloquear o fluxo de autorização; revogar tokens; tratar os dados legados conforme a política de retenção.
- **Vedações:** Manter rotas públicas de OAuth; manter refresh token ativo; recriar a integração informalmente.
- **DOS de origem:** `DOS-008`
- **Arquivos/componentes afetados:** `app/Http/Controllers/GoogleController.php`, `app/Models/GoogleCalendar.php`, `routes/web.php`, migration `2022_11_22_164433`

### RGN-010 — Importação do Replicado como comando com resiliência

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A importação de defesas do Replicado será um comando agendado com lock, timeout, retry e alerta, mantendo a rota manual apenas como fallback.
- **Gatilhos e pré-condições:** Execução agendada ou manual da importação.
- **Comportamento obrigatório:** Impedir execução sobreposta; aplicar timeout e retry; emitir alerta em falha; manter o fallback manual disponível.
- **Vedações:** Chamada estática a método não estático; importação sem lock; falha silenciosa sem alerta.
- **DOS de origem:** `DOS-009`
- **Arquivos/componentes afetados:** `app/Console/Kernel.php`, `app/Http/Controllers/DefenseController.php`, `vendor/uspdev/replicado`

### RGN-011 — Retenção, descarte, anonimização e DSAR

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Inscrições e anexos seguem expurgo automatizado após o evento; dados acadêmicos com guarda necessária seguem anonimização após prazo; pedidos de acesso e exclusão são atendidos por DSAR com trilha e SLA.
- **Gatilhos e pré-condições:** Fim do evento, expiração de prazo de guarda ou recebimento de pedido de titular.
- **Comportamento obrigatório:** Aplicar critério por entidade; cobrir dependentes na exclusão; incluir logs, filas, backups e Google Calendar no escopo do DSAR.
- **Vedações:** Retenção indefinida sem justificativa; exclusão parcial que deixe órfãos; anonimização reversível por combinação de campos.
- **DOS de origem:** `DOS-010`
- **Arquivos/componentes afetados:** `registrations`, `users`, `attachments`, `defenses`, `theses`, backups

### RGN-012 — Base legal, aviso e minimização da inscrição pública

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A inscrição pública mantém os campos operacionalmente necessários com aviso de privacidade e base legal documentada; campos são minimizados e o consentimento versionado é usado apenas nas finalidades que dele dependam.
- **Gatilhos e pré-condições:** Exibição do formulário público e coleta de dados de inscrição.
- **Comportamento obrigatório:** Exibir aviso aprovado; documentar a finalidade e a necessidade de cada campo; adotar revogação quando houver consentimento.
- **Vedações:** Coletar sem aviso; usar consentimento como base universal para finalidades que não o comportam; manter campo sem necessidade demonstrada.
- **DOS de origem:** `DOS-011`
- **Arquivos/componentes afetados:** `resources/views/registration/create.blade.php`, `app/Http/Requests/StoreRegistrationRequest.php`, `registrations`

### RGN-013 — Divulgação pública de dados acadêmicos

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A divulgação pública de defesas, nomes e dados acadêmicos mantém os campos atuais com aviso e base legal documentada, com o risco correspondente aceito em `RRS-003`.
- **Gatilhos e pré-condições:** Consulta a `/api/defesas`, `/tv/defesas` ou qualquer superfície pública de dados acadêmicos.
- **Comportamento obrigatório:** Manter o aviso e a base legal documentados; registrar a exposição aceita; impedir ampliação de campos sem base.
- **Vedações:** Ampliar campos públicos sem base legal; publicar sem aviso; remover campos silenciosamente sem tratar o contrato.
- **DOS de origem:** `DOS-012`
- **Arquivos/componentes afetados:** `app/Http/Controllers/ApiController.php`, `app/Models/Student.php`, `app/Models/Advisor.php`, `app/Models/CommitteeMember.php`, `routes/web.php`

### RGN-014 — Impersonação controlada e atribuição de papel auditável

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A impersonação é mantida com justificativa, escopo, expiração, log persistente e comunicação ao titular; a atribuição automática de papel é idempotente, explicável e contestável.
- **Gatilhos e pré-condições:** Início de impersonação ou atribuição automática de papel.
- **Comportamento obrigatório:** Registrar justificativa e escopo; limitar a duração; persistir a trilha; comunicar o titular; permitir contestação da atribuição de papel.
- **Vedações:** Impersonação registrada apenas em sessão; papel automático inexplicável ou não contestável; trilha acessível a quem não deveria.
- **DOS de origem:** `DOS-013`
- **Arquivos/componentes afetados:** `app/Models/User.php`, `routes/web.php`, `RolesAndPermissionsSeeder`

### RGN-015 — Idioma oficial e caminho de traduções

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O pt-BR é o único idioma oficial; as traduções residem em `lang/` e a aplicação usa `locale=pt_BR`, com revisão das chaves efetivamente usadas.
- **Gatilhos e pré-condições:** Exibição de mensagens de validação, autenticação ou interface.
- **Comportamento obrigatório:** Mover as traduções para o caminho suportado; definir `locale=pt_BR`; revisar chaves para evitar retorno ao inglês.
- **Vedações:** Manter `resources/lang` como caminho principal; mensagens fixas no código como substituto de tradução; locale `en`.
- **DOS de origem:** `DOS-014`
- **Arquivos/componentes afetados:** `config/app.php`, `resources/lang`, `lang/`, views

### RGN-016 — Acessibilidade nos fluxos críticos

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Os fluxos críticos (login/logout, eventos, defesas, inscrição e usuários) devem atender ao nível A/AA no upgrade; os demais fluxos seguem correção faseada com dívida documentada e prazo.
- **Gatilhos e pré-condições:** Entrega de tela ou fluxo dos conjuntos crítico e não crítico.
- **Comportamento obrigatório:** Garantir operação por teclado, nome/função/valor, identificação de erro, rótulos, skip link e pausa de conteúdo móvel nos fluxos críticos; documentar dívida e prazo no restante.
- **Vedações:** Postergar barreiras dos fluxos críticos; declarar conformidade sem teste com tecnologia assistiva; deixar a dívida sem prazo.
- **DOS de origem:** `DOS-015`
- **Arquivos/componentes afetados:** `resources/views/layouts/app.blade.php`, `resources/views/events/index.blade.php`, formulários, TV

### RGN-017 — Validação centralizada e repopulação de formulários

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A validação é centralizada no `FormRequest`, com e-mail válido, exigência de ao menos RG ou passaporte e limites de coluna, refletida no cliente; os campos são repopulados com `value="{{ old(...) }}"`.
- **Gatilhos e pré-condições:** Submissão e reexibição de formulários após erro de validação.
- **Comportamento obrigatório:** Alinhar validação de servidor e cliente; corrigir todas as ocorrências de `value={{ old(...) }}` para a forma com aspas.
- **Vedações:** Divergência entre validação client-side e servidor; repopulação quebrada por ausência de aspas.
- **DOS de origem:** `DOS-030`
- **Arquivos/componentes afetados:** `resources/views/registration/create.blade.php`, `app/Http/Requests/StoreRegistrationRequest.php`

### RGN-018 — Trava de duplo envio e confirmação destrutiva

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Todos os formulários bloqueiam envio repetido, desabilitando o botão durante o envio; ações destrutivas exigem confirmação acessível que informe os efeitos em agenda e anexos.
- **Gatilhos e pré-condições:** Submissão de formulário ou acionamento de invalidar/excluir.
- **Comportamento obrigatório:** Implementar estado in-flight; impedir segundo envio; apresentar confirmação com efeitos.
- **Vedações:** Permitir duplo envio; invalidar ou excluir sem confirmação; usar confirmação nativa que omita efeitos em agenda e anexos.
- **DOS de origem:** `DOS-031`
- **Arquivos/componentes afetados:** formulários de evento/defesa/usuário, `resources/views/events/index.blade.php`, `app/Http/Controllers/EventController.php`

### RGN-019 — Views de erro e mensagens de negócio

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** As respostas 403, 404 e 500 usam views próprias em pt-BR, com mensagem específica para inscrição fora do prazo e slug inválido, mantendo consistência visual no upgrade.
- **Gatilhos e pré-condições:** Erro de autorização, recurso inexistente, falha interna, inscrição fora do prazo ou slug inválido.
- **Comportamento obrigatório:** Criar as views em `resources/views/errors/`; manter consistência visual; informar motivo e próximo passo.
- **Vedações:** Depender da página padrão do framework; exibir erro genérico para regra de negócio conhecida.
- **DOS de origem:** `DOS-032`
- **Arquivos/componentes afetados:** `resources/views/errors/`, `app/Http/Controllers/RegistrationController.php`, `app/Http/Controllers/EventController.php`

### RGN-020 — Defeitos de modelo, tipagem e URL de anexo

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Devem ser corrigidos `Thesis::aluno()` para retornar a relação, o alinhamento entre `agendaID` e `agendaId`, o armazenamento de caminho relativo de anexo, a substituição de `PDO::MYSQL_ATTR_SSL_CA` por `Pdo\Mysql::ATTR_SSL_CA` quando aplicável e o alargamento/criptografia da coluna de token.
- **Gatilhos e pré-condições:** Manutenção dos componentes citados e execução do upgrade.
- **Comportamento obrigatório:** Corrigir os defeitos na Fase 3, verificando o comportamento de relação, nomenclatura, URL e conexão.
- **Vedações:** Manter URL absoluta de anexo; manter constante depreciada; manter inconsistência de nomenclatura.
- **DOS de origem:** `DOS-033`
- **Arquivos/componentes afetados:** `app/Models/Thesis.php`, `app/Http/Controllers/GoogleController.php`, `app/Models/GoogleCalendar.php`, `app/Http/Controllers/AttachmentController.php`, `config/database.php`

### RGN-021 — Eliminação de asserções tautológicas e configuração enganosa

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A suíte não pode conter `assertTrue(true)` nem `RefreshDatabase` não utilizado, e a execução de testes deve estar documentada no README.
- **Gatilhos e pré-condições:** Manutenção da suíte de testes e da documentação de execução.
- **Comportamento obrigatório:** Remover asserções tautológicas e imports não usados; documentar a execução de testes.
- **Vedações:** Manter teste que não exercita comportamento; documentar execução inexistente.
- **DOS de origem:** `DOS-034`
- **Arquivos/componentes afetados:** `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, `README.md`

### RGN-022 — Documentação fiel e checks verificáveis

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A documentação deve descrever o sistema real, sem boilerplate ou badges de pipeline inexistente; o `prod-check.sh` deve validar versão, CVE e SBOM ou declarar explicitamente o que não valida.
- **Gatilhos e pré-condições:** Atualização de README, scripts de prontidão, configuração de CI ou Dockerfile.
- **Comportamento obrigatório:** Substituir conteúdo boilerplate; remover badges sem pipeline; alinhar `prod-check.sh`, `.styleci.yml` e comentários do Dockerfile à realidade.
- **Vedações:** Declarar prontidão sem validação; manter badge ou comentário que afirme verificação inexistente.
- **DOS de origem:** `DOS-035`
- **Arquivos/componentes afetados:** `README.md`, `scripts/prod-check.sh`, `.styleci.yml`, `Dockerfile`

### RGN-023 — Não persistência de PII em sessão não criptografada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Dados pessoais de inscrição não podem ser persistidos em sessão não criptografada; a repopulação usa retenção mínima ou sessão criptografada, com limpeza após o uso.
- **Gatilhos e pré-condições:** Erro de validação ou reexibição do formulário de inscrição.
- **Comportamento obrigatório:** Limitar a retenção do old input ao necessário; usar sessão criptografada quando houver persistência; limpar após o uso.
- **Vedações:** Gravar PII de inscrição em sessão em claro; manter dados em sessão após o uso.
- **DOS de origem:** `DOS-036`
- **Arquivos/componentes afetados:** `app/Http/Controllers/RegistrationController.php`, sessão, views

### RGN-024 — Cabeçalhos de segurança no proxy

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O proxy deve emitir CSP compatível, HSTS, `X-Content-Type-Options`, `Referrer-Policy` e `X-Frame-Options`/`frame-ancestors`, validados com o NPM.
- **Gatilhos e pré-condições:** Configuração e validação do nginx/proxy reverso.
- **Comportamento obrigatório:** Adicionar os cabeçalhos e validar a resposta do proxy.
- **Vedações:** Publicar sem CSP/HSTS; validar apenas na aplicação e não no proxy.
- **DOS de origem:** `DOS-037`
- **Arquivos/componentes afetados:** nginx, `docker/nginx`, configuração do proxy

## 3. Diretrizes Técnicas e Arquiteturais Invariantes (`DTC-001` a `DTC-010`)

### DTC-001 — PHP 8.4 apenas como etapa condicional de separação

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Usar PHP 8.4 somente como etapa de separação de variáveis, quando a matriz de extensões exigir, mantendo PHP 8.5 como alvo final.
- **Justificativa:** A matriz de extensões (notadamente `pdo_dblib`/FreeTDS) pode exigir uma etapa intermediária; a etapa não substitui o destino final.
- **Vedações:** Adotar PHP 8.4 como versão final; usar a etapa intermediária como justificativa para postergar o alvo.
- **DOS de origem:** `DOS-001`
- **Arquivos/componentes afetados:** `Dockerfile`, `composer.json`, `composer.lock`

### DTC-002 — Testes de contrato JSON e e-mail em ambiente controlado

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Implementar teste de contrato JSON de `/api/defesas` e `/api/eventos`, teste de leitura de anexo/imagem e teste de envio de e-mail em ambiente controlado.
- **Justificativa:** Os contratos externos e a leitura de arquivos são os pontos de maior risco de quebra silenciosa no upgrade.
- **Vedações:** Substituir esses testes por verificação manual; usar e-mail real em teste.
- **DOS de origem:** `DOS-002`
- **Arquivos/componentes afetados:** `tests/`, `app/Http/Controllers/ApiController.php`, `routes/web.php`

### DTC-003 — Ensaio de restore, retenção da imagem N-1 e critério de abortar

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Ensaiar o restore em homologação, reter a imagem N-1 e definir critério explícito de abortar antes do cutover.
- **Justificativa:** Backup sem restore testado não constitui caminho de volta; a imagem anterior é o rollback mais rápido.
- **Vedações:** Considerar backup válido sem restore; promover sem critério de abortar.
- **DOS de origem:** `DOS-003`
- **Arquivos/componentes afetados:** `docker/entrypoint.sh`, `docker-compose.yml`, `scripts/backup-db.sh`, `docs/deploy/README.md`

### DTC-004 — Pinagem por tag e revisão trimestral com advisories

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Fixar versões em tags e executar revisão trimestral com monitoramento de advisories das bibliotecas institucionais.
- **Justificativa:** A pinagem elimina a não determinização e a revisão periódica mantém a promessa de patches auditável.
- **Vedações:** Referências móveis (`dev-master`); revisão sem registro de acompanhamento.
- **DOS de origem:** `DOS-005`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`

### DTC-005 — Congelamento do payload e versionamento do consumidor

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Congelar o payload público antes do upgrade e versionar o shortcode WordPress no repositório.
- **Justificativa:** O consumidor externo não versionado é o ponto cego do contrato público.
- **Vedações:** Iniciar o upgrade sem baseline do payload; manter consumidor fora do controle de versão.
- **DOS de origem:** `DOS-007`
- **Arquivos/componentes afetados:** `app/Http/Controllers/ApiController.php`, `routes/web.php`, shortcode WordPress

### DTC-006 — Importação com `withoutOverlapping`/`onOneServer` e fallback manual

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Configurar o comando de importação com `withoutOverlapping`/`onOneServer`, timeout, retry e alerta, preservando a rota manual como fallback.
- **Justificativa:** A ausência de coordenação permite sobreposição e falha silenciosa na importação agendada.
- **Vedações:** Agendamento sem coordenação; importação que encerra o processo sem alerta.
- **DOS de origem:** `DOS-009`
- **Arquivos/componentes afetados:** `app/Console/Kernel.php`, `app/Http/Controllers/DefenseController.php`, `vendor/uspdev/replicado`

### DTC-007 — Política por entidade de descarte/anonimização e DSAR

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Definir política de descarte/anonimização por entidade e DSAR com trilha e SLA, incluindo logs, filas, backups e Google Calendar.
- **Justificativa:** A ausência de critério por entidade impede atender exclusão sem destruir guarda acadêmica necessária.
- **Vedações:** Política única e genérica; DSAR limitado ao banco principal.
- **DOS de origem:** `DOS-010`
- **Arquivos/componentes afetados:** `registrations`, `users`, `attachments`, `defenses`, `theses`, backups

### DTC-008 — Impersonação com controles de escopo e expiração

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Implementar impersonação com justificativa, escopo, expiração, log persistente e comunicação ao titular; atribuição de papel idempotente e contestável.
- **Justificativa:** A trilha apenas em sessão não permite responsabilização nem explicação ao usuário.
- **Vedações:** Impersonação sem expiração; log volátil; papel automático sem contestação.
- **DOS de origem:** `DOS-013`
- **Arquivos/componentes afetados:** `app/Models/User.php`, `routes/web.php`, `RolesAndPermissionsSeeder`

### DTC-009 — `locale=pt_BR`, `lang/` e revisão de chaves

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Definir `locale=pt_BR`, mover as traduções para `lang/` e revisar as chaves efetivamente usadas.
- **Justificativa:** O caminho `resources/lang` deixa de ser o padrão no Laravel 13 e o locale `en` produz mensagens em inglês.
- **Vedações:** Manter `fallback_locale=en`; traduções incompletas sem revisão.
- **DOS de origem:** `DOS-014`
- **Arquivos/componentes afetados:** `config/app.php`, `resources/lang`, `lang/`, views

### DTC-010 — Critério de acessibilidade A/AA por fluxo crítico

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Definir critério verificável de conformidade A/AA por fluxo crítico, com teste por tecnologia assistiva.
- **Justificativa:** Correções superficiais sem teste não comprovam conformidade e mantêm barreiras.
- **Vedações:** Declarar conformidade sem teste; corrigir apenas a aparência.
- **DOS de origem:** `DOS-015`
- **Arquivos/componentes afetados:** `resources/views/layouts/app.blade.php`, `resources/views/events/index.blade.php`, formulários, TV

## 4. Casos de Teste Normativos Obrigatórios (`CTN-001` a `CTN-024`)

### CTN-001 — Avanço apenas com critério de saída por etapa

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-001`
- **Dado:** O programa de atualização em execução por etapas.
- **Quando:** Uma etapa for concluída.
- **Então:** A etapa seguinte só inicia com critério de saída verde e linha de base registrada.

### CTN-002 — Classificação de compatibilidade e correção

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-002`
- **Dado:** Um pacote candidato do upgrade.
- **Quando:** For classificado como compatível ou corrigido.
- **Então:** "Compatível" exige instalação, inicialização, preservação de fluxo P1 e patches; "corrigido" exige última patch da major compatível sem dependência abandonada.

### CTN-003 — Critério de pronto bloqueante

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-003`
- **Dado:** O corte do upgrade com a suíte de aceitação disponível.
- **Quando:** A suíte for executada.
- **Então:** Login, autorização, evento, inscrição, defesa, API, anexos e e-mail são exercitados e falha em fluxo P1 impede declarar pronto.

### CTN-004 — Cutover com backup, imagem anterior e aborto

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-004`
- **Dado:** Uma versão candidata pronta para cutover.
- **Quando:** O cutover for iniciado.
- **Então:** Existem backup de banco e storage, imagem N-1 retida, restore ensaiado e critério de abortar definido.

### CTN-005 — Uso interno e decisão de licença

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-005`
- **Dado:** Uma intenção de distribuir ou ofertar o sistema.
- **Quando:** A distribuição for avaliada.
- **Então:** Há registro de uso interno ou decisão formal de relicença/substituição antes de qualquer distribuição.

### CTN-006 — Bibliotecas USP pinadas e com responsável

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-006`
- **Dado:** O build Composer do projeto.
- **Quando:** As dependências forem resolvidas.
- **Então:** As bibliotecas USP estão em tags fixas, com owner e revisão trimestral registrados.

### CTN-007 — Tema congelado sem declaração de compatibilidade

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-007`
- **Dado:** A cópia atual do tema USP.
- **Quando:** A compatibilidade for avaliada ou o layout renderizado.
- **Então:** O congelamento está registrado, o risco `RRS-001` está aceito e não há declaração de compatibilidade sem evidência.

### CTN-008 — Contrato público preservado

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-008`
- **Dado:** O baseline congelado de `/api/defesas` e `/api/eventos`.
- **Quando:** O teste de contrato for executado.
- **Então:** Campos, tipos e ordenação correspondem ao baseline e qualquer divergência bloqueia a etapa.

### CTN-009 — Integração Google descontinuada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-009`
- **Dado:** A decisão de descontinuar a integração.
- **Quando:** Um cliente acessar `/google/login` ou `/google/callback`.
- **Então:** O fluxo não inicia conexão e os tokens existentes estão revogados.

### CTN-010 — Importação resiliente e sem sobreposição

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-010`
- **Dado:** O comando de importação agendado.
- **Quando:** Duas execuções concorrerem ou o Replicado falhar.
- **Então:** O lock impede sobreposição, timeout e retry atuam, a falha gera alerta e a rota manual permanece como fallback.

### CTN-011 — DSAR com trilha e escopo completo

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-011`
- **Dado:** Um pedido de acesso ou exclusão de titular.
- **Quando:** O DSAR for executado.
- **Então:** Há trilha e SLA, e o tratamento cobre registros, anexos, logs, filas, backups e Google Calendar.

### CTN-012 — Aviso e minimização na inscrição

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-012`
- **Dado:** O formulário público de inscrição.
- **Quando:** For exibido ao titular.
- **Então:** Aviso de privacidade e base legal são apresentados e somente os campos necessários são coletados.

### CTN-013 — Divulgação pública com base documentada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-013`
- **Dado:** As superfícies públicas `/api/defesas` e `/tv/defesas`.
- **Quando:** Forem consultadas.
- **Então:** Os campos públicos mantidos correspondem à decisão e o aviso/base legal está documentado.

### CTN-014 — Impersonação auditável

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-014`
- **Dado:** Uma sessão de impersonação.
- **Quando:** For iniciada e encerrada.
- **Então:** Existem justificativa, escopo, expiração, log persistente e comunicação ao titular, e o papel automático é explicável e contestável.

### CTN-015 — Mensagens em pt-BR no caminho suportado

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-015`
- **Dado:** Um fluxo de validação ou autenticação.
- **Quando:** Uma mensagem for exibida.
- **Então:** A mensagem está em pt-BR, carregada de `lang/`, com `locale=pt_BR`.

### CTN-016 — Fluxos críticos acessíveis

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-016`
- **Dado:** Os fluxos críticos de login/logout, eventos, defesas, inscrição e usuários.
- **Quando:** Operados apenas por teclado e leitor de tela.
- **Então:** As tarefas são concluíveis e os erros são anunciados.

### CTN-017 — Validação e repopulação alinhadas

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-017`
- **Dado:** O formulário de inscrição com dados inválidos.
- **Quando:** For submetido.
- **Então:** O `FormRequest` rejeita, o cliente reflete a mesma regra e os valores são repopulados com aspas corretas.

### CTN-018 — Bloqueio de duplo envio e confirmação

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-018`
- **Dado:** Um formulário de evento, defesa ou usuário.
- **Quando:** For submetido duas vezes ou uma ação destrutiva for acionada.
- **Então:** O segundo envio é bloqueado e a confirmação informa os efeitos em agenda e anexos.

### CTN-019 — Views de erro específicas

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-019`
- **Dado:** Slug inválido ou inscrição fora do prazo.
- **Quando:** O erro ocorrer.
- **Então:** A view 403/404/500 em pt-BR exibe mensagem específica e consistente com a aplicação.

### CTN-020 — Correções de modelo e tipagem

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-020`
- **Dado:** Os componentes `Thesis`, Google, anexos e conexão de banco.
- **Quando:** A relação, a nomenclatura, o caminho de anexo e a constante SSL forem exercitados.
- **Então:** `Thesis::aluno()` retorna a relação, `agendaID`/`agendaId` estão alinhados, o caminho é relativo e a constante é `Pdo\Mysql::ATTR_SSL_CA` quando aplicável.

### CTN-021 — Suíte sem asserções tautológicas

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-021`
- **Dado:** A suíte de testes e o README.
- **Quando:** A suíte for executada e a documentação consultada.
- **Então:** Não há `assertTrue(true)` nem `RefreshDatabase` não usado, e a execução de testes está documentada.

### CTN-022 — Documentação fiel e checks verificáveis

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-022`
- **Dado:** O README, o `prod-check.sh`, o `.styleci.yml` e o Dockerfile.
- **Quando:** A documentação e os checks de prontidão forem executados ou consultados.
- **Então:** O conteúdo descreve o sistema real, sem boilerplate ou badge sem pipeline, e o `prod-check.sh` valida versão/CVE/SBOM ou declara explicitamente o que não valida.

### CTN-023 — Ausência de PII em sessão em claro

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-023`
- **Dado:** Um erro de validação na inscrição.
- **Quando:** A sessão for inspecionada.
- **Então:** Não há PII em claro persistida além da retenção mínima e os dados são limpos após uso.

### CTN-024 — Cabeçalhos de segurança no proxy

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-024`
- **Dado:** Uma resposta HTTP do proxy reverso.
- **Quando:** Os cabeçalhos forem inspecionados.
- **Então:** A resposta contém CSP, HSTS, `X-Content-Type-Options`, `Referrer-Policy` e `X-Frame-Options`/`frame-ancestors`.

## 5. Riscos Residuais Ativos (`RRS-001` a `RRS-004`)

### RRS-001 — Tema USP congelado sem patches

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** A cópia congelada do tema USP não recebe correções nem é garantidamente compatível com Laravel 13, podendo afetar o layout de todas as telas.
- **Motivo da aceitação:** Decisão `[C]` da Opção de `DOS-006`, registrada em 2026-11-29 20:27:04 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Congelamento documentado, avaliação do layout no upgrade e reavaliação da decisão se surgir necessidade de correção de segurança.
- **DOS de origem:** `DOS-006`

### RRS-002 — Passivo GPL latente sob uso interno

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** O uso de dependências GPL em projeto declarado MIT permanece latente; uma mudança futura de uso pode configurar distribuição e exigir abertura do código.
- **Motivo da aceitação:** Decisão `[A]` da Opção de `DOS-004`, registrada em 2026-11-29 20:25:43 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Registro de uso interno, veto a distribuição sem decisão formal e reavaliação antes de qualquer publicação.
- **DOS de origem:** `DOS-004`

### RRS-003 — Exposição pública de campos acadêmicos mantidos

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** A divulgação pública mantém os campos atuais, incluindo o atributo `sexo`, sem necessidade demonstrada, sustentada por aviso e base legal.
- **Motivo da aceitação:** Decisão `[B]` da Opção de `DOS-012`, registrada em 2026-11-29 20:46:18 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Aviso de privacidade, base legal documentada (Opção `[B]` de `DOS-011`) e revisão de campos públicos.
- **DOS de origem:** `DOS-012`

### RRS-004 — Falhas de acessibilidade remanescentes fora dos fluxos críticos

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** Fluxos não críticos mantêm barreiras de acessibilidade até a correção faseada, com dívida documentada e prazo.
- **Motivo da aceitação:** Decisão combinada `[A]` para fluxos críticos e `[C]` para o restante, em `DOS-015`, registrada em 2026-11-29 20:48:13 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Dívida documentada com prazo, priorização por bloqueio de tarefa e teste por tecnologia assistiva nos fluxos críticos.
- **DOS de origem:** `DOS-015`
