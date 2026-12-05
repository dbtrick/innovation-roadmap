# Implemented Innovation Roadmap Database Schema

**Status: approved schema implemented.** This document records the approved schema and the implementation verified in the repository and configured MySQL database. Product rules are recorded in `REQUIREMENTS.md` and `DECISIONS.md`.

## Inspection findings

- Laravel Framework is 12.75.0. Laravel Boost reports MySQL 8.4.13 as the active database. `config/database.php` configures the MySQL session timezone as `+00:00`; PHPUnit uses SQLite `:memory:` for tests.
- All nine repository migrations have run: three foundation migrations in batch 1 and six roadmap schema migrations in batch 2. The six application tables are `users` (extended with `is_admin`), `teams`, `team_memberships`, `team_manager_assignments`, `innovations`, and `innovation_activities`.
- A current read-only count found one user and zero teams, team memberships, manager assignments, innovations, and innovation activities. The six initial teams have not yet been seeded.
- Existing `users.id` is `BIGINT UNSIGNED`; `users.email` is unique. Existing `sessions.user_id` is nullable and indexed but has no foreign-key constraint.
- The `User` model preserves the current authentication flow and mass-assigns only `name`, `email`, and `password`; `is_admin` is not fillable. No authentication behavior was changed for schema implementation.
- `TeamSeeder` creates only the approved six teams and is idempotent. `DatabaseSeeder` also creates a test user, so the two seeders must not be treated as equivalent when seeding teams without user creation.

## Entity relationship diagram

```mermaid
erDiagram
    USERS ||--o{ TEAM_MEMBERSHIPS : belongs_to
    TEAMS ||--o{ TEAM_MEMBERSHIPS : has_members
    USERS ||--o{ TEAM_MANAGER_ASSIGNMENTS : manages
    TEAMS ||--o{ TEAM_MANAGER_ASSIGNMENTS : has_managers
    TEAMS ||--o{ INNOVATIONS : owns
    USERS ||--o{ INNOVATIONS : creates
    USERS o|--o{ INNOVATIONS : responsible_for
    INNOVATIONS ||--o{ INNOVATION_ACTIVITIES : records
    USERS ||--o{ INNOVATION_ACTIVITIES : acts
    TEAM_MEMBERSHIPS ||--o| INNOVATIONS : validates_responsible_team_pair

    USERS {
        bigint_unsigned id PK
        boolean is_admin
    }
    TEAMS {
        bigint_unsigned id PK
        varchar name UK
    }
    TEAM_MEMBERSHIPS {
        bigint_unsigned user_id PK,FK
        bigint_unsigned team_id PK,FK
    }
    TEAM_MANAGER_ASSIGNMENTS {
        bigint_unsigned user_id PK,FK
        bigint_unsigned team_id PK,FK
    }
    TEAM_MEMBERSHIPS ||--o| TEAM_MANAGER_ASSIGNMENTS : requires_membership
    INNOVATIONS {
        bigint_unsigned id PK
        bigint_unsigned owning_team_id FK
        bigint_unsigned created_by_user_id FK
        bigint_unsigned responsible_user_id FK
        varchar status
        varchar type
        timestamp archived_at
        bigint_unsigned archived_by_user_id FK
    }
    INNOVATION_ACTIVITIES {
        bigint_unsigned id PK
        bigint_unsigned innovation_id FK
        bigint_unsigned actor_user_id FK
        varchar event_type
        timestamp occurred_at
        json details
    }
```

The composite responsible-person relationship shown above means the assigned user and innovation owner team must appear together in `team_memberships`. The user must be a member of the innovation's owning team.

## Final approvals incorporated

The following schema decisions are approved and reflected in the tables and constraints below:

1. `users.is_admin` is a boolean defaulting to false for organization-wide admin authority; ordinary requests and mass assignment cannot change it.
2. Managers must also be members of every assigned team. Keep separate membership and manager-assignment tables; enforce their pair with a composite FK. Membership alone grants no management permissions.
3. Priority is nullable, defaults to NULL, and stores only Low, Medium, or High as a string validated with a Laravel backed enum.
4. Status activity stores old/new status; anticipated release date activity stores old/new date. Description updates create an event without full description snapshots.
5. Assigned team managers may restore archived innovations within their teams; admins may restore across teams. Archive metadata is maintained, and archive/restore events are recorded.
6. Roadmap placement follows all four approved date combinations: both dates show every overlapping quarter; release-only shows the release quarter; start-only shows the start quarter; no dates shows Unscheduled. Use calendar quarters, not a fiscal calendar.
7. Activity `occurred_at` remains a timestamp stored in UTC. Display conversion awaits company-wide timezone selection.

## Implemented application tables

Types below use MySQL terminology and reflect the implemented migrations. `BIGINT UNSIGNED` matches Laravel `id()` / `foreignId()`. “Required” means `NOT NULL`.

### `users` — extend the existing authentication table

Keep all existing columns and behavior. The implemented authorization field is:

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `id` | BIGINT UNSIGNED | Yes | auto-increment | Primary key | Existing. |
| `name` | VARCHAR(255) | Yes | — | — | Existing. |
| `email` | VARCHAR(255) | Yes | — | Unique | Existing. |
| `email_verified_at` | TIMESTAMP | No | NULL | — | Existing. |
| `password` | VARCHAR(255) | Yes | — | — | Existing. |
| `remember_token` | VARCHAR(100) | No | NULL | — | Existing. |
| `created_at` | TIMESTAMP | No | NULL | — | Existing Laravel timestamps. |
| `updated_at` | TIMESTAMP | No | NULL | — | Existing Laravel timestamps. |
| `is_admin` | BOOLEAN / TINYINT(1) | Yes | `false` | No index initially | **Approved:** explicit organization-wide admin authority. Existing/new users remain non-admin by default. |

**Role separation:** Employee is the default access level. A manager assignment grants manager authority only for that team. `is_admin` grants organization-wide authority. A user may have both admin and manager assignments. This avoids storing a global `manager` role that could accidentally grant access to every team.

The boolean representation is approved. Do not allow ordinary users to change it through mass assignment or frontend requests. A separate organization-role grant table is out of scope unless future requirements introduce role attribution/history or additional organization-wide roles.

### `teams`

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `id` | BIGINT UNSIGNED | Yes | auto-increment | Primary key | |
| `name` | VARCHAR(100) | Yes | — | Unique (`team_name_uq`) | Seed fixed initial values: ITA, DATA, ITS, Corporate, Research, Other. |
| `created_at` | TIMESTAMP | No | NULL | — | |
| `updated_at` | TIMESTAMP | No | NULL | — | |

Teams are stored as rows so relationships use foreign keys. `TeamSeeder` inserts the approved fixed initial teams: ITA, DATA, ITS, Corporate, Research, and Other. Rename/delete/deactivation remain deferred. Team names are unique strings, not a database-native enum.

### `team_memberships`

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `user_id` | BIGINT UNSIGNED | Yes | — | Composite primary key; FK to `users.id` | |
| `team_id` | BIGINT UNSIGNED | Yes | — | Composite primary key; FK to `teams.id` | |

The composite primary key `(user_id, team_id)` prevents duplicate membership. The reverse index `(team_id, user_id)` supports team member lookup. No timestamp or membership-history fields are included because that history is not an approved requirement.

### `team_manager_assignments`

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `user_id` | BIGINT UNSIGNED | Yes | — | Composite primary key; FK to `users.id` | |
| `team_id` | BIGINT UNSIGNED | Yes | — | Composite primary key; FK to `teams.id` | |

The composite primary key `(user_id, team_id)` prevents duplicate assignment. Add a reverse index `(team_id, user_id)` for finding managers of a team. Keep this separate from membership so being a member does not silently grant manager permissions. Add a composite foreign key `(user_id, team_id)` to `team_memberships(user_id, team_id)`: every assigned manager must also be a member of the team they manage.

### `innovations`

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `id` | BIGINT UNSIGNED | Yes | auto-increment | Primary key | |
| `title` | VARCHAR(255) | Yes | — | — | Implemented conventional length. |
| `description` | TEXT | Yes | — | — | Text field; rich-text input/rendering is not approved or implemented. |
| `owning_team_id` | BIGINT UNSIGNED | Yes | — | FK to `teams.id`; index | Exactly one owning team. |
| `created_by_user_id` | BIGINT UNSIGNED | Yes | — | FK to `users.id`; index | Set from authenticated server context, not request input. |
| `responsible_user_id` | BIGINT UNSIGNED | No | NULL | Composite FK/index with `owning_team_id` | At most one person; if set, must be a member of owner team. |
| `type` | VARCHAR(64) | Yes | — | — | Store string, cast/validate with Laravel backed enum. |
| `status` | VARCHAR(32) | Yes | `Planned` | `(owning_team_id, status, archived_at)` | Store string, cast/validate with Laravel backed enum. |
| `priority` | VARCHAR(50) | No | NULL | No dedicated index | Allowed strings: `Low`, `Medium`, `High`; cast/validate with a Laravel backed enum. |
| `start_date` | DATE | No | NULL | Index | Calendar date. |
| `anticipated_release_date` | DATE | No | NULL | Index | Calendar date. |
| `archived_at` | TIMESTAMP | No | NULL | Index with owner/status | NULL means active; set means archived. |
| `archived_by_user_id` | BIGINT UNSIGNED | No | NULL | FK to `users.id` | Actor for archive; paired with `archived_at`. |
| `created_at` | TIMESTAMP | No | NULL | — | |
| `updated_at` | TIMESTAMP | No | NULL | — | |

Add a composite foreign key `(responsible_user_id, owning_team_id)` to `team_memberships(user_id, team_id)`. The membership primary key supports this lookup. In MySQL, when `responsible_user_id` is NULL, the composite foreign key does not require a membership row; when present, it enforces the user/team pair. `owning_team_id` also has its own FK to `teams.id`. The manager-assignment composite foreign key similarly requires manager membership in the assigned team.

The implemented check constraints require either both archive fields to be NULL or both set, and require `start_date <= anticipated_release_date` when both are non-NULL. Restore clears `archived_at` and `archived_by_user_id`; archive and restore history is represented by activity rows when application event-writing behavior is implemented.

### `innovation_activities`

| Column | Type | Required? | Default | Key/index | Notes |
|---|---|---:|---|---|---|
| `id` | BIGINT UNSIGNED | Yes | auto-increment | Primary key | |
| `innovation_id` | BIGINT UNSIGNED | Yes | — | FK; `(innovation_id, occurred_at, id)` index | Associated innovation. |
| `actor_user_id` | BIGINT UNSIGNED | Yes | — | FK; `(actor_user_id, occurred_at)` index | Authenticated actor recorded server-side. |
| `event_type` | VARCHAR(64) | Yes | — | No dedicated index | Approved event key; application logic must validate allowed keys. |
| `occurred_at` | TIMESTAMP | Yes | current timestamp | In innovation history index | Store in UTC by configuring application/database connection handling to UTC. Convert for display only after a company-wide display timezone is selected. |
| `details` | JSON | No | NULL | None | Store old/new status for status changes and old/new date for anticipated release changes. Description updates record the event only, without description snapshots. Avoid unnecessary sensitive data. |

Approved event types: `innovation_created`, `status_changed`, `description_updated`, `anticipated_release_date_changed`, `innovation_archived`, `innovation_restored`. Example `details` for `status_changed`: `{ "old": "Planned", "new": "In Progress" }`; for `anticipated_release_date_changed`: `{ "old": "2026-03-01", "new": "2026-04-15" }`. A `description_updated` event has no full old/new description text. Activity rows are append-only through ordinary application behavior. A database user with direct table write access or a privileged database administrator can still alter rows unless a stronger database-level control is separately designed.

Store `occurred_at` in UTC. Application/database connection handling must write and interpret the timestamp consistently as UTC. Convert from UTC only when presenting activity in a display timezone selected by future company policy; never reinterpret stored UTC values as local time.

## Roadmap date placement

Use calendar quarters only: Q1 January–March, Q2 April–June, Q3 July–September, and Q4 October–December. Do not use a fiscal calendar.

| `start_date` | `anticipated_release_date` | Placement |
|---|---|---|
| Present | Present | Every calendar quarter overlapped by the planned date range. |
| NULL | Present | The quarter containing the anticipated release date. |
| Present | NULL | The quarter containing the start date only. |
| NULL | NULL | The Unscheduled section. |

The dates are calendar dates and do not require timezone conversion. Company-wide display timezone remains deferred for timestamp presentation, including activity history.

## Existing Laravel tables to reuse

These tables remain as they are; they are not domain tables and need no replacement.

| Table | Existing columns and keys | Reuse |
|---|---|---|
| `sessions` | `id` VARCHAR(255) PK; nullable `user_id` BIGINT UNSIGNED index; nullable `ip_address` VARCHAR(45), `user_agent` TEXT; `payload` LONGTEXT; `last_activity` INT index. No FK currently. | Keep for current session handling. Do not alter authentication in this task. |
| `password_reset_tokens` | `email` VARCHAR(255) PK; `token` VARCHAR(255); nullable `created_at` TIMESTAMP. | Keep for current password reset flow. |
| `cache` | `key` VARCHAR(255) PK; `value` MEDIUMTEXT; `expiration` INT. | Keep for Laravel cache. |
| `cache_locks` | `key` VARCHAR(255) PK; `owner` VARCHAR(255); `expiration` INT. | Keep for Laravel cache locks. |
| `jobs` | `id` BIGINT UNSIGNED PK; `queue` VARCHAR(255) indexed; `payload` LONGTEXT; `attempts` TINYINT UNSIGNED; nullable `reserved_at` INT UNSIGNED; `available_at` and `created_at` INT UNSIGNED. | Keep for queued work. |
| `job_batches` | `id` VARCHAR(255) PK; `name` VARCHAR(255); `total_jobs`, `pending_jobs`, `failed_jobs` INT; `failed_job_ids` LONGTEXT; nullable `options` MEDIUMTEXT, `cancelled_at` INT, `finished_at` INT; `created_at` INT. | Keep for queue batches. |
| `failed_jobs` | `id` BIGINT UNSIGNED PK; unique `uuid` VARCHAR(255); `connection`, `queue` TEXT; `payload`, `exception` LONGTEXT; `failed_at` TIMESTAMP default current. | Keep for failed job handling. |
| `migrations` | `id` INT UNSIGNED PK; `migration` VARCHAR(255); `batch` INT. | Keep as Laravel's migration ledger. |

## Relationship and foreign-key behavior

- **User ↔ team membership:** many-to-many through `team_memberships`; composite key prevents duplicates.
- **User ↔ managed team:** many-to-many through `team_manager_assignments`; composite key prevents duplicates. A composite FK to `team_memberships(user_id, team_id)` requires every manager to be a member of each assigned team. Membership alone never grants manager authority.
- **Admin authority:** approved `users.is_admin` boolean is independent of team assignments and grants organization-wide admin scope. It defaults false. Employees are otherwise the default access level.
- **Team → innovation:** one team may own many innovations; each innovation has exactly one non-null `owning_team_id`.
- **Creator:** one user may create many innovations; each innovation records one non-null `created_by_user_id`.
- **Responsible person:** one user may be responsible for many innovations; an innovation has zero or one responsible user. The composite FK requires a membership in that innovation's owning team.
- **Innovation → activity:** one innovation has many activity rows; each activity has one actor user and one occurred timestamp.
- **Manager assignment → membership:** each manager assignment must match an existing user/team membership through the composite foreign key.

**Implemented delete behavior:** restrictive foreign keys protect teams referenced by innovations, users referenced as creators/actors/archive actors, and innovations referenced by activity. Membership removal is restricted while referenced by a manager assignment or responsible-person composite FK. Permanent deletion and retention remain deferred.

## Implemented indexes

- Keep existing `users.email` unique index. Do not index low-cardinality `is_admin` unless measured query plans justify it.
- `teams.name` unique index.
- `team_memberships` primary key `(user_id, team_id)` and reverse index `(team_id, user_id)`.
- `team_manager_assignments` primary key `(user_id, team_id)` and reverse index `(team_id, user_id)`.
- `innovations`: `inn_team_status_archive_idx` on `(owning_team_id, status, archived_at)`, `inn_creator_idx`, `inn_resp_team_idx`, `inn_start_date_idx`, `inn_release_date_idx`, and `inn_archived_by_idx`.
- `innovation_activities`: `(innovation_id, occurred_at, id)` for ordered history; `(actor_user_id, occurred_at)` for actor lookup.

The composite and supporting indexes above were inspected in the current MySQL schema. No query-plan tuning for live innovation reads has been done because the domain tables currently have no records and live read integration is pending.

## Business rules: database vs Laravel

### Suitable for database constraints

- Primary keys and unique keys for team names and pivot pairs.
- Foreign keys for all user, team, innovation, creator, actor, archive actor, and activity relationships.
- Non-null owning team and creator; required innovation fields; status default.
- Composite responsible-person/owning-team FK to ensure the person is a member of the owner team.
- Composite manager-assignment/membership FK to ensure each manager belongs to the assigned team.
- Date ordering and archive metadata pair checks; both checks are implemented for MySQL and equivalent rules are exercised by SQLite migration tests.
- Restrictive delete actions to protect innovation and activity references.

### Must also be enforced by Laravel application logic

- Role authorization: employee cross-team reads; manager actions only for assigned teams; admin organization-wide management. Never trust role/scope fields from the client. A membership row alone grants no management permission.
- Manager/admin assignment authorization. Only approved administrator workflow may change elevated grants; the actual assignment workflow remains a future implementation decision.
- Status/type value validation using backed enums. Database strings intentionally avoid database-native ENUM types.
- Server-derived creator, actor, archive actor, and timestamps.
- Innovation action matrix and archive/restore permission checks. Assigned managers may archive and restore within their assigned teams; admins may do so across teams.
- Request-level `start_date`/release date validation; the database also enforces ordering when both dates are present.
- Fixed seed list for initial teams and prevention of unsupported team lifecycle operations.
- Activity event allowlist, append-only behavior in normal app flows, and minimizing `details` content.
- Roadmap quarter overlap and Unscheduled placement using the four approved date combinations above.
- UTC storage and display-timezone conversion for activity timestamps.

## Security and consistency considerations

- Scope innovation reads and writes in Laravel by owner team and authorization, including activities, counts, and Inertia props. Employees' approved cross-team visibility is read access; it does not grant management access.
- Never accept owning team, manager assignment, admin flag, creator, or activity actor as trusted client input.
- A team's manager assignment must be checked for the innovation's current owner on every manager operation. Admin authority is organization-wide and must be checked independently.
- The composite FK closes the gap where `responsible_user_id` refers to a real user who is not a member of the owning team. Reassigning the owner team while a responsible person is set will fail unless the person is a member of the destination team or the assignment is cleared.
- Archive metadata is reversible and does not destroy the innovation or its activity.
- Foreign keys and ordinary application append-only behavior do not protect against privileged direct SQL edits. Database-level immutability would need separate operational/privilege design and approval.

## Deferred policies and verification limits

The following product/operational policies remain deferred and are not encoded as additional schema behavior:

- Company-wide display timezone. Activity timestamps are stored in UTC; presentation conversion will follow a future timezone decision.
- Permanent deletion and retention periods/processes for innovations, activities, and user references. Implemented restrictive foreign keys preserve referenced rows until a policy is approved.
- Team rename, deletion, deactivation, and advanced lifecycle management.
- Additional dashboard metrics and live-data timeline display window/navigation beyond the current sample UI.
- Role assignment workflow attribution/history beyond the approved `is_admin` and team-assignment schema.

Implementation verification found MySQL 8.4.13, foreign-key checks enabled, the expected composite/reverse indexes and restrictive foreign keys, both innovation CHECK constraints, and a `+00:00` database session timezone. SQLite in-memory tests pass for relationships and constraint behavior. MySQL invalid-write integration tests are not configured, so metadata was inspected without attempting writes. `VARCHAR(50)` for priority and `TEXT` for description are storage representations, not extra product requirements. The description format is not specified; do not store rendered HTML without a separate sanitization decision.

The approved schema is implemented. This document records that implementation; no migrations, application code, or database records are changed by this documentation update.
