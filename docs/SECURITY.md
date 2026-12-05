# Security Requirements and Practices

This internal platform must enforce access in Laravel on every request. React visibility and client-side checks improve usability but do not grant or restrict access.

## Current implementation status

The database tables and Eloquent models exist, and `/roadmap` and `/overview` are protected by the existing authentication middleware. Both pages currently render dummy data and receive no innovation records from Laravel. Innovation controllers, policies, request validation, live-data authorization, and application activity writers are not implemented yet. Authentication middleware alone is not record-level authorization; the requirements below remain mandatory when live data is connected.

## Authentication, roles, and permissions

- Preserve the existing authentication, registration, and login flows for now. Do not implement Microsoft Entra ID SSO in the MVP.
- Employee is the default access level. Manager and administrator authority must be explicitly assigned; never grant elevated privileges automatically. The future direction is administrator-controlled role assignment. `users.is_admin` defaults false and must not be mass assignable or accepted from frontend input.
- Employees may view innovations across all teams.
- Team managers may manage innovations only within their explicitly assigned teams, with approved actions: create, edit, update status and anticipated release date, archive, and restore. A manager must also be a member of every team assigned to them; membership by itself grants no management authority.
- Administrators have organization-wide management permissions, including user roles, teams, and innovation ownership.
- Enforce all remaining action authorization server-side. Do not infer permissions beyond the approved matrix in `REQUIREMENTS.md`.

Use Laravel policies or equivalent backend checks. Protect routes with authentication middleware where required, then authorize the action and record. Apply authorization to read as well as write operations, including dashboard aggregates, filters, nested routes, exports, and background work.

## Team ownership and IDOR/BOLA prevention

Every innovation belongs to exactly one owning team. Owning team and team-manager scope are authorization boundaries. For every innovation/team request:

- Resolve records through the current user's permitted scope or authorize the resolved record before returning or changing it.
- Employees may read across teams; team managers' management actions, including archive and restore, must be limited to their explicitly assigned teams; administrators have organization-wide management scope.
- The database composite foreign key requires each `team_manager_assignments(user_id, team_id)` pair to exist in `team_memberships(user_id, team_id)`. Laravel must still check manager scope for every action; membership alone is not authority.
- Validate submitted team IDs against actual teams and the actor's authorized scope. Never trust an owning-team ID or manager scope supplied by the frontend, hidden fields, or URL alone.
- When changing ownership, authorize both the innovation and destination team. Validate that any responsible person belongs to the new owning team.
- Apply the same checks to activity history, filters, exports, nested routes, and background jobs that load records by ID.
- Return an appropriate not-found or forbidden response without disclosing unauthorized record data.

Changing the visible team selector or filtering React props is not an authorization check.

## Validation, mass assignment, and role escalation

- Validate all input on the server and persist only validated fields or an explicit safe subset.
- Validate type/status against the approved values using Laravel backed enums. Validate dates and enforce start date <= anticipated release date when both are supplied.
- Validate optional priority against `Low`, `Medium`, or `High` using a Laravel backed enum.
- Derive creator, activity actor, role grants, and manager scope from the authenticated server-side context and authorized admin actions; never accept them as general request fields.
- Protect models from mass assignment with narrowly scoped fillable attributes or an appropriately restrictive guarded strategy. Never permit ordinary innovation forms to update role, creator, manager assignment, ownership, archive actor, or audit fields implicitly.
- Require explicit administrator authorization for role assignment and organization-wide ownership/team administration. Employee is the default; do not elevate automatically during registration or login.
- Validate responsible person against owning-team membership on assignment and when ownership changes.

## Output encoding and XSS prevention

- Treat titles, descriptions, and all user-provided text as untrusted output.
- Use React's normal escaped text rendering and Laravel's escaped Blade output. Do not render user-provided content as raw HTML or use React `dangerouslySetInnerHTML` without a separately approved, well-maintained sanitization design.
- If rich text is approved later, sanitize on the server with a strict allowlist and continue encoding output for its context. Validate URL schemes and attributes where user content can contain links.
- Do not expose secrets, internal-only fields, or unauthorized record data in Inertia props. Send only fields the viewer may access and needs.

## Activity history

Record the approved events server-side: innovation created, status changed (including old/new status), description updated (without full description snapshots), anticipated release date changed (including old/new dates), innovation archived, and innovation restored. Preserve actor and event timestamps. Store `occurred_at` in UTC; convert it for display only after a company-wide timezone is selected. Ordinary application behavior must append events rather than edit or delete prior entries. Activity visibility follows authorization to view the associated innovation. Avoid unnecessary sensitive values in event details. Retention and permanent deletion policy are deferred.

## Inertia and request protections

- Continue using Inertia's normal request/form flow and Laravel web middleware CSRF protection.
- Authorize again on every submitted action even when the UI hides its controls.
- Keep server-side validation and backend authorization as the source of truth.

## Deferred policies

Company-wide timezone, permanent deletion/retention, detailed team lifecycle, and unlisted permissions remain deferred. Do not invent rules for these areas; see `DECISIONS.md`.
