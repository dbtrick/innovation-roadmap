# Database Design

## Current database state

Laravel Boost reports MySQL 8.4.13 as the active connection. All nine repository migrations have run: three Laravel foundation migrations in batch 1 and six roadmap schema migrations in batch 2. The database has the Laravel foundation tables `users`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `migrations`, plus the implemented roadmap tables below.

The current read-only record check found one user and zero teams, team memberships, manager assignments, innovations, and innovation activities. The approved six teams have not yet been seeded. These counts describe the inspected database and can change after authorized writes.

The initial teams can be created by `TeamSeeder`, which only creates the six approved teams and is safe to run more than once. `DatabaseSeeder` calls `TeamSeeder` and also creates a test user. Do not run `DatabaseSeeder` when the intention is to seed teams without creating a user account. Existing Laravel authentication and support tables remain in place; `users.id` is `BIGINT UNSIGNED`, `users.email` is unique, and `sessions.user_id` remains nullable/indexed without a foreign key.

## Implemented roadmap schema

`SCHEMA_PROPOSAL.md` documents the approved schema as implemented. The six application tables are the existing `users` table with `is_admin` added, plus these five new tables:

- `teams`
- `team_memberships`
- `team_manager_assignments`
- `innovations`
- `innovation_activities`

`users.is_admin` is a non-null boolean defaulting to false. It represents organization-wide administrator authority and must never be accepted from ordinary frontend input or mass-assigned.

### Relationships and constraints

- Users and teams have a many-to-many relationship through `team_memberships`.
- Manager assignments remain separate in `team_manager_assignments`; a composite FK `(user_id, team_id)` references `team_memberships(user_id, team_id)`. A user must belong to each team they manage. Membership alone grants no management permissions.
- `users.is_admin = true` represents organization-wide administration. Team manager authority is team-scoped through assignments. Employee is the default access level; no manager/admin grants are automatic.
- Every innovation references exactly one owning team, one creator, and optionally one responsible user. The composite FK `(responsible_user_id, owning_team_id)` to membership ensures a responsible person belongs to the innovation's owning team.
- Status and type are strings validated with Laravel backed enums; status defaults to Planned. Optional priority is a nullable string (`Low`, `Medium`, `High`) validated with a Laravel backed enum and NULL default.
- Archive is reversible. `archived_at` and `archived_by_user_id` preserve archive metadata. Assigned managers can archive and restore within assigned teams; admins can do so across teams.
- Activity is linked to its innovation and actor. It records approved events, with old/new status values and old/new anticipated release dates. Description updates do not store full description snapshots. Ordinary application behavior is append-only.
- Activity `occurred_at` is a timestamp stored in UTC. Convert to a display timezone only after company-wide display timezone selection; that selection is deferred.
- Restrictive foreign keys protect innovation ownership and history. Permanent deletion and retention policy remain deferred.

### Implemented database constraints and indexes

- `teams.name` is unique. `team_memberships` and `team_manager_assignments` each use composite primary keys `(user_id, team_id)` and reverse indexes `(team_id, user_id)`.
- A composite FK from manager assignments to team memberships requires each manager to belong to the team they manage. Membership alone grants no management authority.
- Every innovation has non-null owning team and creator foreign keys. Its optional responsible person and owning team use a nullable composite FK to membership, so an assigned person must belong to that team.
- Innovation foreign keys restrict deletion of referenced teams/users. The `(owning_team_id, status, archived_at)` index supports common team/status/archive filtering; date, responsible-person, creator, and archive-actor indexes are also present.
- Database checks enforce start date not later than anticipated release date when both are supplied, and require `archived_at` and `archived_by_user_id` to be either both null or both set.
- Activity rows have restrictive innovation and actor foreign keys and indexes for ordered innovation history and actor/time lookup. Activity timestamps use a UTC-configured MySQL connection.
- Status, type, and priority are strings cast/validated with Laravel backed enums. Activity event keys are strings and require an application allowlist. SQL checks do not enforce these string allowlists.

### Roadmap date behavior

Use calendar quarters, never an assumed fiscal calendar. If both dates exist, include the innovation in each overlapping quarter. If only anticipated release date exists, use its quarter; if only start date exists, use its quarter; if neither exists, show it under Unscheduled. Start date must not be later than anticipated release date when both exist. These are calendar dates and do not require timezone conversion.

## Database constraints and application responsibilities

The implemented schema uses primary/unique keys, foreign keys, non-null constraints, composite manager-membership and responsible-person-membership FKs, date ordering, and paired archive metadata checks. Laravel must still enforce role authorization, manager team scope, enum values, user-supplied data validation, activity event allowlists, and server-derived creator/actor/archive metadata.

Do not trust frontend ownership, `is_admin`, manager scope, creator, or audit fields. Authorization is performed on the backend for every read and write, including activity and aggregates.

## Deferred policies and verification limits

- Company-wide display timezone selection.
- Permanent deletion and data/activity retention periods/processes.
- Team rename, deletion, deactivation, and advanced lifecycle behavior.
- Additional dashboard metrics and production query behavior beyond the implemented sample UI.
- Live database integration, innovation CRUD, backend activity creation, and domain authorization/validation workflows.
- MySQL invalid-write integration coverage; the configured automated test connection is SQLite in-memory.

This document records the implemented schema; it does not run migrations or modify database records. Authentication behavior remains unchanged.
