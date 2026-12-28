#!/usr/bin/env bash
# Build a production release ZIP for TrackRide.
#
# Usage: scripts/build-release.sh <version>   (e.g. 1.2.0 or v1.2.0)
#
# Output (in ./dist):
#   trackride-<version>.zip
#   trackride-<version>.zip.sha256
#   release-manifest.json
#
# The ZIP contains a production-ready tree: vendor/ (no-dev), prebuilt
# public/build assets, migrations and .env.example — but NOT .env, tests,
# node_modules or local storage contents. The production host needs only
# PHP + MySQL/MariaDB (see docs/installation.md).
set -euo pipefail

VERSION="${1:?usage: scripts/build-release.sh <version>}"
VERSION="${VERSION#v}"

if [[ ! "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+([-.][0-9A-Za-z.-]+)?$ ]]; then
    echo "Invalid version: $VERSION (expected e.g. 1.2.0)" >&2
    exit 1
fi

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
PKG="$STAGE/trackride-$VERSION"
ARCHIVE="trackride-$VERSION.zip"

echo "==> Staging trackride-$VERSION"
mkdir -p "$PKG"
rsync -a \
    --exclude '.git/' \
    --exclude 'vendor/' \
    --exclude 'node_modules/' \
    --exclude 'dist/' \
    --exclude '.env' \
    --exclude '.phpunit.cache/' \
    --exclude 'tests/' \
    --exclude 'assets/' \
    --exclude 'trackride-agent-brief.md' \
    --exclude '.DS_Store' \
    --exclude '.ai/' \
    --exclude 'public/build/' \
    --exclude 'public/hot' \
    --exclude 'bootstrap/cache/*.php' \
    --exclude 'storage/logs/*.log' \
    --exclude 'storage/framework/cache/data/*' \
    --exclude 'storage/framework/sessions/*' \
    --exclude 'storage/framework/views/*' \
    --exclude 'database/*.sqlite' \
    "$ROOT/" "$PKG/"

# Recreate runtime directories (contents were excluded above).
for dir in bootstrap/cache storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; do
    mkdir -p "$PKG/$dir"
    printf '*\n!.gitignore\n' > "$PKG/$dir/.gitignore"
done

# Belt-and-braces if the project root is ever web-accessible directly:
# the supported layout points the document root at public/, this deny-all
# protects the rest (mirrors the documented deployment requirement).
printf 'Require all denied\n' > "$PKG/.htaccess"

echo "==> Installing production Composer dependencies"
(cd "$PKG" && composer install --no-dev --optimize-autoloader --no-interaction)

echo "==> Building frontend assets"
(cd "$PKG" && npm ci --no-audit --no-fund && npm run build && rm -rf node_modules)

echo "==> Writing release manifest"
python3 - "$VERSION" "$PKG" <<'PY'
import json
import sys
from datetime import datetime, timezone

version, pkg = sys.argv[1], sys.argv[2]
manifest = {
    "version": version,
    "minimum_php": "8.3",
    "minimum_mysql": "MySQL 8.0+ or MariaDB 10.6+",
    "requires_migration": True,
    "archive": f"trackride-{version}.zip",
    "built_at": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ"),
}
with open(f"{pkg}/release-manifest.json", "w") as fh:
    json.dump(manifest, fh, indent=2)
    fh.write("\n")
PY

echo "==> Creating $ARCHIVE"
mkdir -p "$DIST"
python3 - "$STAGE" "$DIST/$ARCHIVE" "$VERSION" <<'PY'
import hashlib
import os
import sys
import zipfile

stage, archive_path, version = sys.argv[1], sys.argv[2], sys.argv[3]
top = f"trackride-{version}"
root = os.path.join(stage, top)

with zipfile.ZipFile(archive_path, "w", zipfile.ZIP_DEFLATED) as zf:
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames.sort()
        for filename in sorted(filenames):
            full = os.path.join(dirpath, filename)
            zf.write(full, arcname=os.path.relpath(full, stage))

digest = hashlib.sha256()
with open(archive_path, "rb") as fh:
    for chunk in iter(lambda: fh.read(1024 * 1024), b""):
        digest.update(chunk)

with open(archive_path + ".sha256", "w") as fh:
    fh.write(f"{digest.hexdigest()}  {os.path.basename(archive_path)}\n")
PY

cp "$PKG/release-manifest.json" "$DIST/release-manifest.json"

echo "==> Done:"
ls -lh "$DIST/$ARCHIVE" "$DIST/$ARCHIVE.sha256" "$DIST/release-manifest.json"
