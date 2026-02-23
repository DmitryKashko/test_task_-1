up:
	docker compose up -d --build

down:
	docker compose down

restart: down up

logs:
	docker compose logs -f --tail=100

ps:
	docker compose ps

composer-install:
	docker compose run --rm php composer install

db-schema:
	docker compose exec -T db mysql -uroot -proot blog < db/schema.sql

db-seed:
	docker compose exec -T php php db/seed.php

db-init: db-schema db-seed
