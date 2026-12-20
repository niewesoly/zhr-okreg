#!/usr/bin/env bash
# Test wycieku danych innego okręgu: opublikowane strony witryny (mapa witryny WP) i pliki repozytorium nie mogą zawierać
# zakazanych ciągów. Lista ciągów jest trzymana POZA repozytorium (dane konkretnego okręgu nie mogą trafić do produktu).
# Użycie: bin/testy/wyciek.sh ADRES_WITRYNY PLIK_Z_CIĄGAMI   (plik: jedno wyrażenie ERE w linii, bez rozróżniania wielkości liter)
#         ADRES_WITRYNY „-” = tylko repozytorium i historia (bramka wydania bez witryny).
# Wyjątki (bin/testy/wyciek-dozwolone.txt, ŚCIEŻKA<TAB>ERE): w podanym pliku — także w historii — przed szukaniem usuwa
# się tylko podane ogólne terminy (np. nazwy 16 województw); reszta pliku jest sprawdzana normalnie.
set -euo pipefail
export LC_ALL=C.UTF-8
base=${1%/}
lista=$2
[ -s "$lista" ] || { echo "Brak listy zakazanych ciągów: $lista" >&2; exit 2; }
repo=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
dozw="$repo/bin/testy/wyciek-dozwolone.txt"
dozwolone() { [ -f "$dozw" ] && awk -F'\t' '!/^#/ && NF == 2 { print $1 }' "$dozw" | sort -u || true; }
filtruj() { # ścieżka; stdin → stdout bez dozwolonych terminów tej ścieżki
	local t
	t=$( [ -f "$dozw" ] && awk -F'\t' -v p="$1" '!/^#/ && NF == 2 && $1 == p { print $2 }' "$dozw" | paste -sd'|' || true)
	if [ -n "$t" ]; then sed -E "s/($t)//gI"; else cat; fi
}
loc() { grep -oE '<loc>[^<]+' | sed 's/<loc>//; s/&amp;/\&/g'; }
if [ "$base" = "-" ]; then
	: > "$tmp/wszystkie"
else
	curl -fsS "$base/wp-sitemap.xml" | loc > "$tmp/mapy"
	while read -r m; do curl -fsS "$m" | loc; done < "$tmp/mapy" > "$tmp/adresy"
	{ echo "$base/"; cat "$tmp/adresy"; } | sort -u > "$tmp/wszystkie"
fi
n=0
strony=0
while read -r u; do
	strony=$((strony + 1))
	if ! curl -fsS "$u" > "$tmp/s.html"; then echo "Błąd pobrania: $u"; n=$((n + 1)); continue; fi
	t=$(grep -ciEf "$lista" "$tmp/s.html" || true)
	if [ "$t" -gt 0 ]; then echo "WYCIEK $u ($t linii):"; grep -oiEf "$lista" "$tmp/s.html" | sort | uniq -c; n=$((n + t)); fi
done < "$tmp/wszystkie"
r=$(grep -rliEf "$lista" --exclude-dir=.git --exclude=LICENSE-OFL.txt "$repo" || true)
r=$(for f in $r; do rel=${f#"$repo"/}; if dozwolone | grep -qxF "$rel"; then if filtruj "$rel" < "$f" | grep -qiEf "$lista"; then echo "$f"; fi; else echo "$f"; fi; done)
if [ -n "$r" ]; then echo "WYCIEK w repozytorium:"; echo "$r"; n=$((n + $(echo "$r" | wc -l))); fi
# Historia: drzewo każdego commita, opisy commitów i wszystkie obiekty bazy git (także nieosiągalne — przed wydaniem gc).
hist=0
wyklucz=()
while read -r d; do [ -n "$d" ] && wyklucz+=(":(exclude)$d"); done < <(dozwolone)
for c in $(git -C "$repo" rev-list --all); do # Pliki z wyjątkami sprawdza (z filtrem) przebieg obiektów niżej.
	t=$(git -C "$repo" grep -I -i -E -l -f "$lista" "$c" -- . ':(exclude)*LICENSE-OFL.txt' "${wyklucz[@]}" || true)
	if [ -n "$t" ]; then echo "WYCIEK w historii:"; echo "$t"; hist=$((hist + $(echo "$t" | wc -l))); fi
done
t=$(git -C "$repo" log --all --format='%H %B' | grep -ciEf "$lista" || true)
if [ "$t" -gt 0 ]; then echo "WYCIEK w opisach commitów: $t"; hist=$((hist + t)); fi
# Obiekty bez pliku licencji czcionek (zawiera nazwy autorów spoza listy, ale ERE mogą trafić przypadkiem).
ofl=$(git -C "$repo" rev-parse -q --verify "HEAD:theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt" || true)
# Wersje plików z wyjątkami (z każdego commita): sprawdzane osobno po usunięciu dozwolonych terminów.
git -C "$repo" rev-list --objects --all | awk -v l="$(dozwolone | paste -sd' ')" 'BEGIN { n = split(l, a, " "); for (i = 1; i <= n; i++) ok[a[i]] = 1 } NF == 2 && ok[$2]' | sort -u > "$tmp/dozw-obiekty"
t=$(git -C "$repo" cat-file --batch-all-objects --batch-check='%(objectname) %(objecttype)' | awk '$2=="blob"||$2=="commit"{print $1}' | grep -v "^${ofl:-brak}$" | grep -v -x -F -f <(cut -d' ' -f1 "$tmp/dozw-obiekty"; echo brak) | git -C "$repo" cat-file --batch | grep -aciEf "$lista" || true)
while read -r sha sciezka; do
	[ -n "$sha" ] || continue
	if git -C "$repo" cat-file blob "$sha" | filtruj "$sciezka" | grep -qiEf "$lista"; then echo "WYCIEK w historii pliku z wyjątkami: $sciezka ($sha)"; t=$((t + 1)); fi
done < "$tmp/dozw-obiekty"
if [ "$t" -gt 0 ]; then echo "WYCIEK w obiektach git: $t (git reflog expire --expire=now --all && git gc --prune=now)"; hist=$((hist + t)); fi
n=$((n + hist))
echo "Commitów: $(git -C "$repo" rev-list --all | wc -l), trafień w historii: $hist"
echo "Stron: $strony, plików repozytorium sprawdzonych: $(git -C "$repo" ls-files | wc -l), trafień: $n"
[ "$n" -eq 0 ]
