#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
version=$(cat wptools/version)
mkdir -p dist
rm -f "dist/wptools-$version.pkg" dist/wptools.pkg
zip -qrX "dist/wptools-$version.pkg" wptools -x '*.DS_Store'
cp "dist/wptools-$version.pkg" dist/wptools.pkg
echo "dist/wptools-$version.pkg"
