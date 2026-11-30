"""Fixtures E2E (Playwright) da stack docker-compose.e2e.yml.

A aplicação sob teste é http://web (serviço `web` do Compose). O banco é
recriado e semeado no início da sessão via `php artisan` executado no serviço
`app`, de modo que cada execução parte de um estado determinístico.
"""

from __future__ import annotations

import re
import time
import urllib.request
import uuid
from pathlib import Path

import pytest
from playwright.sync_api import sync_playwright

from support.artisan import run_artisan
from support.config import ARTIFACTS_DIR, BASE_URL

SEED_CLASS = r"Database\Seeders\E2eSeeder"


def _wait_for_app(timeout: float = 120.0) -> None:
    """Espera a aplicação responder HTTP 200 na raiz."""
    deadline = time.monotonic() + timeout
    last_error: Exception | None = None
    while time.monotonic() < deadline:
        try:
            with urllib.request.urlopen(f"{BASE_URL}/", timeout=3) as response:
                if response.status == 200:
                    return
        except Exception as exc:  # noqa: BLE001 - apenas para retry
            last_error = exc
        time.sleep(1)
    raise AssertionError(f"Aplicação não respondeu em {BASE_URL}: {last_error}")


@pytest.fixture(scope="session", autouse=True)
def app_ready() -> None:
    _wait_for_app()


@pytest.fixture(scope="session", autouse=True)
def seeded_database(app_ready: None) -> None:
    """Recria o schema e aplica o E2eSeeder uma vez por sessão."""
    run_artisan("migrate:fresh", "--force", "--no-interaction")
    run_artisan("db:seed", f"--class={SEED_CLASS}", "--force", "--no-interaction")


@pytest.fixture(scope="session")
def e2e_run_id() -> str:
    return uuid.uuid4().hex[:8]


@pytest.fixture(scope="session")
def playwright_instance():
    with sync_playwright() as instance:
        yield instance


@pytest.fixture(scope="session")
def browser(playwright_instance):
    browser = playwright_instance.chromium.launch(
        headless=True,
        args=["--no-sandbox"],
    )
    yield browser
    browser.close()


@pytest.fixture
def page(browser):
    context = browser.new_context(
        base_url=BASE_URL,
        accept_downloads=True,
        ignore_https_errors=True,
    )
    page = context.new_page()
    page.set_default_timeout(15_000)
    yield page
    context.close()


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    """Salva screenshot e texto da página quando um cenário falha."""
    outcome = yield
    report = outcome.get_result()
    if report.when != "call" or not report.failed:
        return

    page = item.funcargs.get("page")
    if page is None:
        return

    defects = Path(ARTIFACTS_DIR) / "defects"
    defects.mkdir(parents=True, exist_ok=True)
    name = re.sub(r"[^A-Za-z0-9_.-]+", "_", item.nodeid)
    try:
        page.screenshot(path=str(defects / f"{name}.png"), full_page=True)
        (defects / f"{name}.txt").write_text(
            f"URL: {page.url}\n\n{page.locator('body').inner_text()}",
            encoding="utf-8",
        )
    except Exception as exc:  # noqa: BLE001 - diagnóstico não deve mascarar a falha
        (defects / f"{name}.error.txt").write_text(str(exc), encoding="utf-8")
