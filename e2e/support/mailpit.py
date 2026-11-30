"""Utilitários para inspecionar e-mails capturados pelo Mailpit."""

from __future__ import annotations

import time

import requests

from support.config import MAILPIT_URL


def clear_mailbox() -> None:
    requests.delete(f"{MAILPIT_URL}/api/v1/messages", timeout=10).raise_for_status()


def messages() -> list[dict]:
    response = requests.get(f"{MAILPIT_URL}/api/v1/messages", timeout=10)
    response.raise_for_status()
    return response.json().get("messages", [])


def message(message_id: str) -> dict:
    response = requests.get(f"{MAILPIT_URL}/api/v1/message/{message_id}", timeout=10)
    response.raise_for_status()
    return response.json()


def wait_for_message(
    to: str | None = None,
    subject_contains: str | None = None,
    timeout: float = 20.0,
) -> dict:
    """Aguarda a mensagem mais recente que satisfaça os filtros informados."""
    deadline = time.monotonic() + timeout
    while True:
        for item in messages():
            if to and to.lower() not in ",".join(item.get("To", [])).lower():
                continue
            if subject_contains and subject_contains.lower() not in item.get("Subject", "").lower():
                continue
            return message(item["ID"])
        if time.monotonic() >= deadline:
            raise AssertionError("Nenhum e-mail encontrado no Mailpit.")
        time.sleep(0.25)
