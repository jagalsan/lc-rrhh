# Architecture and product decisions

## D1. Custom micro-structure instead of Laravel
Context: the brief allows Laravel but demands a framework-free `Domain`, hand-wired DI and hosting without SSH.
Decision: small custom front controller, router and composition root; only `vlucas/phpdotenv` at runtime.
Discarded: Laravel. Its benefits (mailer, queue, validation) are small for this scope, and `vendor/` size and Eloquent pull business rules towards models. PHPMailer will be added in M5 behind a `Mailer` interface.

## D2. Instants stored in UTC
Context: times are shown in Europe/Madrid, which has two ambiguous hours at the autumn DST change.
Decision: `DATETIME` columns hold UTC (connection `time_zone = '+00:00'`), `work_date` holds the local date. Conversion lives in `DatabaseTime`.
Discarded: storing local time (ambiguous and error-prone for a legal record).

## D3. Migrations: numbered SQL files plus a PHP seeder for users
Decision: `database/migrations/NNN_*.sql` are tracked in `schema_migrations` and written with `IF NOT EXISTS`. `database/seed.sql` uses `INSERT IGNORE` and runs on every migration. Initial users are created by `InitialUsersSeeder` because they need a password hash.
`ADMIN_INITIAL_PASSWORD` is required only when `lc.alberto` does not exist yet; later runs do not need it and never reset the account.
Without SSH, CI calls `POST /_migrate` with `X-Migrate-Token` and sends the initial password in the body over HTTPS (the secret lives in GitHub Secrets, not on the server). The route returns 404 for a wrong or empty token.

## D4. Session invalidation via `users.session_version`
Context: changing a password must close the person's other sessions, with PHP file sessions.
Decision: the session stores the version it was created with; changing the password increments it and the change-password request adopts the new one. Any other session no longer matches and is signed out. Added column not in the minimal data model.

## D5. Login throttling
5 failed attempts per username or 20 per IP within 15 minutes block login for the rest of the window. A successful login clears that username's failures. Attempts (with IP) are in `login_attempts`; this is separate from time entries, where no IP is stored.

## D6. Login responses do not reveal accounts
Unknown, inactive and password-less accounts all produce the same message, and a hash is computed for unknown users to equalise timing.

## D7. Audit table protection
There is no repository method that updates or deletes `time_entry_audit`. Foreign keys are `RESTRICT`. DB triggers were not used because shared hosting often denies `TRIGGER`. If the hosting allows it, create a DB user without UPDATE/DELETE on that table.

## D8. Holidays 2027 seed
National: 1 Jan, 6 Jan, 26 Mar (Good Friday), 1 May, 12 Oct, 1 Nov, 6 Dec, 8 Dec, 25 Dec. Andalucía: 1 Mar (Día de Andalucía moved from Sunday 28 Feb), 25 Mar (Maundy Thursday), 16 Aug (Monday after the Assumption). Local Roquetas de Mar: 26 Jul and 7 Oct (BOJA no. 210, 29/10/2026). Reviewable from the admin panel once built; check against BOE/BOJA before relying on them.

## D9. Shared presentation shell imports `Identity\Domain\User`
The HTTP shell (`Route`, `View`, `Kernel`) needs the signed-in user. Accepted coupling in `Presentation` only; `Domain` and `Application` stay clean.

## D10. Brand
Extracted from the site's Elementor kit: accent `#FF3D00`, primary `#982000`, secondary `#3ED181`, ink `#000/#1C1C1C`, greys `#EEEEEE/#D9D9D9`, DM Sans, pill buttons (999px), cards 14px. Fonts are self-hosted (no third-party requests). `#FF3D00` on white does not reach AA for text, so text and buttons use `#1C1C1C`/`#982000`; the accent is reserved for large surfaces with black text.

## D11. Dev tooling
PHP-CS-Fixer (`@PSR12`) instead of Pint, because Pint 1.2x needs PHP 8.3 while `composer.json` targets 8.1. CI runs on PHP 8.3 for checks and builds the deploy artefact on PHP 8.1 so `vendor/` matches production.
