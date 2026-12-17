#!/usr/bin/env bash
# Wird von den Release-Workflows aufgerufen: release.sh <quelle> <ziel> <beta|stable>
set -euo pipefail
SOURCE="$1"; TARGET="$2"; CHANNEL="$3"
git config user.name "github-actions[bot]"
git config user.email "41898282+github-actions[bot]@users.noreply.github.com"
git fetch --tags origin

if git show-ref --verify --quiet "refs/remotes/origin/$TARGET"; then
    git checkout -B "$TARGET" "origin/$TARGET"
    git merge --no-edit "origin/$SOURCE"
else
    git checkout -B "$TARGET" "origin/$SOURCE"
fi

BASE="$(tr -d '[:space:]' < VERSION)"
if git rev-parse -q --verify "refs/tags/v$BASE" >/dev/null; then
    echo "v$BASE ist bereits veröffentlicht. Bitte VERSION auf canary erhöhen." >&2
    exit 1
fi
if [ "$CHANNEL" = beta ]; then
    LAST="$(git tag -l "v$BASE-beta.*" | sed "s/.*-beta\.//" | sort -n | tail -1)"
    VERSION="$BASE-beta.$(( ${LAST:-0} + 1 ))"
else
    VERSION="$BASE"
fi

./scripts/build-release.sh "$VERSION"
git push origin "$TARGET"
FLAGS=()
[ "$CHANNEL" = beta ] && FLAGS+=(--prerelease)
gh release create "v$VERSION" "build/vylaris-feedback-$VERSION.zip" --target "$(git rev-parse HEAD)" \
    --title "VylarisFeedback $VERSION" --generate-notes "${FLAGS[@]}"
