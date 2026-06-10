# Josip Gaming

Josip Gaming is a Laravel + Inertia/Vue web application for helping gamers find teammates, create game profiles, join matchmaking queues, and chat with matched players or friends. The app includes player accounts, game/rank management, lobby creation, private conversations, user reports, and an admin dashboard.

## Features

* User authentication, registration, password reset, and profile management
* Game identities for each user, including game, rank, and in-game name
* Matchmaking queue filtered by game, rank, mood, language, microphone requirement, and lobby size
* Automatic lobby creation when enough compatible players are found
* Lobby chat, private chat, recent conversations, unread indicators, and tabbed chat navigation
* Vote-to-stay flow for converting temporary lobbies into longer-lived group chats
* Friends system with player search, friend requests, accepting/declining requests, and private messaging
* User reporting flow for conversations and moderation review
* Admin dashboard with user management, role toggling, bans, reports, game catalog management, rank management, statistics, and CSV export
* English and Latvian UI translations using `vue-i18n`
* Light and dark theme support using CSS variables and Tailwind CSS

## Tech Stack

### Backend

* PHP `^8.4`
* Laravel `^11.0`
* Inertia Laravel `^2.0`
* Laravel Breeze authentication scaffolding
* Laravel Sanctum
* SQLite by default, configurable through `.env`
* Database-backed sessions, cache, and queue configuration
* Pest for testing
* Laravel Pint for code formatting

### Frontend

* Vue `^3.4`
* Inertia Vue `^2.0`
* Vite
* Tailwind CSS
* Pinia for frontend state management
* Ziggy for Laravel route helpers in Vue
* `vue-i18n` for localization

## Requirements

Make sure the following are installed before running the project:

* PHP 8.4 or newer
* Composer
* Node.js and npm
* SQLite, or another database supported by Laravel

## Getting Started

Clone the repository and move into the project directory:

```bash
git clone <repository-url>
cd josip-gaming
```

Install PHP and JavaScript dependencies:

```bash
composer install
npm install
```

Create your local environment file:

```bash
cp .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

The example environment is configured for SQLite. Create the SQLite database file:

```bash
touch database/database.sqlite
```

Run the database migrations:

```bash
php artisan migrate
```

Seed the default game and rank catalog:

```bash
php artisan db:seed --class=GameSeeder
```

Optional: seed the default test user from `DatabaseSeeder`:

```bash
php artisan db:seed
```

## Running the App Locally

Start the Laravel development server:

```bash
php artisan serve
```

In a second terminal, start the Vite development server:

```bash
npm run dev
```

Open the app in your browser at:

```text
http://127.0.0.1:8000
```

You can also run the included combined development script:

```bash
composer run dev
```

This starts the Laravel server, queue listener, Laravel Pail logs, and Vite dev server together.

## Build for Production

Build frontend assets with:

```bash
npm run build
```

For a production-like setup, also cache Laravel configuration and routes as needed:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Testing

Run the test suite with:

```bash
composer test
```

Or directly with Artisan:

```bash
php artisan test
```

## Code Formatting

Laravel Pint is included for PHP formatting:

```bash
./vendor/bin/pint
```

## Admin Access

Admin-only routes are protected by `AdminMiddleware`, which checks whether the logged-in user has the `admin` role.

After creating an account, you can promote a user through Laravel Tinker:

```bash
php artisan tinker
```

```php
App\Models\User::where('email', 'your-email@example.com')->update(['role' => 'admin']);
```

Then visit:

```text
/admin
```

## Game Data

The project includes a `GameSeeder` with default games and ranks for:

* Counter-Strike 2
* Valorant
* League of Legends
* Dota 2
* Rainbow Six Siege

Run this seeder when setting up the app so users can create game accounts and join matchmaking queues.

## Useful Commands

```bash
# Install dependencies
composer install
npm install

# Prepare local app
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=GameSeeder

# Run development servers
php artisan serve
npm run dev

# Run combined dev process
composer run dev

# Build frontend assets
npm run build

# Run tests
composer test
```

## Project Structure

```text
app/Http/Controllers      Backend request handling and application logic
app/Models                Eloquent models for users, games, queues, chats, reports, etc.
database/migrations       Database schema definitions
database/seeders          Seed data, including default games and ranks
resources/js/Pages        Inertia/Vue page components
resources/js/Layouts      Main authenticated and guest layouts
resources/js/Components   Reusable Vue UI components
resources/js/Stores       Pinia stores for queue and chat tab state
resources/js/Locales      English and Latvian translation files
routes/web.php            Main web routes
routes/auth.php           Authentication routes
```

## Environment Notes

The default `.env.example` uses local-friendly settings:

* `DB_CONNECTION=sqlite`
* `SESSION_DRIVER=database`
* `QUEUE_CONNECTION=database`
* `MAIL_MAILER=log`

For another database such as MySQL or PostgreSQL, update the database variables in `.env` before running migrations.

## Troubleshooting

If the game dropdown is empty, run:

```bash
php artisan db:seed --class=GameSeeder
```

If SQLite errors appear, confirm that the database file exists:

```bash
ls database/database.sqlite
```

If frontend changes are not loading, make sure Vite is running:

```bash
npm run dev
```

If queues are not being processed during local development, run:

```bash
php artisan queue:listen
```
