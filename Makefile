# =============================================================================
# Eventos IME — operações locais padronizadas
# =============================================================================
# O deploy real é feito pelo Portainer. Este Makefile é para uso local/CLI.
# .env é opcional: se existir, é carregado; se as variáveis já estiverem
# exportadas no shell, elas são usadas.
# =============================================================================

SHELL := /bin/sh

-include .env
export

COMPOSE ?= docker compose
COMPOSER_BIN ?= composer
COMPOSE_FILE ?= docker-compose.yml
TEST_COMPOSE_FILE ?= docker-compose.test.yml
COMPOSE_PROJECT_NAME ?= eventos-local
TEST_PROJECT_NAME ?= eventos-test
WEB_PORT ?= 80

.PHONY: help up down migrate seed test test-e2e logs ps health headers-check config prod-check verify-scope deps-baseline shell db-check backup-db restore-db backup-storage restore-storage

.DEFAULT_GOAL := help

help:
	@printf '%s\n' \
		'Uso: make <alvo>' \
		'' \
		'  up            sobe a stack da aplicação (build + up -d)' \
		'  down          derruba a stack da aplicação (preserva volumes)' \
		'  migrate       roda migrations no serviço app' \
		'  seed          roda seeders (somente dev/homologação)' \
		'  test          executa a suíte isolada em docker-compose.test.yml' \
		'  test-e2e      executa a suíte E2E Playwright em docker-compose.e2e.yml' \
		'  logs          acompanha logs (SERVICE=app opcional)' \
		'  ps            status dos serviços' \
		'  health        valida o healthcheck HTTP' \
		'  headers-check valida CSP/HSTS e demais cabeçalhos do proxy (ETP-033)' \
		'  config        valida docker compose config (deploy e test)' \
		'  prod-check    valida o contrato de deploy no repositório' \
		'  verify-scope  gate final do ciclo (escopo, exclusões e regressão global)' \
		'  deps-baseline registra a evidência de dependências do upgrade' \
		'  shell         shell no container app' \
		'  db-check      valida conexão com o banco externo' \
		'  backup-db     executa scripts/backup-db.sh no host' \
		'  restore-db    executa scripts/restore-db.sh (FILE=...)' \
		'  backup-storage executa scripts/backup-storage.sh no host' \
		'  restore-storage executa scripts/restore-storage.sh (FILE=... DEST=...)' \
		'' \
		'Exemplo: make restore-db FILE=backups/eventos-dev-eventos_dev-20260101-120000.sql.gz' \
		'Exemplo: make restore-storage FILE=backups/eventos-dev-storage-20260101-120000.tar.gz DEST=/tmp/eventos-restore'

up:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) up -d --build

down:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) down --remove-orphans

migrate:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec -T app php artisan migrate --force

seed:
	@env="$${DEPLOY_ENV:-$${APP_ENV:-}}"; \
	case "$$env" in \
		dev|homolog) ;; \
		*) printf 'seed bloqueado: ambiente atual "%s" (use dev ou homolog).\n' "$$env" >&2; exit 1 ;; \
	esac; \
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec -T app php artisan db:seed --force

test:
	@set +e; \
	$(COMPOSE) -p $(TEST_PROJECT_NAME) -f $(TEST_COMPOSE_FILE) up --build --abort-on-container-exit --exit-code-from app app; \
	rc=$$?; \
	$(COMPOSE) -p $(TEST_PROJECT_NAME) -f $(TEST_COMPOSE_FILE) down -v --remove-orphans >/dev/null 2>&1 || true; \
	exit $$rc

test-e2e:
	bash scripts/run_e2e.sh

logs:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) logs -f --tail=200 $(SERVICE)

ps:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) ps

health:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec -T \
		-e HEALTHCHECK_URL="http://web:$${WEB_PORT:-$(WEB_PORT)}/" \
		app sh scripts/healthcheck.sh

headers-check:
	@url="$${HEADERS_CHECK_URL:-$(HEADERS_CHECK_URL)}"; \
	if [ -n "$$url" ]; then \
		HEADERS_CHECK_URL="$$url" \
		HEADERS_CHECK_INSECURE="$${HEADERS_CHECK_INSECURE:-0}" \
		sh scripts/check-headers.sh; \
	else \
		$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec -T \
			-e HEADERS_CHECK_URL="http://web:$${WEB_PORT:-$(WEB_PORT)}/" \
			-e HEADERS_CHECK_INSECURE="$${HEADERS_CHECK_INSECURE:-0}" \
			-e HEADERS_CHECK_VIEWS_DIR="/var/www/resources/views" \
			app sh scripts/check-headers.sh; \
	fi

config:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) config -q
	$(COMPOSE) -p $(TEST_PROJECT_NAME) -f $(TEST_COMPOSE_FILE) config -q
	@printf 'config: OK\n'

prod-check:
	sh scripts/prod-check.sh

verify-scope:
	sh scripts/verify-scope.sh

deps-baseline:
	@printf '== composer why-not laravel/framework 13.* ==\n'; \
	$(COMPOSER_BIN) why-not laravel/framework 13.*; printf 'exit=%s\n' "$$?"; \
	printf '== composer prohibits php 8.5 ==\n'; \
	$(COMPOSER_BIN) prohibits php 8.5; printf 'exit=%s\n' "$$?"; \
	printf '== composer audit --locked ==\n'; \
	$(COMPOSER_BIN) audit --locked; printf 'exit=%s\n' "$$?"; \
	printf '== composer validate --strict ==\n'; \
	$(COMPOSER_BIN) validate --strict; printf 'exit=%s\n' "$$?"

shell:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec app sh

db-check:
	$(COMPOSE) -p $(COMPOSE_PROJECT_NAME) -f $(COMPOSE_FILE) exec -T app sh scripts/wait-for-db.sh

backup-db:
	sh scripts/backup-db.sh

restore-db:
	@[ -n "$(FILE)" ] || { printf 'uso: make restore-db FILE=backups/arquivo.sql.gz\n' >&2; exit 1; }
	@if [ "$(CONFIRM_PROD)" = "1" ]; then \
		sh scripts/restore-db.sh --confirm-prod "$(FILE)"; \
	else \
		sh scripts/restore-db.sh "$(FILE)"; \
	fi

backup-storage:
	sh scripts/backup-storage.sh

restore-storage:
	@[ -n "$(FILE)" ] || { printf 'uso: make restore-storage FILE=backups/arquivo.tar.gz DEST=/tmp/destino\n' >&2; exit 1; }
	@[ -n "$(DEST)" ] || { printf 'uso: make restore-storage FILE=backups/arquivo.tar.gz DEST=/tmp/destino\n' >&2; exit 1; }
	@if [ "$(FORCE)" = "1" ]; then \
		sh scripts/restore-storage.sh --force "$(FILE)" "$(DEST)"; \
	else \
		sh scripts/restore-storage.sh "$(FILE)" "$(DEST)"; \
	fi
