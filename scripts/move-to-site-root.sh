#!/usr/bin/env bash
# Turns the LocalWP site folder into the repo, keeping the theme's Git history.
# Before: the repo's root was astra-child/.  After: the repo's root is the site
# folder, the theme sits at app/public/wp-content/themes/astra-child/, and
# docs/ and scripts/ live next to app/ (outside the web root, so they never
# reach the live server).
#
# Run once, in Git Bash, from the site folder (the one that holds app/):
#   cd ~/"Local Sites/daamkoto"
#   bash scripts/move-to-site-root.sh
#
# It changes no site files. It only adds a .git folder, then shows how the
# imported theme differs from what is on GitHub (it should not differ).
set -euo pipefail

REPO_URL="${REPO_URL:-https://github.com/SakifAzwad/daamkoto-theme.git}"
THEME="app/public/wp-content/themes/astra-child"

[ -d app/public/wp-content ] || { echo "Run this from the LocalWP site folder (the one with app/public)."; exit 1; }
[ -d "$THEME" ]              || { echo "No $THEME here. Did the LocalWP import finish?"; exit 1; }
[ ! -e .git ]                || { echo "This folder is already a Git repo. Nothing done."; exit 1; }
[ -f .gitignore ]            || { echo "Put the new .gitignore in this folder first."; exit 1; }

site="$(pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

echo "Cloning $REPO_URL ..."
git clone --quiet "$REPO_URL" "$tmp/repo"
cd "$tmp/repo"

mkdir -p "$THEME"
git ls-tree --name-only HEAD | while IFS= read -r item; do
  git mv "$item" "$THEME/"
done
git commit --quiet -m "Move the theme to its place in the site folder"

mv "$tmp/repo/.git" "$site/.git"
cd "$site"

echo
echo "Done. The repo now lives in: $site"
echo
echo "How the imported theme differs from GitHub (empty = identical, which is what we want):"
git status --short -- "$THEME"
echo
echo "Other new files (should be only .gitignore, docs/, scripts/):"
git status --short -- . ":(exclude)$THEME"
