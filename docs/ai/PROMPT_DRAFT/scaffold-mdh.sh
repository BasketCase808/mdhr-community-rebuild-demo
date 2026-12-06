#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Move Da House (movedahouse.com) - Laravel 13 Local Scaffold Script
# Prepares a clean baseline repo before invoking Devin (free-tier token saver).
# ==============================================================================

PROJECT_DIR="${1:-movedahouse}"
APP_URL_PREVIEW="${2:-http://movedahouse-preview.local}"

echo "==> Checking prerequisites..."
for cmd in php composer git; do
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "Error: '$cmd' is required but not installed or not in PATH." >&2
    exit 1
  fi
done

if [ -e "$PROJECT_DIR" ]; then
  echo "Error: Target path '$PROJECT_DIR' already exists. Choose a new directory or remove it first." >&2
  exit 1
fi

echo "==> Creating Laravel 13 project in '$PROJECT_DIR'..."
composer create-project laravel/laravel:^13.0 "$PROJECT_DIR" --no-interaction

cd "$PROJECT_DIR"

echo "==> Installing frontend & real-time dependencies (if Node/npm is available)..."
if command -v npm >/dev/null 2>&1; then
  npm install --no-audit --no-fund
  npm install -D tailwindcss @tailwindcss/vite --no-audit --no-fund || true
else
  echo "Note: 'npm' not found; skipping frontend package install for now."
fi

echo "==> Installing Laravel Reverb (first-party WebSockets)..."
composer require laravel/reverb --no-interaction || echo "Note: Could not install laravel/reverb automatically; install once Composer/network config is ready."

echo "==> Creating docs/ and AGENTS.md for Devin..."
mkdir -p docs

cat <<'EOF' > AGENTS.md
# Repository Guidelines for Coding Agents (Devin)

## Project Overview
- **Target:** Rebuild of `movedahouse.com` (Move Da House online radio streaming service).
- **Framework:** Laravel 13 (PHP 8.4+ conventions), Tailwind CSS, and Laravel Reverb for real-time features.
- **Deployment Note:** Initially previewed on a staging/preview server, then handed off to separate/dedicated hosting. Avoid hardcoding preview domains, local paths, or single-server assumptions in application code.

## Working Rules (Quota & Diff Hygiene)
- Keep changes tightly scoped to the requested task/ticket.
- Do not modify unrelated files, lockfiles, or infrastructure configs unless explicitly asked.
- Prefer standard Laravel conventions (migrations, Form Requests, policies/gates, Blade/Livewire or controllers) over custom abstractions.
- Run targeted tests/checks after making changes and summarize exact files touched.

## Key Reference Docs
- `docs/project-brief.md`: Feature & architecture specification.
- `docs/preview-and-handoff.md`: Preview environment and future hosting migration notes.
- `docs/stream-and-legacy-notes.md`: Fill in legacy URLs, `internet-radio.com` / self-hosted stream details, and `kick.com` channel info.
EOF

cat <<EOF > docs/preview-and-handoff.md
# Preview & Hosting Handoff Notes

- **Temporary Preview URL:** ${APP_URL_PREVIEW}
- **Target Production:** Friend's own / dedicated hosting environment.
- **Environment Portability:**
  - Keep all stream URLs, Kick.com channel slugs, storage disks (local / S3 / R2), and Reverb/WebSocket settings configurable via `.env` and/or database settings.
  - Ensure migrations and seeders run cleanly from scratch on an empty database.
  - Avoid hardcoding server-specific paths or hostnames in templates or code.
EOF

cat <<'EOF' > docs/stream-and-legacy-notes.md
# Stream & Legacy Route Notes (Fill Before Feature Prompts)

## Legacy URLs to Preserve (301 Redirects)
- Add old URLs here as you audit them (e.g., `/old-page.php -> /new-route`).

## Audio Streaming
- Current external provider: `internet-radio.com` (add stream/status details here).
- Optional self-hosted path: Icecast2 / Liquidsoap configuration (keep separate from Laravel app code).

## Video Streaming
- Current provider: `kick.com` (add channel slug and embed/offline fallback notes here).
EOF

if [ -f .env.example ] && [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --ansi >/dev/null 2>&1 || true
fi

if [ ! -f .env.example ] && [ -f .env ]; then
  cp .env .env.example
fi

echo "==> Configuring portable preview defaults in .env (if present)..."
if [ -f .env ]; then
  if grep -q '^APP_URL=' .env; then
    sed -i "s|^APP_URL=.*|APP_URL=${APP_URL_PREVIEW}|" .env
  fi
fi

echo "==> Running baseline artisan check..."
php artisan --version
php artisan test || true

echo "==> Initializing Git repository and creating baseline commit..."
git init -b main >/dev/null 2>&1 || git init
git add .
git commit -m "chore: scaffold Laravel 13 baseline and agent docs for Move Da House"

echo ""
echo "Done! Next steps:"
echo "  1. Edit docs/stream-and-legacy-notes.md with your friend's stream/Kick details and legacy URLs."
echo "  2. Point your preview web/proxy setup to '$PROJECT_DIR/public'."
echo "  3. Give Devin one small, well-scoped task at a time."
EOF
