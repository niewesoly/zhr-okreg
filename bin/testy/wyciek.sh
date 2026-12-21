#!/usr/bin/env bash
# Leak test for data of another district: published site pages (WP sitemap) and repository files must not contain
# forbidden strings. The forbidden-strings list is kept OUTSIDE the repository (data of a specific district must not reach the product).
# Usage: bin/testy/wyciek.sh ADRES_WITRYNY PLIK_Z_CIĄGAMI   (file: one ERE per line, case-insensitive)
#         ADRES_WITRYNY „-” = repository and history only (release gate without a site).
# Exceptions (bin/testy/wyciek-dozwolone.txt, ŚCIEŻKA<TAB>ERE): in the given file — also in history — before searching only
# the given generic terms are removed (e.g. names of the 16 voivodeships); the rest of the file is checked normally.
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
filtruj() { # path; stdin → stdout without the allowed terms of this path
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
# History: tree of every commit, commit messages and all git database objects (also unreachable ones — gc before a release).
hist=0
wyklucz=()
while read -r d; do [ -n "$d" ] && wyklucz+=(":(exclude)$d"); done < <(dozwolone)
for c in $(git -C "$repo" rev-list --all); do # Files with exceptions are checked (with the filter) by the object pass below.
	t=$(git -C "$repo" grep -I -i -E -l -f "$lista" "$c" -- . ':(exclude)*LICENSE-OFL.txt' "${wyklucz[@]}" || true)
	if [ -n "$t" ]; then echo "WYCIEK w historii:"; echo "$t"; hist=$((hist + $(echo "$t" | wc -l))); fi
done
t=$(git -C "$repo" log --all --format='%H %B' | grep -ciEf "$lista" || true)
if [ "$t" -gt 0 ]; then echo "WYCIEK w opisach commitów: $t"; hist=$((hist + t)); fi
# Objects except the font license file (it contains author names not on the list, but the EREs may match by accident).
ofl=$(git -C "$repo" rev-parse -q --verify "HEAD:theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt" || true)
# Versions of files with exceptions (from every commit): checked separately after removing the allowed terms.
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
