{ pkgs, config, ... }:

# `devenv up` runs the whole project without Docker: it installs the Composer and npm packages, creates `.env`,
# starts MySQL and Mailpit, migrates and seeds the database, then serves the app (http://localhost:8000) with the
# Vite dev server and the scheduler. `devenv shell` gives the same PHP, Composer, Node and MySQL client, e.g. for
# `php artisan test` (MySQL must be running: `devenv up`).

let
  # devenv moves a service to the next free port when its own is taken, so the app is told the ports the services
  # actually got, not the numbers written below.
  appPort = config.processes.serve.ports.http.value;
  dbPort = config.processes.mysql.ports.main.value;
  smtpPort = config.processes.mailpit.ports.smtp.value;

  # Same names as docker-compose.yml and .env.example.
  db = {
    name = "academy";
    user = "academy";
    password = "academy";
  };

  # Mail goes to Mailpit. Only the app's processes get this, so `php artisan test` in the shell keeps the array
  # mailer from phpunit.xml (a real environment variable would win over it).
  mail = {
    MAIL_MAILER = "smtp";
    MAIL_HOST = "127.0.0.1";
    MAIL_PORT = toString smtpPort;
  };
in
{
  # PHP 8.3 is what CI and production (cPanel) run; the default extensions cover the Dockerfile's
  # (pdo_mysql, mbstring, zip, intl, gd, bcmath, pcntl). Composer comes with it.
  languages.php = {
    enable = true;
    package = pkgs.php83.buildEnv {
      # Deliverable uploads are up to 20 MB (config/academy.php).
      extraConfig = ''
        upload_max_filesize = 25M
        post_max_size = 30M
      '';
    };
  };

  # Node 22 (with npm) for Vite.
  languages.javascript = {
    enable = true;
    package = pkgs.nodejs_22;
  };

  # For scripts/fetch-wordcraft.sh.
  packages = [
    pkgs.curl
    pkgs.unzip
  ];

  # MySQL 8.4 LTS: nixpkgs removed 8.0 when it reached end of life. Data lives in .devenv/state/mysql.
  services.mysql = {
    enable = true;
    package = pkgs.mysql84;
    settings.mysqld = {
      # 3307 like docker-compose.yml, clear of a MySQL already on 3306.
      port = 3307;
      bind-address = "127.0.0.1";
      character-set-server = "utf8mb4";
      collation-server = "utf8mb4_unicode_ci";
      # The X protocol is not used; its port (33060) would clash with another MySQL.
      mysqlx = "OFF";
    };
    initialDatabases = [
      { name = db.name; }
      # The tests' database: tests/TestCase.php refuses any other.
      { name = "${db.name}_test"; }
    ];
    ensureUsers = [
      {
        name = db.user;
        password = db.password;
        host = "%";
        ensurePermissions = {
          "${db.name}.*" = "ALL PRIVILEGES";
          "${db.name}_test.*" = "ALL PRIVILEGES";
        };
      }
    ];
  };

  # Mail inbox on http://localhost:8025, SMTP on 1025.
  services.mailpit.enable = true;

  # Real environment variables win over .env, so a .env copied from .env.example (DB_HOST=db, for Docker) works as
  # is. The database name, user and password stay in .env: a DB_DATABASE set here would also win over phpunit.xml's
  # academy_test, and the tests would refuse to run.
  env = {
    APP_URL = "http://localhost:${toString appPort}";
    DB_HOST = "127.0.0.1";
    DB_PORT = toString dbPort;
  };

  # Everything a fresh clone needs before the app can start. Each step does nothing when it is already done.
  tasks."app:install" = {
    exec = ''
      set -euo pipefail
      composer install --no-interaction
      npm install --no-audit --no-fund
      [ -f .env ] || cp .env.example .env
      grep -q '^APP_KEY=.' .env || php artisan key:generate --no-interaction
      # The Word-style editor of My Documents (about 70 MB, not kept in git).
      sh scripts/fetch-wordcraft.sh
    '';
  };

  # The seeder only makes the local development accounts and term, and can run again safely.
  tasks."app:migrate" = {
    exec = "php artisan migrate --seed --force --no-interaction";
    # The configure task finishes once MySQL is up and the databases and user exist.
    after = [
      "app:install"
      "devenv:mysql:configure"
    ];
  };

  processes.serve = {
    ports.http.allocate = 8000;
    # --no-reload: otherwise `artisan serve` drops the variables above for the web server and reads .env alone.
    # Restart this process after editing .env.
    exec = "exec php artisan serve --no-reload --port=${toString appPort}";
    env = mail;
    after = [ "app:migrate" ];
  };

  processes.vite = {
    exec = "exec npm run dev";
    after = [ "app:install" ];
  };

  # Stands in for production's one-minute cron (`artisan schedule:run`).
  processes.scheduler = {
    exec = "exec php artisan schedule:work";
    env = mail;
    after = [ "app:migrate" ];
  };
}
