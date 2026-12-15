FROM composer:2 AS composer

# The development image: PHP, Composer and Node, so a machine needs Docker and
# nothing else. Same PHP and Node as docker/production/Dockerfile.
FROM php:8.4-cli-bookworm

# The host user's ids, so files written in the container are the host's.
ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV DEBIAN_FRONTEND=noninteractive
ENV TZ=Europe/Zurich

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# Production's extensions, and pcntl, which lets `artisan dev` multiplex its
# processes. The MySQL client is for `artisan db`.
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        gnupg \
        unzip \
        default-mysql-client \
    && install-php-extensions pdo_mysql gd zip bcmath intl pcntl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Installed as root because npm's global prefix is not writable by `dev`.
RUN npm install --global pnpm@12.23.0

COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-automngr.ini

COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN groupadd --force -g "${WWWGROUP}" dev \
    && useradd --create-home --shell /bin/bash --gid dev --uid "${WWWUSER}" dev

# Cached, so the first `docker compose up` does not fetch @laravel/multiplex:
# `artisan dev` runs it through the project's package manager.
USER dev
RUN pnpm dlx @laravel/multiplex --version >/dev/null 2>&1 || true

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php", "artisan", "dev"]
