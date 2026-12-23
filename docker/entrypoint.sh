#!/bin/bash

set -Eeo pipefail

# Set environment variables from docker secrets in /run/secrets/*
supportedSecrets=( "DB_PASSWORD"
                   "DATABASE_URL"
                   "APP_KEY"
                   "MAIL_PASSWORD"
                   "REDIS_PASSWORD"
                   "AWS_ACCESS_KEY_ID"
                   "AWS_SECRET_ACCESS_KEY"
                   "AWS_KEY"
                   "AWS_SECRET"
                   "LOCATION_IQ_API_KEY"
                   "WEATHERAPI_KEY"
                   "MAPBOX_API_KEY"
                  )

for secret in "${supportedSecrets[@]}"; do
    envFile="${secret}_FILE"
    if [ -n "${!envFile}" ] && [ -f "${!envFile}" ]; then
        val="$(< "${!envFile}")"
        export "${secret}"="$val"
        echo "${secret} environment variable was set by secret ${envFile}"
    fi
done

if expr "$1" : "apache" 1>/dev/null || [ "$1" = "php-fpm" ]; then

    ROOT=/var/www/html
    ARTISAN="php ${ROOT}/artisan"

    # Ensure storage directories are present and writable.
    # This also covers a persistent volume mounted on storage/.
    STORAGE=${ROOT}/storage
    mkdir -p ${STORAGE}/logs
    mkdir -p ${STORAGE}/app/public
    mkdir -p ${STORAGE}/framework/views
    mkdir -p ${STORAGE}/framework/cache
    mkdir -p ${STORAGE}/framework/sessions
    chown -R www-data:www-data ${STORAGE}
    chmod -R g+rw ${STORAGE}

    if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
        dbPath="${DB_DATABASE:-${STORAGE}/database.sqlite}"
        if [ ! -f "$dbPath" ]; then
            echo "Creating sqlite database at ${dbPath}."
            touch "$dbPath"
        fi
        chown www-data:www-data "$dbPath"
    fi

    # Never silently generate a key in production: encrypted data would
    # become unreadable after the next restart.
    if [ -z "${APP_KEY:-}" ]; then
        if [ "${APP_ENV:-production}" = "production" ]; then
            echo "ERROR: APP_KEY is not set."
            echo "Generate one with: php artisan key:generate --show"
            echo "then add it as an environment variable (Coolify -> Environment Variables)."
            exit 1
        fi

        ${ARTISAN} key:generate --no-interaction
        echo "APP_KEY generated. Save it for later usage."
    fi

    # Wait for the database to accept connections.
    ${ARTISAN} waitfordb

    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        # migrations, storage link and production caches
        ${ARTISAN} monica:setup --force --skip-docs
    else
        echo "Skipping migrations (RUN_MIGRATIONS=false)."
        ${ARTISAN} config:clear
    fi

    # Scheduler (one cron entry, run by busybox crond).
    if [ "${ENABLE_SCHEDULER:-true}" = "true" ]; then
        mkdir -p /var/spool/cron/crontabs
        echo '* * * * * php /var/www/html/artisan schedule:run -v' > /var/spool/cron/crontabs/www-data
        busybox crond -f -l 0 -L /proc/1/fd/1 &
    fi

    # Queue worker in the same container. Prefer a dedicated Coolify
    # background process in production; enabled here for simple installs.
    if [ "${ENABLE_QUEUE_WORKER:-false}" = "true" ]; then
        php /var/www/html/artisan queue:work --sleep=10 --timeout=0 --tries=3 --queue=high,default,low &
    fi

fi

exec "$@"
