#!/usr/bin/env bash
# Rihla — finishes the server setup on cPanel (keys, backups, cron, content, caches, checks).
# Safe to run again: it never overwrites a real setting, never re-imports content that exists.
#
#   cd ~/rihla.yebirhandana.com && NOTIFY_EMAIL=you@gmail.com bash scripts/server-setup.sh
#
# NOTIFY_EMAIL: where backup alerts go.  PHP: a PHP 8.2+ with intl (default /opt/alt/php83/usr/bin/php).

NOTIFY_EMAIL="${NOTIFY_EMAIL:-}"
PHP="${PHP:-/opt/alt/php83/usr/bin/php}"
APP="$(cd "$(dirname "$0")/.." && pwd)"
SITE="${SITE:-https://rihla.yebirhandana.com}"

cd "$APP" || exit 1
ok()   { echo "  ✓ $*"; }
warn() { echo "  ! $*"; }
art()  { "$PHP" artisan "$@"; }
# Set KEY=VALUE in .env only if missing or empty.
set_if_empty() {
  if grep -qE "^$1=.+" .env; then ok "$1 already set"
  elif grep -qE "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; ok "$1 set"
  else echo "$1=$2" >> .env; ok "$1 added"; fi
}
# Set KEY=VALUE in .env, replacing what is there.
set_value() {
  if grep -qE "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}

echo "Rihla server setup in $APP"
[ -f .env ] || { warn ".env missing — copy docs/deploy/env.production.example to .env first"; exit 1; }

echo "1. PHP"
"$PHP" -v | head -1
"$PHP" -m | grep -qx intl && ok "intl present" || { warn "intl missing in $PHP — run with PHP=/path/to/php8.3"; exit 1; }

echo "2. Settings cache off while .env is edited"
art optimize:clear >/dev/null && ok "cleared"

echo "3. App key"
if grep -qE '^APP_KEY=base64:.+' .env; then ok "APP_KEY already set"
else art key:generate --force >/dev/null && ok "APP_KEY generated"; fi

echo "4. Web push keys (once, ever)"
if grep -qE '^VAPID_PUBLIC_KEY=.+' .env; then ok "VAPID keys already set"
else
  OUT="$(art rihla:vapid)"
  set_if_empty VAPID_PUBLIC_KEY "$(echo "$OUT" | grep -o 'VAPID_PUBLIC_KEY=.*' | cut -d= -f2-)"
  set_if_empty VAPID_PRIVATE_KEY "$(echo "$OUT" | grep -o 'VAPID_PRIVATE_KEY=.*' | cut -d= -f2-)"
fi

echo "5. Backups"
if [ -n "$NOTIFY_EMAIL" ]; then set_value BACKUP_NOTIFY_EMAIL "$NOTIFY_EMAIL"; ok "alerts to $NOTIFY_EMAIL"
elif grep -qE '^BACKUP_NOTIFY_EMAIL=.+' .env && ! grep -qE '^BACKUP_NOTIFY_EMAIL=CHANGE' .env; then ok "alerts already set"
else warn "no NOTIFY_EMAIL given — run again with NOTIFY_EMAIL=you@… to get backup alerts"; fi
if grep -qE '^BACKUP_ARCHIVE_PASSWORD=(CHANGE)?$' .env || ! grep -qE '^BACKUP_ARCHIVE_PASSWORD=' .env; then
  set_value BACKUP_ARCHIVE_PASSWORD "$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 32)"; ok "backup password generated"
else ok "backup password already set"; fi
DUMP="$(command -v mysqldump || true)"
if [ -n "$DUMP" ]; then set_value DB_DUMP_PATH "$(dirname "$DUMP")"; ok "mysqldump at $DUMP"
else warn "mysqldump not found — ask the host (database backups need it)"; fi

echo "6. ffmpeg (audio/video compression)"
FF="$(command -v ffmpeg || true)"
if [ -n "$FF" ]; then set_value FFMPEG_PATH "$FF"; ok "ffmpeg at $FF"
else set_value FFMPEG_PATH ""; ok "no ffmpeg — uploads are kept as uploaded (fine)"; fi

echo "7. Folders and permissions"
chmod -R 775 storage bootstrap/cache && ok "storage writable"
art storage:link >/dev/null 2>&1
[ -L public/storage ] && ok "public/storage linked" || warn "storage link missing"
mkdir -p public/downloads && ok "public/downloads ready (for the APK)"

echo "8. Database"
art migrate --force

echo "9. Lessons and guides (only if not imported yet)"
FILLED="$(art tinker --execute="echo App\Models\Lesson::whereNotNull('content')->where('content','!=','[]')->count();" 2>/dev/null | tail -1 | tr -dc '0-9')"
if [ "${FILLED:-0}" -ge 50 ]; then ok "${FILLED} lessons already have content — not importing"
else
  for f in database/data/book/*.json database/data/guides/daily-guides.json; do art noor:import-content "$f" --keep; done
fi

echo "10. Cron job (every minute: reminders, nightly backups)"
CRON="* * * * * cd $APP && $PHP artisan schedule:run >> /dev/null 2>&1"
( crontab -l 2>/dev/null | grep -v 'artisan schedule:run' | grep -v '^MAILTO=' ; echo 'MAILTO=""' ; echo "$CRON" ) | crontab - \
  && ok "cron installed: $(crontab -l | grep 'schedule:run')" \
  || warn "could not install cron — add it in cPanel → Cron Jobs: $CRON"

echo "11. Cache everything"
art optimize >/dev/null && ok "optimized"
art filament:optimize >/dev/null && ok "admin optimized"

echo "12. Checks"
art about --only=environment 2>/dev/null | grep -iE "environment|debug|url"
art schedule:list
ADMINS="$(art tinker --execute="echo App\Models\User::where('role','admin')->count();" 2>/dev/null | tail -1 | tr -dc '0-9')"
[ "${ADMINS:-0}" -gt 0 ] && ok "${ADMINS} admin account(s)" || warn "no admin yet — docs/deploy/README.md step 8"
for u in / /app /app/sw.js "/api/v1/content/manifest?locale=am" /account/delete /privacy /.env; do
  printf "  %-42s %s\n" "$u" "$(curl -s -o /dev/null -w '%{http_code}' "$SITE$u")"
done
echo "  (all 200, except /.env which must be 403 or 404)"

echo "13. First backup (takes a minute)"
art backup:run && art backup:list

echo
echo "Done. Save these in your password manager (they are in $APP/.env):"
grep -E '^(APP_KEY|VAPID_PUBLIC_KEY|VAPID_PRIVATE_KEY|BACKUP_ARCHIVE_PASSWORD)=' .env
