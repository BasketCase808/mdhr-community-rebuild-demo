# MDH Radio — Rebuild Specification (`movedahouse.com`)

## Overview & Objectives

Rebuild **Move Da House** (`movedahouse.com`) targeting **Laravel 13**, preserving legacy URL structures while modernizing the UI with a dark-mode underground club aesthetic inspired by the original brand. The platform must support uninterrupted audio playback across page transitions, real-time Web Audio API visualizations (parametric equalizer + full-screen visualizer mode), Kick.com video embedding, and a hybrid streaming architecture supporting both external relays and self-hosted radio infrastructure.

### Core Deliverables
- **Zero-Login Homepage:** Immediate access to live radio audio streaming and Kick.com video streaming.
- **Persistent Media Player:** Bottom-anchored global player with audio-reactive Web Audio API visualizations and full-screen mode.
- **Station Features:** Interactive DJ/Show Schedules, DJ Profiles, Recorded Shows (preview + download), and a real-time Chatroom (global slide-out sidebar + dedicated page).
- **Admin Control Panel (`/admin`):** Role-based station provisioning, hybrid stream routing, AutoDJ management, schedule building, archive uploads, and chat moderation.
- **Self-Hosted Infrastructure:** Complete `docker-compose.yml` and Liquidsoap configuration for self-hosted streaming.

---

## 1. Tech Stack & Architecture

To ensure uninterrupted audio playback and continuous 60fps visualizer rendering across page navigation, implement a **persistent shell architecture**:

- **Backend Framework:** Laravel 13 (PHP 8.4+), utilizing strict typing, queues, and native scheduler/health monitoring.
- **Frontend & SPA Routing:** Livewire 4 (`wire:navigate` and `@persist`) or Inertia.js v2 (Vue 3 / React 19). The `<audio>` element, Web Audio API `AudioContext`, and global chat drawer **must** reside outside the swappable page viewport so navigation never drops the stream or resets the visualizer.
- **Styling:** Tailwind CSS v4 (dark-mode underground house aesthetic: deep charcoal/black surfaces, high-contrast typography, electric accent highlights).
- **Real-Time Layer:** Laravel Reverb (WebSockets) for chat synchronization, live "Now Playing" metadata pushes, Track ID requests, and listener counts.
- **Streaming Infrastructure (Hybrid Model):**
  - **External Interconnect:** Support for `internet-radio.com`, Shoutcast v2, and external Icecast2 mountpoints.
  - **Self-Hosted Option:** Dockerized **Icecast2 + Liquidsoap** managed via Laravel queues/API hooks, enabling DJs to connect Mixxx, Serato, Traktor, or Rekordbox directly to `movedahouse.com` credentials.

---

## 2. URL Preservation & SEO Continuity

- **Route Mapping:** Map legacy paths (`/schedules`, `/djs`, `/djs/{slug}`, `/podcasts`, `/recorded-shows`, `/chat`) directly to the new application routes.
- **301 Fallback Middleware:** Implement a `LegacyRedirectMiddleware` backed by the `legacy_redirects` database table to catch legacy `.php` or `.html` endpoints and issue `301 Moved Permanently` redirects.

---

## 3. Public Frontend Specifications

### A. Homepage (`/`) — Zero-Login Access
1. **Hero Section & Stream Trigger:**
   - Displays current show artwork, active DJ badge, live track metadata, and a primary **Tune In Live** button synced with the persistent bottom media player.
2. **Kick.com Video Container (Directly Beneath Hero):**
   - Responsive `16:9` container embedding `https://player.kick.com/{channel}` with CORS-safe iframe attributes.
   - Includes an admin-controlled fallback slate/banner when no live video stream is active, plus a **Pop-out / Cinema Mode** toggle.

### B. Persistent Bottom Media Player & Visualizer
Spans `100vw` (`fixed bottom-0 z-50`) across all routes inside a `@persist` wrapper:
- **Web Audio API Parametric Equalizer:**
  - Routes the `<audio>` stream (via a CORS-enabled Laravel proxy endpoint when using external streams so `AnalyserNode` does not suffer from CORS tainting) to a 60fps HTML5 `<canvas>`.
  - **Selectable Visual Presets:** Parametric frequency spectrum analyzer, oscilloscope waveform, club beat-reactive pulse rings, and minimal dark bar.
- **Full-Screen Visualizer Mode:**
  - An **Expand / Full-Screen** toggle transitions the player background into a `100vw` $\times$ `100vh` club visual display featuring the full-screen audio-reactive equalizer, oversized live track/DJ typography, show artwork, and minimal floating transport controls.
- **Schedule Context Preview:**
  - Dynamically calculates and displays **Previous Show**, **On Air Now** (with live progress bar), and **Up Next** (with countdown timer) from the `schedules` table.
- **Playback Source Switching:**
  - Seamlessly switches between the **Live Radio Stream** and on-demand **Recorded Shows** (enabling a scrubbable timeline for archived mixes).

### C. Synced Chatroom & Toggleable Global Sidebar
- **Global Slide-Out Chat Drawer:** Accessible from every route via a floating/header toggle button featuring an unread message badge and optional subtle audio/visual ping notifications.
- **Dedicated Chat Page (`/chat`):** Full-viewport chat experience synced via Laravel Reverb to the exact same channel as the sidebar, adding extended features: emoji/GIF picker, **Request Track ID** button (pings the live DJ's dashboard), active listener list, and pinned announcements.
- **Access Control:** Immediate guest chatting via rate-limited, session-bound nicknames, or authenticated user login to reserve handles.

### D. Core Content Pages
- **DJ / Show Schedules (`/schedules`):** Interactive weekly timetable with automatic visitor timezone conversion, live-now indicator, and DJ/genre filters.
- **DJ Profiles (`/djs` & `/djs/{slug}`):** Profile cards and detail views displaying bio, genres, social links, upcoming schedule slots, and embedded playable recorded mixes.
- **Recorded Shows (`/recorded-shows`):** Searchable/filterable archive with instant playback in the persistent bottom player, waveform preview, and direct MP3/AAC download links.

---

## 4. Administrator Control Panel (`/admin`)

Scaffold role-based access control (`admin`, `moderator`, `dj`) with the following provisioning modules:

| Admin Module | Provisioning & Management Capabilities |
| :--- | :--- |
| **Stream & Broadcast Hub** | • **Source Switcher:** Toggle between `internet-radio.com`, custom Shoutcast/Icecast URLs, or **Self-Hosted Mode**.<br>• **Self-Hosted Provisioning:** Manage Liquidsoap/Icecast mountpoints, generate DJ streaming credentials (`Host`, `Port`, `Mount`, `Password`), and configure AutoDJ fallback playlists.<br>• **Video Integration:** Set active Kick.com channel slug, auto-detect live status via Kick API, or toggle container visibility. |
| **Schedule & AutoDJ Manager** | • Drag-and-drop weekly timetable builder for recurring shows and one-off special events.<br>• Assign fallback AutoDJ blocks so "Previous" and "Up Next" previews in the player are never empty. |
| **DJ Roster & Portal** | • CRUD management for DJ profiles, avatars, social links, and permissions.<br>• Scoped Resident DJ dashboard to view assigned slots, receive live Track ID requests from chat, and upload recorded mixes. |
| **Recorded Shows & Storage** | • Chunked file uploader (supporting 500MB+ audio files) targeting S3, Cloudflare R2, or local disk, with automatic ID3 tag extraction and play/download analytics. |
| **Chat Moderation & Automation** | • Real-time moderation feed: delete messages, mute/ban by IP or session hash, and post pinned notices.<br>• **Availability Controls:** Manual killswitch + automated **Schedule Rules** (e.g., auto-open chat during live DJ sets, auto-close during overnight AutoDJ). |
| **Player & Visual Defaults** | • Configure default equalizer presets, custom station watermarks for full-screen visualizer mode, and `legacy_redirects` rules. |

---

## 5. Database Schema

```text
settings
  - id, key (unique), value (text/json), group (string)
  - Keys: stream_mode, external_stream_url, icecast_config, kick_slug, chat_enabled, default_visualizer

legacy_redirects
  - id, old_path (unique), new_path, status_code (default 301)

users
  - id, name, email, password, role (enum: admin, moderator, dj), avatar

dj_profiles
  - id, user_id (fk), stage_name, slug (unique), bio, genres (json), socials_json (json), is_featured (bool)

schedules
  - id, dj_profile_id (fk, nullable), show_title, day_of_week (0-6), start_time, end_time, specific_date (nullable), is_autodj (bool)

recorded_shows
  - id, dj_profile_id (fk), title, slug (unique), description, file_path, duration, artwork_path, plays (int), downloads (int)

autodj_tracks
  - id, title, artist, file_path, duration, playlist_tag

chat_messages
  - id, user_id (fk, nullable), guest_nickname (nullable), session_hash, ip_hash, body, type (enum: chat, track_request, system), is_pinned (bool)

chat_schedules
  - id, day_of_week (0-6), open_time, close_time, is_active (bool)

chat_bans
  - id, ip_hash, session_hash, reason, expires_at (nullable)
```

---

## 6. Phased Execution Plan

Execute the build in the following sequential stages:

1. **Stage 1 — Foundation, Routing & Admin Auth:**
   - Scaffold a **Laravel 13** application with **Livewire 4** (`wire:navigate` & `@persist`), **Tailwind CSS v4**, and **Laravel Reverb**.
   - Implement role-based authentication (`admin`, `moderator`, `dj`) at `/admin` with a dark underground club aesthetic.
   - Generate all database migrations, seeders, and the `LegacyRedirectMiddleware`.
2. **Stage 2 — Hybrid Streaming Engine & Self-Hosted Provisioning:**
   - Build the Admin **Stream & Broadcast Hub** to switch between external (`internet-radio.com` / Icecast) and self-hosted (Icecast2 + Liquidsoap) modes.
   - Implement DJ mountpoint credential generation and AutoDJ fallback playlist management.
   - Create a CORS-safe audio proxy controller/route and a scheduled job to poll stream metadata and broadcast updates via Reverb.
3. **Stage 3 — Persistent Bottom Player & Full-Screen Parametric Equalizer:**
   - Build the `@persist` bottom media player spanning `100vw` with live/on-demand playback switching and dynamic `Previous / On Air / Up Next` schedule previews.
   - Integrate the Web Audio API `<canvas>` parametric equalizer with selectable visual presets and a full-screen visualizer mode (`100vw` $\times$ `100vh`) with live metadata overlays.
4. **Stage 4 — Homepage, Kick.com Embed, Schedules, DJs & Recorded Shows:**
   - Build the public homepage (`/`) with the hero stream controller and the `16:9` Kick.com iframe embed directly beneath it.
   - Implement public views and Admin CRUD panels for **Weekly Schedules** (with client-side timezone conversion), **DJ Profiles**, and **Recorded Shows** (with chunked uploads, waveform preview, and direct downloads).
5. **Stage 5 — Synced Chatroom, Slide-Out Sidebar & Moderation:**
   - Build real-time chat powered by **Laravel Reverb** with a global toggleable slide-out sidebar (including unread notification badges) synced to the dedicated `/chat` page (featuring Track ID requests and pinned messages).
   - Implement the Admin **Chat Moderation** panel with message deletion, IP/session banning, manual killswitch, and scheduled operating hours.
6. **Stage 6 — Self-Hosted Streaming Infrastructure:**
   - Draft the production-ready `docker-compose.yml` (integrating Icecast2, Liquidsoap, and shared volume mounts with Laravel) and the `radio.liq` Liquidsoap script supporting live DJ source takeover over AutoDJ fallback.