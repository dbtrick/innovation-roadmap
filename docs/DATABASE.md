# Database Notes

## Inspected database

Laravel Boost reports that the application's default database connection is MySQL. The current schema contains these nine tables:

| Table | Current purpose |
| --- | --- |
| `users` | User account name, email, password, verification timestamp, and timestamps |
| `sessions` | Web session payload and optional user reference |
| `password_reset_tokens` | Password reset token data |
| `cache` and `cache_locks` | Application cache values and locks |
| `jobs`, `job_batches`, and `failed_jobs` | Queued jobs and their processing status |
| `migrations` | Records migrations that have been applied |

The inspected schema has no innovation, team, membership, or activity-history tables, and no database views. The `users` table has a unique email index. The schema inspection reported no foreign keys in the current tables. This describes the database at inspection time; it is not a proposed complete schema for the platform.

## Domain data not yet designed

The platform needs to represent innovations, teams, users' roles/access, quarter-based roadmap placement, and activity history. The exact tables, columns, relationships, key types, indexes, and deletion/retention behavior are **undecided**. This document intentionally does not prescribe a migration or claim those entities already exist.

The fixed team, status, and type values are listed in `REQUIREMENTS.md`. Their database representation (for example, lookup rows, validated strings, or PHP enums) is **undecided** and should be selected consistently when the domain model is designed.

## Database design guidance for implementation

- Inspect the current schema with Laravel Boost before designing database changes.
- Use Laravel migrations for schema changes after the requirements and relationships are agreed. Do not make undocumented manual database changes.
- Model relationships explicitly and add appropriate database constraints and indexes once ownership and query patterns are known.
- Treat the team associated with a record as an authorization boundary. Validate team access on the server for reads and writes, not only in the browser.
- Do not accept trusted ownership, role, or audit fields directly from user-controlled request data. Derive or authorize these values on the server.
- Preserve historical information when the product's eventual retention and deletion rules require it; those rules are still undecided.

## Safe inspection

Laravel Boost's schema inspection is preferred for reading table definitions. For database contents, use Boost's read-only database query tool and restrict queries to read operations. Never use inspection as a reason to run migrations or update application data.
