# Innovation Roadmap Platform Progress

## Project overview

The Innovation Roadmap Platform is an internal application for tracking innovations, viewing work by team and calendar quarter, and reviewing innovation activity. Approved MVP scope and decisions are recorded in `REQUIREMENTS.md` and `DECISIONS.md`.

## Existing project setup

- Single Laravel application with Laravel 12.75.0 and PHP 8.2+.
- React 19, TypeScript, Inertia Laravel 2.0.28 / Inertia React 2, Tailwind CSS 4, and MySQL.
- Laravel routes and middleware configuration are in `routes/` and `bootstrap/app.php`; Inertia pages are in `resources/js/pages/`.
- Existing application areas include the welcome page, authenticated Roadmap and Overview pages, the original starter-kit dashboard, authentication, and profile/password/appearance settings.
- The pre-Stage 1 baseline contained only Laravel foundation tables. Stage 1 added the approved team, membership, innovation, and activity-history tables.
- Existing public registration, login, password reset, email verification, and account settings are preserved. No platform role assignment or authorization implementation is present.
- The initial documentation milestone did not change application code, authentication behavior, migrations, database tables, or records.

## Completed milestones

- Product purpose, platform areas, initial team/status/type values, and initial open questions documented.
- Current Laravel/Inertia/React architecture and application flow documented.
- Existing database baseline and design principles documented.
- Server-side authorization, IDOR/BOLA, validation, mass-assignment, XSS/output encoding, Inertia data, CSRF, and activity-history guidance documented.
- **Initial MVP product decisions approved and recorded** in `DECISIONS.md` and reflected consistently in `REQUIREMENTS.md`, `ARCHITECTURE.md`, `DATABASE.md`, and `SECURITY.md`.
- Cross-document documentation update completed without changing application source, authentication, migrations, database tables, or records.
- **Stage 1 complete:** approved database migrations were applied and verified against MySQL without resetting existing records.
- **Stage 2 complete:** Eloquent models and relationships were implemented and covered by focused relationship tests.
- **Stage 3 complete:** backed enums, factories, and the idempotent initial team seeder were implemented and verified.
- **Stage 4 complete:** focused database constraint tests and the full Pest suite passed. The full suite reported 45 tests and 182 assertions.
- SQLite in-memory verification confirmed `PRAGMA foreign_keys = 1`; invalid membership, manager, responsible-person, date-order, archive-metadata, activity, and restrictive-delete operations were rejected. SQLite trigger checks for date order and archive metadata were exercised by tests.
- Eloquent backed-enum casts accepted each approved status, type, and priority and rejected unapproved values; HTTP/FormRequest validation is not implemented yet and remains unverified.
- Laravel Boost read-only inspection reported MySQL 8.4.13, `@@foreign_key_checks = 1`, a `+00:00` session timezone, and both innovation CHECK constraints as `ENFORCED = YES`. MySQL invalid-write behavior was not exercised because a safe MySQL integration-test connection is not configured.
- Laravel Pint passed for the Stage 4 test file. No migrations or database schema were changed in Stage 4, and no existing database records were deleted.
- **Stage 5 complete:** added an authenticated Inertia Roadmap page based on the supplied mockup, with timeline/list views, functional team/status filters, selected-item details, and sample-only change history. The implementation uses the approved team and status values and calendar-quarter date placement.
- The mockup was available as `docs/design/innovation-roadmap-mockup.png`; the requested `.webp` filename was not present.
- The Roadmap is available at `/roadmap`. Stage 5.1 added the separate `/overview` route; `/dashboard` remains the original starter page.
- The page uses typed dummy data only. No database integration, CRUD behavior, authentication changes, migrations, or authorization changes were added. Who-it-affects, contact, source, last-updated, and history detail values are preview data.
- `npm run build` passed and produced the Roadmap bundle. The full Laravel suite passed with 45 tests and 182 assertions. Laravel Pint passed for `routes/web.php`.
- `node_modules/.bin/tsc --noEmit` reported four errors in untouched starter files: generic form types in `auth/login.tsx`, `auth/register.tsx`, and `auth/reset-password.tsx`, and a `MixBlendMode` value in `welcome.tsx`. It reported no errors in the new Roadmap files.
- **Stage 5.1 complete:** extracted the COO-inspired header and Roadmap/Overview navigation into a shared Innovation Roadmap layout. Both `/roadmap` and `/overview` use it; active navigation state follows the current page.
- Both application routes remain inside the existing `auth` middleware group. The `/dashboard` route and starter-kit layout were left unchanged.
- **Stage 6 complete:** implemented the Overview UI with total/status KPI cards, a status-count bar visualization, upcoming releases, and a searchable, filterable, sortable, paginated innovation register.
- Overview data reuses the typed Roadmap sample entries and adds separately labeled sample responsible-person values. Missing release dates are excluded from upcoming releases and counted as unscheduled; no chart package, database connection, CRUD, role logic, or authentication changes were added.
- Stage 6 verification: `npm run build` passed; the focused Roadmap/Overview and Dashboard feature tests passed (6 tests, 27 assertions). TypeScript reported only the four pre-existing errors in untouched auth and welcome starter pages, with none in the Overview implementation.
- **Stage 7.1 complete:** read-only backend readiness review confirmed all nine migrations have run against MySQL 8.4.13, the expected roadmap tables, relationships, indexes, restrictive foreign keys, date/archive checks, UTC connection timezone, and zero pending migrations. Counts at inspection were one existing user and zero teams, memberships, manager assignments, innovations, or activities. No user or team records were created.
- `TeamSeeder` creates only the six approved team rows; `DatabaseSeeder` also creates a test user. The full seeder was not run. The focused SQLite in-memory database, factory/seeder, and model relationship tests passed (18 tests, 118 assertions). MySQL was inspected read-only; invalid-write integration tests are not configured.
- **Stage 7.2 complete:** synchronized requirements, architecture, database, security, decisions, schema, and progress documentation with the implemented schema and current UI. No application code, migrations, authentication behavior, or database records changed during this documentation milestone.
- **Stage 7.3 complete:** ran only `php artisan db:seed --class="Database\Seeders\TeamSeeder"` against the configured MySQL connection. Read-only verification confirmed the six approved teams (ITA, DATA, ITS, Corporate, Research, Other), one existing user, and zero team memberships or manager assignments. No users or assignments were created.
- **Stage 7.4 complete:** replaced Overview sample records with explicit, database-backed Inertia props. KPIs and status counts use all active innovations; upcoming releases show the nearest five active release dates from today; the register supports validated title search, team/status/type filters, allowlisted sorting, and server-side five-row pagination with valid query parameters preserved. Archived innovations are excluded, and team/responsible-person names are loaded through their relationships. Focused Overview and navigation tests passed (16 tests, 259 assertions); the full Pest suite passed (61 tests, 441 assertions), Pint and changed-file Prettier checks passed, and the production build succeeded. TypeScript still reports four errors in untouched starter auth/welcome files; no errors point to Overview files.
- **Stage 7.5 complete:** replaced Roadmap sample records with explicit, database-backed Inertia props from the authenticated route. Active innovations are eager-loaded with team, responsible person, creator, activities, and actors; team/status filters are validated and applied server-side. Activity history shows persisted event types, UTC timestamps, actors, and old/new status or release-date details without description snapshots. Calendar quarter columns are generated across the filtered records' full date span, including multiple years; start-date-only items appear in their start quarter and undated items appear under Unscheduled. Focused Roadmap tests passed (10 tests, 155 assertions), existing guest/auth and Overview tests passed (16 tests, 259 assertions), Pint and changed-file Prettier checks passed, and the production build succeeded. TypeScript still reports four errors in untouched starter auth/welcome files; none point to Roadmap files. No MySQL writes, schema changes, or permission changes were made.
- **Stage 7.6 complete:** verified that Overview and Roadmap render controller-generated Inertia props from Eloquent queries, with no frontend sample-record data. Confirmed Overview KPIs/status totals, the nearest five upcoming releases, search and filters, all allowlisted sorts, and five-row pagination; confirmed Roadmap team/status filters, multi-year calendar-quarter placement, date-only/unscheduled placement, both views' shared data source, details, and persisted activity summaries. Both controllers use the `active` scope, and their eager-loaded relationships keep query counts constant as matching records grow. Archived records are covered as excluded, and empty-result payloads are covered for both pages. Guest redirects are covered. Added focused SQLite in-memory assertions for the five-release cap, discriminating team sort order, query-count stability, and omission of raw activity details. Read-only inspection of the configured database found zero innovation and activity records, so current live pages correctly return empty innovation data until records exist. Full Pest suite passed (73 tests, 603 assertions), Laravel Pint passed, and `npm run build` passed. No schema/migration changes, MySQL writes, real records, CRUD, or permission work occurred. Browser-level interaction tests are not installed; Timeline/List controls and empty-state branches were source-reviewed and included in the successful production build.
- **Stage 7.7 complete:** added the separate `DevelopmentDataSeeder`, guarded to `local` and `testing` environments and not called by `DatabaseSeeder`. It creates 18 deterministic sample innovations (three per team), three development-only non-admin users, six team memberships, and 54 activities. It uses no manager assignments, does not alter the existing user, and aborts on reserved user/title collisions; repeated local runs created no duplicates. The configured local MySQL database was confirmed as `127.0.0.1` / `innovation_roadmap` before running the seeder twice. Read-only verification after both runs found 18 distinct sample titles, all six teams, all approved statuses/types/priorities, 12 innovations with both dates, three start-only, one release-only, two unscheduled, zero responsible-person membership violations, and zero manager assignments. Seeder-focused Pest tests passed (4 tests, 165 assertions); combined with existing factory/seeder coverage, 9 tests and 194 assertions passed. Pint passed. No schema/migration changes, login changes, admin grants, manager assignments, or changes to `DatabaseSeeder` were made.

  Run the development data seeder only after confirming `php artisan env` reports `local` and the database host/name point to the development database:

  ```shell
  php artisan db:seed --class="Database\Seeders\DevelopmentDataSeeder" --no-interaction
  ```

  Verify the sample count and team spread with read-only queries:

  ```sql
  SELECT COUNT(*) AS samples, COUNT(DISTINCT title) AS distinct_titles
  FROM innovations
  WHERE title LIKE 'DEV SAMPLE - %';

  SELECT teams.name, COUNT(innovations.id) AS samples
  FROM teams
  LEFT JOIN innovations
    ON innovations.owning_team_id = teams.id
   AND innovations.title LIKE 'DEV SAMPLE - %'
  GROUP BY teams.name
  ORDER BY teams.name;

  SELECT COUNT(*) AS invalid_responsible_memberships
  FROM innovations
  LEFT JOIN team_memberships
    ON team_memberships.user_id = innovations.responsible_user_id
   AND team_memberships.team_id = innovations.owning_team_id
  WHERE innovations.title LIKE 'DEV SAMPLE - %'
    AND innovations.responsible_user_id IS NOT NULL
    AND team_memberships.user_id IS NULL;
  ```

  The expected results are 18 distinct sample titles, three samples per team, and zero invalid responsible memberships. Review activity history by joining `innovation_activities` to sample innovations and grouping by `event_type`.

## Approved MVP decisions

- Users may belong to multiple teams; team managers must be members of every team they are assigned to manage. Manager assignments remain separate from membership; membership alone grants no management authority. Employee is the default level; administrators have organization-wide management authority. No automatic manager/admin grants.
- Employees can view innovations across all teams. Managers can create/edit, update status and anticipated release date, archive, and restore innovations for assigned teams. Administrators manage roles, teams, and innovation ownership organization-wide. `users.is_admin` is the approved boolean representation and defaults false.
- Each innovation has one owning team and an automatically recorded creator. Responsible person is optional, single-user, and must belong to the owning team.
- Required fields are title, description, owning team, type, and status. Responsible person, priority (Low/Medium/High), start date, and anticipated release date are optional. Status defaults to Planned.
- Status/type/priority are database strings validated by Laravel backed enums; relationships use foreign keys.
- Any status transition is allowed for authorized users, including reopening Completed. Archive is reversible and hidden by default. Ordinary actions do not permanently delete innovations.
- Calendar-quarter placement is approved for all date cases: both dates show every overlapping quarter; release date alone shows its quarter; start date alone shows its quarter; no dates shows Unscheduled. Company display timezone is deferred.
- Approved server-recorded activity events are create, status change (old/new status), description update (no snapshots), anticipated release date change (old/new dates), archive, and restore. History is append-only in ordinary use, timestamps are stored in UTC, and access follows innovation authorization.
- Initial teams are ITA, DATA, ITS, Corporate, Research, and Other; Other is fixed.
- Preserve current authentication/registration/login behavior; no Entra ID SSO. Future role assignment is administrator-controlled.

## Deferred decisions and implementation considerations

- Company-wide display timezone policy.
- Permanent deletion and retention policies.
- Team renaming, deletion, and advanced lifecycle management.
- Priority ordering semantics; additional dashboard metrics/production aggregation; live-data roadmap window/navigation behavior.
- Any activity event types beyond the approved list and any permissions beyond the approved matrix.
- MySQL invalid-write integration coverage; current automated database tests use SQLite in-memory.

## Database schema design milestone

- Approved domain schema implemented and documented in `SCHEMA_PROPOSAL.md`, including relationships, foreign keys, indexes, and business-rule enforcement.
- Current Laravel version, active MySQL connection, model/migration baseline, and existing authentication/session tables were inspected with Laravel Boost and repository files.
- Schema implementation, model relationships, enums, factories, and seeders were completed in Stages 1–3. Stage 4 verified constraints in SQLite and inspected MySQL metadata read-only. Stage 7.1 confirmed all migrations have run and the database currently has no teams or innovations.

## Current development phase

Product and schema decisions are approved. Stages 1–7.7 are complete. The configured local development database contains six teams, the original user, three development users, six memberships, 18 sample innovations, and 54 sample activities; it has no manager assignments. Overview and Roadmap read live database records. CRUD workflows, backend record-level authorization, write validation, and production activity creation remain future work.

## Next milestone

Stage 7.7 controlled development data is complete. Stage 8 was not started. Backend record-level authorization, write validation, CRUD workflows, and production activity creation remain out of scope. The existing TypeScript errors in starter pages remain outside these stages.
