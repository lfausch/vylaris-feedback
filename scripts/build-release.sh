#!/usr/bin/env bash
# Baut das Installationsarchiv: build/vylaris-feedback-<version>.zip (inkl. vendor und gebauten Assets).
set -euo pipefail
VERSION="${1:?Aufruf: build-release.sh <version>}"
[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-beta\.[0-9]+)?$ ]] || { echo "Ungültige Version: $VERSION" >&2; exit 1; }
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

git -C "$ROOT" archive HEAD | tar -x -C "$STAGE"
cd "$STAGE"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
npm ci --no-audit --no-fund
npm run build
find vendor -mindepth 3 -maxdepth 3 -name .git -exec rm -rf {} +
echo "$VERSION" > VERSION
rm -rf node_modules tests .github scripts phpunit.xml package.json package-lock.json vite.config.js resources/css resources/js
mkdir -p "$ROOT/build"
rm -f "$ROOT/build/vylaris-feedback-$VERSION.zip"
zip -qr "$ROOT/build/vylaris-feedback-$VERSION.zip" .
echo "$ROOT/build/vylaris-feedback-$VERSION.zip"
