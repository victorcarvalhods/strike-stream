FROM hyperf/hyperf:8.4-alpine-v3.22-swoole AS cassandra-ext

ARG CASSANDRA_EXT_VERSION=v1.5.1

RUN apk add --no-cache git cmake ninja-build ninja-is-really-ninja g++ pkgconf linux-headers \
        php84-dev cassandra-cpp-driver-dev libuv-dev gmp-dev openssl-dev zlib-dev \
    && git clone --depth 1 --branch "${CASSANDRA_EXT_VERSION}" https://github.com/he4rt/scylladb-php-driver.git /src/driver \
    && git clone --depth 1 --branch "v$(php -r 'echo swoole_version();')" https://github.com/swoole/swoole-src.git /src/swoole \
    && cd /src/driver \
    && cmake -G Ninja -B build -DCMAKE_BUILD_TYPE=Release \
        -DCUSTOM_PHP_CONFIG=/usr/bin/php-config84 \
        -DPHP_SCYLLADB_BACKEND=cassandra -DPHP_SCYLLADB_STATIC=OFF -DCPU_TYPE=x86-64-v2 \
        -DPHP_SCYLLADB_ENABLE_SWOOLE=ON -DPHP_SCYLLADB_SWOOLE_SRC=/src/swoole \
    && cmake --build build --parallel \
    && find build -name cassandra.so -exec cp {} /cassandra.so \;

FROM hyperf/hyperf:8.4-alpine-v3.22-swoole AS base

ARG TIMEZONE=America/Sao_Paulo
ENV TIMEZONE=${TIMEZONE} TZ=${TIMEZONE}

RUN apk add --no-cache cassandra-cpp-driver gmp libuv
COPY --from=cassandra-ext /cassandra.so /usr/lib/php84/modules/cassandra.so

RUN set -ex \
    && cd /etc/php* \
    && { \
        echo "upload_max_filesize=128M"; \
        echo "post_max_size=128M"; \
        echo "memory_limit=1G"; \
        echo "date.timezone=${TIMEZONE}"; \
    } > conf.d/99_overrides.ini \
    && echo "extension=cassandra" > conf.d/60_cassandra.ini \
    && ln -sf /usr/share/zoneinfo/${TIMEZONE} /etc/localtime \
    && echo "${TIMEZONE}" > /etc/timezone \
    && php --ri cassandra > /dev/null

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

ENV FLYWAY_CLEAN_DISABLED=true FLYWAY_VALIDATE_MIGRATION_NAMING=true FLYWAY_SQL_MIGRATION_SUFFIXES=.cql
COPY database/migrations /flyway/sql
CMD ["migrate"]

# Produção: imagem autocontida, sem dependências de desenvolvimento.
FROM base AS prod

ENV APP_ENV=prod SCAN_CACHEABLE=(true)

COPY . /opt/www
RUN composer install --no-dev -o && php bin/hyperf.php

CMD ["php", "bin/hyperf.php", "start"]
