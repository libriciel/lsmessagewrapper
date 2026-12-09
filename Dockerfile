ARG PHP_VERSION=8.6

FROM hubdocker.libriciel.fr/php:${PHP_VERSION}-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

# Depuis PHP 8.6, l'image officielle n'embarque plus mbstring : on la compile si elle manque.
RUN if ! php -m | grep -qi '^mbstring$'; then \
        apt-get update \
        && apt-get install -y --no-install-recommends libonig-dev \
        && docker-php-ext-install mbstring \
        && rm -rf /var/lib/apt/lists/*; \
    fi

# Xdebug ne sert qu'à la couverture de code. Aucune version publiée ne supporte encore PHP 8.6
# (Xdebug 3.5 s'arrête à 8.5) : on ne l'installe que sur les versions supportées.
RUN if php -r 'exit(PHP_VERSION_ID < 80600 ? 0 : 1);'; then \
        pecl install xdebug && docker-php-ext-enable xdebug; \
    fi
ENV XDEBUG_MODE=coverage

COPY --from=hubdocker.libriciel.fr/composer:2 /usr/bin/composer /usr/bin/composer

ARG UID=1000
ARG GID=1000
RUN groupadd --gid ${GID} app \
    && useradd --uid ${UID} --gid ${GID} --create-home app \
    && mkdir /app \
    && chown app:app /app

USER app
WORKDIR /app

COPY --chown=app:app . /app
RUN composer install --no-interaction --prefer-dist