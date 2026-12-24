# Deployment

Tick lists: set up the server, first deploy, every update, check afterwards, connect the hub. The one-time switch to the new app
(`refactor/refactor` into `main`) has its own runbook: [RELEASE_RUNBOOK.md](RELEASE_RUNBOOK.md). `/var/www/nothing-to-do`,
`nothing-to-do.example.ch` and `php8.4` stand for your path, address and PHP version.

The app runs as `www-data`, so the commands start with `sudo -su www-data`. Do not run them as root: the app cannot read or overwrite what
root created (Passport keys, logs, caches).

## 1. Set up the server (once)

- [ ] PHP 8.4 or newer with php-fpm and `xml`, `mbstring`, `curl`, `fileinfo`, `openssl`, `sodium`, `pdo_mysql` (or `pdo_sqlite`)
- [ ] Composer 2 and Node 20.19+ or 22.12+ (only for building)
- [ ] `http://` redirects to `https://` (Cloudflare: SSL/TLS → Edge Certificates → "Always Use HTTPS")
- [ ] The server is reachable only through the proxy (firewall or tunnel). The app believes the proxy headers of whoever connects to it
  (`trustProxies(at: '*')` in `bootstrap/app.php`)
- [ ] nginx points at `public/`:

```nginx
server {
    listen 80;                          # if TLS ends in nginx itself: listen 443 ssl and the certificate
    server_name nothing-to-do.example.ch;
    root /var/www/nothing-to-do/public;
    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTPS on;         # needed behind Cloudflare or any other proxy, see below
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
```

**Why `fastcgi_param HTTPS on;`:** Cloudflare takes the https request and, depending on its settings, talks plain http to the server. The app reads
the proxy's headers, but only after it has started; what it builds before that (the sign-in address it gives the hub) would be `http://`.

No `set_real_ip_from` lines here: the app reads the visitor's address from the proxy's headers itself, and together with `at: '*'` anybody could
then claim a false address.

## 2. First deploy

```bash
sudo mkdir /var/www/nothing-to-do && sudo chown www-data: /var/www/nothing-to-do
cd /var/www/nothing-to-do
sudo -su www-data git clone https://github.com/Nburi/nothing-to-do.git .
sudo -su www-data composer install --no-dev --optimize-autoloader
sudo -su www-data npm ci
sudo -su www-data npm run build
sudo -su www-data cp .env.example .env
sudo -su www-data php artisan key:generate
sudo -su www-data php artisan passport:keys        # once; back up storage/oauth-*.key and never regenerate them
```

- [ ] `.env` filled in, at least:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://nothing-to-do.example.ch   # with https, no slash at the end
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
APP_SWITCHED=true                          # people land on the new board; on the live app only in the night of the switch (runbook, step 15)
DB_CONNECTION=mariadb                      # plus DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD; or sqlite
MAIL_MAILER=smtp                           # plus MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS
```

- [ ] Push notifications: `sudo -su www-data php artisan app:push-doctor --generate` prints three `VAPID_*` lines for the `.env`. Generate them once
  and keep them: with a new pair every device has to subscribe again
- [ ] SQLite only: `sudo -su www-data touch database/database.sqlite` (`www-data` must be able to write to the folder `database/`)
- [ ] Database and caches:

```bash
sudo -su www-data php artisan migrate --force
sudo -su www-data php artisan optimize
```

- [ ] Cron (`sudo crontab -u www-data -e`). Without it there are no reminders, no push notifications and no streaks:

```cron
* * * * * cd /var/www/nothing-to-do && php artisan schedule:run >> /dev/null 2>&1
```

- [ ] Registered your own account, then made it an admin: `sudo -su www-data php artisan admin:grant you@example.ch`
- [ ] Database, `.env` and `storage/oauth-*.key` are backed up every day, to another machine

## 3. Every update

- [ ] Database backed up: `mysqldump --single-transaction <database> > ~/nothing-to-do-$(date +%F).sql` (SQLite: `sqlite3 database/database.sqlite ".backup 'backup.sqlite'"`,
  never copy only the one file while the app runs)
- [ ] Looked into the PR's deploy block: new `.env` values, special steps
- [ ] Update installed:

```bash
cd /var/www/nothing-to-do
sudo -su www-data php artisan down --retry=30
sudo -su www-data git pull
sudo -su www-data composer install --no-dev --optimize-autoloader
sudo -su www-data npm ci
sudo -su www-data npm run build
sudo -su www-data php artisan optimize             # before migrate, so the migrations see the new configuration too
sudo -su www-data php artisan migrate --force
sudo -su www-data php artisan queue:restart        # only with a hub
sudo -su www-data php artisan up
sudo systemctl reload php8.4-fpm
```

- [ ] With a hub: "Neu laden" on the app's page in the hub, so it knows new widgets and addresses

`optimize` is always part of it, also after every change to `.env`: once the configuration has been cached, the old one stays in use otherwise.
If a step fails, the site stays in maintenance mode, and the scheduler pauses with it. Fix the error and go on from there, or open it again with
`php artisan up`.

## 4. Check after every deploy

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://nothing-to-do.example.ch/up                    # 200
curl -s -o /dev/null -w '%{redirect_url}\n' http://nothing-to-do.example.ch/login               # https://nothing-to-do.example.ch/login
curl -sI https://nothing-to-do.example.ch/login | grep -i '^set-cookie' | grep -vic 'secure'    # 0
sudo -su www-data php artisan app:push-doctor                                                   # every line OK
tail -n 20 /var/www/nothing-to-do/storage/logs/laravel.log                                      # no new errors
```

- [ ] All values are right
- [ ] Signed in once, created a task and ticked it off

## 5. Connect it to the nothing-to-do hub (optional)

- [ ] The app gives the hub only https addresses, the hub calls no others. This command has to print `0`:

```bash
curl -s https://nothing-to-do.example.ch/.well-known/nothing-to-do.json | grep -c 'http://'
```

- [ ] In the hub as an admin: Admin → "Öffentliche App bereitstellen", the app's address, level "Vollständig"
- [ ] Copied the block "Für die .env deiner App" into `.env` (the hub shows it only once). `HUB_API_TOKEN` stays empty, `HUB_LINK_BY_EMAIL` is not
  set. Then `sudo -su www-data php artisan optimize`
- [ ] "Neu laden" on the app's page in the hub (only now does the app name the address for "Überall abmelden")
- [ ] The queue worker runs, otherwise nothing reaches the hub. `/etc/systemd/system/nothing-to-do-queue.service`:

```ini
[Unit]
Description=nothing-to-do queue worker
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/nothing-to-do
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=1 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now nothing-to-do-queue
```

- [ ] Tried it: "Mit nothing-to-do hub anmelden", a widget in the hub, signing out at the hub (that signs out here too)

## 6. When something does not work

| You see | Cause | Fix |
|---|---|---|
| In the hub every card of nothing-to-do is "nicht erreichbar" | the app gives the hub `http://` addresses | `APP_URL` with https (and `HUB_REDIRECT_URI`, if set), `fastcgi_param HTTPS on;` in nginx, `php artisan optimize`, "Neu laden" in the hub |
| Nothing arrives in the hub | no queue worker | `systemctl status nothing-to-do-queue` |
| "Mitteilungen erlauben" does nothing | push keys missing or wrong | `sudo -su www-data php artisan app:push-doctor` names the problem and the fix |
| A change to `.env` has no effect | the old configuration is cached | `php artisan optimize`, with a hub also `php artisan queue:restart` |
| Error 500 after a command run as root | files belong to root | `sudo chown -R www-data: storage bootstrap/cache` |

**Back to the version before:** `git log --oneline -5`, then `git checkout <previous commit>` and go on as in the update from `composer install`,
without `migrate`. Migrations that only add something do not disturb the old version. If a migration changed data, restore the backup. For the switch
to the new app, section 7 of the [runbook](RELEASE_RUNBOOK.md) applies instead.
