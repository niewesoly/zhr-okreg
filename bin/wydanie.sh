#!/usr/bin/env bash
# Wydanie motywu i wtyczki: wersja i nazwy z zhr-okreg.conf → nagłówki → bramki → dist/*.zip, SHA256SUMS, notka, manifest.
#
# Użycie: bin/wydanie.sh [--bez-bramek]
# Zmienne środowiska:
#   ZHR_LISTA_ZAKAZANYCH  plik z zakazanymi ciągami (dane konkretnego okręgu; trzymany POZA repozytorium) — wymagany do bramki wycieku
#   ZHR_URL_WYDAN         adres katalogu z paczkami w manifeście (domyślnie https://example.invalid/wydania)
#   ZHR_TEST_POD, ZHR_TEST_ENV, ZHR_TEST_MOUNTS  pod podman z WordPressem i montowaniami repozytorium — testy WP-CLI (opcjonalne)
# Niczego nie publikuje: wynik jest tylko w dist/.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=/dev/null
. ./zhr-okreg.conf
BRAMKI=1
[ "${1:-}" = "--bez-bramek" ] && BRAMKI=0
TEMA="theme/$SLUG"
WTYCZKA="plugin/$PLUGIN_SLUG"
echo "== Wydanie $NAME $VERSION"

# 1. Nagłówki wersji i identyfikator aktualizacji.
sed -i -E "s/^Version: .*/Version: $VERSION/; s#^Update URI: .*#Update URI: $UPDATE_URI#" "$TEMA/style.css"
sed -i -E "s/^( \* Version:\s+).*/\1$VERSION/; s#^( \* Update URI:\s+).*#\1$UPDATE_URI#" "$WTYCZKA/$PLUGIN_SLUG.php"
sed -i -E "s/^Wersja: .*/Wersja: $VERSION/" README.md
find "$WTYCZKA/blocks" -name '*.asset.php' -exec sed -i -E "s/'version'(\s*)=> '[^']*'/'version'\1=> '$VERSION'/" {} +

# 2. Bramki.
if [ "$BRAMKI" = 1 ]; then
	echo "-- php -l"
	podman run --rm -v "$PWD:/src:ro,z" docker.io/library/wordpress:cli-php8.3 sh -c 'find /src/theme /src/plugin /src/bin -name "*.php" -print0 | xargs -0 -n1 php -l | grep -v "^No syntax errors"' && { echo "BŁĄD: php -l"; exit 1; } || true
	echo "-- PHPCS WordPress-Extra"
	podman run --rm -v zhr-phpcs:/tools -v "$PWD:/src:ro,z" docker.io/library/composer:2 /tools/vendor/bin/phpcs --standard=WordPress-Extra --extensions=php -q /src/theme /src/plugin /src/bin
	echo "-- wyciek (repozytorium z historią)"
	[ -s "${ZHR_LISTA_ZAKAZANYCH:-}" ] || { echo "BŁĄD: ustaw ZHR_LISTA_ZAKAZANYCH (plik spoza repozytorium)"; exit 1; }
	bin/testy/wyciek.sh - "$ZHR_LISTA_ZAKAZANYCH" | tail -2
	if [ -n "${ZHR_TEST_POD:-}" ] && podman pod exists "$ZHR_TEST_POD"; then
		echo "-- testy WP-CLI ($ZHR_TEST_POD)"
		for t in test-ustawienia test-bloki test-jednostki test-strony; do
			# shellcheck disable=SC2086
			podman run --rm --pod "$ZHR_TEST_POD" --env-file "$ZHR_TEST_ENV" $ZHR_TEST_MOUNTS -v "$PWD/bin:/bin-zo:ro,z" docker.io/library/wordpress:cli-php8.3 wp eval-file "/bin-zo/testy/$t.php" 2>&1 | grep -E '^(Success|Error)' | tee /dev/stderr | grep -q '^Success' || { echo "BŁĄD: $t"; exit 1; }
		done
	else
		echo "-- testy WP-CLI pominięte (brak ZHR_TEST_POD)"
	fi
fi

# 3. Paczki (powtarzalne: posortowane pliki, stała data; bez plików ukrytych).
rm -rf dist && mkdir -p dist
paczka() { # katalog_nadrzędny nazwa_katalogu plik_zip
	python3 -I - "$1" "$2" "$3" <<'PY'
import os, sys, zipfile
baza, nazwa, cel = sys.argv[1], sys.argv[2], sys.argv[3]
pliki = sorted(os.path.join(d, f) for d, _, fs in os.walk(os.path.join(baza, nazwa)) for f in fs if not f.startswith('.'))
with zipfile.ZipFile(cel, 'w', zipfile.ZIP_DEFLATED) as z:
    for p in pliki:
        i = zipfile.ZipInfo(os.path.relpath(p, baza), (2026, 1, 1, 0, 0, 0)); i.compress_type = zipfile.ZIP_DEFLATED; i.external_attr = 0o644 << 16
        z.writestr(i, open(p, 'rb').read())
PY
}
paczka theme "$SLUG" "dist/$SLUG-$VERSION.zip"
paczka plugin "$PLUGIN_SLUG" "dist/$PLUGIN_SLUG-$VERSION.zip"
(cd dist && sha256sum ./*.zip > SHA256SUMS)

# 4. Notka wydania (sekcja „Nieopublikowane” z CHANGELOG) i manifest aktualizacji.
{
	echo "# $NAME $VERSION"
	echo
	# Sekcja tej wersji z CHANGELOG, a gdy jej nie ma — „Nieopublikowane”.
	if grep -q "^## \[$VERSION\]" CHANGELOG.md; then
		awk -v v="## [$VERSION]" 'index($0, v) == 1 {f=1; next} /^## \[/{f=0} f' CHANGELOG.md
	else
		awk '/^## \[Nieopublikowane\]/{f=1;next} /^## \[/{f=0} f' CHANGELOG.md
	fi
	echo
	echo "## Sumy SHA-256"
	echo '```'
	cat dist/SHA256SUMS
	echo '```'
} > "dist/NOTKA-$VERSION.md"
URL=${ZHR_URL_WYDAN:-https://example.invalid/wydania}
cat > dist/manifest.json <<JSON
{"wersja":"$VERSION","wymaga_wp":"7.2","testowano_wp":"7.2","wymaga_php":"8.3","notka":"$URL/NOTKA-$VERSION.md","motyw":{"paczka":"$URL/$SLUG-$VERSION.zip"},"wtyczka":{"paczka":"$URL/$PLUGIN_SLUG-$VERSION.zip"}}
JSON
ls -l dist
echo "== Gotowe (nic nie opublikowano)."
