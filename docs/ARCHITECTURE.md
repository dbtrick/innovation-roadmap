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

The current route set contains the welcome page, authenticated dashboard, authentication flows, and authenticated profile/password/appearance settings. The current dashboard is starter content; it is not yet an Innovation Roadmap dashboard.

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

The detailed domain model, role permission matrix, team ownership rules, event history design, and page-level feature breakdown are not yet finalized. Do not treat this document as a decision on those items; see `REQUIREMENTS.md` and `DATABASE.md`.
