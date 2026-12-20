#!/usr/bin/env bash
set -euo pipefail

# Adapt Apache port for Railway/Render ($PORT)
PORT="${PORT:-80}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

# Prepare external master secret outside web root
MASTER_PATH="${GRAAMSETU_MASTER_SECRET_PATH:-/etc/graamsetu/master_secret.txt}"
mkdir -p "$(dirname "$MASTER_PATH")"
if [ -n "${MASTER_SECRET:-}" ]; then
    printf "%s" "$MASTER_SECRET" > "$MASTER_PATH"
elif [ ! -s "$MASTER_PATH" ]; then
    php -r "echo base64_encode(random_bytes(32));" > "$MASTER_PATH"
fi
chown www-data:www-data "$MASTER_PATH"
chmod 640 "$MASTER_PATH"

# Build /var/www/html/.env from platform environment variables if absent
ENV_FILE="/var/www/html/.env"
if [ ! -f "$ENV_FILE" ]; then
    APP_SECRET_VAL="${APP_SECRET_KEY:-}"
    if [ -z "$APP_SECRET_VAL" ]; then
        APP_SECRET_VAL="$(php -r "echo bin2hex(random_bytes(32));")"
    fi

    DB_HOST_VAL="${DB_HOST:-${MYSQLHOST:-}}"
    DB_PORT_VAL="${DB_PORT:-${MYSQLPORT:-3306}}"
    DB_NAME_VAL="${DB_NAME:-${MYSQLDATABASE:-graamsetu_db}}"
    DB_USER_VAL="${DB_USER:-${MYSQLUSER:-}}"
    DB_PASS_VAL="${DB_PASS:-${MYSQLPASSWORD:-}}"

    if [ -z "$DB_HOST_VAL" ] || [ -z "$DB_USER_VAL" ] || [ -z "$DB_PASS_VAL" ]; then
        echo "[GraamSetu] ERROR: Missing DB_HOST, DB_USER, or DB_PASS environment variables." >&2
        exit 1
    fi

    cat > "$ENV_FILE" <<EOF
APP_NAME=${APP_NAME:-GraamSetu}
APP_ENV=${APP_ENV:-production}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-auto}
APP_SECRET_KEY=${APP_SECRET_VAL}
GRAAMSETU_MASTER_SECRET_PATH=${MASTER_PATH}

DB_HOST=${DB_HOST_VAL}
DB_PORT=${DB_PORT_VAL}
DB_NAME=${DB_NAME_VAL}
DB_USER=${DB_USER_VAL}
DB_PASS=${DB_PASS_VAL}

SESSION_LIFETIME=${SESSION_LIFETIME:-7200}
SESSION_IDLE_TIMEOUT=${SESSION_IDLE_TIMEOUT:-1800}
SESSION_COOKIE_SECURE=${SESSION_COOKIE_SECURE:-true}
SESSION_COOKIE_SAMESITE=${SESSION_COOKIE_SAMESITE:-Lax}

MAIL_ENABLED=${MAIL_ENABLED:-false}
MAIL_HOST=${MAIL_HOST:-}
MAIL_PORT=${MAIL_PORT:-587}
MAIL_USER=${MAIL_USER:-}
MAIL_PASS=${MAIL_PASS:-}
MAIL_FROM=${MAIL_FROM:-noreply@graamsetu.local}
MAIL_FROM_NAME=${MAIL_FROM_NAME:-GraamSetu}

UPLOAD_MAX_SIZE=${UPLOAD_MAX_SIZE:-2097152}
UPLOAD_ALLOWED_TYPES=${UPLOAD_ALLOWED_TYPES:-image/jpeg,image/png,image/webp}

LOG_LEVEL=${LOG_LEVEL:-error}
LOG_PATH=../storage/logs/app.log
EOF
    chown www-data:www-data "$ENV_FILE"
    chmod 640 "$ENV_FILE"
fi

exec apache2-foreground
