# Implementation Log

## Project
- Name: Mobility Platform
- Stack: Laravel backend with Blade, Livewire, Tailwind CSS, and Alpine-ready frontend assets
- Purpose: Secure whitelist-based mobility application system

## Current Status
The backend is implemented as a Laravel 13 API with Sanctum-based admin authentication, cache-backed candidate verification tokens, whitelist-only candidate access, Excel import for `eligible_candidates`, application submission and retrieval endpoints, admin review/scoring/status/export endpoints, private file storage, audit logging, seeded score rule initialization for all three candidate categories, runtime settings management, and logout/token revocation. Critical workflows now have broad feature-test coverage across scoring, import, file uploads, status updates, export, settings enforcement, logout, the candidate portal web flow, and key admin web UI flows. A first usable Arabic RTL admin panel is implemented with Blade and Livewire for login, dashboard, applications, import, score rules, settings, secure file download, and session-based admin logout, and a first candidate portal UI is implemented for whitelist verification, session-backed browser access, application submission, and private document upload. Remaining gaps are mainly around full browser automation, richer admin CRUD, and some operational edge-case coverage.

## Completed Tasks

### Task: Laravel project setup
- Status: Completed
- Date: 2026-03-30
- Summary: Created a fresh Laravel 13 backend, installed required dependencies, configured API routing, environment defaults, and project documentation.
- Files:
  - composer.json
  - README.md
  - .env.example
  - bootstrap/app.php
  - config/auth.php
  - config/filesystems.php
  - config/mobility.php
- Notes:
  - Uses Laravel 13 with PHP 8.3 in the current workspace.
  - `laravel/sanctum` and `maatwebsite/excel` are installed.
  - API routes are enabled explicitly in `bootstrap/app.php`.

### Task: Database migrations
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented the main schema for admins, whitelist candidates, applications, files, scoring, settings, audit logs, and Sanctum tokens.
- Files:
  - database/migrations/0001_01_01_000000_create_users_table.php
  - database/migrations/2026_03_30_150500_create_personal_access_tokens_table.php
  - database/migrations/2026_03_30_150600_create_eligible_candidates_table.php
  - database/migrations/2026_03_30_150700_create_applications_table.php
  - database/migrations/2026_03_30_150800_create_application_files_table.php
  - database/migrations/2026_03_30_150900_create_score_rules_table.php
  - database/migrations/2026_03_30_151000_create_application_scores_table.php
  - database/migrations/2026_03_30_151100_create_application_score_totals_table.php
  - database/migrations/2026_03_30_151200_create_settings_table.php
  - database/migrations/2026_03_30_151300_create_audit_logs_table.php
- Notes:
  - `applications` is constrained to one record per `eligible_candidate_id`.
  - `users` is admin-only by design through the `role` field and middleware.
  - `settings` is exposed through API endpoints and an initial admin web settings panel.

### Task: Models and relationships
- Status: Completed
- Date: 2026-03-30
- Summary: Added Eloquent models and relationships for the implemented schema.
- Files:
  - app/Models/User.php
  - app/Models/EligibleCandidate.php
  - app/Models/Application.php
  - app/Models/ApplicationFile.php
  - app/Models/ScoreRule.php
  - app/Models/ApplicationScore.php
  - app/Models/ApplicationScoreTotal.php
  - app/Models/Setting.php
  - app/Models/AuditLog.php
  - app/Enums/ApplicationStatus.php
  - app/Enums/CandidateCategory.php
  - app/Enums/DestinationType.php
  - app/Enums/ScoreRuleInputType.php
  - app/Enums/UploadedByType.php
  - app/Enums/UserRole.php
- Notes:
  - Models use explicit `$fillable` definitions rather than open mass assignment.
  - Enums are used to centralize allowed values for important status/category fields.

### Task: Sanctum installation and admin authentication
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented admin login with Sanctum personal access tokens and admin-only route protection.
- Files:
  - app/Services/AdminAuthService.php
  - app/Http/Controllers/Admin/AuthController.php
  - app/Http/Middleware/EnsureAdminUser.php
  - app/Http/Requests/Admin/LoginRequest.php
  - config/auth.php
  - routes/api.php
- Notes:
  - `POST /api/login` returns a Sanctum bearer token.
  - Admin access is protected by both `auth:sanctum` and custom `admin` middleware.
  - Failed and successful admin login attempts are logged in `audit_logs`.

### Task: Excel import for eligible candidates
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented `.xlsx` import for the whitelist table with required heading validation, normalization, and upsert-style matching.
- Files:
  - app/Services/CandidateImportService.php
  - app/Imports/EligibleCandidatesImport.php
  - app/Http/Controllers/Admin/CandidateImportController.php
  - app/Http/Requests/Admin/ImportCandidatesRequest.php
  - routes/api.php
- Notes:
  - Import requires `passport_number`, `dossier_number`, and `birth_date` headings.
  - Matching is implemented as existing row lookup by `passport_number` or `dossier_number`, then update-or-create behavior.
  - Import events are logged to `audit_logs`.
  - Category values are validated against the allowed enum values.

### Task: Candidate verification flow
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented whitelist-only candidate verification with generic credential failure messaging, rate limiting, lockout logic, and temporary access token issuance.
- Files:
  - app/Services/CandidateVerificationService.php
  - app/Http/Controllers/Candidate/VerificationController.php
  - app/Http/Requests/Candidate/VerifyCandidateRequest.php
  - app/Http/Resources/Candidate/CandidateVerificationResource.php
  - app/Http/Resources/Candidate/CandidateProfileResource.php
  - app/Http/Middleware/EnsureCandidateVerified.php
  - app/Support/CandidateAccessData.php
  - app/Support/IdentityNormalizer.php
  - app/Providers/AppServiceProvider.php
  - routes/api.php
- Notes:
  - Verification requires an exact match on normalized `passport_number`, `dossier_number`, and `birth_date` with `is_active = true`.
  - Invalid matches return the generic message `Invalid credentials`.
  - Lockouts use cache counters keyed by IP and supplied identifiers.
  - Candidate access uses a cache-backed temporary bearer token, not Sanctum and not a database session.

### Task: Application API endpoints
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented candidate application submission, retrieval by passport, admin listing/detail, admin scoring, admin status update, and export.
- Files:
  - app/Services/ApplicationService.php
  - app/Services/AdminApplicationService.php
  - app/Http/Controllers/Candidate/ApplicationController.php
  - app/Http/Controllers/Admin/ApplicationController.php
  - app/Http/Requests/Candidate/StoreApplicationRequest.php
  - app/Http/Requests/Admin/ListApplicationsRequest.php
  - app/Http/Requests/Admin/ScoreApplicationRequest.php
  - app/Http/Requests/Admin/UpdateApplicationStatusRequest.php
  - app/Http/Resources/Candidate/ApplicationResource.php
  - app/Http/Resources/Admin/AdminApplicationResource.php
  - app/Exports/ApplicationsExport.php
  - routes/api.php
- Notes:
  - Candidate submission is restricted to a verified whitelist candidate only.
  - Candidate creation is never accepted from frontend payloads.
  - The implementation enforces one application per eligible candidate by updating or creating the same record.
  - Admin export returns an Excel download of filtered applications.

### Task: File upload system
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented private application file uploads for candidates and controlled admin download access.
- Files:
  - app/Services/ApplicationService.php
  - app/Http/Controllers/Candidate/ApplicationController.php
  - app/Http/Controllers/Admin/ApplicationFileController.php
  - app/Http/Requests/Candidate/UploadApplicationFileRequest.php
  - app/Http/Resources/Candidate/ApplicationFileResource.php
  - config/filesystems.php
  - config/mobility.php
  - routes/api.php
- Notes:
  - Files are stored under `storage/app/applications/{application_id}` via the `applications` disk.
  - Uploads validate MIME type and size using configured limits.
  - Stored filenames are randomized using UUIDs.
  - Raw storage paths are not exposed through public routes.

### Task: Validation layer
- Status: Completed
- Date: 2026-03-30
- Summary: Added Form Request validation for admin auth, import, application filters, scoring, status updates, candidate verification, candidate application submission, and file uploads.
- Files:
  - app/Http/Requests/Admin/LoginRequest.php
  - app/Http/Requests/Admin/ImportCandidatesRequest.php
  - app/Http/Requests/Admin/ListApplicationsRequest.php
  - app/Http/Requests/Admin/ScoreApplicationRequest.php
  - app/Http/Requests/Admin/UpdateApplicationStatusRequest.php
  - app/Http/Requests/Candidate/VerifyCandidateRequest.php
  - app/Http/Requests/Candidate/StoreApplicationRequest.php
  - app/Http/Requests/Candidate/UploadApplicationFileRequest.php
- Notes:
  - Controllers delegate input validation to Form Requests consistently.
  - Enum-backed validation is used for categories, statuses, and destination types.

### Task: Audit logging
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented internal audit logging for authentication, verification, imports, application submission, file uploads, scoring, and status updates.
- Files:
  - app/Services/AuditLogService.php
  - app/Services/AdminAuthService.php
  - app/Services/CandidateVerificationService.php
  - app/Services/CandidateImportService.php
  - app/Services/ApplicationService.php
  - app/Services/AdminApplicationService.php
  - database/migrations/2026_03_30_151300_create_audit_logs_table.php
- Notes:
  - Candidate-side logs intentionally have no `actor_user_id` because candidates are not `users`.
  - Audit logging is implemented manually, not via a third-party activity log package.

### Task: Seeders
- Status: Completed
- Date: 2026-03-30
- Summary: Added default admin seeding and updated the user factory to match the custom user schema.
- Files:
  - database/seeders/DatabaseSeeder.php
  - database/factories/UserFactory.php
- Notes:
  - Default seeded admin credentials are `admin` / `admin123`.
  - Password hashing is handled by the model cast.

### Task: Automated tests
- Status: Completed
- Date: 2026-03-30
- Summary: Added feature coverage for admin login, candidate verification, candidate application submission/retrieval, and basic health endpoint availability.
- Files:
  - tests/Feature/AdminAuthTest.php
  - tests/Feature/CandidateVerificationTest.php
  - tests/Feature/CandidateApplicationTest.php
  - tests/Feature/ExampleTest.php
- Notes:
  - `php artisan test` passes in the current codebase state.
  - Test coverage is present for the most critical authentication and whitelist path, but not yet comprehensive for all admin features.

### Task: Score rules initialization
- Status: Completed
- Date: 2026-03-30
- Summary: Added a dedicated, idempotent score rule seeding flow backed by a reusable configuration source for professors, assistants, and admins.
- Files:
  - config/score_rules.php
  - database/seeders/ScoreRuleSeeder.php
  - database/seeders/DatabaseSeeder.php
- Notes:
  - Rules are grouped by candidate category and use stable global `code` values.
  - Seeder uses `updateOrCreate` by `code`, so repeated runs remain safe.
  - Current score definitions are sensible initial placeholders and should be reviewed when final business scoring rules are confirmed.

### Task: Score rules read endpoint
- Status: Completed
- Date: 2026-03-30
- Summary: Added a lightweight admin endpoint to list score rules with optional category and active-status filtering.
- Files:
  - app/Services/AdminScoreRuleService.php
  - app/Http/Controllers/Admin/ScoreRuleController.php
  - app/Http/Requests/Admin/ListScoreRulesRequest.php
  - app/Http/Resources/Admin/ScoreRuleResource.php
  - routes/api.php
- Notes:
  - Endpoint: `GET /api/admin/score-rules`
  - Supported filters: `category`, `is_active`
  - This is read-only management support and does not yet include CRUD.

### Task: Admin scoring hardening and tests
- Status: Completed
- Date: 2026-03-30
- Summary: Hardened the scoring service to reject category-mismatched rules and added feature tests for the admin scoring workflow.
- Files:
  - app/Services/AdminApplicationService.php
  - tests/Feature/AdminScoringWorkflowTest.php
- Notes:
  - Scoring now rejects rules whose `category` does not match the application `category`.
  - Feature tests cover successful scoring, persistence, total calculation, unauthorized access, invalid payload rejection, category mismatch rejection, and score rule listing.
  - `php artisan test` passes after these changes.

### Task: Critical workflow feature coverage
- Status: Completed
- Date: 2026-03-30
- Summary: Added missing feature coverage for Excel import, candidate file uploads, admin status updates, and admin export. Also corrected the import service so heading-row collections from Laravel Excel are parsed reliably during real imports.
- Files:
  - tests/Feature/AdminImportCandidatesTest.php
  - tests/Feature/CandidateFileUploadTest.php
  - tests/Feature/AdminApplicationStatusUpdateTest.php
  - tests/Feature/AdminExportTest.php
  - app/Services/CandidateImportService.php
- Notes:
  - Import tests cover valid `.xlsx` import, invalid format rejection, missing required columns, upsert behavior, category validation, and audit logging.
  - Candidate upload tests cover valid upload, MIME validation, size validation, storage persistence, unauthorized access, and correct application linkage.
  - Admin status update tests cover successful updates, invalid status rejection, unauthorized access, audit logging, and persistence.
  - Export tests cover download response, filter behavior, admin-only access, and exported heading structure.
  - `php artisan test` currently passes with 32 tests and 101 assertions.

### Task: Settings management API and runtime enforcement
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented admin settings read/update endpoints backed by the existing `settings` table and enforced selected settings in candidate verification, application submission, import, and file upload flows.
- Files:
  - config/settings.php
  - app/Services/SettingsService.php
  - app/Http/Controllers/Admin/SettingsController.php
  - app/Http/Requests/Admin/UpdateSettingsRequest.php
  - app/Http/Resources/Admin/SettingsResource.php
  - app/Services/CandidateVerificationService.php
  - app/Services/ApplicationService.php
  - app/Services/CandidateImportService.php
  - app/Http/Requests/Candidate/UploadApplicationFileRequest.php
  - routes/api.php
- Notes:
  - Supported runtime settings are `application_window_enabled`, `application_start_at`, `application_end_at`, `max_file_size_mb`, `allowed_mime_types`, `candidate_verification_enabled`, and `import_enabled`.
  - Settings are stored as stable per-key records in `settings.value_json` and normalized on read.
  - Candidate verification is blocked when disabled.
  - Candidate application submission is blocked when the application window is enabled and the current time is outside configured bounds.
  - Candidate import is blocked when disabled.
  - Candidate upload validation now uses runtime-configured file size and MIME rules from settings.

### Task: Admin logout and token revocation
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented admin logout at `POST /api/logout` and revoked only the current Sanctum token.
- Files:
  - app/Services/AdminAuthService.php
  - app/Http/Controllers/Admin/AuthController.php
  - routes/api.php
- Notes:
  - Logout requires authenticated admin access.
  - The current token is deleted via Sanctum token revocation.
  - Logout actions are recorded in `audit_logs`.

### Task: Settings and logout feature tests
- Status: Completed
- Date: 2026-03-30
- Summary: Added feature tests for settings read/update access, runtime enforcement, logout revocation, revoked-token denial, and audit logging.
- Files:
  - tests/Feature/AdminSettingsAndRuntimeTest.php
  - tests/Feature/CandidateFileUploadTest.php
- Notes:
  - Tests cover admin settings fetch/update, unauthorized settings access, verification blocked by settings, submission blocked outside the allowed window, import blocked when disabled, logout revocation, revoked-token denial, and audit logs for settings update and logout.
  - `php artisan test` currently passes with 41 tests and 137 assertions.


### Task: First admin panel UI
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented the first usable Arabic-first RTL admin panel on top of the existing backend using Blade, Livewire, and Tailwind CSS, including session-based admin login, dashboard, applications list/detail review screens, import screen, settings screen, score rules screen, reusable layout/components, secure web file download, and web logout.
- Files:
  - composer.json
  - package-lock.json
  - bootstrap/app.php
  - routes/web.php
  - app/Services/AdminAuthService.php
  - app/Http/Middleware/EnsureAdminWebUser.php
  - app/Http/Controllers/Web/AdminAuthController.php
  - app/Http/Controllers/Web/AdminFileDownloadController.php
  - app/Livewire/Admin/DashboardPage.php
  - app/Livewire/Admin/Applications/IndexPage.php
  - app/Livewire/Admin/Applications/ShowPage.php
  - app/Livewire/Admin/ImportPage.php
  - app/Livewire/Admin/SettingsPage.php
  - app/Livewire/Admin/ScoreRulesPage.php
  - resources/views/layouts/admin.blade.php
  - resources/views/auth/admin-login.blade.php
  - resources/views/livewire/admin/dashboard-page.blade.php
  - resources/views/livewire/admin/applications/index-page.blade.php
  - resources/views/livewire/admin/applications/show-page.blade.php
  - resources/views/livewire/admin/import-page.blade.php
  - resources/views/livewire/admin/settings-page.blade.php
  - resources/views/livewire/admin/score-rules-page.blade.php
  - resources/views/components/admin/page-header.blade.php
  - resources/views/components/admin/stat-card.blade.php
  - resources/views/components/admin/section-card.blade.php
  - resources/views/components/admin/status-badge.blade.php
  - resources/css/app.css
- Notes:
  - The web admin UI uses Laravel session authentication for browser access while keeping Sanctum token authentication intact for the API.
  - The visual direction is Arabic-first, RTL, and institution-oriented with a charcoal and gold palette inspired by the legacy administrative page.
  - Application review, scoring, status updates, import, and settings screens reuse existing services and domain models rather than reimplementing backend rules in JavaScript.
  - Score rules are read-only in the UI for now, matching the current backend capability.
  - Candidate-facing UI was not part of this step.


### Task: Admin panel UX refinement
- Status: Completed
- Date: 2026-03-30
- Summary: Refined the Blade and Livewire admin UI for safer and clearer daily administrative use, especially around application review, scoring visibility, import confirmations, status changes, alerts, and settings descriptions.
- Files:
  - app/Livewire/Admin/Applications/ShowPage.php
  - app/Services/CandidateImportService.php
  - app/Imports/EligibleCandidatesImport.php
  - resources/views/layouts/admin.blade.php
  - resources/views/livewire/admin/applications/show-page.blade.php
  - resources/views/livewire/admin/applications/index-page.blade.php
  - resources/views/livewire/admin/import-page.blade.php
  - resources/views/livewire/admin/settings-page.blade.php
  - resources/views/components/admin/status-badge.blade.php
  - resources/css/app.css
- Notes:
  - The application review page is now split more clearly into candidate info, application info, uploaded files, scoring, and status update sections.
  - The scoring area now exposes a live total preview driven by current base score plus the admin extra-points input, without changing backend scoring rules.
  - Status updates and import actions now use confirmation modals in the admin web UI.
  - Import summaries now show inserted and updated counts in addition to total processed rows.
  - Settings labels now include clearer descriptions and warnings for sensitive toggles.
  - These changes were limited to UX and presentation improvements plus import-result reporting; core business rules and backend enforcement remain unchanged.

### Task: First candidate portal UI
- Status: Completed
- Date: 2026-03-30
- Summary: Implemented the first usable Arabic RTL candidate portal with a public verification page, verified candidate portal page, application submission form, private file upload section, summary/review panel, candidate session handling, and reusable candidate layout/components on top of the existing whitelist-based backend.
- Files:
  - routes/web.php
  - bootstrap/app.php
  - app/Services/CandidatePortalAccessService.php
  - app/Http/Middleware/EnsureCandidateWebVerified.php
  - app/Http/Controllers/Web/CandidateAuthController.php
  - app/Livewire/Candidate/VerifyPage.php
  - app/Livewire/Candidate/PortalPage.php
  - resources/views/layouts/candidate.blade.php
  - resources/views/livewire/candidate/verify-page.blade.php
  - resources/views/livewire/candidate/portal-page.blade.php
  - resources/views/components/candidate/section-card.blade.php
  - resources/views/components/candidate/readonly-field.blade.php
  - resources/views/components/candidate/status-badge.blade.php
  - config/mobility.php
- Notes:
  - The candidate web flow reuses the existing backend verification, application submission, file upload, and runtime settings services rather than reimplementing business rules in the UI.
  - Browser access for candidates is session-based and backed by the existing cache token issued from `CandidateVerificationService`.
  - The portal keeps candidate identity and category read-only, derived only from the whitelist record.
  - The UI reflects runtime restrictions for verification availability, application-window state, and upload constraints while still deferring final enforcement to backend services.
  - During final verification, `config/mobility.php` was corrected to cast numeric env settings to integers so candidate verification lock and TTL logic works reliably in runtime and tests.


### Task: Web UI interaction tests
- Status: Completed
- Date: 2026-03-30
- Summary: Added browser-oriented and component-oriented tests for the candidate portal web flow and the main admin web UI routes and Livewire interactions.
- Files:
  - tests/Feature/CandidatePortalUiTest.php
  - tests/Feature/AdminWebUiTest.php
  - resources/views/layouts/candidate.blade.php
- Notes:
  - Candidate coverage validates the verification page load, successful and failed verification responses, verified portal access, unverified redirect behavior, application save/update visibility in the portal, uploaded file visibility in the portal, runtime restriction messaging, and read-only identity/category behavior.
  - Admin coverage validates the web login page, web login submission, dashboard access, applications list access, application review access, scoring interaction via Livewire, import page confirmation-related UI presence plus import action execution, settings update via Livewire, and unauthorized redirects.
  - Candidate interaction tests intentionally mix web-route assertions with the existing HTTP candidate flows because direct Livewire component testing for the candidate layout currently collides with session-bound rendering details; browser automation is still pending.

## Pending Tasks
- Add browser or Livewire interaction tests for the refined admin review, import confirmation, and settings flows.
- Add browser or Livewire interaction tests for the candidate verification page, verified candidate portal flow, and candidate-side file upload interactions.
- Add CRUD or richer management endpoints and screens for `score_rules` if business users need in-app maintenance instead of seeding/database updates.
- Add tests for candidate lockout behavior, cross-candidate access denial cases, and admin file download authorization nuances.
- Add optional setting change history views or per-setting help tooltips if operations staff need more audit context inside the UI.
- Add stronger operational documentation for production deployment, queue usage, storage permissions, and admin web session configuration.
- Continue responsive refinement and browser validation for smaller screens, especially long tables, modals, and dense review forms.

## Known Issues / Risks
- Candidate access tokens are cache-based and temporary. This is functional, but access will be invalidated if cache is flushed or misconfigured.
- Candidate lockout is keyed by IP plus identifiers. This is acceptable for now but may need refinement behind proxies or shared networks.
- Candidate verification logging stores the submitted identifiers in `audit_logs.details_json`, which is security-sensitive data and should be treated carefully in production retention policies.
- The import logic validates required headings but does not currently validate every optional column shape beyond category and normalized date parsing.
- Score rules are seeded and readable via API, but there is still no admin CRUD for editing them inside the application.
- Current seeded score values and metadata are intentionally initial placeholders, not confirmed final business rules.
- Settings are persisted per key and enforced at runtime, but there is no setting cache layer or change history beyond audit logs.
- The new admin web UI does not yet have browser-level automated tests; current automated coverage remains API-focused.
- The first candidate portal UI is implemented, but it does not yet include browser-level automation, candidate-side document download, or additional helper guidance beyond the current first-step workflow.
- Current UI automation is route- and Livewire-oriented rather than full browser automation; modal behavior and final client-side nuances are still not covered by a real browser runner.
- The first admin UI is operational and now includes confirmation modals and stronger alerts, but it still does not include richer dashboards or full CRUD management for score rules and other reference data.
- Automated tests now cover the main import, upload, status update, export, scoring, login, verification, application submission, settings, and logout flows, but still do not cover every operational edge case.
- The implementation enforces one application per eligible candidate. This is intentional in code but should be confirmed against future business changes.

## Next Recommended Tasks
- Add browser-oriented tests or Livewire component tests for login, navigation, application review, scoring interactions, import confirmations, and settings updates.
- Decide whether score rule maintenance should remain seed/config driven or whether admin CRUD is required.
- Add tests for candidate lockout timing, admin file download authorization details, and more import/export edge conditions.
- Consider adding inline per-rule scoring hints or read-only score-rule metadata on the review page if reviewers need even faster high-volume data entry.
- Review audit log retention and masking policy for sensitive verification data.
- Decide whether candidate-side access should also support explicit token/session revocation.
- Review whether candidate access should stay cache-based or move to a more explicit persistent token/session model.

## Notes for Future Review
- Excel import is implemented and working in code through Laravel Excel.
- Whitelist verification is implemented and working in code through `CandidateVerificationService` and `EnsureCandidateVerified` middleware.
- File storage is implemented and working in code with private storage and admin download controller access.
- Admin authentication is implemented and working in code through Laravel Sanctum.
- Score rule initialization is implemented and working in code through `ScoreRuleSeeder` and `config/score_rules.php`.
- The admin scoring workflow is now covered by feature tests and rejects category-mismatched score rules.
- Excel import, candidate file upload, admin status update, and admin export are now all covered by feature tests.
- Runtime settings management is implemented and actively enforced in verification, submission, import, and upload flows.
- Admin logout is implemented for both API token revocation and web session termination.
- A first Arabic RTL admin panel is implemented and reachable through web routes under `/admin` with session-based admin access.
- The admin review page, applications table, import screen, and settings screen have been refined for stronger production-facing usability.
- The implementation follows a service-layer pattern rather than putting business logic in controllers.
- The README is aligned with the current implementation and includes setup commands for a clean local run.
### Task: ط·ع¾ط·آ­ط·آ³ط¸ظ¹ط¸â€  ط·ع¾ط·آ¬ط·آ±ط·آ¨ط·آ© ط·آµط¸ظ¾ط·آ­ط·آ© ط·آ§ط¸â€‍ط·آ§ط·آ³ط·ع¾ط¸ظ¹ط·آ±ط·آ§ط·آ¯ ط¸ظ¾ط¸ظ¹ ط¸â€‍ط¸ث†ط·آ­ط·آ© ط·آ§ط¸â€‍ط·آ¥ط·آ¯ط·آ§ط·آ±ط·آ©
- Status: Completed
- Date: 2026-03-30
- Summary: ط·ع¾ط¸â€¦ ط·ع¾ط·آ­ط·آ³ط¸ظ¹ط¸â€  ط¸ث†ط·آ§ط·آ¬ط¸â€،ط·آ© ط·آ§ط·آ³ط·ع¾ط¸ظ¹ط·آ±ط·آ§ط·آ¯ ط·آ§ط¸â€‍ط¸â€¦ط·ع¾ط·آ±ط·آ´ط·آ­ط¸ظ¹ط¸â€  ط·آ¯ط·آ§ط·آ®ط¸â€‍ ط¸â€‍ط¸ث†ط·آ­ط·آ© ط·آ§ط¸â€‍ط·آ¥ط·آ¯ط·آ§ط·آ±ط·آ© ط·آ¨ط·آ­ط¸ظ¹ط·آ« ط·ع¾ط·آ¹ط·آ±ط·آ¶ ط·آ±ط·آ³ط·آ§ط¸â€‍ط·آ© ط¸â€ ط·آ¬ط·آ§ط·آ­ ط¸ث†ط·آ§ط·آ¶ط·آ­ط·آ© ط·آ¨ط·آ¹ط·آ¯ ط·ع¾ط¸â€ ط¸ظ¾ط¸ظ¹ط·آ° ط·آ§ط¸â€‍ط·آ¹ط¸â€¦ط¸â€‍ط¸ظ¹ط·آ© ط¸â€¦ط·آ¹ ط·آ£ط·آ¹ط·آ¯ط·آ§ط·آ¯ ط·آ§ط¸â€‍ط·آ³ط·آ¬ط¸â€‍ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ¬ط·آ¯ط¸ظ¹ط·آ¯ط·آ© ط¸ث†ط·آ§ط¸â€‍ط¸â€¦ط·آ­ط¸ظ¹ط¸â€ ط·آ©ط·إ’ ط¸ث†ط·آ±ط·آ³ط·آ§ط¸â€‍ط·آ© ط·آ®ط·آ·ط·آ£ ط·آ¹ط·آ±ط·آ¨ط¸ظ¹ط·آ© ط¸â€¦ط·آ¨ط·آ§ط·آ´ط·آ±ط·آ© ط·آ¹ط¸â€ ط·آ¯ ط¸ظ¾ط·آ´ط¸â€‍ ط·آ§ط¸â€‍ط·آ§ط·آ³ط·ع¾ط¸ظ¹ط·آ±ط·آ§ط·آ¯.
- Files:
  - app/Livewire/Admin/ImportPage.php
  - resources/views/livewire/admin/import-page.blade.php
  - tests/Feature/AdminWebUiTest.php
- Notes:
  - ط·ع¾ط¸â€¦ ط·آ§ط¸â€‍ط·آ§ط·آ¹ط·ع¾ط¸â€¦ط·آ§ط·آ¯ ط·آ¹ط¸â€‍ط¸â€° ط·آ§ط¸â€‍ط¸â€ ط·ع¾ط·آ§ط·آ¦ط·آ¬ ط·آ§ط¸â€‍ط·ع¾ط¸ظ¹ ط¸ظ¹ط·آ±ط·آ¬ط·آ¹ط¸â€،ط·آ§ CandidateImportService ط·آ¯ط¸ث†ط¸â€  ط·ع¾ط·ط›ط¸ظ¹ط¸ظ¹ط·آ± ط¸â€¦ط¸â€ ط·آ·ط¸â€ڑ ط·آ§ط¸â€‍ط·آ¨ط·آ§ط¸ئ’ط¸â€ ط·آ¯.
  - ط·ع¾ط¸â€¦ط·ع¾ ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط·ع¾ط·ط›ط·آ°ط¸ظ¹ط·آ© ط·آ±ط·آ§ط·آ¬ط·آ¹ط·آ© ط¸â€¦ط·آ±ط·آ¦ط¸ظ¹ط·آ© ط·آ¯ط·آ§ط·آ®ط¸â€‍ ط·آ§ط¸â€‍ط·آµط¸ظ¾ط·آ­ط·آ© ط¸â€ ط¸ظ¾ط·آ³ط¸â€،ط·آ§ ط·آ¨ط·آ¯ط¸â€‍ ط·آ§ط¸â€‍ط·آ§ط·آ¹ط·ع¾ط¸â€¦ط·آ§ط·آ¯ ط¸ظ¾ط¸â€ڑط·آ· ط·آ¹ط¸â€‍ط¸â€° ط·آ§ط¸â€‍ط·ع¾ط¸â€ ط·آ¨ط¸ظ¹ط¸â€، ط·آ§ط¸â€‍ط·آ¹ط·آ§ط¸â€¦ ط¸ظ¾ط¸ظ¹ ط·آ§ط¸â€‍ط·ع¾ط·آ®ط·آ·ط¸ظ¹ط·آ·.
  - ط¸â€¦ط·آ§ ط·آ²ط·آ§ط¸â€‍ ط¸â€¦ط¸â€‍ط·آ®ط·آµ ط·آ§ط¸â€‍ط¸â€ ط·ع¾ط·آ§ط·آ¦ط·آ¬ ط·آ§ط¸â€‍ط·آ¬ط·آ§ط¸â€ ط·آ¨ط¸ظ¹ ط¸ظ¹ط·آ¹ط·آ±ط·آ¶ inserted_count ط¸ث† updated_count ط¸ث† rows ط¸ث† imported_at ط·آ¨ط·آ¹ط·آ¯ ط·آ§ط¸â€‍ط¸â€ ط·آ¬ط·آ§ط·آ­.
### Task: ط¯ط¹ظ… ط±ط¤ظˆط³ ط£ط¹ظ…ط¯ط© ط¨ط¯ظٹظ„ط© ظ„ظ…ظ„ظپط§طھ Excel ط§ظ„ط­ط§ظ„ظٹط©
- Status: Completed
- Date: 2026-03-30
- Summary: طھظ… طھط­ط³ظٹظ† ظ…ظ†ط·ظ‚ ط§ط³طھظٹط±ط§ط¯ ط§ظ„ظ…طھط±ط´ط­ظٹظ† ظ„ظٹط¯ط¹ظ… ط±ط¤ظˆط³ ط£ط¹ظ…ط¯ط© ط¨ط¯ظٹظ„ط© ظ…ط³طھط®ط¯ظ…ط© ظپط¹ظ„ظٹظ‹ط§ ظپظٹ ظ…ظ„ظپط§طھ Excel ط§ظ„ط­ط§ظ„ظٹط© ظ…ط«ظ„ passport ظˆ dossier ظˆ date_naissance ظˆ faculte ظˆ adresseطŒ ط­طھظ‰ ظ„ط§ ظٹظپط´ظ„ ط§ظ„ط§ط³طھظٹط±ط§ط¯ ظ‚ط¨ظ„ طھظˆظپظٹط± ظ†ظ…ظˆط°ط¬ ط§ظ„طھطµط¯ظٹط± ط§ظ„ظ‚ظٹط§ط³ظٹ.
- Files:
  - app/Services/CandidateImportService.php
  - tests/Feature/AdminImportCandidatesTest.php
- Notes:
  - طھظ…طھ ط¥ط¶ط§ظپط© ط·ط¨ظ‚ط© alias mapping ط¯ط§ط®ظ„ ط®ط¯ظ…ط© ط§ظ„ط§ط³طھظٹط±ط§ط¯ ظپظ‚ط· ط¯ظˆظ† طھط؛ظٹظٹط± ظ…ط®ط·ط· ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ.
  - ط§ظ„ط£ط¹ظ…ط¯ط© ط§ظ„ط¥ظ„ط²ط§ظ…ظٹط© ظ…ط§ ط²ط§ظ„طھ ظ†ظپط³ظ‡ط§ ظ…ظ†ط·ظ‚ظٹظ‹ط§: passport_number ظˆ dossier_number ظˆ birth_dateطŒ ظ„ظƒظ† ظٹظ…ظƒظ† طھظˆظپظٹط±ظ‡ط§ ط¹ط¨ط± ط±ط¤ظˆط³ ط¨ط¯ظٹظ„ط© ظ…ط¹ط±ظˆظپط©.
  - ظ…ط§ ط²ط§ظ„ ط²ط± طھطµط¯ظٹط± ظ†ظ…ظˆط°ط¬ ط§ظ„ظ…ظ„ظپ ط§ظ„ظ‚ظٹط§ط³ظٹ ط؛ظٹط± ظ…ظ†ظپط° ط¨ط¹ط¯طŒ ظˆظ‡ظˆ ط§ظ„طھط­ط³ظٹظ† ط§ظ„طھط§ظ„ظٹ ط§ظ„ظ…ظ‚طھط±ط­.
### Task: تحسين إشعارات الخطأ في صفحة ولوج المترشح
- Status: Completed
- Date: 2026-03-30
- Summary: تم تحسين صفحة التحقق الخاصة بالمترشح لعرض رسالة خطأ عربية واضحة داخل الصفحة عند فشل الولوج أو رفض التحقق، مع إبقاء الرسائل العامة غير كاشفة لتفاصيل الأمان.
- Files:
  - app/Livewire/Candidate/VerifyPage.php
  - resources/views/livewire/candidate/verify-page.blade.php
  - tests/Feature/CandidatePortalUiTest.php
- Notes:
  - تمت إضافة تنبيه عام داخل نموذج التحقق نفسه بدل الاعتماد فقط على أخطاء التخطيط العام.
  - تمت إضافة رسائل أسفل الحقول ورسالة عامة لحالات credentials و settings.
  - لم يتم تغيير منطق التحقق الخلفي، فقط تحسين تغذية الواجهة الراجعة للمترشح.