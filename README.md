# Rentwise Property Manager

Rentwise is a small property management application for tracking rent collection across eight rental rooms. The owner can review the portfolio dashboard, record and correct payments, manage tenants and room details, set due dates, log late-payment reminders, and export monthly reports.

The application is built with Laravel, Inertia, React, TypeScript, and Tailwind CSS. It is a single-owner application: all property and financial routes require an authenticated user.

## Features

- **Dashboard:** portfolio rent totals, collection trend, payment status, overdue rooms, and links to individual room reports.
- **Properties:** edit room type, monthly rent, and room status. A room cannot be marked occupied without an assigned tenant or vacant while a tenant is assigned.
- **Tenants:** add tenants with a required, unique ID number and an upfront security deposit equal to one month of the selected room’s rent. Record deposit date and payment method; the deposit date must be on or before move-in. Phone number is optional. Former tenant records are retained for payment history.
- **Expenses:** record monthly property costs by category, amount, date, description, and payment method. Expenses can be corrected or removed and appear in dashboard totals, monthly reports, and CSV exports.
- **Payments:** record historical or current payments by room, amount, date, payment method, and rent period. Existing payments can be corrected or removed.
- **Room reports:** see a room’s current balance, payment history, and six-month collection history; change its due date for a selected month; log a late-payment reminder when rent is overdue.
- **Monthly reports:** choose a reporting month, review room-by-room totals and status, and export a CSV.
- **Settings:** set a default monthly due day. It updates non-maintenance rooms; each room can also have a period-specific due date.
- **Authentication:** session-based login/logout, protected application routes, a five-attempt-per-minute login throttle, and a show/hide password control.
- **Installable PWA:** install Rentwise from a supported browser. The service worker caches built assets and provides a small offline page for navigation when disconnected. Install prompts require a secure context such as HTTPS (localhost is also supported).

## Architecture overview

The application uses Laravel as a server-rendered Inertia endpoint. A browser request enters Laravel routing and middleware, reaches a controller, and reads or writes Eloquent models. Controllers return an Inertia page name and props; the React page renders the screen and sends form submissions back to named Laravel routes.

```mermaid
flowchart LR
    B[Browser / installed PWA]
    SW[Service worker\nasset cache + offline fallback]
    UI[React + TypeScript pages\nInertia client]
    V[Vite build / dev server]
    R[Laravel web routes]
    M[Web middleware\nsession, CSRF, auth, Inertia]
    C[Controllers\nvalidation + business rules]
    E[Eloquent models]
    DB[(SQLite by default\nMySQL-compatible configuration)]

    B --> UI
    B <--> SW
    V --> UI
    UI -->|page request / Inertia form| R
    R --> M --> C --> E --> DB
    C -->|Inertia response + props| UI
```

### Request and data flow

1. `routes/web.php` maps login and application URLs to controllers. Login routes use the `guest` middleware; dashboard, property, tenant, payment, room, report, settings, and logout routes use `auth`.
2. Laravel’s web middleware manages sessions and CSRF. `HandleInertiaRequests` shares the authenticated user and flash success messages with pages.
3. Controllers validate submitted data, apply business rules, and query or update Eloquent models. Payment amounts, room balances, report summaries, and statuses are computed from rent and payments; balances are not stored as separate records.
4. `Inertia::render()` returns a page component name and props without requiring a separate JSON API. React forms submit to Laravel endpoints and receive redirect/validation responses.
5. Vite compiles `resources/js/app.tsx` and `resources/css/app.css`. The PWA manifest, icon, service worker, and offline page are served from `public/`.

### Main data relationships

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string password
    }
    ROOMS {
        bigint id PK
        int room_number UK
        string type
        decimal monthly_rent
        string status
        boolean occupied
        int due_day
    }
    TENANTS {
        bigint id PK
        bigint room_id FK
        string name
        string id_number UK
        date move_in_date
        decimal deposit_amount
        date deposit_paid_at
        string deposit_method
        datetime left_at
    }
    PAYMENTS {
        bigint id PK
        bigint room_id FK
        bigint tenant_id FK
        decimal amount_paid
        date payment_date
        string period_covered
        string method
    }
    DUE_DATES {
        bigint id PK
        bigint room_id FK
        string period_covered
        date due_date
    }
    LATE_PAYMENT_REQUESTS {
        bigint id PK
        bigint room_id FK
        bigint tenant_id FK
        datetime sent_at
        string status
    }
    SETTINGS {
        bigint id PK
        string key UK
        text value
    }
    EXPENSES {
        bigint id PK
        string category
        string description
        decimal amount
        date expense_date
        string payment_method
    }

    ROOMS ||--o{ TENANTS : has_current_or_former
    ROOMS ||--o{ PAYMENTS : receives
    TENANTS o|--o{ PAYMENTS : associated_with
    ROOMS ||--o{ DUE_DATES : has_period_due_dates
    ROOMS ||--o{ LATE_PAYMENT_REQUESTS : has_reminders
    TENANTS o|--o{ LATE_PAYMENT_REQUESTS : reminder_for
```

`tenants.left_at` marks a former tenant. `payments.tenant_id` records the tenant associated with a payment and is nullable so payment history can survive tenant deletion or reassignment. `settings` stores key/value configuration such as the default rent due day. The application currently has one owner account; there is no multi-user property ownership or role model.

## Main application areas

| Area | Backend | Frontend |
| --- | --- | --- |
| Login/logout | `AuthenticatedSessionController` | `Pages/Auth/Login.tsx` |
| Dashboard | `DashboardController` | `Pages/Dashboard.tsx` |
| Properties | `PropertyController` | `Pages/Properties.tsx` |
| Tenants | `TenantController` | `Pages/Tenants.tsx` |
| Expenses | `ExpenseController` | `Pages/Expenses.tsx` |
| Payments | `PaymentController` | `Pages/PaymentCreate.tsx` |
| Room report, due date, reminder | `RoomController` | `Pages/RoomShow.tsx` |
| Monthly report and CSV | `ReportController` | `Pages/MonthlyReport.tsx` |
| Default due day | `SettingsController` | `Pages/Settings.tsx` |

Shared UI is in `resources/js/components/`. `DashboardShell.tsx` provides the shell for secondary pages, and `InstallAppButton.tsx` handles the browser PWA install prompt. The dashboard currently contains its own sidebar implementation.

## Room seed data

`DatabaseSeeder` creates the initial eight rooms when they do not already exist:

| Rooms | Type | Monthly rent per room |
| --- | --- | ---: |
| 1–2 | 2 bedroom | KSh 8,500 |
| 3–5 | Bedsitter | KSh 6,000 |
| 6–8 | Bedsitter | KSh 5,500 |

Seeded rooms start vacant, with a default due day of 5. Rent and dates can be changed in the application.

## Requirements

- PHP 8.3 or newer (the project has been developed with PHP 8.4)
- Composer
- Node.js and npm
- SQLite for the default local setup, or another Laravel-supported database configured in `.env`

## Local setup

From the repository root:

```bash
composer install
```

Create `.env` from `.env.example` if it does not exist, then set the app key and database. The checked-in example uses SQLite and the repository includes `database/database.sqlite`.

```bash
# macOS / Linux
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```

Then run:

```bash
php artisan key:generate
npm install
php artisan migrate --seed
```

Start the Laravel server and Vite development server in separate terminals:

```bash
php artisan serve
```

```bash
npm run dev
```

Open the URL shown by `php artisan serve` (normally `http://127.0.0.1:8000`). For a production asset bundle, run `npm run build` and serve the app with Vite’s development server stopped.

### Seeded local owner login

The `UserSeeder` creates or updates this local owner account:

- Email: `james.odhiambo@example.com`
- Password: `Rentwise2026!`

This is development seed data. Change the password before using seeded credentials in a shared or production environment. Running `php artisan db:seed` runs `DatabaseSeeder`, which calls `UserSeeder` and adds any missing starter rooms.

## Database changes

Migrations are in `database/migrations/`. Apply pending migrations with:

```bash
php artisan migrate
```

For local development, `php artisan migrate:fresh --seed` drops and recreates all tables before seeding. **This deletes all existing local data.** Do not use it against a database whose data must be retained.

## Tests and code checks

Feature tests cover authentication, dashboard summaries and greeting, payment flows, room details, late-payment reminders, tenant assignment/history, properties, settings, and monthly reports.

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
```

On Windows, use `vendor\bin\pint` and `npm.cmd` if those commands are needed by the shell.

## PWA notes

- Manifest: `public/manifest.webmanifest`
- Icon: `public/rentwise-icon.svg`
- Service worker: `public/sw.js`
- Offline fallback: `public/offline.html`
- Registration: `resources/js/app.tsx`

The browser only offers a native install prompt when its installability requirements are met. Use HTTPS outside localhost. The PWA provides an offline navigation fallback; authenticated property data and payment actions still need a working connection.

## Important project paths

```text
app/Http/Controllers/       Request handling and rent workflows
app/Http/Middleware/        Shared Inertia props
app/Models/                 Eloquent models and relationships
app/Providers/              Login rate limiter
bootstrap/app.php           Middleware and route bootstrap
database/migrations/        Schema history
database/seeders/           Owner and starter room seed data
resources/js/Pages/         Inertia React pages
resources/js/components/    Shared React UI components
resources/css/app.css       Application styles
resources/views/app.blade.php  Inertia root HTML and PWA metadata
routes/web.php              Named web routes and auth boundaries
tests/Feature/              Laravel feature coverage
public/                     Built entry points and PWA static files
```
