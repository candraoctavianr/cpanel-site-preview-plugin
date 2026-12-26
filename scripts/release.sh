#!/usr/bin/env bash
# For the maintainer: makes a release of the version in VERSION, from this computer. Needs git, php and gh.
# A version such as 2.1.0-beta1 becomes a pre-release, which servers do not install by themselves.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
name="$(basename "$(git remote get-url origin)" .git)"
version="$(head -1 VERSION)"
[ -z "$(git status --porcelain)" ] || { echo "Commit your changes first." >&2; exit 1; }
for f in install.sh src/*-plugin; do bash -n "$f"; done
for f in src/jupiter/*.php; do php -l "$f" >/dev/null; done
grep -q "^## $version" CHANGELOG.md || { echo "CHANGELOG.md has nothing about $version." >&2; exit 1; }
out="$(mktemp -d)"
trap 'rm -rf "$out"' EXIT
git archive --format=tar.gz --prefix="$name/" -o "$out/$name-$version.tar.gz" HEAD
cp "$out/$name-$version.tar.gz" "$out/$name.tar.gz"
(cd "$out" && for f in *.tar.gz; do shasum -a 256 "$f" > "$f.sha256"; done)
awk -v v="## $version" 'index($0, v) == 1 {on=1; next} /^## / {on=0} on' CHANGELOG.md > "$out/notes.md"
[ "${1:-}" != --dry-run ] || { ls -l "$out"; cat "$out"/*.sha256; tar -tzf "$out/$name.tar.gz"; exit 0; }
flag=(); case "$version" in *-*) flag=(--prerelease) ;; esac
gh release create "v$version" "$out"/*.tar.gz "$out"/*.sha256 --target "$(git rev-parse HEAD)" --title "Version $version" --notes-file "$out/notes.md" ${flag[@]+"${flag[@]}"}
