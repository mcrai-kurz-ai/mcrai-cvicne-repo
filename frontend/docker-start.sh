#!/bin/sh
# Spouští se v kontejneru frontend (viz docker-compose.yml).
# Závislosti se instalují znovu jen tehdy, když se změnil package-lock.json.
set -e

hash=$(md5sum package-lock.json | cut -d' ' -f1)
if [ ! -f node_modules/.lock-hash ] || [ "$(cat node_modules/.lock-hash)" != "$hash" ]; then
	npm ci --no-audit --no-fund
	echo "$hash" > node_modules/.lock-hash
fi

exec npx ng serve --host 0.0.0.0 --port 4200 --poll 2000 --proxy-config proxy.conf.js
