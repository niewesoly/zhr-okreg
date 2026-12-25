#!/usr/bin/env bash
# Release gates (bin/wydanie.sh) in a temporary copy with a stand-in for podman: no packages when the PHP container
# does not start or there is no pod for the WP-CLI tests; --bez-bramek still builds them.
# Usage: bin/testy/bramki.sh
set -euo pipefail
cd "$(dirname "$0")/../.."
copy=$(mktemp -d)
trap 'rm -rf "$copy"' EXIT
cp -r bin theme plugin zhr-okreg.conf README.md CHANGELOG.md "$copy"
cd "$copy"
echo x > list
printf '#!/bin/sh\n' > bin/testy/wyciek.sh # The leak check needs the git history; it is not tested here.
mkdir stub
export PATH="$PWD/stub:$PATH" ZHR_LISTA_ZAKAZANYCH="$PWD/list"
unset ZHR_TEST_POD
n=0
release() { # podman_stub_body expected(stop|build) label [flag]
	printf '#!/bin/sh\n%s\n' "$1" > stub/podman
	chmod +x stub/podman
	rm -rf dist
	if bin/wydanie.sh ${4:+"$4"} > log 2>&1; then result=build; else result=stop; fi
	if [ "$result" != "$2" ] || { [ "$2" = stop ] && [ -e dist ]; }; then
		echo "FAIL: $3 ($result)"
		tail -5 log
		exit 1
	fi
	n=$((n + 1))
}
release 'case "$*" in *"php -l"*) exit 125;; esac' stop 'the PHP container does not start'
release 'case "$*" in "pod exists"*) exit 1;; esac' stop 'no pod for the WP-CLI tests'
grep -q ZHR_TEST_POD log || { echo 'FAIL: the message names ZHR_TEST_POD'; exit 1; }
release 'exit 125' build '--bez-bramek' --bez-bramek
echo "OK $n"
