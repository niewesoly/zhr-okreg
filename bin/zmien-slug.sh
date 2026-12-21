#!/usr/bin/env bash
# Change of the product technical name (theme and plugin slug, text domain, PHP and constant prefixes, block namespace,
# binding source, patterns and their categories, update identifier) in the repository working copy.
# Usage: bin/zmien-slug.sh NOWY_SLUG          (lowercase letters, digits and hyphens, e.g. „harcerski-okreg”)
# WARNING: only BEFORE the first deployment. On a live site a slug change orphans template customizations made in the site
# editor and the district settings (different option name). The script does not commit — check `git status` and run the tests.
set -euo pipefail
cd "$(dirname "$0")/.."
nowy=${1:-}
[[ "$nowy" =~ ^[a-z][a-z0-9-]*[a-z0-9]$ ]] || { echo "Give a slug: lowercase letters, digits, hyphens (e.g. harcerski-okreg)"; exit 2; }
# shellcheck source=/dev/null
. ./zhr-okreg.conf 2>/dev/null || . ./*.conf
stary=$SLUG
[ "$nowy" != "$stary" ] || { echo "That is the same slug."; exit 2; }
stary_pref=${stary//-/_}
nowy_pref=${nowy//-/_}
camel() { echo "$1" | sed -E 's/-([a-z0-9])/\U\1/g'; }
echo "Change: $stary → $nowy (prefix $stary_pref → $nowy_pref)"

# 1. Contents of text files (excluding .git, fonts and licenses).
git ls-files -co --exclude-standard | grep -vE '\.(woff2|png|jpg|webp|zip)$|LICENSE' | while read -r f; do
	[ -f "$f" ] || continue
	sed -i -e "s/${stary_pref^^}/${nowy_pref^^}/g" -e "s/$stary_pref/$nowy_pref/g" -e "s/$stary/$nowy/g" \
		-e "s/$(camel "$stary")/$(camel "$nowy")/g" "$f"
done
# 2. Directory and file names.
[ -d "theme/$stary" ] && git mv "theme/$stary" "theme/$nowy" 2>/dev/null || mv "theme/$stary" "theme/$nowy"
[ -d "plugin/$stary-ustawienia" ] && { git mv "plugin/$stary-ustawienia" "plugin/$nowy-ustawienia" 2>/dev/null || mv "plugin/$stary-ustawienia" "plugin/$nowy-ustawienia"; }
[ -f "plugin/$nowy-ustawienia/$stary-ustawienia.php" ] && { git mv "plugin/$nowy-ustawienia/$stary-ustawienia.php" "plugin/$nowy-ustawienia/$nowy-ustawienia.php" 2>/dev/null || mv "plugin/$nowy-ustawienia/$stary-ustawienia.php" "plugin/$nowy-ustawienia/$nowy-ustawienia.php"; }
[ -f "$stary.conf" ] && { git mv "$stary.conf" "$nowy.conf" 2>/dev/null || mv "$stary.conf" "$nowy.conf"; }

# 3. Check: no trace of the old technical name.
if grep -rnIiE "$stary|$stary_pref|$(camel "$stary")" --exclude-dir=.git --exclude-dir=dist . ; then
	echo "ERROR: traces of the old name remain (above)."; exit 1
fi
find . -path ./.git -prune -o -iname "*$stary*" -print | grep . && { echo "ERROR: files with the old name"; exit 1; }
echo "OK: no traces of '$stary'. Next: php -l, PHPCS, WP-CLI tests on the new directories (theme/$nowy, plugin/$nowy-ustawienia)."
