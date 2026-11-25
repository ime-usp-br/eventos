#!/bin/sh
# =============================================================================
# wait-for-db.sh — espera o banco externo por domínio
# =============================================================================
# Usa PDO (PHP) para conectar. Funciona para MySQL/MariaDB e PostgreSQL.
# Não imprime senha nem connection string completa.
#
# Variáveis:
#   DB_CONNECTION (mysql|pgsql), DB_HOST, DB_PORT, DB_DATABASE/DB_NAME,
#   DB_USERNAME/DB_USER, DB_PASSWORD/DB_PASS ou DATABASE_URL.
#   DB_WAIT_TIMEOUT (default 60), DB_WAIT_INTERVAL (default 2),
#   DB_WAIT_TABLE (opcional, ex.: migrations).
# =============================================================================
set -eu

DB_CONNECTION="${DB_CONNECTION:-}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
DB_DATABASE="${DB_DATABASE:-${DB_NAME:-}}"
DB_USERNAME="${DB_USERNAME:-${DB_USER:-}}"
DB_PASSWORD="${DB_PASSWORD:-${DB_PASS:-}}"
DATABASE_URL="${DATABASE_URL:-}"
DB_WAIT_TIMEOUT="${DB_WAIT_TIMEOUT:-60}"
DB_WAIT_INTERVAL="${DB_WAIT_INTERVAL:-2}"
DB_WAIT_TABLE="${DB_WAIT_TABLE:-}"

fail() {
    printf '[wait-for-db] ERRO: %s\n' "$*" >&2
    exit 1
}

command -v php >/dev/null 2>&1 || fail "PHP não encontrado; não é possível validar a conexão."

# Quando DATABASE_URL existe, ela tem precedência (é o que o Laravel usa).
if [ -n "${DATABASE_URL}" ]; then
    parsed="$(php -r '
        $url = getenv("DATABASE_URL");
        $p = parse_url($url);
        if ($p === false || empty($p["host"])) {
            fwrite(STDERR, "DATABASE_URL inválida\n");
            exit(1);
        }
        $scheme = strtolower($p["scheme"] ?? "");
        $conn = in_array($scheme, ["postgres", "postgresql", "pgsql"], true) ? "pgsql" : "mysql";
        $path = ltrim($p["path"] ?? "", "/");
        $out = [
            "DB_CONNECTION" => $conn,
            "DB_HOST" => $p["host"],
            "DB_PORT" => isset($p["port"]) ? (string) $p["port"] : "",
            "DB_DATABASE" => $path,
            "DB_USERNAME" => isset($p["user"]) ? urldecode($p["user"]) : "",
            "DB_PASSWORD" => isset($p["pass"]) ? urldecode($p["pass"]) : "",
        ];
        foreach ($out as $k => $v) {
            printf("%s=%s\n", $k, escapeshellarg($v));
        }
    ')" || fail "não foi possível interpretar DATABASE_URL."
    eval "${parsed}"
fi

[ -n "${DB_HOST}" ] || fail "DB_HOST não definida."
[ -n "${DB_DATABASE}" ] || fail "DB_DATABASE/DB_NAME não definida."
[ -n "${DB_USERNAME}" ] || fail "DB_USERNAME/DB_USER não definida."
[ -n "${DB_PASSWORD}" ] || fail "DB_PASSWORD/DB_PASS não definida."

case "${DB_CONNECTION:-mysql}" in
    mysql|mariadb) DB_CONNECTION="mysql" ;;
    pgsql|postgres|postgresql) DB_CONNECTION="pgsql" ;;
    *) fail "DB_CONNECTION não suportada: ${DB_CONNECTION} (use mysql ou pgsql)." ;;
esac

if [ -z "${DB_PORT}" ]; then
    case "${DB_CONNECTION}" in
        mysql) DB_PORT="3306" ;;
        pgsql) DB_PORT="5432" ;;
    esac
fi

# O PHP embutido lê via getenv(); por isso as variáveis precisam ser exportadas.
export DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_WAIT_TABLE

case "${DB_WAIT_TIMEOUT}" in
    ''|*[!0-9]*) fail "DB_WAIT_TIMEOUT deve ser numérico." ;;
esac
case "${DB_WAIT_INTERVAL}" in
    ''|*[!0-9]*) fail "DB_WAIT_INTERVAL deve ser numérico." ;;
esac

printf '[wait-for-db] aguardando %s em %s:%s/%s (timeout %ss)\n' \
    "${DB_CONNECTION}" "${DB_HOST}" "${DB_PORT}" "${DB_DATABASE}" "${DB_WAIT_TIMEOUT}" >&2

start="$(date +%s)"
while :; do
    if php -r '
        $conn = getenv("DB_CONNECTION");
        $host = getenv("DB_HOST");
        $port = getenv("DB_PORT");
        $db = getenv("DB_DATABASE");
        $user = getenv("DB_USERNAME");
        $pass = getenv("DB_PASSWORD");
        $table = getenv("DB_WAIT_TABLE");

        try {
            if ($conn === "pgsql") {
                $dsn = "pgsql:host={$host};port={$port};dbname={$db};connect_timeout=5";
            } else {
                $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            }
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            if ($table !== "") {
                if (!preg_match("/^[A-Za-z_][A-Za-z0-9_]*$/", $table)) {
                    fwrite(STDERR, "DB_WAIT_TABLE inválida\n");
                    exit(2);
                }
                $pdo->query("SELECT 1 FROM {$table} LIMIT 1");
            }
        } catch (Throwable $e) {
            exit(1);
        }
    '; then
        printf '[wait-for-db] conexão OK\n' >&2
        exit 0
    fi

    now="$(date +%s)"
    if [ $((now - start)) -ge "${DB_WAIT_TIMEOUT}" ]; then
        fail "banco não respondeu em ${DB_WAIT_TIMEOUT}s (${DB_HOST}:${DB_PORT}/${DB_DATABASE}). Verifique DNS, firewall, credenciais e disponibilidade do banco central."
    fi

    sleep "${DB_WAIT_INTERVAL}"
done
