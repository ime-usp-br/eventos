"""Configuração compartilhada da suíte E2E."""

from __future__ import annotations

import os

BASE_URL = os.getenv("E2E_BASE_URL", "http://web").rstrip("/")
MAILPIT_URL = os.getenv("E2E_MAILPIT_URL", "http://mailpit:8025").rstrip("/")
ARTIFACTS_DIR = os.getenv("E2E_ARTIFACTS", "/workspace/e2e/artifacts")

COMPOSE_PROJECT = os.getenv("COMPOSE_PROJECT_NAME", "eventos-e2e")
COMPOSE_FILE = os.getenv("E2E_COMPOSE_FILE", "docker-compose.e2e.yml")
APP_SERVICE = os.getenv("E2E_APP_SERVICE", "app")

# Credenciais criadas por database/seeders/E2eSeeder.php. Mantenha em sincronia.
E2E_PASSWORD = "e2e-secret-123"
ADMIN_EMAIL = os.getenv("E2E_ADMIN_EMAIL", "e2e.admin@example.test")
MODERATOR_EMAIL = os.getenv("E2E_MODERATOR_EMAIL", "e2e.moderador@example.test")
OPERATOR_EMAIL = os.getenv("E2E_OPERATOR_EMAIL", "e2e.operador@example.test")

# Dados determinísticos criados pelo E2eSeeder.
PUBLIC_EVENT_TITLE = "Evento E2E Público"
PUBLIC_EVENT_SLUG = "evento-e2e-publico"
