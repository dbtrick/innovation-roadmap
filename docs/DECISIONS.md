# Product and Data Design Decisions

This document records approved MVP decisions separately from items deferred for later approval. Approval of a product or schema rule does not by itself mean every related backend workflow has been implemented.

## Approved decisions

### Users, teams, and permissions

- A user may belong to multiple teams and may manage multiple explicitly assigned teams. Every manager assignment must reference an existing membership for the same user/team pair; keep the membership and manager-assignment tables separate.
- Employee is the default access level. Manager authority is limited to assigned teams; administrator authority is organization-wide. Do not automatically grant manager or administrator privileges.
- Employees may view innovations across all teams.
- Team managers may create and edit innovations, update status and anticipated release date, archive, and restore innovations belonging to their assigned teams.
- Administrators have organization-wide management permissions, including management of user roles, teams, and innovation ownership.
- Represent organization-wide administrator authority with `users.is_admin`, a boolean defaulting to false. Ordinary users must not modify it through mass assignment or frontend requests.
- Preserve current authentication, registration, and login behavior for now. Do not implement Microsoft Entra ID SSO yet. The future direction is administrator-controlled role assignment.

### Innovation ownership and fields

- Every innovation has exactly one owning team. The creator is recorded automatically.
- A responsible person is optional, limited to one user, and must belong to the innovation's owning team when assigned.
- Required fields: title, description, owning team, type, and status.
- Optional fields: responsible person, priority, start date, and anticipated release date.
- Priority is a nullable string with allowed values Low, Medium, and High, validated with a Laravel backed enum. Its default is NULL.
- Initial types: Application, Internal Tool, Feature Enhancement, Business Process, Standard/Certification, Other Development.
- Initial statuses: Planned, In Progress, On Hold, Completed. New innovations default to Planned.
- Store status and type as database strings and validate them with Laravel backed enums. Use foreign keys for relationships.

### Lifecycle and activity history

- Authorized users may transition between any of the four statuses, including reopening a Completed innovation. Record every status change.
- Archiving is reversible. Archived innovations are hidden by default; assigned team managers may view and restore innovations for their teams, and administrators may do so across all teams. Preserve `archived_at` and `archived_by_user_id` metadata; record archive and restore events.
- Ordinary application actions must not permanently delete innovations. Preserve innovation history. Permanent deletion and retention policies are deferred.
- Record these activity events: innovation created, status changed (with old/new status), description updated (without full description snapshots), anticipated release date changed (with old/new date), innovation archived, and innovation restored.
- Activity is recorded server-side, is append-only through ordinary application behavior, and is visible only to users authorized to view the innovation. Preserve actor and event timestamps; store timestamps in UTC and convert for display under a future timezone policy. Avoid unnecessary sensitive data.

### Dates and roadmap

- Start date and anticipated release date are optional calendar dates. When both are present, start date cannot be later than anticipated release date.
- Use calendar quarters: Q1 January–March, Q2 April–June, Q3 July–September, and Q4 October–December.
- With both dates, innovations appear in every overlapping quarter. With only anticipated release date, show the release quarter; with only start date, show the start quarter; with neither date, show Unscheduled.
- Do not assume a fiscal calendar. Company-wide display timezone policy is deferred.

### Teams

- Initial teams are ITA, DATA, ITS, Corporate, Research, and Other. Other is a fixed initial team.
- Team renaming, deletion, and advanced team lifecycle management are deferred.

### Authentication and security boundaries

- Never trust frontend-supplied owning team or manager scope. Resolve and validate these on the server.
- Enforce authorization on the backend for all relevant reads and writes.

### Stage 6 UI scope

The Stage 6 implementation request approved these sample-data UI behaviors. They define the current preview experience and do not add database fields or imply that live backend queries exist:

- Overview presents total innovations and counts for each approved status, a status-count visualization, upcoming releases, and an innovation register.
- The register supports title search, team/status/type filters, sorting by title/team/status/anticipated release, and pagination.
- Roadmap provides timeline/list selection, team/status filters, team swimlanes, calendar-quarter placement, and an Unscheduled section.
- Both pages use typed dummy data. Additional detail values not present in the approved schema remain preview-only.

## Deferred decisions

These items are not approved by this document and must not be assumed during design or implementation:

- Company-wide display timezone selection and conversion policy; activity timestamps are stored in UTC.
- Permanent deletion and retention periods/processes for innovations and activity history.
- Team renaming, deletion, deactivation, and advanced lifecycle rules.
- Priority ordering semantics beyond the approved Low/Medium/High values.
- Whether activity history includes events beyond the approved list. Do not add event types without approval.
- Production aggregation rules beyond the approved Overview preview metrics and the live-data Roadmap display window/navigation behavior.
- The operational workflow and audit attribution for administrator-controlled role assignment, while preserving existing authentication flows.

## Schema implementation status

The approved relationships and constraints in `SCHEMA_PROPOSAL.md` have been implemented by the repository migrations. All nine migrations were reported as run against the inspected MySQL database. The current database contents and remaining backend work are recorded in `DATABASE.md` and `progress.md`.

No schema or database changes are made by this decision record.
