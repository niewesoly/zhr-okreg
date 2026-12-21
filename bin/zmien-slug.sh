#!/usr/bin/env bash
# Change of the product technical name (theme and plugin slug, text domain, PHP and constant prefixes, block namespace,
# binding source, patterns and their categories, update identifier) in the repository working copy.
# Usage: bin/zmien-slug.sh NOWY_SLUG          (lowercase letters, digits and hyphens, e.g. „harcerski-okreg”)
# WARNING: only BEFORE the first deployment. On a live site a slug change orphans template customizations made in the site
# editor and the district settings (different option name). The script does not commit — check `git status` and run the tests.
set -euo pipefail
cd "$(dirname "$0")/.."
new_slug=${1:-}
[[ "$new_slug" =~ ^[a-z][a-z0-9-]*[a-z0-9]$ ]] || { echo "Give a slug: lowercase letters, digits, hyphens (e.g. harcerski-okreg)"; exit 2; }
# shellcheck source=/dev/null
. ./zhr-okreg.conf 2>/dev/null || . ./*.conf
old_slug=$SLUG
[ "$new_slug" != "$old_slug" ] || { echo "That is the same slug."; exit 2; }
old_prefix=${old_slug//-/_}
new_prefix=${new_slug//-/_}
camel() { echo "$1" | sed -E 's/-([a-z0-9])/\U\1/g'; }
echo "Change: $old_slug → $new_slug (prefix $old_prefix → $new_prefix)"

# 1. Contents of text files (excluding .git, fonts and licenses).
git ls-files -co --exclude-standard | grep -vE '\.(woff2|png|jpg|webp|zip)$|LICENSE' | while read -r f; do
	[ -f "$f" ] || continue
	sed -i -e "s/${old_prefix^^}/${new_prefix^^}/g" -e "s/$old_prefix/$new_prefix/g" -e "s/$old_slug/$new_slug/g" \
		-e "s/$(camel "$old_slug")/$(camel "$new_slug")/g" "$f"
done
# 2. Directory and file names.
[ -d "theme/$old_slug" ] && git mv "theme/$old_slug" "theme/$new_slug" 2>/dev/null || mv "theme/$old_slug" "theme/$new_slug"
[ -d "plugin/$old_slug-ustawienia" ] && { git mv "plugin/$old_slug-ustawienia" "plugin/$new_slug-ustawienia" 2>/dev/null || mv "plugin/$old_slug-ustawienia" "plugin/$new_slug-ustawienia"; }
[ -f "plugin/$new_slug-ustawienia/$old_slug-ustawienia.php" ] && { git mv "plugin/$new_slug-ustawienia/$old_slug-ustawienia.php" "plugin/$new_slug-ustawienia/$new_slug-ustawienia.php" 2>/dev/null || mv "plugin/$new_slug-ustawienia/$old_slug-ustawienia.php" "plugin/$new_slug-ustawienia/$new_slug-ustawienia.php"; }
[ -f "$old_slug.conf" ] && { git mv "$old_slug.conf" "$new_slug.conf" 2>/dev/null || mv "$old_slug.conf" "$new_slug.conf"; }

# 3. Check: no trace of the old technical name.
if grep -rnIiE "$old_slug|$old_prefix|$(camel "$old_slug")" --exclude-dir=.git --exclude-dir=dist . ; then
	echo "ERROR: traces of the old name remain (above)."; exit 1
fi
find . -path ./.git -prune -o -iname "*$old_slug*" -print | grep . && { echo "ERROR: files with the old name"; exit 1; }
echo "OK: no traces of '$old_slug'. Next: php -l, PHPCS, WP-CLI tests on the new directories (theme/$new_slug, plugin/$new_slug-ustawienia)."
