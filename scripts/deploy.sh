#!/usr/bin/env bash
# Updates the live site to the latest code (cPanel Terminal, or any server with SSH).
#
#   cd ~/rihla && bash scripts/deploy.sh
#
# PHP: set PHP=/path/to/php if `php -v` in the Terminal is not 8.2/8.3, e.g.
#   PHP=/opt/alt/php83/usr/bin/php bash scripts/deploy.sh
#
# Content edited in the admin is never touched. The Android app picks up new lessons by itself.
set -euo pipefail

PHP="${PHP:-php}"
cd "$(dirname "$0")/.."

echo "→ PHP: $($PHP -r 'echo PHP_VERSION;')"
if ! $PHP -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);'; then
  echo "PHP 8.2 or newer is needed. Run with PHP=/path/to/php8.3 (see docs/deploy/README.md)." >&2
  exit 1
fi

if ! $PHP -m | grep -qx intl; then
  echo "This PHP has no intl extension. Use one that does, e.g. PHP=/opt/alt/php83/usr/bin/php (see docs/deploy/README.md)." >&2
  exit 1
fi

# Composer always runs with the same PHP: a system "composer" starts itself with the default
# PHP (often an older one without intl), so use a local composer.phar instead.
if [ ! -f composer.phar ]; then
  echo "→ Getting composer.phar"
  curl -sS https://getcomposer.org/installer | $PHP -- --quiet
fi
COMPOSER="$PHP composer.phar"

echo "→ Maintenance mode on"
$PHP artisan down --retry=15 || true
trap '$PHP artisan up >/dev/null 2>&1 || true' EXIT

echo "→ Latest code"
git pull --ff-only

echo "→ Dependencies"
$COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "→ Database changes"
$PHP artisan migrate --force

echo "→ Caches"
$PHP artisan optimize:clear >/dev/null
$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan storage:link >/dev/null 2>&1 || true

echo "→ Maintenance mode off"
$PHP artisan up
trap - EXIT
echo "✓ Deployed $(git log -1 --format='%h %s')"
