#!/usr/bin/env bash
# Reads the version from the main plugin file, checks that it matches everywhere,
# then commits, pushes and creates the GitHub release. Never modifies tracked files;
# it leaves the release ZIP (<slug>-<version>.zip, gitignored) in the parent folder.
# Usage: ./release.sh [--yes]
set -euo pipefail
cd "$(dirname "$0")"

SLUG="wp-plugin-load-time-profiler"
YES=0; [[ "${1:-}" == "--yes" ]] && YES=1

ver=$(grep -m1 -E '^\s*\* Version:' "$SLUG.php" | sed -E 's/.*Version:\s*//; s/\s+$//')
[[ "$ver" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Invalid version: '$ver'" >&2; exit 1; }

check() { # file, pattern
  grep -qE "$2" "$1" || { echo "Version $ver missing in $1" >&2; exit 1; }
}
check "$SLUG.php" "define\( 'PLP_VERSION', '$ver' \)"
check README.md   "^\*\*Version:\*\* $ver\$"
check "$SLUG.md"  "^\*\*Version:\*\* $ver\$"
for f in readme.txt readme-*.txt; do
  check "$f" "^Stable tag: $ver\$"
  check "$f" "^= $ver =\$"
done

echo "Release v$ver"
if [[ $YES -ne 1 ]]; then read -r -p "Continue? [y/N] " a; [[ "$a" =~ ^[yYjJ]$ ]] || exit 1; fi

git add -A
git diff --cached --quiet || git commit -m "Version $ver"
git push origin main

tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
git archive --format=zip --prefix="$SLUG/" -o "$tmp/$SLUG.zip" HEAD
cp "$tmp/$SLUG.zip" "../$SLUG-$ver.zip" # local copy in parent folder (project folder), *.zip is gitignored
gh release create "v$ver" "$tmp/$SLUG.zip" --title "v$ver" --notes "Version $ver – see readme.txt (changelog)"
echo "Done: v$ver (local ZIP: ../$SLUG-$ver.zip)"
