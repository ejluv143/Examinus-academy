# Hosting notice and request to the School IT Office

**To:** IT Office, San Isidro College
**From:** School of Information Technology (capstone management system team)
**Subject:** Hosting for "Examinus Academy" (thesis / capstone management system)

Good day. We are building a web system to manage research, capstone and thesis work for the BSIT program (team formation, proposals, adviser approval, document submission and review, defenses, and grading), based on the Revised Capstone Project Guidelines 2026. We plan to host it on the college's cPanel server and would like to inform you and confirm that this is possible.

## What we plan to use
- A subdomain, for example `academy.sic.edu.ph`, with HTTPS.
- One MySQL (or MariaDB) database.
- One mail account on the domain (SMTP) for system notifications.
- One cron job, running every minute.
- About 15 GB of disk space per year (45 GB over three years) for uploaded manuscripts.
- No installation of software on the server, and no root access.

## What we need you to confirm
| # | Question |
|---|---|
| 1 | Which PHP versions does cPanel offer (MultiPHP Manager)? We need 8.3 or newer. |
| 2 | Is the PHP `upload_max_filesize` / `post_max_size` adjustable to 64 MB for this site? |
| 3 | Which PHP extensions are enabled: mbstring, openssl, pdo_mysql, fileinfo, zip, gd, intl, curl? |
| 4 | Can we create a subdomain, a database and a mail account, and add a cron job? |
| 5 | Is SSH or Git Version Control available, or should we hand you a zip to deploy? |
| 6 | What is the disk quota and the backup policy (frequency, retention)? |
| 7 | Who is the contact person for server issues, and what is the process for changes? |
| 8 | Is there a staging subdomain we can use for testing before going live? |
| 9 | Which database engine and exact version does cPanel provide (MySQL 8.0, MySQL 5.7, or MariaDB 10.x)? We develop against MySQL 8.0 and will adjust if it differs. |
| 10 | How are database names and users created (prefix per cPanel account), and may the app's database user create tables (needed for migrations)? |

## Data and privacy
The system stores student names, school emails, contact numbers and academic submissions. Access is limited by role (student, adviser, panel, coordinator, admin), and all documents are private. We will follow the college's data privacy policy and RA 10173; please tell us if there is a required data-handling form or review.

## Timeline
- Now: development on our own machines, no server needed.
- After your confirmation: staging deployment for testing with one adviser and one team.
- After testing: production use for the next capstone term.

If a different setup is preferred by the IT Office, such as a separate server or a different hosting approach, we are open to adjusting.

Thank you.
