# Contrato da API pública — `/api/eventos` e `/api/defesas`

Este documento congela o payload público consumido externamente antes do
programa de atualização (`RGN-008`, `DTC-005`). Qualquer alteração de campos,
tipos, nomes, ordenação ou formato de datas exige atualização dos fixtures,
deste documento e nova versão do consumidor WordPress.

## 1. Rotas e resposta

| Rota | Controller | Método | Status |
|---|---|---|---|
| `/api/defesas` | `ApiController::getAllDefenses` (`app/Http/Controllers/ApiController.php:24`) | `GET` | `200` |
| `/api/eventos` | `ApiController::getAllEvents` (`app/Http/Controllers/ApiController.php:12`) | `GET` | `200` |

O corpo é um array JSON serializado com `JSON_PRETTY_PRINT` e a resposta envia
`Content-Type: application/json`. A serialização é feita exclusivamente pelas
camadas de permissão `App\Http\Resources\PublicEventResource` e
`App\Http\Resources\PublicDefenseResource`, desacopladas dos modelos de
persistência (`RGN-008`, `DTC-005`). As rotas são públicas, sem autenticação, e
fazem parte do grupo `web` (`routes/web.php:119-120`).

## 2. `GET /api/defesas`

**Filtro:** apenas defesas com `local` associado, `data` e `horario` não nulos e
`data >= hoje` (`Y-m-d`).

**Ordenação:** determinística e aplicada no banco por `data` ascendente,
`horario` ascendente e `id` ascendente como desempate estável. Datas e horários
são comparados como colunas temporais nativas.

Cada item possui exatamente os campos abaixo, na ordem em que aparecem:

```json
{
    "nivel": "Mestrado",
    "programa": "Matemática Aplicada",
    "data": "10/02/2099",
    "horario": "10:00",
    "link": null,
    "sigla": "MAP",
    "aluno": {
        "nome": "Bruno Dias",
        "sexo": "M",
        "orientadores": [
            { "nome": "Daniel Rocha", "tipo": "Orientador", "sexo": "M" }
        ]
    },
    "trabalho": {
        "titulo": "Dissertação de Bruno",
        "resumo": "Resumo da dissertação de Bruno.",
        "palavrasChave": "otimização, controle",
        "title": "Bruno dissertation",
        "abstract": "Bruno dissertation abstract.",
        "keyWords": "optimization, control"
    },
    "banca": {
        "membros": [
            {
                "vinculo": "Titular",
                "nome": "Rafael Gomes",
                "sexo": "M",
                "staptp": 0,
                "instituicao": { "nome": "IME-USP", "sigla": "IME" }
            }
        ]
    },
    "local": { "nome": "Sala 101" }
}
```

Tipos e observações:

- `data`: string `d/m/Y`; `horario`: string `H:i`.
- `link`: string ou `null`.
- `staptp`: inteiro `0`/`1`.
- `trabalho` pode existir com campos nulos quando a defesa não tem tese cadastrada.
- `banca`/`membros` refletem a relação `Committee`/`CommitteeMember`.
- `aluno.sexo` é consumido pelo shortcode (rótulo “Candidato/Candidata”).
- Campos internos (`id`, `alunoID`, `localID`, `codpes`, `pivot`, timestamps) não são expostos.

## 3. `GET /api/eventos`

**Filtro:** apenas eventos com `aprovado = true` e que ainda não terminaram:
`dataFinal >= hoje` quando `dataFinal` não nulo, ou `dataInicial >= hoje` quando
`dataFinal` nulo.

**Ordenação:** determinística e aplicada no banco por `dataInicial` ascendente,
`horarioInicial` ascendente e `id` ascendente como desempate estável.

Cada item possui exatamente os campos abaixo, na ordem em que aparecem:

```json
{
    "titulo": "Evento de Contrato A",
    "dataInicial": "10/03/2099",
    "dataFinal": null,
    "horarioInicial": "09:00",
    "horarioFinal": null,
    "exigeInscricao": 1,
    "gratuito": 1,
    "emiteCertificado": 0,
    "nomeOrganizador": "Organizador A",
    "descricao": "Descrição do evento de contrato A.",
    "inscricaoPeloSistema": 1,
    "dataInicioInscricoes": "01/02/2099",
    "dataFimInscricoes": "28/02/2099",
    "linkInscricao": "https://example.test/inscricao/a",
    "local": { "nome": "Auditório Principal" },
    "idioma": { "nome": "Português" },
    "modalidade": { "nome": "Presencial" },
    "tipo": { "nome": "Colóquio" },
    "anexos": [
        { "nome": "programa.pdf", "link": "https://example.test/programa.pdf" }
    ]
}
```

Tipos e observações:

- Datas (`dataInicial`, `dataFinal`, `dataInicioInscricoes`, `dataFimInscricoes`):
  string `d/m/Y` ou `null`.
- Horários (`horarioInicial`, `horarioFinal`): string `H:i` ou `null`.
- Booleanos persistidos (`exigeInscricao`, `gratuito`, `emiteCertificado`,
  `inscricaoPeloSistema`): inteiro `0`/`1`.
- Os campos `googleAgendaId` e `googleEventoId` foram removidos do payload com
  o descomissionamento da integração Google Calendar.
- `anexos` expõe apenas `nome` e `link`; `caminhoArquivo` e `eventoID` são ocultos.
- Campos internos (`id`, `cadastradorID`, `aprovado`, `slug`, foreign keys, timestamps) não são expostos.

## 4. Consumidor versionado

O consumidor externo é o shortcode WordPress em
`wordpress/proximas-defesas-shortcode.php`, agora versionado no repositório.
Ele consome `GET /api/defesas` e depende destes campos:

- `nivel`, `programa`, `data`, `horario`, `link`;
- `aluno.nome`, `aluno.sexo`, `aluno.orientadores[].nome`, `aluno.orientadores[].tipo`;
- `trabalho.titulo`, `trabalho.resumo`, `trabalho.palavrasChave`;
- `local.nome`;
- `banca.membros[].nome`, `banca.membros[].vinculo`, `banca.membros[].staptp`,
  `banca.membros[].instituicao.sigla`.

O endpoint é filtrável por `eventos_ime_defesas_endpoint` e usa
`https://eventos.ime.usp.br/api/defesas` por padrão
(`wordpress/proximas-defesas-shortcode.php:31`). O shortcode possui cache e
fallback de transiente; alterações no payload devem ser validadas contra ele.

## 5. Esquema versionado

Os payloads são verificados contra os esquemas JSON versionados ao lado do
consumidor:

- `docs/contracts/schemas/api-eventos.schema.json` — contrato de `/api/eventos`;
- `docs/contracts/schemas/api-defesas.schema.json` — contrato de `/api/defesas`.

Os dois esquemas usam `additionalProperties: false` em todos os níveis de
objeto, o que transforma a lista de permissão em uma garantia verificável: um
campo novo no modelo de persistência só chega ao público se for incluído
explicitamente no resource e no esquema. Qualquer alteração de campo, tipo,
nulidade, nome, ordenação ou formato de data exige atualizar fixtures, esquemas,
este documento e o consumidor WordPress.

## 6. Verificação

- Contrato: `tests/Feature/Api/ApiContractTest.php` compara a resposta de
  `/api/defesas` e `/api/eventos` com os fixtures congelados
  `tests/Fixtures/api/defesas.json` e `tests/Fixtures/api/eventos.json` e
  valida respostas e fixtures contra os esquemas versionados.
- Cabeçalho: as respostas públicas enviam `Content-Type: application/json`.
- Anexo: `tests/Feature/Attachment/AttachmentDownloadTest.php` usa `Storage::fake('local')`.
- E-mail: `tests/Feature/Mail/NotificationTest.php` usa `Mail::fake()`.
- Consumidor versionado: `git ls-files wordpress/proximas-defesas-shortcode.php`
  deve retornar o arquivo.
- Comando de suíte: `make test`.
