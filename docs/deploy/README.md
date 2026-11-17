# Putting Rihla on rihla.yebirhandana.com (cPanel)

Rihla runs at **`https://rihla.yebirhandana.com`**, a subdomain of your domain
`yebirhandana.com`, on your cPanel hosting. Do the steps in order, once. Later updates are one
command (step 12).

Throughout, `CPUSER` is your cPanel username (top right in cPanel, or `whoami` in the
Terminal). The project goes in **`/home/CPUSER/rihla`**, outside `public_html`, so the code
and `.env` are never reachable from the web. Only its `public` folder is served.

What you need from the hosting (ask your host if something is missing):

| Need | Where in cPanel |
|---|---|
| PHP **8.2 or 8.3** + extensions `intl, mbstring, xml, curl, zip, gd, pdo_mysql, bcmath, fileinfo, openssl` | *MultiPHP Manager* / *Select PHP Version* |
| **Terminal** (or SSH access) | *Advanced → Terminal* |
| MySQL / MariaDB database | *MySQL Databases* |
| Free SSL (AutoSSL / Let's Encrypt) | *SSL/TLS Status* |
| **Cron Jobs** | *Advanced → Cron Jobs* |
| `ffmpeg` (optional; usually missing on shared hosting) | ask the host. Without it, uploaded audio/video are kept as uploaded. |

No Node.js, no queue worker, no Redis — not needed.

Files in this folder: `env.production.example` (the server's settings, every line explained),
`../../scripts/deploy.sh` (the update command), `nginx-rihla.conf` (only if you ever move to a VPS).

---

## 1. The subdomain

*Domains → Create a New Domain* (older cPanel: *Subdomains*):

| Field | Enter |
|---|---|
| Domain | `rihla.yebirhandana.com` |
| Share document root with yebirhandana.com | **untick** |
| Document root | **`rihla/public`** (i.e. `/home/CPUSER/rihla/public`) |

cPanel creates the DNS record by itself if `yebirhandana.com` uses this hosting's nameservers.
If the domain's DNS is managed elsewhere (registrar, Cloudflare), add there:
`A` record, name `rihla`, value = this hosting's IP (shown in cPanel's right sidebar as
*Shared IP Address*). With Cloudflare, use **DNS only** (grey cloud) until step 9 is done.

> If your cPanel only allows document roots inside `public_html`: set the document root to
> `public_html/rihla`, finish step 4, then in the Terminal run
> `rm -rf ~/public_html/rihla && ln -s ~/rihla/public ~/public_html/rihla`.
> (Only if that folder is empty. It's the one cPanel just created.)

## 2. PHP version and settings

*MultiPHP Manager* → tick `rihla.yebirhandana.com` → PHP **8.3** (or 8.2) → *Apply*.

*Select PHP Version* (CloudLinux) → *Extensions* → make sure these are ticked:
`bcmath, curl, fileinfo, gd, intl, mbstring, mysqlnd / pdo_mysql, openssl, xml, zip`.

*MultiPHP INI Editor* → *Basic Mode* → choose `rihla.yebirhandana.com`:

| Setting | Value |
|---|---|
| `upload_max_filesize` | `64M` |
| `post_max_size` | `64M` |
| `max_execution_time` | `600` |
| `memory_limit` | `256M` |

## 3. Database

*MySQL Databases*:
1. *Create New Database*: `rihla` → cPanel names it **`CPUSER_rihla`**.
2. *Add New User*: `rihla` with a strong password (use the generator, save it) → **`CPUSER_rihla`**.
3. *Add User to Database*: that user + that database → **ALL PRIVILEGES**.

Write down the full names and the password for step 5.

## 4. The code

Open *Terminal*. First check which PHP the Terminal uses:

```bash
php -v
```

The Terminal's `php` is often **not** the version the website uses (choosing PHP in cPanel
changes the website only). Find a PHP 8.2+ that has the `intl` extension:

```bash
for p in /opt/cpanel/ea-php8*/root/usr/bin/php /opt/alt/php8*/usr/bin/php; do [ -x "$p" ] && echo "$p → $($p -r 'echo PHP_VERSION;') intl: $($p -m | grep -qx intl && echo YES || echo no)"; done
```

Pick a line with version 8.2/8.3 and `intl: YES` (on CloudLinux servers usually
`/opt/alt/php83/usr/bin/php`) and make `php` mean it, now and in future Terminal sessions:

```bash
alias php=/opt/alt/php83/usr/bin/php
echo "alias php=/opt/alt/php83/usr/bin/php" >> ~/.bashrc
```

Use **the same version** for the website (step 2) and the full path in the cron job (step 10).
If no line says `intl: YES`, ask your host to install the PHP `intl` extension (e.g.
`ea-php83-php-intl` in EasyApache 4).

Get the code. The repository (`github.com/Hafizz2/NoorPath`) is private. Make a GitHub token:
GitHub → *Settings → Developer settings → Personal access tokens → Fine-grained* →
repository access: only `NoorPath`, permission *Contents: Read-only*. Then:

```bash
cd ~
git clone https://github.com/Hafizz2/NoorPath.git rihla
# Username: Hafizz2   Password: paste the token
cd ~/rihla
git config credential.helper store     # remembers the token for later updates
```

> No Terminal on your plan? Use *Git™ Version Control* in cPanel (clone URL as above,
> repository path `/home/CPUSER/rihla`), or upload a zip of the project with *File Manager*
> and extract it into `/home/CPUSER/rihla`. Without a Terminal you also need to run
> `composer install --no-dev` on your computer and upload the `vendor` folder. Ask the host
> to enable Terminal/SSH if you can: updates are much easier.

Install the PHP libraries. Use a local `composer.phar` run with **your** PHP: the server's
own `composer` command starts itself with the default (older) PHP and fails with
"requires ext-intl".

```bash
curl -sS https://getcomposer.org/installer | php
php composer.phar install --no-dev --optimize-autoloader
```

## 5. Settings (`.env`)

```bash
cd ~/rihla
cp docs/deploy/env.production.example .env
php artisan key:generate
```

Open `.env` in *File Manager* (`/home/CPUSER/rihla/.env`, enable *Show Hidden Files* in
Settings) → *Edit*, and fill every line marked `CHANGE`:

- **Database**: `DB_DATABASE=CPUSER_rihla`, `DB_USERNAME=CPUSER_rihla`, `DB_PASSWORD=` from step 3.
- **Email** (password resets, email confirmation): the cPanel email account
  `rihla@yebirhandana.com` (*Email Accounts → Connect Devices* shows its settings):
  ```
  MAIL_HOST=mail.yebirhandana.com
  MAIL_PORT=465
  MAIL_SCHEME=smtps
  MAIL_USERNAME=rihla@yebirhandana.com
  MAIL_PASSWORD="the account password"
  MAIL_FROM_ADDRESS=rihla@yebirhandana.com
  ```
  Test it: `php artisan optimize`, then
  `php artisan tinker --execute="Mail::raw('Rihla mail test', fn (\$m) => \$m->to('YOUR-OWN-EMAIL')->subject('Rihla test'));"`
- **Web push keys**, once, ever:
  ```bash
  php artisan rihla:vapid
  ```
  Copy the two lines it prints (`VAPID_PUBLIC_KEY=…`, `VAPID_PRIVATE_KEY=…`) into `.env`, and
  into your password manager. New keys would sign everyone out of notifications.
- **ffmpeg**: run `which ffmpeg` in the Terminal. If it prints nothing, set `FFMPEG_PATH=`
  (empty).
- **Backups**: `BACKUP_NOTIFY_EMAIL` (your email) and `BACKUP_ARCHIVE_PASSWORD` (a long password,
  saved in your password manager: the backup contains `.env`).

## 6. Database tables, uploads folder

```bash
cd ~/rihla
php artisan migrate --force
php artisan storage:link
```

## 7. Lessons and guides (once, at launch)

```bash
for f in database/data/book/*.json database/data/guides/daily-guides.json; do
  php artisan noor:import-content "$f" --keep
done
```

You should see 13 lines "Imported 1 journeys…" and one "…5 guides".

> Run this **only once**. After launch, edit lessons in the admin. Importing a file again
> replaces that journey with the file's version, and admin edits to it would be lost.

## 8. Your admin account

Change the email and password in this command first:

```bash
php artisan tinker --execute="\$u = App\Models\User::create(['name' => 'Admin', 'email' => 'you@yebirhandana.com', 'password' => bcrypt('CHANGE-THIS-PASSWORD')]); \$u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save(); echo 'ok';"
```

Then clear the Terminal history so the password isn't kept: `history -c`.

## 9. HTTPS

*SSL/TLS Status* → tick `rihla.yebirhandana.com` (and `www.rihla…` if listed) → *Run AutoSSL*.
It takes a few minutes; it renews by itself.

Then make the site HTTPS-only: *Domains* → `rihla.yebirhandana.com` → **Force HTTPS Redirect: on**.

## 10. The cron job (reminders and backups)

*Cron Jobs* → *Add New Cron Job*:

| Field | Value |
|---|---|
| Common settings | **Once Per Minute** (`* * * * *`) |
| Command | `cd /home/CPUSER/rihla && php artisan schedule:run >> /dev/null 2>&1` |

Use the full PHP path from step 4 if `php` isn't 8.2/8.3, e.g.
`cd /home/CPUSER/rihla && /opt/alt/php83/usr/bin/php artisan schedule:run >> /dev/null 2>&1`.

Also set *Cron Email* (top of the page) to empty, or you'll get an email every minute.

## 11. Speed it up, then check

```bash
cd ~/rihla
php artisan optimize
php artisan filament:optimize
```

Run `php artisan optimize` again **after every change to `.env`** (settings are cached).

Open each address:

| Address | Expect |
|---|---|
| `https://rihla.yebirhandana.com/` | the landing page in Amharic, app screenshots in the phones |
| `https://rihla.yebirhandana.com/app` | the web app |
| `https://rihla.yebirhandana.com/journey` | jumps to `/app/journey` |
| `https://rihla.yebirhandana.com/api/v1/content/manifest?locale=am` | text starting `{"format":1,"version":…` (the first time takes a few seconds) |
| `https://rihla.yebirhandana.com/account/delete` | the account deletion page |
| `https://rihla.yebirhandana.com/admin` | admin login (step 8) |
| `https://rihla.yebirhandana.com/.env` | **403 or 404** (must never show your settings) |

Then on a phone: sign up with a real email (the confirmation email arrives), finish a lesson and
its quiz, tick a daily task. Turn on airplane mode and reload: the app still opens.

In the Terminal:

```bash
php artisan about | grep -iE "environment|debug|cached"   # production, OFF, CACHED
php artisan schedule:list                                 # reminders hourly, backups nightly
php artisan backup:run                                    # a first backup works
```

## 12. Before announcing it: in the admin

- *Settings → Pages* → **New page**, slug **`privacy`**, title "Privacy Policy" / "የግላዊነት ፖሊሲ",
  text from `docs/play-store/privacy-policy.md` (fill in the `<…>` parts), published. Check the
  `about` and `terms` pages too.
- *Settings → Help & support* → the Telegram username and phone number learners should contact.
- *Settings → Cities* → the list learners choose from. Towns people type under "Other" appear
  here, hidden, for you to review and publish.
- Open a few lessons and the daily guides on a phone.

## 13. Updating later

On your computer: commit and `git push`. Then in the cPanel Terminal:

```bash
cd ~/rihla && bash scripts/deploy.sh
```

(If `php` isn't 8.2/8.3 with intl: `PHP=/opt/alt/php83/usr/bin/php bash scripts/deploy.sh`.)

It shows a short "back soon" page for a few seconds, pulls the code, installs libraries, applies
database changes and rebuilds the caches. Lessons and settings edited in the admin are untouched.
The Android app picks up new lessons by itself.

## 14. Backups off the server

The nightly backup (database, uploads and `.env`, kept 30 days) is saved in
`/home/CPUSER/rihla/storage/app/backups`, on the same hosting account. If the account is
lost, so are the backups. At least once a week, download the newest zip from *File Manager*
to your computer or Google Drive. cPanel's own *Backup* feature (if your plan has it) is a
second safety net. For automatic off-site copies, see "Off-site backups" in
`env.production.example`.

## 15. When the Android app is ready

1. Upload the APK with *File Manager* to `/home/CPUSER/rihla/public/downloads/rihla-1.0.0.apk`
   (create the `downloads` folder).
2. In `.env`:
   ```
   ANDROID_APK_URL=https://rihla.yebirhandana.com/downloads/rihla-1.0.0.apk
   ANDROID_SHA256_FINGERPRINTS=AA:BB:…   # from `eas credentials` (+ Play's app-signing key, comma-separated)
   ```
   Later, once live on Google Play:
   `ANDROID_PLAY_URL=https://play.google.com/store/apps/details?id=com.yebirhandana.rihla`
3. `php artisan optimize`. The landing page's "Download for Android" now works.

## Troubleshooting

| Problem | Fix |
|---|---|
| "500 Internal Server Error" | *File Manager* → `rihla/storage/logs/laravel-*.log` (newest, last lines). Usually `.env` (database name/password) — fix, then `php artisan optimize`. |
| Blank page / "Index of /" | The document root isn't `rihla/public` (step 1). |
| "No application encryption key" | `php artisan key:generate` then `php artisan optimize`. |
| Changed `.env`, nothing changes | `php artisan optimize` (settings are cached). |
| Pictures don't show | `php artisan storage:link`; `APP_URL` must be `https://rihla.yebirhandana.com`. |
| Uploading audio fails | *MultiPHP INI Editor* limits (step 2). |
| No reminders | The cron job (step 10): check the PHP path; `php artisan schedule:list`. |
| Emails don't arrive | The `MAIL_*` lines; check the spam folder; try port 587 with `MAIL_SCHEME=null`. |
| `php artisan …` says "requires PHP >= 8.2" | Use the full PHP 8.3 path (step 4). |
| Composer: "requires ext-intl -> it is missing from your system", even after enabling intl in cPanel | The Terminal (and the system `composer`) use another PHP than the website. Step 4: `alias php=/opt/alt/php83/usr/bin/php`, then `php composer.phar install --no-dev --optimize-autoloader`. Don't use `--ignore-platform-req`: the admin needs intl. |
| Composer "memory exhausted" | `php -d memory_limit=-1 composer.phar install --no-dev --optimize-autoloader` |
| Site very slow on first visit after an update | Normal: lesson packages rebuild once after content changes. |
