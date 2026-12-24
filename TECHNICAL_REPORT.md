# Task Manager — Technical Report

A server-rendered task management application built with PHP, PDO and MySQL, without a framework. It covers task CRUD, many-to-many links to goals and resources, filtering, analytics charts and CSV export.

> This report is based on static review of the source code. No runtime, load or penetration tests were performed.

## Contents

1. [Features](#1-features)
2. [Stack](#2-stack)
3. [Architecture](#3-architecture)
4. [Data model](#4-data-model)
5. [Implementation highlights](#5-implementation-highlights)
6. [Security analysis](#6-security-analysis)
7. [Known limitations](#7-known-limitations)
8. [Setup](#8-setup)
9. [Roadmap](#9-roadmap)

## 1. Features

| Area | What it does |
|---|---|
| Tasks | Create, edit, delete and archive, with deadline and completion percentage |
| Relations | Attach several goals and resources to one task |
| Dashboard | Search, filter by category, priority and status, five sort modes, overdue highlighting |
| Quick update | Change status directly from the task table |
| Analytics | Bar charts by status, priority and category, date range, average completion |
| Export | CSV download of the filtered list, UTF-8 with BOM so Excel reads it correctly |

## 2. Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.0+ (`match`, typed properties, `strict_types`) |
| Database | MySQL through PDO, `utf8mb4` |
| Frontend | Server-rendered HTML, custom CSS |
| Charts | Chart.js from jsDelivr |
| Extensions | `pdo_mysql`, `mbstring` |

## 3. Architecture

The project separates data access, write actions and pages. It is not full MVC: page scripts both prepare data and render HTML.

```text
task_manager/
├── index.php            # Dashboard: filters and task table
├── task_form.php        # Create / edit form
├── analytics.php        # Charts and filtered report
├── actions/             # Request handlers
│   ├── save_task.php
│   ├── update_status.php
│   ├── delete_task.php
│   └── export_csv.php
├── classes/             # Task, Category, Priority, Status, Goal, Resource
├── config/database.php  # PDO connection
├── includes/helpers.php # Escaping, CSRF, flash messages
└── assets/              # CSS and chart script
```

```mermaid
flowchart LR
    B[Browser] -->|GET| P[Pages]
    B -->|POST + CSRF token| A[actions/]
    P --> M[classes/]
    A --> M
    M -->|PDO prepared statements| D[(MySQL)]
    A -->|302 redirect + flash| P
```

State-changing requests follow **Post/Redirect/Get**, so refreshing a page does not resubmit a form.

```mermaid
sequenceDiagram
    participant U as User
    participant S as save_task.php
    participant T as Task
    participant DB as MySQL
    U->>S: POST form
    S->>S: Verify CSRF, validate input
    alt invalid
        S-->>U: Redirect with errors and previous input
    else valid
        S->>T: create() or update()
        T->>DB: BEGIN
        T->>DB: Write task, goal links, resource links
        T->>DB: COMMIT (ROLLBACK on error)
        S-->>U: Redirect with success message
    end
```

## 4. Data model

The repository has no SQL schema, so this diagram is reconstructed from the queries. Column types, constraints and cascade rules are not shown because they cannot be verified from the code.

```mermaid
erDiagram
    CATEGORIES ||--o{ TASKS : classifies
    PRIORITIES ||--o{ TASKS : ranks
    STATUSES ||--o{ TASKS : tracks
    TASKS ||--o{ TO_ACHIVE_TO : has
    GOAL ||--o{ TO_ACHIVE_TO : linked
    TASKS ||--o{ TO_USE_ : has
    RESOURCES ||--o{ TO_USE_ : linked

    TASKS {
        id id_task_ PK
        string title
        string description
        date deadline
        int completion_pct
        bool is_archived
        id id_category FK
        id id_priority FK
        id id_status FK
    }
```

`TO_ACHIVE_TO` and `TO_USE_` are junction tables for the two many-to-many relations.

## 5. Implementation highlights

### Dynamic filtering with bound parameters

Conditions are added only for active filters. Values are always bound, never concatenated.

```php
if (!empty($filters['category_id'])) {
    $where[] = "t.id_category = :category_id";
    $params[':category_id'] = (int) $filters['category_id'];
}
```

`ORDER BY` cannot take a bound parameter, so the sort key is mapped through a whitelist:

```php
$orderBy = match ($sort) {
    'deadline_desc' => "t.deadline IS NULL, t.deadline DESC, t.id_task_ DESC",
    'priority_asc'  => "p.id_priority ASC, t.deadline ASC",
    'progress_desc' => "t.completion_pct DESC, t.id_task_ DESC",
    'newest'        => "t.id_task_ DESC",
    default         => "t.deadline IS NULL, t.deadline ASC, t.id_task_ DESC",
};
```

### One query for the task list

`GROUP_CONCAT(DISTINCT ...)` collects goals and resources in the same query, which avoids an N+1 pattern. `DISTINCT` removes the duplicates produced by joining two many-to-many relations at once.

### Transactional writes

`create()` and `update()` write the task and its links inside one transaction. A failure in any step rolls everything back.

### Status and progress coupling

Changing status from the dashboard also sets progress: status `3` sets 100%, status `2` sets 50%, other statuses leave it unchanged.

## 6. Security analysis

### Controls in place

| Threat | Control |
|---|---|
| SQL injection | Prepared statements for user values, emulation disabled, sort whitelist |
| Cross-site scripting | Output escaped with `htmlspecialchars` through `e()`; chart JSON uses `JSON_HEX_*` flags |
| CSRF | 256-bit random session token on all POST actions, compared with `hash_equals` |
| Invalid input | Server-side type, range and existence checks |

### Open findings

Severity is a qualitative judgement.

| # | Severity | Finding | Remediation |
|---|---|---|---|
| 1 | Critical | Database host and credentials are hardcoded as defaults in `config/database.php` | Rotate the password, load secrets from the environment, clean Git history |
| 2 | High | No authentication or authorisation: any visitor can read, change, delete and export tasks | Add login with `password_hash`, scope tasks to their owner |
| 3 | Medium | CSV formula injection: cells starting with `=`, `+`, `-` or `@` can be executed by spreadsheet software | Prefix such cells with `'` |
| 4 | Medium | Database exception text is shown to the user in `save_task.php` | Log details, show a generic message |
| 5 | Low | Session cookie flags are not set in code | Set `HttpOnly`, `Secure`, `SameSite` |
| 6 | Low | Chart.js is loaded without a pinned version or integrity hash | Pin the version and add SRI |

CSRF protection does not replace authentication: an anonymous visitor can obtain a valid token simply by opening the page.

## 7. Known limitations

**Correctness**

- Priority and status validation errors both say "Select proper category".
- An impossible date such as `2026-02-31` passes the format check and is left for the database to handle.
- In analytics, category, priority and status filters affect the report table and average, but not the charts or the active task total.
- The date range applies only when both dates are given.
- Choosing status `2` overwrites any existing progress with 50%.
- Array parameters such as `from_date[]=x` cause an unhandled `TypeError`.
- Updating or deleting a non-existent ID still reports success.

**Maintainability**

- `save_task.php` uses reflection to choose between two `update()` signatures. Only one exists, so the other branch is dead code.
- Status IDs are hardcoded numbers.
- Page scripts mix data preparation and markup.
- There is no schema file, seed data or automated test.
- Categories, goals and resources have no management screens.

## 8. Setup

**Requirements:** PHP 8.0+, MySQL, `pdo_mysql`, `mbstring`.

1. Clone the repository.
2. Create a database with the tables shown in [Data model](#4-data-model) and fill the lookup tables. A schema file is not yet included.
3. Set your own connection values in `config/database.php`.
4. Start the development server from the project root:

```bash
php -S localhost:8000
```

5. Open `http://localhost:8000`.

## 9. Roadmap

- [ ] Move secrets to environment variables
- [ ] Add authentication and per-user tasks
- [ ] Publish `schema.sql` with seed data
- [ ] Neutralise CSV formulas and hide internal errors
- [ ] Apply all analytics filters consistently
- [ ] Replace status numbers with named constants or an enum
- [ ] Add PHPUnit tests for `Task`
