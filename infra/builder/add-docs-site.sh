#!/usr/bin/env bash
# Serve the Rowan Copy manual at docs.<domain> (docs.php in the app), with
# automatic HTTPS. Run once on the builder droplet; safe to run again:
#   sudo bash /var/www/rowancopy/infra/builder/add-docs-site.sh
# Needs a DNS A record for docs.<domain> pointing at this droplet.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Run with sudo." >&2; exit 1; }
APP_DIR=${APP_DIR:-/var/www/rowancopy}
CADDYFILE=/etc/caddy/Caddyfile
DOMAIN=${DOMAIN:-$(grep -oE '^[a-z0-9.-]+\.[a-z]{2,}[[:space:]]*\{' "$CADDYFILE" | grep -vE '^(www|docs)\.' | head -1 | tr -d ' {')}
SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | head -1)
[ -n "$DOMAIN" ] && [ -n "$SOCK" ] && [ -f "$APP_DIR/docs.php" ] || { echo "Couldn't find the domain ($DOMAIN), PHP ($SOCK) or $APP_DIR/docs.php." >&2; exit 1; }

if grep -q "^docs\.$DOMAIN {" "$CADDYFILE"; then
  echo "docs.$DOMAIN is already set up."
else
  cp "$CADDYFILE" "$CADDYFILE.bak.$(date +%s)"
  cat >> "$CADDYFILE" <<EOF

# The Rowan Copy manual (added by infra/builder/add-docs-site.sh).
docs.$DOMAIN {
	root * $APP_DIR
	encode gzip
	header -Server
	@page path_regexp page ^/([a-z0-9-]*)/?$
	handle @page {
		rewrite * /docs.php?p={re.page.1}
		php_fastcgi unix/$SOCK
	}
	handle {
		redir * https://docs.$DOMAIN/ 302
	}
}
EOF
fi
if caddy validate --config "$CADDYFILE" --adapter caddyfile >/dev/null 2>&1; then
  systemctl reload caddy
  echo "Done: https://docs.$DOMAIN (the certificate is issued on the first visit, within a minute)."
else
  echo "Caddy rejected the change; restoring the previous file." >&2
  latest=$(ls -t "$CADDYFILE".bak.* | head -1); cp "$latest" "$CADDYFILE"
  caddy validate --config "$CADDYFILE" --adapter caddyfile >&2 || true
  exit 1
fi
