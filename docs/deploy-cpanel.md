# Deploying on cPanel

Production is the school's cPanel shared hosting: PHP and MySQL, no Docker, no daemons. The app lives in one folder, and the domain serves only its `public/` folder:

```
/home/<cpaneluser>/
  sites/
    examinus-academy/          the app, .env and storage/ (uploads). Not reachable from the web.
      public/                  the domain's document root: index.php, .htaccess, .user.ini, build/ (CSS and JS)
  public_html/                 your existing site, if any. The app never writes here.
```

When you create the subdomain in cPanel (Domains), set its **document root** to `sites/examinus-academy/public`. No domain may use `sites` or `sites/examinus-academy` as its document root: that would put `.env` and the uploaded manuscripts on the web. Both deploy methods check this on the server and stop if it is wrong.

Open questions for school IT are in [IT-REQUEST.md](IT-REQUEST.md). The steps below assume PHP 8.3 or newer, MySQL 8.0 (or MariaDB 10.6+), SSH access and one cron job.

## What you need first

| Item | Where in cPanel |
|---|---|
| A subdomain (staging first, for example `staging-academy.sic.edu.ph`) with document root `sites/examinus-academy/public` | Domains |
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

The zip holds `sites/examinus-academy/` (the app with its `public/` folder and production packages) and `RELEASE.txt` (build time and commit).

## First install

1. **Upload.** In File Manager, upload the zip to `/home/<cpaneluser>/` and extract it there. It creates `sites/examinus-academy/` and leaves `public_html/` alone. To see the hidden `.htaccess`, `.user.ini` and `.env` files, turn on *Show Hidden Files* in File Manager settings.
2. **Settings.** Copy `sites/examinus-academy/.env.cpanel.example` to `sites/examinus-academy/.env`. Generate the app key in Terminal and paste it after `APP_KEY=`:
   ```bash
   php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;'
   ```
   Save that key in a safe place (a password manager) and never change it: a new key signs everyone out and makes saved AI keys unreadable. Then fill in every `<...>` value: `APP_URL`, the `DB_*` values from MySQL Databases and the `MAIL_*` values from the mail account's *Connect Devices* page.
3. **Tables and caches.** In Terminal (or over SSH):
   ```bash
   cd ~/sites/examinus-academy
   php -v                              # must be 8.3+; if not, use the MultiPHP binary, see Troubleshooting
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan event:cache
   ```
4. **Permissions.** Folders 755, files 644. `storage/` and `bootstrap/cache/` must be writable by your cPanel user (the default on cPanel, where PHP runs as that user).
5. **Cron.** Cron Jobs → *Once Per Minute*, command:
   ```
   /usr/local/bin/php /home/<cpaneluser>/sites/examinus-academy/artisan schedule:run >> /dev/null 2>&1
   ```
   No tasks are scheduled yet, but the cron is what runs them once there are. Jobs run inside the request (`QUEUE_CONNECTION=sync`), so no queue worker is needed.
6. **First accounts.** Create the term and the first coordinator (the password is asked at a prompt):
   ```bash
   php artisan academy:term 2026-2027 1
   php artisan academy:user coordinator@sic.edu.ph "Head Coordinator" coordinator
   ```
   Do **not** run `db:seed`: its accounts share one known password, and it does nothing in production anyway.
7. **Check.** Open `https://<domain>/up` (should say the application is up), sign in, upload a test deliverable, and send a password reset to yourself to check mail. Super Admin → System Health shows the database, storage and settings. Also open `https://<domain>/.env`: it must **not** download anything.

## Updating

Back up first (see *Backup and restore*), then use one of three ways.

### From GitHub Actions

Once SSH is confirmed: start *Release package* by hand and tick **deploy**. Setup is in the README, *Deploying from Actions*. The job:

1. checks on the server that a domain serves `<DEPLOY_APP_PATH>/public` and none serves a folder above it
2. copies the running version to `examinus-academy.previous/`
3. uploads the new files, keeping `.env`, `storage/`, `public/.well-known/` and the PHP version lines cPanel adds to `public/.htaccess`
4. runs `down`, `migrate --force`, the caches and `up`

### With cPanel Git Version Control

cPanel clones the repository and runs `.cpanel.yml`, which calls `scripts/cpanel-deploy.sh`. Use it only when the server has **Composer** and **Node.js with npm** (ask IT; on CloudLinux, *Setup Node.js App* provides Node). The clone has no `vendor/`, no built CSS and JS and no WordCraft, so the script builds them on the server.

Once:

1. Create `~/sites/examinus-academy/.env` as in *First install*, step 2, including `APP_KEY`. The script stops when `.env` or the key is missing.
2. Optionally create `~/.examinus-academy-deploy` (shell syntax; every line is optional):
   ```bash
   APP_PATH=$HOME/sites/examinus-academy            # the default
   PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php    # default php; must be 8.3+
   COMPOSER_BIN=/opt/cpanel/composer/bin/composer   # default composer
   NPM_BIN=npm
   ```
3. Git Version Control → *Create*, clone `https://github.com/ejluv143/Examinus-academy` (a private repository needs a deploy key) into a folder outside any document root, for example `~/repositories/examinus-academy`.

Each update: back up the database, then Git Version Control → *Manage* → *Pull or Deploy* → **Update from Remote**, then **Deploy HEAD Commit**. The script:

1. checks the document roots (as above), `.env` and `APP_KEY`
2. builds in `~/sites/examinus-academy.build` (Composer packages, WordCraft, CSS and JS), with the site still up; a failed build changes nothing live
3. turns on maintenance mode and copies the running version to `~/sites/examinus-academy.previous`
4. copies the build into `~/sites/examinus-academy`, keeping `.env`, `storage/`, `public/.well-known/` and cPanel's PHP version lines in `public/.htaccess`
5. migrates, refreshes the caches and turns maintenance mode off

The output is under *Last Deployment Information*. If a step after 3 fails, the site stays in maintenance mode: fix the cause and deploy again, or roll back as below.

If the document roots cannot be read (the script says so), check cPanel → Domains by hand and add `SKIP_DOCROOT_CHECK=1` to `~/.examinus-academy-deploy`.

### By hand, with the zip

```bash
cd ~/sites
php examinus-academy/artisan down --retry=60
rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ examinus-academy/ examinus-academy.previous/
unzip -oq ~/examinus-academy.zip -d ~/release
rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ --exclude=/public/.well-known/ \
  ~/release/sites/examinus-academy/ examinus-academy/
cd examinus-academy
rm -f bootstrap/cache/*.php && php artisan package:discover
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan up
rm -rf ~/release
```

This replaces `public/.htaccess`. If MultiPHP Manager had added PHP version lines to it, set the PHP version for the domain again afterwards.

## Upload limits

`public/.user.ini` sets the upload and memory limits. It replaces any `.user.ini` written by cPanel's MultiPHP INI Editor, so change the limits in the repository, not in cPanel. `expose_php` cannot be set there; ask IT to turn it off in the MultiPHP INI Editor if they want it hidden.

## Rollback

Switching to `.previous` restores the code only. It does not undo migrations, so after an update that changed the database you also need the backup taken before it.

1. Put the site in maintenance: `php ~/sites/examinus-academy/artisan down`.
2. If the failed update ran migrations, restore the database backup taken before it (below). Do not use `migrate:rollback` on live data unless you have checked that the migration's `down()` loses nothing.
3. Switch the code back:
   ```bash
   cd ~/sites
   rsync -a --delete --exclude=/.env --exclude=/storage/ --exclude=/bootstrap/cache/ examinus-academy.previous/ examinus-academy/
   cd examinus-academy
   rm -f bootstrap/cache/*.php && php artisan package:discover
   php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
   php artisan up
   ```
   Without a `.previous` folder, extract the zip of the earlier release (GitHub → Releases) as in *By hand, with the zip*.

## Backup and restore

Back up before every update and at least once a week during the term. Practise one restore per term on the staging subdomain.

| What | Back up | Restore |
|---|---|---|
| Database | cPanel → Backup → *Download a MySQL Database Backup*, or `mysqldump -u <user> -p <database> \| gzip > ~/backups/academy-$(date +%F).sql.gz` | phpMyAdmin → Import, or `gunzip < file.sql.gz \| mysql -u <user> -p <database>` |
| Uploads | `tar -czf ~/backups/storage-$(date +%F).tar.gz -C ~/sites/examinus-academy storage/app` | `tar -xzf file.tar.gz -C ~/sites/examinus-academy` |
| Settings | `.env` (holds `APP_KEY` and passwords; keep it in a password manager, not in a shared drive) | Copy it back, then `php artisan config:cache` |

Keep backups in `~/backups`, outside every document root. Uploaded manuscripts and student data fall under the Data Privacy Act (RA 10173), so do not copy them to personal devices.

## Troubleshooting

- **500 error with no details:** read `~/sites/examinus-academy/storage/logs/laravel.log`. Never set `APP_DEBUG=true` on the live site.
- **"Index of /" or a 403 instead of the app:** the domain's document root is not `sites/examinus-academy/public`.
- **`php -v` shows an old version in Terminal:** the domain's PHP and the command-line PHP can differ. Use the MultiPHP binary, for example `/opt/cpanel/ea-php83/root/usr/bin/php`, in the commands, the cron job and `PHP_BIN`.
- **Changed `.env` but nothing changed:** run `php artisan config:cache` again; the cached config ignores `.env`.
- **Styles missing:** `public/build/` is missing (the asset build failed), or `APP_URL` does not match the address in the browser.
- **Uploads fail above 2 MB:** `public/.user.ini` is missing, or the server runs PHP as an Apache module, which ignores it. Ask IT to set `upload_max_filesize=25M` and `post_max_size=30M` in the MultiPHP INI Editor.
- **Mail not arriving:** check the `MAIL_*` values against *Connect Devices*, and ask IT that SPF and DKIM are on for the domain (Email Deliverability).
- **Signed out on every page:** `SESSION_SECURE_COOKIE=true` needs HTTPS. Turn on AutoSSL and use `https://` in `APP_URL`.
