# Deploying on Render

Render runs the app from `Dockerfile.render`. It needs a MySQL 8 database from somewhere else, because Render's own databases are Postgres.

## What you need first
1. **A MySQL 8 database.** Free option: TiDB Cloud Serverless (MySQL compatible, needs TLS, already set by `MYSQL_ATTR_SSL_CA`). Aiven also has a small free MySQL. Create a database and note host, port, name, user and password.
2. **An email sender.** Render blocks outgoing SMTP (port 587), so production sends mail through the **Gmail API** over HTTPS (`MAIL_MAILER=gmail`). In Google Cloud, enable the Gmail API, create an OAuth client (Web application, redirect `https://developers.google.com/oauthplayground`), set the consent screen to *In production* (in *Testing* the refresh token expires after 7 days) and get a refresh token with the `https://www.googleapis.com/auth/gmail.send` scope from the OAuth Playground. Without it, verification and password reset emails fail. Resend (`MAIL_MAILER=resend` plus `RESEND_API_KEY`) also works once a domain is verified.
3. **An `APP_KEY`.** On your machine: `docker compose exec app php artisan key:generate --show`. Keep it safe. Changing it later logs everyone out and makes every saved AI key unreadable.

### Using Aiven for the database
Aiven's free MySQL plan works with this app (it is MySQL 8, and every table has a primary key, which Aiven requires). Check Aiven's current free-plan limits before relying on it: free services are small and can be switched off after a long idle time.
1. In Aiven create a **MySQL** service on the free plan, then open its **Connection information**.
2. In Render set `DB_HOST` (the service host), `DB_PORT` (Aiven uses its own port, not 3306; remember to change the `3306` in `render.yaml`), `DB_DATABASE` (`defaultdb` or one you create), `DB_USERNAME` (`avnadmin`) and `DB_PASSWORD`.
3. Aiven's certificate is signed by its own authority. Download **CA certificate** (`ca.pem`) and add it in Render as an environment variable:
   - `DB_SSL_CA_PEM` = the whole text of `ca.pem`, or
   - `DB_SSL_CA_BASE64` = `base64 -w0 ca.pem`, if your dashboard mangles line breaks.
   Remove the `MYSQL_ATTR_SSL_CA` line from `render.yaml`; the certificate variable replaces it.
4. In Aiven, allow Render's addresses (or "allow all" for a demo) under **Allowed IP addresses**.

## Deploy
1. Push the branch to GitHub.
2. In Render: **New → Blueprint**, pick the repository. Render reads `render.yaml`.
3. Fill in the values it asks for: `APP_KEY`, `APP_URL`, the `DB_*` values, `GMAIL_CLIENT_ID`, `GMAIL_CLIENT_SECRET`, `GMAIL_REFRESH_TOKEN`, `MAIL_FROM_ADDRESS` (the Gmail address the token belongs to) and `MAIL_FROM_NAME`. `MAIL_MAILER` is already `gmail` in `render.yaml`.

   **Mail sender:** mail is sent from the Gmail account the refresh token belongs to, and Gmail allows roughly 500 messages a day. For a larger launch, verify a school domain in Resend and switch `MAIL_MAILER` to `resend`.
4. Deploy. The first start runs the migrations. Watch the logs for `Missing environment variable: ...`; the start stops with that message when something is not set.
5. Open the site. `/up` is the health check.

## First setup (Render **Shell** tab)
```
php artisan academy:term 2026-2027 1
php artisan academy:user coordinator@school.edu.ph "Head Coordinator" coordinator
```
The second command asks for the password at a prompt. Students register on the site with a school email; faculty and other staff are created the same way with the `faculty` role.

Do **not** run the database seeder here. It only runs in local and testing, because its accounts share one known password.

## Free plan or paid plan
- **starter (in `render.yaml`)**: has a 5 GB disk for uploaded manuscripts and does not sleep. About $7 a month plus the disk.
- **free**: change `plan: starter` to `plan: free` and delete the `disk:` block. It sleeps after about 15 minutes idle (a slow first load) and **uploaded files are deleted on every deploy and restart**. Fine for a demo, not for real submissions.

## Good to know
- The connector for Claude, Gemini CLI and Codex is hidden here (`ACADEMY_MCP_ENABLED=false`): it is a local program and teachers cannot start it on a hosted site.
- The AI assistant works: teachers add their own API key under Settings, or use the copy and paste option. Manuscript text goes to the provider they pick.
- Scheduled tasks run inside the container once a minute. No queue worker is needed (`QUEUE_CONNECTION=sync`).
- Use your own domain under **Settings → Custom Domains**, then update `APP_URL`.
