#!/usr/bin/env bash
# Theme and plugin release: version and names from zhr-okreg.conf → headers → gates → dist/*.zip, SHA256SUMS, note, manifest.
#
# Usage: bin/wydanie.sh [--bez-bramek]
# Environment variables:
#   ZHR_LISTA_ZAKAZANYCH  file with forbidden strings (data of a specific district; kept OUTSIDE the repository) — required for the leak gate
#   ZHR_URL_WYDAN         URL of the package directory in the manifest (default https://example.invalid/wydania)
#   ZHR_TEST_POD, ZHR_TEST_ENV, ZHR_TEST_MOUNTS  podman pod with WordPress and repository mounts — required for the WP-CLI tests
# Publishes nothing: the output is only in dist/.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=/dev/null
. ./zhr-okreg.conf
GATES=1
[ "${1:-}" = "--bez-bramek" ] && GATES=0
THEME_DIR="theme/$SLUG"
PLUGIN_DIR="plugin/$PLUGIN_SLUG"
echo "== Release $NAME $VERSION"

# 1. Version headers and update identifier.
sed -i -E "s/^Version: .*/Version: $VERSION/; s#^Update URI: .*#Update URI: $UPDATE_URI#" "$THEME_DIR/style.css"
sed -i -E "s/^( \* Version:\s+).*/\1$VERSION/; s#^( \* Update URI:\s+).*#\1$UPDATE_URI#" "$PLUGIN_DIR/$PLUGIN_SLUG.php"
sed -i -E "s/^Version: .*/Version: $VERSION/" README.md
find "$PLUGIN_DIR/blocks" -name '*.asset.php' -exec sed -i -E "s/'version'(\s*)=> '[^']*'/'version'\1=> '$VERSION'/" {} +

# 2. Gates.
if [ "$GATES" = 1 ]; then
	echo "-- php -l"
	podman run --rm -v "$PWD:/src:ro,z" docker.io/library/wordpress:cli-php8.3 sh -c 'find /src/theme /src/plugin /src/bin -name "*.php" -print0 | xargs -0 -n1 php -l > /dev/null' || { echo "ERROR: php -l"; exit 1; }
	echo "-- PHPCS WordPress-Extra"
	podman run --rm -v zhr-phpcs:/tools -v "$PWD:/src:ro,z" docker.io/library/composer:2 /tools/vendor/bin/phpcs --standard=WordPress-Extra --extensions=php -q /src/theme /src/plugin /src/bin
	echo "-- leak check (repository with history)"
	[ -s "${ZHR_LISTA_ZAKAZANYCH:-}" ] || { echo "ERROR: set ZHR_LISTA_ZAKAZANYCH (a file outside the repository)"; exit 1; }
	bin/testy/wyciek.sh - "$ZHR_LISTA_ZAKAZANYCH" | tail -2
	echo "-- editor panel test"
	node bin/testy/okruszki.mjs
	echo "-- WP-CLI tests"
	{ [ -n "${ZHR_TEST_POD:-}" ] && podman pod exists "$ZHR_TEST_POD"; } || { echo "ERROR: set ZHR_TEST_POD (a running pod with WordPress)"; exit 1; }
	for t in test-ustawienia test-bloki test-jednostki test-kalendarz test-compat test-strony; do
		# shellcheck disable=SC2086
		podman run --rm --pod "$ZHR_TEST_POD" --env-file "$ZHR_TEST_ENV" $ZHR_TEST_MOUNTS -v "$PWD/bin:/bin-zo:ro,z" docker.io/library/wordpress:cli-php8.3 wp eval-file "/bin-zo/testy/$t.php" 2>&1 | grep -E '^(Success|Error)' | tee /dev/stderr | grep -q '^Success' || { echo "ERROR: $t"; exit 1; }
	done
fi

# 3. Packages (reproducible: sorted files, fixed date; no hidden files).
rm -rf dist && mkdir -p dist
make_zip() { # parent_directory directory_name zip_file
	python3 -I - "$1" "$2" "$3" <<'PY'
import os, sys, zipfile
base, name, target = sys.argv[1], sys.argv[2], sys.argv[3]
files = sorted(os.path.join(d, f) for d, _, fs in os.walk(os.path.join(base, name)) for f in fs if not f.startswith('.'))
with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED) as z:
    for p in files:
        i = zipfile.ZipInfo(os.path.relpath(p, base), (2026, 1, 1, 0, 0, 0)); i.compress_type = zipfile.ZIP_DEFLATED; i.external_attr = 0o644 << 16
        z.writestr(i, open(p, 'rb').read())
PY
}
make_zip theme "$SLUG" "dist/$SLUG-$VERSION.zip"
make_zip plugin "$PLUGIN_SLUG" "dist/$PLUGIN_SLUG-$VERSION.zip"
(cd dist && sha256sum ./*.zip > SHA256SUMS)

# 4. Release note (the „Nieopublikowane” section of CHANGELOG) and update manifest.
{
	echo "# $NAME $VERSION"
	echo
	# The section for this version from CHANGELOG, or „Nieopublikowane” when there is none.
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
echo "== Done (nothing published)."
