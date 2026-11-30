"""Autenticação local e acesso às áreas protegidas por papel."""

from __future__ import annotations

from playwright.sync_api import Page, expect

from support.auth import login_admin, login_operator
from support.config import PUBLIC_EVENT_TITLE


def test_admin_can_reach_management_pages(page: Page) -> None:
    login_admin(page)

    page.goto("/users", wait_until="domcontentloaded")
    expect(page.locator("body")).to_contain_text("Usuários")

    page.goto("/defenses", wait_until="domcontentloaded")
    expect(page.locator("body")).to_contain_text("Defesas")

    page.goto("/events", wait_until="domcontentloaded")
    expect(page.locator("body")).to_contain_text("Eventos")
    expect(page.locator("body")).to_contain_text(PUBLIC_EVENT_TITLE)


def test_operator_without_admin_role_is_forbidden_on_defenses(page: Page) -> None:
    login_operator(page)

    response = page.goto("/defenses", wait_until="domcontentloaded")

    assert response is not None
    assert response.status == 403
