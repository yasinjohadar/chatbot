#!/bin/sh
# Runs after serversideup's Laravel automations (migrations, caches).
# Only in the container that has AUTORUN_ENABLED=true (the `app` web service),
# so Horizon / scheduler / one-off commands never seed.
# NOTE: this file is sourced by the entrypoint — never call `exit` here.

if [ "${AUTORUN_ENABLED:-false}" = "true" ] && [ "${AUTORUN_PRODUCTION_SEED:-true}" = "true" ]; then
    echo "🌱 Running ProductionSeeder (idempotent: permissions, admin account, AI defaults)..."
    if php /var/www/html/artisan db:seed --class=ProductionSeeder --force --no-interaction; then
        echo "✅ ProductionSeeder finished."
    else
        echo "❌ ProductionSeeder failed — check the output above." >&2
        return 1
    fi
fi
