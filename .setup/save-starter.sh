#!/usr/bin/env bash
#
# Update .setup/starter.sqlite, the database new projects start with, from this site's
# database. Passwords, email addresses, caches and the login log are left out; all other
# content and module settings (including API keys stored in them) are copied.

set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

db=$(sed -nE "s/^\\\$config->dbFile = '([^']+)'.*/\1/p" site/config.php)
[[ -n $db && -f site/assets/database/$db ]] || { echo "Database not found: '$db'" >&2; exit 1; }

rm -f .setup/starter.new.sqlite
ddev exec sqlite3 "site/assets/database/$db" "VACUUM INTO '.setup/starter.new.sqlite'"
ddev exec sqlite3 -bail .setup/starter.new.sqlite "
	PRAGMA secure_delete=ON;
	UPDATE field_pass SET data='', salt='';
	DELETE FROM field_email;
	DELETE FROM caches;
	DELETE FROM session_login_throttle;
	VACUUM;
"
mv .setup/starter.new.sqlite .setup/starter.sqlite
echo "Saved .setup/starter.sqlite"
