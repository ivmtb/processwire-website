<?php

/**
 * Create .package/build/site.zip and install.php
 *
 * Run by /package.sh inside the DDEV web container, with the NUL separated list of files on stdin.
 *
 */

if(PHP_SAPI !== 'cli') exit(1);

const ADMIN_USER = 'admin'; // the installer sets the password of this user
const SUPERUSER_ROLE = 38;

function packageFail(string $message): never {
	fwrite(STDERR, "\nError: $message\n");
	exit(1);
}

set_exception_handler(fn(Throwable $e) => packageFail($e->getMessage()));

$root = dirname(__DIR__);
$build = __DIR__ . '/build';
$zipFile = "$build/site.zip";

if(!is_dir($build) && !mkdir($build, 0755, true)) packageFail('Could not create .package/build/.');
foreach([$zipFile, "$build/install.php"] as $file) {
	if(is_file($file) && !unlink($file)) packageFail("Could not delete the previous $file.");
}

// ─── Database ────────────────────────────────────────────────────────

if(!preg_match('/^\$config->dbFile = \'([^\'\/]+)\'/m', (string) file_get_contents("$root/site/config.php"), $m)) {
	packageFail('No $config->dbFile in site/config.php.');
}
$dbPath = "site/assets/database/$m[1]";
if(!is_file("$root/$dbPath")) packageFail("$dbPath does not exist.");

// a consistent copy, also while the site is in use
$dbCopy = sys_get_temp_dir() . '/package-' . bin2hex(random_bytes(8)) . '.sqlite';
register_shutdown_function(function() use($dbCopy) {
	if(is_file($dbCopy)) unlink($dbCopy);
});
$source = new PDO("sqlite:$root/$dbPath");
$source->exec('VACUUM INTO ' . $source->quote($dbCopy));
unset($source);

$db = new PDO("sqlite:$dbCopy");
$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
$db->exec('PRAGMA secure_delete=ON');
foreach(['caches', 'session_login_throttle', 'sessions'] as $table) {
	if(in_array($table, $tables, true)) $db->exec("DELETE FROM $table");
}

$superusers = $db->query(
	'SELECT pages.name FROM pages JOIN field_roles ON field_roles.pages_id=pages.id ' .
	'WHERE field_roles.data=' . SUPERUSER_ROLE . ' ORDER BY pages.name'
)->fetchAll(PDO::FETCH_COLUMN);
if(!in_array(ADMIN_USER, $superusers, true)) packageFail('There is no superuser "' . ADMIN_USER . '".');

$secrets = [];
foreach($db->query('SELECT class, data FROM modules') as $row) {
	foreach((array) json_decode((string) $row['data'], true) as $name => $value) {
		if(!is_string($value) || $value === '') continue;
		if(preg_match('/(api_?key|token|secret|password|_pass)$/i', (string) $name)) $secrets[] = "$row[class]: $name";
	}
}
$db->exec('VACUUM');
unset($db);

// ─── site.zip ────────────────────────────────────────────────────────

// the install code is the password of the zip: without it, the file is useless to anyone who
// downloads it from the client's server before the installation
$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
for($n = 0; $n < 20; $n++) $code .= $alphabet[random_int(0, 31)];

$files = array_unique(array_filter(explode("\0", (string) stream_get_contents(STDIN)), 'strlen'));
$files = array_filter($files, fn($file) => is_file("$root/$file")); // skip deleted files that are still in git
foreach(['index.php', '.htaccess', 'site/config.php', 'wire/core/ProcessWire.php'] as $file) {
	if(!in_array($file, $files, true)) packageFail("$file is missing in the list of files.");
}

$zip = new ZipArchive();
if($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::EXCL) !== true) packageFail('Could not create site.zip.');
$zip->setPassword($code);
$add = function(string $path, string $name) use($zip) {
	if(!$zip->addFile($path, $name) || !$zip->setEncryptionName($name, ZipArchive::EM_AES_256)) {
		packageFail("Could not add $name to site.zip.");
	}
};
foreach($files as $file) $add("$root/$file", $file);
$add($dbCopy, $dbPath);
if(!$zip->close()) packageFail('Could not write site.zip: ' . $zip->getStatusString());

// ─── install.php ─────────────────────────────────────────────────────

$package = [
	'name' => (string) (getenv('DDEV_PROJECT') ?: 'Website'),
	'size' => filesize($zipFile),
	'admin' => ADMIN_USER,
	'database' => $dbPath,
];
$php = str_replace('/*PACKAGE*/array()', var_export($package, true), (string) file_get_contents(__DIR__ . '/install.php'), $count);
if($count !== 1) packageFail('Expected the package placeholder exactly once in .package/install.php.');
if(file_put_contents("$build/install.php", $php) === false) packageFail('Could not write install.php.');

// ─── Summary ─────────────────────────────────────────────────────────

$top = array_unique(array_map(fn($file) => explode('/', $file)[0], $files));
sort($top);
echo count($files) + 1 . ' files, ' . round($package['size'] / 1048576, 1) . " MB\n";
echo 'Contains: ' . implode(', ', $top) . "\n";
echo 'Superusers: ' . implode(', ', $superusers) . "\n";
if(count($superusers) > 1) {
	echo 'The installer sets a new password for "' . ADMIN_USER . "\". The others keep the password they have here.\n";
}
if($secrets) {
	echo "\nWarning: these module settings are in the package. Remove them here first if the client must not get them:\n  "
		. implode("\n  ", $secrets) . "\n";
}
echo "\nUpload:        .package/build/site.zip and .package/build/install.php\n";
$code = implode('-', str_split($code, 5));
echo "Install link:  https://<client's domain>/install.php#$code\n\n";
echo "The part after the # is the install code. It is not saved anywhere.\n";
echo "Send the link separately from the files.\n";
