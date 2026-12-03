#!/bin/bash
# Build a WordPress.org-ready zip: auto-sri-v<version>.zip containing auto-sri/
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"

if [ -n "${1:-}" ]; then
  VERSION="$1"
else
  VERSION=$(grep -m 1 "Version:" "$ROOT/auto-sri.php" | sed 's/.*Version: *\([0-9.]*\).*/\1/')
  if [ -z "$VERSION" ]; then
    echo "Error: Could not detect version from auto-sri.php" >&2
    exit 1
  fi
fi

CONST=$(grep -m 1 "AUTO_SRI_VERSION" "$ROOT/auto-sri.php" | sed "s/.*'\([0-9.]*\)'.*/\1/")
STABLE=$(grep -m 1 "Stable tag:" "$ROOT/readme.txt" | sed 's/.*Stable tag: *//')
if [ "$VERSION" != "$CONST" ] || [ "$VERSION" != "$STABLE" ]; then
  echo "Error: version mismatch (header=$VERSION constant=$CONST stable=$STABLE)" >&2
  exit 1
fi

echo "Building zip for version: $VERSION"

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$STAGE/auto-sri"

rsync -a --delete \
  --exclude='tests/' \
  --exclude='vendor/' \
  --exclude='.git/' \
  --exclude='.github/' \
  --exclude='*.xml' \
  --exclude='*.xml.dist' \
  --exclude='*.cache' \
  --exclude='*.log' \
  --exclude='*.json' \
  --exclude='.DS_Store' \
  --exclude='.gitignore' \
  --exclude='assets/' \
  --exclude='wp-tests-config.php' \
  --exclude='zip.sh' \
  --exclude='composer.lock' \
  --exclude='release.sh' \
  --exclude='.*' \
  "$ROOT"/ "$STAGE/auto-sri/"

OUT="$ROOT/../auto-sri-v${VERSION}.zip"
rm -f "$OUT"
if command -v zip >/dev/null 2>&1; then
  (cd "$STAGE" && zip -qr "$OUT" auto-sri)
else
  python3 -c "import shutil,sys; shutil.make_archive(sys.argv[1][:-4], 'zip', sys.argv[2], 'auto-sri')" "$OUT" "$STAGE"
fi

echo "✓ Zip created: $OUT"
