# Move Da House Radio (`movedahouse.com`) — Rebuild Demo

A modern rebuild of the **Move Da House** online radio streaming service built on **Laravel 13**, **Tailwind CSS v4**, and **Laravel Reverb**.

Designed for uninterrupted playback across page transitions, real-time listener chat, hybrid external/self-hosted audio streaming (`internet-radio.com` or Icecast2/Liquidsoap), embedded live video (`kick.com`), and full station administration.

---

## Key Features

- **Zero-Login Homepage Streaming:** Instant access to the live radio audio stream and embedded `kick.com` video player on the landing page.
- **Persistent Bottom Media Player:** Spans the bottom of the viewport across all routes without interrupting audio playback. Three-zone media-bar layout with recording scrubber, schedule context, and an opt-in Web Audio visualizer (spectrum / waveform / pulse / bars) persisted per user.
- **Underground Broadcast Theme:** Site-wide charcoal/crimson design system driven by CSS custom properties — every token-based colour (buttons, badges, nav, ticker, player) follows the active palette.
- **On-Air Ticker:** Scrolling marquee under the site nav showing the live show, DJ, "Up Next", station clock and station tagline — fully toggleable and customisable from admin.
- **Show Context & Schedules:** Live "Previous / On Air / Up Next" previews plus an interactive weekly DJ schedule with automatic timezone conversion.
- **DJ Profiles & Recorded Shows:** Dedicated resident/guest DJ pages and an archive of recorded mixes with in-player preview and direct downloads.
- **Synced Real-Time Chatroom:** Toggleable slide-out chat sidebar with notifications synced via Laravel Reverb to a full-featured `/chat` page.
- **Schedule Push Reminders:** Logged-in users can ring a bell on any `/schedules` card and choose how many minutes before the show they want a browser push notification (5/10/15/30/60).
- **DJ Accounts & Dashboard (`/dj`):** A dedicated `djuser` role. Admins grant DJ access from **Admin → Users**; DJ logins are routed straight to the DJ Dashboard, which includes public-profile editing (bio, genres, socials, avatar), self-service **schedule booking** (weekly or one-off slots), mix uploads, stream credentials, live track-ID requests, and per-show push reminders.
- **User Management (`/admin/users`):** Admin CRUD for all user accounts with role selection (`admin`, `user`, `djuser`, `moderator`), search, password resets and deletion safeguards.
- **DJ Roster Admin (`/admin/djs`):** Public DJ profile management plus linking to `djuser` accounts and one-click profile creation for unclaimed DJ accounts.
- **Site Design Configuration (`/admin/design`):** Admin control over logos & favicon (with image uploads), navbar colours, on-air ticker items, the entire footer (listen links, custom listener-map HTML, social badges, donation button), and site-wide colour palette presets.
- **Administrator Control Panel (`/admin`):** Role-based station management covering stream sources, Kick integration, weekly schedules, DJ accounts, user accounts, recorded show uploads, chat moderation/scheduling, and site design — all under a persistent admin sub-navbar.

---

## Site Design & Theming

The entire UI theme is controlled at runtime from **Admin → Design** (`/admin/design`). Settings are stored in the `settings` table and compiled into a `:root{…}` CSS custom-property block injected by `App\Services\DesignService` into both layouts — no asset rebuild is needed after changes.

- **Palette presets** (Crimson, Neon Cyan, Emerald, Ultraviolet, Amber) re-map the whole `ink`/`neon`/`pulse` Tailwind token ramp; an optional custom accent colour overrides the neon ramp.
- **Logos** — navbar logo, favicon and footer logo accept uploaded images (`/storage/design/…`) or path/URL values.
- **Navbar / ticker / footer** — colours, visibility toggles, per-item toggles, editable listen-link and social-badge lists (add/remove/reorder), a 20-row custom HTML textarea for the listener map (pre-filled with the working map markup), and donation button URL/label/gradient.
- The legacy-style **homepage** keeps its own branded hero (status bar, banner, maroon breadcrumb bar, sidebar + player card + Kick TV embed) — the configurable ticker and footer still wrap it.

---

## Push Notifications for Schedules

Logged-in users can set reminders on any schedule card at `/schedules`:

- Clicking the **bell** requests browser notification permission, registers `public/sw.js`, and stores a Web Push subscription (`push_subscriptions` table) via `POST /push/subscribe`.
- Each reminder stores a lead time (`schedule_reminders.minutes_before`: 5/10/15/30/60) editable inline on the card.
- `php artisan radio:send-schedule-reminders` runs **every minute** (see `routes/console.php`), computes each schedule's next occurrence in the station timezone, and sends an encrypted VAPID web push inside the reminder window — deduplicated per occurrence via `notified_for`.
- Clicking the notification opens `/schedules`.

**Required env vars** (already in `.env.example`):

```env
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
VAPID_SUBJECT=mailto:admin@movedahouse.com
```

Generate a key pair with `Minishlink\WebPush\VAPID::createVapidKeys()` if needed. Push requires the scheduler to be running (`php artisan schedule:work` or the Docker supervisor) and a secure context (HTTPS or localhost).

---

## User Roles & DJ Portal

| Role | Access |
|---|---|
| `admin` / `moderator` | Full `/admin` panel + DJ portal |
| `djuser` | `/dj` DJ Dashboard (own profile, bookings, reminders, mixes, credentials) |
| `user` | Standard member — schedules, chat, favourites, etc. |

- Roles are assigned in **Admin → Users** (`/admin/users`) or by linking a `djuser` account to a public profile in **Admin → DJs**.
- After login, `djuser` accounts land on `/dj`; everyone uses the same `/login` route.
- The DJ Dashboard lets DJs edit their public profile, book/edit/delete their own schedule slots (weekly recurring or one-off dates), upload mixes, view stream credentials and track-ID requests, and set push reminders for their own upcoming shows.
- **Demo logins** (after `php artisan db:seed`): `admin@movedahouse.com`, `user@movedahouse.com`, `dj@movedahouse.com` (DJ Andy Foster) and `djtest@movedahouse.com` (test DJ account) — password `password`.

---

## Hero Radio Widget

The homepage banner overlays a native recreation of the legacy **Luna Radio "big" player** (`resources/views/partials/hero-player.blade.php` + `mdhHeroPlayer` in `resources/js/app.js`): blurred cover backdrop, square station artwork, scrolling now-playing title, live indicator, volume slider, play/pause and a real Web Audio visualizer sharing the persistent player's analyser. It is fully driven by `/api/now-playing` and the shared `mdh:*` player events — no third-party player service required.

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
   php artisan schedule:work   # metadata polling + schedule push reminders
   ```

---

## Todo / Roadmap

- [ ] **Live song track naming in the media player** — identify the currently playing track using a combination of [trackid.dev](https://trackid.dev) audio fingerprinting and a fallback to manual track entry by the DJ bringing the track to the platform.
  - [ ] Logged-in users get a responsive **favourite** toggle on the live song tracker.
- [ ] **Favourite Tracks page** — logged-in users can view all tracks they've favourited (data collected via the favourite toggles above).
- [ ] **Top 10 tracks on the front page** — display the site's most-played/favourited tracks on the homepage, powered by the favourite-track data.
- [ ] **Music service integrations** — Discogs, SoundCloud, etc. (open to suggestions).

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