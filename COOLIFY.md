# Deploying monica-prm on Coolify

This repository ships a production `Dockerfile` (repo root) that Coolify can build directly.
It runs Apache + PHP 8.3, compiles the Vue frontend, and runs migrations on boot.

## What the image does

- Serves `public/` on port **80**
- Health endpoint: `/up`
- On boot: prepares `storage/`, waits for the database, runs `php artisan monica:setup --force --skip-docs` (migrations + caches), starts the scheduler
- Refuses to start in production without an `APP_KEY`

## 1. Create the application in Coolify

1. **New Resource → Application → Public Repository**
2. Repository: `banksdada/monica-prm`, branch `main`
3. **Build Pack**: `Dockerfile`
4. **Dockerfile Location**: `/Dockerfile`
5. **Base Directory**: `/`
6. **Ports Exposes**: `80`
7. **Health Check Path**: `/up`

## 2. Add a database

Add a **MySQL 8** (or PostgreSQL 15) resource in the same project, then use its
connection values below. Optionally add **Redis** and set `REDIS_HOST`.

## 3. Environment variables

A paste-ready template is in `docker/coolify.env.example`.

Generate a key once:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

| Variable                                                                                       | Required    | Value                                                                          |
| ---------------------------------------------------------------------------------------------- | ----------- | ------------------------------------------------------------------------------ |
| `APP_KEY`                                                                                      | yes         | the generated `base64:...` key                                                 |
| `APP_URL`                                                                                      | yes         | `https://crm.yourdomain.com`                                                   |
| `APP_ENV`                                                                                      | yes         | `production`                                                                   |
| `APP_DEBUG`                                                                                    | yes         | `false`                                                                        |
| `DB_CONNECTION`                                                                                | yes         | `mysql` (or `pgsql`)                                                           |
| `DB_HOST`                                                                                      | yes         | database host from Coolify                                                     |
| `DB_PORT`                                                                                      | yes         | `3306` (or `5432`)                                                             |
| `DB_DATABASE`                                                                                  | yes         | database name                                                                  |
| `DB_USERNAME`                                                                                  | yes         | database user                                                                  |
| `DB_PASSWORD`                                                                                  | yes         | database password                                                              |
| `SESSION_DRIVER`                                                                               | recommended | `database`                                                                     |
| `CACHE_STORE`                                                                                  | recommended | `database`                                                                     |
| `QUEUE_CONNECTION`                                                                             | recommended | `database`                                                                     |
| `LOG_CHANNEL`                                                                                  | recommended | `stderr`                                                                       |
| `SCOUT_DRIVER`                                                                                 | recommended | `database`                                                                     |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | for email   | your mail provider                                                             |
| `DEAL_ROTTING_DAYS`                                                                            | optional    | days without activity before an open deal is flagged as rotting (default `14`) |

### Security variables (see `global_test.md`)

| Variable                | Value                               | Why                                                       |
| ----------------------- | ----------------------------------- | --------------------------------------------------------- |
| `APP_DEBUG`             | `false`                             | no stack traces to visitors                               |
| `SESSION_SECURE_COOKIE` | `true`                              | cookies only over HTTPS                                   |
| `SESSION_HTTP_ONLY`     | `true` (default)                    | no JS access to the session cookie                        |
| `SESSION_SAME_SITE`     | `lax` (or `none` for iframe embeds) | CSRF / embed                                              |
| `APP_FORCE_URL`         | `true`                              | always generate HTTPS URLs behind Coolify's proxy         |
| `APP_TRUSTED_PROXIES`   | `*`                                 | trust Coolify's proxy headers (HTTPS detection, real IPs) |
| `CORS_ALLOWED_ORIGINS`  | your app/website origins            | restricts API CORS (default `*`)                          |
| `EMBED_ALLOWED_ORIGINS` | origins allowed to iframe the CRM   | see `docs/embedding.md`                                   |
| `SENTRY_DSN`            | optional                            | error tracking                                            |

## 4. Persistent storage

Mount a volume at:

```
/var/www/html/storage
```

This keeps uploads, logs, sessions (if file-based) and a SQLite database (if used) across deploys.

## 5. Background jobs

- `ENABLE_SCHEDULER=true` (default): runs `schedule:run` every minute inside the container.
- `ENABLE_QUEUE_WORKER=true`: also runs a queue worker in the container (fine for small installs).

For production, prefer a second Coolify application from the same image with the start
command:

```bash
php artisan queue:work --sleep=10 --timeout=0 --tries=3 --queue=high,default,low
```

The queue is required for webhook deliveries and email notifications.

## 6. First deploy

1. Deploy. Migrations run automatically (`RUN_MIGRATIONS=true`).
2. Open `https://crm.yourdomain.com` and create the first account.
3. Enable two-factor authentication on the admin account (Profile → Two factor authentication).
4. Check `https://crm.yourdomain.com/up` returns OK.

## 7. Backups

In Coolify, enable scheduled backups for the database (daily), store them off-server
(S3-compatible), and back up the `storage` volume too. Test a restore into a scratch
database before relying on it.

## 8. Updates

Push to `main` and let Coolify redeploy. Migrations run on boot.

## Pre-launch checklist (`global_test.md`)

Already handled by the app or this image:

- [x] Debug off in production (`APP_DEBUG=false` default)
- [x] Rate limiting: API 60/min per user or IP, login and 2FA 5/min (`AppServiceProvider`, `FortifyServiceProvider`)
- [x] Two-factor authentication available (Fortify)
- [x] Error logging to stderr, Sentry supported (`SENTRY_DSN`)
- [x] Maintenance mode (`php artisan down` / `up`, or Coolify's)
- [x] Embed origin control (X-Frame-Options / CSP frame-ancestors)
- [x] API tokens with per-token abilities (read/write)

To do manually after deploy:

- [ ] HTTPS certificate and HSTS: enable in Coolify/Traefik, verify with `curl -I`
- [ ] Secure cookies verified in the browser (DevTools → Application → Cookies)
- [ ] 2FA enabled for the admin account
- [ ] SPF, DKIM, DMARC records for the sending domain
- [ ] Backups enabled and a restore test done
- [ ] Dependency scan: `composer audit`
- [ ] Custom 404/500 pages checked (Monica ships its own error pages)
- [ ] Attack surface review of the new `/api` endpoints before exposing them publicly

## Deploy checklist

1. Database resource created and its env vars copied into the app.
2. `docker/coolify.env.example` pasted and filled in (at least `APP_KEY`, `APP_URL`, `DB_*`, `APP_TRUSTED_PROXIES=*`).
3. Persistent volume mounted at `/var/www/html/storage`.
4. Deploy succeeds, `/up` returns `200`.
5. Register the first account, enable 2FA.
6. Queue worker running (webhooks / emails), scheduler enabled.
7. Backups configured and a restore test done.
8. `curl -I https://your-domain` shows HTTPS, HSTS and secure cookies.

## Troubleshooting

- **Container restarts with `APP_KEY is not set`**: add `APP_KEY` in Coolify (generate with `php artisan key:generate --show` or `php -r "echo 'base64:'.base64_encode(random_bytes(32));"`).
- **`/up` fails or 500 on boot**: check the deploy logs. Usually the database is unreachable (`waitfordb` fails) or `storage/` is not writable (the entrypoint fixes ownership when the volume is mounted).
- **Login loops or http URLs behind HTTPS**: set `APP_TRUSTED_PROXIES=*` and `APP_FORCE_URL=true`.
- **Assets missing**: the image builds them with Vite; a failed `yarn run build` fails the image build.
- **Webhooks or emails not sent**: the queue worker is not running (`ENABLE_QUEUE_WORKER=true` or a separate worker).
