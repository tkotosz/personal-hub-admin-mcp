# Hub Admin MCP

A stateless PHP 8.5 and Turnout client of the private Hub GraphQL gateway.
The official MCP SDK serves Streamable HTTP. A build manifest selects reviewed tools.
The normal Hub connector stays in service during local testing.

## Checks

Install the locked dependencies with `composer install` and `npm ci --ignore-scripts`.
Use PHP 8.5, Composer 2, Node 26 and Docker Compose. Only integration checks need
the sibling Hub checkout containing the gateway prototype. Set `HUB_DIR` to
choose another checkout.

- `make check` runs in the dev container (Docker only): the Behat application
  scenarios in `features/`, PHPUnit (unit, port, contract, end-to-end and
  architecture tests), validation of every document against the committed
  representative API in `tests/fixtures/admin.graphql`, PHPStan, PHPCS and an
  audit of the locked dependencies.
- `make mutation` runs Infection over `src/`; it requires a covered MSI of 95%.
- `make image && tests/local/image.sh` builds a local FrankenPHP image, mounts a
  test manifest and checks health, readiness, discovery and the login challenge.
- `make integration` composes the fixture API and starts isolated Hive and synthetic
  subgraph containers plus PHP and a test identity service on loopback. It uses
  the official TypeScript client, synthetic signatures and no external providers.
- `make integration-automations` uses the sibling Activities, Inventory, Search
  and Automations schemas and runs real Automations code with temporary PostgreSQL.
  It expects the Automations dev image and vendor dependencies from that repo's
  standalone setup. The other three services still use synthetic data.
  No worker, provider, shared database, personal data or production credentials are used.
- To include isolated Dex, create a Python virtual environment with
  `python3 -m venv var/venv`, then `var/venv/bin/pip install -r tests/local/requirements.txt`.
  Run `var/venv/bin/python tests/local/dex.py` to inspect claim names and audience.
  Run `make integration-automations DEX_PYTHON=var/venv/bin/python` for the
  code flow, S256, refresh and authenticated tool calls. Keep loopback ports
  33418, 55386 and 55387 free. The local adapter and its in-memory grants are
  test fixtures, excluded from the image.

## Configuration and registration

Supply the environment variables in `.env.example` to the process. Use a
dedicated random 32-byte secret encoded in hex. The issuer must issue signed
RS256 access tokens with a verified owner email (compared ignoring case),
subject and lifetime. MCP_CLIENTS names the identity provider's clients whose
tokens are accepted (`claude`, later `chatgpt`): Dex puts the client ID in the
token's single audience, not the MCP URL, so a token is accepted when that
audience is one of them. Register these clients for agents only, and keep
gateway-admin's browser audience list to Admin, so neither token works at the
other door. IDENTITY_JWKS_URL, when set, is where the issuer's keys are
fetched (its internal address), instead of discovering them from the issuer's
public URL. Empty MCP_ORIGINS rejects requests carrying Origin. Otherwise list exact
trusted origins separated by commas. Browser-based clients send one, so each needs listing:
claude.ai's connector calls come from `https://claude.ai` (list `https://claude.com` too),
and ChatGPT's will need its own; Claude Code and desktop clients send none. Requests must
also name MCP_RESOURCE's host in `Host` (the SDK's DNS-rebinding check, which on its own
defaults allows only localhost). Local tests on loopback send neither a browser Origin nor a
public host, so check a new client against the deployed server. Keep the configured owner time zone in
sync with Automations. The example uses Budapest.

Validate and generate the manifest before enabling tools. For example, from a
checkout with Search in its composed admin API, run

```sh
mkdir -p var
bin/manifest ../personal-hub/var/supergraph/admin.schema.graphql search >var/candidate.json &&
  mv var/candidate.json var/manifest.json
```

Name every selected tool explicitly. Reserve `all` for contract checks.
With `--usable` first, a tool whose operation the schema cannot answer (its
service is not running) is left out with a line on stderr instead of failing
the whole manifest; the hub generates its manifest that way.
Mount the manifest read-only at /app/var/manifest.json. Register its operations
and service credential on the gateway using Hub's docs/admin-mcp-gateway.md.
Gateway rollback overlap uses the union of both manifests. Each client uses
only its exact version. Rotate by accepting two secrets in Hive, switching the
client, then retiring the old one. A manifest mismatch fails readiness. A
gateway outage leaves discovery stable and returns an error on calls.

Expose only /mcp and /.well-known/oauth-protected-resource/mcp (plus the root
metadata alias) on the configured HTTPS host. Keep /metrics, /health and /ready
internal. Readiness checks local configuration, without querying any service.
Prometheus counters use tool and outcome labels, with elapsed seconds. The
counters reset with the container. Logs contain generated correlation IDs,
latency and outcomes. Never enable SDK request logging. No access token,
GraphQL text or arbitrary headers are forwarded from the caller to Hive.

Every protected request checks the access token against the issuer's signing
keys. The keys are kept in `var/issuer-keys.json` for 15 minutes, shared by the
server's workers, so a request does not ask the issuer each time. A token the
kept keys do not verify (a key the issuer rotated in) makes the server fetch them
again, at most once a minute. Keep `var/` writable; without it every request
fetches the keys.

## Catalog

| Tool | Example arguments | Effect |
| --- | --- | --- |
| search | `{"query":"invoice","first":5}` | Ranked Hub matches, source IDs, title and snippet match flags, Admin paths and cursor |
| activity_statistics | `{"groupBy":"YEAR","sport":"cycling"}` | Read grouped service totals in meters and seconds |
| get_spending | `{"groupBy":"CATEGORY","from":"2026-01-01"}` | Read Inventory totals in separate currencies |
| get_agenda | `{"from":"2027-01-01","to":"2027-01-07"}` | Read occurrences including overdue items |
| set_reminder | `{"title":"Dentist","date":"2027-01-15","time":"09:00","key":"dentist-jan"}` | Create one reminder, preserving the key for redelivery |
| snooze_reminder | `{"id":"…","occurrence":"…","until":"2027-01-15T10:00:00Z"}` | Reschedule an occurrence |
| complete_reminder | `{"id":"…","occurrence":"…"}` | Complete the current occurrence |
| get_context | `{"memoryId":"owner/<uuid>"}` | Optional owner memory summary and explicit place |
| remember | `{"memoryId":"owner/<uuid>","text":"…"}` | Optional authored note on an existing owner memory |

The seven non-Brain tools are exercised by the integration profile. Keep Brain
disabled pending a bounded resolver and attribution review. Brain note creation
does not have an idempotency key. For any uncertain write, check the target in
Admin before trying again. Resolve ambiguous names with the owner before writes.
No tool publishes, sends mail, deletes records or accepts general GraphQL.

Each tool's MCP annotations follow the specification's meaning: the five reads
are read-only; `set_reminder` and `remember` only add (not destructive);
`snooze_reminder` and `complete_reminder` change an existing reminder
(destructive). `set_reminder` is idempotent through its key, and snooze and
complete through the occurrence token (a repeat is refused as a conflict);
`remember` is not idempotent.

To add a tool, write its use case under `src/Application/<Name>/` (a Turnout
pipeline from `Input` to `Reply` or `Problem`, with its feature in `features/`
and its context in `tests/Application/`), one same-named GraphQL operation in
`operations/`, and a class implementing `App\Presentation\Http\Mcp\Tool` in
`src/Presentation/Http/Mcp/Tools/` that names both, with typed schemas and its
effect (`readOnly()`, `destructive()`, `idempotent()`). Register the class explicitly in
Catalog, update `tests/fixtures/tools.json`, and validate against the composed
API before adding the tool to a manifest. Changes to automation actions have no
input into discovery. Update exact package pins and lockfiles together.

## Client compatibility and release

The SDK accepts handshake revisions 2024-11-05, 2025-03-26, 2025-06-18 and
2025-11-25 and per-request 2026-07-28 metadata. Local tests exercise initialization
for the four older revisions, a modern list request and the TypeScript client's
full tool flow. No hosted client has been tested with this server.

Dex 2.46.1 returns the client ID as the audience even when the MCP resource is
requested, and refresh keeps it, so the spec's resource binding is not used:
the server accepts the configured clients' tokens instead, as the hub's
earlier connector did. The test adapter (`tests/local/adapter.py`) shows the
resource-bound flow with its own Dex registration; it is loopback-only and not
part of the image. Claude's connector uses the `claude` client and its callback
`https://claude.ai/api/mcp/auth_callback`. Register ChatGPT as its own client
using the exact URI shown in its connection settings. Do not guess it.

See the [authorization specification](https://modelcontextprotocol.io/specification/latest/basic/authorization),
[tools specification](https://modelcontextprotocol.io/specification/latest/server/tools)
and [ChatGPT authorization guide](https://developers.openai.com/apps-sdk/build/auth/).
Keep old private routing and metadata together until client and workflow review,
then switch both together with an approved versioned image. Roll back both routes
and the image together. Preserve public MCP, its loaders and the Automations catalog.

A release is a tag `vX.Y.Z` matching the server version in `ServeMcp`: the Image
workflow publishes `tkotosz/personal-hub-admin-mcp:X.Y.Z` to Docker Hub, the
image personal-hub pins. Pushes to main run CI only.
