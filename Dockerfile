FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libsqlite3-dev \
        python3 \
        python3-venv \
        supervisor \
    && docker-php-ext-install curl pdo_sqlite \
    && a2enmod rewrite \
    && a2dissite 000-default \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY backend/ /app/backend/
COPY frontend/ /app/frontend/
COPY deploy/apache-ports.conf.template /etc/apache2/ports.conf.template
COPY deploy/apache-site.conf.template /etc/apache2/sites-available/travel-planner.conf.template
COPY deploy/supervisord.conf /etc/supervisor/supervisord.conf
COPY deploy/container-entrypoint.sh /usr/local/bin/container-entrypoint

RUN python3 -m venv /opt/venv \
    && /opt/venv/bin/pip install --no-cache-dir -r /app/backend/requirements-api.txt \
    && chmod 755 /usr/local/bin/container-entrypoint

ENV PATH="/opt/venv/bin:${PATH}" \
    TRAVEL_API_BASE_URL="http://127.0.0.1:8000" \
    TRAVEL_AUTH_DB="/data/travel_planner_auth.sqlite" \
    TRAVEL_PLANS_DB_PATH="/data/travel_planner.db"

EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/container-entrypoint"]
