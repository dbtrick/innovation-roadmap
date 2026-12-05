# Application Architecture

## Current application

This is a single Laravel application. Laravel handles HTTP routes, authentication, validation, authorization, and database access. Inertia passes page data from Laravel to React, and React renders the user interface. This keeps backend and frontend in one application without requiring a separate API for ordinary page navigation.

The inspected stack is Laravel 12.75.0, PHP 8.2+, Inertia Laravel 2.0.28, React 19, Inertia React 2, TypeScript, Tailwind CSS 4, and MySQL. Laravel Boost 2.11.1 is installed for project-aware development support.

## Current request and page flow

1. A request matches a route in `routes/web.php` or a route file included from it.
2. Laravel middleware handles the web request. `bootstrap/app.php` registers the web routes and appends `HandleInertiaRequests` to the web middleware stack.
3. A route closure or controller returns an Inertia page, commonly with `Inertia::render()` and page props.
4. `resources/js/app.tsx` resolves the page name to a component under `resources/js/pages` and renders it with React.
5. React components use the provided props to show the page. Inertia handles navigation and form requests between the React UI and Laravel.

The route set contains the public welcome page, authenticated `/roadmap`, `/overview`, and `/dashboard` pages, authentication flows, and authenticated profile/password/appearance settings. `/roadmap` and `/overview` render the Innovation Roadmap UI; `/dashboard` remains starter-kit content and retains its original layout.

## Current roadmap and overview pages

- `/roadmap` and `/overview` are in the existing `auth` middleware group in `routes/web.php`. Their route closures render the `roadmap` and `overview` Inertia pages.
- Both pages use `resources/js/layouts/innovation-roadmap-layout.tsx`, which provides the warm background, shared COO-inspired header, and Roadmap/Overview navigation with an active-page state. It does not include the Laravel starter-kit sidebar or branding.
- `/roadmap` uses reusable components under `resources/js/components/roadmap/` for timeline/list display, filters, innovation cards, and the selected-item details panel. `/overview` uses components under `resources/js/components/overview/` for KPI cards, status counts, upcoming releases, and the register.
- Both pages currently use typed sample data. The routes do not yet pass database-backed innovations, aggregate counts, filters, or activity records as Inertia props. Live database reads and innovation controllers are pending.
- `/dashboard` continues to use `resources/js/pages/dashboard.tsx` and `resources/js/layouts/app-layout.tsx`, which use the original starter-kit sidebar layout. The custom Roadmap layout is intentionally separate.

The Overview sample UI supports title search, team/status/type filters, title/team/status/release sorting, and client-side pagination. The Roadmap sample UI supports timeline/list selection, team/status filters, and quarter swimlanes. These are frontend behaviors over dummy data; they do not imply backend querying or authorization implementation.

## Existing code locations

- `routes/` — web, authentication, settings, and console routes.
- `bootstrap/app.php` — Laravel 12 routing and middleware setup.
- `app/Http/Controllers/` — HTTP request handlers, currently including authentication and settings controllers.
- `app/Http/Requests/` — request validation classes, currently used by login and profile settings.
- `app/Http/Middleware/HandleInertiaRequests.php` — Inertia root view, asset versioning, and shared props such as the signed-in user.
- `app/Models/User.php` — the current Eloquent user model.
- `resources/js/pages/` — Inertia React pages.
- `resources/js/components/`, `layouts/`, `hooks/`, and `types/` — reusable UI, layouts, hooks, and TypeScript definitions.
- `resources/css/` and Vite configuration — frontend styling and asset build setup.

## Direction for future platform features

Keep future features within this Laravel/Inertia structure. A Laravel route should invoke a controller for product behavior; the controller should validate input, authorize the requested operation, load only records the current user may access, and return an Inertia page or redirect. Use Form Request classes for validation when that matches the complexity and existing patterns. Keep domain data and relationships in Eloquent models, and use policies or equivalent server-side authorization checks for record-level decisions.

React pages should remain in `resources/js/pages`, use typed props, and use Inertia React navigation/form APIs compatible with the installed Inertia 2 version. Shared visual elements should follow the existing component and layout structure. Tailwind CSS 4 styles should follow the project's existing CSS-first setup and conventions.

## Approved MVP authorization and domain boundaries

- Employees default to employee access and can view innovations across teams.
- Team managers can belong to and manage multiple explicitly assigned teams, and must be members of each team they manage. Their innovation create/edit/status/release-date/archive/restore actions are limited to innovations owned by those teams. Membership alone grants no management permission.
- Administrators have organization-wide management access, including user roles, teams, and innovation ownership. The approved database representation is `users.is_admin`, default false; never accept it from a frontend request or mass assignment.
- Do not automatically assign manager or administrator authority. Preserve current authentication, registration, and login behavior; administrator-controlled role assignment is the future direction. Microsoft Entra ID SSO is not part of this MVP.
- Every innovation has exactly one owning team, a server-recorded creator, required title/description/type/status, and optional responsible person, priority (Low/Medium/High), start date, and anticipated release date. A responsible person, if assigned, belongs to the owning team.
- Status/type/priority values are stored as strings and validated with Laravel backed enums. Status defaults to Planned; priority is optional and NULL by default. Authorized users may transition between all statuses, including reopening Completed.
- Archive/restore is reversible; archived items are hidden by default. Assigned team managers may restore in their assigned teams; admins may restore across teams. Ordinary actions do not permanently delete innovations.
- Activity events are recorded server-side, append-only in ordinary use, and shown only to users authorized for the associated innovation. Status and anticipated release date events include old/new values; description updates do not store full description snapshots. Store `occurred_at` in UTC and convert for display under a future company timezone policy.
- Roadmap placement uses calendar quarters: both dates means every overlapping quarter; release-only means the release quarter; start-only means the start quarter; no dates means Unscheduled. Company display timezone remains undecided.

Laravel controllers, request validation, policies, and domain relationships must enforce these rules. Build record queries from the user's authorized scope; do not rely on React control visibility. Keep the single Laravel/Inertia architecture. Exact schema choices and deferred policies are tracked in `DECISIONS.md` and `DATABASE.md`.
