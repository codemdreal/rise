#!/bin/sh
# Sync the application code from the image into the persistent docroot volume
# on every start, so a redeploy actually ships new code. Runtime state is
# preserved: uploads (files/), cache/logs (writable/), installed plugins,
# the database config and encryption key written by the installer, and the
# installed/pre_installation state in index.php.
set -e

SRC="${RISE_SRC:-/usr/src/rise}"
DST="${RISE_DST:-/var/www/html}"

mkdir -p "$DST"

# Remember installer-written state before syncing.
INSTALLED=0
if [ -f "$DST/index.php" ] && grep -q 'app_state = "installed"' "$DST/index.php"; then
    INSTALLED=1
fi
ENC_KEY=""
if [ -f "$DST/app/Config/App.php" ]; then
    ENC_KEY=$(sed -n 's/.*\$encryption_key = "\([^"]*\)".*/\1/p' "$DST/app/Config/App.php" | head -1)
fi

rsync -a --delete \
    --exclude '/writable/' \
    --exclude '/files/' \
    --exclude '/plugins/*/' \
    --exclude '/app/Config/Database.php' \
    --exclude '/app/Config/activated_plugins.json' \
    "$SRC"/ "$DST"/

# Sync plugins shipped in the image (overwrite same-name, keep plugins
# installed through the UI that are not in the image).
if [ -d "$SRC/plugins" ]; then
    mkdir -p "$DST/plugins"
    rsync -a "$SRC/plugins"/ "$DST/plugins"/
fi

# First boot on an empty volume: seed the preserved paths from the image.
[ -d "$DST/writable" ] || cp -a "$SRC/writable" "$DST/writable"
[ -d "$DST/files" ] || cp -a "$SRC/files" "$DST/files"
[ -f "$DST/app/Config/Database.php" ] || cp -a "$SRC/app/Config/Database.php" "$DST/app/Config/Database.php"
[ -f "$DST/app/Config/activated_plugins.json" ] || cp -a "$SRC/app/Config/activated_plugins.json" "$DST/app/Config/activated_plugins.json" 2>/dev/null || true

if [ "$INSTALLED" = "1" ]; then
    # Keep the installed state and drop the installer again.
    sed -i 's/\$app_state = "pre_installation"/$app_state = "installed"/' "$DST/index.php"
    rm -rf "$DST/install"
fi
if [ -n "$ENC_KEY" ] && [ "$ENC_KEY" != "enter_encryption_key" ]; then
    sed -i "s/\$encryption_key = \"enter_encryption_key\"/\$encryption_key = \"$ENC_KEY\"/" "$DST/app/Config/App.php"
fi

chown -R www-data:www-data "$DST" 2>/dev/null || true
chmod -R 775 "$DST/writable" "$DST/files" 2>/dev/null || true

exec "$@"
