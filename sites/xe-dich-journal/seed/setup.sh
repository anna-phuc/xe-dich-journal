#!/usr/bin/env bash
# Configure Xê Dịch Journal on the local site. Idempotent: every step checks the current
# state first and only changes what differs. Nothing is deleted.
# Usage (from anywhere): bash sites/xe-dich-journal/seed/setup.sh
set -euo pipefail

SLUG="xe-dich-journal"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# set_opt <name> <value>: update an option only when it differs.
set_opt() {
  local current
  current="$(wp option get "$1" 2>/dev/null || true)"
  if [ "$current" != "$2" ]; then
    wp option update "$1" "$2" --quiet
    echo "• option $1 = '$2'"
  fi
}

# add_opt <name> <value>: create an option that does not exist yet (an existing value is handled by set_opt).
add_opt() {
  if ! wp option get "$1" >/dev/null 2>&1; then
    wp option add "$1" "$2" --quiet
    echo "• option $1 added = '$2'"
  else
    set_opt "$1" "$2"
  fi
}

# set_const <NAME> <raw value>: make sure a wp-config.php constant has the expected value.
set_const() {
  local current
  current="$(wp config get "$1" --type=constant 2>/dev/null || true)"
  if [ "$current" != "$3" ]; then
    wp config set "$1" "$2" --raw --type=constant --quiet
    echo "• wp-config $1 = $2"
  fi
}

# draft_by_slug <post_type> <slug>: move a default sample item to draft (never delete).
draft_by_slug() {
  local id
  id="$(wp post list --post_type="$1" --name="$2" --post_status=publish --format=ids)"
  if [ -n "$id" ]; then
    wp post update "$id" --post_status=draft --quiet
    echo "• $1 '$2' (#$id) -> draft"
  fi
}

echo "== Xê Dịch Journal setup =="

# 1) Parent theme + child theme
wp theme is-installed generatepress || wp theme install generatepress
[ "$(wp theme list --status=active --field=name --skip-update-check)" = "xdj-child" ] || wp theme activate xdj-child

# 2) Plugins: own data plugin only.
#    CR-01.4: comments are switched off, so Antispam Bee (installed by T01) is no longer needed.
#    It is deactivated when present, never deleted, and not installed on a fresh site.
wp plugin is-active xdj-core || wp plugin activate xdj-core
if wp plugin is-active antispam-bee 2>/dev/null; then
  wp plugin deactivate antispam-bee --quiet
  echo "• plugin antispam-bee deactivated (kept installed)"
fi

# 2b) CR-02: the four allowed free plugins (plan/cross-site-requirements.md §7): backup, 2FA, login limits, cache.
#     Local-safe settings: no remote storage, no e-mail, no account, no Premium / cloud app.
#     UpdraftPlus options are set BEFORE activation so the onboarding wizard is not started.
set_opt updraft_interval "manual"           # no scheduled backups (manual only)
set_opt updraft_interval_database "manual"
set_opt updraft_retain "2"
set_opt updraft_retain_db "2"
set_opt updraft_service "none"              # local storage only (wp-content/updraft)
add_opt updraft_email ""                    # no backup report e-mails
for p in updraftplus two-factor limit-login-attempts-reloaded wp-super-cache; do
  wp plugin is-installed "$p" || wp plugin install "$p"   # fresh site only; never reinstalls
  if ! wp plugin is-active "$p"; then
    wp plugin activate "$p" --quiet
    echo "• plugin $p activated"
  fi
done
#     Limit Login Attempts Reloaded: local app (no cloud), default thresholds, log only – no lockout or digest e-mails.
set_opt limit_login_active_app "local"
set_opt limit_login_lockout_notify "log"
set_opt limit_login_digest_daily "0"
set_opt limit_login_digest_weekly "0"
set_opt limit_login_digest_monthly "0"
#     Two Factor: nothing to set. No user has a provider, so nobody is forced into 2FA (QC logs in normally).
#     WP Super Cache keeps its settings in wp-content/wp-cache-config.php, so a PHP file configures it.
wp eval-file "$ROOT/sites/$SLUG/seed/plugins-config.php"

# 3) Language, time, site identity
if [ "$(wp eval 'echo get_locale();')" != "en_US" ]; then
  wp site switch-language en_US
fi
set_opt WPLANG ""
set_opt timezone_string "Asia/Ho_Chi_Minh"
set_opt date_format "F j, Y"
set_opt time_format "g:i a"
set_opt start_of_week "1"
set_opt blogname "Xê Dịch Journal"
set_opt blogdescription "Slow travel stories from Vietnam and beyond"

# 4) Users: no public registration
set_opt users_can_register "0"
set_opt default_role "subscriber"

# 4b) Discussion (CR-01.4): no comments or pings on new content (xdj-core also forces them closed).
set_opt default_comment_status "closed"
set_opt default_ping_status "closed"
set_opt default_pingback_flag "0"

# 5) Permalinks /%postname%/ (+ rebuild rules so the Destination CPT routes resolve)
if [ "$(wp option get permalink_structure)" != "/%postname%/" ]; then
  wp rewrite structure '/%postname%/' --quiet
  echo "• permalink_structure = /%postname%/"
fi
wp rewrite flush --quiet

# 6) Default sample content -> draft (kept, not deleted)
draft_by_slug post hello-world
draft_by_slug page sample-page

# 7) wp-config hardening/debug flags (value as printed by `wp config get`)
set_const DISALLOW_FILE_EDIT true 1
set_const WP_DEBUG true 1
set_const WP_DEBUG_LOG true 1
set_const WP_DEBUG_DISPLAY false ""

echo "✓ Setup done: $(wp option get home)"
