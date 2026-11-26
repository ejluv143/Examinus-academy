# Examinus Academy

Thesis, capstone and research management for San Isidro College, School of IT (BSIT). The domain rules come from the *Revised Capstone Project Guidelines 2026*. `docs/DESIGN.md` is the design reference.

## Domain rules (do not break these)

- Three sequential courses: Research Subject, Capstone 1, Capstone 2. Deliverables are **D1 to D19** (catalogue in `docs/DESIGN.md`, section 6).
- A team has **at most 5 members**, one role each: Project Manager, Systems Analyst, Lead Programmer/Developer, QA/Tester, Documenter. A student is in one team per term.
- A defense panel is a **chair and two members** (plus an optional content expert). An adviser can **never** sit on their own team's panel.
- Grades are computed **per student**. Final defense: output 60 + oral 20 + skills 20; verdicts Accepted 70-100, Re-defense 65-69, Not Accepted below 65. Proposal: manuscript 60 + adviser 30 + peer 10; verdicts Approved 86-100, Approved with Revisions 70-85, Disapproved below 70.
- Verdicts, grades and status changes are written to an append-only audit log. Never edit them silently.
- Uploaded files are private: stored outside the web root and served only after a policy check.
- Do not invent features that are not in the guidelines or the design (no ABET, Turnitin, GPA scale, PKI seals, repository ingestion).

## Stack and constraints

- Laravel 13 on PHP 8.3+, Livewire, Blade, Tailwind CSS 4, Vite, MySQL 8.0, Pest 4. One monolith, no separate API.
- Production is the school's **cPanel shared hosting**: PHP and MySQL only, no daemons, no Docker, no WebSockets. Use the database queue and `schedule:run`. Keep PHP 8.3 compatible.
- Everything runs in Docker locally: `docker compose exec app php artisan ...`. The database host in `.env` is `db`.
- Tests run on the `academy_test` database. `tests/TestCase.php` refuses any other database. Never point tests at `academy`.
- On the exFAT drive there are no symlinks: install npm packages with `--no-bin-links` and call tools with `node node_modules/...`.

## Screens and sample data

- The screens in `resources/views/` were built from approved designs and read **sample data** from `app/Support/Sample*.php`. Each shows a red "Sample data" badge.
- When a screen gets a real query, add a test for it and remove its badge and its Sample class.
- Design tokens (colors, type, spacing) are in `resources/css/app.css`. Use them instead of ad hoc colors.

## Workflow

- Open an issue first. Title `[Not done] CODE — title`, sections `## Problem` and `## Definition of done`, label `high priority` or `low priority`.
- Branch from `main` with `feat/`, `fix/`, `docs/`, `chore/`, `refactor/` or `test/`. Conventional Commits; reference the issue (`Refs #N`, `Closes #N`).
- Do not add AI attribution (no `Co-Authored-By`, no "Generated with") to commits or pull requests.
- Before pushing: `vendor/bin/pint --test` and `php artisan test` must pass. CI runs the same.
- Do not stack pull requests on another unmerged branch: GitHub merges them into the wrong base. Branch from `main`.
