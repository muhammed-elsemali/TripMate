#!/usr/bin/env bash
#
# Share TripMate with a friend through a temporary https link (Cloudflare quick tunnel, no account).
#
#   scripts/share.sh          start (prints the https link)
#   Ctrl + C                  stop the link AND the share server
#
# It uses a separate settings file, .env.share (created the first time from .env), so your
# normal .env is never changed. Share mode = debug OFF + a separate database (tripmate_share).
#
set -euo pipefail
cd "$(dirname "$0")/.."

PHP="$(command -v php || echo /opt/homebrew/bin/php)"
MYSQL="$(command -v mysql || echo /opt/homebrew/bin/mysql)"
CLOUDFLARED="$(command -v cloudflared || echo /opt/homebrew/bin/cloudflared)"
PORT=8000

# ---------- 0. Checks ----------
if [ ! -x "$CLOUDFLARED" ]; then
    echo "cloudflared is missing. Install it with:  brew install cloudflared"; exit 1
fi
if lsof -nP -iTCP:$PORT -sTCP:LISTEN >/dev/null 2>&1; then
    echo "Port $PORT is busy: another server is already running."
    echo "- If it is your normal 'php artisan serve': stop it with Ctrl + C in its window."
    echo "- If sharing is already running (another scripts/share.sh): its link still works; stop it with Ctrl + C there."
    exit 1
fi

# ---------- 1. Share settings (.env.share) ----------
if [ ! -f .env.share ]; then
    echo "Creating .env.share from .env ..."
    grep -v -E '^(APP_ENV|APP_DEBUG|LOG_LEVEL|DB_DATABASE|SESSION_SECURE_COOKIE)=' .env > .env.share
    cat >> .env.share <<'ENV'

# ---- Share mode (scripts/share.sh) ----
APP_ENV=share
APP_DEBUG=false
LOG_LEVEL=warning
DB_DATABASE=tripmate_share
SESSION_SECURE_COOKIE=true
ENV
fi

if [ "$("$PHP" artisan config:show app.debug --env=share 2>/dev/null | grep -c true)" != "0" ]; then
    echo "STOP: APP_DEBUG is not false in .env.share. Fix it before sharing."; exit 1
fi

# ---------- 2. Separate database with the real places, no real users ----------
"$MYSQL" -u root -e "CREATE DATABASE IF NOT EXISTS tripmate_share CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
"$PHP" artisan migrate --seed --force --env=share

# ---------- 3. Start the app (share mode) and the tunnel ----------
"$PHP" artisan serve --env=share --port=$PORT > storage/logs/share-server.log 2>&1 &
SERVER_PID=$!
trap 'echo; echo "Stopping..."; kill $SERVER_PID 2>/dev/null; pkill -P $SERVER_PID 2>/dev/null; exit 0' INT TERM EXIT
sleep 2

echo
echo "Debug mode: OFF.  Database: tripmate_share.  Stop everything with Ctrl + C."
echo "Look for the line with  https://....trycloudflare.com  below and send it to your friend:"
echo
"$CLOUDFLARED" tunnel --no-autoupdate --url "http://localhost:$PORT"
