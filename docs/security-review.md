# Basic security review (iteration 1)

| Area | What is in place | Where to look |
|---|---|---|
| SQL injection | Every query uses PDO prepared statements; the only interpolated fragments are fixed column names or integer-formatted `LIMIT`/`OFFSET` | `src/*/Infrastructure` |
| XSS | All template output goes through `View::e()`; CSP restricts scripts to the own origin | `templates/`, `Kernel::SECURITY_HEADERS` |
| CSRF | Every POST needs the session token, checked centrally before the handler runs; sessions use `SameSite=Lax` | `Kernel::dispatch`, `Csrf` |
| Sessions | `HttpOnly`, `SameSite=Lax`, `Secure` outside local, ID regenerated on login, idle timeout, strict mode, other sessions closed on password change | `Session`, `SessionAuthenticator` |
| Authentication | Argon2id (bcrypt fallback), minimum 12 characters, throttling per user and per IP, identical error for unknown, inactive and password-less accounts | `LogIn`, `NativePasswordHasher` |
| Access control | Role checks in `Kernel` (`Access`) and in the use cases (`User::assertAdmin`, ownership checks) | `Kernel`, `Application` classes |
| Secrets | `.env` outside `public/`, never uploaded by CI; tokens stored hashed | `.gitignore`, `deploy.yml` |
| Data minimisation | No IP or geolocation in time entries; no diagnosis for sick leave | schema, `docs/legal.md` |
| CSV export | Cells starting with `=`, `+`, `-`, `@` are neutralised | `CsvTimeReportWriter` |
| Migration endpoint | `POST /_migrate` only, constant-time token comparison, 404 when the token is empty or wrong | `MigrateController` |

Known limits: no TOTP yet; `style-src 'unsafe-inline'` (FullCalendar); login attempt IPs come from `REMOTE_ADDR` and are not de-duplicated behind a proxy.
