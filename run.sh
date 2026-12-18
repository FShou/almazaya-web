#!/usr/bin/env bash
#
# Al Mazaya — local preview
#
#   ./run.sh                 WordPress preview on http://127.0.0.1:8080 (MySQL)
#   ./run.sh --sqlite        use SQLite instead of MySQL
#   ./run.sh --mysql         require MySQL (no SQLite fallback)
#   ./run.sh --port 8081     use another port
#   ./run.sh --reset         drop/rebuild the preview database
#   ./run.sh --fresh         delete the whole preview folder first
#   ./run.sh --static        preview the original static site instead
#
# The preview is disposable and lives in wordpress/.preview/ (gitignored).
# Like the real server, it prefers MySQL/MariaDB. If no system PHP is found it
# downloads a portable PHP CLI (x86_64) once; if MySQL is unreachable it falls
# back to SQLite. It downloads WordPress, installs the theme and imports the
# demo content automatically.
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
if [[ -n "${PHP_BIN:-}" ]]; then
	PHP_BIN_EXPLICIT=1
else
	PHP_BIN_EXPLICIT=0
	PHP_BIN="php"
fi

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
FORCE_MYSQL=0

usage() {
	cat <<'TXT'
Al Mazaya local preview

  ./run.sh                 WordPress preview on http://127.0.0.1:8080
  ./run.sh --sqlite        use SQLite (no MySQL server needed)
  ./run.sh --mysql         require MySQL (no SQLite fallback)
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

MySQL is preferred because the production server uses MySQL. The user needs
CREATE DATABASE privileges for the preview database. If MySQL is not reachable
the preview falls back to SQLite; use --mysql to make MySQL mandatory.

PHP 7.4+ with mysqli (or pdo_sqlite/sqlite3), curl, mbstring and xml are
required. If PHP is not installed, the script downloads a portable PHP 8.3
build for x86_64 Linux into wordpress/.preview/tools/ (one time).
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
			FORCE_MYSQL=1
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

if (echo >/dev/tcp/127.0.0.1/"$PORT") 2>/dev/null; then
	echo "Port $PORT is already in use." >&2
	echo "Stop the other preview or run: ./run.sh --port 8081" >&2
	exit 1
fi

if [[ "$FRESH" -eq 1 ]]; then
	rm -rf "$PREVIEW"
fi

mkdir -p "$CACHE" "$PREVIEW/db" "$PREVIEW/tools"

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

if ! command -v curl >/dev/null 2>&1; then
	echo "curl is required to download WordPress and the preview tools." >&2
	exit 1
fi

# No system PHP? Use a self-contained PHP CLI for the preview. This keeps
# ./run.sh working on a fresh WSL install without sudo or apt packages.
require_portable_php() {
	local flavor="$1" # bulk (MySQL + SQLite) or common (SQLite only).
	local local_php="$PREVIEW/tools/php-$flavor"

	if [[ ! -x "$local_php" ]]; then
		if [[ "$(uname -m 2>/dev/null || echo unknown)" != "x86_64" ]]; then
			echo "PHP is not installed, and the portable preview build is only available for x86_64." >&2
			echo "Install PHP 7.4+ (with mysqli or sqlite3) and run ./run.sh again." >&2
			exit 1
		fi

		PHP_DOWNLOAD_VERSION="${PHP_DOWNLOAD_VERSION:-8.3.36}"
		PHP_URL="https://dl.static-php.dev/v3/php-bin/$flavor/php-${PHP_DOWNLOAD_VERSION}-cli-linux-x86_64.tar.gz"
		PHP_TAR="$PREVIEW/tools/php-$flavor.tar.gz"

		echo "PHP not found. Downloading a portable PHP ${PHP_DOWNLOAD_VERSION} for this preview (one time)…"
		curl -fL --retry 3 --connect-timeout 20 -o "$PHP_TAR" "$PHP_URL"

		if command -v sha256sum >/dev/null 2>&1; then
			EXPECTED="$(curl -fsSL "$PHP_URL.sha256" 2>/dev/null | awk '{print $1}')"
			ACTUAL="$(sha256sum "$PHP_TAR" | awk '{print $1}')"
			if [[ -n "$EXPECTED" && "$EXPECTED" != "$ACTUAL" ]]; then
				rm -f "$PHP_TAR"
				echo "Checksum mismatch for the portable PHP download." >&2
				exit 1
			fi
		fi

		tar -xzf "$PHP_TAR" -C "$PREVIEW/tools" php
		rm -f "$PHP_TAR"
		mv "$PREVIEW/tools/php" "$local_php"
		chmod +x "$local_php"
	fi

	PORTABLE_PHP="$local_php"
}

mysql_reachable() {
	# A unix socket path cannot be probed with bash; let PHP decide.
	if [[ "$DB_HOST" == */* ]]; then
		return 0
	fi

	local host="$DB_HOST"
	local port="$DB_PORT"

	# Honor DB_HOST="host:port", which WordPress accepts.
	if [[ "$host" == *:* ]]; then
		port="${host##*:}"
		host="${host%%:*}"
	fi

	(echo >/dev/tcp/"$host"/"$port") 2>/dev/null
}

# The production server runs MySQL, so prefer it. When nothing listens on the
# MySQL port there is no reason to download the larger binary: go to SQLite.
if [[ "$USE_SQLITE" -eq 0 && "$FORCE_MYSQL" -eq 0 ]] && ! mysql_reachable; then
	echo "MySQL is not reachable at $DB_HOST:$DB_PORT."
	echo "Using SQLite for this preview; run ./run.sh --mysql to require MySQL."
	USE_SQLITE=1
fi

PORTABLE_PHP=""

if command -v "$PHP_BIN" >/dev/null 2>&1; then
	:
elif [[ "$PHP_BIN_EXPLICIT" -eq 1 ]]; then
	echo "PHP not found: $PHP_BIN" >&2
	echo "Set PHP_BIN=/path/to/php or install PHP 7.4+." >&2
	exit 1
elif [[ "$USE_SQLITE" -eq 1 ]]; then
	require_portable_php common
	PHP_BIN="$PORTABLE_PHP"
else
	require_portable_php bulk
	PHP_BIN="$PORTABLE_PHP"
fi

if ! PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null)"; then
	echo "PHP could not run: $PHP_BIN" >&2
	echo "Delete wordpress/.preview/tools/ and run ./run.sh again." >&2
	exit 1
fi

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

# Real PHP but no usable MySQL client? Only then fall back to SQLite.
if [[ "$USE_SQLITE" -eq 0 ]]; then
	MYSQL_OK=0

	if "$PHP_BIN" -r 'exit(extension_loaded("mysqli") ? 0 : 1);'; then
		DB_HOST="$DB_HOST" DB_USER="$DB_USER" DB_PASSWORD="$DB_PASSWORD" DB_PORT="$DB_PORT" \
			"$PHP_BIN" -r 'try { $m = mysqli_connect(getenv("DB_HOST"), getenv("DB_USER"), getenv("DB_PASSWORD"), "", (int) getenv("DB_PORT")); } catch ( Throwable $e ) { exit(1); } exit($m ? 0 : 1);' \
			&& MYSQL_OK=1
	fi

	if [[ "$MYSQL_OK" -eq 0 ]]; then
		if [[ "$FORCE_MYSQL" -eq 1 ]]; then
			cat >&2 <<TXT
MySQL is required (--mysql), but it is not reachable at $DB_HOST:$DB_PORT.
Start MariaDB/MySQL first, or drop --mysql to allow the SQLite fallback.
TXT
			exit 1
		fi

		echo "PHP cannot connect to MySQL at $DB_HOST:$DB_PORT."
		echo "Using SQLite for this preview; run ./run.sh --mysql to require MySQL."
		USE_SQLITE=1

		if [[ -n "$PORTABLE_PHP" ]]; then
			require_portable_php common
			PHP_BIN="$PORTABLE_PHP"
		fi
	fi
fi

if [[ "$USE_SQLITE" -eq 1 ]]; then
	DB_ENGINE="sqlite"

	# The SQLite integration plugin registers many SQL functions through PDO,
	# so the pdo_sqlite driver alone is not enough.
	if ! "$PHP_BIN" -r '$c = PHP_VERSION_ID >= 80400 ? "Pdo\\Sqlite" : "PDO"; try { $p = new $c("sqlite::memory:"); } catch ( Throwable $e ) { exit(1); } exit(method_exists($p, "sqliteCreateFunction") ? 0 : 1);'; then
		cat >&2 <<'TXT'
This PHP has no usable PDO SQLite driver for the SQLite integration plugin.

Debian/Ubuntu:
  sudo apt install php-sqlite3 php-mbstring php-curl php-xml php-zip

Or use the MySQL preview after installing PHP's mysqli extension.
TXT
		exit 1
	fi
else
	DB_ENGINE="mysql"

	if ! "$PHP_BIN" -r 'exit(extension_loaded("mysqli") ? 0 : 1);'; then
		cat >&2 <<'TXT'
This preview uses MySQL, but this PHP binary has no mysqli extension.

Debian/Ubuntu:
  sudo apt install php-mysql php-mbstring php-curl php-xml php-zip

To preview without MySQL:
  ./run.sh --sqlite
TXT
		exit 1
	fi
fi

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
