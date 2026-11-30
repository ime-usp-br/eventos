# Checklist CTN-016 — Acessibilidade dos fluxos críticos

- **Ciclo:** 01
- **Etapa:** ETP-027 (layout, navegação, logout e TV)
- **Normas:** `CTN-016`, `DTC-010`, `RGN-016`, `RRS-004`
- **Data de registro:** 2026-11-30
- **Escopo automatizado desta etapa:** layout autenticado, logout da aplicação e
  tela pública da TV (`/tv/defesas`).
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
- Itens de formulário/tabela pertencem à ETP-028 e não são declarados aqui.
