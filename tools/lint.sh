#!/usr/bin/env bash
# PHP syntax check of every PHP file in plugins/.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
fail=0
while IFS= read -r -d '' f; do php -l "$f" > /dev/null || fail=1; done < <(find "$ROOT/plugins" -name '*.php' -print0)
[ "$fail" = 0 ] && echo "PHP syntax: all files pass"
exit "$fail"
