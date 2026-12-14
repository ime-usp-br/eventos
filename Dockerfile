# syntax=docker/dockerfile:1
# =============================================================================
# Eventos IME — imagem única da aplicação (php-fpm)
# =============================================================================
# A mesma imagem é usada por app, worker e scheduler. O código-fonte é embutido
# na imagem; não há bind mount de código no deploy.
#
# Estágios:
#   vendor -> instala dependências de produção (sem dev) a partir do lock.
#   final  -> runtime php-fpm, dependências de produção, cliente de banco para
#             os scripts de backup/restore e usuário não-root.
#
# Build:
#   docker build -t eventos-app:latest .
# =============================================================================

ARG INSTALL_DEV=false
# Rótulos de entrega imutáveis: o commit é injetado no build e gravado na imagem.
ARG GIT_COMMIT=unknown
ARG APP_VERSION=dev

FROM php:8.5-fpm-bookworm@sha256:b339335d5afbf13a15433bfb93fc3030942c7f922b512fe4dd2341854c825daa AS vendor

ARG INSTALL_DEV

WORKDIR /app

# O estágio vendor resolve o lock no mesmo runtime PHP 8.5 da imagem final.
# Ele instala pdo_dblib/FreeTDS, exigido por uspdev/replicado, e zip, usado
# pelos downloads dist do Composer, para que o `composer install` valide a
# plataforma de verdade. A matriz completa é verificada na imagem final.
COPY --from=mlocati/php-extension-installer:2@sha256:584fcc217b94a10187367552f6571cd8680ee4bf22bd752f1087a7d55e35e7de /usr/bin/install-php-extensions /usr/local/bin/install-php-extensions
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions \
        pdo_dblib \
        zip

COPY --from=composer:2@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

# O lock já fixa as versões. A verificação de plataforma permanece ligada no
# estágio vendor: se o runtime não atender às extensões exigidas, o build falha.
RUN if [ "${INSTALL_DEV}" = "true" ]; then \
        composer install \
            --no-interaction \
            --no-progress \
            --prefer-dist \
            --optimize-autoloader \
            --no-scripts; \
    else \
        composer install \
            --no-dev \
            --no-interaction \
            --no-progress \
            --prefer-dist \
            --optimize-autoloader \
            --no-scripts; \
    fi

FROM php:8.5-fpm-bookworm@sha256:b339335d5afbf13a15433bfb93fc3030942c7f922b512fe4dd2341854c825daa

ARG INSTALL_DEV
ARG GIT_COMMIT=unknown
ARG APP_VERSION=dev

# Rastreabilidade da entrega: a imagem carrega o resumo do commit e a versão.
LABEL org.opencontainers.image.title="eventos-app" \
      org.opencontainers.image.revision="${GIT_COMMIT}" \
      org.opencontainers.image.version="${APP_VERSION}"

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    TZ=America/Sao_Paulo

# curl: healthcheck/scripts. Clientes de banco: backup/restore no container.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        default-mysql-client \
        postgresql-client \
    && rm -rf /var/lib/apt/lists/*

# Extensões exigidas pelo projeto:
#   pdo_mysql (banco do projeto), pdo_pgsql (suporte aos scripts),
#   pdo_dblib (Replicado USP via FreeTDS), mbstring, gd, zip, intl, bcmath,
#   exif e pcntl (worker).
COPY --from=mlocati/php-extension-installer:2@sha256:584fcc217b94a10187367552f6571cd8680ee4bf22bd752f1087a7d55e35e7de /usr/bin/install-php-extensions /usr/local/bin/install-php-extensions
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions \
        pdo_mysql \
        pdo_pgsql \
        pdo_dblib \
        mbstring \
        exif \
        pcntl \
        bcmath \
        zip \
        intl \
        gd

# Validação fail-closed da matriz de extensões (ETP-012/ETP-013). O build falha
# se alguma extensão exigida pelo runtime PHP 8.5 não estiver carregada,
# evitando imagem aparentemente válida com pdo_dblib/FreeTDS ausente.
RUN php -r ' \
        $required = ["pdo_mysql", "pdo_pgsql", "pdo_dblib", "mbstring", "exif", "pcntl", "bcmath", "zip", "intl", "gd"]; \
        $missing = array_values(array_filter($required, fn ($ext) => !extension_loaded($ext))); \
        if ($missing) { \
            fwrite(STDERR, "Extensões ausentes: " . implode(", ", $missing) . PHP_EOL); \
            exit(1); \
        } \
        fwrite(STDOUT, "Matriz de extensões OK: " . implode(", ", $required) . PHP_EOL); \
    '

COPY --from=composer:2@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f /usr/bin/composer /usr/bin/composer

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime \
    && echo $TZ > /etc/timezone

WORKDIR /var/www

# Dependências de produção vêm do estágio vendor. O código é copiado com dono
# www-data para que o runtime não-root possa escrever em storage/cache.
COPY --chown=www-data:www-data --from=vendor /app/vendor /var/www/vendor
COPY --chown=www-data:www-data . /var/www

COPY docker/php/local.ini /usr/local/etc/php/conf.d/zz-local.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/php/zz-logging.conf /usr/local/etc/php-fpm.d/zz-logging.conf
COPY docker/freetds.conf /etc/freetds/freetds.conf
COPY docker/entrypoint.sh /usr/local/bin/eventos-entrypoint

# A chave abaixo é apenas um valor de build para os scripts do Composer
# (artisan package:discover / vendor:publish). Não é usada em runtime; APP_KEY
# real vem do Portainer.
RUN chmod +x /usr/local/bin/eventos-entrypoint \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/testing \
        storage/logs \
        storage/app/public/tv/imagens \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public /var/www \
    && chmod -R u+rwX,g+rwX storage bootstrap/cache

# composer check-platform-reqs (ETP-013) valida a plataforma no runtime real,
# com todas as extensões instaladas, antes de o Composer sair da imagem final.
RUN if [ "${INSTALL_DEV}" = "true" ]; then AUTOLOAD_FLAG=""; else AUTOLOAD_FLAG="--no-dev"; fi; \
    APP_KEY="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=" \
        composer dump-autoload ${AUTOLOAD_FLAG} --optimize --no-interaction \
    && composer check-platform-reqs \
    && rm -f /usr/bin/composer \
    && chown -R www-data:www-data vendor bootstrap/cache storage

USER www-data

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/eventos-entrypoint"]
CMD ["php-fpm"]
