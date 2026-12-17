# The production image, built by infra's bin/site from the committed tree
# (git archive, so nothing untracked, no vendor/, no node_modules/):
#
#   ../infra/bin/site deploy automngr
#
# Laravel on FrankenPHP: PHP inside Caddy, one process, plain HTTP on 80
# behind the sites' front door, which terminates TLS. It runs as www-data
# (82) with no capabilities: Docker lets a container's processes bind any
# port (net.ipv4.ip_unprivileged_port_start is 0 in its network namespace).
# The application belongs to root and is only read; what it writes goes to
# storage/ (the volumes: files, logs, the documents), bootstrap/cache/ and
# /tmp.

FROM dunglas/frankenphp:1-php8.4-alpine AS base

# What composer.json's packages need beyond the image's own: gd for the
# PDFs' images and the logo, zip for the Excel and Word files, intl with all
# of ICU's locales (de_CH), bcmath, MySQL and OPcache. tzdata for TZ.
RUN install-php-extensions pdo_mysql gd zip bcmath intl opcache \
    && apk add --no-cache icu-data-full tzdata

# PHP's dependencies, without the development ones.
FROM base AS vendor

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# The stylesheet and scripts.
FROM node:22-alpine AS assets

RUN npm install --global pnpm@12.23.0

WORKDIR /app
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN pnpm install --frozen-lockfile
COPY . .
RUN pnpm run build

FROM base

ENV APP_ENV=production \
    TZ=Europe/Zurich \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/app/php.ini "$PHP_INI_DIR/conf.d/zz-automngr.ini"
COPY docker/production/php.ini "$PHP_INI_DIR/conf.d/zz-production.ini"
COPY docker/production/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --from=vendor --chown=root:root /app /var/www/html
COPY --from=assets --chown=root:root /app/public/build /var/www/html/public/build

# www-data writes storage/ and bootstrap/cache/ alone; public/storage leads
# to the files the application shows (the logo). Without the capability the
# image gives the binary, it starts with every capability dropped.
RUN rm -rf .env .env.example tests node_modules .github docker database/docker \
        compose.yaml phpunit.xml .mcp.json \
    && rm -rf bootstrap/cache/* storage public/storage public/documents \
    && mkdir -p storage bootstrap/cache \
    && chown www-data:www-data storage bootstrap/cache \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown root:root /var/www/html \
    && chmod 0755 /var/www/html /usr/local/bin/entrypoint.sh \
    && setcap -r /usr/local/bin/frankenphp

USER www-data
EXPOSE 80

# compose.yaml (infra) checks it: the sign-in page, from the database.
HEALTHCHECK NONE

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
