"""Acesso ao container da aplicação via `docker compose exec`.

O runner E2E recebe o socket do Docker do host e o repositório montado em
/workspace, então pode rodar migrations, seed e comandos artisan no serviço
`app` da mesma stack que o navegador está testando.
"""

from __future__ import annotations

import subprocess

from support.config import APP_SERVICE, COMPOSE_FILE, COMPOSE_PROJECT


def run_compose(*args: str, check: bool = True) -> str:
    """Executa `docker compose <args>` no projeto E2E e devolve o stdout."""
    command = [
        "docker",
        "compose",
        "-p",
        COMPOSE_PROJECT,
        "-f",
        COMPOSE_FILE,
        *args,
    ]
    result = subprocess.run(command, check=False, capture_output=True, text=True)
    if check and result.returncode != 0:
        raise AssertionError(
            "Comando falhou:\n"
            f"{' '.join(command)}\n"
            f"stdout:\n{result.stdout}\n"
            f"stderr:\n{result.stderr}"
        )
    return result.stdout


def run_artisan(*args: str, check: bool = True) -> str:
    """Executa `php artisan <args>` dentro do serviço da aplicação."""
    return run_compose("exec", "-T", APP_SERVICE, "php", "artisan", *args, check=check)
