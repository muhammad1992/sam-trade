-include .env
export

ifeq ($(SKIP_DOCKER), true)
    DC :=
    FPM :=
    NODE := yarn
    ARTISAN := php artisan
    MYSQL :=
else
    DC := docker compose exec
    DC_SYNC := CURRENT_USER=${CURRENT_ID}:${CURRENT_GROUP} docker compose --file docker compose-sync.yml
    FPM := $(DC) app
    FPM_SU := $(DC) --user=root app
    NODE := $(DC) node
    NODE_SU := $(DC) --user=root node
    YARN := $(DC) node yarn
    YARN_SU := $(DC) --user=root node yarn
#    NODE := $(DC) node yarn
    ARTISAN := $(FPM) php artisan
    MYSQL := $(DC) -T mysql
    CURRENT_UID := $(shell id -u)
endif

.PHONY: start stop restart build \
	ssh env \
	composer-install composer-install-dev dump-autoload \
	truncate migrate seed seed-force reset-db cache cache-clear\
	keygen \
	yarn-install yarn-build yarn-dev yarn-watch \
	good good-dev install install-dev deploy passport restart-app \
	node-build node-install node-dev \
	permissions shield-generate admin-permissions study-department-permissions \
	open-pgadmin \
#	node-test phpunit frontend-build \
#	telescope

OS := $(shell uname)

build:
	@docker compose build --no-cache --build-arg USER_ID=$(CURRENT_UID)

build-lite:
	@docker compose build --build-arg USER_ID=$(CURRENT_UID)

start:
	@docker compose up -d

stop:
	@docker compose stop

restart: stop start

env:
	cp ./.env.example ./.env

setup: build start install

good: composer-install node-install migrate seed-force cache

good-dev: composer-install-dev node-install migrate seed-force clear

install: composer-install keygen-force node-install migrate-fresh seed-force cache node-build

install-dev: composer-install-dev keygen-force node-install migrate-fresh seed-force clear node-build

update: good restart-app node-build

update-dev: good-dev restart-app node-build

ssh:
	@$(FPM) bash

ssh-su:
	@$(FPM_SU) bash

node:
	@$(NODE) sh

node-su:
	@$(NODE_SU) sh

composer-install:
	@$(FPM) composer install --prefer-dist --no-dev --no-interaction

composer-install-dev:
	@$(FPM) composer install --no-interaction

composer-update:
	@$(FPM) composer update --no-interaction

dump-autoload:
	@$(FPM) composer dump-autoload

storage-chmod:
	@$(FPM) chmod -R 777 storage

keygen:
	@$(ARTISAN) key:generate

keygen-force:
	@$(ARTISAN) key:generate --force

passport:
	@$(ARTISAN) passport:install --force

cache-clear:
	@$(ARTISAN) cache:clear

clear:
	@$(ARTISAN) optimize:clear
	@$(ARTISAN) view:clear
	@$(ARTISAN) event:cache

cache:
	@$(ARTISAN) optimize
	@$(ARTISAN) view:cache
	@$(ARTISAN) event:cache

truncate:
	@$(ARTISAN) db:wipe --drop-views

migrate:
	@$(ARTISAN) migrate --force

migrate-test:
	@$(ARTISAN) migrate --env=testing --force

rollback:
	@$(ARTISAN) migrate:rollback

create-test-db:
	@$(ARTISAN) test:clean-test-database --env=testing

test-db: clear create-test-db

migrate-fresh:
	@$(ARTISAN) migrate:fresh --force

migrate-fresh-test:
	@$(ARTISAN) migrate:fresh --env=testing --force

seed:
	@$(ARTISAN) db:seed

seed-force:
	@$(ARTISAN) db:seed --force

seed-test:
	@$(ARTISAN) db:seed --env=testing

tinker:
	@$(ARTISAN) tinker

reset-db: truncate migrate seed

reset-db-test: migrate-fresh-test seed-test

node-install:
	@$(NODE) npm install

node-dev:
	@$(NODE) npm run build

node-build:
	@$(NODE) npm run build

yarn-install:
	@$(YARN) install

yarn-dev:
	@$(YARN) dev

yarn-build:
	@$(YARN) build

yarn-watch:
	@$(YARN) watch

download-dump:
	$(MYSQL) mysqldump -u root -p$(DB_PASSWORD) $(DB_DATABASE) > storage/database2.sql

import-dump:
	cat storage/database.sql | $(MYSQL) mysql -u root -p$(DB_PASSWORD) $(DB_DATABASE)

shield-generate:
	@$(ARTISAN) shield:generate

shield-generate-all:
	@$(ARTISAN) shield:generate --all -n

certifier-permissions:
	@$(ARTISAN) give-permissions-to-certifier-role

director-permissions:
	@$(ARTISAN) give-permissions-to-director-role

operator-permissions:
	@$(ARTISAN) give-permissions-to-operator-role

repairman-permissions:
	@$(ARTISAN) give-permissions-to-repairman-role

permissions: shield-generate operator-permissions certifier-permissions director-permissions repairman-permissions

permissions-php:
	@php artisan shield:generate --all --panel=trade
	@php artisan give-permissions-to-director-role
	@php artisan give-permissions-to-operator-role
	@php artisan give-permissions-to-seller-role
	@php artisan give-permissions-to-storekeeper-role
#	@php artisan give-permissions-to-certifier-role
#	@php artisan give-permissions-to-repairman-role

#import-remote:	download-dump truncate import-dump

restart-app:
	@docker compose restart app

reimport: truncate import-dump

remove-volumes:
	@docker compose down -v

fresh-ts:
	@git reset --hard
	@git clean -fd
	@git pull
	@/usr/bin/php8.4 composer.phar install --no-interaction
	@/usr/bin/php8.4 artisan migrate --force
	@/usr/bin/php8.4 artisan db:seed --force
	@/usr/bin/php8.4 artisan optimize:clear
	@/usr/bin/php8.4 artisan view:clear
	@/usr/bin/php8.4 artisan event:clear
	@chmod -R o+rw bootstrap/cache storage

fresh:
	@git reset --hard
	@git clean -fd
	@git pull
	@make update
	@$(ARTISAN) horizon:terminate
	@$(FPM_SU) chmod -R o+rw bootstrap/cache storage

refresh:
	@git reset --hard
	@git clean -fd
	@git pull
	@/usr/bin/php8.4 composer.phar install --no-interaction
	@/usr/bin/php8.4 artisan refresh
	@/usr/bin/php8.4 artisan optimize
	@/usr/bin/php8.4 artisan view:cache
	@/usr/bin/php8.4 artisan event:cache
#	@/usr/bin/php8.4 artisan horizon:terminate
	@npm install
	@npm run build
	@chmod -R o+rw bootstrap/cache storage
	@sudo service php8.4-fpm restart

fresh-dev:
	@git reset --hard
	@git clean -fd
	@git pull
	@make update-dev
	@$(ARTISAN) horizon:terminate
	@$(FPM_SU) chmod -R o+rw bootstrap/cache storage

deploy:
	@git reset --hard
	@git clean -fd
	@git pull
	@/usr/bin/php8.4 composer.phar install --prefer-dist --no-dev --no-interaction
	@/usr/bin/php8.4 artisan migrate --step --force
#	@/usr/bin/php8.4 artisan db:seed --force
	@/usr/bin/php8.4 artisan optimize
	@/usr/bin/php8.4 artisan view:cache
	@/usr/bin/php8.4 artisan event:cache
	@/usr/bin/php8.4 artisan filament:optimize
	@/usr/bin/php8.4 artisan shield:generate --all --panel=trade --option=policies_and_permissions --no-interaction
#	@/usr/bin/php8.4 artisan opcache:clear
	@/usr/bin/php8.4 artisan octane:reload
	@/usr/bin/php8.4 artisan queue:restart
	@/usr/bin/php8.4 artisan horizon:terminate
	@npm ci --include=dev
	@npm run build
# Build'dan keyin yana reload shart: yuqoridagi reload bilan build orasida sahifa bergan worker eski
# Vite manifestini xotirada saqlab qoladi va build o'chirgan CSS/JS fayllariga havola beradi.
	@/usr/bin/php8.4 artisan octane:reload
	@#/usr/bin/php8.4 artisan lighthouse:cache
#	@/usr/bin/php8.4 artisan horizon:terminate
#	@chmod -R o+rw bootstrap/cache storage
#	@sudo service php8.4-fpm restart


deploy-dev:
	@git reset --hard
#	@git clean -fd
	@git pull
	@/usr/bin/php8.4 composer.phar install --prefer-dist --no-interaction
	@/usr/bin/php8.4 artisan migrate --step --force
	@/usr/bin/php8.4 artisan db:seed --force
	@/usr/bin/php8.4 artisan optimize:clear
	@/usr/bin/php8.4 artisan filament:optimize-clear
	@/usr/bin/php8.4 artisan shield:generate --all --panel=repair --option=permissions --no-interaction
#	@/usr/bin/php8.4 artisan horizon:terminate
	@npm ci --include=dev
	@npm run build
	@chmod -R o+rw bootstrap/cache storage
	@sudo service php8.4-fpm restart

schedule-run:
	@$(ARTISAN) schedule:run

queue-imports:
	@$(ARTISAN) horizon

horizon:
	@$(ARTISAN) horizon

repairman:
	@php artisan db:wipe
	@php artisan migrate --seed
	@php artisan db:seed --class CurrencyInnerRateSeeder
	@php artisan icons:cache

trade:
	@php artisan db:wipe
	@php artisan migrate --seed
	@php artisan db:seed --class CurrencyInnerRateSeeder
	@php artisan icons:cache

sync: trade permissions-php

icon-cache:
	@php artisan icons:cache
clearc:
	@php artisan optimize:clear
cachec:
	@php artisan optimize:clear

cc: clearc icon-cache
cc2: cachec icon-cache

command-payments:
	@php artisan module:seed Repair --class=SeedFakeRepairPaymentsSeeder

open-pgadmin:
	@echo "Opening pgAdmin in browser..."
ifeq ($(OS),Darwin)
	@open http://localhost:$(DOCKER_PGADMIN_PORT)
else ifeq ($(OS),Linux)
	@xdg-open http://localhost:$(DOCKER_PGADMIN_PORT) 2>/dev/null || echo "Please open http://localhost:$(DOCKER_PGADMIN_PORT) in your browser"
else
	@echo "Please open http://localhost:$(DOCKER_PGADMIN_PORT) in your browser"
endif
