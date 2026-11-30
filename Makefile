DOCKER_COMPOSE = docker compose -f compose.dev.yaml
RUN = $(DOCKER_COMPOSE) run --rm php

.PHONY: build shell composer-install composer-update test ecs ecs-fix phpstan

build:
	$(DOCKER_COMPOSE) build --build-arg UID=$$(id -u) --build-arg GID=$$(id -g)

shell:
	$(RUN) bash

composer-install:
	$(RUN) composer install

composer-update:
	$(RUN) composer update

test:
	$(RUN) vendor/bin/phpunit

ecs:
	$(RUN) vendor/bin/ecs

ecs-fix:
	$(RUN) vendor/bin/ecs --fix

phpstan:
	$(RUN) vendor/bin/phpstan analyse
