#!/usr/bin/env bash
#
# Al Mazaya — local preview
#
#   ./run.sh                 WordPress preview on http://127.0.0.1:8080 (MySQL)
#   ./run.sh --sqlite        use SQLite instead of MySQL
#   ./run.sh --port 8081     use another port
#   ./run.sh --reset         drop/rebuild the preview database
#   ./run.sh --fresh         delete the whole preview folder first
#   ./run.sh --static        preview the original static site instead
#
# The preview is disposable and lives in wordpress/.preview/ (gitignored).
# Like the real server, it uses MySQL/MariaDB by default. It downloads
# WordPress, creates the database, installs the theme and imports the demo
# content automatically.
#
# MySQL defaults are root@127.0.0.1 with an empty password. Override them:
#
#   DB_USER=wordpress DB_PASSWORD=secret DB_NAME=almazaya ./run.sh
#
# PHP 7.4 works: the theme declares Requires PHP: 7.4 and avoids PHP 8 syntax.
# Point the script at a specific binary with, for example:
#
#   PHP_BIN=/usr/bin/php7.4 ./run.sh
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WP_ROOT="$ROOT/wordpress"
PREVIEW="$WP_ROOT/.preview"
WP_DIR="$PREVIEW/wp"
CACHE="$PREVIEW/cache"
DB_FILE="$PREVIEW/db/preview.sqlite"
TOOLS="$WP_ROOT/tools"

PORT="${PORT:-8080}"
PHP_BIN="${PHP_BIN:-php}"

DB_NAME="${DB_NAME:-almazaya_preview}"
DB_USER="${DB_USER:-root}"
DB_PASSWORD="${DB_PASSWORD:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_ENGINE="${DB_ENGINE:-mysql}"

RESET_DB=0
FRESH=0
STATIC=0
USE_SQLITE=0

usage() {
	cat <<'TXT'
Al Mazaya local preview

  ./run.sh                 WordPress preview on http://127.0.0.1:8080
  ./run.sh --sqlite        use SQLite (no MySQL server needed)
  ./run.sh --port 8081     use another port
  ./run.sh --reset         drop/rebuild the preview database
  ./run.sh --fresh         delete the whole preview folder first
  ./run.sh --static        preview the original static site

Environment:
  PHP_BIN=/path/to/php     use a specific PHP binary
  PORT=8081                default port
  DB_NAME=almazaya_preview database name
  DB_USER=root             MySQL user
  DB_PASSWORD=             MySQL password
  DB_HOST=127.0.0.1        MySQL host
  DB_PORT=3306             MySQL port

MySQL is the default because the production server uses MySQL. The user needs
CREATE DATABASE privileges for the preview database.

Requires PHP 7.4+ with mysqli (and pdo_sqlite/sqlite3 only for --sqlite),
plus curl, mbstring and xml.
TXT
}

while [[ $# -gt 0 ]]; do
	case "$1" in
		--port)
			PORT="${2:-}"
			shift 2
			;;
		--reset)
			RESET_DB=1
			shift
			;;
		--fresh)
			FRESH=1
			shift
			;;
		--static)
			STATIC=1
			shift
			;;
		--sqlite)
			USE_SQLITE=1
			shift
			;;
		--mysql)
			USE_SQLITE=0
			shift
			;;
		-h|--help)
			usage
			exit 0
			;;
		*)
			echo "Unknown option: $1" >&2
			usage >&2
			exit 1
			;;
	esac
done

if ! [[ "$PORT" =~ ^[0-9]+$ ]] || (( PORT < 1 || PORT > 65535 )); then
	echo "Invalid port: $PORT" >&2
	exit 1
fi

if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
	echo "PHP not found: $PHP_BIN" >&2
	echo "Set PHP_BIN=/path/to/php or install PHP 7.4+." >&2
	exit 1
fi

PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"

if "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "7.4", "<") ? 1 : 0);'; then
	:
else
	echo "PHP $PHP_VERSION found, but the theme needs PHP 7.4 or newer." >&2
	exit 1
fi

if [[ "$STATIC" -eq 1 ]]; then
	echo "Al Mazaya static preview (PHP $PHP_VERSION)"
	echo "→ http://127.0.0.1:$PORT/"
	exec "$PHP_BIN" -S "127.0.0.1:$PORT" -t "$ROOT"
fi

if [[ "$USE_SQLITE" -eq 1 ]]; then
	DB_ENGINE="sqlite"

	if ! "$PHP_BIN" -r 'exit((extension_loaded("pdo_sqlite") || extension_loaded("sqlite3")) ? 0 : 1);'; then
		cat >&2 <<'TXT'
SQLite was requested, but this PHP binary has no pdo_sqlite/sqlite3.

Debian/Ubuntu (PHP 7.4):
  sudo apt install php7.4-sqlite3 php7.4-mbstring php7.4-curl php7.4-xml php7.4-zip

Or use the default MySQL preview after installing PHP's mysqli extension.
TXT
		exit 1
	fi
else
	DB_ENGINE="mysql"

	if ! "$PHP_BIN" -r 'exit(extension_loaded("mysqli") ? 0 : 1);'; then
		cat >&2 <<'TXT'
This preview uses MySQL, but this PHP binary has no mysqli extension.

Debian/Ubuntu (PHP 7.4):
  sudo apt install php7.4-mysql php7.4-mbstring php7.4-curl php7.4-xml php7.4-zip

Then run ./run.sh again. To preview without MySQL:
  ./run.sh --sqlite
TXT
		exit 1
	fi
fi

if [[ "$FRESH" -eq 1 ]]; then
	rm -rf "$PREVIEW"
fi

mkdir -p "$CACHE" "$PREVIEW/db"

download() {
	local url="$1"
	local out="$2"

	if [[ -s "$out" ]]; then
		return 0
	fi

	echo "Downloading $(basename "$out") …"
	curl -fL --retry 3 --connect-timeout 20 -o "$out" "$url"
}

extract_zip() {
	local zip="$1"
	local dest="$2"

	mkdir -p "$dest"

	if command -v unzip >/dev/null 2>&1; then
		unzip -qo "$zip" -d "$dest"
	elif command -v python3 >/dev/null 2>&1; then
		python3 - "$zip" "$dest" <<'PY'
import sys, zipfile
zipfile.ZipFile(sys.argv[1]).extractall(sys.argv[2])
PY
	else
		echo "Neither unzip nor python3 is available to extract $zip." >&2
		exit 1
	fi
}

if [[ ! -f "$WP_DIR/wp-load.php" ]]; then
	echo "Preparing WordPress in wordpress/.preview/wp …"
	download "https://wordpress.org/latest.tar.gz" "$CACHE/wordpress.tar.gz"
	rm -rf "$PREVIEW/wordpress" "$WP_DIR"
	tar -xzf "$CACHE/wordpress.tar.gz" -C "$PREVIEW"
	mv "$PREVIEW/wordpress" "$WP_DIR"
fi

# Always sync the theme so CSS/JS/PHP edits show up on the next run.
rm -rf "$WP_DIR/wp-content/themes/almazaya"
mkdir -p "$WP_DIR/wp-content/themes"
cp -R "$WP_ROOT/almazaya" "$WP_DIR/wp-content/themes/almazaya"

if [[ "$DB_ENGINE" == "sqlite" ]]; then
	SQLITE_DIR="$WP_DIR/wp-content/plugins/sqlite-database-integration"

	if [[ ! -f "$SQLITE_DIR/db.copy" ]]; then
		echo "Preparing the SQLite drop-in …"
		download "https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip" "$CACHE/sqlite.zip"
		rm -rf "$SQLITE_DIR"
		extract_zip "$CACHE/sqlite.zip" "$WP_DIR/wp-content/plugins"
	fi

	if [[ ! -f "$WP_DIR/wp-content/db.php" ]]; then
		cp "$SQLITE_DIR/db.copy" "$WP_DIR/wp-content/db.php"
	fi

	if [[ "$RESET_DB" -eq 1 ]]; then
		echo "Resetting the SQLite preview database …"
		rm -f "$DB_FILE"
	fi

	DB_HOST_VALUE="localhost"
	DB_PATH_VALUE="$DB_FILE"
else
	# Make sure a SQLite drop-in from an earlier run cannot take over MySQL.
	rm -f "$WP_DIR/wp-content/db.php"

	echo "Preparing the MySQL preview database …"
	DB_RESET="$RESET_DB" \
	DB_NAME="$DB_NAME" DB_USER="$DB_USER" DB_PASSWORD="$DB_PASSWORD" \
	DB_HOST="$DB_HOST" DB_PORT="$DB_PORT" \
		"$PHP_BIN" "$TOOLS/db-setup.php"

	DB_HOST_VALUE="$DB_HOST"
	if [[ "$DB_HOST_VALUE" != *:* && "$DB_HOST_VALUE" != */* ]]; then
		DB_HOST_VALUE="$DB_HOST_VALUE:$DB_PORT"
	fi
	DB_PATH_VALUE=""
fi

ALMAZAYA_CONFIG="$WP_DIR/wp-config.php" \
DB_ENGINE="$DB_ENGINE" \
DB_NAME="$DB_NAME" DB_USER="$DB_USER" DB_PASSWORD="$DB_PASSWORD" \
DB_HOST="$DB_HOST_VALUE" DB_PATH="$DB_PATH_VALUE" \
WP_HOME="http://127.0.0.1:$PORT" WP_DEBUG_LOG="$PREVIEW/debug.log" \
	"$PHP_BIN" "$TOOLS/write-config.php"

echo "PHP $PHP_VERSION · WordPress preview ($DB_ENGINE)"
ALMAZAYA_WP_DIR="$WP_DIR" "$PHP_BIN" "$TOOLS/install.php"

echo
echo "Site:  http://127.0.0.1:$PORT/"
echo "EN:    http://127.0.0.1:$PORT/en/"
echo "Admin: http://127.0.0.1:$PORT/wp-admin/  (admin / adminpass123)"
echo
echo "Press Ctrl+C to stop."
echo

# A few workers keep the preview responsive while the database is on a slow
# filesystem (WSL/DrvFs). Safe for read-mostly local browsing.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"

exec "$PHP_BIN" -S "127.0.0.1:$PORT" -t "$WP_DIR" "$TOOLS/router.php"
