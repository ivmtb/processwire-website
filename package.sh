#!/usr/bin/env bash
#
# Package this site for installation on a client's server: ./package.sh
#
# Creates .package/build/ with site.zip (encrypted) and install.php, and prints the
# link that opens the installer. See docs/package.md.

set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

fail() { printf '\nError: %s\n' "$1" >&2; exit 1; }
step() { printf '\n==> %s\n' "$1"; }

command -v ddev >/dev/null || fail "DDEV is not installed: https://ddev.com/get-started/"
git rev-parse --git-dir >/dev/null 2>&1 || fail "This is not a git repository."

step "Checking the site"
# in debug mode this request also compiles changed SCSS, so that the package has the current CSS
ddev exec 'curl -fsS -o /dev/null -H "Host: $DDEV_HOSTNAME" http://localhost/' \
	|| fail "The home page does not load. Is DDEV running (ddev start)?"

if [[ -n $(git status --porcelain) ]]; then
	echo "Note: there are uncommitted changes. They are included in the package."
fi

step "Creating the package"
list=$(mktemp)
trap 'rm -f "$list"' EXIT
{
	# everything in git, plus new files that are not ignored, without the development files
	git ls-files -z --cached --others --exclude-standard -- . \
		':!.agents' ':!.claude' ':!.ddev' ':!.setup' ':!.package' ':!.vscode' ':!docs' \
		':!:.gitattributes' ':!:.gitignore' ':!:setup.sh' ':!:package.sh' ':!:install-preview.php' ':!:skills-lock.json' \
		':!:composer.json' ':!:composer.lock' ':!:package.json' ':!:package-lock.json' \
		':!:AGENTS.md' ':!:CLAUDE.md' ':!:CONTRIBUTING.md' ':!:README.md' ':!:site/AGENTS.md' \
		':!:site/config.example.php'
	# ignored by git, but part of the site
	for dir in site/assets/files vendor site/vendor; do
		if [[ -d $dir ]]; then find "$dir" -type f -print0; fi
	done
} > "$list"

ddev exec php .package/build.php < "$list"
