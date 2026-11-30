# Checklist CTN-016 — Acessibilidade dos fluxos críticos

- **Ciclo:** 01
- **Etapa:** ETP-027 (layout, navegação, logout e TV) e ETP-028 (formulários,
  tabelas e ações destrutivas)
- **Normas:** `CTN-016`, `DTC-010`, `RGN-016`, `RRS-004`
- **Data de registro:** 2026-11-30
- **Escopo automatizado desta etapa:** layout autenticado, logout da aplicação,
  tela pública da TV (`/tv/defesas`), formulários de inscrição/evento/defesa/
  usuário, tabela de usuários e ações de editar/excluir.
- **Escopo manual assistivo:** sessões com leitor de tela por fluxo crítico;
  execução a cargo da equipe de acessibilidade/QA (prazo em
  `docs/acessibilidade/divida-e-prazos.md`).

> Importante: este checklist registra a verificação automatizada concluída e o
> roteiro manual. **Não há declaração de conformidade plena** enquanto a sessão
> com tecnologia assistiva não for executada e datada (`DTC-010`).

## 1. Verificação automatizada (executada)

Fonte: `docs/auditoria/consolidado/execucao/ETP-027-volta-3-testes.log`.

| Item | Verificação | Resultado |
| --- | --- | --- |
| Skip link presente e aponta para o conteúdo | `assertSee('class="skip-link"')`, `assertSee('href="#main-content"')` | PASS |
| Landmark `main` com alvo focável | `assertSee('role="main"')`, `assertSee('id="main-content"')` | PASS |
| Landmark `main` fechado explicitamente (par balanceado) | `assertSee('</main>')` | PASS |
| Conteúdo da view filha aninhado dentro de `main` | `strpos` do marcador filho entre `<main` e `</main>` no HTML renderizado | PASS |
| Landmark `nav` rotulado | `assertSee('aria-label="Menu de navegação principal"')` | PASS |
| Logout é botão de formulário com nome acessível | `assertSee('aria-label="Sair do sistema"')`, `assertSee('type="submit"')`, `assertSee('>Sair</button>')` | PASS |
| TV tem controle de pausa rotulado | `assertSee('id="tv-carousel-toggle"')`, `assertSee('aria-label="Pausar apresentação automática"')` | PASS |
| TV respeita `prefers-reduced-motion` | `assertSee('prefers-reduced-motion')` | PASS |
| TV sincroniza estado de pausa (`dataset.paused`) | `assertSee("toggle.dataset.paused = paused ? 'true' : 'false';")` | PASS |
| Suíte completa | `make test` → exit 0; Tests: 98, Assertions: 992 | PASS |

Arquivo de teste: `tests/Feature/Accessibility/LayoutA11yTest.php` (3 casos).

### 1.2 ETP-028 — formulários, tabelas e ações destrutivas

Fonte: `docs/auditoria/consolidado/execucao/ETP-028-volta-1-testes.log`.

| Item | Verificação | Resultado |
| --- | --- | --- |
| Campos de inscrição com `label for`/`id` | `FormA11yTest::test_registration_form_fields_have_labels_and_errors_are_announced` | PASS |
| Campos de evento com `label for`/`id` | `FormA11yTest::test_event_form_fields_have_labels_and_errors_are_announced` | PASS |
| Campos de defesa com `label for`/`id` | `FormA11yTest::test_defense_form_fields_have_labels_and_errors_are_announced` | PASS |
| Campos de usuário e "Logar como" com rótulos | `FormA11yTest::test_user_forms_have_labels_and_errors_are_announced` | PASS |
| Erro com `aria-invalid` e `aria-describedby` | asserções nos quatro fluxos (inscrição, evento, defesa, usuário) | PASS |
| Resumo de erro com `role="alert"`/`aria-live="assertive"` | `assertSee('aria-live="assertive"')` | PASS |
| Tabela de usuários com `caption`/`scope` e ação rotulada | `FormA11yTest::test_users_table_is_keyboard_operable_with_accessible_edit_action` | PASS |
| Ações de editar/excluir com nome acessível | `FormA11yTest::test_event_and_defense_actions_have_accessible_names` | PASS |
| Card de defesa operável por teclado | botão com `aria-expanded`/`aria-controls` no cabeçalho | PASS |
| Suíte completa | `make test` → exit 0; Tests: 104, Assertions: 1071 | PASS |

Arquivo de teste: `tests/Feature/Accessibility/FormA11yTest.php` (6 casos).

### 1.3 ETP-030 — trava de duplo envio e confirmação destrutiva

Fonte: `docs/auditoria/consolidado/execucao/ETP-030-volta-2-testes.log`.

As asserções da volta 2 são ancoradas no **botão real** (não no seletor do
script global do layout), de modo que remover o atributo de qualquer botão
alvo deixa o teste vermelho (`FIS-001`).

| Item | Verificação | Resultado |
| --- | --- | --- |
| Formulários de evento/defesa/usuário com marcador de trava no botão | `SubmitGuardTest::test_event_and_defense_forms_mark_submit_guard`, `test_user_forms_mark_submit_guard` (`assertSee('type="submit" class="btn btn-outline-dark" data-submit-guard')`) | PASS |
| "Logar como" com marcador de trava no botão | `SubmitGuardTest::test_user_forms_mark_submit_guard` (`assertSee('type="submit" data-submit-guard>Logar')`) | PASS |
| Gatilhos destrutivos com marcador e formulário alvo específicos | `data-destructive-form="events-invalidate-form-"` e `data-destructive-form="events-destroy-form-"` | PASS |
| Botões Sim/Não do e-mail de validação com marcador no botão | `data-submit-guard aria-label="Confirmar validação e enviar e-mail` e `... sem enviar e-mail` | PASS |
| Script global de `submit` no layout (estado in-flight) | `SubmitGuardTest::test_layout_defines_global_submit_in_flight_guard` (`assertSee('data-submitting')`, `aria-disabled`) | PASS |
| Validação client-side não é congelada pela trava (`FIS-002`) | listener global ignora `event.defaultPrevented` antes de marcar `data-submitting`/desabilitar botões; `assertSee('event.defaultPrevented')` | PASS |
| Confirmação destrutiva acessível com efeitos | `SubmitGuardTest::test_destructive_event_actions_use_accessible_confirmation_with_effects` (`role="dialog"`, `aria-modal="true"`, `aria-describedby`) | PASS |
| Texto informa desaprovação, agenda Google descontinuada e anexos | asserções de "desaprova o evento", "agenda Google", "descontinuada", "preservados" e "remove todos os anexos" | PASS |
| Sem `confirm()` nativo na listagem de eventos | `assertDontSee('onclick="return confirm')` | PASS |
| Suíte completa | `make test` → exit 0 | PASS |

## 2. Checklist manual por teclado (roteiro)

Executar em navegador atual (Chrome/Firefox) sem mouse. Marcar `[x]` somente
após execução real.

- [ ] **Skip link:** primeiro `Tab` na página revela "Pular para o conteúdo
      principal"; `Enter` move o foco para `#main-content` (contorno visível).
- [ ] **Landmarks:** leitor de tela anuncia "main" e "navigation: Menu de
      navegação principal".
- [ ] **Foco visível:** todos os links/botões do menu lateral e do conteúdo
      exibem contorno visível ao navegar por `Tab`/`Shift+Tab`.
- [ ] **Logout (aplicação):** `Tab` até "Sair" (menu lateral), `Enter` dispara o
      POST de logout e retorna à tela de login/início.
- [ ] **Ordem de foco:** menu lateral é alcançável antes do conteúdo principal, e
      o skip link permite pular o menu.
- [ ] **TV — pausa:** `Tab` até "Pausar", `Enter` pausa a rotação; o rótulo
      acessível passa a "Retomar apresentação automática".
- [ ] **TV — retomada:** segundo `Enter` retoma a rotação; o rótulo volta a
      "Pausar apresentação automática".
- [ ] **TV — redução de movimento:** com "reduzir movimento" ativo no sistema
      operacional, o carrossel inicia pausado e não há transição animada.
- [ ] **Zoom 200%:** layout permanece utilizável, sem perda de conteúdo.
- [ ] **Inscrição — teclado:** percorrer todos os campos com `Tab`; cada campo
      anuncia o rótulo correto e, após envio inválido, o resumo de erro
      (`role="alert"`) é anunciado sem retirar o foco do formulário.
- [ ] **Evento/defesa/usuário — teclado:** todos os campos, selects e
      checkboxes são alcançáveis e associados ao rótulo; os erros anunciam
      `aria-invalid` e a descrição do campo.
- [ ] **Defesas — expansão:** `Tab` até o botão de expandir do card, `Enter`
      abre/fecha os detalhes e `aria-expanded` alterna entre `false`/`true`.
- [ ] **Ações destrutivas:** editar/excluir de eventos, defesas e usuários são
      anunciados com nome acessível e acionáveis por `Enter`/`Espaço`.
- [ ] **Duplo clique:** no cadastro/edição de evento, defesa e usuário, dois
      cliques rápidos no botão de envio disparam uma única requisição; o botão
      fica `disabled`/`aria-disabled` enquanto o envio está em andamento.
- [ ] **Confirmação destrutiva — teclado:** `Tab` até "Invalidar Evento" e
      "Excluir", acionar por `Enter`/`Espaço` abre o diálogo acessível com
      título e descrição dos efeitos (desaprovação, agenda Google descontinuada,
      preservação/remoção de anexos). `Esc`/Cancelar fecha sem enviar; Confirmar
      envia uma única vez.
- [ ] **Tabela de usuários:** cabeçalhos com `scope` são anunciados e a ação de
      edição é acionável por teclado.

## 3. Checklist manual com leitor de tela (roteiro)

Executar com NVDA (Windows) ou VoiceOver (macOS). Marcar `[x]` após execução.

- [ ] **Login/logout:** o comando "Sair" é anunciado como botão com nome "Sair do
      sistema" e é acionável por `Enter`/`Espaço`.
- [ ] **Eventos:** navegação por cabeçalhos e landmarks anuncia a região
      principal; ações essenciais são alcançáveis.
- [ ] **Defesas:** tabela e ações são alcançáveis e anunciadas (itens de
      formulário/tabela tratados na ETP-028).
- [ ] **Inscrição:** campos, rótulos e erros são anunciados (ETP-028/ETP-029).
- [ ] **Usuários:** ações administrativas são alcançáveis e anunciadas (ETP-028).
- [ ] **TV:** o controle "Pausar" é anunciado como botão e altera o movimento,
      passando a anunciar "Retomar apresentação automática".

## 4. Registro da execução manual

| Campo | Valor |
| --- | --- |
| Executor(a) | _(preencher na execução)_ |
| Data | _(preencher na execução)_ |
| Navegador/SO | _(preencher na execução)_ |
| Leitor de tela/versão | _(preencher na execução)_ |
| Resultado | _(pendente — prazo 2026-12-15)_ |
| Barreiras encontradas | _(preencher na execução)_ |

## 5. Observações

- O logout do layout da aplicação é acessível; o logout duplicado do tema
  congelado permanece como divergência `A11Y-DIV-01` em
  `docs/acessibilidade/divida-e-prazos.md`, com prazo.
- A ETP-028 corrigiu `A11Y-DIV-02` (rótulos, erros anunciados, tabela de
  usuários e ações rotuladas). A verificação manual por teclado/leitor de tela
  permanece como roteiro até execução datada; não há declaração de conformidade
  plena (`DTC-010`).
