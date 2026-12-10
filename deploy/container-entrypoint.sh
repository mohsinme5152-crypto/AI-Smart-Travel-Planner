#!/bin/sh
set -eu

port="${PORT:-8080}"
case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a positive integer." >&2
        exit 1
        ;;
esac

sed "s/__PORT__/${port}/g" /etc/apache2/ports.conf.template > /etc/apache2/ports.conf
sed "s/__PORT__/${port}/g" \
    /etc/apache2/sites-available/travel-planner.conf.template \
    > /etc/apache2/sites-available/travel-planner.conf
a2ensite travel-planner

mkdir -p /data
chown www-data:www-data /data
chmod 700 /data

auth_db="${TRAVEL_AUTH_DB:-/data/travel_planner_auth.sqlite}"
for file in "$auth_db" "$auth_db-wal" "$auth_db-shm"; do
    if [ -f "$file" ]; then
        chown www-data:www-data "$file"
        chmod 600 "$file"
    fi
done

exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
