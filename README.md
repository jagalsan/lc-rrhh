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
`php bin/migrate.php` creates `lc.alberto` (admin, partner) with the password from `ADMIN_INITIAL_PASSWORD`; he must change it at first login. `lc.bruno`, `lc.elena` and `lc.chenoa` have no password: an admin sends each a first-access link (planned, M5). Set their real emails with `INITIAL_EMAIL_*` before migrating or in the admin panel. If `ADMIN_INITIAL_PASSWORD` is missing when Alberto has to be created, the migration stops with an explicit message.

## Deployment
Two permanent branches: `develop` deploys to https://rrhhstaging.lacocherastudio.com and `main` to https://rrhh.lacocherastudio.com. Work enters `develop` by PR and `develop` reaches `main` by PR. `.github/workflows/deploy.yml` runs lint, PHPStan, tests and the coverage gate, then builds `vendor/` with `--no-dev`, uploads by FTPS and runs the migrations. It can be launched by hand (`workflow_dispatch`) on any ref to redeploy an older commit.

### Hosting layout
`public/` is the only web root. Where the document root cannot be changed, the workflow uploads `public/` to `FTP_PUBLIC_DIR` (for example `public_html`) and everything else to `FTP_APP_DIR`, the directory that contains `public_html`. `public/index.php` finds the app through `dirname(__DIR__)`, which works in both layouts. Create `.env` by hand once in `FTP_APP_DIR` on each server; the workflow never uploads or deletes it.

### GitHub Secrets (create them in the `production` and `staging` environments)
| Secret | Meaning |
|---|---|
| `FTP_SERVER` | FTPS host |
| `FTP_USERNAME` / `FTP_PASSWORD` | FTP account of that environment |
| `FTP_APP_DIR` | Server directory for the application, with trailing slash |
| `FTP_PUBLIC_DIR` | Server directory of the web root (e.g. `public_html/`) |
| `APP_URL` | Base URL, no trailing slash |
| `MIGRATE_TOKEN` | Same value as `MIGRATE_TOKEN` in that server's `.env` |
| `ADMIN_INITIAL_PASSWORD` | Initial password for `lc.alberto` (>= 12 chars) |

Protect `main` in GitHub (Settings, Branches): require a pull request and the `Lint, static analysis and tests` check.

## Backups and restore
Planned for M5: a cron script dumping the database gzipped into `storage/backups/` keeping the last 14. Restore will be `gunzip -c storage/backups/<file>.sql.gz | mysql -u USER -p DBNAME`.

## Email DNS (SPF, DKIM, DMARC)
Planned for M5 together with the mailer; the DNS records to create for rrhh@lacocherastudio.com will be documented here.
