SOURCES ?=
TOOLS ?= search activity_statistics get_spending get_agenda set_reminder complete_reminder snooze_reminder
.PHONY: check integration image
check:
	composer validate --no-check-publish
	find src config public tests -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
	vendor/bin/phpunit --fail-on-warning --fail-on-risky
	bin/manifest tests/fixtures/admin.graphql all >/dev/null

integration:
	mkdir -p var/test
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
