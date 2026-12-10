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
exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
