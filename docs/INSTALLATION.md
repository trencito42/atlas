# Installation

## Requirements

- PHP **8.3+** with `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `fileinfo`, `tokenizer`, `ctype`, `json`, `curl`
  (recommended: `gd`, `intl`, `zip`, `bcmath`)
- MySQL 8.0+ or MariaDB 10.6+, with an **empty** database and a user that can create tables
- A web server that serves `public/` as the document root
- Cron (for scheduled tasks) and, for production, a queue worker

## 1. Upload and configure

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

| Key | What to set |
|---|---|
| `APP_URL` | Your site's address, with `https://` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Your database |
| `MAIL_*` | An SMTP server, so password resets and notifications are delivered |
| `PLATFORM_INSTALL_TOKEN` | Optional. If set, the web installer asks for it (recommended when the site is reachable before you install) |

The community's name, logo, language and theme are **not** in `.env`: you set them in
the installer and later in Admin → Appearance → Branding.

## 2. Install

Either from the command line:

```bash
php artisan platform:install
```

It checks the requirements, asks for the community name and the first administrator, and
prompts for the password (it is never accepted as a command-line argument). For unattended
installs, pass `--community-name`, `--admin-name`, `--admin-email` and put the password in the
`ATLAS_ADMIN_PASSWORD` environment variable.

Or in the browser: open your site. Until it is installed every page redirects to
`/install`, which checks the requirements and creates the administrator. The web installer
never writes `.env`; database credentials must already be there.

Either way the installer:

1. runs the database migrations (it never drops tables, and refuses a database that already has users),
2. adds reference data: roles, default groups, levels, cosmetics, the default chat room,
3. saves the community name,
4. creates the administrator (e-mail marked verified, Admin role and Administrator group),
5. writes `storage/app/installed.lock`. After that the installer is disabled (`/install` returns 404).

Sites installed before the installer existed are detected automatically (a migrated
database with an administrator) and get their lock file on the first request.

## 3. After installing

```cron
* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
```

```bash
php artisan storage:link        # uploaded logos, avatars and attachments
php artisan queue:work          # under a process manager such as Supervisor
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Then open **Admin CP → System health**: it reports anything still missing (scheduler, queue,
mail, storage link, debug mode).

## More administrators

```bash
php artisan platform:create-admin                                  # new account (password prompted)
php artisan platform:create-admin --promote --email=user@site.tld  # promote an existing member
```

`user:create-admin` still works as an alias, but it no longer takes the password as an
argument or prints it.
