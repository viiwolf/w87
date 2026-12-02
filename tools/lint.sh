#!/usr/bin/env bash
# PHP syntax check of every PHP file in plugins/.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
fail=0
while IFS= read -r -d '' f; do php -l "$f" > /dev/null || fail=1; done < <(find "$ROOT/plugins" -name '*.php' -print0)
[ "$fail" = 0 ] && echo "PHP syntax: all files pass"
# Sona bundles the converter; the two copies must stay identical.
if ! diff -rq "$ROOT/plugins/w87-converter" "$ROOT/plugins/w87-sona/modules/converter" > /dev/null; then
	echo "Sona's bundled converter differs from plugins/w87-converter" >&2
	fail=1
else
	echo "Sona bundled converter: identical"
fi
exit "$fail"
