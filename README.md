# Move Da House Radio (`movedahouse.com`) — Rebuild Demo

A modern rebuild of the **Move Da House** online radio streaming service built on **Laravel 13**, **Tailwind CSS v4**, and **Laravel Reverb**.

Designed for uninterrupted playback across page transitions, real-time listener chat, hybrid external/self-hosted audio streaming (`internet-radio.com` or Icecast2/Liquidsoap), embedded live video (`kick.com`), and full station administration.

---

## Key Features

- **Zero-Login Homepage Streaming:** Instant access to the live radio audio stream and embedded `kick.com` video player on the landing page.
- **Persistent Bottom Media Player:** Spans the bottom of the viewport across all routes without interrupting audio playback, featuring an audio-reactive Web Audio API parametric equalizer and full-screen visualizer mode.
- **Show Context & Schedules:** Live "Previous / On Air / Up Next" previews plus an interactive weekly DJ schedule with automatic timezone conversion.
- **DJ Profiles & Recorded Shows:** Dedicated resident/guest DJ pages and an archive of recorded mixes with in-player preview and direct downloads.
- **Synced Real-Time Chatroom:** Toggleable slide-out chat sidebar with notifications synced via Laravel Reverb to a full-featured `/chat` page.
- **Administrator Control Panel (`/admin`):** Role-based station management covering stream sources, Kick integration, weekly schedules, DJ accounts, recorded show uploads, and chat moderation/scheduling.

---

## Quick Start (Docker — Recommended for Windows, macOS & Linux)

Running via Docker ensures consistent PHP 8.4, Nginx, PostgreSQL 17, Redis 7, and Laravel Reverb versions across all operating systems.

### Prerequisites
- [Git](https://git-scm.com/)
- **Windows / macOS:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with WSL 2 enabled on Windows)
- **Linux:** Docker Engine + Docker Compose plugin (`docker compose`)

### 1. Clone the Repository

```bash
git clone https://github.com/BasketCase808/mdhr-community-rebuild-demo.git
cd mdhr-community-rebuild-demo
```

### 2. Configure Environment Variables

**macOS / Linux (Bash/Zsh):**
```bash
cp .env.example .env
```

**Windows (PowerShell):**
```powershell
Copy-Item .env.example .env
```

Open `.env` and set your local URL and database password:
```env
APP_URL=http://localhost:8088
APP_PORT=8088
DB_PASSWORD=changeme_strong_password
```

### 3. Build and Start the Stack

```bash
docker compose up -d --build
```

If `APP_KEY` was blank in `.env`, generate one and restart the stack:
```bash
docker compose exec app php artisan key:generate --show
# Paste the generated key into APP_KEY= in your .env file, then restart:
docker compose up -d
```

### 4. Access the Application

- **Public Site:** [http://localhost:8088](http://localhost:8088)
- **Admin Dashboard:** [http://localhost:8088/admin](http://localhost:8088/admin)

Verify all background services (Nginx, PHP-FPM, Queue Worker, Scheduler, and Reverb):
```bash
docker compose exec app supervisorctl status
```

---

## Alternative: Native Local Setup (Without Docker)

If you prefer running directly on your host machine:

### Prerequisites
- **PHP 8.4+** (with `pdo_pgsql` or `pdo_sqlite`, `mbstring`, `gd`, `zip`, `intl`, `pcntl`, `redis`)
- **Composer 2**
- **Node.js 22+ & npm**
- **PostgreSQL 16+** (or SQLite for lightweight local testing) and **Redis**

### Setup Steps

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Prepare environment & database:**
   - **macOS / Linux:** `cp .env.example .env`
   - **Windows (PowerShell):** `Copy-Item .env.example .env`
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   ```

3. **Run development servers (in separate terminals):**
   ```bash
   php artisan serve
   npm run dev
   php artisan reverb:start
   php artisan queue:work
   ```

---

## Repository Structure

```text
├── app/                # Laravel 13 models, controllers, jobs & middleware
├── docker/             # Nginx, Supervisord, and container entrypoint configs
├── docs/               # Rebuild specification, preview/handoff notes & stream notes
├── resources/          # Blade/Livewire views, Tailwind CSS v4 & Web Audio JS
├── routes/             # Web, API, legacy redirect & broadcast routes
├── AGENTS.md           # Guidelines and conventions for coding agents
├── Dockerfile          # Multi-stage production/preview container build
└── docker-compose.yml  # App, PostgreSQL 17, and Redis 7 service stack
```

---

## Useful Docker Commands

```bash
# View live application logs
docker compose logs -f app

# Run database migrations
docker compose exec app php artisan migrate

# Stop all containers
docker compose down
```