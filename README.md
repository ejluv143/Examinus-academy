# Examinus Academy

Thesis, capstone and research management for **San Isidro College, School of Information Technology** (BSIT).

## Description

Capstone work at the School of IT runs through paper forms, scattered files and chat messages: teams propose a topic, advisers read drafts, panels meet for hearings and defenses, and grades are worked out by hand. Examinus Academy puts the whole path in one place.

Students propose and develop projects, advisers guide them, and panels review, defend and grade them, across the three sequential courses of the SIC *Revised Capstone Project Guidelines 2026*: Research Subject, Capstone 1 and Capstone 2. Deliverables D1 to D19, the panel rules, the grading weights and the verdict bands all come from those guidelines.

Examinus Academy is a separate project that can later share logins and rosters with [Examinus](https://github.com/ejluv143/ExamSIC), the school's quiz and exam platform.

### Who uses it

| Who | What they do |
|---|---|
| **Student** | Forms a team of up to five (one role each), proposes the project and picks an adviser, uploads deliverables as versions, replies to review comments, keeps a progress journal and takes part in peer evaluation. They also fill in (or upload) the test and research forms, print them, share them with the adviser, and read the reviewers' comments on their files. |
| **Adviser** | Approves, returns or comments on proposals, reviews every deliverable, logs consultations (at least two a month), and endorses the team for a hearing or final defense. Tests the system against the forms a team shares, scores them on a 100-point rubric, and approves them or returns them with remarks. |
| **Panel** (a chair and at least 2 members; up to 10 people can be invited) | Reviews the manuscript, scores with the official forms, and the chair issues the verdict. The team's adviser may also sit on its panel. From a team's page they open the submitted document with its comments, the test and research results and the system diagram, and ask their questions in person at the defense. |
| **Coordinator** | Assigns advisers and panels, schedules hearings, watches overdue items and conflicts, and releases grades. A super admin can also let a coordinator account work as an adviser and sit on panels; that account then switches between **Adviser**, **Panel** and **Coordinator** views from the top bar. |
| **Admin** | Manages users, roles, terms and settings, and can read the audit log. |
| **Super Admin** | Runs the system rather than the capstone work: creates coordinator and admin accounts, sets what each staff role may do, opens terms, watches database and server health, and reads the audit log. Also reads the live application logs and the database usage. |

Grades are computed **per student** with the weights and verdict bands from the guidelines (see [docs/DESIGN.md](docs/DESIGN.md), section 7).

## Badges

![Status: pre-alpha](https://img.shields.io/badge/status-pre--alpha-orange)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-4E56A6)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Tests: Pest](https://img.shields.io/badge/tests-Pest-F28D1A)
![CI](https://github.com/ejluv143/Examinus-academy/actions/workflows/ci.yml/badge.svg)

> **Pre-alpha.** The **student area** (dashboard, team, proposal) is real: it uses the database, roles and the audit log. The ten staff screens below are built from the approved designs and still run on **sample data**; each shows a red "Sample data" badge.

## Visuals

Screenshots of the running app, taken on the sample data (the people and projects are fictional).

![Overview: coordinator dashboard with metrics, items needing attention and deadlines](docs/images/overview.jpg)

| | |
|---|---|
| ![Projects](docs/images/projects.jpg) **Projects.** Registry with search, a **Capstone defense / System defense** tab pair, and a status filter. A team shows under each kind of defense it is scheduled for (a team with no defense yet is under Capstone), and a System defense card names its rubric. | |
| ![Document Reviews](docs/images/document-reviews.jpg) **Document Reviews.** Manuscript, index and comment threads side by side. |
| ![Panel Assignments](docs/images/panel-assignments.jpg) **Panel Assignments (now on Defense Schedules).** Chair and members, with the adviser rule. | ![Defense Schedules](docs/images/defense-schedules.jpg) **Defense Schedules.** Weekly timetable, defense details and conflicts. |
| ![Evaluations](docs/images/evaluations.jpg) **Evaluations.** Per-student scoring with the SIC weights and a verdict gate. | ![Approvals](docs/images/approvals.jpg) **Approvals.** The signed scan, revision list and your decision. Signatures are not collected in the app. |
| ![Reports](docs/images/reports.jpg) **Reports.** Term results by guideline band, progress, workload and compliance. | |

### Student area (real data)

Registration with a school email, then the student's own dashboard, team and proposal. Nothing here is sample data.

| | | |
|---|---|---|
| ![Student dashboard](docs/images/student-dashboard.jpg) **Dashboard.** A themed hero with the road and progress ring, then tiles for the hearing, journal, documents, result and team. Default, light and dark themes each have their own look (the same hero style is on My Team and Projects). | ![My Team](docs/images/student-team.jpg) **My Team.** Join code, roles and open seats. | ![Proposal](docs/images/student-proposal.jpg) **Proposal.** Draft, choose an adviser and submit. |

The project header shows the current section and a **Project sections** menu of cards, grouped Work and Progress; Evaluation is one of them. After a defense verdict is issued, the **Evaluation** section shows a result summary card (verdict, total, defense date and venue, revision-comment counts) above the same read-only evaluation sheet the coordinator sees, including the panel's revision comments. Nothing is shown before the verdict.

The **Panel comments** button on the Evaluation page opens every reviewer comment on the team's files together with the score sheet's revision comments, as a printable page or a PDF laid out like the official evaluation form. Only the team's own project is shown.

## Contents

- [Description](#description) · [Badges](#badges) · [Visuals](#visuals)
- [Tech stack](#tech-stack)
- [Installation](#installation)
- [Usage](#usage) (screens by role, [test and research forms](#test-and-research-forms))
- [Support](#support)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [CI/CD](#cicd)
- [Deployment](#deployment)
- [Security and privacy](#security-and-privacy)
- [Authors and acknowledgment](#authors-and-acknowledgment)
- [License](#license)
- [Project status](#project-status)

## Tech stack

| Concern | Choice |
|---|---|
| Framework | [Laravel 13](https://laravel.com) on PHP 8.3 or newer |
| UI | Blade, [Livewire 3](https://livewire.laravel.com) (ships Alpine.js), [Tailwind CSS 4](https://tailwindcss.com), Vite |
| Auth | Laravel Breeze (Livewire / Volt stack): sign in, verify email, reset password |
| Database | MySQL 8.0 (development and tests both run on it) |
| Tests | [Pest](https://pestphp.com) 4 |
| Queue and schedule | Database queue and `schedule:run`, driven by a one-minute cron (no daemon, so it fits shared hosting) |
| Packages | Composer (`composer.lock`) and npm (`package-lock.json`) are committed; install both before running the app |
| Theme | Light, dark and default themes on one type scale, defined in `resources/css/app.css`. The choice is saved per user |
| Loading feedback | A thin progress bar at the top for every page change, form submit and GraphQL request, a skeleton over the content if a page takes longer than about a third of a second, and a spinner on the pressed button (`resources/js/loading.js`) |
| Rich text | BlockNote editor for journals and project documents (its Mantine packages `@mantine/core` and `@mantine/hooks` pin each other to the same version, so bump them together). Markdown is escaped before it is shown (`app/Support/Markdown.php`) |
| Local environment | Docker Compose: app, scheduler, MySQL, Mailpit |

The target host is the school's **cPanel** server (PHP and MySQL only). That is why the app is a single Laravel monolith with no separate API, WebSockets or containers in production. The hosting answers are tracked in [docs/IT-REQUEST.md](docs/IT-REQUEST.md).

## Installation

### Requirements

- Docker and Docker Compose
- PHP 8.3+ and Composer (only to install dependencies the first time; Docker runs the app)
- Git

### Steps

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

`php artisan db:seed` creates **local-only** development accounts, with three students already on one team. Their emails and password are in `database/seeders/DatabaseSeeder.php`. The seeder does nothing outside the `local` and `testing` environments.

### Nix

A `flake.nix` provides a dev shell (PHP 8.3 with the required extensions, Composer, Node 22) and a package of the app with the Vite assets built. Flakes must be enabled.

```bash
nix develop                  # dev shell; the database and mail still run in Docker
nix build                    # builds ./result/share/php/examinus-academy
```

After changing `composer.lock` or `package-lock.json`, set `vendorHash` and the `npmDeps` hash in `flake.nix` to `lib.fakeHash`, run `nix build` and copy the hash it reports. The package does not include the WordCraft editor (`scripts/fetch-wordcraft.sh`) or a `.env`.

### Notes

- **`.env` database host:** keep `DB_HOST=db` (the Docker service name). `php artisan serve` ignores container environment variables that `.env` also defines, so `.env` is the single source of truth. From your own terminal use `127.0.0.1` and port `3307`.
- **exFAT drives:** exFAT has no symlinks. Install frontend packages with `npm install --no-bin-links` and call tools through `node node_modules/<pkg>/...`, for example `node node_modules/vite/bin/vite.js build`. Set `git config core.fileMode false` there. Mermaid and @xyflow/react are installed this way too, so run `npm install --no-bin-links` on exFAT before the build.
- **Word-style editor (WordCraft):** My Documents embeds WordCraft's web build (about 70 MB, Apache-2.0 or MIT). It is not kept in git: `sh scripts/fetch-wordcraft.sh` downloads the pinned version into `public/wordcraft/` after checking its SHA-256, and `Dockerfile.render` runs it at build time. It needs a browser with WebGL2 or WebGPU; without one the page offers the simple text editor. The server must send `.wasm` as `application/wasm` (the Render image does, and compresses it).
- **Uploaded files on hosts that wipe the disk (Render free):** set `UPLOADS_BUCKET`, `UPLOADS_ENDPOINT`, `UPLOADS_KEY`, `UPLOADS_SECRET` and `UPLOADS_REGION` and the app keeps uploads in S3-compatible storage (Neon Object Storage, Supabase, R2) instead of `storage/app/private`. Leave `UPLOADS_BUCKET` empty to use the local disk. The bucket should be private; the app checks who may read each file.
- **Storage outage:** if the bucket cannot be reached or refuses the request, the document review page shows "This file is no longer on the server." instead of a server error, and the log records the reason ("Could not check the document file in storage") on one line, with the exception chain listed under `chain` (Refs #144, #146).
- **Panel score sheet:** a panel member's team page has a Score sheet card that opens the defense's score sheet inline (the same form as Evaluations, without the app menus). The final defense sheet follows the official Capstone Final Defense Evaluation Form: per-criterion points (output 25/25/10, oral 10/5/5, skills 20), part totals, the grand total and the verdict. The panel's document viewer fills the screen in full screen mode and opens PDFs without the thumbnail strip.
- **Icons:** Material Symbols load from Google Fonts, so the pages need internet access for icons. Self-hosting is tracked as an issue.
- **Proposal score sheet:** a proposal hearing is scored and printed on the same form as the final defense (output 60, oral 20, skills 20, with the same items), under the heading Evaluation for Capstone Proposal Defense. The proposal keeps its own verdict bands (Approved 86-100, Approved with Revisions 70-85, Disapproved below 70). The adviser and peer parts no longer apply to proposals.
- **Back to log in:** the forgot-password page has a Back to log in link next to the Email Password Reset Link button.
- **Chair's verdict button:** the panel chair always sees **Issue verdict**; it stays disabled, with a note, until every panelist has finished scoring. Other panelists do not see it, and the server still refuses an early verdict.
- **Cache control:** signed-in pages are sent `private, no-cache` with an ETag (the browser keeps a copy but asks first, so nothing is stale); team document versions and uploaded instrument files send ETag and Last-Modified and answer 304 when unchanged; on Render, `public/build/assets` is cached for a year (immutable), `public/images` for a day, and CSS/SVG/JSON are compressed.
- **Long project titles:** a proposal title can be up to 500 characters (client and technology fields 255); before, anything over 191 failed to save with "Internal server error". A failed save now shows a plain message ("One of the fields is too long to save...") and the real error goes to the log.
- **Show password:** the register and reset-password forms have an eye button on the password and confirm fields that shows or hides what you typed (`resources/views/components/password-input.blade.php`, the same toggle the sign-in page uses).

## Usage

### Accounts and roles

| Role | How the account is made | Sees |
|---|---|---|
| **Student**, **Teacher/Adviser** | Registers at `/register` (pick "I am a" Student or Teacher / Adviser) with a school email (setting `ACADEMY_SCHOOL_EMAIL_DOMAIN`, default `sic.edu.ph`) and, for students, a student number, then verifies the email. | Students: the student area at `/student`. Advisers: the adviser screens |
| **Coordinator**, **Admin**, **Super Admin** | Created by a super admin (Accounts page) or with the `academy:user` command. Public registration never creates them | The staff screens below |

**Super admin.** Runs the system, not the capstone work. Sees only `/super-admin`, Reports and Settings: a system overview (accounts by role, this term's teams and projects, recent changes), a Roles & Permissions page (choose per role what faculty, coordinators and admins can open and do; stored as overrides of the defaults in `app/Enums/Permission.php`), a System Health page (database, queue, storage and environment checks), a Terms page (add a term, choose the current one), an Accounts page (search, create staff accounts, change roles, deactivate or reactivate, reset passwords) and a read-only Audit log. On a coordinator account the Accounts page also offers **Also: Adviser / Panel**, which lets that one account advise teams and sit on defense panels; only a super admin can set it, every change is audited, and the extra roles clear if the account stops being a coordinator. A super admin cannot change or deactivate their own account. Deactivated accounts are signed out and cannot sign in. Every change is audited. Super Admin also has the Missing Files screen, the upload storage and server disk checks on System Health, View as and the confirmation resend on Accounts; each is described in the [Super admin screens](#super-admin-screens) table.

Times on consultations and exports are shown in the time zone `ACADEMY_TIMEZONE` (default `Asia/Manila`); they are stored in UTC.

Passwords need 12 or more characters with a letter and a number (checked against known breaches in production). Registration, password reset and Settings show a live strength meter (Very weak to Very strong) with a checklist.

Students are sent to their own dashboard after sign-in. Staff screens answer a student with 403, and the student area answers staff with 403.

On a new server, create the first staff account with the `academy:user` command. The role is `coordinator`, `admin`, `super_admin` or `faculty`. The password is asked for at a prompt by default, so it stays out of shell history:

```bash
php artisan academy:user coordinator@school.edu.ph "Head Coordinator" coordinator
```

Pass `--password=` only in scripts that already keep the secret safe.

The local seeder (`php artisan db:seed`) creates a current term and seven accounts: a coordinator (`dev@example.test`), three students (`student@example.test`, `student2@example.test` and `student3@example.test`) and three faculty (`faculty1@example.test` to `faculty3@example.test`). The three students are already on one team: the team `student@example.test` is on, or a new "Demo Team" when they have none. A student is placed once per term and is not put back after leaving. It also loads the starting criteria of the peer evaluation, once. The accounts share one password, set by `DEV_ACCOUNT_PASSWORD` in `.env` and defaulting to the value in `database/seeders/DatabaseSeeder.php`. The seeder does nothing outside the `local` and `testing` environments.

In production create the first term by hand. New teams are created in the **current** term:

```bash
php artisan academy:term 2026-2027 1
```

### Student area

| Screen | Route | What a student does |
|---|---|---|
| Dashboard | `/student` | See their team, proposal status, adviser, and the next step. On a final defense, the Panel box has an **Evaluation form (PDF)** link that opens the blank official form with the team filled in and no panel scores |
| My Team | `/student/team` | Create a team (becomes its Project Manager by default) or join with an 8-character code, pick a role, change role, leave |
| Projects | `/student/projects` | The team's projects as cards (title, status, Open project, **View score** for the student's own results) and a New project card that asks for a title and Capstone or System defense (saving a second project comes later). Opening a project shows a header and tabs for its Proposal, Submissions, Forms, Documents, Consultations, Journal, Peer review and Diagrams; these pages are no longer in the sidebar |
| Proposal | `/student/proposal` | Fill in the title, client, scope and limitations, and submit (the coordinator assigns the adviser) | A capstone proposal does not ask for Technology to use (framework, database, IoT); a system defense proposal does.
| Submissions | `/student/submissions` | Upload deliverables in a simple list grouped by stage and chapter, without the D codes, and open each one's version history. A student can delete a single version they uploaded. To write a deliverable in the app, use My Documents and send it in from there. Read the adviser's and panel's comments on each version and reply to them.. Reviewers' comments can be downloaded for each file, or for all files at once as one PDF. A system defense project hands in one document only, the System Defense Document (PDF), and never sees the capstone list |
| Research assistant | `/student/assistant/{tool}` | Four working tools under **Research assistant** in the sidebar: Research Compass, Scope Check, Citation Check and Reference Watch. See [Research assistant](#research-assistant) |
| Test & Research Forms | `/student/instruments` | Start the Functional Test Case Form, the Usability Test or Appendix E (ISO/IEC 25010) from the standard template and fill it in (it autosaves and works out the scores), or upload a PDF or Word file you already made. Print it in the standard layout, share it with your adviser, and read the adviser's score and remarks. An approved form is locked. See [Test and research forms](#test-and-research-forms) |
| My Documents | `/student/documents` | Write documents in a Word-style editor ([WordCraft](https://github.com/storytold/wordcraft), embedded) or a simple text editor, keep drafts, download them as Word or PDF, or send a PDF in as a deliverable. A document that was sent in is locked (read-only, shown as "sent in as D4 v2"), so the adviser reviews exactly what was sent; to change it, make a copy to revise, or wait for the adviser to return it (which unlocks it and shows the adviser's note). Only the owner can see a document |
| Diagrams | `/student/diagrams` | Write a Mermaid diagram or draw a flow on the visual canvas; the team's diagrams show on the project page and in the GraphQL API |
| Journal | `/student/journal` | Write journal entries for the team |
| Peer Evaluation | `/student/peer-evaluation` | Rate each of your teammates from 1 to 5 (you are not on your own list; your teammates rate you) on each criterion the coordinator set for the peer evaluation (one overall rating while there are none), add an optional note about each teammate, and change both until the proposal verdict is issued. Ratings and notes are private: a student sees only what they gave, never what they received. The team's adviser and the coordinator read the results and the notes beside the peer part on the proposal's evaluation page |
| Consultations | `/student/consultations` | Run a group consultation with the adviser: press **Start** and the server stamps the start time, mark who is present while it runs (each person's check-in time is kept), press **End** and the end time and duration are stamped; add optional notes. Shows an attendance table (sessions attended, rate, minutes) and the past consultations, and exports the whole log as **CSV or PDF**. One consultation can run at a time per team, a session started by mistake can be discarded, and a running session is not counted or exported until it ends |

The student pages read their data through a GraphQL API at `/graphql` (schema in `graphql/schema.graphql`).

Rules from the guidelines, enforced by the code and covered by tests:

- A team has at most **5 members**, each with one of the five roles (Project Manager, Systems Analyst, Lead Programmer, QA/Tester, Documenter), and a student is in **one team per term**.
- A team needs **3 members** before it can submit. Only the **Project Manager** submits.
- A proposal needs every field and a **faculty** adviser. After it is submitted it is **read-only**, and nobody can leave the team.
- Every change is written to an append-only audit log (`events`).

The student screens share one layout. The dashboard also loads before a team has submitted anything.

### Research assistant

The sidebar's **Research assistant** section groups the student's research tools. Four work now; the other five (Chapter Audit, Blind Spots, Find Sources, Argument Map and Defense Practice) are shown disabled as **Soon** and have no page yet, so they are not links.

- **Research Compass** (`/student/assistant/compass`): searches papers on OpenAlex by topic and shows the results with years, authors, keywords and topics. A student can save papers to a library and reopen past searches. Searches count against a daily limit (`COMPASS_DAILY_LIMIT`, default 10 a day), shown to the student as a percentage. An optional `OPENALEX_API_KEY` in `.env` raises the budget. A failed search is not saved or counted.
- **Scope Check** (`/student/assistant/scope`): reads an uploaded PDF or Word proposal and compares its aims against the plan by word matching. It uses no AI, and the file is not kept; only the result is.
- **Citation Check** (`/student/assistant/citations`): takes references pasted or uploaded as a file and looks each one up on OpenAlex, marking found, differing and missing ones. The result can be downloaded as PDF or Word.
- **Reference Watch** (`/student/assistant/references`): checks the student's kept sources for retractions (OpenAlex) and corrections or concerns (Crossref). The `reference-watch:run` command runs it weekly (Monday 06:00) for everyone who keeps sources. In production, a cron entry must run `php artisan schedule:run` every minute, or the weekly check never fires.

After deploying, run `php artisan migrate` for the new research assistant tables.

### Test and research forms

The school's three standard forms live under **Test & Research Forms** for students, and are reviewed by the adviser and read by the panel.

| Form | What it holds |
|---|---|
| **Functional Test Case Form** | Session details and setup, test cases by module (preconditions, steps, expected and actual output, PASS or FAIL), the summary table worked out for you, the unit testing log by iteration, and the sign-off |
| **Usability Test** | Participant details, tasks by role with the observer's record (Completed, Assisted, Not Completed), the eight feedback statements, comments, and the weighted mean with its reading (ISO/IEC 25010 interaction capability) |
| **Appendix E: Research Instruments** | E.1 ISO/IEC 25010 questionnaire (five characteristics, plus optional Compatibility, Maintainability and Portability), E.2 operational effectiveness (manual vs system time, time saved, accuracy), E.3 and E.4 transparency and accountability |

- **Create or upload.** A team fills a form in here (it autosaves) or uploads a PDF or Word file it already made. Forms print in the standard layout (A4, page numbers) with **Print / Save as PDF**. Starter content is in `app/Support/InstrumentTemplates.php` and the formulas in `app/Support/InstrumentScores.php`.
- **Share.** Sharing a form notifies the adviser. A form stays private to the team until it is shared.
- **Adviser review.** Under **Form Reviews** the adviser tests each test case, task or audit row against the running system (Confirmed or Not confirmed, with a note), scores a 100-point rubric for that form type (`app/Support/InstrumentRubrics.php`), and then **approves** (the form locks and prints with an Adviser's Review page) or **returns** it with remarks. The team reads the score and remarks, and shares the form again after fixing it.
- **Panel.** On a team's page a panel member opens the submitted document with its comments (the same workspace as Document Reviews, with a full screen mode), the test and research results with the adviser's score, remarks and not-confirmed items, and the system diagram. Questions are asked in person at the defense. Review comments can be printed as a report: a panelist prints only their own, advisers and students print everyone's. Enter posts a comment. The document opens in a built-in reader: jump by chapter, search, and select text to comment on that exact spot (highlighted for everyone, quoted in the printed report and in the students' list).
- **Notes.** The feature adds two tables (`instruments`, `instrument_reviews`), so run the migrations. `php artisan db:seed --class=InstrumentDemoSeeder` fills a complete demo set for the demo team (local and testing only).

### Staff screens

The home page (`/`) goes straight to the sign-in page at http://localhost:8000/login, and signed-in users go on to their dashboard. Staff screens need a staff account, and every screen needs a signed-in, verified account.

| Screen | Route | What you can do |
|---|---|---|
| Overview | `/dashboard` | Read the coordinator metrics, items needing attention, stage distribution and deadlines |
| Projects | `/projects` | Search, filter by stage tab and status. A coordinator's three-dot menu on a team card moves the team, with its project and defenses, to another term (capstone or System Defense) and stays on the same defense tab; it is refused when the name is taken there or a member already has a team there |
| Advisers | `/advisers` | Assign each team's adviser and see the adviser rule |
| Document Reviews | `/document-reviews` | Read comment threads, filter All, Mine, Open and Resolved, resolve and reopen. The team's adviser can **return the latest version for revision** (a note is required; it unlocks the student's document) or **approve** it; each deliverable shows Submitted, Revision requested or Approved, and an approved one takes no new version until the adviser returns it |
| Form Reviews | `/instrument-reviews` | Adviser: the forms your teams shared. Test each item on the system (Confirmed or Not confirmed, with a note), score the rubric, then approve or return with remarks |
| Defense Schedules | `/defense-schedules` | A Google-Calendar-style week that starts today (past time is shaded). The coordinator clicks or drags an empty slot, or drags a team from the Teams to schedule list (kept in separate Capstone and System lists; a team stays listed after it is placed, with its scheduled defenses shown), to open a card with the team, kind, time, venue and a one-step panel picker (search, star the chair). A defense is dragged to move it. A panelist may sit on overlapping defenses; a venue clash only warns. Click a coming defense to edit its time, venue, kind, team (when it has none) and panel, or to archive it (kept in the database, and the team can be scheduled again). There is no separate Panel Assignments page. Advisers and panel members get a read-only view of their own defenses |
| Evaluations | `/evaluations` | Score each student, switch between final defense and proposal, submit, and reach the verdict gate. A final defense that has not started scoring uses the official paper form (see below) unless the server sets `GRADING_FINAL_CRITERIA=true`; a defense that already has scores keeps the criteria it started with. The person who raised an open finding can correct it from a floating card, and each change is logged with its before and after text. Coordinators can open every group's evaluation read-only. On the score sheet the verdict block sits under the revisions requested, so the findings are read before the verdict is issued. A final defense is always laid out like the official form, including defenses scored with the coordinator's criteria: those parts show their criteria in the form's Criteria, Weight and Rating table and keep their 1 to 5 ratings and saved scores. Once every score is in, the output part shows the official form's own table with its saved total, and the items use the form's wording. Once a criteria-scored defense is ready to issue, the Rating cells of that table are editable: points typed there count for the panelist instead of the criteria ratings (which stay saved), each capped at its item weight, and nothing is editable after the verdict. A coordinator or admin who is not in panel mode gets a read-only review: a Panel total tab and one tab per panelist (chair first), each panelist's tab showing the official form filled with that panelist's own entries. Its output part always shows the official three-row table with that panelist's own total, not the criteria rows |
| Criteria | `/evaluation-criteria` | Edit the rubric criteria, load the defaults and reorder them. "Edit names and weights" saves a whole part together, so weight can move from one criterion to another while the part stays at 100%. The criteria of the proposal's peer evaluation part are also what students rate their teammates on; its defaults are five starting peer criteria (contribution, quality of work, reliability, communication, teamwork) to revise, since the official peer form is not in the guidelines |
| Evaluations (final defense form) | `/evaluations/{defense}/form` | The official *Evaluation for Capstone Final Defense* form with the team, schedule and students filled in, ready to print or save as PDF (opened from a final defense's evaluation page). Every invited panelist scores; a team with no adviser can still complete the approval sheet, which then has no adviser line. The scores on the page are the ones printed on the form |
| Approvals | `/approvals` | Check the signed scan and the revisions, then complete the approval at `/approvals/{defense}`. Signatures are signed on paper and are not recorded in the app |
| Reports | `/reports` | Switch between results, progress, advisers and panels, and compliance; filter results by project category, and export a report |
| Consultations | `/consultations` | Record consultations with the teams you advise, and see what the students recorded live: a banner while a consultation is running, each student's attendance (sessions attended, rate, minutes), and every consultation with its start and end time, duration, who was present or absent and the notes. The same log is on each team's project page (also for the coordinator). Export a team's log as CSV or PDF |
| Announcements | `/announcements` | Post, edit and delete notices for students, advisers, panelists and coordinators, or for everyone, with an optional hide-after date. Needs the Announcements permission (see [Announcements](#announcements)) |
| Journals | `/journals` | Read advisees' journal entries and acknowledge them |
| Diagrams | `/diagrams` | Pick a project, then view its team's diagrams at full size, with zoom and pan; faculty, coordinators and admins only |
| Project page | `/projects/{team}` | Adviser and coordinator: clickable milestones, deliverables and activity, and the proposal review (approve, or return specific parts with a comment). Panel member: three buttons that open on the page itself (the submitted document with its comments and a full screen mode, the test and research results, and the system diagram with zoom) |

- **Adviser workspace:** an adviser's sidebar is Overview, Projects, Consultations, Defense Schedule, Evaluations, Approvals, Announcements and Settings. The project page has a header and Overview, Proposal, Files, Forms, Diagrams and Journals tabs; each milestone opens the team's uploaded files in the same viewer the panel uses. Capstone 2 asks for one ACM-formatted manuscript (Chapters 1-5) for the adviser and the panel, due 5 days before the defense, and approving it makes the team ready for a defense schedule. Downloads are named `SIT-<year>-<project title>-<document>`. Advisers see the panels' evaluation results read-only and only the approvals of their own teams.

- **Coordinator dashboard:** a banner with the coordinator's shortcuts, key numbers, To do counters (teams without an adviser, panels to fill, final defenses to schedule, scores and approval sheets), trend and progress charts, the pipeline donut, upcoming defenses and the latest announcement. Assign advisers, Panel assignments, Evaluation criteria, Announcements and Term reports share the same banner. The coordinator sidebar no longer lists Document Reviews or Diagrams (both are in the project page).

- **Panel overview:** a banner with the next defense, key numbers, what needs the panelist, the latest uploads of their defense teams, and each defense with its three steps (scoring, all scores in, verdict).

- **Panel team page:** a panelist opens a team's work from a compact icon bar (Document, Results, Diagram, Score sheet) that stays in the toolbar in full screen; icons are Phosphor (`@phosphor-icons/web`).

Which of these screens a role can open is set by a super admin on **Roles & Permissions** (`/super-admin/permissions`). The defaults match the table above: faculty get the read screens and see only the teams they advise or sit on the panel of; coordinators and admins get everything. 

### Super admin screens

| Screen | Route | What you can do |
|---|---|---|
| Overview | `/super-admin` | A seating chart of accounts by role (the newest 48 per role; new this week highlighted, deactivated hollow), the system checks with a healthy / needs-attention result, recorded changes per day for four weeks, this term's teams and projects by status, the newest accounts, and the latest activity with an Accounts only filter |
| Accounts | `/super-admin/users` | Search and filter (including **Email not confirmed**), **Add coordinator** or create any staff account, change a role, deactivate or reactivate, reset a password (a floating card with a show/hide eye on the new password), **Resend confirmation** (sends the normal link, once every two minutes per person; refused for confirmed or deactivated accounts; logged) and **View as** (opens the app as that person with a banner and a Stop button; refused for yourself, another super admin, a deactivated account and nested use; password, email, photo, AI and connector keys, other sessions and account deletion are locked while viewing). Role tabs count what the search leaves; **Manage** on a row opens a floating card with that person's actions, and deactivating asks first |
| Roles & Permissions | `/super-admin/permissions` | Tick what faculty, coordinators and admins can open and do, or reset to the defaults. Each role shows how many it has, a dot marks what differs from the default, and a bar counts unsaved changes |
| Terms | `/super-admin/terms` | Add a term in the **Capstone** or **System Defense** track and choose the current one of each track. A system defense term has its own teams, projects and defenses, separate from capstone. A planner shows every school year with its two semesters; an empty slot fills in the form |
| Project Rubrics | `/super-admin/project-rubrics` | Switch each of the four software development rubrics (Database, API, System Architecture, UI/Application Development) on or off. Each is graded out of 100%; the criteria and deliverables are in `config/project_rubrics.php`. Every switch is audited. A bar shows how the 100% splits over the criteria |
| Audit Log | `/super-admin/audit-log` | Read every recorded change, filtered by area or person; entries cannot be edited or removed. Changes made while a super admin views as someone are marked "seen by <super admin>, who was viewing as them". Entries are grouped by day in `ACADEMY_TIMEZONE`, with what changed in plain words |
| System Health | `/super-admin/system` | Database connection, size and pending migrations, queue and failed jobs, and server settings; **Database usage**: response time, open connections and storage against the plan allowance; **Server disk** (the Render server's own disk, not the upload bucket); **Upload storage** test, which writes, reads back and deletes a small file in the real upload storage and shows the real error and timings (secrets are never shown) |
| Missing Files | `/super-admin/missing-files` | Uploads the database lists but storage no longer has, for the current term or all terms. The bucket is listed once, and nothing is reported missing while storage is unreachable. **Tell the team** asks the team to upload the file again (at most once an hour per deliverable) |
| Logs | `/super-admin/logs` | The app's own log as it happens: All, Errors, Warnings or Requests, search, and a live tail. Tokens, passwords and keys are masked |
| Reports | `/reports` | The same reports the coordinator sees |

Panelists see the documents and project page of each team whose defense they sit on, and can request revisions on them. They cannot open other teams. A panel member's team page shows only three buttons (the submitted document with its comments, the test and research results, and the system diagram); consultations and attendance are not shown to the panel. The document picker is grouped by stage, and the results show as compact cards with collapsible details, a respondents table with the score each respondent gave, and an All respondents summary. The panel-mode sidebar does not list Document Reviews or Diagrams. Evaluation pages ask for "Request a revision" wording.

**Adviser mode and panel mode.** A teacher is often the adviser of some teams and a panelist on other teams' defenses, so the top bar has an **Adviser | Panel** switch (with a count on each side). *Adviser mode* is the adviser menu: only the teams you advise (Overview, Projects, Document Reviews, Journals, Consultations, Defense Schedule, Evaluations). *Panel mode* shows only the defenses you sit on and the teams behind them: a Panel Overview (defenses and your role, score sheets you have not started, verdicts you can issue as chair, hearings within a week with a prompt to read the manuscript, latest uploads), Panel Teams, Document Reviews, Diagrams, Defense Schedule and Score Sheets. The choice is kept for the session. A teacher who advises nobody but sits on a panel starts in panel mode. Either kind of team still opens by its address in both modes, and coordinators and admins are not affected. A coordinator who also holds the faculty role sees every team and defense while working in Coordinator mode; the adviser and panel views narrow the lists.

**Document reader.** The document review workspace opens the submitted PDF in a built-in reader (PDF.js). Its chapter list comes from the file's bookmarks or, when it has none, from the headings on its pages. Search finds matches, and Enter and Shift+Enter step through them. Selecting text in the document makes a comment anchored to that page position, with the quoted text, highlighted for everyone; clicking a comment jumps to its place. **Full view** opens the reader full screen (Esc leaves it). If the reader cannot start, the plain viewer is shown instead. Enter posts a comment and Shift+Enter starts a new line. Students and advisers see the quote on comments too. The comments panel can be filtered to All, Open, Mine or Resolved, with a count on each.

**Printed review comments.** **Print comments** opens `/document-reviews/{version}/print` with a Print or save as PDF button. A panelist in panel mode prints only their own comments; students, advisers and coordinators print everyone's. The report has no replies.

**Panel comments for coordinators.** The same report students get (the comments on every uploaded file and the revision comments of each issued score sheet, laid out like the official form) is also on the coordinator's and adviser's side. The team's project page has a **Panel comments** tab (`/projects/{team}/panel-comments`) that shows it inline with **Open to print** and **Download PDF**, and every defense's evaluation page has **Panel comments** and **Comments (PDF)** buttons (`/evaluations/{defense}/panel-comments`, in the final, proposal and system layouts). `?download=1` returns the PDF on both. The code follows the Pint style the CI checks.

These interactions change only what is on the screen. Nothing is saved until phase 1 and later phases land.

### Notifications

The bell in the top bar shows a red count of unread notifications, a short list (newest first, unread in bold with a dot), **Mark all as read**, and a **See all notifications** page (`/notifications`, with an "Only unread" filter). Clicking one marks it read and opens the page it is about. The count refreshes every 30 seconds while a tab is open.

Notifications are made from what happens in the app, for the people it concerns, and never for the person who did it:

| What happens | Who is told |
|---|---|
| A proposal is submitted | The adviser |
| The adviser approves a proposal or sends it back (with the note) | The team |
| An adviser is assigned | The adviser and the team |
| A deliverable is sent in | The adviser |
| A review comment or reply | The other side (team to adviser, adviser to team) |
| A deliverable is approved or changes are requested | The team |
| A defense is scheduled or changed | The team, the adviser and the panel |
| A panelist is added to or removed from a panel | That panelist |
| A verdict is issued or the approval sheet is complete | The team (and the adviser) |
| A team starts or finishes a consultation | The adviser |
| The adviser logs a consultation or acknowledges a journal entry | The team, or the student whose entry it is |
| Someone joins a team | The other members |
| Missing Files finds a deliverable's file gone and **Tell the team** is pressed | The team's members: "Please upload a file again" |
| A coordinator posts an announcement | Its audience (students, advisers, panelists and coordinators, or everyone). Editing does not notify again |

They are Laravel database notifications (the `notifications` table), created from the audit events in `app/Services/Notifier.php`, so a problem there can never block the action itself.

### Messages

Students and advisers exchange messages at `/messages`, and the messages icon in the top bar opens a tray of the latest chats with unread counts.

- **Team chat:** every team has one group chat made of its students and its adviser. It follows the team: a student who joins, or an adviser who is assigned, is in the chat from then on and sees the earlier messages; someone who leaves the team, or an adviser who is replaced, loses access. The chat header lists who is in it ("4 people: You, Maria, Juan, Dr. Vance (adviser)"), and each message shows who wrote it.
- **Direct chats:** between teammates, or with the adviser, one per pair. You cannot message people outside your team.
- **Announcements:** a pinned row at the top of the chat list shows how many notices are current and opens the board. The messages tray lists the same row.

### Announcements

Coordinators post notices at `/announcements`. Admins can too by default. The permission is `announcements.manage` and can be changed on Roles & Permissions. Each notice has a title, a body, an audience (Students, Advisers, panelists and coordinators, or Everyone) and an optional hide-after date. Notices show at the top of the dashboards, on a read page at `/announcements/board` (a menu entry for students and advisers), and as a pinned row in Messages and in the messages tray. Posting rings the bell once for the audience; editing does not. A super admin sees no notices.

### Profile and settings

Account details and password are at `/profile`. The theme and active sessions are at `/settings`. The page has two columns with a section list. Each theme option shows a preview. Faculty also see the AI assistant and connector sections there.

**Profile photo.** On `/profile` a person can upload a photo (JPG, PNG or GIF, up to 5 MB). It is decoded and redrawn as a 256 x 256 square JPEG (centered crop, phone rotation applied, metadata dropped), kept on the private disk and served at `/avatars/{user}` to the owner, staff and teammates only. It replaces the initial in the top bar, the profile page and the super admin's Accounts list. A photo can be changed or removed at any time.

### Terms and system defense

- **Term picker.** Staff pick which term the screens show from the term pill in the top bar (every term, capstone and system defense). A banner names a term that is not current and links back. Creating teams, defenses and assignments still follows the term you are in. A student's picker only switches between the current term of each track.
- **System defense.** A System Defense term schedules system defenses only (the rubrics a super admin switched on); a capstone term schedules the proposal hearing and final defense, and also any switched-on system defense, so a team already registered in the capstone term can be scheduled for one without being recreated. The student app follows the term a student picked in the top bar, so a team created while the System Defense term is picked belongs to that term and shows for the coordinator, adviser and panel there. Teams already created in the wrong term can be moved, with their project and defenses, by `php artisan academy:move-teams <term id> "Team name" [--from=<term id>] [--dry-run]`; it refuses a name already used in the target term or a member who already has a team there. A scheduled defense's kind (for example proposal to a system defense) can be changed from its Edit form until the first score is saved. A criterion's score box on the system sheet stops at that criterion's weight as you type. The **All rubrics (combined)** system defense puts every switched-on rubric (Database, API, System Architecture, UI and Application) on one sheet: each rubric is scored on its own criteria out of 100 and the team's score is the average of them, so one defense and one verdict cover them all. A system defense is scored on the paper-style sheet with the rubric's criteria as points up to each weight (100 in all). The sheet follows the layout of the Capstone Final Defense form (school header, project and schedule block, criteria with weight and rating, total, grand total, verdicts) and lists the rubric's expected deliverables; the capstone form itself is unchanged. Pass marks are in `config/grading.php` (`system`); the school's rubric gives none, so they match the final defense. System defenses stay out of the capstone approval sheets and reports.
A feature test covers a panelist entering a score for every criterion on the form.
- **Email confirmation is temporarily off.** `ACADEMY_REQUIRE_EMAIL_VERIFICATION` defaults to `false` while the Gmail sender is being fixed: sign-up sends no email and every account counts as confirmed. Set it to `true` to require confirmation again. A mail failure never fails a sign-up. While it is off, nothing proves a sign-up owns its school address. The forgot-password form and the resend-confirmation button also survive a mail failure: they log it and show a message (ask a coordinator or super admin to reset the password from Accounts) instead of an error page.

- **No scheduling caps.** A venue can be used by more than one defense at the same time, and a faculty member can sit on any number of panels in a term (the old `ACADEMY_PANEL_MAX_LOAD` setting is gone). Nothing stops a person being seated on two panels at overlapping times.

### Sign-in, registration and feel

- **Registration** (`/register?role=student` or `?role=adviser`): students and teachers/advisers sign up with a `@sic.edu.ph` address. A student number is only asked of students. Registration never creates a coordinator, admin or super admin. A live ID card on the left fills in as you type. Before the account is made, the person must tick "By continuing you agree to our Terms of Service and Privacy Policy" (both open in a new tab); without the tick the form is refused.
- **Sign-in** (`/login`): the ID card starts face down and turns over once a school email is typed. After you press Log in, a full-screen "Welcome back" page stays up until the dashboard has loaded; it clears at once if the sign-in fails.
- **Passwords:** 12 or more characters with a letter and a number, plus a breach check in production. A strength bar (Very weak to Very strong), a checklist and a "passwords match" hint show while typing. Passwords are stored with bcrypt (12 rounds).
- **Loading and motion:** a thin bar at the top for every page change, form submit and data request, a skeleton if a page is slow, and a spinner on the pressed button. Pages, lists and banners ease in, and the theme fades when switched. All motion stops for people who ask their system to reduce motion.
- **Confirmations** (log out, remove a photo or an AI connection, revoke a token, leave a diagram with unsaved changes) all use one in-app card instead of the browser's own boxes. Every text box has a visible edge, so fields never melt into the card behind them in the dark theme.
- **Log out** asks "Log out of Examinus Academy?" before signing you out.
- **Top bar and profile:** the top bar uses rounded icon and account buttons with a gradient ring on the term and account chips, and the account menu shows your name and email. The profile page is laid out as cards.
- **Other tabs:** logging out in one tab signs out the other open tabs too (BroadcastChannel); guest pages ignore it.
- **Theme and view switch:** the Default, Light and Dark theme menu and the Adviser / Panel / Coordinator view switch are in the sidebar and open outside it. Page banners, chips and cards follow all three themes.
- **Messages:** round Messages and Notifications buttons in the top bar; opening a chat from the tray docks a small Messenger-style window at the bottom right (minimize to a round photo, close, open in Messages), with no calls.
- **Log out everywhere:** logging out also ends the account's sessions in every other browser and device (the saved `sessions` rows are deleted); another browser notices on its next request.
- **Sidebar:** one shared component (`resources/views/components/sidebar-shell.blade.php`, styles in the `.sb-*` rules of `resources/css/app.css`) serves the student and staff menus: a navy panel with a soft glow (white in the light theme), an icon tile per item, a glowing rail and gradient pill on the current page, and a card at the bottom with your photo, name and role that opens Settings.

Faculty can connect their own AI account under settings to draft revision comments from an uploaded PDF. The assistant only suggests comments. The reviewer reads, edits and posts each one. Keys are stored encrypted, and the PDF text is read with smalot/pdfparser, which `composer install` adds.

Faculty can also create a personal connector token under settings and use it from Claude, Gemini CLI or Codex. The connector is a local stdio server (`routes/ai.php`). It shows only what that user can already see. Tokens are shown once and stored hashed. Revoke a token there when a device is no longer used.

### Running the tests

```bash
docker compose exec app php artisan test
```

Tests run on a separate MySQL database, `academy_test`. `tests/TestCase.php` refuses to run on any other database, so the suite can never wipe development data.

Tests also never send real email: `tests/TestCase.php` switches the mailer to `array` for every test, because the container's own `MAIL_MAILER=smtp` is read before `phpunit.xml` and sign-up tests used to email the real inbox. `tests/Feature/MailSafetyTest.php` fails if that ever changes.

Test helpers give every generated team alias a fixed-width numeric suffix, so name-based assertions never match another team by accident.

The `Term` factory (used by `openTerm()`) picks a random school year from 2030 to 2090, so a test that creates a term by hand uses a year outside that range (for example `2029-2030`); a year inside it can collide with the generated term and fail now and then.

### AI-assisted development (Laravel Boost)

[Laravel Boost](https://laravel.com/docs/boost) runs a local **MCP server** so coding assistants such as Claude Code can read this app's real state instead of guessing: the database schema, the last error, log entries, and the Laravel docs for the installed versions. It is a dev dependency, so it is **not** part of the release package.

- `.mcp.json` registers the server. It runs inside the app container, so start Docker first (`docker compose up -d`). Claude Code asks you to approve the project server the first time.
- Tools: `database-schema`, `database-query` (read-only), `database-connections`, `search-docs`, `last-error`, `read-log-entries`, `browser-logs`, `get-absolute-url`, `record-rule`.
- It reads the development database `academy`. The test database is only used by `php artisan test`.
- Project rules for assistants (domain rules, stack limits, branch and commit conventions) live in `.ai/guidelines/`. After editing them run `docker compose exec app php artisan boost:install --guidelines`, which rewrites `CLAUDE.md`.
- For another editor run `docker compose exec app php artisan boost:install --mcp`, then change the generated command to `docker compose exec -T app php artisan boost:mcp`, because the database host `db` only exists inside Docker.

### Project structure

```
app/
  Support/          Markdown rendering and shared helpers
  GraphQL/          GraphQL resolvers for the student and chat APIs
app/Enums/          Roles, team roles, project status and categories
app/Services/       Team and proposal rules
app/Policies/       Who can see and change a team or a project
config/academy.php  School email domain and the fallback term label
database/seeders/   Local development account
docker/mysql/       Creates the academy_test database on first start
docs/               System design, hosting request for school IT, screenshots
resources/
  css/app.css       Design tokens (colors, type, spacing) from the approved mockups
  views/
    layouts/        App shell
    components/     Sidebar and top bar
    adviser/ chat/ coordinator/ student/ projects/ reviews/ panels/ schedule/ evaluations/ approvals/ reports/
    settings.blade.php
routes/web.php
tests/Feature/      One test file per screen, plus auth
```

### Documentation

| Document | Contents |
|---|---|
| [docs/DESIGN.md](docs/DESIGN.md) | Requirements, architecture, capacity estimates, data model, deliverables D1 to D19, grading, security and the test strategy |
| [docs/IT-REQUEST.md](docs/IT-REQUEST.md) | The hosting notice and questions for the school IT office |

## Support

- **Questions and bugs:** open an [issue](https://github.com/ejluv143/Examinus-academy/issues) using the format below.
- **Hosting, accounts and data policy:** ask the School of IT office or the school IT office (see [docs/IT-REQUEST.md](docs/IT-REQUEST.md)).
- **Security problems:** do not open a public issue. Report them privately as described in [SECURITY.md](SECURITY.md).

## Roadmap

Work is tracked as [GitHub issues](https://github.com/ejluv143/Examinus-academy/issues), grouped by the phases in the design document.

| Phase | Content | Status |
|---|---|---|
| 0 | Layout, sidebar and the ten staff screens on sample data | Done |
| 1 | Users, roles, terms, teams and the proposal flow | In progress: student and adviser accounts, the super admin module (accounts, permissions, terms, audit log, system health), dashboard, teams, proposal, My Documents and the adviser's return or approval of deliverables are done. Staff screens on real data come next |
| 2 | Deliverables D1 to D19, versions and secure file uploads | Planned |
| 3 | PDF viewer with page and text comments | Planned |
| 4 | Defenses, panels, score sheets and verdicts | Blocked on the official SIC forms |
| 5 | Weighted grades, peer evaluation, approval sheet and exports | Blocked on the official SIC forms |
| 6 | Notifications, coordinator dashboard, load test, deployment runbook | Planned |

Later: sign in with Examinus accounts and import class rosters from it.

## Contributing

Contributions are welcome. The team is small, so please open an issue before starting anything large.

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

## CI/CD

GitHub Actions runs the checks and builds the package. The workflows are in `.github/workflows/`.

| Workflow | When it runs | What it does |
|---|---|---|
| `ci.yml` | Every push to any branch, and by hand | **Code style**: Laravel Pint. **Tests**: PHP 8.3 and a MySQL 8.0 service, builds the assets, runs the Pest suite on `academy_test`. |
| `release.yml` | A version tag (`v0.1.0`) or by hand | Builds `examinus-academy.zip`, uploads it as an artifact and, on a tag, attaches it to a GitHub release. An optional **deploy** job pushes it to the school server (see below). |
| Dependabot | Weekly, and when a vulnerability is published | Opens pull requests for Composer, npm, GitHub Actions and Docker updates, and for security fixes. |
| CodeQL | Every pull request, every push to `main`, and weekly | Scans the JavaScript, TypeScript and workflow files (default setup, in the repository settings). It does not support PHP. |
| Secret scanning | Every push | Blocks a push that contains a known type of key or token. |

Actions that GitHub does not publish are pinned to a full commit hash; Dependabot updates the hash.

Run the same checks locally before you push:

```bash
docker compose exec app vendor/bin/pint --test    # code style (drop --test to fix)
docker compose exec app php artisan test          # tests
```

### Releasing

```bash
git tag v0.1.0 && git push origin v0.1.0      # builds the package and creates the release
bash scripts/build-release.sh                 # or build it on your own machine: dist/examinus-academy.zip
```

On a machine where `npm` cannot install (an exFAT drive), build the assets first and run `SKIP_ASSETS=1 bash scripts/build-release.sh`.

The zip holds two folders:

- `sites/examinus-academy/`: the app with production dependencies only. Extract it in your home folder.
- `sites/examinus-academy/public/`: the web root. Point the domain's document root here.

### Deploying from Actions

The deploy job is **off by default**. It runs only when someone starts `release.yml` by hand and ticks **deploy**, and it waits for approval of the `production` environment. Before it can work:

1. School IT confirms SSH access, the paths and PHP 8.3 ([#9](https://github.com/ejluv143/Examinus-academy/issues/9)).
2. In the repository settings create the **production** environment, add required reviewers, and add the secrets `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS` and `DEPLOY_APP_PATH` (`/home/<user>/sites/examinus-academy`; the job refuses `public_html`), and `DEPLOY_PORT` if it is not 22. Before uploading, the job checks on the server that a domain serves `<DEPLOY_APP_PATH>/public` and that none serves a folder above it.
3. Create `.env` and the `storage/` folders on the server once by hand. A deploy never overwrites them.

The job copies the running version to `<path>.previous` on the server (for a rollback), uploads the files, then runs `php artisan down`, `migrate --force`, the config, route and view caches, and `up`.

Recommended: protect `main` in the repository settings and require the **Code style** and **Tests** checks before a pull request can merge.

## Deployment

Production is the school's cPanel server. The full runbook (first install, updates, rollback, backup and restore, troubleshooting) is [`docs/deploy-cpanel.md`](docs/deploy-cpanel.md). In short:

1. Build the package (see [CI/CD](#cicd)).
2. Extract it in your home folder, which creates `~/sites/examinus-academy`, and point the domain's document root at `~/sites/examinus-academy/public`. An existing `public_html` is not touched.
3. Copy `.env.cpanel.example` to `.env` and fill in the cPanel database and mail account, then run `php artisan key:generate --force` (first install only), `php artisan migrate --force` and the caches.
4. Add the one-minute cron: `* * * * * php /path/to/artisan schedule:run`.

When the server has Composer and Node.js, cPanel's Git Version Control can deploy instead of the zip: `.cpanel.yml` runs `scripts/cpanel-deploy.sh`, which checks the document root, builds on the server and then swaps the release in under maintenance mode (see the runbook).

The repository also ships a container build for Render, with a `render.yaml` blueprint, `Dockerfile.render`, and `docker/render/` (Apache, entrypoint and PHP settings). It runs against a managed MariaDB or MySQL database such as Aiven. The steps are in [`docs/deploy-render.md`](docs/deploy-render.md). `TRUSTED_PROXIES` is set so HTTPS and redirects work behind Render's load balancer. `ACADEMY_MCP_ENABLED` turns the AI connector section on or off in settings.

**Email on Render:** Render blocks outgoing SMTP (port 587), so the Render deployment sends mail through the Gmail API over HTTPS. Set `MAIL_MAILER=gmail` (already in `render.yaml`), `GMAIL_CLIENT_ID`, `GMAIL_CLIENT_SECRET`, `GMAIL_REFRESH_TOKEN`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` in the Render dashboard; [docs/deploy-render.md](docs/deploy-render.md) shows how to get the Google values. Mail comes from that Gmail account (about 500 a day). `MAIL_MAILER=resend` is also supported once a domain is verified in Resend. Local development still uses SMTP through Mailpit.

**Legal pages:** `/terms` and `/privacy` are public pages (Terms of Service and Privacy Policy). The registration page links to both from its required agreement checkbox; the sign-in page does not show them. The privacy URL is also what Google's OAuth consent screen asks for when the Gmail sender app is published.

**Account emails:** the verification, staff invitation and password-reset emails share one branded layout (`resources/views/emails/branded.blade.php`, with a plain-text twin). After a student clicks the verification link they see an "Email verified" page with a button to sign in. Super admins add staff without choosing a password: the new person gets an invitation email, sets their own password from it, and is sent to the sign-in page. Links last `AUTH_PASSWORD_RESET_EXPIRE` minutes (60 by default, 1440 in `render.yaml`).

**Rate limiting:** limits live in `app/Support/RateLimits.php`. Every page and Livewire call has a baseline of 300 a minute per signed-in person (or per address), the GraphQL endpoint (chat included) 120 a minute, and uploads 20 a minute. Account endpoints are tighter and counted per person: sign-in 5 tries per email and address (plus 40 per address in 10 minutes), registration 3 per email and 30 per address an hour, Forgot password 3 per email and 15 per address an hour, Resend Verification Email 1 a minute and 6 an hour (the button on the verify-email page and the "Send the verification email again" link on the profile page share the same counters), and staff creation 30 an hour per super admin. Behind a load balancer (Render) set `TRUSTED_PROXIES=*` so the visitor's real address is counted and not the balancer's; the counters live in the cache store (the database in production), so every instance shares them. Schools share one public address, so the per-address limits are generous on purpose.

**Database usage (super admin):** System Health shows response time (average and slowest of five checks), open connections (from `SHOW STATUS` on MySQL, or the process list on TiDB, which does not report that counter; "Not readable on this database" when neither can be read), storage used against the plan allowance (`DB_STORAGE_QUOTA_MB`, default 5120) and a link to the provider console (`DB_CONSOLE_URL`). Request Units are counted only by the provider, so the page points to its console instead of guessing.

**Ids are numbers for now.** A switch to UUID ids (#135) was tried and undone: it could not finish on TiDB, which cannot drop a numeric primary key, and it left the live database half converted. `2026_12_06_000002_restore_numeric_ids_after_failed_uuid_conversion` repairs a database in that state (it puts the numeric links back from the leftover `uuid_new` columns and recreates the lost indexes, composite key and foreign keys) and does nothing on a healthy one. Take a TiDB snapshot before it runs; an audit-log entry whose subject had already been deleted comes back with subject id 0. UUIDs can come back later, but only with a conversion tried on a TiDB copy first.

**Live logs (super admin):** Super Admin → Logs shows the app's own log as it happens, with an All / Errors / Warnings / Requests filter, search and a Live tail that polls every 2 seconds. Every request is written to `storage/logs/live.log` (path only, never the query string; reset and verify links are masked; passwords, bearer tokens and keys are hidden when shown); the health check and the page's own polling are skipped. Warnings and errors reach the same file when `live` is in `LOG_STACK` (`stderr,live` in `render.yaml`, with `LOG_CHANNEL=stack`). The file restarts after `LIVE_LOG_MAX_KB` (5120) and, on Render's free plan, whenever the server restarts; with more than one instance each keeps its own file.

**Capacity (estimates from [docs/DESIGN.md](docs/DESIGN.md), not load-tested):** the design targets about 400 students plus 10 to 20 advisers and 10 to 15 panelists (teachers and advisers are the same `faculty` role, with no account cap), with about 60 online at once, or roughly 6 to 12 requests a second. One Render Starter instance (about 0.5 CPU, 512 MB) should handle about 10 to 15 requests a second, so about 100 to 150 people online together is where it slows down. The first limits to hit are the per-address sign-up limit (30 an hour, so 400 students registering from one school address take about 13 hours), Gmail's roughly 500 emails a day, and the 5 GB uploads disk (about 2 to 3 five-megabyte versions per student).

The runbook is tracked as [#10](https://github.com/ejluv143/Examinus-academy/issues/10). Nothing is deployed yet, and the cPanel details are provisional until school IT answers.

## Security and privacy

- Uploaded manuscripts are private: stored outside the web root and served only after a permission check.
- Grades, verdicts and status changes are written to an append-only audit log.
- The app stores student names, school email, contact details and academic work, so it follows the Data Privacy Act of 2012 (RA 10173) and the school's data policy.
- **Do not** commit `.env` files, real student data or credentials. The sample data in this repository is fictional.
- Check the locked packages for known vulnerabilities with `composer audit --locked` and `npm audit` before a release.

## Authors and acknowledgment

**Maintainer:** [@ejluv143](https://github.com/ejluv143), for the San Isidro College School of Information Technology.

**Contributors:**

- James Paul Pandan ([@jamesp101](https://github.com/jamesp101))
- Jaime F. Eli Pascua

Thanks to:

- The School of IT for the *Revised Capstone Project Guidelines 2026*, which define the stages, deliverables, panel rules, grading weights and verdicts used here.
- The open-source projects this is built on: [Laravel](https://laravel.com), [Livewire](https://livewire.laravel.com), [Alpine.js](https://alpinejs.dev), [Tailwind CSS](https://tailwindcss.com), [Pest](https://pestphp.com) and [Vite](https://vitejs.dev).
- [The System Design Primer](https://github.com/donnemartin/system-design-primer), whose four-step method shaped the capacity and scaling analysis in the design document.
- The [Inter](https://rsms.me/inter/) and [Plus Jakarta Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans) typefaces and Google's Material Symbols icons.
- [Make a README](https://www.makeareadme.com), whose structure this file follows.

## License

Not chosen yet. The choice depends on the school's intellectual property policy for student and faculty work. Until then, all rights are reserved by the authors. Laravel and the other dependencies keep their own licenses (Laravel is MIT).

## Project status

**Pre-alpha, in active development.**

- **Done:** student consultations with automatic start and end times, attendance and CSV/PDF export, panel mode for teachers, profile photos, the notification bell and the messages tray with team group chat ([#81](https://github.com/ejluv143/Examinus-academy/issues/81), [#82](https://github.com/ejluv143/Examinus-academy/issues/82), [#83](https://github.com/ejluv143/Examinus-academy/issues/83)); the super admin module with editable role permissions, student and adviser registration with a strong-password rule, redesigned sign-in and registration pages, loading states, motion and a log-out confirmation ([#78](https://github.com/ejluv143/Examinus-academy/issues/78), [#79](https://github.com/ejluv143/Examinus-academy/issues/79)), the app shell and the ten staff screens on sample data, the student area on real data (accounts, dashboard, teams, proposal, submissions, My Documents with a Word-style editor), the adviser's return for revision or approval of a deliverable, the document reader with chapter list, search and anchored comments, the printable review report, announcements, and the Super Admin Missing Files screen, upload storage test, View as and confirmation resend, a Render deployment blueprint, Docker setup, CI, the test suite, the design document and the hosting request.
- **Next:** the rest of phase 1: the staff screens on real data, then notifications when an adviser decides or a team sends something in ([#2](https://github.com/ejluv143/Examinus-academy/issues/2)).
- **Waiting on others:** answers from the school IT office ([#9](https://github.com/ejluv143/Examinus-academy/issues/9)) and the official evaluation forms ([#8](https://github.com/ejluv143/Examinus-academy/issues/8)).
- **Deployment:** a Render blueprint exists (`render.yaml`, `docs/deploy-render.md`), but it is not confirmed live yet (the deploy log from 28 Nov ended in a health-check timeout).
