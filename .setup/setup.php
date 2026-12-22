<?php namespace ProcessWire;

/**
 * Create the database and configuration of a new project
 *
 * Run by /setup.sh inside the DDEV web container, with the admin password on stdin.
 *
 */

if(PHP_SAPI !== 'cli') exit(1);

function setupFail(string $message): never {
	fwrite(STDERR, "$message\n");
	exit(1);
}

$root = dirname(__DIR__);
$assets = "$root/site/assets";
$configFile = "$root/site/config.php";

$password = (string) stream_get_contents(STDIN);
if($password === '') setupFail('No password given.');
if(glob("$assets/database/*.sqlite")) setupFail('There is already a database in site/assets/database/.');

// ─── site/config.php ─────────────────────────────────────────────────

$dbFile = 'site-' . bin2hex(random_bytes(4)) . '.sqlite';
$host = parse_url((string) getenv('DDEV_PRIMARY_URL'), PHP_URL_HOST);
if(!$host) setupFail('DDEV_PRIMARY_URL is not set. Run this through ./setup.sh.');

$settings = [
	'dbFile' => "'$dbFile'",
	'userAuthSalt' => "'" . bin2hex(random_bytes(20)) . "'",
	'tableSalt' => "'" . bin2hex(random_bytes(20)) . "'",
	'installed' => (string) time(),
	'httpHosts' => "array('$host')",
];

$php = (string) file_get_contents($configFile);
foreach($settings as $name => $value) {
	$php = preg_replace('/^(\$config->' . $name . '\s*=\s*)[^;]*;/m', '${1}' . $value . ';', $php, -1, $count);
	if($count !== 1) setupFail("Expected \$config->$name exactly once in site/config.php, found it $count times.");
}
$php = preg_replace('/(randomly generated for your system on )[\d\/]+/', '${1}' . date('Y/m/d'), $php);
if(file_put_contents($configFile, $php) === false) setupFail('Could not write site/config.php.');

// ─── site/assets/ ────────────────────────────────────────────────────

foreach(['backups', 'cache', 'database', 'files', 'logs', 'sessions'] as $dir) {
	if(!is_dir("$assets/$dir") && !mkdir("$assets/$dir", 0755, true)) setupFail("Could not create site/assets/$dir/.");
}
file_put_contents("$assets/database/.htaccess", "Require all denied\n");
file_put_contents("$assets/installed.php", "<?php // The existence of this file prevents the installer from running.");
file_put_contents("$assets/active.php", "<?php // Created by setup.sh. Indicates that the site is confirmed active.");

if(!copy(__DIR__ . '/starter.sqlite', "$assets/database/$dbFile")) setupFail('Could not create the database.');

// ─── Admin user ──────────────────────────────────────────────────────

// the starter database has no password: hashes depend on the salt generated above
require("$root/index.php");

/** @var ProcessWire $wire */
$admin = $wire->users->get('name=admin');
if(!$admin->id) setupFail('The starter database has no user "admin".');
$admin->of(false);
$admin->set('pass', $password);
$admin->save('pass');

// check a fresh copy, so that setup can't finish with an admin who can't log in
$wire->pages->uncacheAll();
if(!$wire->users->get('name=admin')->pass->matches($password)) setupFail('The admin password was not saved.');

$wire->pages->emptyTrash();
$wire->modules->refresh();

echo "Database: site/assets/database/$dbFile\n";
