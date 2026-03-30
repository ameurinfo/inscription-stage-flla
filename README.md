# Mobility Platform Backend

Production-grade Laravel API for a closed mobility application workflow. Candidates cannot self-register. Only candidates pre-imported into the whitelist table from Excel may verify and submit an application.

## Prerequisites

- PHP 8.2 or newer
- Composer 2+
- MySQL or PostgreSQL
- Required PHP extensions for Laravel and Excel import, including `zip`, `mbstring`, `openssl`, `pdo`, and the matching `pdo_mysql` or `pdo_pgsql` driver

## Installation

1. Install dependencies:
   `composer install`
2. Copy the environment file:
   `Copy-Item .env.example .env`
3. Generate the app key:
   `php artisan key:generate`
4. Configure database credentials in `.env`
5. Run migrations:
   `php artisan migrate`
6. Seed the default admin:
   `php artisan db:seed`
7. Start the local API server:
   `php artisan serve`

## Environment Variables

Use `.env.example` as the baseline. Important values:

- `APP_NAME="Mobility Platform"`
- `APP_URL=http://localhost:8000`
- `DB_CONNECTION=mysql` or `pgsql`
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1,localhost:3000,127.0.0.1:3000`
- `APPLICATION_FILESYSTEM_DISK=applications`
- `CANDIDATE_ACCESS_TTL_MINUTES=30`
- `CANDIDATE_MAX_FAILED_ATTEMPTS=5`
- `CANDIDATE_LOCK_MINUTES=15`
- `VERIFY_RATE_LIMIT_PER_MINUTE=10`
- `APPLICATION_FILE_MAX_SIZE_KB=5120`

## Database Setup

The main tables are:

- `eligible_candidates` for the Excel-imported whitelist
- `users` for admins only
- `applications`, `application_files`, `score_rules`, `application_scores`, `application_score_totals`
- `settings`, `audit_logs`, `personal_access_tokens`

Candidates must exist in `eligible_candidates` before they can access the platform.

## File Storage Setup

Application files are stored privately under `storage/app/applications/{application_id}`. Files are never exposed by raw path. Admin downloads go through a controller.

## Running The Project

Use:

- `php artisan serve`
- `php artisan queue:work` if you later move imports or exports to queued jobs
- `php artisan test` to run the automated test suite

## Default Admin Credentials

- Username: `admin`
- Password: `admin123`

Change the default password immediately in non-local environments.

## Excel Import Notes

Endpoint: `POST /api/admin/import-candidates`

Requirements:

- File must be `.xlsx`
- Heading row must include `passport_number`, `dossier_number`, and `birth_date`
- Matching uses `passport_number` or `dossier_number`
- Identifiers are normalized before storage
- Import activity is logged in `audit_logs`

## Main API Endpoints

Public:

- `POST /api/login`
- `POST /api/verify-candidate`

Candidate token protected:

- `POST /api/applications`
- `GET /api/applications/{passport}`
- `POST /api/applications/{application}/files`

Admin Sanctum protected:

- `POST /api/admin/import-candidates`
- `GET /api/admin/applications`
- `GET /api/admin/applications/{id}`
- `POST /api/admin/applications/{id}/score`
- `POST /api/admin/applications/{id}/status`
- `GET /api/admin/export`
- `GET /api/admin/files/{file}`

## Security Notes

- Admin authentication uses Laravel Sanctum personal access tokens
- Candidate access is temporary and only issued after whitelist verification
- Candidate verification is rate-limited and locked after repeated failures
- Validation is enforced through Form Requests
- Business logic lives in services, not controllers
- File uploads are validated for MIME type and size before storage
- Audit logs capture admin auth, candidate verification, imports, submission, scoring, status changes, and uploads
