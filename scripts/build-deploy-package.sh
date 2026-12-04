#!/usr/bin/env bash
# Builds a production deploy package from the local Docker site:
#   deploy/6ft8-prod.sql        database, localhost URLs rewritten to the live domain,
#                               dev lead/email/event rows emptied (local DB untouched)
#   deploy/wp-content.zip       theme, 6ft8-core, Rank Math, Two-Factor, uploads
# Usage: scripts/build-deploy-package.sh [https://www.6ft8construction.com]
# deploy/ is gitignored: the SQL contains password hashes and site settings.
set -euo pipefail

DOMAIN="${1:-https://www.6ft8construction.com}"
LOCAL="http://localhost:8080"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/deploy"
cd "$ROOT"

if [ -e "$OUT/6ft8-prod.sql" ] || [ -e "$OUT/wp-content.zip" ]; then
	echo "deploy/ already has a package — remove it first (rm -rf deploy) to rebuild." >&2
	exit 1
fi
mkdir -p "$OUT"

echo "==> Exporting database ($LOCAL -> $DOMAIN)"
docker compose run --rm -T wpcli wp search-replace "$LOCAL" "$DOMAIN" \
	--all-tables --precise --export > "$OUT/6ft8-prod.sql" 2> "$OUT/.export.log"
# --export to STDOUT prints no "Success" line; check the dump itself. (Two
# "uninitialized class ActionScheduler_*" warnings from Rank Math's job queue
# are expected and harmless.)
TABLES=$(grep -c '^CREATE TABLE' "$OUT/6ft8-prod.sql" || true)
if [ "$TABLES" -lt 20 ]; then
	echo "Export looks incomplete ($TABLES tables):" >&2; cat "$OUT/.export.log" >&2; exit 1
fi
echo "    $TABLES tables exported"
rm -f "$OUT/.export.log"

# Dev test data must not reach production: empty the lead tables in the export.
cat >> "$OUT/6ft8-prod.sql" <<'SQL'

-- Production starts with no leads: drop development test data.
TRUNCATE TABLE `wp_cc_leads`;
TRUNCATE TABLE `wp_cc_lead_notes`;
TRUNCATE TABLE `wp_cc_lead_attachments`;
TRUNCATE TABLE `wp_cc_email_log`;
TRUNCATE TABLE `wp_cc_event_log`;
-- Cached data (Google reviews etc.) is rebuilt on the live server.
DELETE FROM `wp_options` WHERE `option_name` LIKE '\_transient\_%' OR `option_name` LIKE '\_site\_transient\_%';
SQL

LEFT=$(grep -c 'localhost:8080' "$OUT/6ft8-prod.sql" || true)
echo "    remaining 'localhost:8080' lines in export: $LEFT"

echo "==> Bundling wp-content"
STAGE="$(mktemp -d)"
mkdir -p "$STAGE/wp-content/themes" "$STAGE/wp-content/plugins"
cp -R wp-content/themes/6ft8-theme "$STAGE/wp-content/themes/"
for p in 6ft8-core seo-by-rank-math two-factor; do
	cp -R "wp-content/plugins/$p" "$STAGE/wp-content/plugins/"
done
docker compose cp wordpress:/var/www/html/wp-content/uploads "$STAGE/wp-content/uploads" >/dev/null
# Lead attachments are never shipped — keep only cc-private's protection files.
find "$STAGE/wp-content/uploads/cc-private" -mindepth 1 \
	! -name '.htaccess' ! -name 'index.php' -prune -exec rm -rf {} +
find "$STAGE" -name '.DS_Store' -delete
(cd "$STAGE" && zip -qr "$OUT/wp-content.zip" wp-content)
rm -rf "$STAGE"

ls -lh "$OUT"
