# Examinus Academy

Thesis, capstone and research management for **San Isidro College, School of Information Technology** (BSIT).

Students propose and develop projects, advisers guide them, and panels review, defend and grade them, across the three sequential courses of the SIC *Revised Capstone Project Guidelines 2026* (Research Subject, Capstone 1, Capstone 2).

![Status: pre-alpha](https://img.shields.io/badge/status-pre--alpha-orange)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-4E56A6)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)

> **Status: pre-alpha.** The eight main screens are built from the approved designs and run on **sample data**. Nothing is saved yet. Every sample page shows a red "Sample data" badge. The real data layer starts in phase 1 of the [roadmap](#roadmap), tracked in the [issues](https://github.com/ejluv143/Examinus-academy/issues).

## Contents

- [What it does](#what-it-does)
- [Screens](#screens)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Running the tests](#running-the-tests)
- [Project structure](#project-structure)
- [Documentation](#documentation)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [Deployment](#deployment)
- [Security and privacy](#security-and-privacy)
- [License](#license)

## What it does

| Who | What they do |
|---|---|
| **Student** | Forms a team of up to five (one role each), proposes the project and picks an adviser, uploads deliverables D1 to D19 as versions, replies to review comments, keeps a progress journal and takes part in peer evaluation. |
| **Adviser** | Approves, returns or comments on proposals, reviews every deliverable, logs consultations (at least two a month), and endorses the team for a hearing or final defense. |
| **Panel** (chair + 2 members) | Reviews the manuscript, scores with the official forms, and the chair issues the verdict. The adviser can never sit on their own team's panel. |
| **Coordinator** | Assigns advisers and panels, schedules hearings, watches overdue items and conflicts, and releases grades. |
| **Admin** | Manages users, roles, terms and settings, and can read the audit log. |

Grades are computed **per student** with the weights and verdict bands from the guidelines (see [docs/DESIGN.md](docs/DESIGN.md), section 7).

## Screens

All routes need a signed-in, verified account.

| Screen | Route | What is on it |
|---|---|---|
| Overview | `/dashboard` | Coordinator dashboard: metrics, items needing attention, stage distribution, deadlines |
| Projects | `/projects` | Registry with search, stage tabs and status filter |
| My Capstone | `/my-capstone` | A team's milestones, current submission, comments to address, grading, consultations |
| Submissions | `/submissions` | Deliverables register D1 to D19, upload staging, version history drawer |
| Document Reviews | `/document-reviews` | Three-column review workspace with comment threads (sample manuscript page) |
| Panel Assignments | `/panel-assignments` | Build a panel: chair, two members, optional content expert, rules check |
| Defense Schedules | `/defense-schedules` | Weekly timetable, defense inspector, conflict resolution |
| Evaluations | `/evaluations` | Per-student scoring, panel average, verdict gate |

## Tech stack

| Concern | Choice |
|---|---|
| Framework | [Laravel 13](https://laravel.com) on PHP 8.3 or newer |
| UI | Blade, [Livewire 3](https://livewire.laravel.com) (ships Alpine.js), [Tailwind CSS 4](https://tailwindcss.com), Vite |
| Auth | Laravel Breeze (Livewire / Volt stack): sign in, verify email, reset password |
| Database | MySQL 8.0 (development and tests both run on it) |
| Tests | [Pest](https://pestphp.com) 4 |
| Queue and schedule | Database queue and `schedule:run`, driven by a one-minute cron (no daemon, so it fits shared hosting) |
| Local environment | Docker Compose: app, scheduler, MySQL, Mailpit |

The target host is the school's **cPanel** server (PHP and MySQL only). That is why the app is a single Laravel monolith with no separate API, WebSockets or containers in production. The hosting answers are tracked in [docs/IT-REQUEST.md](docs/IT-REQUEST.md).

## Getting started

### Prerequisites

- Docker and Docker Compose
- PHP 8.3+ and Composer (only to install dependencies the first time; Docker runs the app)
- Git

### Setup

```bash
git clone https://github.com/ejluv143/Examinus-academy.git
cd Examinus-academy

cp .env.example .env
composer install                     # or: docker compose run --rm app composer install
php artisan key:generate             # or: docker compose run --rm app php artisan key:generate

# Frontend assets, built in a throwaway Node container
docker run --rm -v "$PWD":/app -w /app node:22-alpine sh -c "npm install && npm run build"

docker compose up -d
docker compose exec app php artisan migrate --seed
```

Then open:

| Service | URL |
|---|---|
| App | http://localhost:8000 |
| Mail inbox (Mailpit) | http://localhost:8025 |
| MySQL from the host | `127.0.0.1:3307` (user and database `academy`; see `docker-compose.yml`) |

`php artisan db:seed` creates a **local-only** development account. Its email and password are in `database/seeders/DatabaseSeeder.php`. The seeder does nothing outside the `local` and `testing` environments.

### Notes

- **`.env` database host:** keep `DB_HOST=db` (the Docker service name). `php artisan serve` ignores container environment variables that `.env` also defines, so `.env` is the single source of truth. From your own terminal use `127.0.0.1` and port `3307`.
- **exFAT drives:** exFAT has no symlinks. Install frontend packages with `npm install --no-bin-links` and call tools through `node node_modules/<pkg>/...`, for example `node node_modules/vite/bin/vite.js build`. Set `git config core.fileMode false` there.
- **Icons:** Material Symbols load from Google Fonts, so the pages need internet access for icons. Self-hosting is tracked as an issue.

## Running the tests

```bash
docker compose exec app php artisan test
```

Tests run on a separate MySQL database, `academy_test`. `tests/TestCase.php` refuses to run on any other database, so the suite can never wipe development data.

## Project structure

```
app/
  Support/          Sample-data classes for each screen (replaced by real queries)
config/academy.php  Term label and project settings
database/seeders/   Local development account
docker/mysql/       Creates the academy_test database on first start
docs/               System design and the hosting request for school IT
resources/
  css/app.css       Design tokens (colors, type, spacing) from the approved mockups
  views/
    layouts/        App shell
    components/     Sidebar and top bar
    projects/ capstone/ reviews/ submissions/ panels/ schedule/ evaluations/
routes/web.php
tests/Feature/      One test file per screen, plus auth
```

## Documentation

| Document | Contents |
|---|---|
| [docs/DESIGN.md](docs/DESIGN.md) | Requirements, architecture, capacity estimates, data model, deliverables D1 to D19, grading, security and the test strategy |
| [docs/IT-REQUEST.md](docs/IT-REQUEST.md) | The hosting notice and questions for the school IT office |

## Roadmap

Work is tracked as GitHub issues, grouped by the phases in the design document.

| Phase | Content | Status |
|---|---|---|
| 0 | Layout, sidebar and the eight screens on sample data | Done |
| 1 | Users, roles, terms, teams and the proposal flow | Planned |
| 2 | Deliverables D1 to D19, versions and secure file uploads | Planned |
| 3 | PDF viewer with page and text comments | Planned |
| 4 | Defenses, panels, score sheets and verdicts | Blocked on the official SIC forms |
| 5 | Weighted grades, peer evaluation, approval sheet and exports | Blocked on the official SIC forms |
| 6 | Notifications, coordinator dashboard, load test, deployment runbook | Planned |

## Contributing

### Branches

`main` always works and is only changed through pull requests. Branch from `main` with a short prefix:

| Prefix | Use |
|---|---|
| `feat/` | New functionality |
| `fix/` | Bug fixes |
| `docs/` | Documentation only |
| `chore/` | Tooling, dependencies, configuration |
| `refactor/` | Code changes with no behavior change |
| `test/` | Tests only |

Example: `feat/proposal-form`.

### Commits

[Conventional Commits](https://www.conventionalcommits.org): `type(scope): summary`, in the present tense, under about 72 characters. Reference the issue in the body, for example `Refs #12` or `Fixes #12`.

### Pull requests

1. Open an issue first (or pick one) so the problem and the definition of done are written down.
2. Keep a PR to one concern. Describe what changed and why, and add `Closes #N`.
3. Tests pass (`php artisan test`) and new behavior has a test.
4. Replace sample data with a real query only together with a test for it, and remove the "Sample data" badge from that screen.

### Issues

Title: `[Not done] CODE — title`. Body: `## Problem` and `## Definition of done` (a checklist). Label: `high priority` or `low priority`.

## Deployment

Production is the school's cPanel server. The plan, in short:

1. Install dependencies without dev packages and build the assets locally.
2. Upload the app one level above `public_html`, and the contents of `public/` into it.
3. Set `.env` for the cPanel database and mail account, run `php artisan migrate --force`, and cache config and routes.
4. Add the one-minute cron: `* * * * * php /path/to/artisan schedule:run`.

A step-by-step runbook and a script that builds an upload-ready zip are tracked as issues. Nothing is deployed yet, and the cPanel details are provisional until school IT answers.

## Security and privacy

- Uploaded manuscripts are private: stored outside the web root and served only after a permission check.
- Grades, verdicts and status changes are written to an append-only audit log.
- The app stores student names, school email, contact details and academic work, so it follows the Data Privacy Act of 2012 (RA 10173) and the school's data policy.
- **Do not** commit `.env` files, real student data or credentials. The sample data in this repository is fictional.
- Found a vulnerability? Please do not open a public issue. Contact the maintainer directly.

## License

The license has not been chosen yet. It depends on the school's intellectual property policy for student and faculty work. Until then, all rights are reserved by the authors. Laravel and the other dependencies keep their own licenses (Laravel is MIT).
