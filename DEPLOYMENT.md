# Deployment Guide — Fixing "500 Internal Server Error"

The application runs correctly when set up properly (verified on PHP 8.4 / Laravel 12).
A plain Apache "Internal Server Error" page (like the one served from `a.kass.ac.tz`)
means the server never got a valid response from the app. Work through this checklist
on the server, in order.

## 1. Check the PHP version

Laravel 12 requires **PHP >= 8.2**. Many shared hosts default to PHP 7.x or 8.1,
which crashes before Laravel can even show an error page.

```bash
php -v
```

In cPanel, use **MultiPHP Manager** (or "Select PHP Version") to set the domain to
PHP 8.2 or newer. Also enable these extensions: `pdo_mysql`, `mbstring`, `openssl`,
`tokenizer`, `xml`, `ctype`, `curl`, `fileinfo`, `zip`, `gd`.

## 2. Install Composer dependencies

The `vendor/` directory is **not** in the repository (it is git-ignored). If you
deployed by `git clone` or by uploading the repo contents, `vendor/autoload.php`
is missing and every request fatals immediately — exactly this symptom.

```bash
cd /path/to/House-Management-System
composer install --no-dev --optimize-autoloader
```

If the host has no SSH/Composer, run `composer install` locally with the **same PHP
version as the server**, then upload the generated `vendor/` directory.

## 3. Create the `.env` file and app key

`.env` is also git-ignored and must be created on the server:

```bash
cp .env.example .env
php artisan key:generate
```

Then edit `.env` for production:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://a.kass.ac.tz

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

> While debugging, temporarily set `APP_DEBUG=true` to see the real error message,
> then set it back to `false`.

## 4. Run the migrations

```bash
php artisan migrate --force
```

Note: a migration-ordering bug was fixed in this repo — the `reports` table was
created **before** the `users` and `houses` tables it references, which makes
`php artisan migrate` fail on MySQL with "Cannot add foreign key constraint".
Pull the latest code before migrating. (If an old failed attempt left partial
tables behind, drop them or run `php artisan migrate:fresh --force`.)

## 5. Fix file and directory permissions

The web server user must be able to write to `storage/` and `bootstrap/cache/`:

```bash
chmod -R 775 storage bootstrap/cache
```

On shared hosting, directories should be `755` and files `644` — files or
directories that are **writable by others (777)** cause suPHP/suEXEC to refuse to
run the site, producing this exact Apache 500 page:

```bash
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 storage bootstrap/cache
```

## 6. Point the web server at `public/`

The document root for the (sub)domain should be
`.../House-Management-System/public` — set this in cPanel under **Domains →
Document Root**.

If the host does not let you change the document root, this repository now ships a
root-level `.htaccess` that forwards all requests into `public/` and blocks direct
access to `.env`, `vendor/`, `storage/`, etc.

## 7. Clear cached configuration

Stale caches from a previous environment are a common cause of 500s after moving
servers:

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

## 8. Issues confirmed from the production log (a.kass.ac.tz)

These exact errors were seen in `storage/logs/laravel.log` on the server:

- **`Class "Laravel\Pail\PailServiceProvider" not found`** — the server has a
  stale `bootstrap/cache/packages.php` generated on a machine where dev
  dependencies were installed. After every deploy run:

  ```bash
  rm -f bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/config.php
  composer install --no-dev --optimize-autoloader   # regenerates the package cache
  ```

- **`Class "PDO\Mysql" not found` in `config/database.php`** — fixed in this
  repo (the `PDO\Mysql` class only exists on PHP 8.4+); pull the latest code.

- **`Unknown column 'remember_token'`** on login — fixed in this repo; run
  `php artisan migrate --force` to add the column to the existing `users` table.

- **`file_put_contents(...storage/framework/sessions/...): Permission denied`**
  and **`touch(...storage/framework/cache/laravel-excel/...): Permission denied`**
  — the web server user cannot write to `storage/`. Re-apply the permission
  fixes from section 5 (including `storage/framework/cache/laravel-excel`).

- **`Call to undefined method UserController::studentList()`** and
  **`Route [reports.export.excel] not defined`** — the deployed code is older
  than this repository (both exist here). Redeploy the current code.

## 9. Deploying with git

### One-time setup on the server

Run these in the cPanel **Terminal** (or over SSH), once:

```bash
cd /home/kassactz/public_html/a.kass.ac.tz

# 1. Safety net: back up the current code and database first
tar -czf ~/backup-$(date +%F).tar.gz . 2>/dev/null || true

# 2. Turn the existing directory into a git checkout (keeps .env, storage/, vendor/)
git init
git remote add origin https://github.com/chanitech/House-Management-System.git
git fetch origin main
git checkout -f -b main origin/main
```

If the repository is private, GitHub will ask for a username and a
**personal access token** (create one under GitHub → Settings → Developer
settings → Fine-grained tokens, read-only access to this repo). To avoid
retyping it, run `git config credential.helper store` once before fetching.

### Reconciling the migrations table (one time)

The production database was migrated with old migration filenames (the log
shows e.g. `2027_03_16_22041_create_reports_table`), so Laravel will think the
renamed create-table migrations are pending and fail with "table already
exists". Check with:

```bash
php artisan migrate:status
```

For each `create_*` migration listed as **Pending** whose table already exists,
mark it as run (phpMyAdmin → SQL, or `php artisan db`):

```sql
INSERT INTO migrations (migration, batch) VALUES
('2025_03_16_220438_create_classrooms_table', 99),
('2025_03_16_220438_create_houses_table', 99),
('2025_03_16_220439_create_users_table', 99),
('2025_03_16_220440_create_points_table', 99),
('2025_03_16_220441_create_reports_table', 99);
```

(Only insert the ones actually shown as Pending — and optionally DELETE the
old rows with the outdated filenames.) After that, `php artisan migrate --force`
will run only the genuinely new migrations, such as the `remember_token` fix.

### Every deploy afterwards

```bash
cd /home/kassactz/public_html/a.kass.ac.tz
bash deploy.sh          # deploys origin/main
```

The script puts the site into maintenance mode, pulls the latest code,
reinstalls production dependencies, regenerates the package cache, runs
migrations, clears caches, fixes storage permissions, and brings the site
back up. Server-side code edits are discarded on each deploy — make changes
in git, not on the server.

## 10. Read the actual error

If the site still fails, the real message is in one of:

- `storage/logs/laravel.log` — Laravel got far enough to log the exception
- the server error log (cPanel → **Errors**, or `~/logs/`) — PHP fataled before
  Laravel booted (missing vendor, wrong PHP version, permission errors)

---

## Quick local run (for reference)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```
