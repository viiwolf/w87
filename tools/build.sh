#!/usr/bin/env bash
# Builds installable zips for every plugin in plugins/ and theme in themes/ into dist/.
# Development files (tests, tool configs) are left out. Zips are reproducible:
# files are sorted and timestamps fixed, so the same source gives the same zip.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
rm -rf "$DIST"; mkdir -p "$DIST"
EXCLUDE='^(tests/|phpunit\.xml\.dist$|phpcs\.xml\.dist$|\.)|(^|/)\.gitkeep$'
for dir in "$ROOT"/plugins/*/ "$ROOT"/themes/*/; do
  [ -d "$dir" ] || continue
  slug="$(basename "$dir")"
  if [ -f "$dir/style.css" ] && grep -q -m1 '^Theme Name:' "$dir/style.css"; then
    version="$(grep -m1 -E '^Version:' "$dir/style.css" | sed -E 's/.*Version:[[:space:]]*//')"
  else
    main="$(grep -l -m1 '^ \* Plugin Name:' "$dir"*.php | head -1)"
    version="$(grep -m1 -E '^ \* Version:' "$main" | sed -E 's/.*Version:[[:space:]]*//')"
  fi
  stage="$(mktemp -d)"
  (cd "$dir" && find . -type f | sed 's#^\./##' | grep -Ev "$EXCLUDE" | sort) > "$stage/list"
  mkdir -p "$stage/$slug"
  while read -r f; do mkdir -p "$stage/$slug/$(dirname "$f")"; cp "$dir$f" "$stage/$slug/$f"; done < "$stage/list"
  (cd "$dir" && find . -mindepth 1 -type d | sed "s#^\./##" | { grep -Ev "^tests" || true; } ) | while read -r d; do mkdir -p "$stage/$slug/$d"; done
  find "$stage/$slug" -exec touch -h -d '2026-01-01T00:00:00Z' {} +
  (cd "$stage" && find "$slug" -print | sort | zip -q -X -@ "$DIST/$slug-$version.zip")
  rm -rf "$stage"
  (cd "$DIST" && sha256sum "$slug-$version.zip" >> SHA256SUMS)
  echo "built $slug-$version.zip"
done
