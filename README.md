# High-End Retail UBMS

The Unified Business Management System is being developed in phases on Laravel 13. The current increment establishes server-rendered sign-in, permission-based access, audit records, an actual-data dashboard, and the relational schema used by the retail, service, purchasing, and HR modules. Product catalog CRUD, transactional stock adjustments, protected employee profile management, and manager-to-HR leave requests are operational.

## Requirements

- PHP 8.3 or newer with `openssl`, `mbstring`, `fileinfo`, `pdo_sqlite`, and `sqlite3` enabled
- Composer 2
- SQLite for the default local setup, or MySQL with `pdo_mysql`

In XAMPP, enable the required `extension=` lines in `C:\xampp\php\php.ini`, then restart the terminal and Apache. The CLI and Apache PHP configurations should use the same extensions.

For this XAMPP setup, PHP and Composer are installed but may not be on `PATH`. In PowerShell, add their install folders for the current terminal:

```powershell
$env:Path = 'C:\xampp\php;C:\ProgramData\ComposerSetup\bin;' + $env:Path
```

In `php.ini`, set `extension_dir="C:\xampp\php\ext"` and enable `openssl`, `mbstring`, `fileinfo`, `pdo_sqlite`, `sqlite3`, `zip`, and `curl`. Enable `pdo_mysql` too when using MySQL.

## Local setup

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan ubms:make-admin "System Administrator" admin@example.com
php artisan serve
```

The administrator command prompts for a password and requires at least 12 characters. No default account or password is seeded. Public registration is disabled; administrators can create user accounts and assign the existing system roles from User administration.

On an existing installation, rerun `php artisan db:seed --class=RolePermissionSeeder` after deploying permission changes so the system roles receive the latest access rules.

Open `http://127.0.0.1:8000`. Configure SMTP in `.env` before relying on password-reset email delivery; the default local mailer writes messages to the log.

On Windows, run `Start-UBMS.ps1` to start the local server with the required PHP extensions. The UBMS setup creates a shortcut in the current Windows user's Startup folder so the server starts and the login page opens after signing in. Remove `UBMS Local Server.lnk` from that folder to disable automatic startup. Startup details are logged under `%LOCALAPPDATA%\UBMS\logs`. The local app is available only while this computer is powered on and the Windows user is signed in.

For MySQL, set `DB_CONNECTION=mysql` and the database connection values in `.env`, then run the migrations.

## Vercel Container Runtime (Beta)

This is a PHP/Laravel application, not a static Vite site. The Vercel build error about missing `dist` happens when the project is configured as a static Vite deployment; setting the output directory to `public` will not run Laravel or its routes. The root `Dockerfile.vercel` selects Vercel's Container Runtime and builds the frontend assets and PHP/Apache application together. If the Vercel project still uses the Vite preset, change its Framework Preset to **Container** and clear any `dist` Output Directory override.

Configure these Vercel environment variables before deploying: `APP_KEY` (a unique Laravel key), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` (the deployed HTTPS URL), `DB_CONNECTION=mysql`, and the MySQL connection values. Use a persistent external MySQL database; the local SQLite database is excluded and Vercel's container filesystem is not persistent. Keep `SESSION_DRIVER=database` and `CACHE_STORE=database`. Run `php artisan migrate --force` against the configured database before serving the app.

Vercel's container filesystem is read-only except for temporary files. Logs are sent to standard error and compiled views use `/tmp`; uploaded product photos still use local storage and therefore need external object storage to persist or to support reliable uploads.

## Railway deployment

Connect the repository to Railway and use its Dockerfile builder with the repository root as the build context and `Dockerfile` as the Dockerfile path. Leave the Start Command unset so the image starts Apache from the Dockerfile. Set the Pre-deploy Command to `php artisan migrate --force`; do not run database seeding on every application start.

Configure `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` in Railway. Attach a persistent MySQL database and configure its connection values, along with `SESSION_DRIVER=database` and `CACHE_STORE=database`. Product photos use local storage and will not persist across redeploys unless persistent storage or object storage is configured.

## Laravel Cloud deployment

Connect the project’s Git repository to Laravel Cloud and attach a MySQL or Postgres database in the same region as the application. Cloud does not support SQLite for production because deployment filesystems are ephemeral. Do not upload `.env`, `vendor`, `node_modules`, the local SQLite database, or generated build output; `.gitignore` excludes these local files.

Use the following Cloud build commands:

```sh
composer install --no-dev
npm ci --audit=false
npm run build
php artisan optimize
```

Set the deploy command to:

```sh
php artisan migrate --force
```

Configure production environment values in Cloud, including a unique `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, and `APP_TIMEZONE`. Cloud injects database connection values when the database is attached. Keep `SESSION_DRIVER=database` and `CACHE_STORE=database` for the existing database-backed session and cache setup.

Product photos currently use Laravel’s local public disk. Cloud’s local filesystem is temporary, so uploaded photos will not persist across deployments until a public object-storage bucket is attached and the application’s filesystem is configured for it. Do not run `storage:link` as a Cloud deploy command.

Inventory users can browse products by item code, category, and stock status, view product photos, and review stock quantities and prices. Product forms support typed brand names, specifications, and descriptions. Administrators can add, edit, and delete unused products; products with stock or transaction history must be marked unavailable instead to preserve the inventory and sales ledger. Opening balances and Stock In/Out adjustments create inventory movement and activity records; adjustments run transactionally and reject negative stock. Cashiers and technicians have view-only inventory access.

HR staff can create, search, and update employee profiles with generated employee IDs, account links, leave approvers, work schedules, and department/position assignments. Salary fields are only returned to users with payroll permissions. Employee records are retained rather than deleted so future attendance and payroll history can reference them. The attendance register filters by date and employee, supports daily record updates and overnight shifts, and provides read-only access to users with attendance-view permission.

Employees with linked accounts can submit leave requests. The assigned approver reviews first, followed by HR; approvals consume an explicitly configured annual balance. HR can configure leave types, balances, work schedules, and company holidays. Requests count only scheduled workdays and exclude holidays entered in the company calendar. No leave types, sick/vacation entitlements, or paid-leave assumptions are seeded.

Cashiers can create a multi-item POS sale using VAT-inclusive catalog prices, see the 12% VAT breakdown and cash change, record cash or an external payment reference, and print the sale receipt. Tracked products are locked and deducted with a matching inventory movement inside the same transaction; an unavailable or insufficient-stock item prevents the entire sale from being recorded.

Purchasing staff can maintain suppliers, place orders with per-product costs, and record partial or final receipts. Receipts lock order and stock rows, reject over-receiving, update on-hand quantities and the product's latest purchase price, and write inventory and activity records atomically.

Cashiers can maintain customers and intake device-repair jobs; authorized staff can assign technicians, while technicians can only view and update jobs assigned to them. Job status changes follow an explicit workflow, and recording parts deducts stock with an inventory movement in the same transaction. After a job is completed, cashiers can bill the quoted service fee and recorded parts at current VAT-inclusive selling prices; the receipt shows the VAT breakdown and any cash change, and full payment releases the device.

Administrators can create and update user accounts, assign existing roles, and disable accounts. The last active administrator cannot be disabled or demoted. Users with report permission can view a date-filtered sales report with completed-sale totals, payment method summaries, daily sales, and top products.

Administrators can configure the company name and optional contact details and receipt footer shown on printed sales receipts.

HR staff can generate semi-monthly payroll periods for active employees. Monthly basic salary is split across the 1–15 and 16–last-day cutoffs, with any rounding cent assigned to the second cutoff. Employee SSS, PhilHealth, Pag-IBIG, and withholding-tax deductions are calculated automatically from monthly basic salary and current-period earnings; employer shares (including SSS EC) are recorded separately and excluded from employee net pay. All entered allowances are treated as taxable, and tax is withheld using a 24-pay-period equivalent of the graduated rates. HR can enter overtime, holiday pay, allowances, and other deductions manually, issue cash advances, and select installment deductions per payroll. Cash advance balances update only when payroll is marked paid. Payroll analytics use saved payroll records. Contribution rules use the [SSS schedule effective January 2025](https://www.sss.gov.ph/sss-contribution-table/), [PhilHealth's 5% schedule](https://www.philhealth.gov.ph/partners/employers/ContributionTable_v2.pdf) with a ₱10,000 floor and ₱100,000 ceiling, [Pag-IBIG Circular No. 460](https://www.pagibigfund.gov.ph/document/pdf/circulars/HDMF%20Circular%20No%20460.pdf)'s ₱10,000 compensation cap, and [BIR Revenue Regulations No. 11-2018](https://bir-cdn.bir.gov.ph/local/pdf/RR%20No.%2011-2018.pdf)'s graduated income-tax rates for 2023 onward. Confirm current agency schedules and annual tax reconciliation with a payroll accountant before remitting contributions.

## Tests

```powershell
php artisan test
```

The feature tests use an in-memory SQLite database and cover authentication, permission boundaries, product creation, atomic inventory movements, attendance recording, manager-to-HR leave approvals, leave balance reservations, semi-monthly payroll calculations, cash advance installments, POS checkout, partial purchase receiving, assigned service-job workflows, user administration, and sales reporting.

## Initial schema

Migrations define identity and role permissions; employees, departments, and positions; catalog, stock movements, suppliers, and partial purchase receiving; customers, product/service sales, payments, repair jobs, assignments, notes, and parts usage; attendance, leave, overtime, payroll, and cash advances; plus expenses, configurable payroll rules, forecasts, insights, settings, login history, and activity logs.

The dashboard projects next-week sales from the average of the last 28 complete days and estimates stockout timing from recent product sales and service-part usage. These are planning estimates, not guaranteed predictions.
