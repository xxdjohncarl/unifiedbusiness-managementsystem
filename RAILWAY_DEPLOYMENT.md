# Railway deployment

This project is a Laravel 13 application that requires PHP 8.3 or newer and builds its Vite assets with Node.js. The root `Dockerfile` builds the frontend and a PHP 8.3 Apache image. It serves Laravel from `/app/public` and uses Railway's runtime `PORT`.

## Files changed for deployment

- `Dockerfile` — multi-stage Vite build, production Composer install, PHP SQLite extensions, and Apache configuration.
- `Dockerfile.vercel` — retains the earlier Vercel-specific `fileinfo` extension fix; Railway uses the root `Dockerfile`.
- `docker/railway-entrypoint.sh` — validates production settings and the mounted volume, creates the SQLite file only if absent, persists public uploads, runs pending migrations, and starts Apache.
- `bootstrap/app.php` — trusts the proxy headers used by Railway HTTPS termination.
- `config/database.php` — configures a SQLite busy timeout.
- `config/filesystems.php` — allows the public disk root to use persistent storage without changing its local default.
- `.env.example` — documents optional Railway storage and cookie settings while retaining local defaults.
- `.gitignore` and `.dockerignore` — exclude local databases, secrets, generated dependencies/assets, and runtime files.
- `README.md` — replaces the obsolete Railway/MySQL and pre-deploy instructions.

No `railway.json` is added: the root Dockerfile is Railway's build configuration, and the entrypoint owns startup.

## Railway service setup

1. Connect the GitHub repository and deploy from its repository root. Railway should detect the root `Dockerfile`; do not select a Nixpacks build.
2. Attach one persistent volume to the web service and set its mount path to `/data`. The volume must be mounted before application startup.
3. Use one replica for this SQLite-backed service. SQLite on a shared volume is not a multi-replica database.
4. Leave Railway's **Start Command** and **Pre-deploy Command** empty. The Docker entrypoint handles startup and migrations. If a custom Start Command is set, startup stops with an explicit error. Pre-deploy commands cannot access Railway volumes.
5. Enable public networking and generate a Railway domain. Set `APP_URL` to that HTTPS domain.
6. If configuring a Railway health check, use `/up`; the application registers Laravel's health route there.
7. Configure the environment variables below, then deploy. Do not set `RAILWAY_VOLUME_MOUNT_PATH` or `PORT` manually; Railway supplies them.

### Environment variables

Set these in the Railway service's Variables:

| Variable | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | A securely stored Laravel key. Preserve the existing application's key when moving an existing installation. Generate one once for a new installation; never generate it at each deploy. |
| `APP_URL` | `https://${{RAILWAY_PUBLIC_DOMAIN}}` (or the exact public HTTPS domain) |
| `DB_CONNECTION` | `sqlite` |
| `DB_DATABASE` | `/data/database.sqlite` |
| `DB_BUSY_TIMEOUT` | `5000` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `info` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_HTTP_ONLY` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `FILESYSTEM_DISK` | `local` |
| `PUBLIC_STORAGE_PATH` | `/data/public` |

`PORT` and `RAILWAY_VOLUME_MOUNT_PATH` are provided by Railway. The app expects the volume mount path to be exactly `/data`. `SESSION_ENCRYPT` can remain `false`; set it to `true` only if you intend to encrypt stored session payloads and accept that existing sessions will need to be recreated.

To generate a key for a **new** installation, run `php artisan key:generate --show` in a trusted local shell and enter the printed value directly into Railway's secret variable field. Do not put the value in Git, this document, or a chat. For an existing installation, use its existing `APP_KEY`, not a newly generated one.

## Build and startup behavior

Railway builds with the Dockerfile: Node 24 runs `npm ci` and `npm run build`; PHP 8.3 installs production Composer dependencies and serves the built `public/build` assets. The image includes `curl`, `dom`, `fileinfo`, `mbstring`, `pdo_sqlite`, `sqlite3`, `xml`, and `zip`.

At runtime, after Railway mounts `/data`, the entrypoint:

1. Validates the production environment, `APP_KEY`, HTTPS `APP_URL`, SQLite settings, and volume paths.
2. Creates `/data/database.sqlite` only when it does not exist. An existing database is never truncated or replaced.
3. Creates persistent public-upload storage at `/data/public` and links it to `public/storage`.
4. Runs only `php artisan migrate --force`, then starts Apache on the supplied `PORT`.

Do not configure `migrate:fresh`, rollbacks, automatic seeders, or a pre-deploy migration command. Database-backed sessions, cache, and queue tables are included in the application's migrations. The current codebase does not dispatch queued jobs, so it does not require a separate queue worker now; if background jobs are added later, provision a worker that runs `php artisan queue:work`.

## Existing SQLite database transfer

The safest first transfer is into a new, empty Railway volume before the app starts against it:

1. Keep a separate backup of the local database. Close the local app so it stops writing to SQLite.
2. Create a consistent SQLite snapshot. In PowerShell, from the project root (adjust the source path if your database is elsewhere):

   ```powershell
   python -c "import pathlib, sqlite3; source_path=r'database\database.sqlite'; target_path=r'database\database-railway.sqlite'; assert pathlib.Path(source_path).is_file(), 'Source database not found; adjust source_path'; assert not pathlib.Path(target_path).exists(), 'Backup destination already exists; choose another path'; source=sqlite3.connect(source_path); target=sqlite3.connect(target_path); source.backup(target); target.close(); source.close()"
   ```

3. Create and attach a new Railway volume mounted at `/data`. Before its first successful start, keep `APP_KEY` unset so the entrypoint stops before creating a database; set the existing app key only after uploading the snapshot. If the volume already contains `/database.sqlite`, stop and verify its contents; do not overwrite it.
4. Link the Railway CLI to the correct project and environment, then check the volume root. On an empty new volume, upload the snapshot to the path the application expects:

   ```powershell
   railway link
   railway volume files list /
   railway volume files upload .\database\database-railway.sqlite /database.sqlite
   ```

   If your snapshot has a different local name, use that exact path. The destination path is relative to the mounted volume.
5. Verify the uploaded database is present, set the same `APP_KEY` used by the source installation and the remaining variables, then deploy. Startup applies only pending migrations.
6. Confirm login, representative products, inventory, and sales records before accepting traffic. Keep the local backup until the Railway data has been verified.

Do not upload a live SQLite database while the app is writing to it. Do not use `migrate:fresh`, replace a non-empty Railway database, or run the seeders against an imported production database. Existing product photos are stored separately from SQLite; copy them into the matching paths under `/data/public` if they must be retained. Future public-disk uploads are stored there automatically.

## New empty installation

On a new empty volume, the first start creates the SQLite database and runs migrations. It does not seed data or create a default account. To create the initial administrator after confirming this is a new database, use the existing `php artisan ubms:make-admin "Admin Name" admin@example.com` command in an interactive Railway service shell; it prompts securely for a password and initializes the administrator role/permissions. Do not run that command against an imported database, and never run seeders casually against imported business records. No queue worker is currently needed; if queued jobs are introduced later, configure a separate worker service without overriding the web service's startup entrypoint.

## GitHub and redeployment

Commit and push the source and lock files, not generated or secret data:

```powershell
git status --short
git add .
git diff --cached --name-only
git commit -m "Prepare Railway deployment"
```

Check `git status` and the staged file list before committing. `.env`, `vendor/`, `node_modules/`, built assets, and local SQLite files are intentionally excluded. Keep `composer.lock` and `package-lock.json`; Railway builds dependencies from these lock files. Do not upload `.env` or a local database through GitHub.

Before pushing, confirm the destination repository. The repository URLs previously supplied do not match the current local `origin`; do not push until the correct owner and repository are confirmed. Once confirmed, set the correct remote and push the intended branch:

```powershell
git remote set-url origin https://github.com/<OWNER>/<REPOSITORY>.git
git push -u origin main
```

Once GitHub is connected to Railway, pushes to the configured branch trigger deployments. The Railway volume and its database survive image rebuilds and redeployments. Keep the volume attached, keep one replica, and redeploy after changing environment variables.

## Troubleshooting

- **Entrypoint says to clear the Start Command:** clear the custom Start Command in Railway. Do not configure migrations or seeders there.
- **Entrypoint says a volume is required:** attach a Railway volume mounted exactly at `/data`; `RAILWAY_VOLUME_MOUNT_PATH` is injected automatically.
- **Entrypoint rejects `APP_KEY`, `APP_URL`, or production mode:** set the required variables above. Never regenerate an existing app key.
- **SQLite reports permission or missing-file errors:** confirm the mounted volume is `/data`; the app creates the file and adjusts the permissions at startup.
- **HTTP 502 or failed health checks:** confirm public networking is enabled and do not hardcode `PORT`; inspect Railway deployment/runtime logs for the startup error.
- **HTTP 500, missing styles, or missing JavaScript:** inspect Railway logs and ensure the deployment built successfully from the root Dockerfile and `package-lock.json`.
- **Login loops or CSRF 419 errors:** use the HTTPS Railway domain in `APP_URL`, enable `SESSION_SECURE_COOKIE=true`, keep the proxy configuration, and clear stale browser cookies.
- **Images disappear or return 404:** confirm `PUBLIC_STORAGE_PATH=/data/public`, the `/data` volume remains attached, and the original files were copied to the same relative paths under `/data/public`.
- **Database migration fails:** stop and retain the volume unchanged; review the migration error and database backup before attempting any correction. Never reset the production database to clear an error.

## Validation notes

Run local checks before deployment:

```powershell
composer validate --no-check-publish
npm.cmd run build
php artisan test --compact
```

Docker must be available locally to build and start the container. A successful local test/build does not replace checking Railway's deployment and runtime logs.
