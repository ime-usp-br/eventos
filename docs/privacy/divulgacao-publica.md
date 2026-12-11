# Aviso e base legal da divulgação pública de dados acadêmicos — Eventos IME

> **Versão:** 2026.1
> **Etapa:** `ETP-023` — Aviso e base legal na divulgação pública de dados acadêmicos
> **Normativa:** `RGN-013`, `CTN-013`, `RRS-003`
> **Decisão de origem:** `DOS-012` (Opção B — manter os campos atuais com aviso e base legal documentada)
> **Contrato preservado:** `ETP-003` / `docs/contracts/api-publica.md`
> **Natureza:** aviso técnico e operacional. Não substitui parecer do DPO/Jurídico; as bases legais indicadas são propostas sujeitas à validação final.

---

## 1. Controlador e canal do titular

- **Controlador:** Instituto de Matemática e Estatística da USP (IME-USP).
- **Encarregado (DPO):** `PRIVACY_DPO_CONTACT` (padrão `dpo@ime.usp.br`).
- **Canal para exercer direitos:** `PRIVACY_DSAR_CONTACT` (padrão `privacidade@ime.usp.br`).

## 2. Superfícies públicas abrangidas

| Superfície | Origem | Conteúdo exibido |
|---|---|---|
| `/` | `routes/web.php` → `resources/views/home.blade.php` | Página inicial com as próximas defesas e eventos. |
| `/api/defesas` | `routes/web.php` → `ApiController::getAllDefenses` | JSON de defesas futuras consumido pelo shortcode WordPress. |
| `/tv/defesas` | `routes/web.php` → `TVController::defesas` → `resources/views/tv/defesas.blade.php` | Painel de TV com as próximas defesas. |
| `/tv/defesas-imagens` | `routes/web.php` → `TVController::defesasEImagens` → `resources/views/tv/defesas-imagens.blade.php` | Painel de TV com as próximas defesas intercaladas com imagens. |
| `/proximas-defesas` | `routes/web.php` → `resources/views/propagation/defenses.blade.php` | Página de propagação das próximas defesas. |
| `/proximos-eventos` | `routes/web.php` → `resources/views/propagation/events.blade.php` | Página de propagação dos próximos eventos. |

O aviso e a base legal são exibidos em todas as páginas HTML acima. O endpoint
JSON não transporta texto de aviso porque o payload é o contrato público congelado
por `ETP-003`; a finalidade e a base legal do endpoint estão documentadas aqui.

## 3. Campos mantidos

A decisão `DOS-012` [B] mantém os campos já divulgados, sem ampliação. Os campos
públicos de defesas são:

- `nivel`, `programa`, `sigla`, `data`, `horario`, `link`;
- `aluno.nome`, `aluno.sexo`, `aluno.orientadores[].nome`, `aluno.orientadores[].tipo`, `aluno.orientadores[].sexo`;
- `trabalho.titulo`, `trabalho.resumo`, `trabalho.palavrasChave`, `trabalho.title`, `trabalho.abstract`, `trabalho.keyWords`;
- `banca.membros[].vinculo`, `banca.membros[].nome`, `banca.membros[].sexo`, `banca.membros[].staptp`, `banca.membros[].instituicao.sigla`;
- `local.nome`.

Os campos públicos de eventos são os definidos em `docs/contracts/api-publica.md`.
Nenhum campo novo é publicado por esta etapa; qualquer ampliação depende de nova
base legal e de nova deliberação.

## 4. Base legal

- **Defesas:** cumprimento de obrigação legal ou regulatória de registro acadêmico
  (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa
  (LGPD, art. 7º, III).
- **Eventos:** legítimo interesse na divulgação acadêmica (LGPD, art. 7º, IX),
  limitado à finalidade de publicidade da programação, e execução de políticas
  públicas de ensino e pesquisa (LGPD, art. 7º, III).

O atributo `sexo` é mantido por decisão expressa (`DOS-012` [B]) e sustentado pelo
aviso e pela base legal acima. A ausência de uso demonstrado do campo está
registrada como risco residual `RRS-003`.

## 5. Texto do aviso exibido nas páginas

As views de defesas exibem, antes da listagem:

> Este é um aviso de divulgação pública dos dados acadêmicos das defesas: nome
> do(a) candidato(a), orientação, banca, programa, local, data, horário e
> título/resumo do trabalho. A base legal desta divulgação é o cumprimento de
> obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e a
> execução de políticas públicas de educação e pesquisa (art. 7º, III). O risco
> da exposição dos campos mantidos foi aceito em RRS-003.

As views de eventos exibem aviso equivalente com a base legal de legítimo
interesse na divulgação acadêmica (art. 7º, IX) e políticas públicas de ensino e
pesquisa (art. 7º, III).

## 6. Risco residual e controles

`RRS-003` — **Exposição pública de campos acadêmicos mantidos.** Aceito no
Ciclo 01 pela decisão `[B]` de `DOS-012` (2026-11-29 20:46:18), com mitigação
remanescente: aviso de privacidade, base legal documentada e revisão dos campos
públicos.

Controles vigentes:

1. O payload de `/api/defesas` e `/api/eventos` permanece congelado por
   `ApiContractTest` e pelos fixtures de `ETP-003`.
2. Esta etapa não remove nem amplia campos públicos.
3. O aviso e a base legal são verificados por
   `tests/Feature/Privacy/PublicDisclosureTest.php`.
4. Qualquer revisão de campos deve passar por nova deliberação, atualização de
   `docs/contracts/api-publica.md` e nova versão do consumidor WordPress.

## 7. Retenção e direitos

Os dados acadêmicos seguem a política de retenção por entidade em
`docs/governance/retencao-e-dsar.md` e `config/privacy.php` (entidades
`defenses`, `theses`, `students`, `advisors`, `committee_members` e `events`).
O titular pode solicitar acesso, correção, anonimização e eliminação pelo canal
`privacidade@ime.usp.br`, observados os prazos de guarda obrigatória.

## 8. Revisão

- Revisar o texto e a base legal a cada alteração de campos públicos ou de
  finalidade, e no mínimo anualmente.
- Incrementar a versão deste aviso em qualquer alteração relevante.
