# Security Requirements and Practices

This is an internal platform, but internal access does not make every signed-in user trusted for every record or action. Enforce security in Laravel on every request. React visibility and client-side checks are for usability only; they are not access controls.

## Authentication and roles

The existing authentication and account flows are part of the current application and must be preserved when adding platform features. The platform requires employee, team manager, and administrator roles, but the exact permission matrix and role assignment process are **undecided**. Do not assume that a role name grants a particular action until that matrix is agreed.

Use Laravel authorization policies or equivalent server-side checks for actions on individual innovations and teams. Apply authorization to read, create, update, move, and delete/archive actions as appropriate once those actions are defined. Protect routes with authentication middleware where access requires a signed-in user, then perform action- and record-level authorization in the backend.

## Team ownership and IDOR/BOLA prevention

An IDOR (Insecure Direct Object Reference), also called BOLA (Broken Object Level Authorization), occurs when a user changes an identifier in a URL or request and gains access to another record. For every request involving an innovation or team:

- Resolve the record within the set of records the current user may access, or authorize the resolved record with a policy before returning or changing it.
- Check that the user is allowed to access the record's team. Do this for reads as well as writes.
- Validate any submitted team identifier against the user's authorized scope and the actual team record. Do not trust a team ID because it came from a select box or hidden field.
- When moving an innovation between teams, authorize both the existing record and the destination team.
- Apply the same checks to nested routes, filters, exports, activity history, and background work that loads a record by ID.
- Return an appropriate not-found or forbidden response without disclosing data the user is not allowed to see.

Hiding a button or filtering a list in React is not sufficient; a user can submit a request manually.

## Input validation and mass assignment

- Validate all request data on the server. Use Laravel Form Requests when they make validation and authorization responsibilities clearer.
- Validate status, type, and team values against the approved product values. Validate IDs and relationships against records the user is allowed to use.
- Use only validated input when persisting data (`validated()` or an explicit safe subset). Do not pass the entire request payload to a model.
- Protect Eloquent models from mass assignment. Define narrowly scoped fillable attributes or an appropriately restrictive guarded approach; never make sensitive fields such as role, ownership, or audit actor freely assignable from general user input.
- Validate request sizes, dates, and required/optional fields after those product rules are agreed. Do not invent limits before then.

## Inertia and frontend data

- Only send a React page the fields the current user needs and is allowed to see. Do not expose secret or restricted fields in Inertia props on the assumption that the UI will hide them.
- It is acceptable to pass authorization results as page props to decide whether to display controls, but Laravel must repeat the authorization when the action is submitted.
- Use Inertia's normal request/form flow and preserve CSRF protection provided by Laravel's web middleware. Do not place secrets in frontend code or props.

## Activity history

The platform requires innovation activity history, but which events are recorded, who can read them, whether entries are immutable, and retention are **undecided**. Once defined, record the actor and event on the server so clients cannot forge history. Apply the same record and team authorization checks to history views as to the underlying innovation.

## Undecided security policy

The role permission matrix, team manager scope, employee visibility across teams, team membership management, audit event list, and retention period remain open decisions. Document these rules before implementing authorization behavior; do not infer them from job titles or UI design.
