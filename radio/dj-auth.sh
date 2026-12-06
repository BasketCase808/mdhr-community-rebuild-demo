#!/usr/bin/env bash
# ==============================================================================
# dj-auth.sh — Liquidsoap harbor auth bridge
#
# Called by radio.liq's dj_auth() for every incoming DJ source connection.
# Validates credentials against the Laravel app and prints "true"/"false".
#
# Usage: dj-auth.sh --user=<username> --password=<password>
# ==============================================================================
set -euo pipefail

USER=""
PASS=""
for arg in "$@"; do
    case "$arg" in
        --user=*) USER="${arg#--user=}" ;;
        --password=*) PASS="${arg#--password=}" ;;
    esac
done

APP_URL="${MDH_APP_URL:-http://app:80}"

# Never leak credentials into logs; sanitize for JSON.
json_escape() {
    printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g'
}

payload=$(printf '{"username":"%s","password":"%s"}' "$(json_escape "$USER")" "$(json_escape "$PASS")")

resp=$(curl -fsS -m 5 -X POST "${APP_URL}/api/dj-auth" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    --data "$payload" 2>/dev/null || true)

if [ "$resp" = '{"valid":true}' ] || [ "$resp" = '{"valid": true}' ]; then
    echo "true"
else
    echo "false"
fi
