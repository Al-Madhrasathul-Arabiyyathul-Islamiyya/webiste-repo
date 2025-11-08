#!/usr/bin/env bash
set -e

# Resolve script directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
OPENAPI_YML="$SCRIPT_DIR/openapi.yml"
BUILD_DIR="$SCRIPT_DIR/build"
BUNDLED_JSON="$BUILD_DIR/openapi.bundled.json"

# Ensure required CLIs are installed
if ! command -v redocly >/dev/null 2>&1; then
  echo "redocly not found. Installing..."
  npm install -g @redocly/cli
fi

if ! command -v spectral >/dev/null 2>&1; then
  echo "spectral not found. Installing..."
  npm install -g @stoplight/spectral-cli
fi

case "$1" in
  lint)
    redocly lint "$OPENAPI_YML"
    ;;
  build)
    mkdir -p "$BUILD_DIR"
    redocly bundle "$OPENAPI_YML" -o "$BUNDLED_JSON"
    ;;
  spectral-lint)
    spectral lint "$BUNDLED_JSON"
    ;;
  check)
    mkdir -p "$BUILD_DIR"
    redocly bundle "$OPENAPI_YML" -o "$BUNDLED_JSON"
    spectral lint "$BUNDLED_JSON"
    ;;
  *)
    echo "Usage: $0 {lint|build|spectral-lint|check}"
    exit 1
    ;;
esac
