# Josip Gaming

Josip Gaming is a Laravel 13 + Inertia/Vue 3 web application for helping gamers link game identities, join matchmaking queues, chat in lobbies or private threads, manage friends, and moderate users through an admin dashboard.

## Features

- User authentication, registration, password reset, and profile management
- Game identities with game-matched rank selection and in-game names
- Transactional matchmaking queue filtered by game, rank, mood, language, microphone requirement, and lobby size
- Automatic lobby creation with 12-hour expiration and unanimous vote-to-stay upgrade to permanent group chats
- Tabbed chat navigation, unread indicators, private messaging, and visibility-aware live updates
- Friends system with debounced player search and friend request acceptance/decline
- Player reporting modal (reason + optional details) and moderation review
- Admin control center with statistics, user search/sorting/pagination, role toggling, timed bans (enforced on login and active sessions), report resolution, game/rank catalog CRUD, and CSV export
- Full English and Latvian (`en`/`lv`) localization via `vue-i18n`
- Light and dark theme support via CSS variables and Tailwind CSS v4

## Tech Stack

### Backend

- PHP `^8.3` (supports PHP 8.3 – 8.5)
- Laravel `^13.0`
- Inertia Laravel `^2.0`
- Tightenco Ziggy `^2.0`
- SQLite by default (configurable in `.env`)
- Pest `^4.0` for testing
- Laravel Pint for PHP code formatting

### Frontend

- Vue `^3.5` + Inertia Vue `^2.0`
- Vite `^8.0` + `laravel-vite-plugin` `^3.0`
- Tailwind CSS `^4.0` (`@tailwindcss/vite`)
- Pinia `^3.0` for queue and chat tab state
- `vue-i18n` `^11.4` for EN/LV translations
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

The launcher automatically checks PHP (8.3+), Composer, and Node.js (20+), enables required PHP extensions when needed, installs or syncs Composer and npm dependencies, creates `.env` + `APP_KEY` + SQLite DB, runs migrations and initial seeding, picks a free port starting at `8000`, starts Laravel and Vite together, and opens the app in your browser.

Supported launcher options:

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

`DatabaseSeeder` also runs `GameSeeder`, populating Counter-Strike 2, Valorant, League of Legends, Dota 2, and Rainbow Six Siege with ranked tiers.

## Development & Build Commands

```bash
# Start Laravel server, queue worker, Pail logs, and Vite together
composer run dev

# Or run separately
php artisan serve
npm run dev

# Build production assets
npm run build
```

## Testing & Code Quality

```bash
# Run Pest feature test suite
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
  Http/Controllers/        Domain controllers + Admin/* sub-controllers
  Http/Middleware/         AdminMiddleware, EnsureUserNotBanned, HandleInertiaRequests
  Http/Requests/           Dedicated Form Requests for validation & authorization
  Models/                  Eloquent models (User, Game, Rank, GameAccount, MatchQueue, Conversation, Message, Vote, Friendship, Report)
  Policies/                ConversationPolicy, GameAccountPolicy, FriendshipPolicy
  Services/                MatchmakingService, ConversationService, AdminStatsService
database/
  factories/               Model factories for testing
  migrations/              Database schema & index migrations
  seeders/                 DatabaseSeeder & idempotent GameSeeder
resources/js/
  Components/              Modular UI components (Admin/, Chat/, Modals/, Profile/, Sidebar/)
  Composables/             useTheme, useDebounce, usePolling
  Layouts/                 AuthenticatedLayout, GuestLayout
  Locales/                 en.json, lv.json
  Pages/                   Inertia page entrypoints
  Stores/                  Pinia stores (queueStore, tabStore)
routes/
  web.php                  Application web routes
  auth.php                 Authentication & password reset routes
  console.php              Scheduled lobby expiry command
tests/Feature/             Pest feature test suite
```
