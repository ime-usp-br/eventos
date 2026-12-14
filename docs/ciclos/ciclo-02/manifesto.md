# Manifesto do Ciclo 02

- **Ciclo:** 02
- **Status:** fechado
- **Atualizado em:** 2026-12-14T11:22:15-03:00
- **Commit base:** 6efdaf690793c778c2990c4c7ea7b911e73666e0
- **Commit final:** eaeecf5610a8bfdc9b75a75709e2ca289ce6188b
- **Plano durável:** `plano.md` (sha256: becc8ad82d797b4635304e444968160b00b55554a850696d684b5c789040497d)
- **Deliberação durável:** `deliberacao.md` (sha256: 59a8a006b4f980708e1bd4110d3e3bcb7b3200037eccdfa0178c4481ff60982c)

## Rastreabilidade das Etapas

| Etapa | Título técnico | Commit | Status |
| --- | --- | --- | --- |
| ETP-001 | feat(eventos): criar trilha imutavel de moderacao e corrigir autoria | `0c56eb1b49c2` | concluida |
| ETP-002 | feat(auth): centralizar policies de recursos e proteger rotas sensiveis | `15ff5be9b5fc` | concluida |
| ETP-003 | fix(seguranca): sanitizar descricao rica e escapar titulos de eventos | `ade550be3360` | concluida |
| ETP-004 | fix(anexos): vincular download a aprovacao e expirar link de moderacao | `ae936d7bc14b` | concluida |
| ETP-005 | fix(seguranca): restringir proxies confiaveis e limitar taxa | `9a274cd2f9b9` | concluida |
| ETP-006 | feat(inscricao): ciencia do aviso e reduzir endereco ao CEP | `c2cba02cf742` | concluida |
| ETP-007 | feat(privacidade): anonimizar inscricoes e preservar orientador ativo | `3a0a2cde7d9a` | concluida |
| ETP-008 | refactor(privacidade): extrair adaptadores de armazenamento | `edb322aa455a` | concluida |
| ETP-009 | feat(privacidade): quarentena transacional, prazo de evidencias e canal | `e124bda2bdb6` | concluida |
| ETP-010 | feat(privacidade): exibir aviso publico em todas as paginas de defesas | `5131da3e72de` | concluida |
| ETP-011 | feat(dados): auditar orfaos e adicionar chaves estrangeiras | `cb26ead3f31e` | concluida |
| ETP-012 | feat(inscricao): impor unicidade, capacidade opcional e idempotencia | `8299b2e62b9d` | concluida |
| ETP-013 | fix(validacao): alinhar regras de interface e servidor | `9e8af1d4bae9` | concluida |
| ETP-014 | fix(defesas): auditar exclusao, fechar correcao e alinhar views | `e64a1959b125` | concluida |
| ETP-015 | feat(api): criar resources, ordenar eventos e versionar schema | `e0a33a85b71e` | concluida |
| ETP-016 | feat(replicado): isolar falhas por aluno, validar cursos e limpar logs | `9b10870fc8b2` | concluida |
| ETP-017 | fix(auth): tornar consulta no login resiliente e sincronizar revogacao | `646fdd3b8b96` | concluida |
| ETP-018 | perf(consultas): eliminar consultas repetidas, paginar e cachear leitura | `f59b4c715057` | concluida |
| ETP-019 | fix(fila): enfileirar todos os e-mails e alinhar timeouts de worker | `1517bfded396` | concluida |
| ETP-020 | feat(observabilidade): correlacao, logs e alerta de ausencia | `479aeb4a7b06` | concluida |
| ETP-021 | fix(a11y): corrigir modais, identificadores duplicados e confirmacao | `dcc23b40f22a` | concluida |
| ETP-022 | fix(a11y): habilitar expansao por teclado, foco de form e pausa na TV | `c0ab65ddc1fb` | concluida |
| ETP-023 | test(qualidade): remover tautologias e cobrir comportamento real e E2E | `42ccfcc609ae` | concluida |
| ETP-024 | chore(infra): propagar variaveis, healthchecks e gate de restore | `7cffc31e2c77` | concluida |
| ETP-025 | ci(entrega): configurar CI, digests, lockfiles e higiene | `181a3a901c81` | concluida |
| ETP-026 | docs(governanca): criar docs derivados da norma, airlock PII e revisoes | `eaeecf5610a8` | concluida |

## Commits do Ciclo

- `0c56eb1b49c2` feat(eventos): criar trilha imutavel de moderacao e corrigir autoria
- `15ff5be9b5fc` feat(auth): centralizar policies de recursos e proteger rotas sensiveis
- `ade550be3360` fix(seguranca): sanitizar descricao rica e escapar titulos de eventos
- `ae936d7bc14b` fix(anexos): vincular download a aprovacao e expirar link de moderacao
- `9a274cd2f9b9` fix(seguranca): restringir proxies confiaveis e limitar taxa
- `c2cba02cf742` feat(inscricao): ciencia do aviso e reduzir endereco ao CEP
- `edb322aa455a` refactor(privacidade): extrair adaptadores de armazenamento
- `e124bda2bdb6` feat(privacidade): quarentena transacional, prazo de evidencias e canal
- `3a0a2cde7d9a` feat(privacidade): anonimizar inscricoes e preservar orientador ativo
- `5131da3e72de` feat(privacidade): exibir aviso publico em todas as paginas de defesas
- `cb26ead3f31e` feat(dados): auditar orfaos e adicionar chaves estrangeiras
- `8299b2e62b9d` feat(inscricao): impor unicidade, capacidade opcional e idempotencia
- `9e8af1d4bae9` fix(validacao): alinhar regras de interface e servidor
- `e0a33a85b71e` feat(api): criar resources, ordenar eventos e versionar schema
- `9b10870fc8b2` feat(replicado): isolar falhas por aluno, validar cursos e limpar logs
- `e64a1959b125` fix(defesas): auditar exclusao, fechar correcao e alinhar views
- `646fdd3b8b96` fix(auth): tornar consulta no login resiliente e sincronizar revogacao
- `f59b4c715057` perf(consultas): eliminar consultas repetidas, paginar e cachear leitura
- `1517bfded396` fix(fila): enfileirar todos os e-mails e alinhar timeouts de worker
- `479aeb4a7b06` feat(observabilidade): correlacao, logs e alerta de ausencia
- `dcc23b40f22a` fix(a11y): corrigir modais, identificadores duplicados e confirmacao
- `c0ab65ddc1fb` fix(a11y): habilitar expansao por teclado, foco de form e pausa na TV
- `42ccfcc609ae` test(qualidade): remover tautologias e cobrir comportamento real e E2E
- `7cffc31e2c77` chore(infra): propagar variaveis, healthchecks e gate de restore
- `181a3a901c81` ci(entrega): configurar CI, digests, lockfiles e higiene
- `eaeecf5610a8` docs(governanca): criar docs derivados da norma, airlock PII e revisoes

## Artefatos

- `plano.md` e `deliberacao.md` são o núcleo decisório durável.
- `riscos-residuais.md` e `gate.md` são preservados quando existem.
- Artefatos brutos de execução são descartáveis e não integram este histórico.
- `plano.md` é registro histórico; instruções de execução já superadas não valem para ciclos futuros. A rastreabilidade corrente é este manifesto.
