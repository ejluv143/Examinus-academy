# Deploying on cPanel

Production is the school's cPanel shared hosting: PHP and MySQL, no Docker, no daemons. The app runs from two folders:

```
/home/<cpaneluser>/
  examinus-academy/      the app, .env and storage/ (uploads). Not reachable from the web.
  public_html/           the web root: index.php, .htaccess, .user.ini, build/ (CSS and JS)
```

`index.php` in the package already points at `../examinus-academy`, so the two folders must sit side by side. For a subdomain, cPanel suggests a document root such as `/home/<cpaneluser>/academy.sic.edu.ph`; use that folder in place of `public_html` and keep `examinus-academy/` next to it. Give the app a document root of its own: a `public_html` that also holds other sites' folders would be copied whole into the rollback copy and overwritten on a rollback.

Open questions for school IT are in [IT-REQUEST.md](IT-REQUEST.md). The steps below assume PHP 8.3 or newer, MySQL 8.0 (or MariaDB 10.6+), SSH access and one cron job.

## What you need first

| Item | Where in cPanel |
|---|---|
| A subdomain (staging first, for example `staging-academy.sic.edu.ph`) | Domains |
| HTTPS for it | SSL/TLS Status → Run AutoSSL |
| PHP 8.3+ for that domain, with `mbstring`, `intl`, `pdo_mysql`, `zip`, `gd`, `bcmath`, `fileinfo`, `openssl` | MultiPHP Manager, Select PHP Version / PHP Extensions |
| A database and a user with **All Privileges** on it | MySQL Databases |
| A mail account to send from, for example `noreply@<domain>` | Email Accounts |
| SSH access, or File Manager and Terminal | SSH Access, Terminal |
| One cron job | Cron Jobs |

## Build the package

On your machine, or from GitHub Actions (see the README, *Releasing*):

```bash
bash scripts/build-release.sh          # dist/examinus-academy.zip
```

The zip holds `examinus-academy/`, `public_html/` and `RELEASE.txt` (build time and commit).

## First install

1. **Upload.** In File Manager, upload the zip to `/home/<cpaneluser>/` and extract it. Move the contents of the extracted `public_html/` into the domain's document root (including the hidden `.htaccess` and `.user.ini`; turn on *Show Hidden Files* in File Manager settings).
2. **Settings.** Copy `examinus-academy/.env.cpanel.example` to `examinus-academy/.env` and fill in every `<...>` value: `APP_URL`, the `DB_*` values from MySQL Databases and the `MAIL_*` values from the mail account's *Connect Devices* page.
3. **Key, tables and caches.** In Terminal (or over SSH):
   ```bash
   cd ~/examinus-academy
   php -v                              # must be 8.3+; if not, use the MultiPHP binary, see Troubleshooting
   php artisan key:generate --force    # first install only
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan event:cache
   ```
   Copy the `APP_KEY` line from `.env` to a safe place (a password manager). Without it a restored backup cannot read saved AI keys.
4. **Permissions.** Folders 755, files 644. `storage/` and `bootstrap/cache/` must be writable by your cPanel user (the default on cPanel, where PHP runs as that user).
5. **Cron.** Cron Jobs → *Once Per Minute*, command:
   ```
   /usr/local/bin/php /home/<cpaneluser>/examinus-academy/artisan schedule:run >> /dev/null 2>&1
   ```
   No tasks are scheduled yet, but the cron is what runs them once there are. Jobs run inside the request (`QUEUE_CONNECTION=sync`), so no queue worker is needed.
6. **First accounts.** Create the term and the first coordinator (the password is asked at a prompt):
   ```bash
   php artisan academy:term 2026-2027 1
   php artisan academy:user coordinator@sic.edu.ph "Head Coordinator" coordinator
   ```
   Do **not** run `db:seed`: its accounts share one known password, and it does nothing in production anyway.
7. **Check.** Open `https://<domain>/up` (should say the application is up), sign in, upload a test deliverable, and send a password reset to yourself to check mail. Super Admin → System Health shows the database, storage and settings.

## Updating

Back up first (see *Backup and restore*), then either:

- **From GitHub Actions** (once SSH is confirmed): start *Release package* by hand and tick **deploy**. The job keeps the running version in `examinus-academy.previous/` and `<document root>.previous/`, uploads the new files without touching `.env` or `storage/`, then runs `down`, `migrate --force`, the caches and `up`. Setup is in the README, *Deploying from Actions*.
- **By hand:**
  ```bash
  cd ~
  php examinus-academy/artisan down --retry=60
  rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ examinus-academy/ examinus-academy.previous/
  rsync -a --delete public_html/ public_html.previous/
  unzip -oq examinus-academy.zip -d release
  rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ release/examinus-academy/ examinus-academy/
  rsync -a release/public_html/ public_html/
  cd examinus-academy
  php artisan migrate --force
  php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
  php artisan up
  rm -rf ~/release
  ```

## Deploying with cPanel Git Version Control

An alternative to the zip: cPanel clones the repository and runs `.cpanel.yml`, which calls `scripts/cpanel-deploy.sh`. Use it only when the server has **Composer** and **Node.js with npm** (ask IT; on CloudLinux, *Setup Node.js App* provides Node). The clone has no `vendor/`, no built CSS and JS and no WordCraft, so the script builds them on the server.

Once:

1. Do the *First install* steps 2 to 6 above, or at least create `~/examinus-academy/.env` from `.env.cpanel.example`. The script stops when `.env` is missing.
2. Create `~/.examinus-academy-deploy` with the paths and programs (shell syntax; every line is optional):
   ```bash
   APP_PATH=$HOME/examinus-academy
   PUBLIC_PATH=$HOME/academy.sic.edu.ph          # the domain's document root; default $HOME/public_html
   PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php  # default php; must be 8.3+
   COMPOSER_BIN=/opt/cpanel/composer/bin/composer # default composer
   NPM_BIN=npm
   ```
3. Git Version Control → *Create*, clone `https://github.com/ejluv143/Examinus-academy` (a private repository needs a deploy key) into a folder outside the web root, for example `~/repositories/examinus-academy`.

Each update: back up the database, then Git Version Control → *Manage* → *Pull or Deploy* → **Update from Remote**, then **Deploy HEAD Commit**. The script:

1. builds in `~/examinus-academy.build` (Composer packages, WordCraft, CSS and JS), with the site still up; a failed build changes nothing live
2. turns on maintenance mode and copies the running version to `examinus-academy.previous` and `<document root>.previous`
3. copies the build into `~/examinus-academy`, keeping `.env`, `storage/` and `bootstrap/cache/`
4. updates the document root, with `index.php` pointing at the absolute `APP_PATH`
5. migrates, refreshes the caches and turns maintenance mode off

The output is under *Last Deployment Information*. If a step after 2 fails, the site stays in maintenance mode: fix the cause and deploy again, or roll back as below.

## Upload limits

`.user.ini` in the package sets the upload and memory limits. It replaces any `.user.ini` written by cPanel's MultiPHP INI Editor, so change the limits in `scripts/build-release.sh`, not in cPanel. `expose_php` cannot be set there; ask IT to turn it off in the MultiPHP INI Editor if they want it hidden.

## Rollback

Switching to `.previous` restores the code only. It does not undo migrations, so after an update that changed the database you also need the backup from step 2.

1. Put the site in maintenance: `php ~/examinus-academy/artisan down`.
2. If the failed update ran migrations, restore the database backup taken before it (below). Do not use `migrate:rollback` on live data unless you have checked that the migration's `down()` loses nothing.
3. Switch the code back:
   ```bash
   cd ~
   rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ examinus-academy.previous/ examinus-academy/
   rsync -a --delete public_html.previous/ public_html/
   cd examinus-academy
   php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
   php artisan up
   ```
   With `PUBLIC_PATH` set to another document root, use that folder and its `.previous` in place of `public_html`. Without a `.previous` folder, extract the zip of the earlier release (GitHub → Releases) and upload it as in *Updating*.

## Backup and restore

Back up before every update and at least once a week during the term. Practise one restore per term on the staging subdomain.

| What | Back up | Restore |
|---|---|---|
| Database | cPanel → Backup → *Download a MySQL Database Backup*, or `mysqldump -u <user> -p <database> \| gzip > ~/backups/academy-$(date +%F).sql.gz` | phpMyAdmin → Import, or `gunzip < file.sql.gz \| mysql -u <user> -p <database>` |
| Uploads | `tar -czf ~/backups/storage-$(date +%F).tar.gz -C ~/examinus-academy storage/app` | `tar -xzf file.tar.gz -C ~/examinus-academy` |
| Settings | `.env` (holds `APP_KEY` and passwords; keep it in a password manager, not in a shared drive) | Copy it back, then `php artisan config:cache` |

Keep backups outside `public_html`. Uploaded manuscripts and student data fall under the Data Privacy Act (RA 10173), so do not copy them to personal devices.

## Troubleshooting

- **500 error with no details:** read `~/examinus-academy/storage/logs/laravel.log`. Never set `APP_DEBUG=true` on the live site.
- **`php -v` shows an old version in Terminal:** the domain's PHP and the command-line PHP can differ. Use the MultiPHP binary, for example `/opt/cpanel/ea-php83/root/usr/bin/php`, in the commands and in the cron job.
- **Changed `.env` but nothing changed:** run `php artisan config:cache` again; the cached config ignores `.env`.
- **Styles missing:** `build/` was not copied into the document root, or `APP_URL` does not match the address in the browser.
- **Uploads fail above 2 MB:** `.user.ini` is missing from the document root, or the server runs PHP as an Apache module, which ignores it. Ask IT to set `upload_max_filesize=25M` and `post_max_size=30M` in the MultiPHP INI Editor.
- **Mail not arriving:** check the `MAIL_*` values against *Connect Devices*, and ask IT that SPF and DKIM are on for the domain (Email Deliverability).
- **Signed out on every page:** `SESSION_SECURE_COOKIE=true` needs HTTPS. Turn on AutoSSL and use `https://` in `APP_URL`.
