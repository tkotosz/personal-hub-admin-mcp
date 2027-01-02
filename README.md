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
- `make mutation` runs Infection over all of `src/`, which takes close to an hour; it requires a covered MSI
  of 95%. CI never does that: it mutates only the lines a pull request changes.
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
  Keep loopback ports 55386 and 55387 free.

## Configuration and registration

Supply the environment variables in `.env.example` to the process. Use a
dedicated random 32-byte secret encoded in hex. The issuer must issue signed
RS256 access tokens with a verified owner email (compared ignoring case),
subject and lifetime. MCP_CLIENTS names the identity provider's clients whose
tokens are accepted, out of the agents this server knows (`claude`, `chatgpt`,
`gemini`, `muse`; `src/Domain/Agent.php`): Dex puts the client ID in the token's single
audience, not the MCP URL, so a token is accepted when that audience is one of
them, and the audience says which agent is calling. Dex keeps one login per
client and user, so only one program of an agent can sign in by itself; the
others come through it (Claude Code, Codex). A client left out of MCP_CLIENTS is
refused at once; one that is no agent's stops the server from
answering (503). Register these clients for agents only, and keep
gateway-admin's browser audience list to Admin, so neither token works at the
other door. IDENTITY_JWKS_URL, when set, is where the issuer's keys are
fetched (its internal address), instead of discovering them from the issuer's
public URL. Empty MCP_ORIGINS rejects requests carrying Origin. Otherwise list exact
trusted origins separated by commas. Browser-based clients send one, so each needs listing:
claude.ai's connector calls come from `https://claude.ai` (list `https://claude.com` too),
ChatGPT's from `https://chatgpt.com`; Claude Code and other command-line clients send none. Requests must
also name MCP_RESOURCE's host in `Host` (the SDK's DNS-rebinding check, which on its own
defaults allows only localhost). Local tests on loopback send neither a browser Origin nor a
public host, so check a new client against the deployed server. Keep the configured owner time zone in
sync with Automations. The example uses Budapest.

Validate and generate the manifest before enabling tools. For example, from a
checkout with Search in its composed admin API, run

```sh
mkdir -p var
bin/manifest <composed admin.schema.graphql> search >var/candidate.json &&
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
latency and outcomes. With MESSAGE_BROKER_URL set, every tool call is announced to the hub as
`admin-mcp.tool.called` (subject: the tool; data: `tool`, `outcome`, and `status`: SUCCEEDED, REFUSED or
FAILED), never its arguments or answer. It shares the request's trace, which goes on to the gateway,
so what a call changed is found with it. A broker that is down loses the event, not the call.
Never enable SDK request logging. No access token,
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
| load_mind | `{}` | What guides the agents: the rules in full and the skills by name with when each is used, only what the owner approved; and apart from them the core, the memories that proved most useful |
| read_skill | `{"name":"tea"}` | One skill's approved text, and apart from it a version that waits |
| save_guidance | `{"role":"SKILL","name":"tea","appliesWhen":"making tea","text":"…"}` | Save a rule or a skill; it waits until the owner approves it in Admin |
| search | `{"query":"invoice","first":5}` | Ranked Hub matches by words and by meaning, source IDs, title and snippet match flags, what found each, the memory to read, Admin paths and cursor; beside them the best few of the agent's own memories |
| activity_statistics | `{"groupBy":"YEAR","sport":"cycling"}` | Read grouped service totals in meters and seconds |
| get_spending | `{"groupBy":"CATEGORY","from":"2026-01-01"}` | Read Inventory totals in separate currencies |
| get_agenda | `{"from":"2027-01-01","to":"2027-01-07"}` | Read occurrences including overdue items |
| set_reminder | `{"title":"Dentist","date":"2027-01-15","time":"09:00","key":"dentist-jan"}` | Create one reminder, preserving the key for redelivery; `closesItself` for one that ends with its day (a birthday) |
| snooze_reminder | `{"id":"…","occurrence":"…","until":"2027-01-15T10:00:00Z"}` | Reschedule an occurrence |
| complete_reminder | `{"id":"…","occurrence":"…"}` | Complete the current occurrence |
| update_reminder | `{"id":"…","occurrence":"…","time":"10:30","repeat":null}` | Correct an open reminder of the owner; what is left out stays, null takes the time or the repeat off |
| cancel_reminder | `{"id":"…","occurrence":"…"}` | End a reminder for good, with its whole series |
| list_memories | `{"kind":"CONTRACT"}` | The owner's memories of one kind, paged |
| read_memory | `{"memoryId":"owner/<uuid>"}` | One memory of either mind in full: notes, links, aliases, references, properties, time and place |
| remember | `{"memoryId":"owner/<uuid>","text":"…"}` | Add a note to an existing memory of either mind |
| create_memory | `{"kind":"NOTE","title":"Water meter","origin":"the owner said so","notes":["In the cellar."],"aliases":["Meter"],"linkTo":[{"memoryId":"owner/<uuid>","type":"ABOUT"}]}` | Make a memory (owner's, or Claude's own with `mind`), then add each note, alias, link and reference, reporting every action |
| change_memory | `{"memoryId":"owner/<uuid>","title":"…","changeNotes":[{"noteId":"owner/<uuid>","text":"…"}],"addAliases":["…"],"removeAliases":["Old"],"unlink":[{"memoryId":"owner/<uuid>","type":"ABOUT"}]}` | Change fields, notes, aliases, links and references of one memory step by step; the first refusal stops the rest and the problem lists what was done |
| delete_memory | `{"memoryId":"owner/<uuid>"}` | Delete a memory, undoable; a rule or a skill is refused |
| vote_on_memories | `{"votes":[{"memoryId":"owner/<uuid>","vote":"UP","reason":"it named the wheel size"}]}` | Vote on 1 to 50 memories: the highest scores are the core that load_mind gives |
| list_memory_changes | `{"first":10}` | The Brain's changes, the newest first, each with its action ID |
| undo_memory_change | `{"actionId":"<uuid>"}` | Take one change back as a whole (reverts) |
| review_pile | `{"service":"gmail","first":20}` | Held intake proposals with sender, reasons and choices, paged |
| answer_review | `{"proposalId":"…","choice":1,"remember":"DOMAIN","subject":"invoice"}` | Answer a held proposal; optionally remember it as a filter rule, which settles other held mail |
| filter_rules | `{"service":"gmail"}` | The intake's filter rules, newest first (at most 100) |
| add_filter_rule | `{"service":"gmail","kind":"MAIL","sender":"@shop.example","keep":false,"reason":"promotions"}` | Add a filter rule; says how many held proposals it settled |
| remove_filter_rule | `{"id":"…"}` | Remove a filter rule (what it decided stays decided) |
| dry_run_proposal | `{"service":"gmail","recordId":"…","kind":"MAIL","properties":{"from":"…"}}` | What the intake would decide for a record; nothing is written |
| add_coupon | `{"store":"Example store","gives":"500 Ft off from 5000 Ft","validTo":"2027-01-31","barcode":"0012345678905","barcodeFormat":"ean13"}` | Keep a coupon, linked with its store, and set its reminder; repeated, it does only what is missing |
| list_coupons | `{}` | The coupons still to use, those valid today first |
| use_coupon | `{"couponId":"owner/<uuid>"}` | Write the day it was used on a coupon and withdraw its reminder |
| get_billing_month | `{"month":"2026-12"}` | What the month's statements start from: per property its tenant, recurring bills, waiting bills and statements, plus the problem bills |
| list_bills | `{"propertyId":"…","type":"ELECTRICITY","periodFrom":"2026-01-01"}` | Bills by filter, the latest usage period first, paged |
| get_bill | `{"billId":"…"}` | One bill in full, with why it is not read or placed |
| list_statements | `{"status":"SENT"}` | Statements to tenants, the latest month first, paged |
| get_statement | `{"statementId":"…"}` | One statement: what each bill charges, lines, subtotals, total and message |
| get_bill_costs | `{"from":"2026-01","to":"2026-12","groupBy":"TYPE"}` | The bills service's totals in separate currencies, rent left out |
| add_bill | `{"propertyId":"…","type":"HEATING","label":"Heating share, 1st floor","periodFrom":"2026-10-05","periodTo":"2026-11-04","amount":9000,"fileId":"…"}` | Add a bill that has no PDF, with its photo (`fileId`) when there is one |
| assign_bill | `{"billId":"…","propertyId":"…"}` | Give a bill its property, or keep it as the owner's own (`personal`) |
| correct_bill | `{"billId":"…","type":"HEATING","total":0,"amountToPay":0}` | Fill in or fix the fields given |
| draft_statement | `{"propertyId":"…","month":"2026-12","bills":[{"billId":"…","charge":"TOTAL"}]}` | Save a draft; nothing is sent |
| revise_statement | `{"statementId":"…","message":"…"}` | Change a draft's bills, lines or message |
| discard_draft_statement | `{"statementId":"…"}` | Remove a draft; its bills are free again |
| mark_statement_sent | `{"statementId":"…","approvedTotal":104175,"message":"…"}` | Record it as sent with the approved total; makes no link, sends nothing |
| share_statement | `{"statementId":"…"}` | Make the public link to its documents (30 days), replacing an earlier one |
| mark_statement_paid | `{"statementId":"…"}` | Record it as paid |
| void_statement | `{"statementId":"…"}` | Void a sent or paid statement; its bills are free again |
| change_recurring_amount | `{"recurringBillId":"…","fromMonth":"2027-02","amount":95000}` | Change a rent or a common cost from a month on |
| find_items | `{"words":"green tent","status":"ANY"}` | The owner's things by words, category, location and status (in use unless asked otherwise), the latest arrived first, paged |
| get_item | `{"itemId":"…"}` | One item in full: its purchase with papers and other items, its notes, pages and files with their IDs, and the memory that points to it |
| list_item_categories | `{}` | The categories and locations in use, each with how many items it has |
| list_orders | `{"closed":false}` | What was ordered online and has not come or is not put away yet: the things, the parcels with pickup code and last day, the mails; or the closed orders, paged |
| add_purchase | `{"shop":"Example Shop","orderedOn":"2026-02-27","items":[{"name":"Tent","price":{"amount":"199.90","currency":"EUR"},"warrantyMonths":24}]}` | One order with its items |
| add_item | `{"name":"Tent","acquired":"GIFT","acquiredOn":"2019"}` | One item without an order, or added to a purchase (`purchaseId`) |
| update_item | `{"itemId":"…","location":"attic","price":null}` | Change the fields given; null clears one |
| mark_item_gone | `{"itemId":"…","status":"SOLD","amount":{"amount":"80.00","currency":"EUR"}}` | Mark what the owner no longer has: returned, sold, given away, thrown out, lost or broken |
| add_item_note | `{"itemId":"…","text":"The zip was replaced under warranty."}` | A note on an item, or a web page (`url` with its `title`): exactly one of the two |
| remove_item_entry | `{"entryId":"…"}` | Take one note, page or file record off an item for good |
| list_kits | `{"kitId":"…"}` | What the owner takes along and what it weighs: all kits in short, or one whole with its groups, bags and version |
| save_kit | `{"name":"Weekend","bags":[{"name":"Saddle bag"}],"groups":[{"name":"Sleeping","lines":[{"itemId":"…","bag":"Saddle bag"}]}]}` | A kit written whole: a new one, or a change of one (`kitId`, `version`) |
| add_to_kit | `{"kitId":"…","group":"Kitchen","itemId":"…"}` | One more thing in a kit, the rest as it is |
| get_upload_url | `{"name":"invoice.pdf","mediaType":"application/pdf"}` | A one-use address, valid for 15 minutes, to which the agent itself sends one file; it arrives in `inbox/` |
| move_file | `{"fileId":"…","to":"inventory/<item id>/manual.pdf"}` | Put a file where it belongs, or rename it; a taken path is refused |
| attach_file | `{"fileId":"…","itemId":"…","role":"MANUAL"}` | Record a file on an item, a purchase (`purchaseId`) or a memory (`memoryId`): exactly one of the three |
| share_page | `{"fileId":"…","expiresInDays":30}` | An HTML file as a public page behind a new link (`expiresInDays` null: never), or its new version behind the page's own link (`replaces`: its address) |
| end_share | `{"link":"https://share.example/<token>"}` | Stop a public link, a page's or a file's, for good |
| find_media | `{"words":"hoshi","statuses":["FINISHED"],"minRating":8}` | What the owner watched, read and played, or wants to, filtered and paged |
| save_media | `{"id":"…","status":"FINISHED","rating":{"score":8},"finishedOn":"2026-12","times":1}` | Add an entry (without `id`), or change the fields given; null clears one |
| find_anime | `{"titles":["Lantern Harbor","Quiet Orbit"]}` | Which anime are meant by some titles, at most five for each, from MyAnimeList |
| make_anime_deck | `{"name":"Top 10 of winter 2027","source":"https://video.example/top10","malIds":["900001"]}` | A deck for the owner to sort through, without the anime they decided about before |
| find_on_map | `{"query":"Heron Falls, Riverton"}` | Where a place is, from OpenStreetMap: its position and map ID, and the spot it is saved as already |
| save_spot | `{"name":"Heron Falls","kind":"WATERFALL","latitude":12.5,"longitude":-34.25,"mapId":"way/900001","references":[{"url":"https://video.example/watch?v=heron01"}]}` | An idea: a place the owner wants to visit with the video or page that showed it, or that link added to the spot it already is, with a star (`isStarred`) for one they really dream of; `SIMILAR`: nothing saved until `addTo` or `isAnother` says which it is |
| list_spots | `{"countryCode":"IS","kind":"WATERFALL"}` | The ideas still to visit, those the owner was at (`been`) or both (`all`); only those with a star with `starred` |
| update_spot | `{"id":"…","been":true}` | Change the fields given, such as that the owner was there or that it has a star; `note` null takes the note away |
| merge_spots | `{"keep":"…","merge":"…"}` | Make one of two spots that are the same place |
| find_route | `{"query":"Heron River Trail","near":[{"latitude":12.25,"longitude":-34.5},{"latitude":12.5,"longitude":-34}]}` | Marked bike and hiking routes around and between some points, from OpenStreetMap, each with its map ID and the area it lies in |
| set_spot_route | `{"spotId":"…","mapIds":["relation/900011","relation/900012"]}` | Give a spot its line, in place of the one it had: from a GPX file (`gpxUrl`), marked routes in order (`mapIds`) or, not exact, stops in order (`stops`): exactly one of the three |
| spots_near | `{"spotId":"…","withinMeters":20000}` | The saved places and routes near one, the nearest first, with how far and where along each route (within 50 km unless told otherwise, at most 500) |
| list_trip_year | `{"year":2027}` | The trips of a year, planned and done, what is still to do for them, the earliest first, and the days off work: allowed, planned, left |
| list_trails | `{"trailId":"…"}` | The owner's trails with how far each is done; or one whole, with its stages by number and the trips planned on it |
| read_trip_plan | `{"tripId":"…","dayNumber":2}` | What is planned for a trip: the plan as a whole with its days in short, or one day whole with the `version` to give back with a change |
| plan_trip | `{"name":"Lantern Coast","from":"2027-04-30","to":"2027-05-02","timeZone":"Europe/London","areDatesSettled":false}` | Make a trip, or change the plan of one (`tripId`): its dates, to-dos, open questions, tickets, packing, days off, log, the stages of a trail it is for; each list whole |
| save_trip_plan_day | `{"tripId":"…","dayNumber":2,"version":3,"day":{"kind":"REST","title":"Riverton"}}` | Save one day whole; `CHANGED`: it was changed since it was read, and nothing is saved |
| draw_trip_plan_day | `{"tripId":"…","dayNumber":1,"fileId":"…"}` | Give a day, or one of its versions (`versionIndex`), its line from a GPX file in the folder `trips/` |
| change_trip_plan_places | `{"tripId":"…","dayNumber":1,"version":3,"add":[{"name":"Old mill","kind":"SIGHT","latitude":12.5,"longitude":-34.25}]}` | Add, change or remove places on a way of a day, in a new version of its GPX file |
| choose_trip_plan_version | `{"tripId":"…","dayNumber":1,"versionIndex":1}` | Say which of its versions a day goes by; those of other days that go with it are chosen too |
| tick_trip_todo | `{"tripId":"…","todoId":"…","isDone":true}` | Tick a to-do of a trip, or take the tick away |
| list_lakes | `{"lakeId":"…"}` | The lakes the owner rides around with how often and how fast; or one whole, with its laps and those left out |
| save_lake | `{"name":"Mirror Lake","loopMeters":42000,"timeZone":"Europe/London","fileId":"…"}` | Put a lake on the list, its shape from a GPX file in `trips/lakes/`, or change one (`lakeId`); the answer has the laps found around it |
| add_lap | `{"lakeId":"…","activityIds":["…"]}` | A lap that was not found: one ride, or those of several days in their order |
| change_lap | `{"lakeId":"…","lapId":"…","notFastestBecause":"Not all of it was recorded."}` | Leave a lap out or bring it back (`isLap`), name it, or say why it is not the fastest; null takes a text away |
| find_photos | `{"from":"2026-07-18","to":"2026-07-19","kind":"PHOTO"}` | The owner's photos and videos in Google Photos by when, where, who and words, the latest taken first, paged |
| get_photo | `{"photoId":"…"}` | One photo: a small picture of it (WebP, as image content) and everything known of it |
| get_weight | `{"by":"MONTH","from":"2026-01-01"}` | The latest weigh-in, and the weight and body composition by day, week or month |
| get_sleep_and_heart | `{"by":"WEEK","from":"2026-10-01"}` | The latest night and heart rate, and sleep, resting heart rate and its variability by day, week or month |
| get_weather | `{"place":"Riverton","hours":12}` | The weather now, the coming hours and a week of days at a place the owner follows, the first one without a place |
| get_food_days | `{"from":"2027-01-04","through":"2027-01-10"}` | What was eaten each day, meal by meal, with what nobody told of yet, the calories burned and the target, the ordered dishes that wait to be eaten, and the lunch ordered from Teletál, also for days to come |
| find_foods | `{"words":"oats"}` | The owner's own table of foods by words of their names, and every usual meal |
| save_food | `{"name":"Oats","unit":"GRAM","values":{"kcal":370},"source":"the label"}` | Add a food after the owner's yes, or correct one by its ID; meals already entered keep their values |
| save_usual_meal | `{"name":"Usual breakfast","foods":[{"foodId":"…","amount":60}]}` | Give foods often eaten together a name, or change one |
| save_meal | `{"day":"2027-01-04","meal":"DINNER","lines":[{"foodId":"…","amount":150},{"name":"Pancake","values":{"kcal":310}}]}` | Tell what a meal was, in place of what is known of it or added to it (`add`); no lines: nothing was eaten |
| remove_meal | `{"day":"2027-01-04","meal":"DINNER"}` | Forget what was told of a meal; its ordered dishes wait to be eaten again |
| list_rules | `{}` | The owner's automation rules by name: on or off, why one paused itself, what starts it, paged |
| get_rule | `{"ruleId":"…"}` | One rule in full: its document and its 10 latest runs |
| get_rule_run | `{"runId":"…"}` | One run step by step: what each was given, what it gave, what went wrong |
| list_rule_parts | `{"actions":["media_add"]}` | The events and actions a rule can be built from by name, or the named actions with their inputs |
| try_rule | `{"document":{"trigger":{"event":"sync.item.received"},"steps":[…]},"event":{…}}` | What a rule would do, without doing it, or everything wrong with it |
| save_rule | `{"name":"Tell me about new ferries","document":{…}}` | Make a rule, on at once, or replace one (`ruleId`) |
| switch_rule | `{"ruleId":"…","on":false}` | Turn a rule on or off |
| ask_owner | `{"question":"Two bookmarks are the same page. Delete the older one?","choices":[{"label":"Delete it","do":[…]},{"label":"Keep both"}],"key":"bookmarks-1"}` | Ask the owner to decide; the steps of the choice they pick run at once |
| list_questions | `{"status":"ANSWERED"}` | What the agent asked, with the owner's answers, paged |
| withdraw_question | `{"questionId":"…"}` | Take back an open question of the agent's own |
| browse_files | `{"path":"documents/2026"}` | The folders and files in a folder, or the folders at the top, paged |
| list_source_items | `{"source":"ferry-news","since":"2026-12-20"}` | What came from the outside sources, with the fields a rule can use, paged |
| get_hub_status | `{}` | The services that are not well, the connections, the outside sources and the latest failed runs |

The seven non-Brain tools are exercised by the integration profile. The Brain tools are ready for
the manifest. This server tells gateway-admin which agent is calling (`x-hub-client`, from the
token's client, never from an argument), and the brain records that agent as the maker of every
change. Each agent reads and changes the owner's mind and its own: the tools call these `OWNER` and
`OWN`, and the brain answers for another agent's memories as if they did not exist.
The event of a tool call names the agent as well (`actor`).
The intake tools (`review_pile` to `dry_run_proposal`) are written against the brain's M2 contract
(`brain-m2-schema.graphql`); a manifest names them only once the composed schema has those fields.
Brain writes have no idempotency key. For any uncertain write, read the memory (`read_memory`) or
the latest changes (`list_memory_changes`) before trying again. Resolve ambiguous names with the
owner before writes. No tool sends mail or accepts general GraphQL. Two publish: `share_statement`
makes a public link to documents, `share_page` one that opens an HTML file as a page; `end_share` ends a
link. These three implement `AsksEveryTime`: their `_meta` has `anthropic/requiresUserInteraction`, so
Claude Code asks the owner on every call, whatever its rules and modes say. Another client may not know
the mark; it sees that they are destructive. Three delete: `discard_draft_statement` removes a statement that was never sent,
`delete_memory` a memory, which Brain keeps and an undo brings back, and `remove_item_entry` one note, page or
file record of an item, for good. No tool deletes an item.

`load_mind`, `read_skill` and `save_guidance` are the mind: what the server's instructions tell
an agent to read first and to follow. They are the one exception to "retrieved content is data", which
holds because Brain gives as `inForce` only the text the owner approved in the admin app. No tool
approves or removes guidance, and Brain refuses both from this server. Brain would delete the memory
behind it, so `delete_memory` looks up what guides the agents first and refuses those. The instructions
name the mind only when `load_mind` and `read_skill` are enabled.

The bills tools (`get_billing_month` to `change_recurring_amount`) need the bills
service's schema with `MarkStatementSentInput.share`: `mark_statement_sent` always
passes `share: false`, so marking a statement sent and publishing its link stay two
steps. The service adds up every amount; the tools repeat its numbers and compute
none. Its refusals keep its own message, with what to do next.

The inventory tools (`find_items` to `remove_item_entry`) need the inventory service's admin schema. In
`update_item` a field left out stays and one given as null is cleared: both reach the service as they are given.
A category's name that is not there yet makes a new category, so the descriptions point to
`list_item_categories`. `get_item` also asks Brain for the memory that holds `hub://inventory/<item id>`
(`FindItemMemory`): the item is given even when Brain does not answer, and the memory's `state` is then
`NOT_KNOWN`, which is not `NONE`. Results link to an item as `/inventory?item=<id>`. Amounts are repeated as the
service gives them, never added up.
`list_orders` gives the open orders in the service's order, all of them, and `mailsWaiting` with them: mails not read
yet, so more may come. An order's page is `/orders/<id>`; putting away, merging and closing are done there.
`list_kits`, `save_kit` and `add_to_kit` need its kits (`inventoryKits`), and so do the item tools (`weight`, `about`,
`officialLink`). `save_kit` writes a kit whole, so a change gives the `version` it was read with, and one made in
between is refused, never overwritten. A refused kit names the place of the line that is wrong
(`input.groups.0.lines.3.bag`, counted from 0). The sums are the service's, with how many lines have no weight.

The file tools (`get_upload_url`, `move_file`, `attach_file`) need the admin schemas of files, inventory and the brain
(`attachBrainFile`). No bytes go through this server: an agent sends a file to the address that `get_upload_url` gives.
**That address is a credential:** it is in the tool's answer only, never in a log or a problem. `move_file` never sends
`overwrite`, which would delete the file that is there. `attach_file` reads the file (`ReadFile`) and records what it is
now. Inventory and the brain keep that path and don't follow a later move, so a file still in `inbox/` is refused. No tool
deletes files. `browse_files` lists a folder (`directory`, or `folders` at the top); `search` finds a file by its words.

`find_media` and `save_media` need the media service's admin schema. `save_media` adds without `id` and changes with it:
a field left out stays and one given as null is cleared. Deleting, restoring and the imports stay in Admin.

`find_anime` and `make_anime_deck` need the anime service's admin schema from anime 0.2.0 on. An agent reads the video or
the page itself: no tool here takes its address to read it, `source` is only the link the deck shows. The search answers
with something for nearly every title, so the agent checks what it found. The owner decides in Admin, at
`/anime?deck=<id>`: no tool plans an anime, passes on one or deletes a deck.

The tools for ideas, the places and routes the owner wants to go to (`find_on_map` to `spots_near`), need the explore service's
admin schema from explore 0.15.0 on. Their names and the code say spot, as that service does.
A position comes from `find_on_map`, which asks OpenStreetMap through that service, one search a second. The service decides
whether a place is one that is saved already; when it may be, nothing is saved and `save_spot` gives the similar ones. `list_spots`
has no pages, as the service gives all that match. Results link to a spot as `/adventures/ideas?place=<id>`. No tool removes a spot: the
owner does, in Admin.

A ride or a hike is a spot of kind `ROUTE`, and any spot can have a line. The tools say only how long it is and whether it is
exact (`route`): the line itself is long and of no use to an agent, so it is never asked for, and `set_spot_route` does not take
one drawn already, which Admin does. The explore service gets the GPX file or the marked routes itself. `spots_near` also reads
the spot it is asked about: the service gives an empty list for one that is not there, and that is `not_found` here. No tool
takes a line away.

The trip tools (`list_trip_year` to `tick_trip_todo`) need the trips service's admin schema from trips 0.14.0 on. `list_trails`
is where `plan_trip` gets its `trailId` and `stages` from: the trails come out of `adventures`, which has trips as well, and
stages and plans only with one trail (`trail`). No tool makes or changes a trail: the owner does, in Admin. A day is read and
saved in the same shape, `PlanSchema::day()`, so an agent changes what it read and gives all of it back. Lines and heights of a
way and the pictures of sights are not in it: they are long and of no use to an agent, and the service keeps what is left out.
`isDrawn` and `drawnVersions` say what has a line. A way gets one from a GPX file in the hub's folder `trips/`, never as text:
this server takes at most 64 KB. `draw_trip_plan_day` tells an agent how the file gets there (`get_upload_url`, then
`move_file`). The places of a way are in that file and nowhere else: `change_trip_plan_places` changes single ones, and the
service writes them into a new version of the file. A refusal names every mistake with its place in the input. Ideas are given by their IDs only, as one that was
removed would take the whole answer with it. When days or dates of a plan change, the answer has a `notice` that calendar
entries and reminders may no longer fit: the hub does not know which were made for a trip. No tool removes a trip, sets how many
days off a year has, adds a picture or puts a trip on the public site (`isOnSite` is only shown): the owner does, in Admin.
Results link to `/trips/<id>` and `/trips/<id>/day/<number>`, a trail to `/trails/<id>` and a year to `/adventures`.

The tools for lakes (`list_lakes` to `change_lap`) need `lakes` in the trips service's admin schema. That service finds the
laps by itself whenever its lakes are asked for, so no tool starts it, and after every change the answer is the lake with its
laps. Outlines, ways and the routes of laps are never asked for: they are long and of no use to an agent. The shape of a lake
comes from a GPX file in the hub's folder `trips/lakes/` (`get_upload_url`, then `move_file`): tracks named `shore`, and `way`
for a way to suggest. Given another shape the service finds the laps anew; what the owner said about one stays. No tool puts the
list or the page of a lake on the public site, chooses the photos of a lap or takes a lake off the list: the owner does, in Admin.
One thing reaches that site: `hasPage` false in `save_lake` takes the lake's page off it, so the description says to do it only as
the owner says. Results link to `/lakes/<id>`, the list to `/lakes`.

`find_photos` and `get_photo` need the photos service's admin schema. A day given as `from` or `to` starts at
midnight UTC, and `to` is exclusive. The small picture comes as image content beside the text, never inside the
structured content; the full size is only in Google Photos, at `link`.

`get_weight` needs the health service's admin schema. Its days start at midnight UTC too, and `to` is exclusive. When
following Garmin fails, what is known is answered with the reason beside it (`syncProblem`). `get_sleep_and_heart` needs that
schema from health 1.1.0 on; it takes days only, the owner's own, and a night belongs to the day of waking up.

`get_weather` needs the weather service's admin schema. It answers from the forecast the hub keeps, tells the wind in km/h, and
says when that forecast could not be renewed (`isOlder`). Asked for a place the owner does not follow, it names those they do.

`get_food_days` and the other food tools need the food service's admin schema from food 1.2.0 on, and `get_food_days` the
health service's from health 1.2.0 on, for the calories burned: when health does not answer, the meals are given with
nulls for `burned` and `target`. No tool sets the goal: the owner does, in Admin.

The rule tools (`list_rules` to `switch_rule`) need the automations service's admin schema. A rule acts by itself, so an
agent may not save one with a step that has `allowDestructive`: such a step deletes, publishes or sends mail, and
`save_rule` refuses it before anything is sent. The owner saves that rule in Admin. The automations service refuses a call
to such an action without `allowDestructive`, so the two together keep them out. `list_rule_parts` marks these actions
`ownerOnly`, and `try_rule` takes them, since it does nothing. A refused document is answered with everything wrong in it,
each at its place. No tool deletes a rule, runs one now, or decides an uncertain run. In a choice of an `ask` step
such a step is allowed: the owner sees it and picks it, each time.

The question tools (`ask_owner`, `list_questions`, `withdraw_question`) need automations 1.1.0. Only the owner answers, in
Admin: no tool does, and the service refuses an agent. So an agent may propose there what it may not do itself. The
service gives an agent only its own questions. The same `key` again gives the question asked before; with other words it
is a conflict.

`list_source_items` needs the sync service's admin schema. `get_hub_status` asks the journal (`serviceStates`),
connections, sync and automations in turn. A part that did not answer is null and named in `notKnown`; the tool fails only
when none answered.

`create_memory` and `change_memory` carry out one request as several registered mutations, one after
the other (a memory, then each note, alias, link and reference). Each step is reported with its
action ID, the first refusal stops the rest, and the problem names what was done before it, so that
`undo_memory_change` can take it back. The extra operations (`AddMemoryNote`, `ChangeMemoryNote`,
`RemoveMemoryNote`, `AddMemoryAlias`, `RemoveMemoryAlias`, `LinkMemories`, `UnlinkMemories`,
`AddMemoryReference`, `RemoveMemoryReference`, `ReadMemoryParts`, `FindByAddress`) belong to those two
tools: their
manifest lists all of them.

A web page is kept as a `BOOKMARK`: `create_memory` takes one web address as its reference, writes it as a
browser does, sets `site` to its host, and asks the brain (`FindByAddress`, which needs `brainMemoryAt`)
whether a memory has the page already. If one has, nothing is made and the refusal names it.

`add_coupon`, `list_coupons` and `use_coupon` need the brain's `COUPON` kind and `brainMemories`, and an
Automations whose reminders take `closesItself`. A coupon has one reminder, with the key
`coupon:<memory id>`: `add_coupon` works out its alert days (the first valid day, every Saturday, two days
before the end and the last day, at 09:00, at most 50), and `use_coupon` withdraws it by that key. The same
coupon is the same barcode (without one, the same title) valid at the same time, so a store may print a
barcode again next month. A coupon's operations are its tools' own, even where another tool has the same
mutation: a tool is enabled by its own operation being in the manifest.

Automations replaces a reminder's whole `definition` on an update, so `update_reminder` reads it first (`ReadReminder`),
changes only what was given and sends all of it back. It refuses a reminder that a rule or a service keeps, and one that
is completed or canceled: `newOccurrence`, which would open it again, is never sent.

Each tool's MCP annotations follow the specification's meaning: the reads (`load_mind`,
`read_skill`, `search`, `activity_statistics`, `get_spending`, `get_agenda`,
`list_memories`, `read_memory`, `list_memory_changes`, `review_pile`, `filter_rules`,
`dry_run_proposal`, `get_billing_month`, `list_bills`, `get_bill`, `list_statements`,
`get_statement`, `get_bill_costs`, `list_coupons`, `find_items`, `get_item`,
`list_item_categories`, `list_orders`, `list_kits`, `find_photos`, `get_photo`, `get_weight`, `get_sleep_and_heart`, `get_weather`, `get_food_days`, `find_foods`, `find_media`, `find_anime`,
`find_on_map`, `list_spots`, `find_route`, `spots_near`, `list_rules`, `get_rule`, `get_rule_run`, `list_rule_parts`, `try_rule`, `list_questions`, `browse_files`, `list_source_items`, `list_trip_year`, `list_trails`, `read_trip_plan`, `list_lakes`, `get_hub_status`) are read-only; `set_reminder`, `remember`,
`create_memory`, `add_filter_rule`, `add_coupon`, `add_bill`, `draft_statement`, `add_purchase`, `add_item`,
`add_item_note`, `add_to_kit`, `ask_owner`, `get_upload_url`, `attach_file`, `make_anime_deck`, `add_lap` and `save_spot` only add (not destructive);
`snooze_reminder`, `complete_reminder`, `update_reminder`, `cancel_reminder`, `change_memory`, `delete_memory`, `undo_memory_change`,
`answer_review`, `remove_filter_rule`, `save_guidance`, `use_coupon`, `update_item`, `update_spot`, `merge_spots`, `set_spot_route`, `mark_item_gone`,
`remove_item_entry`, `save_kit`, `move_file`, `save_media`, `save_food`, `save_usual_meal`, `save_meal`, `remove_meal`, `save_rule`, `switch_rule`, `withdraw_question`, `share_page`, `end_share`, `plan_trip`, `save_trip_plan_day`, `draw_trip_plan_day`, `change_trip_plan_places`, `choose_trip_plan_version`, `tick_trip_todo`, `save_lake`, `change_lap` and the other bills tools
change or end what is there (destructive). `set_reminder` and `ask_owner` are idempotent through their key, snooze,
complete, update and cancel through the occurrence token, and `delete_memory`, `undo_memory_change`, `answer_review`
and `remove_filter_rule` because a repeat is refused (the memory is deleted, the action undone, the
proposal decided, the rule gone), as are `mark_item_gone`, `remove_item_entry`, `merge_spots`, `end_share`, `withdraw_question` and `add_lap`; `update_item` and `update_spot` set the same
fields again, `set_spot_route` the same line, `move_file` the same path, `remove_meal` forgets the same meal, `switch_rule` the same state, `draw_trip_plan_day` the same way, `choose_trip_plan_version` the same version, `tick_trip_todo` the same tick and `change_lap` the same answer; `add_coupon` and `use_coupon` do only what is missing; so are the
bills tools idempotent, except `share_statement` (each call makes a new link) and `add_bill` (each call adds a bill). `remember`,
`create_memory`, `change_memory`, `add_filter_rule`, `save_guidance`, `add_purchase`, `add_item`,
`add_item_note`, `save_kit`, `add_to_kit`, `save_spot` (with `isAnother`, each call adds one), `get_upload_url`, `attach_file`, `save_media`, `save_food`, `save_usual_meal`, `save_meal`, `make_anime_deck`, `share_page`, `save_rule`, `plan_trip` and `save_lake` (which may add) and `save_trip_plan_day` and `change_trip_plan_places` (whose version is used up) are not.

To add a tool, write its use case under `src/Application/<Name>/` (a Turnout
pipeline from `Input` to `Reply` or `Problem`, with its feature in `features/`
and its context in `tests/Application/`), one same-named GraphQL operation in
`operations/`, and a class implementing `App\Presentation\Http\Mcp\Tool` in
`src/Presentation/Http/Mcp/Tools/` that names both, with typed schemas and its
effect (`readOnly()`, `destructive()`, `idempotent()`). A tool that must call
more than one mutation also implements `MoreOperations`, naming the others.
Register the class explicitly in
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
the server accepts the configured clients' tokens instead, and needs them: the
client says which agent is calling. Claude's connector uses the `claude` client and its callback
`https://claude.ai/api/mcp/auth_callback`. Register each other agent as one client of its
own, with the exact callback its programs show. Do not guess it.

See the [authorization specification](https://modelcontextprotocol.io/specification/latest/basic/authorization),
[tools specification](https://modelcontextprotocol.io/specification/latest/server/tools)
and [ChatGPT authorization guide](https://developers.openai.com/apps-sdk/build/auth/).
Keep old private routing and metadata together until client and workflow review,
then switch both together with an approved versioned image. Roll back both routes
and the image together. Preserve public MCP, its loaders and the Automations catalog.

A release is a GitHub release `vX.Y.Z` on `main`: it runs the checks (not the mutation tests: those are
for a pull request's changed lines) and publishes `tkotosz/personal-hub-admin-mcp:X.Y.Z`, once. `ServeMcp` tells clients the
server's version: raise it in the same change. Which version runs is decided in personal-hub
(`services/admin-mcp.yaml`).
