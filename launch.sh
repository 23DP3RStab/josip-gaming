#!/usr/bin/env bash
set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_ROOT"

PORT=8000
FRESH=false
FORCE_INSTALL=false
NO_BROWSER=false
RUN_TESTS=false
SHOW_HELP=false

while [[ $# -gt 0 ]]; do
    case "$1" in
        --help|-h)
            SHOW_HELP=true
            shift
            ;;
        --fresh)
            FRESH=true
            shift
            ;;
        --install)
            FORCE_INSTALL=true
            shift
            ;;
        --no-browser)
            NO_BROWSER=true
            shift
            ;;
        --test)
            RUN_TESTS=true
            shift
            ;;
        --port=*)
            PORT="${1#*=}"
            if [[ ! "$PORT" =~ ^[0-9]+$ ]]; then
                echo "[ERROR] --port requires a numeric value." >&2
                exit 1
            fi
            shift
            ;;
        --port)
            shift
            if [[ $# -eq 0 || ! "$1" =~ ^[0-9]+$ ]]; then
                echo "[ERROR] --port requires a numeric value." >&2
                exit 1
            fi
            PORT="$1"
            shift
            ;;
        *)
            echo "[ERROR] Unknown option: $1" >&2
            echo "Run ./launch.sh --help to see available options." >&2
            exit 1
            ;;
    esac
done

if $SHOW_HELP; then
    cat <<'EOF'

Josip Gaming Launcher (Unix / macOS / Git Bash)
Usage: ./launch.sh [options]

Options:
  --port=N       Starting port for Laravel server (default: 8000; auto-increments if busy)
  --fresh        Reset database with migrate:fresh --seed before launching
  --install      Force running composer install and npm install
  --test         Run the Pest test suite before launching
  --no-browser   Do not automatically open the app in the browser
  --help, -h     Show this help message

EOF
    exit 0
fi

step() { printf '\033[36m==> %s\033[0m\n' "$1"; }
ok()   { printf '    \033[32m[OK]\033[0m %s\n' "$1"; }
warn() { printf '    \033[33m[WARN]\033[0m %s\n' "$1"; }
fail() { printf '    \033[31m[ERROR]\033[0m %s\n' "$1" >&2; exit 1; }

run_php() {
    if [[ ${#PHP_EXT_FLAGS[@]} -gt 0 ]]; then
        "$PHP_BIN" "${PHP_EXT_FLAGS[@]}" "$@"
    else
        "$PHP_BIN" "$@"
    fi
}

get_env_value() {
    local key="$1"
    [[ -f .env ]] || return 0
    local line
    line="$(grep -E "^[[:space:]]*${key}=" .env | head -n 1 || true)"
    [[ -n "$line" ]] || return 0
    local val="${line#*=}"
    val="${val%\"}"
    val="${val#\"}"
    val="${val%\'}"
    val="${val#\'}"
    echo "$val"
}

echo ""
echo "============================================"
echo "          Josip Gaming Dev Launcher         "
echo "============================================"
echo ""

# 1. Check PHP
step "Checking PHP runtime..."
PHP_BIN="$(command -v php || true)"
if [[ -z "$PHP_BIN" ]]; then
    for candidate in /opt/homebrew/bin/php /usr/local/bin/php "$HOME/Library/Application Support/Herd/bin/php"; do
        if [[ -x "$candidate" ]]; then
            PHP_BIN="$candidate"
            break
        fi
    done
fi
[[ -n "$PHP_BIN" ]] || fail "PHP 8.3+ was not found. Install PHP 8.3+ and try again."

PHP_DIR="$(dirname "$PHP_BIN")"
export PATH="$PHP_DIR:$PATH"

PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
PHP_OK="$("$PHP_BIN" -r 'echo version_compare(PHP_VERSION, "8.3.0", ">=") ? "1" : "0";')"
[[ "$PHP_OK" == "1" ]] || fail "PHP $PHP_VERSION detected, but PHP 8.3+ is required."
ok "PHP $PHP_VERSION ($PHP_BIN)"

# Check required PHP extensions
LOADED_EXTS="$("$PHP_BIN" -r 'echo strtolower(implode(",", get_loaded_extensions()));')"
PHP_EXT_FLAGS=()
EXT_DIR="$("$PHP_BIN" -r 'echo ini_get("extension_dir");')"
AUTO_EXTS=()

for ext in zip pdo_sqlite sqlite3; do
    if [[ ",$LOADED_EXTS," != *",$ext,"* ]]; then
        if [[ -f "$EXT_DIR/$ext.so" || -f "$EXT_DIR/php_$ext.dll" ]]; then
            PHP_EXT_FLAGS+=("-d" "extension=$ext")
            AUTO_EXTS+=("$ext")
        else
            warn "PHP extension '$ext' is not loaded."
        fi
    fi
done

if [[ ${#AUTO_EXTS[@]} -gt 0 ]]; then
    ok "Auto-enabled PHP extensions: ${AUTO_EXTS[*]}"
fi

# 2. Check Composer
step "Checking Composer..."
COMPOSER_BIN="$(command -v composer || true)"
[[ -n "$COMPOSER_BIN" ]] || fail "Composer was not found on PATH. Install from https://getcomposer.org/."
ok "Composer ($COMPOSER_BIN)"

# 3. Check Node.js and npm
step "Checking Node.js and npm..."
command -v node >/dev/null 2>&1 || fail "Node.js 20+ was not found on PATH. Install from https://nodejs.org/."
command -v npm >/dev/null 2>&1 || fail "npm was not found on PATH."

NODE_VERSION="$(node -p 'process.versions.node')"
NODE_MAJOR="${NODE_VERSION%%.*}"
(( NODE_MAJOR >= 20 )) || fail "Node.js v$NODE_VERSION detected, but Node.js 20+ is required."
ok "Node.js v$NODE_VERSION / npm $(npm -v)"

# 4. Composer dependencies
step "Checking PHP dependencies (vendor)..."
NEEDS_COMPOSER=false
if $FORCE_INSTALL || [[ ! -f vendor/autoload.php ]] || [[ -f composer.lock && composer.lock -nt vendor/autoload.php ]]; then
    NEEDS_COMPOSER=true
fi

if $NEEDS_COMPOSER; then
    echo "    Installing Composer packages..."
    if [[ ${#PHP_EXT_FLAGS[@]} -gt 0 ]] && head -n 1 "$COMPOSER_BIN" 2>/dev/null | grep -qi php; then
        run_php "$COMPOSER_BIN" install --no-interaction --ansi
    else
        "$COMPOSER_BIN" install --no-interaction --ansi
    fi
    ok "Composer dependencies installed."
else
    ok "Composer dependencies are up to date."
fi

# 5. npm dependencies
step "Checking JavaScript dependencies (node_modules)..."
NEEDS_NPM=false
if $FORCE_INSTALL || [[ ! -d node_modules ]] || [[ ! -x node_modules/.bin/concurrently ]] || [[ -f package-lock.json && -f node_modules/.package-lock.json && package-lock.json -nt node_modules/.package-lock.json ]]; then
    NEEDS_NPM=true
fi

if $NEEDS_NPM; then
    echo "    Installing npm packages..."
    npm install --no-audit --no-fund
    ok "npm dependencies installed."
else
    ok "npm dependencies are up to date."
fi

# 6. Environment & Database
step "Checking environment and database..."
if [[ ! -f .env ]]; then
    [[ -f .env.example ]] || fail "Neither .env nor .env.example exists."
    cp .env.example .env
    ok "Created .env from .env.example."
fi

APP_KEY="$(get_env_value APP_KEY)"
if [[ -z "$APP_KEY" ]]; then
    run_php artisan key:generate --ansi
    ok "Generated APP_KEY."
fi

DB_CONNECTION="$(get_env_value DB_CONNECTION)"
DB_CONNECTION="${DB_CONNECTION:-sqlite}"
if [[ "$DB_CONNECTION" == "sqlite" ]]; then
    DB_PATH="$(get_env_value DB_DATABASE)"
    DB_PATH="${DB_PATH:-$PROJECT_ROOT/database/database.sqlite}"
    if [[ ! -f "$DB_PATH" ]]; then
        mkdir -p "$(dirname "$DB_PATH")"
        touch "$DB_PATH"
        ok "Created SQLite database at $DB_PATH."
    fi
fi

if $FRESH; then
    echo "    Resetting database (migrate:fresh --seed)..."
    run_php artisan migrate:fresh --seed --force --ansi
    ok "Database freshly migrated and seeded."
else
    run_php artisan migrate --force --ansi
    GAME_COUNT="$(run_php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\Game::count();")"
    if [[ "$GAME_COUNT" == "0" ]]; then
        echo "    Games catalog is empty — seeding default data..."
        run_php artisan db:seed --force --ansi
        ok "Seeded default games, ranks, and local accounts."
    else
        ok "Database ready ($GAME_COUNT games configured)."
    fi
fi

# 7. Optional pre-launch tests
if $RUN_TESTS; then
    step "Running Pest test suite (--test)..."
    run_php vendor/bin/pest --colors=always
    ok "All tests passed."
fi

# 8. Find free port via Node
SELECTED_PORT="$(node -e "
const net = require('net');
const start = $PORT;
const tryPort = (p) => {
  if (p > start + 50) process.exit(1);
  const srv = net.createServer();
  srv.once('error', () => tryPort(p + 1));
  srv.once('listening', () => srv.close(() => console.log(p)));
  srv.listen(p, '127.0.0.1');
};
tryPort(start);
")" || fail "No free port found in range $PORT..$((PORT + 50))."

if [[ "$SELECTED_PORT" != "$PORT" ]]; then
    warn "Port $PORT is already in use; using port $SELECTED_PORT instead."
fi

APP_URL="http://127.0.0.1:$SELECTED_PORT"
export APP_URL

# 9. Open browser once server is ready
if ! $NO_BROWSER; then
    (
        for _ in $(seq 1 100); do
            if curl -fsS "$APP_URL/up" >/dev/null 2>&1; then
                if command -v open >/dev/null 2>&1; then
                    open "$APP_URL"
                elif command -v xdg-open >/dev/null 2>&1; then
                    xdg-open "$APP_URL" >/dev/null 2>&1 &
                elif command -v cmd.exe >/dev/null 2>&1; then
                    cmd.exe /c start "" "$APP_URL" >/dev/null 2>&1
                fi
                break
            fi
            sleep 0.3
        done
    ) &
fi

# 10. Start Laravel + Vite together
echo ""
step "Starting Josip Gaming at $APP_URL (Press Ctrl+C to stop)"
echo "    Seeded admin:  admin@josipgaming.local  / Admin123!"
echo "    Seeded player: player@josipgaming.local / Player123!"
echo ""

if [[ ${#PHP_EXT_FLAGS[@]} -gt 0 ]]; then
    SERVE_CMD="php ${PHP_EXT_FLAGS[*]} artisan serve --host=127.0.0.1 --port=$SELECTED_PORT"
else
    SERVE_CMD="php artisan serve --host=127.0.0.1 --port=$SELECTED_PORT"
fi

exec ./node_modules/.bin/concurrently \
    -c "#3b82f6,#a855f7" \
    --names "laravel,vite" \
    --kill-others \
    "$SERVE_CMD" \
    "npm run dev"
