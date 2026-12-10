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

### RGN-003 — Escopo mínimo de testes de aceitação, paridade assíncrona e critério de pronto

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** O critério de pronto exige execução automatizada em integração contínua da suíte de aceitação dos fluxos prioritários e secundários, incluindo contrato das consultas públicas, leitura de anexos e imagens, testes negativos de autorização para todas as rotas privilegiadas e destrutivas, validação de enfileiramento assíncrono com trabalhador real e testes comportamentais de interface e acessibilidade.
- **Gatilhos e pré-condições:** Integração de alterações, encerramento de etapas e corte de versão.
- **Comportamento obrigatório:** Bloquear a integração sempre que falhar fluxo prioritário, teste de contrato, verificação negativa de autorização ou teste de fila assíncrona.
- **Vedações:** Substituir a suíte automatizada por verificação manual; manter teste que aprove comportamento de autorização incorreto; validar interface apenas por inspeção de texto estático.
- **DOS de origem:** `DOS-009`, `DOS-012`, `DOS-015`, `DOS-035`

### RGN-004 — Cutover com entregas imutáveis, cópia sob demanda e reversão segura

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Toda implantação relevante ocorre em janela programada com identificação imutável de imagem por resumo criptográfico do commit, retenção da imagem imediatamente anterior para reversão, cópia manual sob demanda de banco e armazenamento com soma de verificação validada antes de migrações e critério explícito de aborto, sob risco residual `RRS-005` fora das janelas de atualização.
- **Gatilhos e pré-condições:** Qualquer implantação candidata ou alteração de esquema em ambiente produtivo ou de homologação.
- **Comportamento obrigatório:** Impedir migrações na janela de implantação sem cópia validada; exigir verificação de integridade e captura de estado anterior antes de qualquer restauração; manter critério de aborto comunicado e reversão pela imagem anterior.
- **Vedações:** Implantar imagens mutáveis em produção; restaurar ambiente sem validar soma de verificação; promover versão sem métricas confiáveis.
- **DOS de origem:** `DOS-009`, `DOS-018`, `DOS-020`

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

### RGN-007 — Congelamento do tema institucional sob revisão trimestral e risco aceito

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A cópia atual do tema institucional permanece congelada com risco formalmente aceito em `RRS-001`, sujeita a revisão trimestral documentada de segurança e compatibilidade, não podendo ser declarada compatível sem evidência verificável.
- **Gatilhos e pré-condições:** Uso contínuo, revisão periódica de governança ou avaliação de incidente de segurança no tema.
- **Comportamento obrigatório:** Manter o registro de congelamento e executar revisão trimestral verificando necessidade de substituição ou correção de segurança.
- **Vedações:** Atualizar o tema silenciosamente; omitir a revisão trimestral; declarar suporte oficial sem teste.
- **DOS de origem:** `DOS-040`

### RGN-008 — Contrato público explícito por lista de permissão, ordenado e versionado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** O formato das consultas públicas de eventos e defesas é regido por camada explícita de serialização por lista de permissão desacoplada dos modelos de persistência, com normalização consistente de campos nulos, ordenação determinística explícita no banco de dados e esquema verificável versionado acompanhado do consumidor externo versionado.
- **Gatilhos e pré-condições:** Qualquer alteração de modelo, consulta, ordenação ou serialização das interfaces públicas.
- **Comportamento obrigatório:** Mapear exclusivamente os campos permitidos na saída pública; retornar valor nulo consistente para datas e horários ausentes; aplicar ordenação determinística explícita nas consultas públicas; validar respostas contra o esquema versionado.
- **Vedações:** Expor diretamente modelos de persistência por lista de exclusão; prometer ordenação ou nulidade não garantida pela consulta; alterar contrato sem versionamento e validação do consumidor.
- **DOS de origem:** `DOS-011`

### RGN-009 — Descontinuação da integração Google Calendar

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** A integração com o Google Calendar é descontinuada, com bloqueio de novas conexões, revogação dos tokens existentes e remoção da exposição pública do fluxo OAuth.
- **Gatilhos e pré-condições:** Rotas, jobs, models ou credenciais da integração Google.
- **Comportamento obrigatório:** Remover ou bloquear o fluxo de autorização; revogar tokens; tratar os dados legados conforme a política de retenção.
- **Vedações:** Manter rotas públicas de OAuth; manter refresh token ativo; recriar a integração informalmente.
- **DOS de origem:** `DOS-008`
- **Arquivos/componentes afetados:** `app/Http/Controllers/GoogleController.php`, `app/Models/GoogleCalendar.php`, `routes/web.php`, migration `2022_11_22_164433`

### RGN-010 — Importação acadêmica resiliente, isolada por aluno, com catálogo oficial e acionamento seguro

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A importação de defesas do sistema acadêmico ocorre por comando agendado com trava contra sobreposição, tempo limite, retentativa, isolamento de falha por discente com registro de rejeitados, validação de entrada contra catálogo oficial completo de cursos e níveis, alerta para códigos desconhecidos e ausência de identificador pessoal em registros técnicos; o acionamento manual deve usar requisição de escrita autenticada com os mesmos controles do comando, mantendo defesas sem local visíveis à secretaria para agendamento.
- **Gatilhos e pré-condições:** Execução agendada ou acionamento manual pela secretaria ou administração.
- **Comportamento obrigatório:** Isolar exceções individuais para que um registro inválido não interrompa os demais; emitir alerta quando surgir curso ou nível desconhecido; omitir o número institucional de identificação dos registros de log; exigir método seguro autenticado com proteção contra falsificação e trava no acionamento manual.
- **Vedações:** Interromper o lote inteiro por um único registro inválido; descartar silenciosamente cursos novos; gravar identificador pessoal nos logs da importação; disparar mutação de importação por requisição simples de leitura ou sem trava.
- **DOS de origem:** `DOS-017`, `DOS-025`, `DOS-029`, `DOS-033`

### RGN-011 — Retenção, anonimização segura, consistência transacional e atendimento assistido a titulares

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Inscrições e anexos seguem expurgo automatizado após o evento, e a exclusão de evento exige anonimização prévia de suas inscrições; dados acadêmicos seguem anonimização após o prazo de guarda preservando orientadores com outros vínculos ativos; atendimentos a titulares operam em canal assistido sob responsabilidade de Ayrton Douglas Freitas Guimarães, pelo correio eletrônico [REDACTED_EMAIL], com consistência transacional por quarentena, prazo curto para evidências contendo dados pessoais e limpeza automática por idade de registros técnicos e filas falhas.
- **Gatilhos e pré-condições:** Exclusão de evento, expiração de prazos de guarda ou recebimento de pedido de titular.
- **Comportamento obrigatório:** Aplicar anonimização de vínculo sem afetar cadastros ativos de orientadores compartilhados; assegurar que nenhum dado pessoal fique órfão após exclusão de evento; executar remoções em disco com quarentena e reconciliação; aplicar expiração às evidências com dados pessoais e limpeza periódica a registros técnicos e filas vencidas.
- **Vedações:** Reter indefinidamente inscrições órfãs ou arquivos de exportação com dados pessoais; executar efeitos irreversíveis em arquivos antes da confirmação transacional do banco; corromper orientadores ativos durante anonimização de ex-alunos.
- **DOS de origem:** `DOS-004`, `DOS-006`, `DOS-008`, `DOS-021`, `DOS-031`

### RGN-012 — Ciência versionada do aviso sob base contratual e minimização na inscrição pública

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A inscrição pública fundamenta-se na execução contratual e nos procedimentos preliminares do evento, exigindo confirmação versionada de ciência do aviso de privacidade em lugar de consentimento compulsório, e reduz os campos coletados ao estritamente necessário, mantendo exclusivamente o Código de Endereçamento Postal dentre os dados de endereço.
- **Gatilhos e pré-condições:** Exibição e submissão do formulário público de inscrição.
- **Comportamento obrigatório:** Exibir o aviso de privacidade com base legal contratual explícita e caixa rotulada como ciência do aviso; persistir versão e instante da confirmação de ciência; coletar apenas o Código de Endereçamento Postal no bloco de endereço, eliminando os demais campos residenciais e excessivos.
- **Vedações:** Exigir consentimento obrigatório como condição de inscrição sob base contratual; manter coleta compulsória de logradouro, cidade, estado, país ou departamento na ficha de inscrição.
- **DOS de origem:** `DOS-022`, `DOS-030`

### RGN-013 — Divulgação pública de dados acadêmicos com transparência em todas as superfícies

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A divulgação pública de defesas mantém os campos atuais, inclusive o atributo de sexo sob risco aceito em `RRS-003`, condicionada à exibição clara do aviso de divulgação pública e da base legal documentada em todas as páginas públicas que apresentem defesas, incluindo a página inicial e o painel de exibição com imagens.
- **Gatilhos e pré-condições:** Renderização de qualquer página pública ou consulta pública que divulgue defesas acadêmicas.
- **Comportamento obrigatório:** Exibir o aviso de divulgação pública e a base legal na página inicial, nas páginas de divulgação e em todos os painéis públicos de defesas; impedir ampliação de campos públicos sem nova deliberação.
- **Vedações:** Exibir dados acadêmicos em páginas públicas sem o correspondente aviso de privacidade; ampliar o conjunto de campos públicos sem base legal formal.
- **DOS de origem:** `DOS-026`

### RGN-014 — Impersonação controlada e atribuição automática de papel resiliente e sincronizada

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A impersonação mantém justificativa, escopo, expiração, registro persistente e comunicação ao titular; a atribuição automática de papel na criação de conta deve operar com tempo limite curto e tolerância a falhas para não indisponibilizar a autenticação, mantendo o registro de atribuição permanentemente sincronizado inclusive em revogações administrativas manuais.
- **Gatilhos e pré-condições:** Autenticação de novo usuário, início ou encerramento de impersonação e alteração administrativa de papéis.
- **Comportamento obrigatório:** Tratar falhas ou indisponibilidade na consulta externa durante o login sem bloquear o acesso autenticado; atualizar o estado do registro de atribuição de papel sempre que o administrador revogar o papel manualmente.
- **Vedações:** Permitir que erro na consulta externa de vínculo impeça o login de usuários; manter registro de atribuição automática como ativo após revogação administrativa do papel.
- **DOS de origem:** `DOS-038`

### RGN-015 — Idioma oficial e caminho de traduções

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** O pt-BR é o único idioma oficial; as traduções residem em `lang/` e a aplicação usa `locale=pt_BR`, com revisão das chaves efetivamente usadas.
- **Gatilhos e pré-condições:** Exibição de mensagens de validação, autenticação ou interface.
- **Comportamento obrigatório:** Mover as traduções para o caminho suportado; definir `locale=pt_BR`; revisar chaves para evitar retorno ao inglês.
- **Vedações:** Manter `resources/lang` como caminho principal; mensagens fixas no código como substituto de tradução; locale `en`.
- **DOS de origem:** `DOS-014`
- **Arquivos/componentes afetados:** `config/app.php`, `resources/lang`, `lang/`, views

### RGN-016 — Acessibilidade efetiva nos fluxos críticos e públicos

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Os fluxos críticos e as páginas públicas devem eliminar barreiras confirmadas de operação por teclado e leitor de tela, garantindo gatilhos focalizáveis para aprovação de eventos, controles expansíveis operáveis por teclado nas tabelas públicas, identificadores únicos no documento, diálogos modais semanticamente rotulados, anúncio acessível de erros e confirmações de sucesso e controle de pausa com respeito à redução de movimento em todos os painéis rotativos.
- **Gatilhos e pré-condições:** Exibição e operação de páginas públicas, painéis, formulários e telas administrativas.
- **Comportamento obrigatório:** Substituir elementos sem foco de teclado por botões nativos; eliminar identificadores literais duplicados; dotar modais de papel semântico e rótulos associados corretamente; anunciar erros de cliente e mensagens de sucesso em regiões vivas acessíveis; prover botão de pausa em todos os carrosséis públicos.
- **Vedações:** Manter ações críticas em elementos não focalizáveis por teclado; declarar conformidade com barreiras de nível básico presentes no código.
- **DOS de origem:** `DOS-019`

### RGN-017 — Validação centralizada e integralmente alinhada entre interface e servidor

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A validação permanece centralizada no servidor e refletida de modo idêntico no navegador, exigindo coerência absoluta quanto à obrigatoriedade de datas de inscrição quando habilitadas, ao formato aceito para documento de identidade, à opcionalidade e validação de endereço eletrônico de transmissão em defesas, às regras de datas e horários finais opcionais e à validação formal de correio eletrônico de usuários, com repopulação segura após erro.
- **Gatilhos e pré-condições:** Submissão e reexibição de formulários de inscrição, evento, defesa e usuário.
- **Comportamento obrigatório:** Alinhar regras, máscaras, rótulos de obrigatoriedade e limites de comprimento entre cliente e servidor; preservar dados preenchidos corretamente após erro de validação.
- **Vedações:** Rejeitar no navegador formatos aceitos pelo servidor; sinalizar campo opcional como obrigatório na interface; aceitar endereço de correio eletrônico malformado na gestão de usuários.
- **DOS de origem:** `DOS-032`

### RGN-018 — Idempotência no servidor, trava de duplo envio e confirmação destrutiva unificada

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Todos os formulários bloqueiam envios repetidos na interface e contam com idempotência verificada no servidor para prevenir duplicação de eventos e inscrições; toda ação destrutiva ou de despublicação em eventos e defesas exige diálogo modal acessível unificado que informe explicitamente os efeitos sobre anexos, inscrições e aprovação.
- **Gatilhos e pré-condições:** Submissão de formulários de cadastro ou edição e acionamento de despublicação ou exclusão em eventos e defesas.
- **Comportamento obrigatório:** Impor deduplicação e token de idempotência no servidor em complemento à trava visual; substituir diálogos nativos simples por modal acessível padronizado tanto na listagem quanto na visualização individual de eventos e na exclusão de defesas.
- **Vedações:** Confiar exclusivamente no bloqueio de botão no navegador para evitar registros duplicados; usar confirmação nativa simples que omita consequências destrutivas.
- **DOS de origem:** `DOS-007`, `DOS-019`, `DOS-034`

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

### RGN-021 — Eliminação de testes tautológicos, validação comportamental e contagens fiéis

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A suíte de testes não pode conter asserções tautológicas, importações sem uso ou verificações restritas a fragmentos estáticos de marcação quando houver comportamento interativo a validar, devendo exercitar o comportamento efetivo da aplicação e manter contagens atualizadas e verificáveis na documentação.
- **Gatilhos e pré-condições:** Manutenção da suíte automatizada e atualização de registros de verificação.
- **Comportamento obrigatório:** Remover testes tautológicos; migrar verificações de duplo envio, modais e acessibilidade para testes comportamentais e automatizados de acessibilidade; sincronizar contagens registradas com a execução real.
- **Vedações:** Manter testes que passem mesmo com a funcionalidade quebrada; publicar contagens históricas desatualizadas como retrato atual da suíte.
- **DOS de origem:** `DOS-035`

### RGN-022 — Documentação derivada da norma, fiel ao runtime real e sanitizada contra dados pessoais

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A documentação viva do sistema deriva exclusivamente da especificação normativa vigente, adota o código-fonte real como fonte de verdade do ambiente de execução em PHP 8.5 e Laravel 13, assinala como obsoleta a página introdutória anterior, passa por varredura obrigatória contra segredos e padrões de dados pessoais e mantém alinhados artefatos de estilo, versões de licenças e inventário real de rotas, sob risco residual `RRS-006` quanto aos relatórios brutos mantidos fora do controle de versão.
- **Gatilhos e pré-condições:** Produção, revisão ou aceite de documentação técnica e operacional do sistema.
- **Comportamento obrigatório:** Documentar o ambiente de execução efetivamente construído no código sem manter premissas ultrapassadas; marcar a página introdutória antiga como obsoleta; incluir verificação automatizada contra padrões de documentos pessoais, telefones, endereços eletrônicos reais e números institucionais na revisão documental; eliminar rotas inexistentes e versões desatualizadas dos registros de governança.
- **Vedações:** Declarar ambiente de execução divergente do código real; publicar links internos quebrados para diretórios ignorados pelo controle de versão; incluir dados pessoais reais ou credenciais na documentação.
- **DOS de origem:** `DOS-010`, `DOS-023`, `DOS-036`, `DOS-039`

### RGN-023 — Não persistência de PII em sessão não criptografada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Enunciado normativo:** Dados pessoais de inscrição não podem ser persistidos em sessão não criptografada; a repopulação usa retenção mínima ou sessão criptografada, com limpeza após o uso.
- **Gatilhos e pré-condições:** Erro de validação ou reexibição do formulário de inscrição.
- **Comportamento obrigatório:** Limitar a retenção do old input ao necessário; usar sessão criptografada quando houver persistência; limpar após o uso.
- **Vedações:** Gravar PII de inscrição em sessão em claro; manter dados em sessão após o uso.
- **DOS de origem:** `DOS-036`
- **Arquivos/componentes afetados:** `app/Http/Controllers/RegistrationController.php`, sessão, views

### RGN-024 — Cabeçalhos de segurança, proxies confiáveis e validação de domínio no proxy

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** O proxy reverso emite política de segurança de conteúdo compatível, transporte estrito seguro, proteção contra detecção indevida de tipo, política de referenciador e proteção contra enquadramento, complementados na aplicação pela restrição estrita dos proxies confiáveis aos endereços do proxy institucional e validação do domínio de destino.
- **Gatilhos e pré-condições:** Configuração do proxy reverso e tratamento de cabeçalhos encaminhados na aplicação.
- **Comportamento obrigatório:** Manter os cabeçalhos de segurança emitidos pelo proxy e validados externamente; configurar lista restrita de endereços confiáveis na aplicação; validar o domínio utilizado na geração de endereços assinados.
- **Vedações:** Aceitar cabeçalhos de encaminhamento de qualquer origem arbitrária; publicar o serviço sem cabeçalhos de segurança validados.
- **DOS de origem:** `DOS-037`

### RGN-025 — Autoridade exclusiva de moderação de eventos e autoria vinculada à sessão

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A aprovação e a invalidação de eventos são atos exclusivos de usuários autenticados com papel de Moderador ou Administrador, registrados em trilha histórica imutável; a autoria de eventos deve ser derivada exclusivamente do usuário autenticado na sessão, vedada a aceitação de identificador de autoria proveniente da requisição.
- **Gatilhos e pré-condições:** Criação, edição, aprovação ou invalidação de qualquer evento no sistema.
- **Comportamento obrigatório:** Exigir autenticação e verificação de papel no servidor para aprovar ou invalidar eventos; registrar de forma imutável o autor da decisão, a data, a hora, o estado anterior e a justificativa; fazer com que eventos cadastrados por operadores aguardem revisão independente de moderação; atribuir a autoria do evento exclusivamente a partir da sessão autenticada.
- **Vedações:** Permitir aprovação ou invalidação sem autenticação ou sem papel de moderação; permitir autoaprovação por operadores; apagar o histórico de aprovação anterior durante a invalidação; aceitar identificador de criador enviado pelo cliente.
- **DOS de origem:** `DOS-001`, `DOS-028`

### RGN-026 — Sanitização obrigatória de conteúdo rico e escape na exibição pública

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Todo conteúdo textual rico de eventos deve ser sanitizado no servidor por lista estrita de elementos e atributos permitidos antes da persistência ou exibição, e o título do evento deve ser sempre escapado como texto simples na renderização.
- **Gatilhos e pré-condições:** Submissão, atualização e exibição de título e descrição de eventos em páginas públicas ou administrativas.
- **Comportamento obrigatório:** Aplicar escape completo de marcação nos títulos em todas as páginas; aplicar sanitização baseada em lista de permissão na descrição no servidor; manter escape total como mitigação imediata enquanto o sanitizador não estiver ativo.
- **Vedações:** Renderizar marcação bruta não sanitizada proveniente de entrada de usuários; delegar a proteção contra injeção de código exclusivamente ao editor do navegador.
- **DOS de origem:** `DOS-002`

### RGN-027 — Visibilidade de anexos vinculada à aprovação do evento e expiração de link de moderação

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A visibilidade de arquivos anexados acompanha estritamente o estado do evento correspondente, sendo pública apenas para eventos aprovados e restrita ao criador e à moderação autenticados enquanto o evento estiver pendente; links assinados para revisão de eventos pendentes devem possuir prazo de expiração e vínculo nominal com a sessão autorizada.
- **Gatilhos e pré-condições:** Solicitação de transferência de arquivo anexado ou acesso a evento pendente por link assinado.
- **Comportamento obrigatório:** Verificar o estado de aprovação do evento antes de liberar a transferência pública de anexo; restringir anexos de eventos pendentes ao criador, moderadores e administradores autenticados; aplicar prazo de expiração aos links assinados enviados para moderação.
- **Vedações:** Permitir transferência anônima de anexos pertencentes a eventos não aprovados; emitir links assinados permanentes sem expiração ou sem validação de ator autorizado.
- **DOS de origem:** `DOS-003`

### RGN-028 — Eliminação de inscrições órfãs e preservação de orientadores com vínculos ativos

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A exclusão de um evento exige a anonimização prévia e irreversível de todas as inscrições vinculadas com registro na trilha de privacidade; a anonimização de discente deve incidir exclusivamente sobre o vínculo acadêmico expirado, preservando intacta a identidade de orientadores que mantenham outros orientandos ativos.
- **Gatilhos e pré-condições:** Exclusão de evento com inscritos ou execução de anonimização por retenção ou solicitação de titular envolvendo discente.
- **Comportamento obrigatório:** Anonimizar todos os dados pessoais das inscrições associadas antes de remover o evento e registrar a operação na trilha de privacidade; restringir a anonimização do relacionamento de orientação ao vínculo do discente expirado, sem alterar o cadastro de docentes vinculados a outros discentes.
- **Vedações:** Excluir evento mantendo dados pessoais de inscritos órfãos no banco; sobrescrever nome, identificador institucional ou gênero de orientador compartilhado com discentes ativos.
- **DOS de origem:** `DOS-004`, `DOS-006`

### RGN-029 — Admissão, unicidade, capacidade opcional e coerência no cadastro de inscrições

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A inscrição pública deve impedir duplicidades por evento e endereço de correio eletrônico normalizado, suportar limite opcional de capacidade máxima e exigir coerência entre a ativação de inscrição pelo sistema, a exigência de inscrição e o preenchimento da janela de datas do evento, sem lista de espera nem cancelamento autônomo pelo participante.
- **Gatilhos e pré-condições:** Cadastro ou edição de evento com inscrição pelo sistema e submissão de ficha pública de inscrição.
- **Comportamento obrigatório:** Impor restrição de unicidade por evento e endereço de correio eletrônico normalizado no servidor; respeitar o limite opcional de vagas quando definido no evento; exigir período válido de início e fim de inscrições sempre que a inscrição pelo sistema estiver habilitada; empregar mecanismo de idempotência no servidor com resposta explícita a reenvios.
- **Vedações:** Permitir múltiplas inscrições ativas para o mesmo endereço eletrônico no mesmo evento; salvar evento com inscrição pelo sistema habilitada sem janela de datas válida; oferecer fila de espera automática ou cancelamento público autônomo fora de nova deliberação.
- **DOS de origem:** `DOS-007`, `DOS-024`

### RGN-030 — Prazo curto para evidências de titulares, limpeza automática de trilhas e canal assistido designado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Arquivos de evidência contendo dados pessoais gerados no atendimento a titulares devem possuir prazo curto de expiração e descarte automático, preservando-se apenas a guarda mínima da trilha administrativa; registros técnicos de aplicação e filas falhas devem possuir rotina automática de eliminação por idade; o atendimento a titulares permanece em canal assistido sob responsabilidade de Ayrton Douglas Freitas Guimarães, pelo correio eletrônico institucional [REDACTED_EMAIL].
- **Gatilhos e pré-condições:** Geração de evidência de atendimento a titular, vencimento de prazo de retenção operacional e recebimento de pedidos de titulares.
- **Comportamento obrigatório:** Separar os metadados mínimos da trilha administrativa do conteúdo pessoal das evidências; aplicar expiração automática aos arquivos de evidência e limpeza periódica por idade a registros técnicos e filas vencidas; divulgar de modo claro o canal assistido, o prazo legal e o responsável formalmente designado.
- **Vedações:** Reter indefinidamente arquivos de exportação com dados pessoais; declarar prazos de retenção para registros técnicos e filas sem rotina automatizada correspondente; abrir portal público de autoatendimento sem nova deliberação.
- **DOS de origem:** `DOS-021`, `DOS-031`

### RGN-031 — Cópias de segurança manuais sob demanda e verificação obrigatória de restauração

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A execução das cópias de segurança do banco de dados e do armazenamento de arquivos permanece manual sob demanda antes de atualizações relevantes, sob risco residual formalmente aceito em `RRS-005`, sendo obrigatória a validação prévia de integridade por soma de verificação e captura de estado anterior antes de qualquer operação de restauração.
- **Gatilhos e pré-condições:** Preparação de janelas de atualização e execução de procedimentos de restauração de banco ou armazenamento.
- **Comportamento obrigatório:** Exigir verificação positiva de integridade do arquivo de cópia de segurança e registro de salvaguarda prévia antes de sobrescrever o ambiente em uma restauração; documentar explicitamente o regime manual sob demanda e o risco residual aceito.
- **Vedações:** Executar restauração destrutiva sem soma de verificação válida; declarar continuidade automatizada externa sem infraestrutura contratada e comprovada.
- **DOS de origem:** `DOS-018`, `DOS-020`

### RGN-032 — Propagação integral de variáveis de configuração ao ambiente de execução

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Toda variável de ambiente declarada no contrato de configuração de implantação deve ser efetivamente propagada aos contêineres de execução da aplicação, incluindo parâmetros de privacidade e retenção, canais de alerta, parâmetros de importação, criptografia de sessão e certificado de conexão segura com o banco de dados.
- **Gatilhos e pré-condições:** Alteração no contrato de variáveis de ambiente ou na definição da pilha de contêineres.
- **Comportamento obrigatório:** Garantir correspondência exata entre as variáveis documentadas como configuráveis e as variáveis injetadas nos serviços de aplicação, trabalhador de filas e agendador.
- **Vedações:** Documentar variável configurável no modelo de ambiente sem propagá-la ao contêiner em tempo de execução.
- **DOS de origem:** `DOS-027`

### RGN-033 — Restrição de servidores intermediários confiáveis e limite de taxa na inscrição pública

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A aplicação deve confiar exclusivamente nos endereços do servidor intermediário reverso institucional, validar o domínio de destino das requisições e impor limite de taxa de submissões no formulário público de inscrição.
- **Gatilhos e pré-condições:** Processamento de requisições encaminhadas pelo proxy reverso e submissão de inscrições públicas.
- **Comportamento obrigatório:** Restringir os proxies confiáveis aos endereços confirmados pela infraestrutura; impedir a falsificação de endereço de origem e de domínio na geração de links assinados; aplicar limitação de taxa por origem e destinatário na inscrição pública.
- **Vedações:** Manter confiança irrestrita em qualquer proxy intermediário em produção; expor submissão pública com disparo de correio eletrônico sem limitação de taxa.
- **DOS de origem:** `DOS-037`

### RGN-034 — Rastreabilidade na exclusão de defesas e fechamento formal de solicitações de correção

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A exclusão de defesas deve remover adequadamente todos os dependentes da banca com registro em trilha auditável, e o fluxo de solicitação de correção de dados por titulares deve prever etapa formal de execução e encerramento; as interfaces administrativas devem refletir fielmente os campos e permissões reais do servidor.
- **Gatilhos e pré-condições:** Exclusão de defesa acadêmica, atendimento de solicitação de correção por titular e renderização de telas de eventos e defesas.
- **Comportamento obrigatório:** Remover membros de banca vinculados na exclusão de defesa e registrar a autoria da remoção; prover mecanismo para concluir formalmente pedidos de correção na trilha de privacidade; eliminar referências a atributos inexistentes e divergências de permissão nas visualizações.
- **Vedações:** Deixar membros de banca órfãos após exclusão de defesa; manter solicitações de correção indefinidamente em estado inicial sem meio de encerramento.
- **DOS de origem:** `DOS-034`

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

### DTC-003 — Entregas imutáveis, cópia sob demanda e salvaguarda de restauração

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Implantar versões candidatas exclusivamente por identificadores imutáveis vinculados ao resumo criptográfico do commit, reter a imagem imediatamente anterior para reversão rápida, executar cópia manual sob demanda antes de atualizações e impor validação obrigatória de soma de verificação e captura de estado prévio antes de qualquer restauração.
- **Justificativa:** Imutabilidade de artefatos e verificação prévia de restauração eliminam ambiguidade na reversão e reduzem o risco operacional sob o regime de cópias manuais aceito em `RRS-005`.
- **Vedações:** Usar identificador mutável de última versão em entregas produtivas; autorizar restauração sem integridade criptográfica comprovada.
- **DOS de origem:** `DOS-009`, `DOS-018`, `DOS-020`

### DTC-004 — Pinagem por tag e revisão trimestral com advisories

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Diretriz:** Fixar versões em tags e executar revisão trimestral com monitoramento de advisories das bibliotecas institucionais.
- **Justificativa:** A pinagem elimina a não determinização e a revisão periódica mantém a promessa de patches auditável.
- **Vedações:** Referências móveis (`dev-master`); revisão sem registro de acompanhamento.
- **DOS de origem:** `DOS-005`
- **Arquivos/componentes afetados:** `composer.json`, `composer.lock`

### DTC-005 — Serialização pública explícita, nulos padronizados, ordenação determinística e esquema versionado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Encapsular as respostas públicas de eventos e defesas em camada dedicada de serialização por lista de permissão, normalizar valores ausentes para nulo consistente, impor ordenação explícita na consulta de banco e manter esquema verificável versionado em sincronia com o consumidor externo.
- **Justificativa:** Desacoplar o contrato externo da estrutura interna de persistência impede vazamento acidental de novos campos e elimina quebras silenciosas por divergência de nulos ou ordem de leitura.
- **Vedações:** Depender da serialização direta de modelos de banco para contratos públicos congelados; omitir cláusula de ordenação em contrato que declara ordem estável.
- **DOS de origem:** `DOS-011`

### DTC-006 — Importação isolada por discente, validação de entrada, método seguro e higiene de registros

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Configurar a importação agendada com trava, tempo limite, retentativa, isolamento de falha por discente com fila de rejeitados, validação contra catálogo oficial completo, alertas para códigos desconhecidos e omissão de identificadores pessoais em registros técnicos, fazendo com que o acionamento manual ocorra via requisição de escrita autenticada delegada ao mesmo comando protegido.
- **Justificativa:** Isolar registros inválidos garante continuidade da carga de defesas, enquanto o acionamento seguro e a higienização de logs previnem concorrência indevida e vazamento de dados pessoais.
- **Vedações:** Invocar a rotina de importação diretamente sem trava pela interface web; abortar todo o lote por falha em um único aluno; registrar número institucional em mensagens de log.
- **DOS de origem:** `DOS-017`, `DOS-025`, `DOS-029`, `DOS-033`

### DTC-007 — Retenção por entidade, anonimização de vínculos, quarentena transacional e canal assistido

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Estruturar a política por entidade para cobrir anonimização prévia de inscrições na exclusão de eventos, anonimização restrita ao vínculo na cadeia acadêmica compartilhada, quarentena e reconciliação em operações destrutivas, prazo curto de expiração para evidências com dados pessoais, limpeza por idade de registros técnicos e filas falhas e atendimento assistido sob responsável formalmente designado.
- **Justificativa:** Fecha as lacunas de retenção perpétua, efeitos parciais irreversíveis e corrupção de cadastros compartilhados identificadas no diagnóstico operacional.
- **Vedações:** Tratar arquivos e banco sem coordenação em solicitações destrutivas; deixar trilhas de evidência ou filas falhas sem prazo de expiração aplicado.
- **DOS de origem:** `DOS-004`, `DOS-006`, `DOS-008`, `DOS-021`, `DOS-031`

### DTC-008 — Impersonação auditável e atribuição automática de papel resiliente

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Manter a impersonação com justificativa, escopo, expiração, registro persistente e notificação ao titular, combinada a atribuição automática de papel tolerante a falhas externas durante o login e sincronizada com a trilha de atribuições em toda revogação administrativa.
- **Justificativa:** Garante disponibilidade do acesso autenticado mesmo sob instabilidade externa e mantém fidedigna a trilha explicável de papéis.
- **Vedações:** Bloquear a criação de sessão autenticada por erro em consulta externa de vínculo; divergir papéis efetivos do registro de atribuição auditável.
- **DOS de origem:** `DOS-038`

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

### DTC-011 — Integridade referencial física, cardinalidade única e tipos temporais nativos

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** O esquema relacional deve evoluir para integridade referencial física por chaves estrangeiras nas entidades centrais, restrição de unicidade nas relações um para um de trabalhos e bancas e tipos temporais nativos de data e horário após auditoria prévia e saneamento de registros órfãos e duplicados.
- **Justificativa:** A ausência de restrições físicas e o armazenamento de datas como texto permitem corrupção silenciosa, falhas de filtragem e duplicidade em concorrência.
- **Vedações:** Aplicar novas chaves estrangeiras ou restrições de unicidade sem levantamento prévio de inconsistências no legado; manter datas civis em colunas textuais livres após a migração planejada.
- **DOS de origem:** `DOS-005`

### DTC-012 — Consistência transacional, quarentena e reconciliação no atendimento a titulares

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Operações destrutivas de atendimento a titulares devem registrar a intenção e a evidência antes da execução, mover arquivos para quarentena, executar alterações de banco de dados em transação única e manter registro de reconciliação para efeitos fora do banco.
- **Justificativa:** Executar remoções irreversíveis em disco e registros antes da confirmação transacional produz estados parciais irrecuperáveis e trilhas inconsistentes.
- **Vedações:** Excluir arquivos definitivamente antes do encerramento bem-sucedido da transação de banco; marcar pedido como falho sem registrar quais efeitos já foram aplicados.
- **DOS de origem:** `DOS-008`

### DTC-013 — Integração contínua bloqueante, entregas imutáveis e higiene de dependências

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A entrega de código deve adotar esteira automatizada de integração contínua bloqueante executando a suíte de testes, análise estática e auditoria de vulnerabilidades, utilizar identificadores imutáveis por resumo criptográfico do commit com retenção da imagem imediatamente anterior, fixar imagens de base por resumo criptográfico, manter arquivos de trava completos e remover dependências de interface não utilizadas.
- **Justificativa:** Entregas manuais com identificadores mutáveis e dependências sem arquivo de trava impossibilitam rastreabilidade, reversão confiável e bloqueio de vulnerabilidades conhecidas.
- **Vedações:** Promover imagens mutáveis em janelas de entrega; manter pacotes vulneráveis não utilizados ou ecossistemas de dependências sem trava determinística.
- **DOS de origem:** `DOS-009`

### DTC-014 — Autorização centralizada por políticas e cobertura negativa obrigatória

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** As regras de autorização por recurso devem ser centralizadas em políticas e portões declarativos aplicados diretamente nas rotas privilegiadas, acompanhadas de testes negativos automatizados para todas as operações sensíveis e destrutivas.
- **Justificativa:** Verificações manuais repetidas em controladores facilitam omissões graves de controle de acesso e dificultam a manutenção da matriz de permissões.
- **Vedações:** Adicionar rotas administrativas ou destrutivas sem proteção declarativa na rota e sem teste negativo correspondente.
- **DOS de origem:** `DOS-012`

### DTC-015 — Decomposição dos serviços de privacidade por adaptadores dedicados

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Os serviços de retenção e atendimento a titulares devem ser decompostos pela extração de adaptadores dedicados para acesso a banco de dados, armazenamento de arquivos, registros e filas, preservando um orquestrador enxuto subordinado à configuração única de política de privacidade.
- **Justificativa:** A concentração de múltiplas responsabilidades de infraestrutura em dois serviços extensos impede testes unitários isolados e amplia o risco de regressão regulatória.
- **Vedações:** Expandir regras de privacidade por acesso direto indiscriminado a tabelas e arquivos dentro do orquestrador principal.
- **DOS de origem:** `DOS-013`

### DTC-016 — Limites de consultas, paginação, indexação, cache curto e topologia de host único

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** As listagens públicas e administrativas devem utilizar carregamento antecipado de relações, paginação ou teto explícito de registros, índices compatíveis com os filtros reais, cache de curta duração com invalidação orientada a eventos, limite superior nos painéis e na consulta pública e exportação assíncrona, declarando-se formalmente a restrição operacional de servidor único enquanto o estado permanecer local.
- **Justificativa:** Carregamentos sem limite e multiplicação de consultas por item degradam rapidamente sob crescimento de volume, enquanto estado local em arquivo impede escala horizontal real.
- **Vedações:** Introduzir novas consultas públicas ou administrativas sem carregamento antecipado e sem limite de resultados; prometer escala horizontal sem infraestrutura compartilhada de sessão, cache e armazenamento.
- **DOS de origem:** `DOS-014`

### DTC-017 — Enfileiramento integral de correio eletrônico e alinhamento de fila

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** Todas as notificações por correio eletrônico devem ser processadas de forma assíncrona em fila, com tempo de visibilidade da fila estritamente superior ao tempo limite de execução do trabalhador, monitoramento e alerta sobre tarefas falhas, vedação ao descarte silencioso em registro no ambiente de produção e validação automatizada com fila persistida e trabalhador ativo.
- **Justificativa:** Envios síncronos bloqueiam processos de atendimento sob lentidão do servidor de correio, e tempos desalinhados provocam reentrega duplicada de mensagens.
- **Vedações:** Enviar correio eletrônico de forma síncrona durante o atendimento de requisições; operar fila de produção com tempo de reentrega inferior ao tempo limite do trabalhador ou com modo de descarte silencioso sem alerta.
- **DOS de origem:** `DOS-015`

### DTC-018 — Observabilidade correlacionada, alerta de ausência e limites operacionais de contêineres

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A operação deve incorporar identificador de correlação por requisição, registros estruturados, métricas de fila, agendamentos e envio de correio, alerta automático de ausência de execução das rotinas agendadas, limites explícitos de memória e processamento, rotação de registros, verificações de disponibilidade e prontidão por papel de serviço e inicialização restritiva em falha.
- **Justificativa:** Sem correlação, limites de recursos e alerta de ausência, falhas silenciosas de rotinas agendadas e exaustão de memória ou disco só são percebidas após indisponibilidade prolongada.
- **Vedações:** Operar contêineres de produção sem limites de recursos ou sem rotação de registros; depender exclusivamente de registros de erro explícito sem monitorar a ausência de execução periódica.
- **DOS de origem:** `DOS-016`, `DOS-018`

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

### CTN-003 — Critério de pronto bloqueante em integração contínua

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-003`
- **Enunciado:** Verificar que a esteira automatizada exercita fluxos prioritários, autorização negativa, fila assíncrona e comportamento real de interface, bloqueando falhas.
- **Dado:** Uma alteração submetida para integração com a suíte automatizada configurada.
- **Quando:** A esteira de validação for executada.
- **Então:** Fluxos prioritários, contratos públicos, testes negativos de autorização, processamento em fila com trabalhador real e verificações comportamentais de interface executam automaticamente e qualquer falha impede a declaração de pronto.
- **DOS de origem:** `DOS-009`, `DOS-012`, `DOS-015`, `DOS-035`

### CTN-004 — Cutover imutável com cópia sob demanda e salvaguarda de restauração

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-004`, `DTC-003`
- **Enunciado:** Verificar entrega por imagem imutável, retenção da imagem anterior, cópia sob demanda validada e bloqueio de restauração sem integridade.
- **Dado:** Uma versão candidata preparada para janela de atualização.
- **Quando:** O procedimento de cutover ou uma operação de restauração for acionado.
- **Então:** A versão utiliza resumo criptográfico imutável com imagem anterior retida, há cópia sob demanda validada por soma de verificação antes de migrações, o critério de aborto está definido e qualquer restauração sem soma de verificação e salvaguarda prévia é bloqueada.
- **DOS de origem:** `DOS-009`, `DOS-018`, `DOS-020`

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

### CTN-007 — Tema congelado sob revisão trimestral documentada

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-007`
- **Enunciado:** Verificar manutenção do congelamento do tema institucional com registro de revisão trimestral.
- **Dado:** O tema institucional congelado sob `RRS-001`.
- **Quando:** A governança de dependências for avaliada ou atingir a janela trimestral.
- **Então:** O congelamento está mantido sem alterações silenciosas, a revisão trimestral está datada e registrada e não há declaração de compatibilidade sem evidência de teste.
- **DOS de origem:** `DOS-040`

### CTN-008 — Contrato público explícito por lista de permissão e ordenado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-008`, `DTC-005`
- **Enunciado:** Verificar que as consultas públicas respeitam a lista de permissão, retornam nulos padronizados, seguem ordenação explícita e validam contra o esquema versionado.
- **Dado:** Eventos e defesas cadastrados contendo campos nulos opcionais e registros em múltiplas datas.
- **Quando:** As consultas públicas forem executadas e submetidas ao teste de contrato.
- **Então:** Somente os campos da lista de permissão são retornados, campos ausentes são serializados como nulo consistente, a ordenação obedece à cláusula explícita e o payload satisfaz integralmente o esquema versionado.
- **DOS de origem:** `DOS-011`

### CTN-009 — Integração Google descontinuada

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-009`
- **Dado:** A decisão de descontinuar a integração.
- **Quando:** Um cliente acessar `/google/login` ou `/google/callback`.
- **Então:** O fluxo não inicia conexão e os tokens existentes estão revogados.

### CTN-010 — Importação resiliente, isolada, segura e sem dados pessoais em logs

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-010`, `DTC-006`
- **Enunciado:** Verificar isolamento de falhas por aluno, alerta de códigos desconhecidos, acionamento manual seguro e ausência de identificador pessoal nos registros técnicos.
- **Dado:** Um lote de importação contendo alunos válidos, um registro inválido e um curso desconhecido, além de tentativa de acionamento manual.
- **Quando:** A importação agendada ou manual for executada.
- **Então:** Os alunos válidos são importados normalmente, o registro inválido é isolado e reportado sem abortar o lote, o código desconhecido gera alerta, nenhum número institucional aparece nos logs, defesas sem local ficam visíveis à secretaria e o acionamento manual exige requisição segura autenticada com trava.
- **DOS de origem:** `DOS-017`, `DOS-025`, `DOS-029`, `DOS-033`

### CTN-011 — Ciclo de privacidade integral sem órfãos e com canal assistido designado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-011`, `DTC-007`
- **Enunciado:** Verificar atendimento transacional a titulares, expiração de evidências, limpeza por idade de registros e filas e preservação de orientadores ativos.
- **Dado:** Solicitações de titulares, inscrições vinculadas a evento excluído, orientadores compartilhados e registros técnicos vencidos.
- **Quando:** As rotinas de retenção, exclusão e atendimento a titulares forem executadas.
- **Então:** Não restam dados pessoais órfãos, orientadores ativos são preservados, efeitos em disco usam quarentena e reconciliação, evidências com dados pessoais expiram em prazo curto, registros e filas vencidas são eliminados por idade e o canal assistido indica o responsável designado.
- **DOS de origem:** `DOS-004`, `DOS-006`, `DOS-008`, `DOS-021`, `DOS-031`

### CTN-012 — Ciência versionada sob base contratual e coleta restrita ao CEP

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-012`
- **Enunciado:** Verificar que o formulário de inscrição apresenta ciência do aviso sob base contratual e limita o endereço ao Código de Endereçamento Postal.
- **Dado:** O formulário público de inscrição exibido a um participante.
- **Quando:** O formulário for renderizado e submetido.
- **Então:** A confirmação obrigatória identifica-se como ciência do aviso sob base contratual, sua versão e data ficam registradas e, dentre os dados de endereço, solicita-se exclusivamente o Código de Endereçamento Postal.
- **DOS de origem:** `DOS-022`, `DOS-030`

### CTN-013 — Divulgação pública com aviso presente em todas as superfícies

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-013`
- **Enunciado:** Verificar que todas as páginas públicas que exibem defesas mostram o aviso e a base legal mantendo o conjunto autorizado de campos.
- **Dado:** A página inicial, as páginas públicas de divulgação, os painéis de exibição de defesas e a consulta pública.
- **Quando:** Cada superfície pública for consultada.
- **Então:** Os campos públicos mantidos correspondem estritamente à decisão vigente e todas as páginas públicas de exibição apresentam o aviso de divulgação pública e sua base legal.
- **DOS de origem:** `DOS-026`

### CTN-014 — Impersonação auditável e atribuição automática resiliente

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-014`, `DTC-008`
- **Enunciado:** Verificar auditoria completa de impersonação, login tolerante a falha externa e sincronização na revogação de papéis.
- **Dado:** Uma sessão de impersonação, uma falha simulada na consulta externa durante novo login e uma revogação manual de papel pelo administrador.
- **Quando:** Os três eventos forem executados.
- **Então:** A impersonação registra justificativa, escopo, expiração e notificação ao titular, o login é concluído sem travamento mesmo diante da falha externa e a revogação administrativa atualiza imediatamente o registro de atribuição de papel.
- **DOS de origem:** `DOS-038`

### CTN-015 — Mensagens em pt-BR no caminho suportado

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-015`
- **Dado:** Um fluxo de validação ou autenticação.
- **Quando:** Uma mensagem for exibida.
- **Então:** A mensagem está em pt-BR, carregada de `lang/`, com `locale=pt_BR`.

### CTN-016 — Operabilidade integral por teclado e leitor de tela

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-016`
- **Enunciado:** Verificar eliminação das barreiras de teclado, semântica, anúncios e pausa nos fluxos críticos e públicos.
- **Dado:** As telas de aprovação individual de evento, listagens públicas expansíveis, edição de defesas, modais de cadastro rápido, inscrição e painéis de exibição.
- **Quando:** Operadas exclusivamente por teclado e avaliadas por verificação automatizada de acessibilidade e leitor de tela.
- **Então:** Todos os gatilhos e expansões recebem foco e são acionáveis por teclado, não existem identificadores duplicados, modais e mensagens de erro e sucesso são anunciados adequadamente e todos os carrosséis possuem pausa e respeito à redução de movimento.
- **DOS de origem:** `DOS-019`

### CTN-017 — Validação cliente e servidor integralmente alinhadas

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-017`
- **Enunciado:** Verificar alinhamento entre validações de cliente e servidor nos formulários de evento, inscrição, defesa e usuário.
- **Dado:** Entradas válidas e inválidas de datas de inscrição, documento de identidade, endereço de transmissão de defesa, eventos de dia único e correio eletrônico de usuário.
- **Quando:** Submetidas pelos formulários correspondentes.
- **Então:** Cliente e servidor aplicam regras coerentes sem bloqueios falsos nem aceitação de estados inválidos, mantendo repopulação segura após erro.
- **DOS de origem:** `DOS-032`

### CTN-018 — Idempotência no servidor e confirmação destrutiva unificada

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-018`
- **Enunciado:** Verificar prevenção de duplicidade no servidor e uso de modal acessível em todas as ações destrutivas de eventos e defesas.
- **Dado:** Formulários submetidos em duplicidade por reenvio de rede e ações de despublicação ou exclusão em eventos e defesas.
- **Quando:** Um reenvio atingir o servidor ou uma ação destrutiva for acionada.
- **Então:** O servidor impede a criação de registros duplicados e a interface apresenta diálogo modal acessível unificado descrevendo os efeitos da ação antes do envio.
- **DOS de origem:** `DOS-007`, `DOS-019`, `DOS-034`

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

### CTN-021 — Suíte comportamental sem tautologias e contagens atualizadas

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-021`
- **Enunciado:** Verificar ausência de asserções tautológicas, uso de validações comportamentais e fidelidade das contagens registradas.
- **Dado:** A suíte automatizada de testes e os documentos de verificação do projeto.
- **Quando:** A suíte for auditada e executada.
- **Então:** Não existem asserções tautológicas, as garantias de interface são comprovadas por comportamento real e as contagens documentadas correspondem ao estado efetivo da suíte.
- **DOS de origem:** `DOS-035`

### CTN-022 — Documentação derivada fiel ao runtime, higienizada e sem rotas inexistentes

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-022`
- **Enunciado:** Verificar fidelidade da documentação ao runtime PHP 8.5 e Laravel 13, obsolescência sinalizada da página introdutória anterior, ausência de dados pessoais e coerência dos artefatos.
- **Dado:** Os documentos produzidos no ciclo e os artefatos de governança do repositório.
- **Quando:** As checagens de prontidão e de varredura documental forem executadas.
- **Então:** O runtime documentado coincide com o código real, a página introdutória antiga está marcada como obsoleta, não há segredos nem padrões de dados pessoais na documentação, não existem links internos quebrados e versões de pacotes e rotas coincidem com a aplicação.
- **DOS de origem:** `DOS-010`, `DOS-023`, `DOS-036`, `DOS-039`

### CTN-023 — Ausência de PII em sessão em claro

- **Vigência:** Ativa (Criada no Ciclo 01)
- **Vinculação:** `RGN-023`
- **Dado:** Um erro de validação na inscrição.
- **Quando:** A sessão for inspecionada.
- **Então:** Não há PII em claro persistida além da retenção mínima e os dados são limpos após uso.

### CTN-024 — Cabeçalhos de segurança e restrição de proxies confiáveis

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-024`
- **Enunciado:** Verificar emissão completa dos cabeçalhos de segurança e rejeição de cabeçalhos de encaminhamento de origem não confiável.
- **Dado:** Uma resposta do proxy reverso e uma requisição com cabeçalhos de origem e domínio forjados fora da lista confiável.
- **Quando:** Os cabeçalhos da resposta e o endereço gerado pela aplicação forem inspecionados.
- **Então:** A resposta inclui todos os cabeçalhos de segurança exigidos e a aplicação ignora cabeçalhos encaminhados por proxies não autorizados.
- **DOS de origem:** `DOS-037`

### CTN-025 — Autoridade de moderação e autoria de sessão

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-025`, `DTC-014`
- **Enunciado:** Verificar que apenas moderadores e administradores aprovam ou invalidam eventos com trilha imutável e que a autoria deriva exclusivamente da sessão autenticada.
- **Dado:** Um evento pendente, um usuário autenticado sem papel de moderação, um operador, um moderador e um visitante anônimo.
- **Quando:** Cada ator tentar aprovar ou invalidar o evento, ou criar um evento informando identificador de outro usuário na requisição.
- **Então:** Visitantes e usuários sem papel de moderação são bloqueados, operadores criam eventos pendentes sem autoaprovação, a aprovação e a invalidação por moderador registram trilha imutável e a autoria gravada corresponde sempre ao usuário autenticado na sessão.
- **DOS de origem:** `DOS-001`, `DOS-012`, `DOS-028`

### CTN-026 — Neutralização de conteúdo malicioso em eventos

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-026`
- **Enunciado:** Verificar que títulos e descrições contendo código executável são neutralizados antes da exibição ao público.
- **Dado:** Um evento submetido com marcas de código executável no título e na descrição.
- **Quando:** O evento for salvo e exibido nas páginas públicas, de detalhe e de inscrição.
- **Então:** O título é exibido escapado como texto puro, a descrição preserva apenas marcação permitida e nenhum código executável é renderizado no navegador.
- **DOS de origem:** `DOS-002`

### CTN-027 — Restrição de anexos e expiração de link de moderação

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-027`
- **Enunciado:** Verificar que anexos de eventos pendentes exigem autorização e que o link assinado de moderação expira.
- **Dado:** Um evento pendente e um evento aprovado, ambos com arquivos anexados e link assinado enviado à moderação.
- **Quando:** Um visitante anônimo solicitar a transferência do anexo de cada evento ou acessar o link assinado após o vencimento do prazo.
- **Então:** O anexo do evento aprovado é entregue, o anexo do evento pendente é negado a visitantes anônimos e permitido apenas ao criador e à moderação autenticados, e o link expirado é rejeitado.
- **DOS de origem:** `DOS-003`

### CTN-028 — Exclusão de evento sem órfãos e preservação de orientador compartilhado

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-028`
- **Enunciado:** Verificar que excluir evento anonimiza suas inscrições e que anonimizar discente preserva orientador com outros orientandos ativos.
- **Dado:** Um evento com inscrições vinculadas e um orientador associado simultaneamente a um discente expirado e a um discente com defesa futura.
- **Quando:** O evento for excluído e a rotina de anonimização for aplicada ao discente expirado.
- **Então:** Todas as inscrições do evento excluído são anonimizadas com registro na trilha de privacidade, sem dados pessoais órfãos, e apenas o vínculo do discente expirado é anonimizado, mantendo intacto o nome e o cadastro do orientador na defesa futura.
- **DOS de origem:** `DOS-004`, `DOS-006`

### CTN-029 — Integridade referencial física, unicidade estrutural e datas tipadas

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `DTC-011`
- **Enunciado:** Verificar que o esquema impõe chaves estrangeiras, unicidade nas relações um para um e tipos temporais nativos.
- **Dado:** O banco de dados migrado após auditoria e saneamento prévio de registros legados.
- **Quando:** Forem tentadas inserções com referência inexistente, duplicação de trabalho ou banca para a mesma defesa ou gravação de data de calendário inválida.
- **Então:** O banco de dados rejeita as operações inválidas por restrição física e ordena corretamente as consultas temporais.
- **DOS de origem:** `DOS-005`

### CTN-030 — Unicidade, capacidade opcional, coerência de evento e idempotência

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-029`
- **Enunciado:** Verificar prevenção de duplicidade, respeito ao limite de vagas, coerência das opções do evento e idempotência de submissão.
- **Dado:** Um evento com inscrição pelo sistema e capacidade definida, e formulários de evento e inscrição submetidos em duplicidade.
- **Quando:** Um evento for salvo com inscrição habilitada sem datas, um mesmo correio eletrônico tentar inscrever-se duas vezes, o limite de vagas for atingido ou uma submissão for reenviada.
- **Então:** O cadastro incoerente do evento é rejeitado, inscrições duplicadas e excedentes à capacidade são impedidas com mensagem clara e reenvios idempotentes não geram registros repetidos.
- **DOS de origem:** `DOS-007`, `DOS-024`

### CTN-031 — Transacionalidade, quarentena, expiração de evidências e canal assistido

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-030`, `DTC-012`
- **Enunciado:** Verificar que falhas durante atendimento destrutivo não produzem estado parcial irrecuperável, que evidências expiram e que o canal assistido está documentado.
- **Dado:** Uma solicitação destrutiva de titular com arquivos anexados, registros técnicos antigos e filas falhas vencidas.
- **Quando:** Ocorrer uma falha simulada durante a transação ou forem executadas as rotinas periódicas de expiração e limpeza.
- **Então:** Os arquivos permanecem recuperáveis em quarentena em caso de reversão do banco, as evidências contendo dados pessoais são descartadas ao fim do prazo curto mantendo-se a trilha mínima, registros e filas vencidas são limpos por idade e o canal assistido exibe o responsável formalmente designado.
- **DOS de origem:** `DOS-008`, `DOS-021`, `DOS-031`

### CTN-032 — Esteira automatizada bloqueante e entregas imutáveis

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `DTC-013`
- **Enunciado:** Verificar que a esteira bloqueia regressões e vulnerabilidades e que imagens e dependências usam referências imutáveis.
- **Dado:** Uma alteração submetida à integração contínua e os manifestos de dependências e contêineres do projeto.
- **Quando:** A esteira executar testes, análise estática e auditoria de dependências, ou uma imagem for construída para entrega.
- **Então:** Falhas de teste ou vulnerabilidades não justificadas bloqueiam a integração, os arquivos de trava existem para todos os ecossistemas mantidos, pacotes não utilizados foram removidos e a imagem é identificada por resumo criptográfico imutável.
- **DOS de origem:** `DOS-009`

### CTN-033 — Isolamento dos adaptadores de privacidade

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `DTC-015`
- **Enunciado:** Verificar que a lógica de privacidade pode ser testada por adaptadores isolados sem acoplamento monolítico.
- **Dado:** Os serviços de retenção e atendimento a titulares refatorados em adaptadores de banco, arquivos, registros e filas.
- **Quando:** Forem executados testes unitários das regras de retenção e atendimento a titulares.
- **Então:** Cada regra é verificada isoladamente com duplos de adaptador e obedece integralmente à política centralizada.
- **DOS de origem:** `DOS-013`

### CTN-034 — Limites de consultas, paginação e restrição de servidor único

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `DTC-016`
- **Enunciado:** Verificar eliminação de multiplicação de consultas, aplicação de paginação e teto e declaração da topologia de servidor único.
- **Dado:** Uma massa representativa de eventos, defesas e inscrições nas listagens públicas, administrativas e nos painéis.
- **Quando:** As páginas e consultas públicas forem carregadas sob aumento de volume de registros.
- **Então:** O número de consultas por requisição mantém-se limitado por carregamento antecipado e índices, as listagens respeitam paginação ou teto explícito e a documentação declara a restrição de servidor único.
- **DOS de origem:** `DOS-014`

### CTN-035 — Entrega assíncrona de mensagens e alinhamento da fila

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `DTC-017`
- **Enunciado:** Verificar que notificações são enfileiradas com tempos coerentes e monitoradas contra falhas silenciosas.
- **Dado:** O sistema configurado com fila persistida em banco de dados e trabalhador ativo.
- **Quando:** Um evento for cadastrado ou aprovado, uma inscrição for concluída ou ocorrer falha simulada no servidor de correio.
- **Então:** A requisição responde sem bloqueio síncrono de correio, o tempo de reentrega excede o tempo limite do trabalhador, falhas geram registro e alerta e o modo de descarte silencioso em registro é impedido em produção.
- **DOS de origem:** `DOS-015`

### CTN-036 — Observabilidade, alerta de ausência, limites e verificação de restauração

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-031`, `DTC-018`
- **Enunciado:** Verificar correlação de registros, monitoramento de ausência de rotinas, limites de contêineres e bloqueio de restauração sem integridade comprovada.
- **Dado:** A pilha de contêineres em operação, as rotinas agendadas e um arquivo de cópia de segurança preparado para ensaio de restauração.
- **Quando:** Uma requisição atravessar aplicação e fila, uma rotina agendada deixar de rodar no prazo esperado ou uma restauração for iniciada sem soma de verificação válida.
- **Então:** Os registros estruturados compartilham o mesmo identificador de correlação, a ausência da rotina dispara alerta, os contêineres respeitam limites de recursos e rotação de registros com verificações de saúde por papel e a restauração sem integridade validada é bloqueada.
- **DOS de origem:** `DOS-016`, `DOS-018`, `DOS-020`

### CTN-037 — Propagação de variáveis e endurecimento da borda de inscrição

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-032`, `RGN-033`
- **Enunciado:** Verificar que todas as variáveis documentadas chegam ao contêiner e que proxies não confiáveis e excesso de inscrições são bloqueados.
- **Dado:** A configuração da pilha de contêineres e a superfície pública de inscrição sob proxy reverso.
- **Quando:** Forem definidas variáveis de privacidade, alerta, importação, sessão e certificado seguro, ou forem enviados cabeçalhos encaminhados forjados e rajadas de submissões na inscrição.
- **Então:** Todas as variáveis têm efeito real na aplicação em execução, cabeçalhos de origem não confiável são ignorados e o excesso de submissões recebe bloqueio por limite de taxa.
- **DOS de origem:** `DOS-027`, `DOS-037`

### CTN-038 — Auditoria de exclusão de defesa e conclusão de correção

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Vinculação:** `RGN-034`
- **Enunciado:** Verificar a limpeza completa e auditada na exclusão de defesa e o encerramento formal de pedidos de correção.
- **Dado:** Uma defesa com banca e membros associados e uma solicitação de correção registrada por titular.
- **Quando:** A defesa for excluída e a solicitação de correção for processada pelo operador.
- **Então:** Nenhum membro de banca permanece órfão, a exclusão gera registro auditável de autoria e data, e a solicitação de correção transita formalmente para estado concluído com evidência.
- **DOS de origem:** `DOS-034`

## 5. Riscos Residuais Ativos (`RRS-001` a `RRS-004`)

### RRS-001 — Tema USP congelado sem correções sob revisão trimestral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A cópia congelada do tema institucional não recebe correções automáticas nem monitoramento pelo auditor padrão de pacotes, podendo afetar o layout ou demandar correção de segurança futura.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 pela manutenção do congelamento com revisão trimestral obrigatória, preservando a estabilidade visual do sistema.
- **Mitigação remanescente:** Congelamento documentado, revisão trimestral datada e reavaliação imediata caso surja vulnerabilidade de segurança ou incompatibilidade crítica.
- **DOS de origem:** `DOS-040`

### RRS-002 — Passivo GPL latente sob uso interno

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** O uso de dependências GPL em projeto declarado MIT permanece latente; uma mudança futura de uso pode configurar distribuição e exigir abertura do código.
- **Motivo da aceitação:** Decisão `[A]` da Opção de `DOS-004`, registrada em 2026-11-29 20:25:43 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Registro de uso interno, veto a distribuição sem decisão formal e reavaliação antes de qualquer publicação.
- **DOS de origem:** `DOS-004`

### RRS-003 — Exposição pública do campo sexo mantida sob transparência integral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A divulgação pública de defesas mantém o atributo de sexo de discentes, orientadores e membros de banca para preservação do contrato congelado com consumidores externos.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 para evitar quebra do contrato público vigente e dos painéis de exibição.
- **Mitigação remanescente:** Exibição obrigatória do aviso de divulgação pública e da base legal em todas as páginas públicas que exibam defesas, inclusive página inicial e painel com imagens.
- **DOS de origem:** `DOS-026`

### RRS-004 — Falhas de acessibilidade remanescentes fora dos fluxos críticos

- **Vigência:** Ativa (Aceito no Ciclo 01)
- **Risco:** Fluxos não críticos mantêm barreiras de acessibilidade até a correção faseada, com dívida documentada e prazo.
- **Motivo da aceitação:** Decisão combinada `[A]` para fluxos críticos e `[C]` para o restante, em `DOS-015`, registrada em 2026-11-29 20:48:13 pelo Decisor do Ciclo 01.
- **Mitigação remanescente:** Dívida documentada com prazo, priorização por bloqueio de tarefa e teste por tecnologia assistiva nos fluxos críticos.
- **DOS de origem:** `DOS-015`

### RRS-005 — Risco operacional por manutenção de cópias de segurança manuais sob demanda

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A manutenção da execução manual de cópias de segurança apenas sob demanda antes de atualizações, sem agendamento automático e sem armazenamento externo ao servidor, expõe o sistema a perda de dados produzidos fora das janelas de atualização e a indisponibilidade em caso de falha integral do servidor.
- **Motivo da aceitação:** Decisão humana pela alternativa de manutenção do processo manual sob demanda no Ciclo 02, para evitar custos imediatos de automação e armazenamento externo.
- **Mitigação remanescente:** Execução obrigatória antes de atualizações relevantes, validação de soma de verificação e captura de estado prévio antes de qualquer restauração, além de verificação periódica do backup central da infraestrutura.
- **DOS de origem:** `DOS-020`

### RRS-006 — Risco de prova documental externa não versionada

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Criada no Ciclo 02)
- **Enunciado:** A manutenção dos relatórios brutos de auditoria fora do controle de versão e o prosseguimento apenas com documentos derivados da especificação normativa, marcando a página introdutória anterior como obsoleta, impedem a verificação direta das provas brutas em clones limpos do repositório.
- **Motivo da aceitação:** Decisão humana no Ciclo 02 para manter o repositório enxuto e evitar incorporar grande volume de relatórios brutos ao histórico de código.
- **Mitigação remanescente:** Garantir que nenhum documento versionado contenha referências internas quebradas para arquivos ignorados e manter a especificação normativa vigente como fonte soberana.
- **DOS de origem:** `DOS-023`
