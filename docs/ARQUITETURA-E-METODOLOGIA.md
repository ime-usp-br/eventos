# Arquitetura e Metodologia — Eventos IME

- **Ciclo de referência:** 02
- **Data de revisão:** 2026-12-14
- **Runtime as-built:** PHP 8.5 (Dockerfile `php:8.5-fpm-bookworm`) e Laravel
  13 (`laravel/framework` `v13.46.0` em `composer.lock`)
- **Normativa vinculada:** `INV-001`, `INV-002`, `INV-005`, `RGN-022`, `DTC-016`,
  `CTN-034`
- **Natureza:** visão de arquitetura e método de mudança, derivada do código
  real. Distingue **as-built** (o que existe hoje) de **to-be** (o que o
  programa de atualização ainda planeja).

## 1. Princípios do projeto

- **Uso interno:** o sistema é mantido para uso interno do IME-USP e não é
  distribuído (`INV-003`).
- **Preservação dos fluxos P1:** login, evento, inscrição, defesa, importação
  do Replicado, API pública e notificações não podem quebrar (`INV-002`).
- **Atualização faseada:** PHP 8.5 e Laravel 13 são o destino; o estado real é a
  fonte de verdade (`INV-001`, `RGN-022`).
- **Evidência acima de opinião:** todo fato aponta para código, teste,
  configuração ou artefato.
- **Segurança e privacidade por padrão:** minimização de dados, retenção
  definida e airlock documental (`INV-004`, `RGN-022`).

## 2. Visão do sistema (as-built)

O Eventos IME é uma aplicação web Laravel monolítica executada em containers
Docker, atrás de um proxy reverso institucional.

| Camada | Componente real |
|---|---|
| Borda | Nginx Proxy Manager (NPM), único ponto HTTP/TLS |
| Web | serviço `web` (nginx) |
| Aplicação | serviço `app` (php-fpm 8.5) |
| Trabalhador de fila | serviço `worker` |
| Agendador | serviço `scheduler` (`schedule:work`) |
| Banco | MySQL externo por domínio (dev/homologação/produção) |
| Cache/sessão | `file` local; a operação é de **servidor único** (`DTC-016`) |
| Fila | `database` |
| Storage | disco `local` para anexos e imagens |
| Deploy | Portainer |

Os serviços estão em `docker-compose.yml`: `app`, `web`, `worker` e
`scheduler`, com `CONTAINER_ROLE` definido por serviço. O banco **não** é um
serviço Compose; é externo e acessado por `DB_HOST`/`DATABASE_URL`.

> **Restrição operacional declarada:** enquanto sessão, cache e armazenamento
> forem locais, o sistema opera em servidor único (`DTC-016`, `CTN-034`). Não há
> escala horizontal prometida.

## 3. Domínio e fluxos P1

| Fluxo | Entrada real | Núcleo |
|---|---|---|
| Login | Senha Única USP / `senhaunica-socialite` | `User`, `RoleAssignment`, middleware `auth` |
| Evento | `EventController` | `Event`, `EventModerationLog`, anexos |
| Inscrição | `RegistrationController` | `Registration`, unicidade por evento/e-mail |
| Defesa | `DefenseController` | `Defense`, `Committee`, `Thesis`, `Student` |
| Importação do Replicado | `ImportDefensesFromReplicado` | `ReplicadoDefenseImporter` |
| API pública | `ApiController` | `PublicEventResource`, `PublicDefenseResource` |
| Notificações | `Mail::...` | mailables `ShouldQueue` + `worker` |

A moderação de eventos é segregada: operador cadastra e a aprovação exige papel
de moderação (`RGN-025`). O anexo acompanha a visibilidade do evento
(`RGN-027`).

## 4. Mapa de código

- **Rotas:** `routes/web.php` (web e API pública), `routes/api.php`
  (autenticação Sanctum), `routes/console.php` (agendamentos).
- **Controllers:** `app/Http/Controllers/` — `ApiController`,
  `AttachmentController`, `DefenseController`, `EventController`,
  `RegistrationController`, `TVController`, `UserController`.
- **Requests:** `app/Http/Requests/` — validação de entrada por recurso.
- **Resources:** `app/Http/Resources/` — serialização por lista de permissão da
  API pública (`RGN-008`).
- **Policies:** `app/Policies/` — `EventPolicy`, `DefensePolicy`,
  `RegistrationPolicy`, `UserPolicy`, `AttachmentPolicy`.
- **Models:** `app/Models/` — ver inventário em
  [`REFERENCIA-TECNICA.md`](REFERENCIA-TECNICA.md).
- **Services:** `app/Services/` — `ReplicadoDefenseImporter`, `HtmlSanitizer`,
  `PublicAgendaQueryService`, `PrivacyRetentionService`,
  `DataSubjectRequestService` e adaptadores em `app/Services/Privacy/`.
- **Comandos:** `app/Console/Commands/` — importação, retenção, DSAR, auditoria de
  integridade, saúde do agendador e descarte de artefatos.
- **Mail:** `app/Mail/` — todos implementam `ShouldQueue`.
- **Middlewares:** `AttachCorrelationId`, `AuditImpersonation`, `TrustProxies`,
  entre outros.
- **Views:** `resources/views/` — páginas públicas, painéis, TV e formulários.

## 5. Arquitetura de dados

- **Banco relacional MySQL** com migrations em `database/migrations/`.
- **Chaves estrangeiras restritivas:** o núcleo acadêmico usa `RESTRICT`;
  vínculos anonimizáveis usam `SET NULL`; nenhum `CASCADE` indiscriminado
  (`RGN-029`).
- **Datas e horários nativos:** colunas temporais nativas substituem texto livre
  (`DTC-011`).
- **Trilhas:** `event_moderation_logs`, `defense_audit_logs`,
  `privacy_audit_logs`, `impersonation_logs`.
- **Retenção e anonimização:** política em
  [`governance/retencao-e-dsar.md`](governance/retencao-e-dsar.md), fonte
  legível por máquina em `config/privacy.php`.

Entidades e relações principais: `Event` (local, tipo, idioma, modalidade,
anexos), `Registration` (evento), `Defense` (aluno, trabalho, banca, local),
`Student`↔`Advisor` (pivô com `anonymized_at`), `Committee`→`CommitteeMember`,
`Thesis` (aluno, defesa).

## 6. Estratégia de testes e verificação

| Comando | O que valida |
|---|---|
| `make test` | PHPUnit 12.5 em stack Docker isolada (`docker-compose.test.yml`, MySQL 8.0 efêmero) |
| `make test-e2e` | Playwright contra a aplicação HTTP real (`docker-compose.e2e.yml`) |
| `make config` | `docker compose config` (deploy e teste) |
| `make prod-check` | contrato de deploy, licença, runtime PHP e advisories |
| `make verify-scope` | governança documental, airlock de PII e regressão global |
| `make health` | healthcheck HTTP real |
| `make headers-check` | CSP/HSTS e cabeçalhos do proxy |

A execução direta do PHPUnit fora do container não é suportada: a suíte espera o
MySQL efêmero da stack de teste.

## 7. Operação

- **Deploy:** Portainer + NPM; valores por ambiente no Portainer, nunca no
  repositório. Contrato em [`deploy/README.md`](deploy/README.md).
- **Inicialização:** `docker/entrypoint.sh` por papel (`web`, `worker`,
  `scheduler`), com gate de migrations e backup.
- **Backup/restore:** `scripts/backup-db.sh`, `scripts/restore-db.sh`,
  `scripts/backup-storage.sh`, `scripts/restore-storage.sh`.
- **Observabilidade:** logs em `stdout/stderr`, identificador de correlação,
  alerta de ausência de agendamento (`observability:check-scheduler`).
- **Limites conhecidos:** servidor único; sem CI/CD de aplicação no repositório;
  SCA/SAST externos e SBOM não são gerados por `prod-check`.

## 8. Metodologia de mudança

1. A decisão humana entra pela `NORMATIVA` e pela deliberação do ciclo.
2. O plano aprovado decompõe a decisão em etapas atômicas verificáveis.
3. O agente implementador executa uma etapa sem ampliar escopo, com testes
   previstos.
4. Verificadores conferem conformidade, dados e dependências/testes.
5. O commit atômico é do orquestrador; o fechamento preserva o núcleo durável.

O detalhamento do rito está em
[`DOUTRINA-NORMATIVA.md`](DOUTRINA-NORMATIVA.md).

## 9. As-built versus to-be

- **As-built:** PHP 8.5 e Laravel 13 já são o runtime real do código
  (`Dockerfile`, `composer.lock`).
- **To-be:** eventuais etapas ainda pendentes do programa de atualização
  permanecem registradas em [`upgrade/README.md`](upgrade/README.md); nenhuma é
  declarada concluída sem evidência.

Este documento não declara concluído o que o código não demonstra.

## 10. Riscos conhecidos

- **`RRS-001`:** tema USP congelado sem patches, sob revisão trimestral
  obrigatória ([`governance/tema-usp-congelado.md`](governance/tema-usp-congelado.md)).
- **`RRS-002`:** passivo GPL latente sob uso interno
  ([`governance/licenca-e-uso-interno.md`](governance/licenca-e-uso-interno.md)).
- **`RRS-006`:** prova documental externa não versionada; mitigada por não
  referenciar diretórios ignorados como links.

## 11. Como atualizar

Atualize quando mudar runtime, topologia, fluxos P1, contratos públicos, rotas,
modelos, variáveis ou estratégia de teste. Rode `make verify-scope` após a
mudança.

## Fontes

- `Dockerfile`, `composer.json`, `composer.lock`, `docker-compose.yml`,
  `docker-compose.test.yml`, `docker-compose.e2e.yml`
- `routes/web.php`, `routes/api.php`, `routes/console.php`
- `app/` (controllers, requests, resources, policies, models, services, commands,
  mail, middleware)
- `database/migrations/`, `config/privacy.php`
- `Makefile`, `scripts/prod-check.sh`, `scripts/verify-scope.sh`
- `docs/deploy/README.md`, `docs/upgrade/README.md`,
  `docs/governance/retencao-e-dsar.md`,
  `docs/governance/tema-usp-congelado.md`,
  `docs/governance/licenca-e-uso-interno.md`
