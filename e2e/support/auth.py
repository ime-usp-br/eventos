"""Autenticação determinística via /loginlocal da senhaunica-socialite."""

from __future__ import annotations

import re

from playwright.sync_api import Page, expect

from support.config import ADMIN_EMAIL, E2E_PASSWORD, MODERATOR_EMAIL, OPERATOR_EMAIL


def login_local(page: Page, email: str, password: str = E2E_PASSWORD) -> None:
    """Autentica por e-mail/senha no formulário local da própria biblioteca."""
    page.goto("/loginlocal", wait_until="domcontentloaded")
    page.fill("input[name='email']", email)
    page.fill("input[name='password']", password)
    page.click("button[type='submit']")
    page.wait_for_load_state("domcontentloaded")
    expect(page).not_to_have_url(re.compile(r".*/loginlocal/?$"))


def login_admin(page: Page) -> None:
    login_local(page, ADMIN_EMAIL)


def login_moderator(page: Page) -> None:
    login_local(page, MODERATOR_EMAIL)


def login_operator(page: Page) -> None:
    login_local(page, OPERATOR_EMAIL)
