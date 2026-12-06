# Innovation Roadmap Platform Requirements

## Purpose and product areas

The Innovation Roadmap Platform is an internal application for organizing and viewing the organization's innovation work. It provides:

1. **Overview dashboard** — an implemented sample-data UI with total innovation and per-status KPI cards, counts by status, and a list of upcoming anticipated releases.
2. **Innovation Register** — an implemented sample-data UI with title search, team/status/type filters, sorting by title/team/status/anticipated release, and pagination. Management actions remain future backend work.
3. **Quarterly Roadmap** — an implemented sample-data UI with timeline/list views, team and status filters, and team-based swimlanes. If both planned dates exist, show the innovation in every overlapping quarter; if only anticipated release date exists, show it in that quarter; if only start date exists, show it in that quarter; if neither exists, show it in Unscheduled. Use calendar quarters, not a fiscal calendar. Display timezone is deferred.
4. **Innovation details and activity history** — detail view and authorized activity history, with the event list and behavior defined below.
5. **Innovation management** — actions are controlled by the role and team scope below. Ordinary application actions do not permanently delete innovations.
6. **Team management** — role-based management, with the initial team list and deferred lifecycle details below.

## Roles and permissions

- **Employee:** default access level; can view innovations across all teams.
- **Team manager:** manager authority is limited to explicitly assigned teams. A manager can belong to and manage multiple teams, and must be a member of each team they manage. For innovations belonging to assigned teams, managers may create, edit, update status and anticipated release date, archive, and restore.
- **Administrator:** organization-wide management permissions, including user role, team, and innovation ownership management. The approved schema uses `users.is_admin` with a default of false; ordinary users cannot change it.

Do not automatically grant manager or administrator privileges. Exact authorization for actions not listed above must be reviewed before those actions are implemented. Enforce authorization on the backend for reads and writes.

## Innovation fields

Required fields:

- Title
- Description
- Owning team
- Type
- Status

Optional fields:

- Responsible person (at most one user; if assigned, the person must belong to the owning team)
- Priority (`Low`, `Medium`, or `High`; nullable; validated using a Laravel backed enum)
- Start date
- Anticipated release date

Every innovation belongs to exactly one owning team. Record its creator automatically. When both dates are supplied, start date cannot be later than anticipated release date. Dates are calendar dates, not timestamps. New innovations default to Planned.

## Controlled values

### Teams

- ITA
- DATA
- ITS
- Corporate
- Research
- Other

Other is a fixed initial team. Team renaming, deletion, and advanced lifecycle management are deferred.

### Innovation statuses

- Planned
- In Progress
- On Hold
- Completed

Authorized users may transition between any statuses. Completed innovations may be reopened. Record every status change in activity history.

### Priority

- Low
- Medium
- High

Priority is optional and has no default value other than NULL.

### Innovation types

- Application
- Internal Tool
- Feature Enhancement
- Business Process
- Standard/Certification
- Other Development

Store status, type, and priority as database strings and validate them with Laravel backed enums.

## Archiving, deletion, and activity history

- Archiving is reversible. Archived innovations are hidden by default. Assigned team managers may view and restore archived innovations in their assigned teams; administrators may do so across all teams.
- Ordinary application actions must not permanently delete innovations. Preserve innovation history. Permanent deletion and retention policy are deferred.
- Record these events: innovation created, status changed (including old/new values), description updated (without description snapshots), anticipated release date changed (including old/new date values), innovation archived, and innovation restored.
- Record history server-side and append-only through ordinary application behavior. Preserve actor and event timestamps. Store activity timestamps in UTC and convert for display only after a company-wide display timezone is selected. Only users authorized to view the associated innovation may see its history. Avoid storing sensitive information unnecessarily.

## Authentication and technical boundaries

Preserve current authentication, registration, and login behavior for now. Do not implement Microsoft Entra ID SSO yet. The future direction is administrator-controlled role assignment. Employee is the default access level; manager/admin privileges are not granted automatically. The `is_admin` field defaults to false and must not be mass assignable or accepted from frontend input.

Store activity timestamps in UTC. Company-wide display timezone selection remains deferred; convert UTC timestamps for presentation according to that future policy.

Use foreign keys for relationships. Never trust frontend-supplied owning team or manager scope; validate and enforce them on the server. Keep the existing Laravel + React + Inertia architecture and do not add a separate frontend API without a clear requirement.

## Current UI implementation status

- `/roadmap`, `/overview`, and `/dashboard` are authenticated Inertia pages that share the app layout and persistent sidebar navigation. Roadmap and Overview use the shared app shell with page-specific breadcrumbs.
- Both pages currently render typed dummy data; they are not connected to database records. The Overview's KPIs, status bars, upcoming release list, and register interactions operate on sample data in the browser.
- The current Overview register uses five rows per page. Release sorting is earliest first, with missing dates last. The upcoming release panel shows up to five nearest releases and reports how many innovations have no anticipated release date.
- The current Roadmap preview displays Q4 2026 through Q4 2027. Its sample placement handles overlapping calendar quarters and an Unscheduled section. This preview window is not a fiscal-calendar rule or live-data coverage guarantee.
- Roadmap detail fields `whoItAffects`, `contact`, and `source`, plus sample responsible-person names and history descriptions, are preview-only. The approved database has no columns for who-it-affects, contact, or source.
- Backend data loading, server-side validation and authorization for innovation operations, live filters/search/pagination, CRUD, and activity creation are not implemented. The UI requirements above describe the current preview behavior, not a claim that equivalent backend functionality exists.

## Deferred requirements

- Company-wide timezone policy.
- Permanent deletion and retention policy.
- Team rename, deletion, deactivation, and advanced lifecycle behavior.
- Priority ordering semantics beyond the approved Low, Medium, and High values.
- Additional dashboard metrics or production aggregation rules beyond the implemented preview; the live-data timeline display window and navigation behavior.
- Additional activity event types or actions outside the approved list.
See `DECISIONS.md` for the approved decision record and `SCHEMA_PROPOSAL.md` for the implemented schema.
