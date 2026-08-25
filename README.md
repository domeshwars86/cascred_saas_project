# CasCred

CasCred is a multi-tenant SaaS Loan Management System (LMS) for NBFCs,
microfinance institutions, gold loan companies, vehicle finance
companies, credit societies, and individual money lenders. It is built
as production software, not a tutorial CRUD app — see `CLAUDE.md` at the
repo root for the full set of engineering standards this project holds
itself to.

For how the system actually works — tenant isolation, RBAC, and the
security-sensitive decisions behind Backup/Settings/Document — start
with [`docs/architecture.md`](docs/architecture.md). Loan/EMI/payment
financial rules (interest formula, rounding, payment allocation,
overdue/penalty policy) are documented separately in
[`docs/domains/loan-emi-calculation.md`](docs/domains/loan-emi-calculation.md).

## Stack

- Laravel 13.23 / PHP 8.4.11
- MySQL 8.0
- Redis (via `predis` — no `phpredis` PHP extension required)
- Blade + Bootstrap 5 + Vite
- spatie/laravel-permission (team-scoped RBAC)

A modular monolith, not microservices — see `docs/architecture.md` §1.
A future AI/OCR/credit-scoring service will be a separate FastAPI
application, not part of this codebase.

## Project Status

Phase 1 (Foundation) is complete: every domain in `CLAUDE.md` §10 is
built — Auth, Company/Branch/Employee/Customer, Loan/EMI/Payment/
Transaction, Report, Dashboard, Notification, Document, KYC, Audit,
Settings, and Backup — with tenant isolation, authorization, and tests
throughout. See `docs/architecture.md` §7 for what's deliberately not
built yet (SaaS billing/self-onboarding, prepayment penalty, AI, a
notification inbox UI).

There is currently no self-serve flow for creating a Company — see
**Creating your first company and admin user** below.

## Getting Started

### Prerequisites

- PHP 8.4+ with the `bcmath` extension (used throughout for financial
  calculations — money is never handled as float)
- MySQL 8.0
- Redis, running (queue and cache both use it — see
  `docs/architecture.md` if you need to point either at a different
  driver locally)
- Composer, Node.js

### Install

```bash
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Set `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` in `.env` to a real MySQL
connection (the app database, e.g. `cascred`, must already exist —
`CREATE DATABASE cascred;`), then:

```bash
php artisan migrate --seed
php artisan storage:link
```

`--seed` runs `PermissionSeeder` (populates every `App\Enums\Permission`
case as a row) and creates one company-less `User`
(`test@example.com` / `password`) — not yet enough on its own to log in
and reach the dashboard, since every authenticated route past login
requires a `company_id` (see below).

Serve it:

```bash
php artisan serve
npm run dev   # separate terminal, for Vite during development
```

### Creating your first company and admin user

Company creation has no web UI yet (`docs/architecture.md` §7). The
fastest way to get a working login locally is `php artisan tinker`:

```php
$company = \App\Domains\Company\Models\Company::factory()->create();

app(\App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction::class)
    ->handle($company);

$admin = \App\Models\User::factory()->create([
    'company_id' => $company->id,
    'email' => 'admin@example.com',
]);

app(\Spatie\Permission\PermissionRegistrar::class)
    ->setPermissionsTeamId($company->id);

$admin->assignRole('Admin');
```

Log in with `admin@example.com` / `password` (the factory default — see
`database/factories/UserFactory.php`).

## Testing

```bash
php artisan test
./vendor/bin/pint --dirty   # formatting, before committing
```

Most of the suite runs against an in-memory SQLite database (see
`phpunit.xml`) and is fast. `tests/Feature/BackupWorkflowTest.php` is the
one exception — it exercises a real `mysqldump`/`mysql` round trip
against a disposable database it creates and drops itself
(`cascred_backup_test`), so it needs a real, reachable MySQL server with
`mysqldump`/`mysql` on `PATH`; it self-skips (not fails) when either
isn't available.

## Useful Artisan Commands

| Command | What it does |
|---|---|
| `permissions:sync` | Backfills every current `Permission` enum case onto every company's Admin role — run after adding a new permission case |
| `loans:mark-overdue` | Marks past-due EMI installments overdue and charges the configured one-time penalty (scheduled daily — see `routes/console.php`) |
| `backup:run` | Full-database `mysqldump`, recorded in `backup_logs` — platform-level, not company-scoped (`docs/architecture.md` §5) |
| `backup:restore {id}` | Restores a backup — **overwrites every company's data**; requires `--force` or an interactive confirmation |
