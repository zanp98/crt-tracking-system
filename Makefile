up:
	docker compose up --build

down:
	docker compose down -v

test:
	docker compose run --rm php composer test

consume:
	docker compose run --rm cli php bin/consume.php

loadtest-500:
	docker compose --profile loadtest run --rm -e RATE=500 -e DURATION=30s k6

loadtest-1000:
	docker compose --profile loadtest run --rm -e RATE=1000 -e DURATION=30s k6
