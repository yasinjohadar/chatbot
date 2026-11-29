# Docker for Coolify deploy — design

## Context
The ChatBot app (Laravel 12, React + Inertia + Vite, WhatsApp auto-responder, backups, RAG knowledge sync) needs to run in production on Coolify, following current recommended practice (PHP version, queues, scheduler, assets). Today there are no Docker files at all, queues run on `database`, and only `whatsapp,default` are worked in dev. The `storage-sync` queue is never consumed.

## Decisions made with the user
- **MySQL and Redis**: separate Coolify Database Resources (Coolify does their backups and monitoring). Our compose holds only the app.
- **Base image**: `serversideup/php:8.4-fpm-nginx` (Debian). Non-root, OPcache tuned, healthchecks, AUTORUN for migrations.
- **Queues**: move queue, cache and session to Redis, and run them with **Laravel Horizon**.

## Approaches considered
1. serversideup fpm-nginx: **picked**. Built for Laravel and named in Coolify's docs, so the least custom code.
2. FrankenPHP: rejected. Its HTTPS duplicates Traefik, and the real speed-up needs Octane, which is risky for existing code that keeps state.
3. Hand-rolled php-fpm + nginx + supervisor: rejected. It rebuilds what option 1 already gives, with more upkeep.

## Things found in the code that shape the build
- `vite.config.ts` aliases `ziggy-js` to `vendor/tightenco/ziggy`, so the Node build stage needs the Composer vendor dir first.
- `BackupService` calls `mysqldump`/`mysql` via `exec`, so the image needs `default-mysql-client` (MariaDB client). It also uses ZipArchive and GD.
- Queues used: `whatsapp` (webhook, auto-reply, staff detection), `default` (knowledge sync, media jobs), `storage-sync` (`config/storage.php` `sync_queue`).
- Scheduler: `backup:run-scheduled` runs every minute, `bot-knowledge:sync-due` hourly, and cleanup daily (`routes/console.php`).
- `bootstrap/app.php` has no trusted proxies. Behind Traefik, Laravel would build `http://` URLs and break Inertia, redirects and signed URLs.
- `/up` health route already exists.

## Files to create / change

**New: `Dockerfile`** (multi-stage)
1. `base`: `serversideup/php:8.4-fpm-nginx`. As root: `install-php-extensions gd intl bcmath exif` (pdo_mysql, redis, zip, pcntl and opcache come with the image), then `apt-get install default-mysql-client`, then drop back to `www-data`.
2. `vendor`: from base, copy `composer.json/lock` and run `composer install --no-dev --no-scripts --prefer-dist --no-interaction`.
3. `assets`: `node:22-alpine`. Copy `package*.json`, run `npm ci`, copy `resources/`, `vite.config.ts`, `tsconfig.json` and vendor's `tightenco/ziggy`, then `npm run build`.
4. `production`: base, copy app `--chown=www-data:www-data`, vendor and `public/build`, then `composer dump-autoload --optimize --no-dev` (this runs `package:discover`).

**New: `docker-compose.yml`** (Coolify "Docker Compose" build pack). One image, three services:
- `app`: web on port 8080, healthcheck `/up`. Env `AUTORUN_ENABLED=true` (runs migrate --force, storage:link, and config/route/view/event cache on boot), `PHP_OPCACHE_ENABLE=1`, and upload size limits.
- `horizon`: `php artisan horizon`, healthcheck `healthcheck-horizon`, `stop_grace_period` long enough to finish jobs, AUTORUN off.
- `scheduler`: `php artisan schedule:work`, healthcheck `healthcheck-schedule`, AUTORUN off.
- All three mount one named volume `app-storage` at `/var/www/html/storage`. Workers write media and backups that the web container must serve.
- App settings are passed as `${VAR}` so they are set in Coolify's UI: APP_KEY, APP_URL, DB_*, REDIS_*, AI keys, Evolution settings and so on.

**New: `.dockerignore`**: `.git`, `node_modules`, `vendor`, `.env*`, `storage/logs/*`, `storage/framework/{cache,sessions,views}/*`, `tests`, `docs`, `cloud`, `*.md`.

**New: `.env.production.example`**: the variables to set in Coolify, with `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `REDIS_CLIENT=phpredis`, `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`.

**Code changes**
- `composer require laravel/horizon`, then `php artisan horizon:install`.
- `config/horizon.php`, production environment:
  - supervisor `whatsapp`: queue `whatsapp`, more processes, `timeout` long enough for AI replies (about 180s).
  - supervisor `background`: queues `default,storage-sync`, longer timeout for knowledge sync and storage migration (about 900s).
  - Each `retry_after` in `config/queue.php` redis must be greater than the matching timeout.
- `app/Providers/HorizonServiceProvider.php` gate: only admins can open `/horizon`. Reuse the existing spatie roles/permissions; pick the admin role or permission already used by the admin routes.
- `bootstrap/app.php`: `$middleware->trustProxies(at: '*');`
- `composer.json` `dev` script: replace `queue:listen` with `php artisan horizon`, or at least add `storage-sync`.

**Afterwards**: save this design to `docs/superpowers/specs/2026-11-28-docker-coolify-design.md`, and add a short "Deploy on Coolify" section to the README: create MySQL and Redis resources, point a Compose resource at the repo, set the env vars, set the domain on the `app` service at port 8080.

## Left to the builder
Exact Horizon process counts and timeouts, PHP upload size (default 100M is fine), and whether to pin the serversideup tag to a minor version (recommended: `8.4-fpm-nginx-bookworm`, pinned at a specific release).

## Verification
1. `docker build -t chatbot .` succeeds, and `public/build/manifest.json` exists in the image.
2. Locally: a temporary compose override adds `mysql:8` and `redis:7`. Run `docker compose up`, then check that `/up` returns 200, migrations ran, and login plus the Inertia admin pages load with assets.
3. `/horizon` loads for an admin and returns 403 for a non-admin. Send a test webhook or dispatch a job, and see it processed on the `whatsapp` queue. Dispatch a storage-sync job and see it consumed.
4. `docker compose exec scheduler php artisan schedule:list`. The `backup:run-scheduled` runs appear in logs.
5. Run a manual backup from the admin panel to confirm that `mysqldump` from the MariaDB client works against MySQL 8, and that the file lands in the `app-storage` volume and survives `docker compose down && up`.
6. Behind HTTPS on Coolify, generated URLs are `https://` (trusted proxies).
