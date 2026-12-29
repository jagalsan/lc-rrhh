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

## D8. Holidays 2026 and 2027 seed
National: 1 Jan, 6 Jan, 26 Mar (Good Friday), 1 May, 12 Oct, 1 Nov, 6 Dec, 8 Dec, 25 Dec. Andalucía: 1 Mar (Día de Andalucía moved from Sunday 28 Feb), 25 Mar (Maundy Thursday), 16 Aug (Monday after the Assumption). Local Roquetas de Mar: 26 Jul and 7 Oct (BOJA no. 210, 29/10/2026). Reviewable from the admin panel once built; check against BOE/BOJA before relying on them.

## D9. Shared presentation shell imports `Identity\Domain\User`
The HTTP shell (`Route`, `View`, `Kernel`) needs the signed-in user. Accepted coupling in `Presentation` only; `Domain` and `Application` stay clean.

## D10. Brand
Extracted from the site's Elementor kit: accent `#FF3D00`, primary `#982000`, secondary `#3ED181`, ink `#000/#1C1C1C`, greys `#EEEEEE/#D9D9D9`, DM Sans, pill buttons (999px), cards 14px. Fonts are self-hosted (no third-party requests). `#FF3D00` on white does not reach AA for text, so text and buttons use `#1C1C1C`/`#982000`; the accent is reserved for large surfaces with black text.

## D11. Dev tooling
PHP-CS-Fixer (`@PSR12`) instead of Pint, because Pint 1.2x needs PHP 8.3 while `composer.json` targets 8.1. CI runs on PHP 8.3 for checks and builds the deploy artefact on PHP 8.1 so `vendor/` matches production.

## D12. Vacation entitlement proration
2.5 natural days per month (annual days / 12). A partial month counts by its days; the result is rounded up to the half day. Absences are attributed to the year in which they start, so a range crossing New Year consumes the first year. No carry-over between years.

## D13. Bereavement and similar permits
`absence_types.requires_kinship` makes the request ask for kinship and travel. `BereavementRules` gives the maximum working days (10 for spouse or first degree, 3 or 5 with travel for others). `max_days_per_request` and `annual_limit_days` are editable per type. The 4-week start deadline is shown as a notice, not enforced, because the date of the event is not stored.

## D14. Privacy of absence types
`absence_types.hidden_from_peers` marks sensitive types. Employees see "Ausente" and a neutral colour for other people's absences of those types; the type filter of the calendar also cannot be used to find them. Admins and the owner see everything.

## D15. Time entries
Every clock event, approval and correction writes an audit line in the same transaction (`AuditedEntryWriter`). Employees cannot edit entries: they propose a correction (`time_entry_corrections`, applied only when an admin approves, audited with the employee reason) and omissions go through "Registrar jornada pasada" (status `pending_approval`, no effect on totals until approved) and admins correct existing entries with a mandatory reason. Open entries over 16 hours are flagged, never closed automatically.

## D16. Auth links
Tokens are 32 random bytes in hex, stored as SHA-256. Resending a first-access link or an admin reset marks earlier unused tokens as used, so only the newest works. Who sent a link and when is kept in `auth_tokens.created_by/created_at` and `email_log`; tokens and passwords are never logged. Password-reset requests are limited to 3 per 15 minutes per account and always answer the same text.

## D17. Emails are plain text
Plain-text messages keep deliverability simple and avoid HTML template maintenance. A delivery failure is logged in `email_log` and never blocks the action that triggered it.

## D18. Backups
The dump is generated in PHP (no `mysqldump` on shared hosting) and compressed with gzip. Retention of backups (14) is independent of the 4-year retention of time records, which live in the database and are never purged by any job.

## D19. Content Security Policy
`style-src` allows `'unsafe-inline'` because FullCalendar injects inline styles. Scripts are restricted to the own origin.

## D20. Holidays 2026
Source: Decreto 101/2025 (Andalucía) and BOJA 14/10/2025 (local, Roquetas de Mar: 27 July and 7 October). Andalucía substitutes 1 November and 6 December (Sundays) with Monday 2 November and Monday 7 December. Almería capital has different local holidays (24 June and 29 August 2026); add them in the admin panel only if the workplace is there.
