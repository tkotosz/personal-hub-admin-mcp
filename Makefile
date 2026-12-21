SOURCES ?=
TOOLS ?= search activity_statistics get_spending get_agenda set_reminder complete_reminder snooze_reminder
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)
DEV := docker compose -f compose.dev.yaml
RUN := $(DEV) run --rm --no-TTY --no-deps dev

.PHONY: deps test lint mutation check integration image
deps:
	$(DEV) build -q dev
	$(RUN) composer install --no-progress --no-interaction

test: deps
	$(RUN) vendor/bin/behat --strict --no-interaction
	$(RUN) vendor/bin/phpunit
	$(RUN) bin/manifest tests/fixtures/admin.graphql all >/dev/null

lint: deps
	$(RUN) vendor/bin/phpstan analyse --no-progress --memory-limit=1G
	$(RUN) vendor/bin/phpcs

mutation: deps
	$(RUN) infection --threads=4 --no-progress $(INFECTION_ARGS)

check: test lint
	$(RUN) composer audit --locked

integration:
	mkdir -p var/test
	# each run's identity service signs with a new key: start without keys kept by an earlier run
	rm -f var/issuer-keys.json
	node tests/local/compose.mjs $(SOURCES)
	bin/manifest var/test/admin.schema.graphql $(TOOLS) >var/test/manifest.json
	$(if $(DEX_PYTHON),$(DEX_PYTHON) tests/local/proof.py --integration,node tests/local/check.mjs)

image:
	docker build -t admin-mcp:local .

.PHONY: integration-automations
integration-automations:
	mkdir -p var/test/migrations
	install -m 644 ../personal-hub-automations/migrations/*.sql var/test/migrations/
	REAL_AUTOMATIONS=1 $(MAKE) integration SOURCES="$(wildcard ../personal-hub-activities/schema/admin.graphql ../personal-hub-inventory/schema/admin.graphql ../personal-hub-automations/schema/admin.graphql ../personal-hub-search/schema/admin.graphql)"
