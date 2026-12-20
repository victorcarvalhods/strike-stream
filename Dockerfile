FROM hyperf/hyperf:8.4-alpine-v3.22-swoole AS base

ARG TIMEZONE=America/Sao_Paulo
ENV TIMEZONE=${TIMEZONE} TZ=${TIMEZONE}

RUN set -ex \
    && cd /etc/php* \
    && { \
        echo "upload_max_filesize=128M"; \
        echo "post_max_size=128M"; \
        echo "memory_limit=1G"; \
        echo "date.timezone=${TIMEZONE}"; \
    } > conf.d/99_overrides.ini \
    && ln -sf /usr/share/zoneinfo/${TIMEZONE} /etc/localtime \
    && echo "${TIMEZONE}" > /etc/timezone

WORKDIR /opt/www
EXPOSE 9501

# Desenvolvimento: o código é montado por volume (ver docker-compose.yml).
FROM base AS dev

ARG UID=1000
ARG GID=1000

# Usuário com o mesmo UID/GID do host, para os arquivos gerados não ficarem como root.
RUN addgroup -g ${GID} application \
    && adduser -D -u ${UID} -G application application

ENV APP_ENV=dev SCAN_CACHEABLE=(false) COMPOSER_HOME=/tmp/composer

RUN chmod +x /usr/local/bin/composer \
    && apk add --no-cache php84-pecl-pcov \
    && echo "pcov.enabled=0" >> /etc/php84/conf.d/99_overrides.ini

USER application

CMD ["sh", "-c", "[ -f vendor/autoload.php ] || composer install; exec php bin/hyperf.php server:watch"]

# Migrations: só o Flyway e os arquivos de database/migrations, executados antes do deploy.
FROM flyway/flyway:13.15.0-alpine AS migrations

ENV FLYWAY_CLEAN_DISABLED=true FLYWAY_VALIDATE_MIGRATION_NAMING=true
COPY database/migrations /flyway/sql
CMD ["migrate"]

# Produção: imagem autocontida, sem dependências de desenvolvimento.
FROM base AS prod

ENV APP_ENV=prod SCAN_CACHEABLE=(true)

COPY . /opt/www
RUN composer install --no-dev -o && php bin/hyperf.php

CMD ["php", "bin/hyperf.php", "start"]
