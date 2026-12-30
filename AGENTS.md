# Hub Admin MCP
PHP 8.5, Turnout, official MCP SDK. Use App\ under src/, App\Tests\ under tests/.
Run make check (in Docker) before committing; README covers the integration checks. CI runs the mutation tests
(covered MSI 95%) on the lines a pull request changes, never on all of src/.
Use only synthetic fixtures, isolated localhost tests and dedicated credentials.
Only named registered operations through gateway-admin. Never log inputs, results or secrets.

**This repository builds a Docker image and knows nothing of where or how it runs.** What the image accepts is
in `.env.example` and the README: keep them in step with the code. Which version runs, with which settings,
containers, labels and volumes, is decided in personal-hub (`services/admin-mcp.yaml`), and so is running this
checkout on the local hub (there: `make dev service=admin-mcp`).

**A release** is a GitHub release `vX.Y.Z` on `main` (`gh release create v1.2.3 --generate-notes`): it runs the
checks (not the mutation tests: those are for a pull request's changed lines) and publishes `tkotosz/personal-hub-admin-mcp:X.Y.Z`,
once; the tag is the only version. Its notes say when a release needs a new setting, container or event label,
which then changes in personal-hub with the version.
