# La Cochera Horarios

Internal web app for La Cochera Studio (Almería, Spain): working-time register (art. 34.9 ET), absence requests/approvals and a shared team calendar. UI and emails in Spanish (es-ES, dd/mm/aaaa, 24 h, Europe/Madrid, weeks start Monday). Code, tables and commits in English.

Target hosting: shared Apache + mod_rewrite, PHP >= 8.1, MySQL/MariaDB. No root, no Node, no Docker, no daemons. `vendor/` is built in CI and uploaded. Periodic work = PHP script run by hosting cron.

## Commands
- Install: `composer install`
- Tests: `composer test` (unit + architecture + integration; integration needs `TEST_DB_NAME` in `.env`, otherwise skipped)
- Static analysis (PHPStan level 8): `composer analyse`
- Format: `composer format` (check only: `composer format:check`)
- Coverage gate (Domain + Application >= 80 %): `vendor/bin/phpunit --coverage-clover coverage/clover.xml && php tools/check-coverage.php`
- Migrate: `php bin/migrate.php` (migrations + `database/seed.sql` + initial users). Remote without SSH: `POST /_migrate` with header `X-Migrate-Token`.
- Local server: `php -S 127.0.0.1:8080 -t public`

Run tests, PHPStan and format before every commit.

## Layers and dependency rule (dependencies point inward)
`src/<Module>/{Domain,Application,Infrastructure,Presentation}`
- `Domain`: entities, value objects, pure rules, repository/service interfaces, domain exceptions. Imports only `Domain` and PHP built-ins. No framework, no PDO.
- `Application`: one class per use case (`LogIn`, `ChangePassword`, ...). Imports `Domain` and `Application` only.
- `Infrastructure`: PDO repositories, mailer, system clock. Implements Domain interfaces.
- `Presentation`: controllers (HTTP in, use case, HTTP out), views in `templates/`. No business rules.
- `src/Bootstrap`: composition root (`Application` wires dependencies by hand, `Kernel` routes and applies access control).
- Enforced by `tests/Architecture/LayerDependencyTest.php`: the build fails if `Domain`/`Application` import anything else.

Modules: `Identity` (done: login, password, sessions), `TimeTracking`, `Absences`, `Calendar`, `Projects` (client/project hour imputation, billable flags, profitability and capacity reports), `Shared` (Clock, config, DB, HTTP plumbing). A new module must not require changes in existing ones.

## Conventions
- `declare(strict_types=1)`, typed params and returns everywhere, PSR-12.
- Domain exceptions extend `Shared\Domain\DomainException`; never return `false`/`null` to signal errors.
- Core rules are pure functions over immutable value objects. Time always comes from the `Clock` interface (server time is the only truth for clock-ins). Instants are stored in UTC (`DatabaseTime`).
- PDO prepared statements only. Every output escaped with `$this->e()`. Every POST carries the CSRF field (`$this->csrfField()`), checked centrally in `Kernel`.
- Permissions are enforced in `Kernel` (`Access`) and in use cases, never only by hiding buttons.
- Comments only for the non-obvious why (e.g. legal basis).
- Non-obvious decisions go in `docs/decisions.md`; legal coverage in `docs/legal.md`.

## Never touch
- Migrations already applied anywhere: add a new numbered file instead.
- `time_entry_audit`: insert-only. No UPDATE/DELETE code, no cleanup job. Retention is 4 years minimum.
- `.env` and secrets: never read, print or commit. `.claude/settings.json` denies reading them.
- No diagnosis or medical documents for sick leave. No geolocation or IP in time entries.

## Branching
`main` = production, `develop` = staging. Short feature branches into `develop` by PR; `develop` into `main` by PR. Small commits, English messages.

## Status
Iteration 1 is feature complete: M1 base and login, M2 time tracking and audit, M3 absences and balances, M4 calendar and admin panel, M5 exports (CSV/PDF), emails (absence notices, first-access and reset links), backups, privacy notice. Iteration 2 adds project time imputation (`time_allocations`), billable/non-billable split, admin profitability (project rate vs `users.hourly_cost_cents`, admin-only money) and weekly capacity. Not built: TOTP (`users.totp_secret` is ready).

Cross-module rules: `Identity` is the base module and may be imported by the others. `TimeTracking` never imports `Absences`; `Bootstrap/AbsenceBackedNonWorkingDays` adapts holidays and absences to its `NonWorkingDays` port. `Calendar` reads absences through its own `CalendarQueries`.

Tests: `tests/Unit` (no DB, fakes in `tests/Support`), `tests/Integration` (MariaDB/MySQL via `TEST_DB_NAME`, drops all tables in that database), `tests/EndToEnd` (starts `php -S` against the test database), `tests/Architecture`.
