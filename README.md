# Task Manager

A modular, security-minded, and production-oriented **Task Manager** built with **PHP 8**, **Object-Oriented Programming (OOP)**, and **PDO**. Engineered for structured task execution, analytical visibility, CSV reporting, and a toggleable **Winter / New Year** interface—without sacrificing maintainability, database safety, or deployment clarity.

## Table of Contents

- [Executive Overview](#executive-overview)
- [Core Engineering Strengths](#core-engineering-strengths)
- [Security Architecture & Hardening](#security-architecture--hardening)
- [System Architecture & Request Lifecycle](#system-architecture--request-lifecycle)
- [Directory & File Breakdown](#directory--file-breakdown)
- [UI Engine, Seasonal Theme & Asset Caching](#ui-engine-seasonal-theme--asset-caching)
- [Requirements & Environment Setup](#requirements--environment-setup)
- [Deployment Workflow (Local & Alwaysdata)](#deployment-workflow-local--alwaysdata)
- [Operational Checklist, Troubleshooting & Roadmap](#operational-checklist-troubleshooting--roadmap)

## Executive Overview

Most small PHP task trackers collapse into a single file where SQL queries, HTML rendering, form handling, and styling are tangled together. This project takes a disciplined engineering approach:

- Decoupled PHP 8 OOP design separates domain entities (`Task`, `Category`, `Goal`, `Priority`, `Resource`, `Status`) from action handlers (`actions/`) and entry-point views (`index.php`, `task_form.php`, `analytics.php`).
- PDO-backed persistence centralizes connection management in `config/database.php` and encourages parameterized data access across domain operations.
- Practical day-to-day capabilities include full CRUD workflows, status transitions, archiving, search and multi-dimensional filtering, deadline awareness, CSV exports, and chart-backed analytics.
- Dual-personality presentation pairs a clean baseline layout with a toggleable Winter / New Year theme (glassmorphism panels, snow layers, fairy-light accents, and Santa widget support).

## Core Engineering Strengths

- Predictable Domain Modeling: Dedicated classes under `classes/` keep business concepts explicit and easier to audit, extend, or unit-test than associative arrays passed blindly across scripts.
- Isolated Mutation Endpoints: State-changing operations (`save_task.php`, `update_status.php`, `delete_task.php`) and export logic (`export_csv.php`) live inside `actions/`, preventing accidental side effects during read-only page loads.
- Flexible Querying & Triage: Filtering and ordering support lets users slice tasks by keyword, category, priority, status, deadline order, and archive state without losing operational context.
- Data Portability: `actions/export_csv.php` enables fast spreadsheet handoffs and backups directly from filtered task sets.
- Analytics Beyond Checkboxes: `analytics.php` and `assets/js/charts.js` translate task volume, categories, and completion states into visual summaries for faster prioritization.
- Zero-Bloat Frontend Stack: Uses standard CSS custom properties, layered animations, and lightweight JavaScript—avoiding heavy build chains while remaining straightforward to host on shared infrastructure.

## Security Architecture & Hardening

Security in this codebase is approached as layered defense-in-depth, combining database safeguards, application boundaries, and release hygiene:

1. SQL Injection Mitigation (PDO & Parameterization)
   - Centralized connection setup in `config/database.php` establishes PDO-based access with controlled driver options rather than legacy `mysql_*` APIs or ad-hoc string interpolation.
   - Domain classes and queries are structured to separate SQL command structure from user-supplied parameters and identifiers.
2. XSS & Output Encoding Discipline
   - Shared utilities in `includes/helpers.php` and template layers support consistent escaping/formatting before untrusted strings are emitted into HTML contexts.
3. Action Isolation & Method/Input Boundaries
   - Dedicated scripts under `actions/` keep write paths (`save_task.php`, `update_status.php`, `delete_task.php`) distinct from presentation routes, making input validation and identifier checks easier to enforce.
4. Export & Header Safety
   - `actions/export_csv.php` separates CSV serialization from HTML templates to prevent stray markup or broken content headers from corrupting downloads.
5. Credential & Secret Hygiene
   - Real database hosts, usernames, passwords, and API keys must never be committed to public repositories. Keep local/production overrides outside Git tracking (via `.gitignore` or environment configuration) and sanitize `config/database.php` before publishing.
6. Supply-Chain & Cache Integrity
   - Committing explicit project files without vendored scratch artifacts reduces accidental exposure of logs, temporary dumps, or OS metadata.

Note: Documented defenses reflect the project's structural patterns and release practices. If you deploy this app beyond personal or trusted local use, pair it with CSRF tokens on all POST/mutation forms, authentication/authorization checks, and strict HTTP security headers (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`).

## System Architecture & Request Lifecycle

Browser (index.php / task_form.php / analytics.php)
   |
   +-- Read / Filter / Charts --> classes/* (Task, Category, Goal, Priority, Resource, Status)
   |                                  |
   +-- Mutations (Create/Edit/       v
   |   Status/Delete) --> actions/*.php --> config/database.php (PDO) --> MySQL / MariaDB
   |
   +-- Export --> actions/export_csv.php

- Presentation & Entry Points: `index.php` (workspace & filtering), `task_form.php` (create/edit form), `analytics.php` (reporting & charts).
- Shared Logic: `includes/helpers.php` (reusable formatting/helper routines).
- Persistence Layer: `config/database.php` + `classes/*.php`.

## Directory & File Breakdown

task_manager/
├── actions/
│   ├── delete_task.php      # Task deletion handler
│   ├── export_csv.php       # CSV export endpoint
│   ├── save_task.php        # Create / update persistence handler
│   └── update_status.php    # Quick task status transition handler
├── assets/
│   ├── css/
│   │   └── style.css        # Base + Winter/New Year glassmorphism & animations
│   └── js/
│       └── charts.js        # Analytics chart rendering logic
├── classes/
│   ├── Category.php         # Category domain model & queries
│   ├── Goal.php             # Goal domain model & queries
│   ├── Priority.php         # Priority domain model & queries
│   ├── Resource.php         # Resource domain model & queries
│   ├── Status.php           # Status domain model & queries
│   └── Task.php             # Core Task entity, filtering & stats logic
├── config/
│   └── database.php         # PDO configuration (sanitize secrets before push)
├── includes/
│   └── helpers.php          # Shared helper functions
├── analytics.php            # Analytics dashboard view
├── index.php                # Main task manager interface
└── task_form.php            # Task creation and editing view

## UI Engine, Seasonal Theme & Asset Caching

`assets/css/style.css` powers both standard readability and festive presentation:

- Design Tokens: CSS custom properties (`:root`) control surface opacity, borders, accent gradients, and radii.
- Winter / New Year Polish: Layered snow keyframes, glassmorphic cards, glowing fairy-light header accents, and Santa widget styling.
- Cache-Busting Strategy: Shared hosting and browsers frequently serve stale stylesheets after uploads.
  - Append versioned query strings to stylesheet links (e.g., `assets/css/style.css?v=20261224` or `filemtime('assets/css/style.css')`).
  - Perform a hard refresh (`Ctrl+Shift+R` / `Cmd+Shift+R`) or test in an Incognito window after deploying CSS updates.
  - Confirm the exact target directory matches the active virtual host / document root.

## Requirements & Environment Setup

- Runtime: PHP 8.x with `pdo_mysql` enabled
- Database: MySQL 8.x or MariaDB
- Server: Apache, Nginx, PHP built-in CLI server, or managed hosting (e.g., Alwaysdata)
- Browser: Modern desktop/mobile browser with JavaScript enabled for charts and interactive controls

Recommended `.gitignore`:

.DS_Store
Thumbs.db
*.log
.env
config/database.local.php

## Deployment Workflow (Local & Alwaysdata)

Local Development:

1. Place or clone the project so `task_manager/` is available in your workspace.
2. Create a MySQL database and import/apply your schema.
3. Update `config/database.php` with local development credentials (never production secrets).
4. Start the PHP server:
   php -S 127.0.0.1:8000 -t task_manager
5. Visit `http://127.0.0.1:8000/index.php`.

Shared Hosting (e.g., Alwaysdata):

1. Upload `actions/`, `assets/`, `classes/`, `config/`, `includes/`, and root `.php` files into the assigned web directory while preserving relative paths.
2. Set database credentials in the hosting environment / `config/database.php`.
3. Verify `assets/css/style.css` returns HTTP `200` and inspect `analytics.php` and CSV export end-to-end.

## Operational Checklist, Troubleshooting & Roadmap

Quick Troubleshooting:

- Old CSS still appears after upload: Check for duplicate `task_manager` folders, confirm `style.css` contents on the server, bust query-string versions (`?v=...`), and test in a private window.
- PDO connection errors: Verify `pdo_mysql` is active, host/port/charset (`utf8mb4`) match the database instance, and credentials are valid.
- Broken CSV downloads: Ensure no leading whitespace or PHP warnings precede headers in `actions/export_csv.php`.

Planned Hardening & Feature Roadmap:

- CSRF token generation and verification across all state-changing forms and actions.
- Multi-user authentication, session hardening, and ownership checks for task records.
- Environment-variable-driven configuration (`$_ENV` / hosting secrets) with zero hardcoded defaults.
- Automated integration tests for `Task` filtering, status transitions, and CSV output integrity.
