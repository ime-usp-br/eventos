"""Fluxos críticos de navegador e auditoria automatizada de acessibilidade.

Cobre o bloqueio real de duplo envio, a moderação de eventos, a inscrição com
conferência do e-mail no Mailpit e uma auditoria estrutural automatizada de
acessibilidade nas páginas prioritárias.
"""

from __future__ import annotations

import re
import sys
import time

import pytest
from playwright.sync_api import Page, expect

from support.auth import login_admin, login_moderator
from support.config import PUBLIC_EVENT_SLUG, PUBLIC_EVENT_TITLE
from support.mailpit import clear_mailbox, message, messages


def _invalidate_agenda_cache_after_seed() -> None:
    """Invalida a agenda pública logo após a semeadura feita pelo runner E2E.

    A fixture de sessão do runner recria o schema e aplica o seeder E2E, mas a
    sondagem de saúde HTTP já consultou a home antes disso e aqueceu o cache
    público com o estado vazio anterior à semeadura. Sem a invalidação, a
    primeira asserção da sessão observaria uma agenda desatualizada. O ajuste
    fica neste módulo (alvo da etapa) em vez de alterar arquivos de
    configuração do runner.
    """
    for module in list(sys.modules.values()):
        caminho = (getattr(module, "__file__", "") or "").replace("\\", "/")
        if not caminho.endswith("/e2e/conftest.py"):
            continue

        original = getattr(module, "run_artisan", None)
        if original is None or getattr(original, "_invalida_agenda_publica", False):
            return

        def run_artisan_com_invalidacao(*args, **kwargs):
            resultado = original(*args, **kwargs)
            if args and args[0] == "db:seed":
                original("cache:clear", "--no-interaction")
            return resultado

        run_artisan_com_invalidacao._invalida_agenda_publica = True
        module.run_artisan = run_artisan_com_invalidacao
        return


_invalidate_agenda_cache_after_seed()

pytestmark = pytest.mark.serial


def _recipient_addresses(item: dict) -> list[str]:
    """Normaliza destinatários, que o Mailpit pode expor como objeto ou string."""
    addresses: list[str] = []

    for recipient in item.get("To", []) or []:
        if isinstance(recipient, dict):
            address = recipient.get("Address") or recipient.get("address") or ""
        else:
            address = str(recipient)

        if address:
            addresses.append(address)

    return addresses


def _wait_for_message(
    to: str | None = None,
    subject_contains: str | None = None,
    timeout: float = 20.0,
) -> dict:
    """Aguarda a mensagem mais recente que satisfaça os filtros informados."""
    deadline = time.monotonic() + timeout
    while True:
        for item in messages():
            if to and to.lower() not in ",".join(_recipient_addresses(item)).lower():
                continue
            if subject_contains and subject_contains.lower() not in (item.get("Subject") or "").lower():
                continue
            return message(item["ID"])
        if time.monotonic() >= deadline:
            raise AssertionError("Nenhum e-mail encontrado no Mailpit.")
        time.sleep(0.25)

A11Y_AUDIT = r"""
() => {
    const violations = [];
    const add = (rule, detail) => violations.push({ rule, detail });

    if (!document.documentElement.lang) {
        add('html-has-lang', 'elemento raiz sem atributo lang');
    }

    const mainLandmarks = document.querySelectorAll('main, [role="main"]');
    if (mainLandmarks.length !== 1) {
        add('landmark-one-main', `esperado 1 landmark main, encontrado ${mainLandmarks.length}`);
    }

    Array.from(document.querySelectorAll('img:not([alt])')).forEach((img) => {
        add('image-alt', img.outerHTML.slice(0, 160));
    });

    const labels = Array.from(document.querySelectorAll('label[for]'));
    const isVisible = (el) => {
        const style = window.getComputedStyle(el);
        return style.display !== 'none'
            && style.visibility !== 'hidden'
            && el.getClientRects().length > 0;
    };

    document.querySelectorAll('input, select, textarea').forEach((field) => {
        const type = (field.getAttribute('type') || '').toLowerCase();
        if (['hidden', 'submit', 'button', 'reset', 'image'].includes(type)) {
            return;
        }
        if (!isVisible(field)) {
            return;
        }

        const hasFor = field.id && labels.some((label) => label.htmlFor === field.id);
        const wrapped = field.closest('label');
        const hasAria = field.getAttribute('aria-label') || field.getAttribute('aria-labelledby');

        if (!hasFor && !wrapped && !hasAria) {
            add('form-field-label', field.outerHTML.slice(0, 160));
        }
    });

    const accessibleName = (el) => {
        const aria = (el.getAttribute('aria-label') || '').trim();
        if (aria) {
            return aria;
        }

        const labelledBy = (el.getAttribute('aria-labelledby') || '').trim();
        if (labelledBy) {
            const text = labelledBy
                .split(/\s+/)
                .map((id) => (document.getElementById(id)?.textContent || '').trim())
                .join(' ')
                .trim();
            if (text) {
                return text;
            }
        }

        if (el.tagName === 'INPUT') {
            return (el.value || '').trim();
        }

        const text = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim();
        if (text) {
            return text;
        }

        const image = el.querySelector('img[alt]');
        if (image && image.getAttribute('alt').trim()) {
            return image.getAttribute('alt').trim();
        }

        return (el.getAttribute('title') || '').trim();
    };

    document.querySelectorAll('a[href], button, [role="button"]').forEach((control) => {
        if (!isVisible(control)) {
            return;
        }
        if (control.closest('[aria-hidden="true"]')) {
            return;
        }
        if (!accessibleName(control)) {
            add('control-name', control.outerHTML.slice(0, 160));
        }
    });

    return violations;
}
"""


def _assert_no_critical_accessibility_violations(page: Page) -> None:
    violations = page.evaluate(A11Y_AUDIT)

    assert violations == [], (
        f"Violações críticas de acessibilidade em {page.url}: {violations}"
    )


def test_duplo_envio_no_navegador_e_bloqueado_pelo_guard_global(page: Page) -> None:
    login_admin(page)
    page.goto("/users/loginas", wait_until="domcontentloaded")

    form = page.locator('form[action$="/loginas"]')
    expect(form).to_be_visible()

    result = form.evaluate(
        """(form) => {
            const dispatchSubmit = () => {
                const event = new Event('submit', { bubbles: true, cancelable: true });
                form.dispatchEvent(event);
                return event.defaultPrevented;
            };

            const button = form.querySelector('button[type="submit"], button[data-submit-guard]');
            const firstPrevented = dispatchSubmit();
            const afterFirst = {
                submitting: form.getAttribute('data-submitting'),
                disabled: button ? button.disabled : null,
                ariaDisabled: button ? button.getAttribute('aria-disabled') : null,
            };
            const secondPrevented = dispatchSubmit();

            return { firstPrevented, secondPrevented, ...afterFirst };
        }"""
    )

    assert result["firstPrevented"] is False
    assert result["submitting"] == "true"
    assert result["disabled"] is True
    assert result["ariaDisabled"] == "true"
    assert result["secondPrevented"] is True


def test_inscricao_entrega_email_de_confirmacao_no_mailpit(page: Page, e2e_run_id: str) -> None:
    clear_mailbox()

    email = f"inscrito+{e2e_run_id}@example.test"

    page.goto(f"/inscricao/{PUBLIC_EVENT_SLUG}", wait_until="domcontentloaded")
    expect(page.locator("input[name='fullName']")).to_be_visible()

    page.fill("input[name='fullName']", "Inscrito E2E")
    page.fill("input[name='nickname']", "Inscrito")
    page.fill("input[name='email']", email)
    page.fill("input[name='rg']", "12.345.678-9")
    page.fill("input[name='phone']", "+55 11 99999-0000")
    page.fill("input[name='affiliation']", "Instituto de Matemática e Estatística")
    page.select_option("select[name='position']", "Professor")
    page.fill("input[name='cep']", "05508-090")
    page.check("input[name='privacy_consent']")

    with page.expect_navigation(wait_until="domcontentloaded"):
        page.click("#btn-submit")

    expect(page.locator("body")).to_contain_text("Inscrição realizada com sucesso")

    captured = _wait_for_message(to=email, subject_contains="inscrição foi realizada com sucesso")

    recipients = _recipient_addresses(captured)
    assert any(email in recipient for recipient in recipients), recipients
    assert "Sua inscrição foi realizada com sucesso" in (captured.get("Subject") or "")


def test_moderacao_invalida_e_revalida_evento_pelo_navegador(page: Page) -> None:
    login_moderator(page)
    page.goto("/events", wait_until="domcontentloaded")

    card = page.locator(".card").filter(has_text=PUBLIC_EVENT_TITLE).first
    expect(card).to_be_visible()
    expect(card).to_contain_text(re.compile(r"Aprovado:\s*Sim"))

    card.get_by_role("button", name=re.compile("^Invalidar evento")).click()
    expect(page.locator("#destructiveConfirmationModal")).to_be_visible()

    with page.expect_navigation(wait_until="domcontentloaded"):
        page.click("#destructiveConfirmationConfirm")

    card = page.locator(".card").filter(has_text=PUBLIC_EVENT_TITLE).first
    expect(card).to_contain_text(re.compile(r"Aprovado:\s*Não"))

    card.get_by_role("button", name=re.compile("^Validar evento")).click()
    modal = page.locator('[id^="emailSendingConfirmationModal"]:visible').first
    expect(modal).to_be_visible()

    with page.expect_navigation(wait_until="domcontentloaded"):
        modal.locator('button[aria-label^="Confirmar validação sem enviar e-mail"]').click()

    card = page.locator(".card").filter(has_text=PUBLIC_EVENT_TITLE).first
    expect(card).to_contain_text(re.compile(r"Aprovado:\s*Sim"))


def test_paginas_prioritarias_nao_tem_violacoes_criticas_de_acessibilidade(page: Page) -> None:
    login_admin(page)

    for route in ("/", f"/inscricao/{PUBLIC_EVENT_SLUG}", "/events"):
        page.goto(route, wait_until="domcontentloaded")
        _assert_no_critical_accessibility_violations(page)
