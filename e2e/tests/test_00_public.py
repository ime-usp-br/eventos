"""Cenários públicos: páginas de divulgação e API somente leitura."""

from __future__ import annotations

from playwright.sync_api import Page, expect

from support.config import PUBLIC_EVENT_SLUG, PUBLIC_EVENT_TITLE


def test_home_lists_the_seeded_public_event(page: Page) -> None:
    response = page.goto("/", wait_until="domcontentloaded")

    assert response is not None
    assert response.status == 200
    expect(page.locator("body")).to_contain_text(PUBLIC_EVENT_TITLE)


def test_public_propagation_pages_are_available(page: Page) -> None:
    for route in ("/proximos-eventos", "/proximas-defesas", "/tv/defesas"):
        response = page.goto(route, wait_until="domcontentloaded")
        assert response is not None, route
        assert response.status == 200, route


def test_public_api_exposes_the_seeded_event(page: Page) -> None:
    response = page.request.get("/api/eventos")

    assert response.ok
    events = response.json()
    assert isinstance(events, list)

    titles = {event.get("titulo") for event in events}
    assert PUBLIC_EVENT_TITLE in titles


def test_public_registration_page_opens_for_the_seeded_event(page: Page) -> None:
    response = page.goto(f"/inscricao/{PUBLIC_EVENT_SLUG}", wait_until="domcontentloaded")

    assert response is not None
    assert response.status == 200
    expect(page.locator("input[name='fullName']")).to_be_visible()
