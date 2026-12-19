#!/usr/bin/env bash
# Zmiana nazwy technicznej produktu (slug motywu, wtyczki, text domain, prefiksy PHP i stałych, przestrzeń nazw bloków,
# źródło powiązań, wzorce i ich kategorie, identyfikator aktualizacji) w kopii roboczej repozytorium.
# Użycie: bin/zmien-slug.sh NOWY_SLUG          (małe litery, cyfry i myślniki, np. „harcerski-okreg”)
# UWAGA: tylko PRZED pierwszym wdrożeniem. Na działającej stronie zmiana slugu osieroca dostosowania szablonów z edytora
# witryny i ustawienia okręgu (inna nazwa opcji). Skrypt nie robi commita — sprawdź `git status` i uruchom testy.
set -euo pipefail
cd "$(dirname "$0")/.."
nowy=${1:-}
[[ "$nowy" =~ ^[a-z][a-z0-9-]*[a-z0-9]$ ]] || { echo "Podaj slug: małe litery, cyfry, myślniki (np. harcerski-okreg)"; exit 2; }
# shellcheck source=/dev/null
. ./zhr-okreg.conf 2>/dev/null || . ./*.conf
stary=$SLUG
[ "$nowy" != "$stary" ] || { echo "To ten sam slug."; exit 2; }
stary_pref=${stary//-/_}
nowy_pref=${nowy//-/_}
camel() { echo "$1" | sed -E 's/-([a-z0-9])/\U\1/g'; }
echo "Zmiana: $stary → $nowy (prefiks $stary_pref → $nowy_pref)"

# 1. Treść plików tekstowych (bez .git, czcionek i licencji).
git ls-files -co --exclude-standard | grep -vE '\.(woff2|png|jpg|webp|zip)$|LICENSE' | while read -r f; do
	[ -f "$f" ] || continue
	sed -i -e "s/${stary_pref^^}/${nowy_pref^^}/g" -e "s/$stary_pref/$nowy_pref/g" -e "s/$stary/$nowy/g" \
		-e "s/$(camel "$stary")/$(camel "$nowy")/g" "$f"
done
# 2. Nazwy katalogów i plików.
[ -d "theme/$stary" ] && git mv "theme/$stary" "theme/$nowy" 2>/dev/null || mv "theme/$stary" "theme/$nowy"
[ -d "plugin/$stary-ustawienia" ] && { git mv "plugin/$stary-ustawienia" "plugin/$nowy-ustawienia" 2>/dev/null || mv "plugin/$stary-ustawienia" "plugin/$nowy-ustawienia"; }
[ -f "plugin/$nowy-ustawienia/$stary-ustawienia.php" ] && { git mv "plugin/$nowy-ustawienia/$stary-ustawienia.php" "plugin/$nowy-ustawienia/$nowy-ustawienia.php" 2>/dev/null || mv "plugin/$nowy-ustawienia/$stary-ustawienia.php" "plugin/$nowy-ustawienia/$nowy-ustawienia.php"; }
[ -f "$stary.conf" ] && { git mv "$stary.conf" "$nowy.conf" 2>/dev/null || mv "$stary.conf" "$nowy.conf"; }

# 3. Kontrola: żadnego śladu starej nazwy technicznej.
if grep -rnIiE "$stary|$stary_pref|$(camel "$stary")" --exclude-dir=.git --exclude-dir=dist . ; then
	echo "BŁĄD: zostały ślady starej nazwy (wyżej)."; exit 1
fi
find . -path ./.git -prune -o -iname "*$stary*" -print | grep . && { echo "BŁĄD: pliki ze starą nazwą"; exit 1; }
echo "OK: brak śladów „$stary”. Dalej: php -l, PHPCS, testy WP-CLI na nowych katalogach (theme/$nowy, plugin/$nowy-ustawienia)."
