#!/bin/sh
# Waits for the database setup.sh has installed, rebuilds Znuny's configuration, starts its
# daemon and serves Znuny with Apache.
set -e

# A command, e.g. "cat <file>", runs instead of Znuny.
if [ $# -gt 0 ]; then
    exec "$@"
fi

echo "Waiting for the database..."
attempt=0
until znuny-console Maint::Database::Check >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "The database did not answer in time." >&2
        exit 1
    fi
    sleep 3
done

znuny-console Maint::Config::Rebuild
znuny-console Maint::Cache::Delete
znuny-daemon start || true

exec apachectl -D FOREGROUND
