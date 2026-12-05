# Examinus Academy: System Design (Phase 2)

Research, thesis and capstone management for San Isidro College, School of IT (BSIT).
Input: *Revised Capstone Project Guidelines 2026* (CMO No. 25, s. 2015) and the product decisions below.
Method: the four-step approach of the System Design Primer (section 4A). Output of this phase: architecture, system requirements, data design, UI map and test strategy. Phase 3 (build) starts from this document.

Status: draft for review. Items marked **[confirm]** depend on an answer from the owner.

**Hosting is an assumption, not a decision.** The school IT office controls the cPanel server and has not been asked yet. The request is drafted in `docs/IT-REQUEST.md`. Until IT replies, the app is developed locally (Docker, MySQL 8.0) and nothing is deployed, and every cPanel detail in this document (PHP version, limits, cron, mail, subdomain) is provisional.

---

## 1. Scope

A web system where students propose and develop research / capstone projects, advisers guide them, and panels review and grade them, across three sequential courses:

| Course | Stage | Ends with |
|---|---|---|
| Research Subject | Proposal | Proposal hearing verdict, approved proposal |
| Capstone Project 1 | Development | Three prototype milestones, adviser clearance |
| Capstone Project 2 | Evaluation and final defense | Final defense verdict, approval sheet, final submission |

Not in scope for the first release: quizzes/exams (stay in Examinus), plagiarism detection, payments, mobile apps. Login integration with Examinus is a later option (section 12).

## 2. Requirements baseline (stage 1 input)

### Functional
| ID | Requirement |
|---|---|
| F1 | A student creates a team (max 5), assigns each member one of 5 roles, and invites classmates. |
| F2 | The student team proposes a project (title, scope, limitations, design plan) and picks an adviser. Only students start projects. |
| F3 | The adviser approves, asks for revision, or comments on a proposal. |
| F4 | Teams submit deliverables D1 to D19 (section 6) as files, with versioning. |
| F5 | Reviewers (adviser, panel) read the PDF and leave comments, and teams reply and resubmit. |
| F6 | The coordinator schedules hearings and defenses and assigns the panel (chair + 2 members). |
| F7 | Panel members score with the official forms; the chair issues the unanimous verdict. |
| F8 | The system computes weighted grades per student per stage (section 7). |
| F9 | Revision lists and conformity of revisions are tracked until the adviser (or panel) signs off. |
| F10 | Each member writes progress journals (D19); the adviser logs consultations (at least 2 per month). |
| F11 | Peer evaluation among team members feeds the grade (10%). |
| F12 | Notifications (email and in-app) for submissions, reviews, schedules, verdicts. |
| F13 | Coordinator dashboard: all teams, stage, overdue items, upcoming defenses; exports (CSV/PDF). |
| F14 | Title novelty check support: the title history is searchable so a duplicate of a previous proponent's title is flagged. |
| F15 | Audit trail of every status change, verdict and grade edit. |

### Non-functional
| ID | Requirement |
|---|---|
| N1 | Runs on cPanel shared hosting (PHP + MySQL, cron, no root, no long-lived processes). |
| N2 | Uploaded documents are private: only the team, its adviser, its panel, the coordinator and admins can read them. |
| N3 | About 300 users in total, at most about 60 concurrent; pages respond in under 2 s on the shared host. |
| N4 | Files up to 50 MB (PDF, DOCX, ZIP of source); limit depends on host settings **[confirm]**. |
| N5 | Works on current Chrome, Edge and Firefox, and on a phone for reading and commenting. |
| N6 | Grades and verdicts are never silently changed: every edit is logged with who, when, old and new value. |
| N7 | Daily database backup; files backed up with the host's cPanel backup. |
| N8 | Data Privacy Act (RA 10173) aware: collect only names, school email, contact and academic data; retention rules set by the school. |

## 3. Actors and user matrix

| Role | Scope | Can |
|---|---|---|
| Student | own team | create/join team, propose, upload, reply to comments, journal, peer-evaluate |
| Adviser | assigned teams | review, comment, approve/return, endorse for hearing, evaluate, log consultations |
| Panel member | assigned defenses | read the manuscript, comment, score |
| Panel chair | assigned defenses | all panel rights, issue the final verdict |
| Coordinator | whole program | assign advisers and panels, schedule, see all, export, unlock |
| Admin | system | manage users, roles, terms, settings, audit log |

Adviser and panel are **assignments per team/defense**, not global roles. One person can be adviser for one team and a panel member for the same team or another (rule in 5.3).

## 4. Architecture

### 4.1 Style
Server-rendered monolith: one Laravel app. This matches shared hosting (no separate API process, no WebSockets, no containers).

```mermaid
flowchart LR
  B[Browser<br/>Blade + Livewire, PDF.js] -->|HTTPS| W[cPanel Apache<br/>PHP-FPM]
  W --> A[Laravel app]
  A --> DB[(MySQL)]
  A --> FS[(Private storage<br/>outside public_html)]
  A --> M[cPanel SMTP]
  C[cPanel cron every minute] -->|artisan schedule:run| A
  A --> Q[(jobs table<br/>database queue)]
```

### 4.2 Layers
- **HTTP/UI:** Blade views with Livewire components for interactive parts (team builder, comment threads, score sheets). Routes grouped per role area: `/student`, `/adviser`, `/panel`, `/coordinator`, `/admin`.
- **Domain/services:** `ProjectService` (status transitions), `SubmissionService` (versions, validation), `ReviewService`, `DefenseService` (scheduling, panel rules), `GradingService` (weights, verdict bands), `NotificationService`.
- **Policies:** one Laravel Policy per model (`ProjectPolicy`, `DocumentPolicy`, ...). Controllers never check roles inline.
- **Persistence:** Eloquent models, migrations, seeders (deliverable catalogue, rubric templates).
- **Jobs (database queue, run by cron):** send email, generate PDFs (approval sheet, hearing notice), build exports, nightly reminders.

### 4.3 Technology
| Concern | Choice |
|---|---|
| Language/framework | PHP 8.3+ **[confirm cPanel version]**, Laravel 13, Livewire 3, Pest 4 |
| UI | Blade + Livewire 3, Tailwind CSS (built locally with Vite, `public/build` committed or uploaded) |
| Database | MySQL 8.0 target (matches common cPanel hosting; **[confirm engine and version with IT]**). Local dev and the test suite both run on MySQL 8.0 in Docker, not SQLite, so dialect problems show up early. `Schema::defaultStringLength(191)` keeps migrations safe on older shared-host MySQL/MariaDB |
| Auth | Laravel session auth, email verification, password reset, optional lockout; school email domain allow-list |
| Files | Laravel `local` disk under `storage/app/private`, streamed through a controller after a policy check |
| PDF view | PDF.js with a comment layer (page + selected text range) |
| PDF output | DomPDF for hearing notice, approval sheet, grade report |
| Mail | cPanel SMTP |
| Tests | Pest (feature + unit), Laravel Dusk optional for the PDF viewer |

### 4.4 Deployment
```
/home/<user>/examinus-academy/      app code, vendor, storage, .env   (outside web root)
/home/<user>/public_html/           contents of Laravel public/ (index.php points one level up)
```
- Deploy: build assets and run `composer install --no-dev` locally, zip, upload and extract (or cPanel Git Version Control), then `php artisan migrate --force`, `config:cache`, `route:cache`.
- Cron: `* * * * * php /home/<user>/examinus-academy/artisan schedule:run`.
- `storage:link` is not used (files are never public).
- Environments: local (Docker, MySQL 8.0), staging subdomain `academy-test.<domain>` **[confirm]**, production.

## 4A. Capacity and scaling analysis (System Design Primer method)

Applies the four steps of [The System Design Primer](https://github.com/donnemartin/system-design-primer): use cases, constraints and assumptions; high-level design (section 4); core components (sections 5 to 9); then scale the design and name the trade-offs. Sections 4 to 9 are the output of steps 2 and 3; this section is steps 1 and 4.

### Step 1: use cases, constraints, assumptions
| Question | Answer |
|---|---|
| Who uses it? | Students (about 300 to 400), 10 to 20 advisers, 10 to 15 panelists, 1 to 3 coordinators, 1 to 2 admins at one college |
| How? | Short sessions: check status, upload a document, read and comment on a PDF, fill in a score sheet |
| What are the inputs/outputs? | Forms and file uploads in; status, comments, scores, verdicts, generated PDFs and CSV exports out |
| How many projects? | About 60 to 80 teams per term (5 members each) across three courses |
| Read to write ratio | About 20:1 (browsing and reading PDFs versus uploads, comments and scores) |
| Constraint | One cPanel shared host: no root, no Docker, no long-lived workers, PHP + MySQL only |

### Back-of-the-envelope estimates
| Item | Estimate |
|---|---|
| Requests per day | 400 users × about 30 page views = about 12,000 |
| Average load | 12,000 ÷ 86,400 s = about 0.15 req/s |
| Peak load (deadline day, 60 concurrent, one request per 10 s) | about 6 req/s, with bursts of about 20 req/s |
| Uploads | about 80 teams × 20 deliverables per year; deadline day may bring 50 uploads within a few hours |
| File storage per team per year | 8 manuscripts × 4 versions × 5 MB = 160 MB, plus about 20 small forms × 0.5 MB × 2 versions = 20 MB, so about 180 MB |
| Storage per year | 80 teams × 180 MB = about 15 GB (plan for 15 GB per year, keep 3 years = 45 GB) |
| Database size | well under 1 GB per year (comments, scores and audit rows are small) |
| Bandwidth | peak 20 concurrent PDF reads × 5 MB over a minute = about 14 Mbit/s: within shared-host limits |

Conclusion: the load is tiny for a stateless PHP app. The real risks are **storage quota, upload limits, deadline bursts and shared-host throttling**, not request volume.

### Step 4: scale the design (which Primer techniques apply, and which do not)
| Technique | Decision | Why |
|---|---|---|
| Load balancer, horizontal scaling | Not used | 6 req/s peak fits one PHP-FPM pool; the host does not offer more than one node |
| DNS / CDN | Optional Cloudflare (free) in front for TLS, static assets and DDoS shielding; private PDFs are never cached | Reduces host load; documents stay behind authorization |
| Reverse proxy | Apache on the host | Provided by cPanel |
| Application layer | Stateless Laravel app, sessions in the database | Lets the app move to a VPS or a second node later without code changes |
| Caching | Laravel cache (file or database driver) for the deliverable catalogue, rubric templates, grading profile and role lookups; Livewire/Blade fragment cache for dashboards (60 s); browser cache for hashed assets | Cheap, no Redis on shared hosting; invalidated on write |
| Database | One MySQL, normalized (3NF). Indexes on every foreign key and on `(project_id, status)`, `(defense_id)`, `(team_id)`. Eager loading to avoid N+1 queries. No sharding, no replicas | Read-heavy but small. Denormalize only one thing: `documents.current_version_id` and cached totals in `grades` |
| Asynchronism | Database queue run by cron every minute: email, PDF generation, exports, reminders. Uploads return immediately and post-processing (hash, page count) runs as a job | Matches the "message queue / task queue" pattern without a worker daemon |
| Back pressure | Per-user upload throttle, file size cap, and one open upload at a time per team | Protects the host on deadline day |
| Microservices | Not used | One team, one host, one deployable; a monolith is the right trade-off |
| Object storage | Later: move `local` disk to S3-compatible storage (Backblaze B2, Wasabi) by changing the Laravel disk, since all file access goes through one `DocumentStorage` service | Escape hatch when the host quota is reached |

### Trade-offs the Primer asks us to name
- **Consistency vs availability (CAP):** one MySQL node, so the system is effectively CP and strongly consistent. Grades, verdicts and revision sign-offs must never be stale or divergent, so there is no eventual consistency anywhere; only notifications are eventually delivered.
- **Availability:** a shared host realistically gives about 99.5% (about 3.6 h down per month). That is acceptable for an academic workflow, but the design avoids single points of data loss: nightly DB dump and file backup off the host, and a restore drill once per term. Failover is a documented manual procedure (restore on a VPS), not automatic.
- **Latency vs throughput:** optimize latency for page loads (cache, indexes); PDFs are streamed in chunks with `Range` support so large files do not block a PHP worker.
- **Performance vs scalability:** the system is fast for the expected load but not scalable beyond about 50 req/s without moving off shared hosting; that limit is accepted and written down.
- **SQL vs NoSQL:** relational (SQL) because data is structured, relational and needs transactions (verdicts, grades, uniqueness rules). No NoSQL.
- **Security (Primer checklist):** HTTPS everywhere, input sanitization against XSS and SQL injection (Eloquent bindings, Blade escaping), least privilege through Policies, parameterized queries, and secrets outside the web root (see section 9).

### Failure modes and mitigations
| Failure | Effect | Mitigation |
|---|---|---|
| Host disk quota reached | Uploads fail | Quota alert at 80% (scheduled job), size caps, move to object storage |
| Cron stops | No emails or PDFs | Heartbeat row written each run; coordinator banner if older than 5 minutes |
| Deadline-day burst | Slow or failed uploads | Throttle, retry-friendly chunked upload, extend deadlines per team (coordinator action) |
| Corrupt or partial upload | Broken file in a review | SHA-256 and size check; version is created only after the file verifies |
| Accidental data change | Wrong grade or verdict | Append-only audit log and soft deletes (N6, F15) |
| Host loss | Total outage | Off-host backups and a restore runbook on a VPS |

---

## 5. Domain design

### 5.1 Entities (ERD)

```mermaid
erDiagram
  USERS ||--o{ TEAM_MEMBERS : joins
  TERMS ||--o{ TEAMS : has
  TEAMS ||--o{ TEAM_MEMBERS : has
  TEAMS ||--o{ PROJECTS : proposes
  PROJECTS ||--o{ PROJECT_STAFF : assigned
  USERS ||--o{ PROJECT_STAFF : serves
  PROJECTS ||--o{ DOCUMENTS : holds
  DELIVERABLE_TYPES ||--o{ DOCUMENTS : types
  DOCUMENTS ||--o{ DOCUMENT_VERSIONS : versions
  DOCUMENT_VERSIONS ||--o{ COMMENTS : annotated
  PROJECTS ||--o{ DEFENSES : scheduled
  DEFENSES ||--o{ DEFENSE_PANELISTS : panel
  DEFENSES ||--o{ SCORE_SHEETS : scored
  SCORE_SHEETS ||--o{ SCORE_ITEMS : items
  DEFENSES ||--o{ REVISION_ITEMS : yields
  PROJECTS ||--o{ PROTOTYPE_REVIEWS : milestones
  TEAM_MEMBERS ||--o{ JOURNALS : writes
  TEAM_MEMBERS ||--o{ PEER_EVALUATIONS : gives
  PROJECTS ||--o{ CONSULTATIONS : logs
  TEAM_MEMBERS ||--o{ GRADES : receives
  PROJECTS ||--o{ EVENTS : audit
```

### 5.2 Key tables

| Table | Important columns |
|---|---|
| `users` | name, school email, contact, student_no, role flags (`is_admin`, `is_coordinator`), active |
| `terms` | school year, semester, course (`research`, `capstone1`, `capstone2`) |
| `teams` | alias, term_id, section/EDP code, regroup_locked |
| `team_members` | team_id, user_id, role (`pm`, `analyst`, `developer`, `qa`, `documenter`), left_at. Unique (team, user); unique (team, role); max 5 active |
| `projects` | team_id, title, kind, stage (`research`, `capstone1`, `capstone2`), status (5.3), abstract, scope, limitations, hardware/software spec, approved_at, parent_project_id (carries a project across courses) |
| `project_staff` | project_id, user_id, type (`adviser`, `panel_chair`, `panel_member`, `content_expert`, `patent_searcher`) |
| `deliverable_types` | code (D1..D19), name, stage, form_appendix, required_format, per_member (bool) |
| `documents` | project_id, deliverable_type_id, status, current_version_id |
| `document_versions` | document_id, number, file path, original name, mime, size, sha256, uploaded_by, note |
| `comments` | version_id, author_id, parent_id, page, text range/anchor, body, status (`open`, `resolved`) |
| `defenses` | project_id, kind (`pre_proposal`, `proposal`, `final`), scheduled_at, venue, status, verdict, verdict_by, verdict_at |
| `defense_panelists` | defense_id, user_id, seat (`chair`, `member`, `expert`), confirmed_at |
| `score_sheets` | defense_id, panelist_id, member_id (null for project-level), form, total, submitted_at |
| `score_items` | sheet_id, criterion, max, score, remark |
| `revision_items` | defense_id, requested_by, text, status (`open`, `done`, `verified`), verified_by |
| `prototype_reviews` | project_id, milestone (1..3), completion_pct, features_delivered, score, reviewer_id |
| `consultations` | project_id, adviser_id, held_at, notes, attendees |
| `journals` | member_id, week_of, body, hours, adviser_ack_at |
| `peer_evaluations` | project_id, evaluator_id, subject_id, score, comment (hidden from the subject) |
| `grades` | member_id, stage, components (JSON), total, verdict, locked_at |
| `events` | subject (polymorphic), actor_id, type, before, after, at (append-only audit) |

All tables use soft deletes except `events`. Indexes on `(project_id, status)`, `(team_id)`, `(defense_id)` and foreign keys.

### 5.3 State machines and rules

**Project status**
```
draft -> proposed -> (revision_requested <-> proposed) -> approved_by_adviser
  -> endorsed_for_hearing -> hearing_scheduled -> verdict_recorded
  verdict: approved | approved_with_revisions -> revisions_pending -> cleared
           disapproved -> closed (a new project is proposed)
```
Capstone 1 and 2 reuse the same project (`parent_project_id`) with their own stage statuses; Capstone 2 cannot open until Capstone 1 has adviser status "Approved" or "Approved with Minor Revisions".

**Rules enforced in services, with tests**
1. Team size 3 to 5 at stage start; at most 5 always; one person per role; regrouping only between Capstone 1 and 2, and only when the team has fewer than 3 members.
2. Only a student can create a project; the adviser defaults to the section's subject teacher and can be overridden by the coordinator.
3. A person can be adviser and panelist on the same project; each role keeps its own score parts and signature line.
4. Panel is chair + 2 members (content expert optional); a defense cannot be marked `scheduled` without 3 confirmed panelists and an adviser endorsement.
5. The chair issues the verdict only after every panelist has submitted a score sheet; the verdict must match the computed band unless the chair records a written reason (all changes are audited). Verdicts are final and irrevocable: after recording, only an admin with a reason can reopen.
6. A hearing notice (D5/D14) needs adviser endorsement before the coordinator can schedule.
7. Grades are computed per student, never per team (section 7), and lock when the coordinator closes the term.
8. A title that matches or closely resembles an earlier approved title is flagged to the adviser at proposal time (F14).

## 6. Deliverables catalogue (seed data)

| Code | Deliverable | Stage | Per member | Form |
|---|---|---|---|---|
| D1 | Project Team Assignments Form | Research | no | Appendix A (generated from team data) |
| D2 | Pre-Proposal Statements (3 to 5) | Research | no | Appendix B (structured form) |
| D3 | Project Working Title Form | Research | no | Appendix C (signatures: PM, adviser, patent searcher, dean) |
| D4 | Complete Proposal Manuscript, Ch. 1-3 | Research | no | PDF (+ optional Word) |
| D5 | Proposal Hearing Notice | Research | no | Appendix E (generated, signatures) |
| D6 | Revised Proposal Manuscript + Revision List and Conformity | Research | no | PDF |
| D7 | Grammarian's Certificate | Research | no | Appendix F, PDF scan |
| D8 | Research Approval Sheet (proposal) | Research | no | Appendix G, PDF scan |
| D9 | Final Proposal Manuscript (hardbound) | Research | no | physical: tracked as received |
| D10 | Softcopy of proposal (PDF + Word) | Research | no | PDF + DOCX |
| D11 | 1st Prototype (30-50%) + draft Ch. 1-4 | Capstone 1 | no | link/ZIP + PDF |
| D12 | 2nd Prototype (51-70%) + draft Ch. 1-4 | Capstone 1 | no | link/ZIP + PDF |
| D13 | 3rd Prototype (71-99%) + draft Ch. 1-4 | Capstone 1 | no | link/ZIP + PDF |
| D14 | Oral Defense Hearing Notice | Capstone 2 | no | Appendix E (generated) |
| D15 | ACM-formatted manuscript, Ch. 1-5 (for panel) | Capstone 2 | no | PDF |
| D16 | Complete Oral Defense Manuscript, Ch. 1-5 (for adviser) | Capstone 2 | no | PDF + DOCX |
| D17 | Research Approval Sheet (final) | Capstone 2 | no | PDF scan |
| D18 | Final softcopy + 3 hardbound copies, system, source, guides | Capstone 2 | no | ZIP + physical receipt tracking |
| D19 | Individual journals / progress reports | All | yes | in-app entries |

Physical items (D9, D18) are tracked as "received by the Dean's Office" checkboxes, not uploads. The guidelines have small inconsistencies (for example "two (3) copies", and a duplicated "revise the proposal manuscript" line under Capstone 2); the system follows the table above and flags them for the coordinator to confirm **[confirm]**.

## 7. Grading design

Computed per student. Stored as components (JSON) so a change in weights does not rewrite history.

**Research Subject (proposal):** manuscript rating from the panel's Capstone Proposal Defense Evaluation Form 60% + adviser evaluation 30% + peer evaluation 10%.
Verdict: Approved 86-100 (minor revisions, adviser checks) / Approved with Revisions 70-85 (documented in the revision list) / Disapproved below 70.

**Capstone 1:** prototypes 40% (1st 10, 2nd 15, 3rd 15) + technical implementation and code quality 20% + documentation and progress reports 15% + adviser evaluation 15% + peer evaluation 10%. Passing 75% (institutional policy).

**Capstone 2:** project output 60% + individual oral examination 20% + skills test 20%. Panel scores are averaged across the three panelists per component.
Verdict: Accepted 70-100 / Re-defense 65-69 / Not accepted below 65.

**Open inputs:** the criteria items and maxima of the official evaluation forms (proposal defense, final defense, revision list, peer evaluation) are not in the guidelines document. `score_items` is data-driven so the forms can be loaded as templates once received. Until then the forms are built as editable rubric templates, and phase 4 and 5 are not finalized.

Rounding: two decimals, half up, applied once at the end. Weights live in a `grading_profiles` config (versioned) and not in code.

## 8. UI design (map)

| Area | Pages |
|---|---|
| Student | Dashboard (stage, next deliverable, open comments), Team, Project (proposal form, status timeline), Documents (per deliverable, upload, version list), Review (PDF viewer with comment threads), Defense (schedule, revision list), Journal, Peer evaluation, Grades |
| Adviser | My teams, Team detail, Review queue, Endorse for hearing, Consultation log, Journal acknowledgements, Evaluation forms, Prototype scoring |
| Panel | My defenses, Manuscript viewer, Score sheet, Verdict (chair only) |
| Coordinator | Terms, Teams and members, Assign advisers/panels, Schedule, Overdue board, Grade release, Exports |
| Admin | Users, roles, settings (grading profiles, deliverable catalogue, rubric templates), Audit log |

UI principles: student-first (a student always sees "what do I do next"), role areas separated by URL, one primary action per page, mobile-friendly reading and commenting, accessible (labels, contrast, keyboard).

## 9. Security design

- Authorization by Policy on every model and file route; test matrix of role × action.
- Files: stored outside the web root with random names; served only through an authorized controller; MIME and extension allow-list; size caps; antivirus scan not available on shared hosting, so only allowed types are accepted and DOCX/ZIP are download-only (never rendered).
- Sessions: secure, httpOnly, SameSite=Lax; login throttling; password rules; email verification.
- Input: Laravel validation, Blade escaping, sanitized markdown for comments, CSRF on all forms.
- Peer evaluations are readable only by the adviser and coordinator; the subject sees aggregates only.
- Audit: append-only `events` for status, verdict, grade and permission changes.
- Secrets: `.env` outside the web root, `APP_DEBUG=false`.
- Privacy: no student data in logs; export and deletion process agreed with the school **[confirm]**.

## 10. System requirements

### 10.1 Server (production, cPanel shared hosting)
| Item | Requirement |
|---|---|
| PHP | 8.3 or newer with `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `zip`, `gd`, `intl`, `curl` |
| Database | MySQL 8 or MariaDB 10.6+ |
| Limits | `memory_limit` 256M, `upload_max_filesize` and `post_max_size` 64M, `max_execution_time` 60 s |
| Disk | 15 GB per year, 45 GB for three years (see section 4A) |
| Web server | Apache with `mod_rewrite` and HTTPS (AutoSSL) |
| Cron | one per-minute job |
| Mail | SMTP account on the domain |

### 10.2 Client
Any current Chrome/Edge/Firefox/Safari; 1280×720 or larger recommended; a PDF-capable browser; no plugins.

### 10.3 Development
PHP 8.5 and Composer (installed), Node (assets only, run in Docker), MySQL 8.0 in Docker. The drive is exFAT with no symlinks, so there is no `storage:link`, no `node_modules/.bin`, and tools are run through `php`/`node` directly; Git needs `core.fileMode=false` there.

## 11. Test strategy

| Level | What | How |
|---|---|---|
| Unit | grading math, verdict bands, status transitions, role-uniqueness and team-size rules | Pest, no DB |
| Feature | every route per role: allowed and denied; upload, version, comment, schedule, score, verdict flows | Pest + MySQL (`academy_test` database) |
| Authorization matrix | role × action for projects, documents, comments, scores, peer evaluations | data-driven test; fails when a new route has no policy |
| File security | other team cannot fetch a file; unauthenticated gets 302/403; bad MIME rejected | feature tests |
| Data integrity | migrations up/down, seeders, foreign keys, the audit entry for each change | feature tests |
| Browser | PDF viewer comment anchoring, team builder, score sheet totals | Laravel Dusk on a few critical paths |
| UAT | one real team per stage walks through with an adviser; checklist of F1-F15 | staging, signed off by the coordinator |
| Non-functional | 60 concurrent users on the proposal list and upload; page weight; host limits | k6 or `ab` against staging |
| Regression | full suite on every commit | CI (GitHub Actions) with a MySQL 8.0 service container |

Acceptance criteria per requirement are written as test names (for example `adviser_may_also_sit_on_the_panel`). Traceability: each requirement ID (F1-F15, N1-N8) maps to at least one test file in `tests/`.

## 12. Phasing and later integration

| Phase | Content |
|---|---|
| 1 Foundation | users, roles, terms, teams, proposal flow, adviser approval, audit |
| 2 Submissions | deliverables, versions, secure files, generated forms |
| 3 Review | PDF viewer with comments, revision requests |
| 4 Defenses | scheduling, panel, score sheets, verdicts, revision list (needs official forms) |
| 5 Grading | weighted grades, peer evaluation, approval sheet, exports (needs official forms) |
| 6 Polish | notifications, coordinator dashboard, load test, deployment runbook |

Later integration with Examinus: shared login (OAuth/SSO), roster import from classes, and links between a class and a term. Designed as an adapter so the core does not depend on it.

## 13. Open items

1. cPanel PHP version, `upload_max_filesize`, SMTP details, and a staging subdomain **[confirm]**.
2. Official evaluation forms (proposal defense, final defense, revision list, approval sheet, peer evaluation) are needed before phases 4 and 5.
3. UI flavor: Livewire (default) or Inertia + Vue.
4. GitHub repo owner and name (`Examinus-academy`) and when to push.
5. Retention and privacy policy (who may delete or export student data).
6. Resolve the guideline inconsistencies listed in section 6.
