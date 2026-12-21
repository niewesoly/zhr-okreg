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
list_file=$2
[ -s "$list_file" ] || { echo "Missing forbidden-strings list: $list_file" >&2; exit 2; }
repo=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
allow_file="$repo/bin/testy/wyciek-dozwolone.txt"
allowed_paths() { [ -f "$allow_file" ] && awk -F'\t' '!/^#/ && NF == 2 { print $1 }' "$allow_file" | sort -u || true; }
filter_hits() { # path; stdin → stdout without the allowed terms of this path
	local t
	t=$( [ -f "$allow_file" ] && awk -F'\t' -v p="$1" '!/^#/ && NF == 2 && $1 == p { print $2 }' "$allow_file" | paste -sd'|' || true)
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
pages=0
while read -r u; do
	pages=$((pages + 1))
	if ! curl -fsS "$u" > "$tmp/s.html"; then echo "Fetch error: $u"; n=$((n + 1)); continue; fi
	t=$(grep -ciEf "$list_file" "$tmp/s.html" || true)
	if [ "$t" -gt 0 ]; then echo "LEAK $u ($t lines):"; grep -oiEf "$list_file" "$tmp/s.html" | sort | uniq -c; n=$((n + t)); fi
done < "$tmp/wszystkie"
r=$(grep -rliEf "$list_file" --exclude-dir=.git --exclude=LICENSE-OFL.txt "$repo" || true)
r=$(for f in $r; do rel=${f#"$repo"/}; if allowed_paths | grep -qxF "$rel"; then if filter_hits "$rel" < "$f" | grep -qiEf "$list_file"; then echo "$f"; fi; else echo "$f"; fi; done)
if [ -n "$r" ]; then echo "LEAK in the repository:"; echo "$r"; n=$((n + $(echo "$r" | wc -l))); fi
# History: tree of every commit, commit messages and all git database objects (also unreachable ones — gc before a release).
hist=0
exclude_args=()
while read -r d; do [ -n "$d" ] && exclude_args+=(":(exclude)$d"); done < <(allowed_paths)
for c in $(git -C "$repo" rev-list --all); do # Files with exceptions are checked (with the filter) by the object pass below.
	t=$(git -C "$repo" grep -I -i -E -l -f "$list_file" "$c" -- . ':(exclude)*LICENSE-OFL.txt' "${exclude_args[@]}" || true)
	if [ -n "$t" ]; then echo "LEAK in history:"; echo "$t"; hist=$((hist + $(echo "$t" | wc -l))); fi
done
t=$(git -C "$repo" log --all --format='%H %B' | grep -ciEf "$list_file" || true)
if [ "$t" -gt 0 ]; then echo "LEAK in commit messages: $t"; hist=$((hist + t)); fi
# Objects except the font license file (it contains author names not on the list, but the EREs may match by accident).
ofl=$(git -C "$repo" rev-parse -q --verify "HEAD:theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt" || true)
# Versions of files with exceptions (from every commit): checked separately after removing the allowed terms.
git -C "$repo" rev-list --objects --all | awk -v l="$(allowed_paths | paste -sd' ')" 'BEGIN { n = split(l, a, " "); for (i = 1; i <= n; i++) ok[a[i]] = 1 } NF == 2 && ok[$2]' | sort -u > "$tmp/dozw-obiekty"
t=$(git -C "$repo" cat-file --batch-all-objects --batch-check='%(objectname) %(objecttype)' | awk '$2=="blob"||$2=="commit"{print $1}' | grep -v "^${ofl:-brak}$" | grep -v -x -F -f <(cut -d' ' -f1 "$tmp/dozw-obiekty"; echo brak) | git -C "$repo" cat-file --batch | grep -aciEf "$list_file" || true)
while read -r sha file_path; do
	[ -n "$sha" ] || continue
	if git -C "$repo" cat-file blob "$sha" | filter_hits "$file_path" | grep -qiEf "$list_file"; then echo "LEAK in history of a file with exceptions: $file_path ($sha)"; t=$((t + 1)); fi
done < "$tmp/dozw-obiekty"
if [ "$t" -gt 0 ]; then echo "LEAK in git objects: $t (git reflog expire --expire=now --all && git gc --prune=now)"; hist=$((hist + t)); fi
n=$((n + hist))
echo "Commits: $(git -C "$repo" rev-list --all | wc -l), hits in history: $hist"
echo "Pages: $pages, repository files checked: $(git -C "$repo" ls-files | wc -l), hits: $n"
[ "$n" -eq 0 ]
