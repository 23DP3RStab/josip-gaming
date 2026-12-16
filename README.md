# Josip Gaming

Josip Gaming is a **Laravel 13 + Inertia/Vue 3** web platform where gamers link game profiles, join conflict-free matchmaking queues, chat in tabbed lobbies/groups/DMs, manage friends and blocks, control live presence status, manage active device sessions, and moderate reports through an admin control center.

> **Full Technical & Database Reference:** For complete system architecture, business rules, database schema (every table, column, constraint, index, and entity relationship), Mermaid diagrams, routes/API contracts, security policies, and frontend internals, see **[DOCUMENTATION.md](DOCUMENTATION.md)**.

## Features

- **Authentication & Multi-Device Sessions**: Registration with password complexity rules, rate-limited login, password reset, browser-session cookies (`SESSION_EXPIRE_ON_CLOSE=true`) when **"Stay Logged In"** is unchecked vs. 30-day persistent recaller cookies when checked, poll-safe cookie handling (`PreventPollCookieResurrection`), single-device logout, database-backed active session listing, individual session sign-out, and password-confirmed **Log Out Other Devices** (invalidates both database sessions and remember-me cookies).
- **Game Identities**: Link accounts per game with validated game-matched rank tiers and in-game names.
- **Pre-Made Party & Conflict-Free Matchmaking**: Transactional unit-aware queue filtered by game, rank, mood (`casual`/`competitive`), language (`en`/`lv`/`ru`/`de`), microphone preference, and lobby size (`2`/`3`/`5`), supporting pre-made parties (`2–4` players via an inline `+ Invite Player` sidebar search drawer browsing online friends/players and inviting friends or non-friends, or 1-click **Queue Together** from active DM/group chats with system notices, DND-aware invite toasts, Ready-Up, average rank calculation, strictest-tier reputation pool, and party+party/party+solo matching like `2+3` or `2+2+1`), an optional **Strict Exact Rank Only** toggle for solos and same-rank parties, reputation pools (isolated **Low-Trust `<25`**, **Standard `25–100`**, and optional **Trusted-Only `75+`**), and full cross-unit block protection.
- **Real-Time Tabbed Chat**: 1-second incremental chat polling, per-user persisted and auto-pruned chat tabs, 12-hour lobby expiration, unanimous vote-to-stay upgrade into permanent squad group chats, private 1-on-1 DMs, and reliable match-found auto-redirect with toast notifications.
- **Friends & Bidirectional User Blocking**: Debounced player search, friend requests (accept/decline), and full social blocking (auto-unfriends, hides from search, blocks requests and private DMs, prevents matchmaking together, and managed via Settings → Blocked Users).
- **Live User Status & Presence**: Automatic activity tracking (`last_seen_at`) plus manual status selector (`Online`, `Do Not Disturb` quiet mode that mutes non-error toasts and unread pulses, and `Appear Offline`) with live status dots across friends and chat participants.
- **Reporting, Immutable Evidence & Moderation**: Report players, conversations, or specific messages with an immutable JSON context snapshot (`evidence_snapshot`) that survives lobby deletion. Automatically opens a numbered **Report #N** admin–reporter support chat shown separately at the top of the sidebar (collapsed to top 3 with expand/collapse toggle, capped at 10 for admins with an Admin Panel overflow link).
- **Admin Control Center & User History**: Dashboard KPIs, game popularity stats, formula-safe CSV export, searchable/sortable/paginated user management, game & rank catalog CRUD, read-only live chat transcript viewer, graduated report resolution (`dismissed`, `fake_report`, `warning`, `mute`, `temp_ban`, `perm_ban`), blocking warning acknowledgement modals, and a per-user **Moderation History** timeline with reporter accuracy % and punishment breakdowns.
- **Reputation System, Player Feedback, Prompts, Pools & Report-Bans**: Bounded `0–100` reputation score (default `50`) across 4 tiers (`Low Trust`, `Cautious`, `Good Standing`, `Trusted`), immutable `reputation_events` ledger, match-gated tier-weighted teammate feedback (`±3`/`±2`/`±1`, Low-Trust positive-only, 7-day cooldown, sentiment tags, anonymous to players & auditable by admins), automatic post-match squad feedback prompts (after 1h up to 48h including expired lobbies, plus 15m+ leave-lobby batch prompts with +1h snooze, DB dismiss, and DND suppression), reputation-aware matchmaking pools (`low`, `standard`, `trusted_only`), soft Low-Trust guardrails (no chat renaming, 3 friend requests / 24h cap, Dashboard recovery banner), automatic moderation reputation deltas, escalating auto report-bans for repeat false reporters (`2` in 30d → `7d`, `3+` → `30d`), plus manual admin report-ban/lift and reputation adjustment controls.
- **Localization & Theming**: Full English and Latvian (`en`/`lv`, 459 synced keys) via `vue-i18n` and cohesive Dark/Light theme support via CSS variables and Tailwind CSS v4.

## Tech Stack

### Backend

- PHP `^8.3` (supports PHP 8.3 – 8.5)
- Laravel `^13.0` + Inertia Laravel `^2.0` + Tightenco Ziggy `^2.0`
- SQLite by default (configurable in `.env`; database-backed sessions, cache, and queue)
- Pest `^4.0` (85 feature tests) + Laravel Pint `^1.27`

### Frontend

- Vue `^3.5` + Inertia Vue `^2.0` + Pinia `^3.0`
- Vite `^8.0` + `laravel-vite-plugin` `^3.0`
- Tailwind CSS `^4.0` (`@tailwindcss/vite`, `@tailwindcss/forms`)
- `vue-i18n` `^11.4` + Axios `^1.7`
- ESLint `^10.0` + `eslint-plugin-vue` `^10.0`

## Requirements

- PHP 8.3+ with `pdo_sqlite`, `sqlite3`, and `zip` extensions enabled
- Composer
- Node.js 20+ and npm

## Quick Start

### One-Click Launch (Recommended)

Double-click `launch.bat` on Windows, or run from a terminal:

```bash
# Windows
launch.bat

# macOS / Linux / Git Bash
chmod +x launch.sh
./launch.sh
```

The launcher checks PHP (8.3+), Composer, and Node.js (20+), enables required PHP extensions when needed, syncs Composer/npm dependencies, creates `.env` + `APP_KEY` + SQLite DB, runs migrations and initial seeding, picks a free port starting at `8000`, starts Laravel and Vite together, and opens the app in your browser.

| Flag | Description |
| :--- | :--- |
| `--port=N` | Starting port for the Laravel server (default `8000`; auto-increments if busy) |
| `--fresh` | Reset and re-seed the database (`migrate:fresh --seed`) before launching |
| `--install` | Force running `composer install` and `npm install` |
| `--test` | Run the Pest test suite before launching (aborts if tests fail) |
| `--no-browser` | Start servers without opening the browser |
| `--help` | Print usage help |

### Manual Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Or run the bundled setup script:

```bash
composer run setup
```

### Seeded Local Accounts (`DatabaseSeeder`)

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@josipgaming.local` | `Admin123!` |
| Player | `player@josipgaming.local` | `Player123!` |

`DatabaseSeeder` also runs `GameSeeder`, populating **Counter-Strike 2**, **Valorant**, **League of Legends**, **Dota 2**, and **Rainbow Six Siege** with ordered ranked tiers.

## Development & Build Commands

```bash
# Start Laravel server, queue worker, Pail logs, and Vite together (POSIX)
composer run dev

# Or run separately
php artisan serve
npm run dev

# Build production assets
npm run build
```

## Testing & Code Quality

```bash
# Run Pest feature test suite (85 tests)
composer test

# Format PHP with Laravel Pint
composer run format

# Check PHP formatting without editing
composer run lint

# Lint Vue and JS files with ESLint
npm run lint
```

## Project Structure

```text
app/
  Http/Controllers/        Domain controllers + Admin/* + Auth/* sub-controllers
  Http/Middleware/         AdminMiddleware, EnsureUserNotBanned, PreventPollCookieResurrection,
                           UpdateUserPresence, HandleInertiaRequests
  Http/Requests/           Dedicated Form Requests for validation & authorization
  Models/                  17 Eloquent models (User, Game, Rank, GameAccount, MatchQueue, MatchParty,
                           MatchPartyMember, Conversation, Message, Vote, Friendship, UserBlock, Report,
                           UserWarning, ModerationAction, ReputationEvent, UserFeedback)
  Policies/                ConversationPolicy, GameAccountPolicy, FriendshipPolicy
  Services/                MatchmakingService, PartyService, ConversationService, ReportService, ReputationService,
                           FeedbackService, UserHistoryService, AdminStatsService, SessionService
database/
  factories/               Model factories for testing
  migrations/              27 schema, constraint, moderation, blocking, presence, reputation, feedback & party migrations
  seeders/                 DatabaseSeeder & idempotent GameSeeder
resources/js/
  Components/              Modular UI (Admin/, Chat/, Modals/, Profile/, Sidebar/, shared controls)
  Composables/             useTheme, useDebounce, usePolling, useToast
  Layouts/                 AuthenticatedLayout, GuestLayout
  Locales/                 en.json, lv.json (459 synced keys)
  Pages/                   Inertia page entrypoints (Welcome, Auth/*, Dashboard, Chat/*, Profile/*, Admin/*)
  Stores/                  Pinia stores (queueStore, tabStore)
routes/
  web.php                  Application & Admin routes
  auth.php                 Authentication & password reset routes
  console.php              Scheduled lobby expiry command (conversations:expire-lobbies)
scripts/
  launch.ps1               Windows PowerShell launcher invoked by launch.bat
tests/Feature/             Pest 4 feature test suite (18 files, 85 tests)
DOCUMENTATION.md           Full system, architecture, API, security & database specification
```
