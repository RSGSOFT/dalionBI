# DALION BI

Data warehouse for 1C "ДАЛИОН: Управление магазином.ПРО" (8.3.15, config 2.0.16.01). It pulls data from
1C over OData on a schedule, stores it in typed tables, and gives Claude read-only analytics over MCP.

Stack: PHP 8.2, Laravel 12, Livewire 3, Tailwind 4, SQLite now, PostgreSQL recommended for real data.
Runs in OSPanel 6.3 on Windows; the site name is in `.osp/project.ini`.

## Rules from the owner (RSG)

- Before writing or changing code, or running a build: say how you understood the task, as a question, and
  wait for a clear yes. This applies to small changes too.
- 1C is read only. `ODataClient` sends GET requests only; never add POST, PATCH or DELETE.
- MCP is for analytics only. It must never start loads or change schedules or settings.
- 1C and admin credentials live only in `.env`. Never print, log or commit them.
- Do not use `$metadata`; use the OData service root for the object list.
- Objects are grouped by the text before the first `_` in `atom:title`; each group is a side menu item.
- The panel interface is in Russian.

## Commands

```
php artisan migrate
php artisan dalion:objects     # list published OData objects
php artisan dalion:sample      # 100 newest records per object, then the records they refer to
php artisan dalion:work        # run queued and due loads now
php artisan dalion:mcp         # MCP over stdio for Claude Desktop
php artisan test
npm run build                  # needed after changing Tailwind classes; run npm install first
vendor/bin/pint --dirty
```

Fake 1C for local work (login `odata`, password is in the file; set the address in `.env`):

```
php -S 127.0.0.1:8099 tests/Support/fake-odata.php
DALION_ODATA_URL=http://127.0.0.1:8099/odata/standard.odata
```

## Where things are

| Path | Purpose |
|---|---|
| `config/dalion.php` | Settings read from `.env`, recommended object set |
| `config/dalion_objects.php` | Map: OData object and field to table and column (63 objects, 119 tables) |
| `config/dalion_morphs.php` | OData type name to model, for references of several types |
| `database/migrations/2026_12_23_000001_*` | System tables: `sync_objects`, `sync_runs`, `raw_records`, `app_settings`, `mcp_*` |
| `database/migrations/2026_12_23_1*` | One migration per 1C object |
| `app/Models/Dalion/{Catalog,Document,Register}` | Read-only models with relations |
| `app/Services/Dalion` | `ODataClient`, `Registry` (object list), `Importer`, `Writer`, `Worker`, `Relations` |
| `app/Services/Mcp` | `Server` (JSON-RPC), `Tools`, `SqlGuard` |
| `app/Livewire`, `resources/views/livewire` | Panel pages |

The object map, migrations and models were generated from the 1C configuration dump, but the generator is not in
this repository. To add a field, edit all of these: a new migration, `config/dalion_objects.php`, and the model
if the field is a reference. Do not edit a migration that has already been run.

## Data model

- Prefixes: `cat_` catalogues, `doc_` documents, `reg_` registers. Line tables: `<parent>_<section>`, key
  `(parent_uuid, line_no)`, with a real foreign key to the parent.
- Other references have no database foreign key on purpose: 1C can keep references to removed records, and loads
  run in any order. The "Связи" page and `Relations::check()` show records that are missing.
- `missing_since` is set when a record is no longer in 1C. Records are never deleted for that reason.
- Till receipts are a catalogue in DALION: `cat_receipts` (dated by `close_date`).
- Revenue, cost and margin come from `reg_sales`; returns are already negative there. Do not also add
  `cat_receipts` or `doc_shift_reports`: they describe the same sales.
- In documents count only `posted = true` and `is_deleted = false`.
- Objects without their own table are kept as JSON in `raw_records`.
- Not loaded on purpose: passwords, passport data, contact details of employees and loyalty clients.

## How loading works

- `kind` in the map: `ref` (paged by `Ref_Key`, upsert), `period` (register movements, each date range replaced
  whole), `full` (whole table replaced), `balance` (daily snapshot by `snapshot_date`).
- Run modes: `sample`, `full`, `history`, `reload`, `quick`, `recent`, `snapshot`. Dated objects run every 20 minutes:
  `quick` reads from the day of the newest stored record (usually one day), and once a day after 02:00 `recent` reads the last `recent_days`.
- `ODataClient` rests after each request, and `Importer` grows or shrinks requests by answer time (`pause_ms`,
  `fast_ms`, `slow_ms` in `config/dalion.php`). Do not add parallel requests to 1C.
- The first load: `history_done_at` is empty until the first full
  load; until then a table may hold only the 100-record sample.
- `dalion:work` does all loading. A lock in `app_settings` allows one worker at a time. Each run saves a cursor and
  continues from it after a failure.
- The Laravel scheduler starts `dalion:work` every minute; load times are set per object in the panel.
- An empty answer from 1C never replaces existing register data (`guardEmpty`).

## Traps

- Panel actions go to `/livewire/update`. `AdminOnly` must stay in `Livewire::addPersistentMiddleware`, or they
  work without a login. A test covers this.
- Code must work on SQLite and PostgreSQL. SQLite ignores column lengths and does not lowercase Cyrillic, so
  check on PostgreSQL before relying on either.
- OData drops or adds `_Key` depending on how many types a field allows; `Writer::pick()` handles both.
- Use `config('dalion...')`, not `env()`, outside `config/`.
- `public/build` is not in git: run `npm run build` on every new machine.
- After publishing a new Livewire version run `php artisan livewire:publish --assets`.

## Not verified or not done yet

Remove a line when it is done.

- The system has only been run against the fake 1C, on PHP 8.3. Against the real 1C, first check
  `/$count`, `<register>_RecordType` and `<register>/Balance()`; "1С не вернула поля" in the load log means the live
  configuration differs from the map.
- First start: set `ADMIN_PASSWORD` in `.env`, then `migrate`, `dalion:sample`.
- Scheduler in OSPanel: `.osp/tasks.ini` is not created. Planned line, under the section name from `project.ini`:
  `Laravel = * * * * * * * cmd.exe /c "osp project {host} & php artisan schedule:run"`, then restart OSPanel.
- Move to PostgreSQL before loading real history.
- The 1C address uses plain HTTP over the internet: switch to HTTPS or a VPN, and use a read-only 1C user.
- BI dashboard with charts in the panel.
