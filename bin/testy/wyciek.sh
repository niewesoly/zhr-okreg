#!/usr/bin/env bash
# Test wycieku danych innego okręgu: opublikowane strony witryny (mapa witryny WP) i pliki repozytorium nie mogą zawierać
# zakazanych ciągów. Lista ciągów jest trzymana POZA repozytorium (dane konkretnego okręgu nie mogą trafić do produktu).
# Użycie: bin/testy/wyciek.sh ADRES_WITRYNY PLIK_Z_CIĄGAMI   (plik: jedno wyrażenie ERE w linii, bez rozróżniania wielkości liter)
set -euo pipefail
base=${1%/}
lista=$2
[ -s "$lista" ] || { echo "Brak listy zakazanych ciągów: $lista" >&2; exit 2; }
repo=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
loc() { grep -oE '<loc>[^<]+' | sed 's/<loc>//; s/&amp;/\&/g'; }
curl -fsS "$base/wp-sitemap.xml" | loc > "$tmp/mapy"
while read -r m; do curl -fsS "$m" | loc; done < "$tmp/mapy" > "$tmp/adresy"
{ echo "$base/"; cat "$tmp/adresy"; } | sort -u > "$tmp/wszystkie"
n=0
strony=0
while read -r u; do
	strony=$((strony + 1))
	if ! curl -fsS "$u" > "$tmp/s.html"; then echo "Błąd pobrania: $u"; n=$((n + 1)); continue; fi
	t=$(grep -ciEf "$lista" "$tmp/s.html" || true)
	if [ "$t" -gt 0 ]; then echo "WYCIEK $u ($t linii):"; grep -oiEf "$lista" "$tmp/s.html" | sort | uniq -c; n=$((n + t)); fi
done < "$tmp/wszystkie"
r=$(grep -rliEf "$lista" --exclude-dir=.git --exclude=LICENSE-OFL.txt "$repo" || true)
if [ -n "$r" ]; then echo "WYCIEK w repozytorium:"; echo "$r"; n=$((n + $(echo "$r" | wc -l))); fi
echo "Stron: $strony, plików repozytorium sprawdzonych: $(git -C "$repo" ls-files | wc -l), trafień: $n"
[ "$n" -eq 0 ]
