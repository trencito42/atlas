# Atlas (codename)

Self-hosted community platform for gaming communities: forums, private messages, member profiles and notifications in the free core. Optional modules add game servers, bans, stats, gamification, social features and monetization.

*Atlas is a working codename by Blipmade Ltd. The final product name is not chosen yet. The installation's own name comes from `APP_NAME`; the platform name comes from `config/product.php`.*

> **Status: pre-release, in development.** Not ready for production. See [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md).

## Requirements

- PHP 8.3+ (Laravel 13) with `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `fileinfo`, `gd`
- MySQL 8.0+ (or MariaDB 10.6+)
- Composer 2 and Node 18+ (to build assets)

## Installing on a server

See [docs/INSTALLATION.md](docs/INSTALLATION.md): `php artisan platform:install` or the `/install` wizard.

## Local development

```bash
cp .env.example .env              # fill in DB_* for a local database
composer install
php artisan key:generate
php artisan migrate --seed        # in APP_ENV=local this also creates demo accounts
npm install && npm run build
php artisan serve
```

Demo accounts are created only in `local`/`testing` (`DemoContentSeeder`). Production installs create no default accounts.

## Modules

```bash
php artisan module:list
php artisan module enable gaming.sourcebans
php artisan module disable gaming.sourcebans             # keeps all data
php artisan module uninstall gaming.sourcebans           # keeps all data
php artisan module uninstall gaming.sourcebans --purge   # deletes the module's data (asks first)
```

Admins can also enable and disable modules under **Admin → Modules**. See [MODULAR_ARCHITECTURE.md](MODULAR_ARCHITECTURE.md).

## Tests

Tests use a separate database whose name must end in `_test`. `tests/TestCase.php` refuses to run against any other database.

```bash
# .env: DB_* point at a local server; phpunit.xml forces DB_DATABASE=echo_test
php vendor/bin/phpunit
```

## Documentation

| File | Purpose |
|---|---|
| [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md) | What is done, with evidence, and what is not |
| [PRODUCT_IMPLEMENTATION_ROADMAP.md](PRODUCT_IMPLEMENTATION_ROADMAP.md) | Phased plan to a sellable product |
| [PRODUCT_AUDIT_UPDATED.md](PRODUCT_AUDIT_UPDATED.md) | Re-assessment after the first implementation pass |
| [SECURITY_REMEDIATION.md](SECURITY_REMEDIATION.md) | Fixed vulnerabilities and **credentials to rotate** |
| [MODULAR_ARCHITECTURE.md](MODULAR_ARCHITECTURE.md) | How modules work, and how to write one |
| [docs/INSTALLATION.md](docs/INSTALLATION.md) | Installing on a server |
| [docs/THEMES.md](docs/THEMES.md) | Theme format, validation and safe switching |
| [ENGINEERING_REVIEW.md](ENGINEERING_REVIEW.md) | Whole-codebase engineering review and its follow-up |
| [ARCHITECTURE_DECISIONS.md](ARCHITECTURE_DECISIONS.md) | Decision records |
| [RELEASE_CHECKLIST.md](RELEASE_CHECKLIST.md) | Gates before any public release |
| [CLAUDE_HANDOFF.md](CLAUDE_HANDOFF.md) | Context for the next working session |
| `docs/discovery/` | Original audit and modularization plan for the legacy "Echo" code |
