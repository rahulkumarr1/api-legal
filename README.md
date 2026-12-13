# Agreement Portal API

Laravel 9 + Sanctum API that powers the Vue agreement module in `../src/modules/agreement` (and the
static `../starter-kit` UI when it is pointed at a live backend).

It covers authentication, the employee directory, agreement creation, saved drafts, the four-stage
approval chain, return-for-edit / resubmit, rejection, electronic signatures, legal/signed document
uploads, administrator user management, and the completion/rejection emails sent to the agreement
owner.

## Requirements

- PHP 8.0.2+ with `pdo_mysql` (or `pdo_sqlite` for local experiments), `fileinfo`, `mbstring`,
  `openssl`
- Composer 2
- MySQL 5.7+/8.x or MariaDB 10.3+
- Node is only needed for the Vue app in the repository root

## Setup

```bash
cd backend
composer install

# Windows
copy .env.example .env
# macOS / Linux
cp .env.example .env

php artisan key:generate
```

Edit `.env`:

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agreement_static_db_v4
DB_USERNAME=root
DB_PASSWORD=

# Local development: writes emails to storage/logs/laravel.log instead of sending.
MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@example.com"

# Fixed legal and MD mailboxes snapshotted onto every new agreement.
AGREEMENT_LEGAL_EMAIL=legal@example.com
AGREEMENT_MD_EMAIL=md@example.com
AGREEMENT_DISK=local
AGREEMENT_ATTACHMENT_MAX_KB=10240

QUEUE_CONNECTION=sync
```

Create the database, then migrate and seed:

```bash
mysql -u root -p -e "CREATE DATABASE agreement_static_db_v4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
```

> `migrate:fresh --seed` also works, but it drops every table in the configured database. Do not run
> it against data you want to keep.

Start the API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Point the Vue client at it with `VITE_AGREEMENT_API_URL=http://127.0.0.1:8000/api/v1`
(see the root `.env.example`).

## Demo accounts

`php artisan db:seed` creates these accounts. The password is `password` for all of them.

| Role | Email |
| --- | --- |
| Employee | `employee@example.com` |
| Manager | `manager@example.com` |
| Director | `director@example.com` |
| Legal | `legal@example.com` |
| Managing Director | `md@example.com` |
| Administrator | `admin@example.com` |

The demo employee reports to the demo manager. Legal and MD are fixed mailbox recipients configured
through `AGREEMENT_LEGAL_EMAIL` / `AGREEMENT_MD_EMAIL`; the seeder creates local accounts for them
so the approval stages can be exercised in the UI.

## API overview

All routes are prefixed with `/api/v1` and, apart from login, require
`Authorization: Bearer <token>`.

### Authentication

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/auth/login` | Exchange email/password for a Sanctum token |
| `GET` | `/auth/me` | Current profile (includes manager) |
| `POST` | `/auth/logout` | Revoke the current token |

### Reference data

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/agreement-meta` | Tenure types, signature modes, notice options, approval flow, fixed mailboxes, upload limits |
| `GET` | `/employees?role=manager\|director` | Active managers or directors for the form pickers |

### Agreements

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/agreements` | The signed-in user's agreements (`status`, `q`, `page`, `per_page`) |
| `POST` | `/agreements` | Create and submit an agreement (multipart, optional `attachment`) |
| `GET` | `/agreements/stats` | Dashboard counters (mine + inbox) |
| `GET` | `/agreements/{id}` | Agreement detail (policy protected) |
| `PUT/PATCH` | `/agreements/{id}/draft` | Update a saved draft |
| `POST` | `/agreements/{id}/draft/submit` | Submit a saved draft |
| `PUT/PATCH` | `/agreements/{id}/resubmit` | Update a returned agreement and restart the chain |
| `POST` | `/agreements/{id}/approve` | Approve the current stage (`signature` required for virtual mode) |
| `POST` | `/agreements/{id}/reject` | Reject and close (`comments` required) |
| `POST` | `/agreements/{id}/return-for-edit` | Return to the submitter (`comments` required) |
| `GET` | `/agreements/{id}/attachment` | Download the original attachment |
| `POST/GET` | `/agreements/{id}/legal-document` | Upload (legal role, `pending_legal`) / download the legal review document |
| `POST/GET` | `/agreements/{id}/signed-file` | Upload (legal/admin, `approved`) / download the signed copy |

Draft creation uses `POST /agreements/draft` with the same payload as `POST /agreements`.

### Approvals and user administration

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/approvals` | The signed-in approver's pending inbox |
| `GET` | `/users` | List users (admin only; `q`, `role`, `is_active`, pagination) |
| `POST` | `/users` | Create a user (admin only) |
| `GET` | `/users/{id}` | Show a user (admin only) |
| `PUT/PATCH` | `/users/{id}` | Update a user (admin only) |
| `DELETE` | `/users/{id}` | Delete an unreferenced user (admin only) |

### Notification endpoints

These are integration hooks; the workflow service already queues the same emails automatically.

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/agreements/emails/completed` | Queue the completion email for an agreement owner |
| `POST` | `/agreements/emails/rejected` | Queue the rejection email (`comments` required) |

See [`../docs/EMAIL_NOTIFICATIONS.md`](../docs/EMAIL_NOTIFICATIONS.md) for payload examples and the
full HTML/text templates.

## Workflow rules

- `pending_manager → pending_director → pending_legal → pending_md → approved`
- A manager raising their own agreement skips the manager stage and starts at `pending_director`.
- Only the assigned manager/director, or a user holding the legal/MD role, can act on the current
  stage. Admins can view everything but have an empty approval inbox.
- `virtual` signature agreements require a typed signature (max 255 chars) on approval. The value is
  stored on `agreement_approvals.signature`. `physical` agreements do not.
- Rejecting requires comments, closes the agreement, and emails the owner with the approver, role,
  timestamp and comments.
- Returning for edit requires comments and parks the agreement until the submitter resubmits.
- Final approval sets `completed_at` and emails the owner with the contract summary.
- Legal documents can only be attached while `pending_legal`; signed copies only after `approved`.
- Saved drafts are private to their author. Returned agreements are editable only by their submitter.
- Uploaded files live on the private `AGREEMENT_DISK` (default `local`) and are streamed through
  authenticated download endpoints, so no public storage link is required.

## Email behaviour

- `AgreementCompletedMail` and `AgreementRejectedMail` implement `ShouldQueue` and are queued with
  `Mail::to($owner)->queue(...)`.
- The subject is `{Contract Type} Contract | Contract Number | {Agreement Number}`, for example
  `Yearly Contract | Contract Number | AGR-2026-0001`.
- Both emails include Created By, Vendor Email, Vendor Name, Effective Date From, Contract tenure,
  Date Created and Remarks.
- The rejection email adds the rejecting approver, their role, the rejection timestamp and the
  required comments.
- With `MAIL_MAILER=log` the rendered messages are written to `storage/logs/laravel.log`. Set a real
  SMTP transport in production.
- With `QUEUE_CONNECTION=database`, run `php artisan queue:work` so queued mailables are delivered.

## Tests

The feature suite runs against in-memory SQLite (`phpunit.xml`) and does not touch the development
database.

```bash
php artisan test
php artisan test --filter=AgreementWorkflowTest
```

Coverage includes authentication, protected routes, meta/employee directories, the full approval
chain with completion email, signature enforcement, rejection with email, manager-stage skipping,
drafts, return/resubmit, legal and signed uploads, inbox scoping, stats, and admin user management.

## Code style

```bash
php vendor/bin/pint app routes database tests config
```

## Useful commands

```bash
php artisan route:list --path=api/v1
php artisan migrate:status
php artisan db:seed
php artisan queue:work
```

## Deployment

See [`../docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md) for the full server guide (Nginx/Apache,
PHP-FPM, HTTPS, production `.env`, Supervisor, frontend builds, CORS and smoke tests).

Production summary:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan queue:work   # or run it under Supervisor
```

- Set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL`, SMTP credentials, and
  `QUEUE_CONNECTION=database` if you want queued email delivery. The `jobs` table migration is
  included.
- Do not run the demo seeder in production; create the first administrator manually (see the
  deployment guide).
- Set the web server document root to `backend/public`.
- Restrict `config/cors.php` to the real frontend origin.

