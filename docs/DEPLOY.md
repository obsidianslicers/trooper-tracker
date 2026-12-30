# Deployment Guide

Production deployment instructions for Troop Tracker.

**For quick deployments, see deployment commands in [CHEAT_SHEET.md](CHEAT_SHEET.md).**

## Server Requirements

### Minimum Specs

- **PHP:** 8.4 or higher (CI and the Florida Garrison run 8.5)
- **Database:** MySQL 8.0 or higher
- **Web Server:** Apache 2.4+ or Nginx 1.18+
- **Node.js:** 20.19 or higher for Vite 7 (24 recommended, as in CI)
- **Composer:** 2.x
- **Memory:** 512MB minimum, 1GB+ recommended

### Required PHP Extensions

```bash
php -m | grep -E 'pdo|mysql|mbstring|tokenizer|xml|ctype|json|bcmath|fileinfo|openssl'
```

Required extensions:
- PDO, pdo_mysql
- mbstring
- tokenizer
- xml, ctype, json
- bcmath
- fileinfo
- openssl
- GD or Imagick (for image processing via intervention/image)
- Imagick with libheif support (for converting HEIC/HEIF phone photos on event uploads)

### PHP Upload Limits

Event photo uploads are validated by the app up to `TRACKER_IMAGE_MAX_UPLOAD_KB`
(50MB per image by default, enough for full-resolution 48-200MP phone photos), but PHP's own
defaults (`upload_max_filesize=2M`, `post_max_size=8M`) are smaller than that and
will silently reject files before the app ever sees them, regardless of the
`client_max_body_size` set in nginx below. Set these in `/etc/php/8.4/fpm/php.ini`
to match or exceed the app's limit, then restart PHP-FPM:

```ini
upload_max_filesize = 50M
post_max_size = 256M
max_input_time = 300
```

`post_max_size` must cover the whole request (all images in one upload), not just
a single file, so it should be sized well above `upload_max_filesize` (256M fits
about five full-size photos per upload). `max_input_time` gives slow mobile
connections time to finish sending large photos. Use the Imagick image driver:
GD holds the whole decoded photo in PHP memory and needs several GB for a
200MP photo.

```bash
sudo systemctl restart php8.4-fpm
```

The admin **System Check** page has an *Image Uploads* section that reports the
effective max photo size a trooper can upload, how many full-size photos fit in
one request, whether the photo storage and PHP temp directories are writable,
and whether `memory_limit` is enough for large photos when using the GD driver.

## Pre-Deployment Setup

### 1. Server Preparation

```bash
# Update system packages
sudo apt update && sudo apt upgrade -y

# Install PHP and required extensions
sudo apt install php8.4 php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-bcmath php8.4-curl php8.4-gd php8.4-zip php8.4-imagick -y

# Install MySQL
sudo apt install mysql-server -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js (via nvm recommended)
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.0/install.sh | bash
nvm install 24
nvm alias default 24   # deploy.sh loads nvm and uses its default
```

### 2. Database Setup

```bash
# Login to MySQL
sudo mysql -u root -p

# Create database and user
CREATE DATABASE trooper_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'trooper_user'@'localhost' IDENTIFIED BY 'secure_password_here';
GRANT ALL PRIVILEGES ON trooper_tracker.* TO 'trooper_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Application User

```bash
# Create dedicated application user
sudo adduser --disabled-password --gecos "" trooper
sudo usermod -aG www-data trooper
```

## Initial Deployment

### 1. Clone Repository

```bash
# Clone to web directory
cd /var/www
sudo git clone https://github.com/your-org/troop-tracker.git
sudo chown -R trooper:www-data troop-tracker
cd troop-tracker/tracker-app
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Install Node dependencies and build assets
npm ci
npm run build
```

### 3. Environment Configuration

```bash
# Copy environment template
cp .env.example .env

# Generate application key
php artisan key:generate

# Edit environment variables
nano .env
```

**Critical `.env` Settings:**

```env
APP_NAME="Troop Tracker"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=trooper_tracker
DB_USERNAME=trooper_user
DB_PASSWORD=secure_password_here

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"

# Queue Configuration
QUEUE_CONNECTION=database

# Session & Cache
SESSION_DRIVER=database
CACHE_STORE=database

# OAuth (if using)
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

XENFORO_CLIENT_ID=your_xenforo_client_id
XENFORO_CLIENT_SECRET=your_xenforo_client_secret
XENFORO_REDIRECT_URI="${APP_URL}/auth/xenforo/callback"
XENFORO_BASE_URL=https://your-forum-url.com
```

### 4. File Permissions

```bash
# Set ownership
sudo chown -R trooper:www-data /var/www/troop-tracker

# Set directory permissions
sudo find /var/www/troop-tracker -type d -exec chmod 755 {} \;
sudo find /var/www/troop-tracker -type f -exec chmod 644 {} \;

# Set storage and cache permissions
sudo chmod -R 775 /var/www/troop-tracker/tracker-app/storage
sudo chmod -R 775 /var/www/troop-tracker/tracker-app/bootstrap/cache
```

### 5. Database Migration

```bash
# Run migrations
php artisan migrate --force

# IMPORTANT: Generate base models after migrations
# DEVELOPMENT ONLY
php artisan code:models
php artisan fabricator:generate-factories

# Seed database (if needed)
php artisan db:seed --force
```

#### Plugins

After `php artisan migrate`, `deploy.sh` runs `php artisan plugins:reconcile`, which brings every plugin back to the state an administrator chose (see [Plugin packages on deploy](#plugin-packages-on-deploy)). Deploying by hand, run it yourself.

Plugins are off until enabled. If the site posts events to Discord, enable the Discord plugin once (it moved out of core). Enabling copies each organization's Discord mention into the plugin's own table. Enable the Discord and XenForo plugins before deploying the release that drops the old core columns (`2026_11_06_000001_drop_plugin_columns_from_core_tables`); if a site has data in them and never enabled the plugin, that migration stops rather than lose it:

```bash
php artisan plugins:enable discord
```

If the site uses XenForo, enable the XenForo plugin right after deploying: `php artisan plugins:enable xenforo`. Until it is enabled, XenForo login is unavailable, the hourly forum user sync stops and "require a linked forum account" is off, so troopers can only sign in with email or Google. Enabling it copies the `XENFORO_*` and `TRACKER_REQUIRE_XENFORO` values from `.env` onto its settings page; `php artisan xenforo:import-env` copies them again later.

If clubs sync their rosters from Google Sheets, enable the Google Sheets plugin too, from Admin > Plugins or `php artisan plugins:enable google-sheets`. Its Google client package isn't installed yet, so the plugin shows **Turns on at next deploy**; the next deploy installs the package and turns it on. Enabling copies each club's Sheet ID into the plugin's table. Until it is on, the Sheets-based club syncs and member lookups read nothing.

#### Plugin packages on deploy

Once a plugin is installed, every later deploy keeps it as it was, with nothing to set in `.env`, `composer.json` or the script. That holds for bundled plugins, uploaded zips and plugin folders copied onto the server, including the Composer packages they need.

**Where plugins live.** Uploaded zips go to `storage/app/plugins`, outside the git checkout. Put a plugin you copy onto the server there too (it shows as "Custom"); it is found and reconciled like an upload. Don't copy plugins into `tracker-app/plugins/` on the server: that folder belongs to the repository. Each plugin's choices are in the database (`tt_plugins`: enabled or waiting, settings, source, installed version, status and last error).

**Packages.** The app's `composer.json` never lists a plugin. Each plugin folder that is on or waiting to be turned on (bundled, uploaded or copied) lists its packages in its own `composer.json`; those are what the deploy installs, from Packagist. The app saves that list to `storage/app/plugin-deploy/requirements.json` whenever a plugin is enabled, disabled or updated, and the deploy refreshes it from the new release before Composer runs (`php artisan plugins:packages --write`). Two plugins that need the same package must both be satisfied. Then `php bin/plugin-composer prepare` builds `composer.plugins.json`: the app's `composer.json`, plus those packages, with every core package held at the exact version in this release's `composer.lock`. Composer then installs from it with its own lock file, `composer.plugins.lock`, which stays on the server (both files are git-ignored):

```bash
COMPOSER=composer.plugins.json composer update <plugin packages and changed core packages> \
    --with-dependencies --minimal-changes --no-dev --no-scripts
```

So core packages always match the release, plugin packages keep the versions they had, and a deploy where nothing changed changes nothing ("Nothing to modify in lock file"). When no plugin needs packages, the deploy runs a plain `composer install`.

**Trust.** Packages are only installed by `deploy.sh`, never from a web request, and only administrators can install or enable plugins. They install with `--no-scripts`, and only the Composer extensions the app's own `composer.json` allows (`config.allow-plugins`) may run, so a plugin's dependencies can't run install scripts.

**Order.** `deploy.sh` takes a lock (`storage/framework/deploy.lock`) so two deploys never run Composer or migrations at once, then:

1. notes which enabled plugins can't run already (`php artisan plugins:unmet`);
2. syncs the code and installs packages as above, then checks with `bin/plugin-composer verify` that no core package moved;
3. stops, before the site goes into maintenance mode, if a plugin that could run before can't now: it puts the previous release and its packages back and exits with an error;
4. runs the app's migrations;
5. runs `php artisan plugins:reconcile`, which applies uploaded updates that were waiting for their packages, runs plugin migrations for plugins whose files changed, turns on plugins that were waiting, records each plugin's and package's installed version and status, marks plugins whose files are gone as missing (their settings and data are kept), and saves what packages the plugins now need;
6. if that changed what plugins need, installs packages, migrates and reconciles again (if that install fails, the packages from step 2 are put back);
7. records this release, with its packages, as the last good one.

**When something fails.** If the packages plugins now need can't be installed (a version that doesn't exist, a conflict with the app or another plugin, a network error), the deploy installs the last set that installed cleanly (`requirements.installed.json`), so every plugin that was working keeps its packages. Plugins that needed the new packages keep their files, settings and data, stay in their chosen state, and show on the Plugins page as waiting or failed with Composer's error; the next deploy tries again. If even the last good set can't be installed, or a plugin that was running would lose something it needs, the deploy stops and puts the previous release and its packages back (step 3). The error is saved in `storage/app/plugin-deploy/composer-result.json` and the full output in `composer.log` beside it. `plugins:reconcile` never fails the deploy and never reports a plugin as active when it isn't: a plugin whose update or migrations failed shows **Needs attention**, keeps its previous installed version, and the error says what failed.

**Interrupted deploys.** A deploy that is cut off part way leaves `storage/app/plugin-deploy/deploy-in-progress` behind. The next deploy says so and simply does every step again; if it has to stop, it goes back to the release that was running before the interrupted one.

**Rollback.** Each good deploy saves its `composer.plugins.json`, `composer.plugins.lock` and installed requirements under `storage/app/plugin-deploy/releases/<commit>/` (the last ten). `bash deploy.sh --rollback` deploys the release before the last good one, starting from the plugin packages it had. A rollback does not undo migrations, and it does not bring back older files of uploaded or copied plugins, which live outside git.

#### Plugin deploys from Command Staff

A System Owner can make plugin changes go live without waiting for the next deploy: **Deploy now** on Command Staff > Plugins. It does what a deploy does for plugins (installs their Composer packages, migrates, `plugins:reconcile`) without pulling new code or rebuilding the front end, by running `bin/plugins-update`. The site shows a maintenance page for a few seconds.

The web server never runs it. The button only leaves `storage/app/plugin-deploy/deploy-requested.json`; `bin/plugins-deploy-requested` picks it up and must run every minute as the user that runs `deploy.sh`. Add it to that user's crontab once (`crontab -e` as `admin`):

```cron
* * * * * bash /home/admin/trooper-tracker/tracker-app/bin/plugins-deploy-requested
```

With no request it only touches `deploy-runner-seen`; the Plugins page warns when a request is waiting and the script hasn't run for ten minutes. A request made while a deploy is running waits for it to finish. The last run's output is in `storage/app/plugin-deploy/deploy.log`, and the page shows it when the run failed.

Set the webhook under Command Staff > Plugins > Discord > Settings, or keep `DISCORD_WEBHOOK_URL` in `.env`. See [PLUGINS.md](PLUGINS.md).

Administrators can install plugins by uploading a zip under Command Staff > Plugins; nothing needs setting in `.env`. Set `TRACKER_PLUGINS_ALLOW_UPLOADS=false` to turn that off. The PHP user must be able to write to `storage/app/plugins` (or `TRACKER_PLUGINS_UPLOADS_PATH`). Uploaded plugins live outside the git checkout, so deploys leave them in place. The web server's upload limit (`upload_max_filesize`, `post_max_size`, nginx `client_max_body_size`) must be at least `TRACKER_PLUGINS_MAX_UPLOAD_KB`.

### 6. Optimize Application

```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Cache events
php artisan event:cache
```

### 7. Storage Link

```bash
# Create symbolic link for public storage
php artisan storage:link
```

## Web Server Configuration

### Nginx Configuration

Create `/etc/nginx/sites-available/troop-tracker`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com www.your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name your-domain.com www.your-domain.com;

    root /var/www/troop-tracker/tracker-app/public;
    index index.php index.html;

    # SSL Configuration (use certbot)
    ssl_certificate /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers on;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Logging
    access_log /var/log/nginx/troop-tracker-access.log;
    error_log /var/log/nginx/troop-tracker-error.log;

    # Increase upload size for event photos
    client_max_body_size 256M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/troop-tracker /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### Apache Configuration

Create `/etc/apache2/sites-available/troop-tracker.conf`:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    ServerAlias www.your-domain.com
    Redirect permanent / https://your-domain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName your-domain.com
    ServerAlias www.your-domain.com
    
    DocumentRoot /var/www/troop-tracker/tracker-app/public
    
    <Directory /var/www/troop-tracker/tracker-app/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/your-domain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/your-domain.com/privkey.pem
    
    # Logging
    ErrorLog ${APACHE_LOG_DIR}/troop-tracker-error.log
    CustomLog ${APACHE_LOG_DIR}/troop-tracker-access.log combined
</VirtualHost>
```

Enable site:
```bash
sudo a2ensite troop-tracker
sudo a2enmod rewrite ssl
sudo systemctl reload apache2
```

## Queue Workers

### Systemd Service Configuration

Create `/etc/systemd/system/troop-tracker-queue.service`:

```ini
[Unit]
Description=Troop Tracker Queue Worker
After=network.target mysql.service

[Service]
Type=simple
User=trooper
Group=www-data
Restart=always
RestartSec=5s
ExecStart=/usr/bin/php /var/www/troop-tracker/tracker-app/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --max-jobs=100

StandardOutput=append:/var/log/troop-tracker-queue.log
StandardError=append:/var/log/troop-tracker-queue-error.log

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl daemon-reload
sudo systemctl enable troop-tracker-queue
sudo systemctl start troop-tracker-queue
sudo systemctl status troop-tracker-queue
```

## Scheduled Tasks (Cron)

Add to crontab for `trooper` user:

```bash
sudo crontab -e -u trooper
```

Add:
```cron
# Laravel Scheduler
* * * * * cd /var/www/troop-tracker/tracker-app && php artisan schedule:run >> /dev/null 2>&1
```

**Key Scheduled Commands:**
- `tracker:send-daily-event-notifications` - Sends daily event digest emails
- `tracker:close-events` - Closes events that have ended
- `tracker:close-event-shifts` - Closes event shifts and sends completion emails

## SSL Certificate (Let's Encrypt)

```bash
# Install certbot
sudo apt install certbot python3-certbot-nginx -y

# For Nginx
sudo certbot --nginx -d your-domain.com -d www.your-domain.com

# For Apache
sudo apt install python3-certbot-apache -y
sudo certbot --apache -d your-domain.com -d www.your-domain.com

# Auto-renewal test
sudo certbot renew --dry-run
```

## Updates & Deployments

### Deployment Script

Production deploys run [`tracker-app/deploy.sh`](../tracker-app/deploy.sh), triggered by GitHub
Actions on every push to `main` (see [GitHub Actions Deployment](#github-actions-deployment)).
Read the script for the exact steps; this is the outline.

The script runs with `set -Eeuo pipefail`, so any failing step aborts the deploy, and it takes a
lock (`storage/framework/deploy.lock`) so two deploys never run at once. In order, it:

1. `cd`s into `/home/admin/trooper-tracker/tracker-app` and finds `php`, `composer`, `node`,
   `npm` and `git` on `PATH` (loading nvm first), stopping if one is missing
2. Syncs code with `git fetch --prune origin` + `git reset --hard origin/main` — **any
   uncommitted changes on the server are discarded**. `--prune` drops refs to branches deleted
   on GitHub, which would otherwise block fetching a new branch that uses one as a prefix.
   With `--rollback` it checks out the previous good release instead
3. Installs PHP dependencies, plus the packages enabled plugins need through
   `composer.plugins.json` (see [Plugin packages on deploy](#plugin-packages-on-deploy)). If no
   working set of packages installs, or an enabled plugin would stop working, it puts back the
   release that was running and stops, without ever taking the site down
4. Builds frontend assets with `npm ci` + `npm run build`
   (`NODE_OPTIONS=--max-old-space-size=2048` to avoid OOM during the build)
5. Enters maintenance mode: `php artisan down --refresh=15`
6. Clears the `cache`, `route`, `config`, and `view` caches
7. Runs `php artisan migrate --force`, then `php artisan plugins:reconcile` (installing packages
   again if reconciling changed what plugins need)
8. Writes `APP_VERSION="build-<short-hash>-<yymmdd>"` to `.env` (from the HEAD commit hash and
   commit date), adding the key if it's missing
9. Rebuilds the `config`, `route`, and `view` caches
10. Exits maintenance mode: `php artisan up`
11. Signals queue workers to restart: `php artisan queue:restart`
12. Records the release for the `/status` page (`php artisan tracker:stamp-deployment <hash>`)
13. Imports the postal codes for Near me if they aren't in yet
    (`php artisan tracker:import-postal-codes --missing`; a failed download only skips them)
14. Remembers the release, with its plugin packages, as the last good release

Dependencies and assets are built *before* entering maintenance mode, so the app is only offline
for the cache, migration, and versioning steps.

> `php artisan code:models` is **not** run on deploy — base models are generated in development
> and committed.

Make the script executable on the server:

```bash
chmod +x /home/admin/trooper-tracker/tracker-app/deploy.sh
```

### Manual Deployment Steps

To deploy by hand, run `bash deploy.sh` on the server. If the script itself can't run, these
are its core steps, from `tracker-app/` (they skip plugin packages and the rollback safety net):

```bash
# 1. Sync code (discards local server changes)
git fetch --prune origin
git reset --hard origin/main

# 2. Install dependencies and build assets
composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev
NODE_OPTIONS="--max-old-space-size=2048" npm ci
NODE_OPTIONS="--max-old-space-size=2048" npm run build

# 3. Enter maintenance mode
php artisan down --refresh=15

# 4. Clear caches
php artisan cache:clear
php artisan route:clear
php artisan config:clear
php artisan view:clear

# 5. Run migrations
php artisan migrate --force

# 6. Update APP_VERSION in .env to build-<short-hash>-<yymmdd>

# 7. Rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 8. Exit maintenance mode and restart queue workers
php artisan up
php artisan queue:restart
```

## GitHub Actions Deployment

Automated deployment from GitHub to the Laravel server on every push to `main`.

**Environment:**
- Repo: `obsidianslicers/trooper-tracker`
- Server OS: Debian/Ubuntu (Apache), SSH user `admin`
- Laravel app path: `/home/admin/trooper-tracker/tracker-app`
- Repo root on server: `/home/admin/trooper-tracker`
- PHP binary: `/usr/bin/php` (confirm with `command -v php`)
- Composer binary: `/usr/local/bin/composer` (confirm with `command -v composer`)
- Domain: `tracker.fl501st.com`

> `deploy.sh` finds `php`, `composer`, `node` and `npm` on `PATH` (after loading nvm), so make sure the SSH user's `PATH` has them.

> **Note:** Deploy keys are disabled by GitHub organization policy. The server uses HTTPS + GitHub PAT for `git pull`. GitHub Actions connects to the server via SSH only.

### 1. Server Setup

Verify the repo exists on the server. If not, clone it via HTTPS:

```bash
git clone https://github.com/obsidianslicers/trooper-tracker.git
```

Configure git credential storage so the PAT is remembered:

```bash
git config --global credential.helper store
git pull
# Enter your GitHub username and Fine-grained PAT when prompted
```

The PAT needs **repo read access** only. After the first authenticated pull, credentials are stored and future pulls run without interaction.

### 2. Deploy Script

The deploy script lives at `/home/admin/trooper-tracker/tracker-app/deploy.sh` (see
[Deployment Script](#deployment-script) for what it does). Make it executable:

```bash
chmod +x /home/admin/trooper-tracker/tracker-app/deploy.sh
```

### 3. SSH Key for GitHub Actions

Generate a dedicated deploy key on the server:

```bash
ssh-keygen -t ed25519 -C "github-actions-deploy"
# Save to e.g. ~/.ssh/github_actions_deploy (do not use a passphrase)
```

Add the public key to authorized_keys:

```bash
cat ~/.ssh/github_actions_deploy.pub >> ~/.ssh/authorized_keys
```

Set correct permissions:

```bash
chmod 700 ~/.ssh
chmod 600 ~/.ssh/authorized_keys
```

Test SSH access from your local machine before wiring up Actions:

```bash
ssh admin@SERVER_IP
```

### 4. GitHub Actions Secrets

Add these secrets in **GitHub → Repository → Settings → Secrets and variables → Actions**:

| Secret | Value |
|---|---|
| `LIGHTSAIL_HOST` | Server public/static IP |
| `LIGHTSAIL_USER` | `admin` |
| `LIGHTSAIL_SSH_KEY` | Full private key content including `-----BEGIN OPENSSH PRIVATE KEY-----` and `-----END OPENSSH PRIVATE KEY-----` |

### 5. GitHub Actions Workflow

The workflow lives at `.github/workflows/deploy.yml`. It SSHes into the server and runs
`deploy.sh` on every push to `main`:

```yaml
name: Deploy to Lightsail

on:
  push:
    branches:
      - main

jobs:
  deploy:
    runs-on: ubuntu-latest

    steps:
      - name: Run deploy script on Lightsail
        uses: appleboy/ssh-action@v1.0.3
        with:
          host: ${{ secrets.LIGHTSAIL_HOST }}
          username: ${{ secrets.LIGHTSAIL_USER }}
          key: ${{ secrets.LIGHTSAIL_SSH_KEY }}
          script: |
            /home/admin/trooper-tracker/tracker-app/deploy.sh
```

### 6. Apache Vhost

Ensure the Apache vhost exists at `/etc/apache2/sites-available/tracker-fl501st.conf`:

```apache
<VirtualHost *:80>
    ServerName tracker.fl501st.com
    DocumentRoot "/home/admin/trooper-tracker/tracker-app/public"

    <Directory "/home/admin/trooper-tracker/tracker-app/public">
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/tracker-fl501st-error.log
    CustomLog ${APACHE_LOG_DIR}/tracker-fl501st-access.log combined
</VirtualHost>
```

Enable the site and `mod_rewrite`, then restart Apache:

```bash
sudo a2enmod rewrite
sudo a2ensite tracker-fl501st
sudo systemctl restart apache2
```

The Apache user (`www-data`) needs to traverse `/home/admin` and write to `storage/` and
`bootstrap/cache/`.

### 7. SSL

Once HTTP works, issue a certificate with Certbot:

```bash
sudo apt-get install -y certbot python3-certbot-apache
sudo certbot --apache -d tracker.fl501st.com
```

Use only `tracker.fl501st.com` — do **not** include `www.tracker.fl501st.com`.

### 8. Verify Deployment

Push a commit to `main` and confirm:

- GitHub Actions workflow triggers
- SSH connection to server succeeds
- `deploy.sh` runs to completion
- Laravel app reflects the latest code
- `tracker.fl501st.com` loads correctly

### 9. Troubleshooting

| Symptom | Fix |
|---|---|
| `Permission denied (publickey)` | SSH key not in `authorized_keys`, or wrong key in secret |
| `php: command not found` | Install PHP, or set `PHP=/full/path/to/php` for `deploy.sh` |
| `composer: command not found` | Install Composer to `/usr/local/bin/composer`, or set `COMPOSER=` |
| HTTP 403 / storage write errors | `www-data` can't read `/home/admin` or write `storage/` |
| Git auth fails | PAT not stored; re-run `git pull` and authenticate interactively |
| HTTP 404 | Apache vhost path or `DocumentRoot` incorrect |
| SSL fails | Domain DNS not pointing to server IP |
| Composer dependency mismatch | Server PHP is 8.3; some packages may require 8.4+ — upgrade server PHP if needed |

## Database Backup

### Automated Backup Script

Create `/usr/local/bin/backup-troop-tracker.sh`:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/troop-tracker"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="trooper_tracker"
DB_USER="trooper_user"
DB_PASS="secure_password_here"

# Create backup directory
mkdir -p "$BACKUP_DIR"

# Backup database
mysqldump -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$BACKUP_DIR/db_backup_$DATE.sql.gz"

# Backup uploaded files
tar -czf "$BACKUP_DIR/storage_backup_$DATE.tar.gz" /var/www/troop-tracker/tracker-app/storage/app

# Keep only last 7 days
find "$BACKUP_DIR" -name "*.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

Add to crontab:
```cron
# Daily backup at 2 AM
0 2 * * * /usr/local/bin/backup-troop-tracker.sh >> /var/log/troop-tracker-backup.log 2>&1
```

## Monitoring & Logging

### Log Locations

- **Application logs:** `tracker-app/storage/logs/laravel.log`
- **Nginx logs:** `/var/log/nginx/troop-tracker-*.log`
- **Apache logs:** `/var/log/apache2/troop-tracker-*.log`
- **Queue logs:** `/var/log/troop-tracker-queue.log`
- **PHP-FPM logs:** `/var/log/php8.4-fpm.log`

### Log Rotation

Create `/etc/logrotate.d/troop-tracker`:

```
/var/www/troop-tracker/tracker-app/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    notifempty
    create 0640 trooper www-data
    sharedscripts
}
```

## Security Checklist

- [ ] Set `APP_DEBUG=false` in production
- [ ] Use strong, random `APP_KEY`
- [ ] Set appropriate file permissions (755/644)
- [ ] Configure SSL/TLS certificates
- [ ] Enable HTTPS redirect
- [ ] Set security headers (X-Frame-Options, etc.)
- [ ] Use strong database passwords
- [ ] Disable directory listing
- [ ] Configure firewall (UFW)
- [ ] Keep PHP and dependencies updated
- [ ] Enable fail2ban for brute force protection
- [ ] Regular security audits with `composer audit`

## Performance Optimization

### OPcache Configuration

Edit `/etc/php/8.4/fpm/php.ini`:

```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
```

### PHP-FPM Tuning

Edit `/etc/php/8.4/fpm/pool.d/www.conf`:

```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
pm.max_requests = 500
```

Restart PHP-FPM:
```bash
sudo systemctl restart php8.4-fpm
```

## Troubleshooting

### Common Issues

**Deploy fails at the fetch with `cannot lock ref 'refs/remotes/origin/<name>/...'`:**

The server still has a ref to a deleted branch (`origin/docs`) whose name is now a prefix of a new
one (`docs/readme-matches-codebase`), so git can't create the new ref. `deploy.sh` fetches with
`--prune`, which prevents this; an older copy of the script doesn't. Clear the stale refs once,
from `tracker-app/`, then deploy again:

```bash
git remote prune origin
```

It only removes `origin/*` refs to branches that no longer exist on GitHub; the working tree and
local branches are untouched.

**Queue not processing:**
```bash
# Check queue worker status
sudo systemctl status troop-tracker-queue

# View logs
sudo journalctl -u troop-tracker-queue -f

# Restart worker
sudo systemctl restart troop-tracker-queue
```

**Permissions errors:**
```bash
# Reset permissions
sudo chown -R trooper:www-data /var/www/troop-tracker
sudo chmod -R 775 tracker-app/storage
sudo chmod -R 775 tracker-app/bootstrap/cache
```

**Cache issues:**
```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan event:clear
```

**Database connection errors:**
```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();
```

**Base models out of sync:**
```bash
# Regenerate base models after schema changes
php artisan code:models
```

## Rollback Procedure

`bash deploy.sh --rollback` redeploys the release before the last good one, with the plugin packages it had (see [Plugin packages on deploy](#plugin-packages-on-deploy)). It does not roll back migrations. To do it by hand:

```bash
# 1. Enter maintenance mode
php artisan down

# 2. Revert code
git reset --hard HEAD~1
# or
git checkout <previous-commit-hash>

# 3. Rollback database
php artisan migrate:rollback

# 4. Reinstall dependencies
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 5. Clear and rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Restart queue workers
sudo systemctl restart troop-tracker-queue

# 7. Exit maintenance mode
php artisan up
```

## Health Checks

### Application Health Endpoint

Monitor application health:
```bash
curl https://your-domain.com/up
```

### Service Monitoring

```bash
# Check all services
sudo systemctl status nginx
sudo systemctl status php8.4-fpm
sudo systemctl status mysql
sudo systemctl status troop-tracker-queue

# Check disk space
df -h

# Check memory
free -h

# Check MySQL status
sudo mysqladmin -p status
```

## Additional Resources

- [Laravel Deployment Documentation](https://laravel.com/docs/13.x/deployment)
- [Laravel Forge](https://forge.laravel.com) - Automated deployment service
- [Laravel Envoyer](https://envoyer.io) - Zero-downtime deployment
- [Coding Conventions](CODING_CONVENTIONS.md) - Project coding standards
- [Authentication Flow](AUTHENTICATION.md) - Multi-provider auth setup
- [Event Workflow](EVENT_WORKFLOW.md) - Event lifecycle and notification flow
