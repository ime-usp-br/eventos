# Dívida de acessibilidade e prazos — Ciclo 01

Este documento registra as barreiras de acessibilidade que permanecem fora dos
fluxos críticos e as divergências conhecidas do tema congelado, conforme
`RGN-016`, `RRS-004` e `R1-006`. A correção dos fluxos críticos (login/logout,
eventos, defesas, inscrição e usuários) é tratada nas etapas `ETP-027` e
`ETP-028`; as demais telas seguem correção faseada com prazo definido aqui.

## Escopo já coberto na ETP-027

- Skip link visível ao foco em `resources/views/layouts/app.blade.php`.
- Landmark `main` (`role="main"`, `#main-content`) e landmark `nav`
  (`aria-label="Menu de navegação principal"`) no layout autenticado.
- Logout do layout da aplicação convertido de `<a onclick>` para
  `<button type="submit">` com nome acessível (`aria-label="Sair do sistema"`).
- Foco visível global (`:focus-visible`) em `public/css/app.css`.
- Controle de pausa/retomada do carrossel da TV e respeito a
  `prefers-reduced-motion` em `resources/views/tv/defesas.blade.php`.

## Divergências e dívida documentada

| ID | Barreira | Fluxo | Situação | Prazo |
| --- | --- | --- | --- | --- |
| A11Y-DIV-01 | Logout duplicado no tema congelado (`vendor/uspdev/laravel-usp-theme/.../login_bar/logout_link.blade.php`) ainda usa `<a onclick>`. O logout da aplicação (`layouts/app.blade.php`) é acessível e operável por teclado. | Logout | Divergência do tema congelado (`RRS-001`); correção prevista por override publicado em `resources/views/vendor/`. | 2026-12-15 |
| A11Y-DIV-02 | Ícones de editar/excluir, linhas de tabela com `data-toggle` e gatilhos de modal sem nome/foco por teclado em telas de eventos, defesas, usuários e inscrição. | Eventos, defesas, usuários, inscrição | Corrigida na ETP-028: campos com `label for`/`id`, erros com `aria-invalid`/`aria-describedby` e `aria-live`, ações de editar/excluir rotuladas, tabela de usuários com `caption`/`scope` e card de defesa com botão expansível por teclado. Validação manual assistiva pendente. | 2026-12-15 |
| A11Y-DIV-03 | Tabelas sem `<caption>`/`<thead>`/`scope` em telas não críticas e na TV. | Telas não críticas | Correção faseada. | 2027-01-31 |
| A11Y-DIV-04 | Imagens/vídeo da TV sem `alt`/legendas e tabela repetida N² no carrossel. | TV | Correção faseada; a pausa e o `prefers-reduced-motion` já foram entregues na ETP-027. | 2027-01-31 |
| A11Y-DIV-05 | `<html lang="pt_br">` inválido no `master` do tema congelado (BCP 47 exige `pt-BR`). As telas de TV já emitem `lang="pt-BR"`. | Layout global | Depende de override publicado do tema; divergência registrada. | 2026-12-15 |

## Verificação manual assistiva (leitor de tela)

O checklist de tecnologia assistiva de `docs/acessibilidade/checklist-ctn-016.md`
deve ser executado por pessoa responsável antes do prazo abaixo. Até a execução
manual, os itens automatizados são os únicos considerados verificados; não há
declaração de conformidade plena sem essa sessão (`DTC-010`).

- **Responsável sugerido:** equipe de acessibilidade / QA do Ciclo 01.
- **Prazo:** 2026-12-15.
- **Ferramentas:** NVDA (Windows) ou VoiceOver (macOS) + navegador com suporte a
  teclado.

## Regras de manutenção

- Toda nova barreira deve entrar nesta tabela com fluxo, situação e prazo.
- Barreiras em fluxo crítico não podem ser registradas como dívida; devem ser
  corrigidas na etapa correspondente.
- Prazos vencidos devem ser escalados ao decisor do ciclo.
