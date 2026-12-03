#!/usr/bin/env bash
set -euo pipefail
cd /workspaces/virtual-newsfluencer
new_env=0
if [ ! -f .env ]; then cp .example.env .env; new_env=1; fi
mkdir -p backend/bootstrap/cache backend/storage/framework/{cache/data,sessions,views} backend/storage/logs
composer install --working-dir=backend --no-interaction --prefer-dist
if [ "$new_env" -eq 1 ]; then (cd backend && php artisan key:generate --no-interaction); fi
npm ci --prefix frontend
npm ci --prefix backend
(cd backend && php artisan migrate --force --no-interaction)
(cd backend && exec php artisan serve --host=0.0.0.0 --port=8000) &
backend_pid=$!
(cd frontend && exec npm run dev -- --hostname 0.0.0.0 --port 3000) &
frontend_pid=$!
trap 'kill "$backend_pid" "$frontend_pid" 2>/dev/null || true' EXIT
wait -n "$backend_pid" "$frontend_pid"
