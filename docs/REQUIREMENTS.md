# Innovation Roadmap Platform Requirements

## Purpose

The Innovation Roadmap Platform is an internal application for organizing and viewing the organization's innovation work. The requirements below record the scope supplied so far. They do not define detailed workflows or permissions that have not yet been decided.

## User roles

The application must support role-based access for:

- Employees
- Team managers
- Administrators

The exact actions each role may perform, whether a person can hold multiple roles, and how roles are assigned are **undecided**. Do not infer permissions from the role names.

## Product areas

The application should provide:

1. **Overview dashboard** — a summary area for roadmap information. Its metrics, filters, and layout are **undecided**.
2. **Innovation Register** — a place to view and manage innovations. The fields, search, filters, sorting, and pagination behavior are **undecided**.
3. **Quarterly Roadmap** — a roadmap organized by quarter and displayed in team-based swimlanes. The quarter definition, date boundaries, navigation, and placement rules are **undecided**.
4. **Innovation details and activity history** — a detail view for an innovation and a history of activity. Which events are recorded, who can see them, whether history can be edited, and retention are **undecided**.
5. **Innovation management** — users must be able to manage innovations according to role-based access. The exact create, update, move, archive, and delete workflows and permissions are **undecided**.
6. **Team management** — users must be able to manage teams according to role-based access. Team membership rules and the exact management actions and permissions are **undecided**.

## Controlled values

Use these product values consistently wherever the corresponding selection is needed:

### Teams

- ITA
- DATA
- ITS
- Corporate
- Research
- Other

Whether `Other` allows a custom team name is **undecided**.

### Innovation statuses

- Planned
- In Progress
- On Hold
- Completed

Allowed status transitions and whether a status change requires a reason are **undecided**.

### Innovation types

- Application
- Internal Tool
- Feature Enhancement
- Business Process
- Standard/Certification
- Other Development

Whether `Other Development` needs a custom description is **undecided**.

## Existing application and implementation boundaries

The repository currently contains a Laravel 12.75.0 and PHP 8.2+ starter application using React 19, Inertia.js 2, TypeScript, Tailwind CSS 4, and MySQL. Its current database has Laravel foundation tables but no innovation or team tables, and its current routes/pages are starter, authentication, dashboard, and settings functionality.

Future product work must retain the existing Laravel/React/Inertia architecture and must not change existing authentication behavior unless that is separately requested and defined. Do not add requirements or dependencies simply because they are common in similar products.

## Decisions still needed

Before building workflows, confirm at least:

- The fields required for an innovation and which are optional.
- How roadmap quarters and dates are defined, including treatment of work spanning quarters.
- The permission matrix for the three roles, including team-scoped access and team manager scope.
- Who can create, rename, deactivate, or delete teams, and how team membership is assigned.
- Which actions appear in activity history and whether records are immutable.
- Dashboard measures, filters, and the definition of any counts or progress indicators.
- Whether innovations or teams may be archived or deleted, and any retention rules.
- What a custom `Other` team represents, if custom naming is desired.
