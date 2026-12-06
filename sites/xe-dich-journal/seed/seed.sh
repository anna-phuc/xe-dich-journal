#!/usr/bin/env bash
# Seed content for Xê Dịch Journal. Idempotent: regions/terms are matched by slug, users by login,
# images/posts/destinations/pages by the meta `xdj_seed_key`; only missing items are created.
# Nothing is deleted. Set XDJ_SEED_UPDATE=1 to refresh already-seeded items from seed/content/.
# Usage (from anywhere): bash sites/xe-dich-journal/seed/seed.sh
# Requires: seed/setup.sh has run (xdj-core active).
set -euo pipefail

SLUG="xe-dich-journal"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
SEED_DIR="$ROOT/sites/$SLUG/seed"
UPDATE=""
[ "${XDJ_SEED_UPDATE:-0}" = "1" ] && UPDATE="update"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# ensure_term <taxonomy> <slug> <name> <description>
ensure_term() {
  local id
  id="$(wp term list "$1" --slug="$2" --hide_empty=0 --field=term_id)"
  if [ -z "$id" ]; then
    id="$(wp term create "$1" "$3" --slug="$2" --description="$4" --porcelain)"
    echo "• $1 '$3' created (#$id)"
  fi
}

# ensure_image <file> <alt> <caption>: import seed/images/<file> once (key img-<name>), owned by a fictional author.
ensure_image() {
  local key="img-${1%.*}" id
  id="$(wp post list --post_type=attachment --post_status=inherit,private,trash --meta_key=xdj_seed_key --meta_value="$key" --format=ids)"
  if [ -z "$id" ]; then
    id="$(wp media import "$SEED_DIR/images/$1" --title="$2" --alt="$2" --caption="$3" --user=daniel.ward --porcelain)"
    wp post meta update "$id" xdj_seed_key "$key" --quiet
    echo "• image $1 imported (#$id)"
  fi
}

echo "== Xê Dịch Journal seed =="

wp plugin is-active xdj-core || { echo "xdj-core is not active – run seed/setup.sh first" >&2; exit 1; }

# 1) Regions (taxonomy `region`, used by destinations)
ensure_term region northern-vietnam "Northern Vietnam" "Hanoi, the karst bays and the rice-terrace mountains of the far north."
ensure_term region central-vietnam "Central Vietnam" "Imperial Hue, lantern-lit Hoi An and the beaches around Da Nang."
ensure_term region southern-vietnam "Southern Vietnam" "Ho Chi Minh City and the rivers and orchards of the Mekong Delta."
ensure_term region beyond-vietnam "Beyond Vietnam" "Gentle detours across the border into Laos and Cambodia."

# 2) Authors (role author), categories, tags – seed/content/site.json
wp eval-file "$SEED_DIR/seed.php" base "$SEED_DIR/content" $UPDATE

# 3) Images (seed/images, credits in README.md) – seed/content/images.txt
while IFS='|' read -r file alt caption; do
  case "$file" in ''|'#'*) continue ;; esac
  ensure_image "$file" "$alt" "$caption"
done < "$SEED_DIR/content/images.txt"

# 4) Destinations, posts, pages, front page / posts page, menus – seed/content/*
wp eval-file "$SEED_DIR/seed.php" content "$SEED_DIR/content" $UPDATE

echo "✓ Seed done"
