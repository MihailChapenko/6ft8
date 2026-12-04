# 6ft8 Construction Website

A lead-generation and credibility WordPress site for 6ft8 Construction. Visitors browse services and completed
projects, read testimonials, and submit a quote request or contact message; leads are stored in MySQL, emailed to
staff, and managed from the WordPress dashboard.

**Current status:** Phases 0 through 5 are done — local environment, the `6ft8-core` plugin foundation, full lead
capture, the admin leads UI, every theme template, and content/SEO (Phase 5's content is intentionally
sample/demo data — see `CLAUDE.md`). Phase 6 (performance, security, accessibility) is underway: a cookie
consent banner, XML-RPC/security-headers/login-rate-limiting hardening, 2FA support, and an automated
accessibility audit (axe-core) fixed down to zero violations across every public page. The theme also has scroll and hover interaction effects (sticky header state, button/card hovers,
animated FAQ, scroll-reveal, stat counters) in plain CSS/JS, all respecting `prefers-reduced-motion`. See `CLAUDE.md` for the
full rundown, including what's deferred until a real production host exists (CDN, WAF, uptime monitoring). The
single source of truth for product behaviour is the spec:
[`construction_website_spec.md`](construction_website_spec.md).

## Prerequisites

The following tools must be installed on your machine before getting started:

- **Docker** and **Docker Compose** — runs the local WordPress + MySQL stack.
- **Composer** — installs PHPCS/WPCS for linting.
- **git**

## Local development setup

1. Clone the repository.

2. Create your local `.env` from the example:

   ```bash
   cp .env.example .env
   ```

   Then open `.env` and set real values for `DB_PASSWORD` and `DB_ROOT_PASSWORD` (any local-only value works —
   nothing here is production-facing):

   ```bash
   # Generate a random value for each:
   openssl rand -hex 16
   ```

3. Start the Docker services:

   ```bash
   docker compose up -d
   ```

   This runs MySQL 8.0 (utf8mb4) and WordPress on PHP 8.2/Apache. `wp-content/themes` and `wp-content/plugins` are
   bind-mounted from this repo, but WordPress core itself lives only in the Docker volume — it is never checked in.

4. Install WordPress (first run only — skip this once the `wp_core` volume already has an install):

   ```bash
   docker compose run --rm wpcli wp core install \
     --url="http://localhost:8080" \
     --title="6ft8 Construction" \
     --admin_user="admin" \
     --admin_password="<choose-a-password>" \
     --admin_email="you@example.com" \
     --skip-email

   docker compose run --rm wpcli wp rewrite structure '/%postname%/' --hard
   docker compose run --rm wpcli wp plugin activate 6ft8-core
   docker compose run --rm wpcli wp theme activate 6ft8-theme
   ```

   Install and activate the SEO plugin (not part of this repo — see `.gitignore` — so every fresh clone needs
   this once). **Installing via WP-CLI skips Rank Math's setup wizard, which is also where it normally sets the
   option that turns its frontend output on at all** — without the second command below, titles, meta
   description, Open Graph tags and JSON-LD schema silently never render, with no error anywhere:

   ```bash
   docker compose run --rm wpcli wp plugin install seo-by-rank-math --activate
   docker compose run --rm wpcli wp option add rank_math_registration_skip true
   ```

   Install the 2FA plugin (also not part of this repo, also needed once per fresh clone):

   ```bash
   docker compose run --rm wpcli wp plugin install two-factor --activate
   ```

5. Visit the site:

   - Front end: <http://localhost:8080/>
   - Admin: <http://localhost:8080/wp-admin/>

   The database is also reachable at `localhost:3307` (credentials in `.env`) if you want to point a GUI client at
   it.

## Running WP-CLI commands

Any WP-CLI command can be run the same way, against the running stack:

```bash
docker compose run --rm wpcli wp <command>
```

For example, to list registered post types:

```bash
docker compose run --rm wpcli wp post-type list --fields=name,public
```

## Linting

```bash
composer install

# Check the plugin and theme against WordPress Coding Standards:
./vendor/bin/phpcs --standard=phpcs.xml.dist

# Auto-fix what can be fixed automatically:
./vendor/bin/phpcbf --standard=phpcs.xml.dist
```

## Project structure

```
wp-content/
  plugins/
    6ft8-core/      # custom post types, taxonomies, custom fields, lead
                    # capture, admin screens, REST endpoints, scheduled tasks
  themes/
    6ft8-theme/     # block theme: theme.json, templates, parts, patterns
docker-compose.yml              # local WordPress + MySQL stack
phpcs.xml.dist                  # WordPress Coding Standards ruleset
construction_website_spec.md    # full project specification
```

See [`construction_website_spec.md`](construction_website_spec.md) §8 for the full plugin/theme file breakdown, and
§22–§24 for the phased execution plan.

## Deploying (GoDaddy cPanel)

`scripts/build-deploy-package.sh [https://www.6ft8construction.com]` builds `deploy/` (gitignored) from the running
local stack: `6ft8-prod.sql` (all tables, `http://localhost:8080` rewritten to the live URL, dev leads/logs and
transients emptied — the local DB is untouched) and `wp-content.zip` (theme, `6ft8-core`, Rank Math, Two-Factor,
uploads; `cc-private` ships only its protection files). On cPanel: PHP 8.2+, fresh WordPress core in
`public_html`, replace `wp-content` with the zip, `wp-config.php` with the new DB credentials, fresh salts,
`$table_prefix = 'wp_'`, `DISALLOW_FILE_EDIT` and `DISABLE_WP_CRON`, then import the SQL in phpMyAdmin. After
import: re-save Permalinks, add a 15-minute cron hitting `wp-cron.php`, configure SMTP (WP Mail SMTP), Turnstile
keys and the Google API key's restrictions (Maps Embed + Places API (New) — the reviews are fetched server-side),
confirm `uploads/cc-private/` returns 403, and keep the domain's MX records when switching DNS. The SQL contains the
admin password hash and API key — never commit or share it.

## Contributing

Run `./vendor/bin/phpcs --standard=phpcs.xml.dist` cleanly before committing plugin or theme changes. The
`.claude/agents/` and `.claude/commands/` directories define a Research → Design → Plan → Implement workflow for
larger changes.
