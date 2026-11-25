# Artefatos legados de deploy

Este diretório guarda cópias dos artefatos anteriores à padronização de deploy
com Portainer. **Nada aqui faz parte do contrato de deploy e nada aqui deve ser
usado em dev, homologação ou produção.**

## O que foi arquivado

| Arquivo | Origem | Motivo |
|---|---|---|
| `docker-compose.local-db.yml.txt` | `docker-compose.yml` anterior | Continha o serviço `mysql` e a rede interna `eventos`, além de bind mounts do código-fonte. |
| `Dockerfile.bind-mount.txt` | `Dockerfile` anterior | Imagem só de runtime; o código era montado via bind mount. |
| `entrypoint.bind-mount.sh.txt` | `docker/entrypoint.sh` anterior | Fazia `composer install` e ajustes de bind mount em tempo de execução. |
| `worker-entrypoint.sh.txt` | `docker/worker-entrypoint.sh` anterior | Entrypoint separado do worker. |
| `scheduler-entrypoint.sh.txt` | `docker/scheduler-entrypoint.sh` anterior | Entrypoint separado do scheduler. |
| `nginx-default.conf.txt` | `docker/nginx/default.conf` anterior | Configuração estática anterior do nginx. |

Os arquivos usam a extensão `.txt` de propósito, para não serem confundidos com
arquivos Compose ativos.

## Banco local legado

O banco da stack antiga era o serviço `mysql`, com volume Docker
`eventos-mysql-data`. Ele **não** é o banco canônico de nenhum ambiente. O banco
canônico é externo, por domínio, gerenciado pela infraestrutura.

Se ainda houver dados apenas no volume antigo, o procedimento de migração é:

1. Subir temporariamente a stack legada **em um host isolado**, sem publicar
   portas e sem expor ao NPM.
2. Gerar um dump com `mysqldump` a partir do container antigo.
3. Importar o dump no banco central do ambiente, com usuário e permissões
   fornecidos pela infraestrutura.
4. Validar contagens, migrations e smoke test com a aplicação nova apontando para
   o banco central.
5. Somente depois de validado, desativar a stack legada.

Não apague o volume antigo nem o dump antes da validação e do backup central.
