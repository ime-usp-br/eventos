# DELIBERAÇÃO DO CICLO 02 — MODO HÍBRIDO v2

- **Ciclo:** 02
- **Origem:** importação determinística do Modo Híbrido v2.

## 1. Resumo da Rodada (Ciclo 02)

- **Itens no escopo aprovado:** 40
- **Aprovadas:** 40
- **Adiadas:** 0
- **Descartadas:** 0

## 2. Ata das Deliberações do Ciclo 02

### DOS-001 — Autoridade, segregação e trilha de aprovação e invalidação de evento

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Curadoria exclusiva por Moderador e Administrador com trilha imutável de decisões
- **Condicionantes do decisor:** Atualizar o teste automatizado que atualmente aprova evento com usuário comum sem papel de moderação e assegurar que eventos cadastrados por operadores aguardem revisão independente.
- **Vedações (opções rejeitadas):** [B] Operador continua autoaprovando seus eventos com escopo declarado; [C] Qualquer usuário autenticado aprova com registro apenas em log de aplicação.
- **Impacto normativo:** Cria `RGN-025`, `CTN-025`.
- **Justificativa da decisão:** Restaura a segregação real entre quem propõe e quem publica eventos institucionais e cria registro histórico imutável indispensável para auditorias e resolução de disputas.

### DOS-002 — Sanitização do conteúdo rico de evento

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: sanitizar a descrição rica de eventos no servidor por lista estrita de elementos e atributos permitidos e aplicar escape completo ao título, adotando escape total como mitigação imediata até a ativação do sanitizador.
- **Condicionantes do decisor:** Preservar a formatação legítima permitida pelo editor após a ativação da sanitização no servidor.
- **Vedações (opções rejeitadas):** Adotar exclusivamente texto simples ou marcação restrita eliminando o editor rico; manter renderização de marcação bruta não sanitizada.
- **Impacto normativo:** Cria `RGN-026`, `CTN-026`.
- **Justificativa da decisão:** Neutraliza vulnerabilidade bloqueante de injeção de código executável nas páginas públicas sem inviabilizar a formatação básica de divulgações acadêmicas.

### DOS-003 — Visibilidade de anexos e eventos pendentes

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Anexo acompanha integralmente a visibilidade do evento, público apenas quando aprovado e restrito ao criador e à moderação autenticados enquanto pendente, com prazo de expiração e verificação de ator no link assinado
- **Condicionantes do decisor:** Revisar testes automatizados que atualmente pressupõem transferência anônima de anexos sem evento aprovado.
- **Vedações (opções rejeitadas):** [B] Bloquear qualquer transferência de anexo pendente inclusive para moderadores e criador; [C] Manter todos os anexos públicos por identificador sequencial aceitando o risco de exposição.
- **Impacto normativo:** Cria `RGN-027`, `CTN-027`.
- **Justificativa da decisão:** Elimina o vazamento lateral de materiais não moderados e de eventuais dados pessoais de terceiros, mantendo o acesso legítimo de conferência para criadores e moderadores autenticados.

### DOS-004 — Ciclo de vida de evento versus inscrições órfãs

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [B] Anonimizar irreversivelmente todas as inscrições vinculadas antes de excluir o evento
- **Condicionantes do decisor:** Registrar a operação na trilha de privacidade e assegurar que nenhum dado pessoal permaneça órfão e fora do ciclo de retenção após a exclusão.
- **Vedações (opções rejeitadas):** [A] Excluir inscrições em cascata destruindo o histórico quantitativo; [C] Bloquear permanentemente a exclusão de eventos com inscritos; manutenção do comportamento anterior que abandona dados pessoais sem vínculo.
- **Impacto normativo:** Cria `RGN-028`, `CTN-028`; altera `RGN-011`, `DTC-007`, `CTN-011`.
- **Justificativa da decisão:** Cumpre o princípio de eliminação de dados pessoais sem destruir a evidência estatística de participação nem impor bloqueio operacional impeditivo.

### DOS-005 — Integridade referencial, cardinalidade e tipagem temporal

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: auditar registros órfãos previamente, implementar chaves estrangeiras restritivas no núcleo e anulação de vínculo onde o histórico anonimizado exigir, impor restrição de unicidade nas relações um para um de trabalhos e bancas e migrar datas e horários civis para tipos temporais nativos com carga de saneamento.
- **Condicionantes do decisor:** Executar levantamento somente de leitura de registros órfãos e duplicados antes de aplicar restrições físicas e preservar compatibilidade com a anonimização de inscrições e de vínculos de orientação deliberadas neste ciclo.
- **Vedações (opções rejeitadas):** Aplicar exclusões em cascata indiscriminadas ou manter colunas temporais em formato textual livre sem migração planejada.
- **Impacto normativo:** Cria `DTC-011`, `CTN-029`.
- **Justificativa da decisão:** Estabelece garantias estruturais no banco de dados contra referências inválidas, duplicidade de bancas ou teses e comparações textuais incorretas de datas.

### DOS-006 — Identidade e amplitude da anonimização de orientadores

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Anonimizar exclusivamente o vínculo acadêmico com o discente expirado, preservando o cadastro de orientadores que mantenham outros orientandos ativos
- **Condicionantes do decisor:** Adequar a modelagem do vínculo entre orientador e discente para registrar a anonimização da relação sem sobrescrever os dados cadastrais do docente compartilhado.
- **Vedações (opções rejeitadas):** [B] Reter a associação do discente até que todos os vínculos do orientador expirem; [C] Substituir toda a modelagem por tabela separada de pseudônimos neste ciclo; sobrescrever o registro compartilhado do orientador.
- **Impacto normativo:** Cria `RGN-028`, `CTN-028`; altera `RGN-011`, `DTC-007`, `CTN-011`.
- **Justificativa da decisão:** Garante o cumprimento da anonimização devida ao discente expirado sem corromper defesas futuras nem gerar duplicação de orientadores ativos nas importações seguintes.

### DOS-007 — Idempotência e prevenção de duplicidade de evento e inscrição

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: normalizar datas antes da busca de existência de eventos, impor restrição de unicidade por evento e endereço eletrônico normalizado nas inscrições e adotar token de idempotência por submissão com resposta explícita a reenvios.
- **Condicionantes do decisor:** Normalizar endereços eletrônicos para letras minúsculas sem espaços laterais antes de verificar unicidade.
- **Vedações (opções rejeitadas):** Adotar apenas token de formulário sem unicidade no banco, mantendo deduplicação apenas na leitura.
- **Impacto normativo:** Cria `RGN-029`, `CTN-030`; altera `RGN-018`, `CTN-018`.
- **Justificativa da decisão:** Elimina duplicidades causadas por reenvio de rede ou incompatibilidade de formato de datas que a trava visual do navegador não consegue impedir sozinha.

### DOS-008 — Consistência transacional no atendimento ao titular

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: registrar a intenção e a evidência antes da execução destrutiva, transferir arquivos para quarentena, aplicar as alterações de banco em transação única e manter registro de reconciliação para efeitos externos ao banco.
- **Condicionantes do decisor:** Manter compatibilidade com o prazo curto de expiração das evidências contendo dados pessoais deliberado neste ciclo.
- **Vedações (opções rejeitadas):** Apagar arquivos definitivamente antes da confirmação da transação de banco ou adotar quarentena sem registro prévio de reconciliação.
- **Impacto normativo:** Cria `DTC-012`, `CTN-031`; altera `RGN-011`, `DTC-007`, `CTN-011`.
- **Justificativa da decisão:** Evita a ocorrência de exclusões parciais irreversíveis e assegura trilha confiável do estado efetivamente aplicado em caso de falha intermediária.

### DOS-009 — Esteira de entrega, entregas imutáveis e cadeia de suprimentos

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: adotar integração contínua bloqueante com execução da suíte de testes, análise estática e auditoria de vulnerabilidades, exigir identificadores imutáveis por resumo criptográfico do commit com retenção da imagem imediatamente anterior, versionar a configuração de ambiente, fixar imagens de base por resumo criptográfico, criar arquivos de trava completos e remover pacotes de interface não utilizados.
- **Condicionantes do decisor:** Execução da esteira remota condicionada à disponibilidade de executor na plataforma de repositório da instituição.
- **Vedações (opções rejeitadas):** Manter entregas manuais baseadas em identificadores mutáveis ou conservar dependências vulneráveis sem uso e sem trava.
- **Impacto normativo:** Cria `DTC-013`, `CTN-032`; altera `RGN-003`, `RGN-004`, `DTC-003`, `CTN-003`, `CTN-004`.
- **Justificativa da decisão:** Estabelece rede de segurança automatizada contra regressões e vulnerabilidades e assegura proveniência e reversão confiável em todas as entregas.

### DOS-010 — Baseline oficial de runtime e coerência documental

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: adotar o código-fonte real como fonte de verdade, documentando PHP 8.5 e Laravel 13 como ambiente efetivo e distinguindo o ambiente em execução das etapas formais ainda pendentes no programa de atualização.
- **Condicionantes do decisor:** Aplicar em harmonia com a decisão de assinalar a página introdutória anterior do repositório como obsoleta.
- **Vedações (opções rejeitadas):** Omitir a versão de ambiente nos documentos derivados ou perpetuar afirmação ultrapassada de PHP 8.4 contra o código real.
- **Impacto normativo:** Altera `RGN-022`, `CTN-022`.
- **Justificativa da decisão:** Impede que a documentação viva nasça em contradição aberta com os manifestos e com a imagem efetivamente construída no repositório.

### DOS-011 — Contrato público, serialização explícita e versionamento

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: criar camada explícita de serialização por lista de permissão para as consultas públicas de eventos e defesas, padronizar campos ausentes para valor nulo consistente, adicionar ordenação explícita no banco de dados e derivar esquema verificável versionado dos exemplos congelados.
- **Condicionantes do decisor:** Preservar integralmente o conjunto de campos públicos autorizados, inclusive o atributo de sexo mantido em deliberação própria.
- **Vedações (opções rejeitadas):** Manter a serialização direta dos modelos de banco por lista de exclusão ou remover da especificação as garantias de nulidade e ordenação.
- **Impacto normativo:** Altera `RGN-008`, `DTC-005`, `CTN-008`.
- **Justificativa da decisão:** Desacopla o contrato público de alterações internas do banco de dados, elimina vazamento acidental de novos atributos e torna verificáveis a nulidade e a ordenação.

### DOS-012 — Modelo centralizado de autorização e testes negativos

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: adotar políticas e portões declarativos de autorização por recurso aplicados diretamente nas rotas privilegiadas, acompanhados de testes negativos obrigatórios para todas as operações sensíveis e destrutivas.
- **Condicionantes do decisor:** Incorporar integralmente as restrições de moderação de eventos e de visibilidade de anexos deliberadas neste ciclo.
- **Vedações (opções rejeitadas):** Manter verificações manuais dispersas nos controladores sem proteção declarativa de rota nem cobertura de testes negativos.
- **Impacto normativo:** Cria `DTC-014`, `CTN-025`; altera `RGN-003`, `CTN-003`.
- **Justificativa da decisão:** Centraliza o controle de acesso em uma fronteira auditável única e impede que futuras rotas esqueçam verificações obrigatórias.

### DOS-013 — Decomposição dos serviços de privacidade e atendimento a titulares

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: extrair adaptadores dedicados para acesso a banco de dados, armazenamento de arquivos, registros técnicos e filas a partir dos serviços de privacidade, mantendo um orquestrador enxuto subordinado à configuração única da política.
- **Condicionantes do decisor:** Preservar integralmente a semântica e os prazos definidos na configuração de privacidade vigente.
- **Vedações (opções rejeitadas):** Adiar indefinidamente a modularização ou manter acoplamento direto monolítico a todas as camadas de infraestrutura.
- **Impacto normativo:** Cria `DTC-015`, `CTN-033`.
- **Justificativa da decisão:** Reduz a complexidade concentrada nos serviços de privacidade e permite testar regras regulatórias de forma isolada e previsível.

### DOS-014 — Capacidade, paginação, índices, cache e topologia de escala

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: aplicar carregamento antecipado de relações, paginação ou teto explícito e índices nas consultas públicas e administrativas, adotar cache curto com invalidação por evento, limitar painéis e consultas públicas com exportação assíncrona e documentar formalmente a restrição operacional de servidor único.
- **Condicionantes do decisor:** Declarar com clareza na documentação técnica que o sistema opera em servidor único enquanto sessão, cache e armazenamento permanecerem locais.
- **Vedações (opções rejeitadas):** Investir neste ciclo em infraestrutura distribuída externa de cache e armazenamento de objetos sem demanda validada ou prometer escala horizontal inexistente.
- **Impacto normativo:** Cria `DTC-016`, `CTN-034`.
- **Justificativa da decisão:** Elimina gargalos imediatos de consultas excessivas e memória sem adicionar infraestrutura desproporcional ao porte atual do sistema.

### DOS-015 — Assincronia, tempo limite e entrega de correio eletrônico

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: processar todas as mensagens eletrônicas de forma assíncrona em fila, ajustar o tempo de visibilidade da fila acima do tempo limite do trabalhador, configurar alerta de tarefas falhas, impedir descarte silencioso em registro no ambiente de produção e validar o fluxo com fila persistida e trabalhador real.
- **Condicionantes do decisor:** Garantir que aprovações e criações de eventos não bloqueiem requisições aguardando resposta do servidor de correio.
- **Vedações (opções rejeitadas):** Manter envios síncronos em requisições de usuários ou agrupar notificações em lote único sem controle individual de falhas.
- **Impacto normativo:** Cria `DTC-017`, `CTN-035`; altera `RGN-003`, `CTN-003`.
- **Justificativa da decisão:** Evita indisponibilidade causada por lentidão do servidor de correio, impede reentrega duplicada de mensagens e elimina a perda silenciosa de notificações.

### DOS-016 — Observabilidade, alerta de ausência e retenção operacional

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: introduzir identificador de correlação por requisição, registros estruturados, métricas de fila, agendamentos e correio eletrônico e alerta automático de ausência de execução das rotinas agendadas, com retenção operacional definida.
- **Condicionantes do decisor:** Alinhar os prazos de retenção dos registros técnicos à política de limpeza por idade deliberada neste ciclo.
- **Vedações (opções rejeitadas):** Delegar integralmente a observabilidade a ferramenta externa não integrada ou manter apenas registros textuais sem alerta de ausência.
- **Impacto normativo:** Cria `DTC-018`, `CTN-036`.
- **Justificativa da decisão:** Elimina a cegueira operacional em incidentes e garante detecção imediata caso as rotinas agendadas de importação ou retenção deixem de executar.

### DOS-017 — Contrato e resiliência da importação do sistema acadêmico

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: isolar falhas individualmente por discente com fila e relatório de registros rejeitados, encaminhar o acionamento manual ao mesmo comando protegido por trava e tempo limite, adotar camada de validação da entrada externa e aplicar tempo limite curto com contingência na consulta durante o login.
- **Condicionantes do decisor:** Operar em consonância com o catálogo oficial completo de cursos e níveis deliberado para a importação.
- **Vedações (opções rejeitadas):** Adotar validação superficial sem isolamento de falhas por aluno ou manter o acionamento manual contornando travas e limites.
- **Impacto normativo:** Altera `RGN-010`, `DTC-006`, `CTN-010`.
- **Justificativa da decisão:** Impede que um único registro malformado paralise toda a atualização de defesas e evita que falhas externas afetem o acesso autenticado.

### DOS-018 — Verificações de saúde, inicialização, limites e salvaguarda de restauração

- **Natureza:** DIRETRIZ_TECNICA_RECOMENDADA
- **Resolução:** APROVADA
- **Escolha vencedora:** Diretriz técnica recomendada aprovada tacitamente em lote: definir limites explícitos de memória e processamento e rotação de registros para todos os contêineres, instituir verificações de disponibilidade e prontidão por papel de serviço, manter inicialização restritiva em falha com tempo limite coerente e exigir soma de verificação e salvaguarda prévia antes de qualquer restauração.
- **Condicionantes do decisor:** Respeitar a política de execução manual sob demanda das cópias de segurança deliberada neste ciclo.
- **Vedações (opções rejeitadas):** Delegar limites e monitoramento integralmente ao provedor externo sem proteções declaradas na pilha de contêineres.
- **Impacto normativo:** Cria `RGN-031`, `DTC-018`, `CTN-036`; altera `RGN-004`, `DTC-003`, `CTN-004`.
- **Justificativa da decisão:** Protege o servidor contra esgotamento de memória e disco, torna falhas de trabalhadores e agendadores visíveis e adiciona proteção contra restaurações corrompidas.

### DOS-019 — Correção de controles de acessibilidade inoperáveis

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: substituir gatilhos sem destino de foco por botões acessíveis, tornar expansíveis por teclado as linhas de tabelas públicas, corrigir identificadores literais duplicados na edição de defesas, adicionar papéis e rótulos semânticos aos diálogos modais, anunciar erros e confirmações de sucesso em regiões vivas e incluir controle de pausa e respeito à redução de movimento no painel de exibição com imagens.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Manutenção das barreiras de acessibilidade de nível básico identificadas nas telas críticas e públicas.
- **Impacto normativo:** Altera `RGN-016`, `RGN-018`, `CTN-016`, `CTN-018`.
- **Justificativa da decisão:** Remove impedimentos objetivos que inviabilizam a conclusão de tarefas essenciais por usuários de teclado e leitores de tela.

### DOS-020 — Perda tolerável de dados, recuperação e cópias de segurança

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [C] Manter o processo manual de execução de cópias de segurança sob demanda antes de atualizações
- **Condicionantes do decisor:** Registrar formalmente o risco residual para eventos ocorridos fora das janelas de atualização e preservar a exigência de validação criptográfica de integridade antes de qualquer restauração.
- **Vedações (opções rejeitadas):** [A] Implementar agendamento automático, armazenamento externo ao servidor e ensaio trimestral obrigatório neste ciclo; [B] Transferir integralmente a política de cópias para provedor externo sem controle próprio.
- **Impacto normativo:** Cria `RGN-031`, `RRS-005`, `CTN-036`; altera `RGN-004`, `DTC-003`, `CTN-004`.
- **Justificativa da decisão:** Evita custos e encargos imediatos de infraestrutura externa de armazenamento, registrando de forma transparente o risco operacional assumido fora das janelas programadas.

### DOS-021 — Retenção de evidências de atendimento a titulares e trilhas administrativas

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Estabelecer prazo curto de retenção para arquivos de evidência contendo dados pessoais e guarda mínima da trilha administrativa, com limpeza automática por idade de registros técnicos e filas vencidas
- **Condicionantes do decisor:** Submeter os prazos específicos à ratificação do Encarregado de Dados e da Assessoria Jurídica.
- **Vedações (opções rejeitadas):** [B] Guardar apenas resumo criptográfico e contagens eliminando qualquer evidência temporária; [C] Manter arquivos com dados pessoais e trilhas por prazo prolongado sem separação.
- **Impacto normativo:** Cria `RGN-030`, `CTN-031`; altera `RGN-011`, `DTC-007`, `CTN-011`.
- **Justificativa da decisão:** Equilibra a obrigação de prestar contas com o princípio da minimização, impedindo o acúmulo perpétuo de dados pessoais em arquivos de exportação e filas vencidas.

### DOS-022 — Base legal e semântica da confirmação na inscrição pública

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Renomear a confirmação obrigatória para ciência do aviso de privacidade e manter a base legal contratual
- **Condicionantes do decisor:** Adequar o rótulo exibido no formulário, os textos de tradução e a documentação semântica do registro persistido.
- **Vedações (opções rejeitadas):** [B] Criar consentimento granular separado para finalidades opcionais inexistentes; [C] Manter a redação atual de consentimento compulsório sob base contratual.
- **Impacto normativo:** Altera `RGN-012`, `CTN-012`.
- **Justificativa da decisão:** Elimina a contradição entre a base contratual declarada e a exigência compulsória de consentimento, preservando a prova versionada de transparência ao participante.

### DOS-023 — Governança documental, guarda da prova e verificação

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [C] Prosseguir apenas com documentos derivados da especificação normativa vigente e marcar a página introdutória anterior do repositório como obsoleta
- **Condicionantes do decisor:** Manter os relatórios brutos de auditoria fora do controle de versão sem deixar referências internas quebradas na documentação versionada e registrar o risco residual correspondente.
- **Vedações (opções rejeitadas):** [A] Versionar a totalidade dos relatórios brutos de auditoria no repositório de código; [B] Declarar links externos condicionais para relatórios não versionados.
- **Impacto normativo:** Cria `RRS-006`; altera `RGN-022`, `CTN-022`.
- **Justificativa da decisão:** Mantém o repositório enxuto e concentra a documentação viva naquilo que deriva diretamente da norma soberana, evitando duplicação de relatórios brutos.

### DOS-024 — Regras de admissão, capacidade, desistência e coerência de evento

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [B] Exigir unicidade de inscrição por evento, suportar limite opcional de capacidade e validar a coerência entre as opções e o período de inscrições do evento, sem lista de espera nem cancelamento próprio pelo participante
- **Condicionantes do decisor:** Manter desistências sob atendimento da organização do evento até eventual nova deliberação.
- **Vedações (opções rejeitadas):** [A] Implementar fila de espera automática e cancelamento autônomo público neste ciclo; [C] Manter a inscrição sem unicidade nem validação coerente das opções do evento.
- **Impacto normativo:** Cria `RGN-029`, `CTN-030`.
- **Justificativa da decisão:** Assegura listas de inscritos fidedignas e impede o cadastro de eventos com inscrição aberta sem janela válida, sem acrescentar complexidade operacional desnecessária.

### DOS-025 — Escopo oficial de cursos e publicação de defesas importadas

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Manter catálogo oficial completo de cursos e níveis, emitir alerta quando surgir código desconhecido e manter defesas sem local visíveis à operação para conclusão do agendamento
- **Condicionantes do decisor:** Validar a relação completa de cursos e níveis junto à fonte acadêmica institucional.
- **Vedações (opções rejeitadas):** [B] Manter o mapa parcial atual registrando pendência manual; [C] Importar automaticamente qualquer curso gerando siglas derivadas sem homologação.
- **Impacto normativo:** Altera `RGN-010`, `DTC-006`, `CTN-010`.
- **Justificativa da decisão:** Garante cobertura integral dos programas de pós-graduação com siglas corretas e evita omissão silenciosa de defesas ainda pendentes de sala.

### DOS-026 — Divulgação pública do atributo de sexo nas defesas

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Manter o atributo de sexo na divulgação pública das defesas com exibição obrigatória do aviso de divulgação pública e base legal documentada em todas as páginas públicas
- **Condicionantes do decisor:** Estender a exibição do aviso à página inicial e ao painel de exibição com imagens, preservando o registro de risco residual aceito.
- **Vedações (opções rejeitadas):** [B] Remover o atributo de sexo alterando o contrato congelado; [C] Restringir a consulta do atributo a consumidores autenticados.
- **Impacto normativo:** Altera `RGN-013`, `CTN-013`, `RRS-003`.
- **Justificativa da decisão:** Mantém estabilidade do contrato congelado com o portal institucional e amplia a transparência de privacidade para a totalidade das superfícies públicas.

### DOS-027 — Contrato de variáveis e propagação ao contêiner

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: propagar integralmente nos serviços da pilha de contêineres todas as variáveis configuráveis declaradas no modelo de ambiente, incluindo privacidade, canais de alerta, parâmetros de importação, criptografia de sessão e certificado seguro do banco de dados.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Manutenção de variáveis documentadas que sejam silenciosamente ignoradas em tempo de execução.
- **Impacto normativo:** Cria `RGN-032`, `CTN-037`.
- **Justificativa da decisão:** Garante que ajustes operacionais e regulatórios definidos no ambiente de implantação surtam efeito real na aplicação.

### DOS-028 — Autoria de evento derivada exclusivamente do usuário autenticado

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: remover o identificador de cadastrador das regras de entrada de criação e edição de eventos e derivar a autoria exclusivamente da sessão autenticada.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Aceitar identificador de autoria proveniente de campos enviados pelo cliente.
- **Impacto normativo:** Cria `RGN-025`, `CTN-025`.
- **Justificativa da decisão:** Impede falsificação de autoria e protege o controle de permissão de edição e exclusão baseado na posse do evento.

### DOS-029 — Remoção de identificador pessoal dos registros técnicos da importação

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: remover ou mascarar o número institucional de identificação pessoal nos avisos de log gerados durante a importação de defesas, registrando apenas contexto técnico não identificável.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Gravar identificadores pessoais correlacionáveis em registros técnicos de infraestrutura.
- **Impacto normativo:** Altera `RGN-010`, `DTC-006`, `CTN-010`.
- **Justificativa da decisão:** Elimina vazamento de dados pessoais em canal secundário fora do alcance das rotinas de anonimização do banco.

### DOS-030 — Minimização de dados de endereço e departamento na inscrição

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [B] Reduzir os campos coletados na ficha pública de inscrição ao estritamente necessário
- **Condicionantes do decisor:** Dentre os dados de endereço do participante, manter exclusivamente o Código de Endereçamento Postal (CEP), eliminando a obrigatoriedade e a coleta de logradouro completo, cidade, estado, país e departamento.
- **Vedações (opções rejeitadas):** [A] Manter todos os campos residenciais e de departamento como obrigatórios; [C] Manter todos os campos residenciais completos como opcionais no formulário.
- **Impacto normativo:** Altera `RGN-012`, `CTN-012`.
- **Justificativa da decisão:** Concretiza o princípio da minimização da coleta na inscrição pública, reduzindo o passivo de dados pessoais sem prejudicar a operação do evento.

### DOS-031 — Canal de atendimento ao titular de dados

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Manter o canal assistido de atendimento a titulares de dados devidamente documentado
- **Condicionantes do decisor:** Designar formalmente Ayrton Douglas Freitas Guimarães, pelo correio eletrônico institucional [REDACTED_EMAIL], como responsável pelo atendimento assistido aos pedidos de titulares.
- **Vedações (opções rejeitadas):** [B] Construir portal autenticado de autoatendimento neste ciclo; [C] Abrir formulário público de solicitações de titulares sem autenticação prévia.
- **Impacto normativo:** Cria `RGN-030`, `CTN-031`; altera `RGN-011`, `DTC-007`, `CTN-011`.
- **Justificativa da decisão:** Assegura verificação humana da identidade do requerente e evita expor nova superfície pública sujeita a fraudes, definindo claramente a responsabilidade institucional.

### DOS-032 — Alinhamento de validação entre interface e servidor

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: alinhar integralmente a validação de cliente e servidor quanto à obrigatoriedade de datas de inscrição quando habilitadas, ao formato do documento de identidade, à obrigatoriedade e validação de endereço de transmissão em defesas, às regras de datas e horários finais opcionais e à validação de formato de correio eletrônico de usuários.
- **Condicionantes do decisor:** Aplicar em compatibilidade com as regras de coerência de eventos e minimização de inscrição deliberadas neste ciclo.
- **Vedações (opções rejeitadas):** Manter divergências entre regras do navegador e regras de validação do servidor.
- **Impacto normativo:** Altera `RGN-017`, `CTN-017`.
- **Justificativa da decisão:** Impede tanto a rejeição indevida de dados legítimos pelo navegador quanto a gravação de estados inválidos no servidor.

### DOS-033 — Método seguro para acionar a importação manual de defesas

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: converter o acionamento manual da importação de defesas em requisição de escrita autenticada protegida contra falsificação entre sites, com confirmação prévia e utilização da mesma trava e tempo limite do comando agendado.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Manter acionamento de mutação pesada de estado por requisição simples de leitura sem trava.
- **Impacto normativo:** Altera `RGN-010`, `DTC-006`, `CTN-010`.
- **Justificativa da decisão:** Impede disparos acidentais ou induzidos por links e elimina concorrência indevida com a rotina agendada de importação.

### DOS-034 — Trilha de exclusão de defesas, correção de titular e alinhamento de visualizações

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: remover membros de banca vinculados com registro de auditoria na exclusão de defesas, concluir o fluxo de execução e fechamento para solicitações de correção de dados por titulares e eliminar atributos inexistentes e divergências de permissão nas visualizações de eventos e defesas.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Deixar membros de banca órfãos, manter pedidos de correção sem conclusão formal ou preservar divergências visuais em telas administrativas.
- **Impacto normativo:** Cria `RGN-034`, `CTN-038`; altera `RGN-018`, `CTN-018`.
- **Justificativa da decisão:** Completa a rastreabilidade de operações destrutivas, fecha o ciclo de atendimento de correção de titulares e corrige inconsistências de interface.

### DOS-035 — Saneamento de testes frágeis, tautológicos e contagens documentadas

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: remover asserções tautológicas, substituir verificações estáticas de marcação em duplo envio e acessibilidade por testes comportamentais e automatizados de acessibilidade, cobrir fluxos críticos e manter as contagens documentadas alinhadas à realidade.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Manter testes sem poder de detecção de defeito real ou contagens desatualizadas em documentos de verificação.
- **Impacto normativo:** Altera `RGN-003`, `RGN-021`, `CTN-003`, `CTN-021`.
- **Justificativa da decisão:** Eleva a confiabilidade da suíte automatizada para que ela proteja comportamentos efetivos em vez de detalhes cosméticos de marcação.

### DOS-036 — Sanitização e varredura contra dados pessoais na documentação

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: incluir verificação automatizada contra padrões de documentos pessoais, correio eletrônico real, telefones e números institucionais no procedimento de revisão documental, aplicando sanitização antes do aceite.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Restringir a varredura documental apenas a padrões de credenciais técnicas omitindo dados pessoais.
- **Impacto normativo:** Altera `RGN-022`, `CTN-022`.
- **Justificativa da decisão:** Previne vazamento acidental de dados pessoais reais na documentação viva produzida para o projeto.

### DOS-037 — Restrição de proxies confiáveis e proteção contra abuso na inscrição

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: restringir os servidores intermediários confiáveis aos endereços do proxy reverso institucional, validar o domínio de destino das requisições e aplicar limitação de taxa por origem e destinatário no formulário público de inscrição.
- **Condicionantes do decisor:** Confirmar os endereços reais do proxy reverso junto à infraestrutura antes da ativação em produção.
- **Vedações (opções rejeitadas):** Manter confiança irrestrita em qualquer intermediário ou expor o envio de inscrições sem limitação de taxa.
- **Impacto normativo:** Cria `RGN-033`, `CTN-037`; altera `RGN-024`, `CTN-024`.
- **Justificativa da decisão:** Bloqueia a falsificação de endereço de origem e de domínio em links assinados e contém ataques de inundação de inscrições e correio eletrônico.

### DOS-038 — Resiliência do login e sincronização de papéis na revogação

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: tornar tolerante a falhas a consulta externa de vínculo funcional executada no primeiro login e sincronizar imediatamente o registro de atribuição de papel quando um papel for revogado administrativamente.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Bloquear autenticação de usuários por indisponibilidade externa ou manter registros de atribuição automática desatualizados após revogação manual.
- **Impacto normativo:** Altera `RGN-014`, `DTC-008`, `CTN-014`.
- **Justificativa da decisão:** Protege a disponibilidade do fluxo prioritário de autenticação e preserva a fidedignidade da trilha explicável de concessão e contestação de papéis.

### DOS-039 — Correção de divergências documentais residuais

- **Natureza:** CORRECAO_TECNICA_UNANIME
- **Resolução:** APROVADA
- **Escolha vencedora:** Correção técnica unânime aprovada: alinhar a configuração de estilo ao ambiente de execução real, atualizar a versão registrada de pacotes sob dupla licença no registro de uso interno e remover rota inexistente do inventário documental.
- **Condicionantes do decisor:** Nenhuma condicionante adicional.
- **Vedações (opções rejeitadas):** Manter referências a versões antigas de linguagem ou rotas inexistentes nos documentos de governança.
- **Impacto normativo:** Altera `RGN-022`, `CTN-022`.
- **Justificativa da decisão:** Elimina inconsistências factuais residuais que comprometem a confiança na documentação técnica e de conformidade.

### DOS-040 — Manutenção do tema institucional congelado

- **Natureza:** DELIBERACAO_POLITICA_NEGOCIO
- **Resolução:** APROVADA
- **Escolha vencedora:** [A] Manter o congelamento do tema visual institucional com revisão trimestral obrigatória
- **Condicionantes do decisor:** Preservar o risco residual formalmente aceito e registrar a avaliação trimestral de segurança e compatibilidade.
- **Vedações (opções rejeitadas):** [B] Abrir projeto de substituição completa do tema visual institucional neste ciclo.
- **Impacto normativo:** Altera `RGN-007`, `CTN-007`, `RRS-001`.
- **Justificativa da decisão:** Preserva a estabilidade visual e evita reforma onerosa de todas as telas sem ocorrência de vulnerabilidade que imponha substituição imediata.

### Itens fora de escopo

Nenhum item da pauta de deliberação recebeu resolução de adiamento ou descarte neste ciclo; todos os itens deliberados receberam resolução aprovada e integram o escopo obrigatório da Seção 4.

### Vedações do ciclo

- É vedado alterar ou revogar qualquer invariante canônica global do Ciclo 01 (`INV-001`, `INV-002`, `INV-003`, `INV-004` e `INV-005`), incluindo o veto à distribuição sob licenças copyleft e a vedação à reativação da integração com agenda externa descontinuada, sem desbloqueio humano formal e auditado.
- É vedado implementar qualquer alternativa explicitamente rejeitada na Ata acima, em especial: autoaprovação de eventos por operadores, acesso anônimo a anexos pendentes, exclusão em cascata que destrua a contagem estatística de inscrições, retenção perpétua de inscrições órfãs, sobrescrita de cadastro de orientadores ativos durante anonimização, agendamento obrigatório de backup externo neste ciclo, consentimento compulsório sob base contratual, coleta de endereço completo além do Código de Endereçamento Postal, portal público de autoatendimento para titulares, versionamento de relatórios brutos de auditoria no repositório de código, lista de espera ou cancelamento público autônomo na inscrição e substituição do tema institucional congelado.
- É vedado editar diretamente a especificação normativa consolidada fora da mesclagem atômica conduzida pelo motor de governança, bem como alterar os registros de governança de uso interno, de licença ou a definição do congelamento do tema fora do escopo expressamente autorizado pelos itens aprovados na Seção 4.

## 3. Delta Normativo do Ciclo 02

### 3.1 Novas regras criadas neste ciclo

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

### 3.2 Regras de ciclos anteriores alteradas neste ciclo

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

### RGN-024 — Cabeçalhos de segurança, proxies confiáveis e validação de domínio no proxy

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** O proxy reverso emite política de segurança de conteúdo compatível, transporte estrito seguro, proteção contra detecção indevida de tipo, política de referenciador e proteção contra enquadramento, complementados na aplicação pela restrição estrita dos proxies confiáveis aos endereços do proxy institucional e validação do domínio de destino.
- **Gatilhos e pré-condições:** Configuração do proxy reverso e tratamento de cabeçalhos encaminhados na aplicação.
- **Comportamento obrigatório:** Manter os cabeçalhos de segurança emitidos pelo proxy e validados externamente; configurar lista restrita de endereços confiáveis na aplicação; validar o domínio utilizado na geração de endereços assinados.
- **Vedações:** Aceitar cabeçalhos de encaminhamento de qualquer origem arbitrária; publicar o serviço sem cabeçalhos de segurança validados.
- **DOS de origem:** `DOS-037`

### DTC-003 — Entregas imutáveis, cópia sob demanda e salvaguarda de restauração

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** Implantar versões candidatas exclusivamente por identificadores imutáveis vinculados ao resumo criptográfico do commit, reter a imagem imediatamente anterior para reversão rápida, executar cópia manual sob demanda antes de atualizações e impor validação obrigatória de soma de verificação e captura de estado prévio antes de qualquer restauração.
- **Justificativa:** Imutabilidade de artefatos e verificação prévia de restauração eliminam ambiguidade na reversão e reduzem o risco operacional sob o regime de cópias manuais aceito em `RRS-005`.
- **Vedações:** Usar identificador mutável de última versão em entregas produtivas; autorizar restauração sem integridade criptográfica comprovada.
- **DOS de origem:** `DOS-009`, `DOS-018`, `DOS-020`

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

### CTN-024 — Cabeçalhos de segurança e restrição de proxies confiáveis

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Vinculação:** `RGN-024`
- **Enunciado:** Verificar emissão completa dos cabeçalhos de segurança e rejeição de cabeçalhos de encaminhamento de origem não confiável.
- **Dado:** Uma resposta do proxy reverso e uma requisição com cabeçalhos de origem e domínio forjados fora da lista confiável.
- **Quando:** Os cabeçalhos da resposta e o endereço gerado pela aplicação forem inspecionados.
- **Então:** A resposta inclui todos os cabeçalhos de segurança exigidos e a aplicação ignora cabeçalhos encaminhados por proxies não autorizados.
- **DOS de origem:** `DOS-037`

### RRS-001 — Tema USP congelado sem correções sob revisão trimestral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A cópia congelada do tema institucional não recebe correções automáticas nem monitoramento pelo auditor padrão de pacotes, podendo afetar o layout ou demandar correção de segurança futura.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 pela manutenção do congelamento com revisão trimestral obrigatória, preservando a estabilidade visual do sistema.
- **Mitigação remanescente:** Congelamento documentado, revisão trimestral datada e reavaliação imediata caso surja vulnerabilidade de segurança ou incompatibilidade crítica.
- **DOS de origem:** `DOS-040`

### RRS-003 — Exposição pública do campo sexo mantida sob transparência integral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A divulgação pública de defesas mantém o atributo de sexo de discentes, orientadores e membros de banca para preservação do contrato congelado com consumidores externos.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 para evitar quebra do contrato público vigente e dos painéis de exibição.
- **Mitigação remanescente:** Exibição obrigatória do aviso de divulgação pública e da base legal em todas as páginas públicas que exibam defesas, inclusive página inicial e painel com imagens.
- **DOS de origem:** `DOS-026`

### 3.3 Regras de ciclos anteriores revogadas neste ciclo

### 3.4 Riscos residuais aceitos neste ciclo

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

### RRS-001 — Tema USP congelado sem correções sob revisão trimestral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A cópia congelada do tema institucional não recebe correções automáticas nem monitoramento pelo auditor padrão de pacotes, podendo afetar o layout ou demandar correção de segurança futura.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 pela manutenção do congelamento com revisão trimestral obrigatória, preservando a estabilidade visual do sistema.
- **Mitigação remanescente:** Congelamento documentado, revisão trimestral datada e reavaliação imediata caso surja vulnerabilidade de segurança ou incompatibilidade crítica.
- **DOS de origem:** `DOS-040`

### RRS-003 — Exposição pública do campo sexo mantida sob transparência integral

- **Cláusula Pétrea:** Não
- **Vigência:** Ativa (Alterada no Ciclo 02)
- **Enunciado:** A divulgação pública de defesas mantém o atributo de sexo de discentes, orientadores e membros de banca para preservação do contrato congelado com consumidores externos.
- **Motivo da aceitação:** Ratificação humana no Ciclo 02 para evitar quebra do contrato público vigente e dos painéis de exibição.
- **Mitigação remanescente:** Exibição obrigatória do aviso de divulgação pública e da base legal em todas as páginas públicas que exibam defesas, inclusive página inicial e painel com imagens.
- **DOS de origem:** `DOS-026`

## 4. Escopo Obrigatório para o Planejador Técnico

| DOS | Natureza | Título | RGN/INV/DTC/CTN vinculados | Evidência / arquivo central |
|---|---|---|---|---|
| `DOS-001` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-025, RGN-025 | `routes/web.php:46-47`, `app/Http/Controllers/EventController.php:aprovar` |
| `DOS-002` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-026, RGN-026 | `resources/views/home.blade.php:33`, `app/Http/Requests/StoreEventRequest.php` |
| `DOS-003` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-027, RGN-027 | `routes/web.php:50`, `app/Http/Controllers/AttachmentController.php:download` |
| `DOS-004` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-011, CTN-028, DTC-007, RGN-011, RGN-028 | `app/Http/Controllers/EventController.php:destroy`, `app/Services/PrivacyRetentionService.php:purgeRegistrations` |
| `DOS-005` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-029, DTC-011 | `database/migrations/2022_09_08_150110_create_events_table.php`, `app/Models/Defense.php` |
| `DOS-006` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-011, CTN-028, DTC-007, RGN-011, RGN-028 | `app/Services/PrivacyRetentionService.php:anonymizeStudentChain`, `database/migrations/2022_09_15_133511_create_advisor_student_table.php` |
| `DOS-007` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-018, CTN-030, RGN-018, RGN-029 | `app/Http/Controllers/EventController.php:store`, `app/Http/Controllers/RegistrationController.php:store` |
| `DOS-008` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-011, CTN-031, DTC-007, DTC-012, RGN-011 | `app/Services/DataSubjectRequestService.php:handle`, `app/Services/PrivacyRetentionService.php:deleteRegistration` |
| `DOS-009` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-003, CTN-004, CTN-032, DTC-003, DTC-013, RGN-003, RGN-004 | `docker-compose.yml:135`, `Dockerfile:19`, `package.json:12-16` |
| `DOS-010` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-022, RGN-022 | `README.md:11`, `Dockerfile:19`, `composer.json:8` |
| `DOS-011` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-008, DTC-005, RGN-008 | `app/Http/Controllers/ApiController.php:getAllEvents`, `app/Models/Event.php:75-140`, `docs/contracts/api-publica.md` |
| `DOS-012` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-003, CTN-025, DTC-014, RGN-003 | `routes/web.php`, `app/Providers/AuthServiceProvider.php` |
| `DOS-013` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-033, DTC-015 | `app/Services/PrivacyRetentionService.php`, `app/Services/DataSubjectRequestService.php` |
| `DOS-014` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-034, DTC-016 | `app/Http/Controllers/DefenseController.php:index`, `config/cache.php`, `config/session.php` |
| `DOS-015` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-003, CTN-035, DTC-017, RGN-003 | `app/Http/Controllers/EventController.php:aprovar`, `config/queue.php:41`, `docker/entrypoint.sh:212` |
| `DOS-016` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-036, DTC-018 | `bootstrap/app.php:36`, `config/logging.php:57-64`, `routes/console.php:23-50` |
| `DOS-017` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-010, DTC-006, RGN-010 | `app/Services/ReplicadoDefenseImporter.php:import`, `app/Http/Controllers/DefenseController.php:importFromReplicado` |
| `DOS-018` | DIRETRIZ_TECNICA_RECOMENDADA | Escopo aprovado | CTN-004, CTN-036, DTC-003, DTC-018, RGN-004, RGN-031 | `docker-compose.yml:131-234`, `docker/entrypoint.sh`, `scripts/restore-db.sh` |
| `DOS-019` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-016, CTN-018, RGN-016, RGN-018 | `resources/views/events/show.blade.php:21-26`, `resources/views/home.blade.php:32`, `resources/views/defenses/partials/form.blade.php:150` |
| `DOS-020` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-004, CTN-036, DTC-003, RGN-004, RGN-031, RRS-005 | `scripts/backup-db.sh`, `scripts/restore-db.sh`, `docs/deploy/README.md:661-735` |
| `DOS-021` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-011, CTN-031, DTC-007, RGN-011, RGN-030 | `app/Services/DataSubjectRequestService.php:storeEvidence`, `config/privacy.php:42-279` |
| `DOS-022` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-012, RGN-012 | `app/Http/Requests/StoreRegistrationRequest.php:44-49`, `resources/views/registration/create.blade.php:270-288` |
| `DOS-023` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-022, RGN-022, RRS-006 | `.gitignore:27`, `docs/NORMATIVA.md:7`, `README.md` |
| `DOS-024` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-030, RGN-029 | `app/Http/Controllers/RegistrationController.php:store`, `app/Http/Requests/StoreEventRequest.php:45-46` |
| `DOS-025` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-010, DTC-006, RGN-010 | `app/Services/ReplicadoDefenseImporter.php:17-70`, `app/Http/Controllers/ApiController.php:getAllDefenses` |
| `DOS-026` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-013, RGN-013, RRS-003 | `app/Http/Controllers/ApiController.php:getAllDefenses`, `resources/views/home.blade.php`, `resources/views/tv/defesas-imagens.blade.php` |
| `DOS-027` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-037, RGN-032 | `docker-compose.yml:15-122`, `.env.example` |
| `DOS-028` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-025, RGN-025 | `app/Http/Requests/StoreEventRequest.php:40`, `app/Http/Controllers/EventController.php:store` |
| `DOS-029` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-010, DTC-006, RGN-010 | `app/Services/ReplicadoDefenseImporter.php:63-67` |
| `DOS-030` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-012, RGN-012 | `app/Http/Requests/StoreRegistrationRequest.php:36-43`, `resources/views/registration/create.blade.php:178-265` |
| `DOS-031` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-011, CTN-031, DTC-007, RGN-011, RGN-030 | `app/Console/Commands/DataSubjectRequest.php`, `config/privacy.php:293-295` |
| `DOS-032` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-017, RGN-017 | `app/Http/Requests/StoreEventRequest.php`, `app/Http/Requests/UpdateDefenseRequest.php`, `app/Http/Requests/UpdateUserRequest.php` |
| `DOS-033` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-010, DTC-006, RGN-010 | `routes/web.php:56`, `app/Http/Controllers/DefenseController.php:importFromReplicado` |
| `DOS-034` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-018, CTN-038, RGN-018, RGN-034 | `app/Http/Controllers/DefenseController.php:destroy`, `app/Services/DataSubjectRequestService.php:53-90` |
| `DOS-035` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-003, CTN-021, RGN-003, RGN-021 | `tests/Unit/ExampleTest.php`, `tests/Feature/Ui/SubmitGuardTest.php`, `docs/acessibilidade/checklist-ctn-016.md` |
| `DOS-036` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-022, RGN-022 | `docs/auditoria/_proposta_ativa.md`, `scripts/verify-scope.sh` |
| `DOS-037` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-024, CTN-037, RGN-024, RGN-033 | `bootstrap/app.php:18-25`, `app/Http/Middleware/TrustProxies.php`, `routes/web.php:60` |
| `DOS-038` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-014, DTC-008, RGN-014 | `app/Models/User.php:48-108`, `app/Http/Controllers/UserController.php:update` |
| `DOS-039` | CORRECAO_TECNICA_UNANIME | Escopo aprovado | CTN-022, RGN-022 | `.styleci.yml:1-3`, `docs/governance/licenca-e-uso-interno.md`, `routes/web.php` |
| `DOS-040` | DELIBERACAO_POLITICA_NEGOCIO | Escopo aprovado | CTN-007, RGN-007, RRS-001 | `composer.json:73-107`, `docs/governance/tema-usp-congelado.md` |

## 5. Fora de Escopo e Vedações do Ciclo

- Nenhum item `ADIADA` ou `DESCARTADA` na Ata.
- Nenhuma norma revogada neste ciclo.
