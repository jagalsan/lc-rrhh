# La Cochera Horarios

Time register, absences and team calendar for La Cochera Studio. See `CLAUDE.md` for architecture and `docs/` for decisions and legal coverage.

## Local setup
```bash
composer install
cp .env.example .env     # fill DB_*, ADMIN_INITIAL_PASSWORD (>= 12 chars), optional INITIAL_EMAIL_*
php bin/migrate.php      # creates tables, seed data and the four initial users
php -S 127.0.0.1:8080 -t public
```
Run checks: `composer test`, `composer analyse`, `composer format:check`. Integration tests need an empty throwaway database named in `TEST_DB_NAME` (its tables are dropped on every run).

## Environment variables
See `.env.example`. `.env` lives in the project root, outside `public/`, and is never committed.

## Creating the first admin
`php bin/migrate.php` creates `lc.alberto` (admin, partner) with the password from `ADMIN_INITIAL_PASSWORD`; he must change it at first login and then accept the privacy notice. `lc.bruno`, `lc.elena` and `lc.chenoa` have no password: an admin opens the person in *Admin > Personas* and presses **Enviar enlace de primer acceso** (valid 7 days, single use, resending revokes the previous one). Set their real emails with `INITIAL_EMAIL_*` before migrating or edit them in the admin panel. If `ADMIN_INITIAL_PASSWORD` is missing when Alberto has to be created, the migration stops with an explicit message.

In local development, with `APP_ENV=local` and no `MAIL_HOST`, emails are appended to `storage/logs/mail.log` instead of being sent.

## Deployment
Two permanent branches: `develop` deploys to the staging site and `main` to production. Work enters `develop` by PR and `develop` reaches `main` by PR. `.github/workflows/deploy.yml` runs lint, PHPStan, tests and the coverage gate, then builds `vendor/` with `--no-dev`, uploads by FTPS and runs the migrations through `POST /_migrate`. It can be launched by hand (`workflow_dispatch`) on any ref to redeploy an older commit.

### Hosting layout (Hostinger)
Only `public/` may be the web root. The recommended layout keeps the application above the document root:

1. In hPanel create the subdomain with the custom folder `lctime/public` (so its document root is `public_html/lctime/public`).
2. Create an FTP account whose directory is `/public_html`. Hostinger usernames carry the account prefix: `u523622738.lctimeuser`.
3. The FTP account also sees the WordPress files of the main domain, so the workflow only writes inside `FTP_APP_DIR` and `FTP_PUBLIC_DIR`; never set either to `/`.
4. Upload is split in two steps: everything except `public/` goes to `FTP_APP_DIR`; `public/` goes to `FTP_PUBLIC_DIR`. `public/index.php` finds the app through `dirname(__DIR__)`.
5. Create `.env` by hand once in `FTP_APP_DIR` (`public_html/lctime/.env`). The workflow never uploads or deletes it. Create the MySQL database and user in hPanel.
6. The hosting certificate does not match the FTP IP address, so the workflow uses FTPS with `security: loose`. Use the hostname instead of the IP if the host offers a valid certificate for it.

Example values for the staging environment: `FTP_SERVER=145.79.20.144`, `FTP_USERNAME=u523622738.lctimeuser`, `FTP_APP_DIR=lctime/`, `FTP_PUBLIC_DIR=lctime/public/`, `APP_URL=https://lctime.lacocherastudio.com`.

### GitHub Secrets (create them in the `production` and `staging` environments)
| Secret | Meaning |
|---|---|
| `FTP_SERVER` | FTPS host |
| `FTP_USERNAME` / `FTP_PASSWORD` | FTP account of that environment |
| `FTP_APP_DIR` | Server directory for the application, with trailing slash |
| `FTP_PUBLIC_DIR` | Server directory of the web root, with trailing slash |
| `APP_URL` | Base URL, no trailing slash |
| `MIGRATE_TOKEN` | Same value as `MIGRATE_TOKEN` in that server's `.env` |
| `ADMIN_INITIAL_PASSWORD` | Initial password for `lc.alberto` (>= 12 chars) |

Protect `main` in GitHub (Settings, Branches): require a pull request and the `Lint, static analysis and tests` check.

## Backups and restore
`php bin/backup.php` writes a gzip SQL dump to `BACKUP_DIR` (default `storage/backups/`, outside the web root and denied by `.htaccess`) and keeps the latest 14. Schedule it in the hosting cron, for example daily at 03:00:

```
0 3 * * * /usr/bin/php /home/USER/domains/lacocherastudio.com/public_html/lctime/bin/backup.php
```

## Notifications
`php bin/notify.php` runs the automatic checks (missing clock-in and entries left open) and creates in-app notifications plus optional emails. Schedule it in the hosting cron, for example every 30 minutes:

```
*/30 * * * * /usr/bin/php /home/USER/domains/lacocherastudio.com/public_html/lctime/bin/notify.php
```

Thresholds and the email switch are managed in Administración → Configuración.

Restore a backup (this replaces every table in the dump):

```bash
gunzip -c storage/backups/lc-horarios-YYYYMMDD-HHMMSS.sql.gz | mysql -u USER -p DBNAME
```

Records of working time must be kept at least 4 years, so also copy the backups off the server periodically.

## Email: SMTP, SPF, DKIM and DMARC
All emails are sent from `rrhh@lacocherastudio.com` through the SMTP server configured in `.env` (`MAIL_*`). Every attempt is stored in the `email_log` table. Create these DNS records for `lacocherastudio.com` so messages do not end up in spam (use the values your mail provider gives you):

| Type | Name | Value |
|---|---|---|
| TXT (SPF) | `@` | `v=spf1 include:<your SMTP provider's SPF domain> ~all` (one single SPF record per domain; merge it with the existing one) |
| TXT or CNAME (DKIM) | `<selector>._domainkey` | public key or CNAME target supplied by the provider, after enabling DKIM for the domain |
| TXT (DMARC) | `_dmarc` | `v=DMARC1; p=none; rua=mailto:rrhh@lacocherastudio.com; adkim=s; aspf=s` |

Start DMARC with `p=none`, read the aggregate reports for a couple of weeks, then move to `p=quarantine`. Check the result by sending a test message to a mailbox that shows the original headers (`spf=pass`, `dkim=pass`, `dmarc=pass`).

<!-- redeploy staging -->
