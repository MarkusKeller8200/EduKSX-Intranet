#!/bin/sh
# Startskript des Containers: Ordner, Schlüssel, Sicherung, Migration, Grundbestand. Läuft bei jedem Start.
#   INTRANET_ROLE=web (Vorgabe) bereitet die Datenbank vor; INTRANET_ROLE=scheduler wartet auf den Schlüssel und startet nur.
set -e
cd /var/www/html

ROLE="${INTRANET_ROLE:-web}"

# storage/ ist ein Docker-Volume und bleibt über Updates erhalten
mkdir -p storage/app/database storage/app/private storage/app/public storage/app/backups \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME auf den Inhalt der Datei (Docker Secrets)
for name in $(env | sed -n 's/^\([A-Z0-9_]*\)_FILE=.*/\1/p' | grep -vx COMPOSE); do
    file="$(printenv "${name}_FILE")"
    if [ -r "$file" ]; then
        export "$name=$(cat "$file")"
    else
        echo "[intranet] ${name}_FILE: Datei nicht lesbar, ${name} bleibt ungesetzt." >&2
    fi
done

# Schlüssel der Anwendung: aus der Umgebung oder einmalig erzeugt und im Volume gespeichert
key=storage/app/.app_key
if [ -z "${APP_KEY:-}" ]; then
    if [ "$ROLE" = "web" ] && [ ! -s "$key" ]; then
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key")
        chown www-data:www-data "$key"
        echo "[intranet] Neuer Schlüssel APP_KEY erzeugt ($key)."
    fi
    i=0
    until [ -s "$key" ] && [ -r "$key" ]; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "[intranet] Schlüssel fehlt ($key)." >&2; exit 1; }
        sleep 2
    done
    APP_KEY="$(cat "$key")"
    export APP_KEY
fi

if [ "$ROLE" != "web" ]; then
    php artisan optimize --no-ansi > /dev/null
    exec "$@"
fi

# Löschregister: Schlüssel wie oben, die Datei selbst liegt in einem eigenen Volume (docs/BETRIEB.md)
erasure=storage/app/.erasure_key
if [ -z "${EDUKSX_ERASURE_KEY:-}" ]; then
    if [ "$ROLE" = "web" ] && [ ! -s "$erasure" ]; then
        (umask 077 && php -r 'echo base64_encode(sodium_crypto_secretbox_keygen());' > "$erasure")
        chown www-data:www-data "$erasure"
    fi
    i=0
    until [ -s "$erasure" ] && [ -r "$erasure" ]; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "[intranet] Schlüssel des Löschregisters fehlt ($erasure)." >&2; exit 1; }
        sleep 2
    done
    EDUKSX_ERASURE_KEY="$(cat "$erasure")"
    export EDUKSX_ERASURE_KEY
fi

# Laufender Stand für den Hinweis «Neue Version verfügbar» (gleiche Werte wie App\Support\AppVersion)
php artisan intranet:version-schreiben --no-ansi

if [ "${DB_CONNECTION:-sqlite}" = "pgsql" ]; then
    # Die Sicherung vor dem Update macht hier der Betrieb (pg_dump im Datenbank-Container)
    i=0
    until php -r '
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "db", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "intranet");
        try { new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable) { exit(1); }
    ' 2> /dev/null; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "[intranet] PostgreSQL nicht erreichbar (${DB_HOST:-db})." >&2; exit 1; }
        sleep 2
    done
elif [ -s "$DB_DATABASE" ]; then
    # Ohne Sicherung kein Update
    php docker/sicherung.php "$DB_DATABASE" storage/app/backups
else
    touch "$DB_DATABASE"
fi

php artisan optimize --no-ansi > /dev/null
php artisan migrate --force --no-ansi
php artisan intranet:grundbestand --no-ansi

# Bereits Gelöschtes bleibt gelöscht, auch wenn eben eine Sicherung zurückgespielt wurde; ohne lesbares Register kein Start
php artisan eduksx:loeschregister --einrichten --no-ansi
php artisan eduksx:loeschregister --anwenden --no-ansi

chown -R www-data:www-data storage bootstrap/cache "$EDUKSX_ERASURE_PATH"

exec "$@"
