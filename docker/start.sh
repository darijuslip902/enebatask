#!/bin/sh
# Container start: listen on the port the host gives us (Render sets $PORT),
# run database migrations + seed (safe to repeat), then start Apache.
set -e
PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Free databases (Neon) may need a few seconds to wake up, so retry a few times.
for attempt in 1 2 3 4 5; do
  if php /var/www/html/bin/setup-db.php; then break; fi
  echo "Database not ready (attempt ${attempt}/5), retrying in 5 s..."
  sleep 5
done

exec apache2-foreground
