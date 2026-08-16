.PHONY: setup up down test lint worker

setup:
	cp -n .env.example .env || true
	docker compose up -d --build
	docker compose exec app composer install
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate

up:
	docker compose up -d

down:
	docker compose down

test:
	docker compose exec app php artisan test

lint:
	docker compose exec app vendor/bin/pint

worker:
	docker compose exec app php artisan queue:work redis --queue=webhooks
