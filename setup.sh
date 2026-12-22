#!/usr/bin/env bash
#
# Set up a new project from a fresh clone: ./setup.sh
#
# Asks for the admin password, then starts DDEV, creates the SQLite database from
# .setup/starter.sqlite, generates new salts and runs the migrations.
# The project is named after its folder. At the end the starter's git
# history is replaced with a new repository, and the setup files are removed. See docs/setup.md.

set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

fail() { printf '\nError: %s\n' "$1" >&2; exit 1; }
step() { printf '\n==> %s\n' "$1"; }

# the repository this starter is cloned from, as it appears in the URL of "origin"
starter_repo='ivmtb/processwire-website'

# ─── Git ─────────────────────────────────────────────────────────────

# Replace the starter's git history with a new repository, without the setup files. Only in a clone of the starter
# without own commits or stashes, so that no work can get lost.
fresh_git() {
	local origin
	[[ -d .git ]] || return 0
	origin=$(git remote get-url origin 2>/dev/null) || return 0
	origin=${origin%/}
	[[ ${origin%.git} == *[:/]"$starter_repo" ]] || return 0
	if [[ -n $(git log --oneline -1 HEAD --branches --not --remotes) || -n $(git stash list) ]]; then
		echo "Git is left as it is: there are commits or stashes that are not in the starter repository."
		return 0
	fi

	step "Starting a new git repository"
	# the old history is deleted last: cleanup() puts it back when something fails
	mv .git .git.old
	mkdir .git.old/setup-files
	mv setup.sh .setup docs/setup.md .git.old/setup-files/
	cp docs/README.md .git.old/setup-files/README.md
	cp README.md .git.old/setup-files/project-README.md
	sed '/](setup\.md)/d' .git.old/setup-files/README.md > docs/README.md
	# the project's own README, with only the steps to install the website on a server
	sed "s/{{name}}/$name/g" .git.old/setup-files/.setup/README.md > README.md
	if git init -q && git symbolic-ref HEAD refs/heads/main \
		&& mkdir -p .git/info && echo '/.git.old/' >> .git/info/exclude \
		&& git add -A && git commit -q -m "Start $name"; then
		rm -rf .git.old
		echo "Created a new repository with a first commit. Next: git remote add origin <new repository>"
	else
		restore_git
		echo "Could not create the new repository (see above). The starter's history is still there." >&2
	fi
}

restore_git() {
	[[ -d .git.old ]] || return 0
	local files=.git.old/setup-files
	if [[ -e $files/setup.sh ]]; then mv $files/setup.sh setup.sh; fi
	if [[ -e $files/.setup ]]; then mv $files/.setup .setup; fi
	if [[ -e $files/setup.md ]]; then mv $files/setup.md docs/setup.md; fi
	if [[ -e $files/README.md ]]; then mv $files/README.md docs/README.md; fi
	if [[ -e $files/project-README.md ]]; then mv $files/project-README.md README.md; fi
	rm -rf $files .git
	mv .git.old .git
}

# ─── Checks ──────────────────────────────────────────────────────────

command -v ddev >/dev/null || fail "DDEV is not installed: https://ddev.com/get-started/"
docker info >/dev/null 2>&1 || fail "Docker is not running."
[[ -f .setup/starter.sqlite ]] || fail ".setup/starter.sqlite is missing."

if compgen -G 'site/assets/database/*.sqlite' >/dev/null; then
	fail "This project is already set up (there is a database in site/assets/database/)."
fi

# folder name -> valid host name: "My Client.com" -> "my-client-com"
name=$(basename "$PWD" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/-/g; s/^-+//; s/-+$//')
[[ -n $name ]] || fail "Can't make a project name from the folder name."

# ─── Admin password ──────────────────────────────────────────────────

echo "Setting up \"$name\""
while true; do
	read -rsp 'Admin password (at least 8 characters): ' password || fail "No password given."
	echo
	if (( ${#password} < 8 )); then echo "Too short, try again."; continue; fi
	read -rsp 'Repeat password: ' repeat || fail "No password given."
	echo
	[[ $password == "$repeat" ]] && break
	echo "The passwords don't match, try again."
done

# ─── Install ─────────────────────────────────────────────────────────

# until everything worked, remove the new database on exit so that setup.sh can run again
log=$(mktemp)
finished=0
cleanup() {
	rm -f "$log"
	restore_git
	if (( ! finished )); then rm -f site/assets/database/*.sqlite*; fi
}
trap cleanup EXIT

step "Starting DDEV (the first time takes a few minutes)"
sed "s/^name: .*/name: $name/" .ddev/config.yaml > "$log"
cat "$log" > .ddev/config.yaml
ddev start -y

# migrations print a lot: show the output only when something fails
step "Creating the site"
# over stdin, so that the password is not visible in the process list
if ! printf '%s' "$password" | ddev exec php .setup/setup.php > "$log" 2>&1; then
	cat "$log" >&2
	fail "Creating the site failed."
fi

step "Running migrations"
if ! ddev exec php site/modules/RockMigrations/migrate.php > "$log" 2>&1; then
	cat "$log" >&2
	fail "The migrations failed."
fi

step "Checking the site"
for path in / /admin/; do
	ddev exec "curl -fsS -o /dev/null -H 'Host: $name.ddev.site' http://localhost$path" \
		|| fail "$path does not load. See site/assets/logs/ and 'ddev logs'."
done

finished=1
fresh_git
cat <<DONE

Done!

  Site:   https://$name.ddev.site/
  Admin:  https://$name.ddev.site/admin/
  User:   admin

DONE
