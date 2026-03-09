up:
	docker compose up --build

down:
	docker compose down -v

test:
	docker compose run --rm app composer test

consume:
	docker compose run --rm cli php bin/consume.php
