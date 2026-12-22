#!/usr/bin/env bash
#
# Set up a new project from a fresh clone: ./setup.sh
#
# Asks for the admin password, then starts DDEV, creates the SQLite database from
# .setup/starter.sqlite, generates new salts and runs the migrations.
# The project is named after its folder. See docs/setup.md.

set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

fail() { printf '\nError: %s\n' "$1" >&2; exit 1; }
step() { printf '\n==> %s\n' "$1"; }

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
cat <<DONE

Done!

  Site:   https://$name.ddev.site/
  Admin:  https://$name.ddev.site/admin/
  User:   admin

DONE
