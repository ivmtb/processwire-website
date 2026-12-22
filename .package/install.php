<?php

/**
 * Installs the website in site.zip on a server with Apache (or compatible), PHP and SQLite
 *
 * Upload this file and site.zip to the web root and open install.php in a browser.
 * Both files are deleted after the installation. Made by package.sh.
 *
 * Keep the syntax of this file compatible with old PHP versions: it has to run there
 * to tell the user that PHP is too old.
 *
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

define('INSTALL_ROOT', str_replace('\\', '/', __DIR__));
define('INSTALL_ZIP', INSTALL_ROOT . '/site.zip');
define('INSTALL_MIN_PHP', '8.1.0');
define('INSTALL_MIN_SQLITE', '3.35.0');
define('INSTALL_MIN_PASSWORD', 10);

$package = /*PACKAGE*/array();

if(!$package) exit('This file is a template. Run package.sh to create the installer.');

class InstallException extends Exception {}

class SiteInstaller {

	protected $package;
	protected $staging = '';
	protected $moved = array();
	protected $finished = false;

	public function __construct(array $package) {
		$this->package = $package;
	}

	/**
	 * Reasons why the site can't be installed here
	 *
	 * @return array
	 *
	 */
	public function problems() {
		$problems = array();

		foreach(array('index.php', 'wire', 'site') as $name) {
			if(file_exists(INSTALL_ROOT . "/$name")) {
				return array(
					"There is already a website here (\"$name\" exists). This installer never overwrites a website. " .
					"If the website works, delete install.php and site.zip from the server. If an earlier installation " .
					"was interrupted, delete index.php, wire and site, then reload this page."
				);
			}
		}

		if(version_compare(PHP_VERSION, INSTALL_MIN_PHP, '<')) {
			$problems[] = 'PHP ' . PHP_VERSION . ' is too old. Choose PHP ' . substr(INSTALL_MIN_PHP, 0, 3) .
				' or newer in the control panel of your hosting.';
		}

		$missing = array();
		foreach(array('ctype', 'dom', 'fileinfo', 'gd', 'iconv', 'json', 'mbstring', 'pdo_sqlite', 'session', 'zip') as $name) {
			if(!extension_loaded($name)) $missing[] = $name;
		}
		if($missing) {
			$problems[] = 'These PHP extensions are missing: ' . implode(', ', $missing) .
				'. They can often be turned on in the control panel of your hosting.';
		}

		if(extension_loaded('pdo_sqlite')) {
			$pdo = new PDO('sqlite::memory:');
			$version = $pdo->query('SELECT sqlite_version()')->fetchColumn();
			if(version_compare($version, INSTALL_MIN_SQLITE, '<')) {
				$problems[] = "SQLite $version is too old. The website needs SQLite " . INSTALL_MIN_SQLITE .
					' or newer. Ask your hosting company to update it.';
			}
		}

		if(extension_loaded('zip') && !(method_exists('ZipArchive', 'isEncryptionMethodSupported')
			&& ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, false))) {
			// before PHP 8.0 the method doesn't exist, but then the PHP version is reported already
			if(PHP_VERSION_ID >= 80000) $problems[] = 'The zip extension of PHP does not support encrypted files (AES-256).';
		}

		if(!is_file(INSTALL_ZIP)) {
			$problems[] = 'site.zip is missing. Upload it to the same folder as install.php.';
		} else if(filesize(INSTALL_ZIP) !== $this->package['size']) {
			$problems[] = 'site.zip is incomplete or belongs to another install.php. Upload both files again. ' .
				'If you use FTP, set the transfer type to "binary".';
		} else {
			$free = function_exists('disk_free_space') ? @disk_free_space(INSTALL_ROOT) : false;
			if($free !== false && $free < $this->package['size'] * 5) $problems[] = 'There is not enough free disk space.';
		}

		if(!is_writable(INSTALL_ROOT)) {
			$problems[] = 'PHP may not create files in this folder. Change its permissions so that PHP can write to it.';
		}

		return $problems;
	}

	/**
	 * Handle a request of the form
	 *
	 * @param array $post
	 * @return array Response for the browser
	 *
	 */
	public function handle(array $post) {
		@set_time_limit(0);
		ignore_user_abort(true);

		// one request at a time
		$lock = fopen(__FILE__, 'r');
		if(!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new InstallException('The installation is already running.');

		$action = $this->post($post, 'action');
		$code = preg_replace('/[^A-Z0-9]/', '', strtoupper($this->post($post, 'code')));
		$password = $this->post($post, 'password');

		$problems = $this->problems();
		if($problems) throw new InstallException(implode("\n", $problems));

		$zip = new ZipArchive();
		if($zip->open(INSTALL_ZIP) !== true) throw new InstallException('site.zip is damaged. Upload it again.');
		$zip->setPassword($code);
		$htaccess = $code === '' ? false : $zip->getFromName('.htaccess');
		if($htaccess === false) throw new InstallException('The install code is wrong.');

		$this->removeStaging();
		if($action === 'cancel') return array();

		$length = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
		if($length < INSTALL_MIN_PASSWORD) {
			throw new InstallException('The password needs at least ' . INSTALL_MIN_PASSWORD . ' characters.');
		}

		$htaccess = $this->hostingRules() . $htaccess;
		if($action === 'check') return $this->createCheck($htaccess);
		if($action === 'install') return $this->install($zip, $htaccess, $password);
		throw new InstallException('Unknown action.');
	}

	/**
	 * Create a small test site, so that the browser can check that the server follows .htaccess
	 *
	 * Without it, pages don't load and the database can be downloaded.
	 *
	 */
	protected function createCheck($htaccess) {
		$dir = $this->createStaging();
		$token = bin2hex(random_bytes(16));
		$this->mkdir("$dir/site/assets/database");
		$this->write("$dir/site/assets/database/check.sqlite", $token);
		$this->write("$dir/index.php", "<?php echo '$token:' . (isset(\$_GET['it']) ? \$_GET['it'] : '');");
		$this->write("$dir/.htaccess", $htaccess);
		return array('url' => $this->baseUrl() . basename($dir) . '/', 'token' => $token);
	}

	protected function install(ZipArchive $zip, $htaccess, $password) {
		$host = $this->host();
		register_shutdown_function(array($this, 'shutdown'));

		$dir = $this->createStaging();
		if(!$zip->extractTo($dir)) {
			throw new InstallException('Could not unpack site.zip. Is there enough disk space? Otherwise upload it again.');
		}
		$zip->close();

		$this->write("$dir/.htaccess", $htaccess);
		$assets = "$dir/site/assets";
		foreach(array('backups', 'cache', 'database', 'files', 'logs', 'sessions') as $name) $this->mkdir("$assets/$name");
		$this->write("$assets/database/.htaccess", "Require all denied\n");
		$this->write("$assets/installed.php", "<?php // The existence of this file prevents the installer from running.");
		$this->write("$assets/active.php", "<?php // Created by install.php. Indicates that the site is confirmed active.");
		$this->write("$dir/site/config.prod.php",
			"<?php namespace ProcessWire;\n\n" .
			"// Settings of this server, written by install.php. They override those in config.php.\n\n" .
			"if(!defined(\"PROCESSWIRE\")) die();\n\n" .
			"/** @var Config \$config */\n\n" .
			"\$config->debug = false;\n\n" .
			"// TracyDebugger has its own mode: without this, superusers still see its debug bar and error pages\n" .
			"\$config->tracy = array(\n" .
			"\t'outputMode' => 'production',\n" .
			"\t'superuserForceDevelopment' => 0,\n" .
			"\t'guestForceDevelopmentLocal' => 0,\n" .
			");\n\n" .
			"// add every domain that the site is reachable at\n" .
			"\$config->httpHosts = array('" . implode("', '", $this->hostVariants($host)) . "');\n"
		);
		// other accounts on a shared server must not read these
		foreach(array('site/config.php', 'site/config.prod.php', $this->package['database']) as $name) @chmod("$dir/$name", 0640);

		$kept = '';
		if(is_file(INSTALL_ROOT . '/.htaccess')) {
			$kept = '.htaccess.before-install';
			if(!rename(INSTALL_ROOT . '/.htaccess', INSTALL_ROOT . "/$kept")) {
				throw new InstallException('Could not rename the existing .htaccess.');
			}
			$this->moved[] = array(INSTALL_ROOT . "/$kept", INSTALL_ROOT . '/.htaccess');
		}

		foreach(scandir($dir) as $name) {
			if($name === '.' || $name === '..' || $name === '.staging') continue;
			if(file_exists(INSTALL_ROOT . "/$name")) {
				// for example a robots.txt or favicon.ico of the hosting
				throw new InstallException("\"$name\" already exists on the server. Delete or rename it and try again.");
			}
			if(!rename("$dir/$name", INSTALL_ROOT . "/$name")) throw new InstallException("Could not create \"$name\".");
			$this->moved[] = array(INSTALL_ROOT . "/$name", "$dir/$name");
		}

		$admin = $this->setPassword($password);

		$this->finished = true;
		$this->removeStaging();
		$left = array();
		foreach(array(INSTALL_ZIP, __FILE__) as $file) {
			if(!@unlink($file)) $left[] = basename($file);
		}

		return array(
			'home' => $this->baseUrl(),
			'admin' => $this->baseUrl() . ltrim($admin, '/'),
			'database' => $this->baseUrl() . $this->package['database'],
			'user' => $this->package['admin'],
			'left' => $left,
			'htaccess' => $kept,
		);
	}

	/**
	 * Set the password of the admin user with ProcessWire
	 *
	 * @param string $password
	 * @return string Path of the admin
	 *
	 */
	protected function setPassword($password) {
		require(INSTALL_ROOT . '/index.php');
		if(empty($wire)) throw new InstallException('The website does not start on this server.');

		$admin = $wire->users->get('name=' . $this->package['admin']);
		if(!$admin->id) throw new InstallException('The website has no user "' . $this->package['admin'] . '".');
		$admin->of(false);
		$admin->set('pass', $password);
		$admin->save('pass');

		// check a fresh copy, so that the installation can't finish with an admin who can't log in
		$wire->pages->uncacheAll();
		if(!$wire->users->get('name=' . $this->package['admin'])->pass->matches($password)) {
			throw new InstallException('The password was not saved.');
		}

		return $wire->pages->get($wire->config->adminRootPageID)->path;
	}

	/**
	 * Undo an installation that failed
	 *
	 */
	public function rollback() {
		if($this->finished) return;
		foreach(array_reverse($this->moved) as $paths) @rename($paths[0], $paths[1]);
		$this->moved = array();
		$this->removeStaging();
	}

	/**
	 * Clean up and answer after a fatal error, such as reaching the memory limit
	 *
	 */
	public function shutdown() {
		$error = error_get_last();
		if($this->finished || !$error || !in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) return;
		$this->rollback();
		while(ob_get_level()) ob_end_clean();
		echo json_encode(array('error' => 'The installation failed: ' . $error['message']));
	}

	// ─── Helpers ─────────────────────────────────────────────────────

	protected function post(array $post, $name) {
		return isset($post[$name]) && is_string($post[$name]) ? $post[$name] : '';
	}

	/**
	 * Rules in an existing .htaccess that choose the PHP version, as added by cPanel and other hosting panels
	 *
	 */
	protected function hostingRules() {
		$file = INSTALL_ROOT . '/.htaccess';
		$old = is_file($file) ? (string) file_get_contents($file) : '';
		$rules = array();
		$pattern = '/^#[^\n]*BEGIN cPanel-generated.*?^#[^\n]*END cPanel-generated[^\n]*$/ms';
		if(preg_match_all($pattern, $old, $matches)) $rules = $matches[0];
		$old = preg_replace($pattern, '', $old);
		if(preg_match_all('/^[ \t]*(?:AddHandler|AddType)[ \t][^\n]*php[^\n]*$/mi', $old, $matches)) {
			$rules = array_merge($rules, $matches[0]);
		}
		return $rules ? "# PHP settings of the hosting, kept by install.php\n" . implode("\n", $rules) . "\n\n" : '';
	}

	protected function host() {
		$host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
		if(!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?(:\d+)?$/', $host)) {
			throw new InstallException('Open the installer at the domain name of the website.');
		}
		return $host;
	}

	/**
	 * The host with and without "www."
	 *
	 */
	protected function hostVariants($host) {
		$hosts = array($host);
		if(strpos($host, 'www.') === 0) {
			$hosts[] = substr($host, 4);
		} else if(preg_match('/^[a-z0-9-]+\.[a-z]+$/', $host)) {
			$hosts[] = "www.$host";
		}
		return $hosts;
	}

	protected function baseUrl() {
		return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
	}

	protected function createStaging() {
		$this->staging = INSTALL_ROOT . '/install-' . bin2hex(random_bytes(12));
		$this->mkdir($this->staging);
		$this->write("$this->staging/.staging", '');
		return $this->staging;
	}

	/**
	 * Delete the temporary folders of this and earlier attempts
	 *
	 */
	protected function removeStaging() {
		foreach((array) glob(INSTALL_ROOT . '/install-*', GLOB_ONLYDIR) as $dir) {
			if(preg_match('/^install-[0-9a-f]{24}$/', basename($dir)) && is_file("$dir/.staging")) $this->rmdir($dir);
		}
	}

	protected function rmdir($dir) {
		foreach(scandir($dir) as $name) {
			// last, so that the folder is still recognized when this gets interrupted
			if($name === '.' || $name === '..' || $name === '.staging') continue;
			$path = "$dir/$name";
			if(is_dir($path) && !is_link($path)) $this->rmdir($path); else @unlink($path);
		}
		@unlink("$dir/.staging");
		@rmdir($dir);
	}

	protected function mkdir($dir) {
		if(!is_dir($dir) && !mkdir($dir, 0755, true)) throw new InstallException('Could not create a folder. Check the permissions.');
	}

	protected function write($file, $data) {
		if(file_put_contents($file, $data) === false) throw new InstallException('Could not write a file. Is the disk full?');
	}
}

// ─── Requests ────────────────────────────────────────────────────────

$installer = new SiteInstaller($package);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

if($_SERVER['REQUEST_METHOD'] === 'POST') {
	header('Content-Type: application/json');
	ob_start();
	try {
		$response = $installer->handle($_POST);
	} catch(Exception $e) {
		$installer->rollback();
		$response = array('error' => $e->getMessage());
	} catch(Throwable $e) {
		$installer->rollback();
		$response = array('error' => 'The installation failed: ' . $e->getMessage());
	}
	while(ob_get_level()) ob_end_clean();
	echo json_encode($response);
	exit;
}

$problems = $installer->problems();
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
	|| (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

function h($text) {
	return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title>Install <?php echo h($package['name']); ?></title>
	<style>
		:root {
			color-scheme: light dark;
			--page: #f6f8fa; --dots: #b7c3cf; --card: #fff; --bar: #f6f8fa; --edge: #b7c3cf; --line: #e2e7ed;
			--text: #1c2430; --muted: #5c6774; --green: #1c7c4a; --mint: #8fd1a9; --live: #4ade80;
			--field: #fff; --field-edge: #7d8b9a; --button: #2a3d55; --button-text: #fff; --bad: #a3271f; --bad-bg: #fdeeec;
			--mono: ui-monospace, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace;
		}
		@media (prefers-color-scheme: dark) {
			:root {
				--page: #14202e; --dots: #2a3d55; --card: #1b2a3b; --bar: #213348; --edge: #3d5470; --line: #2f435a;
				--text: #e8edf2; --muted: #a9b6c4; --green: #8fd1a9;
				--field: #14202e; --field-edge: #6b8099; --button: #8fd1a9; --button-text: #14202e; --bad: #ffb8b0; --bad-bg: #47262b;
			}
		}
		* { box-sizing: border-box; }
		[hidden] { display: none !important; }
		html { overflow-x: hidden; }
		body {
			margin: 0; min-height: 100vh; display: flex; flex-direction: column; color: var(--text);
			font: 1.0625rem/1.55 Manrope, Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
			background: var(--page) radial-gradient(var(--dots) .85px, transparent 1px) 0 0 / 22px 22px;
		}
		main { width: 100%; max-width: 31rem; margin: auto; padding: 2rem 1.25rem 3rem; }

		/* while installing, the spinner takes the place of the card; the card comes back with the result */
		main { transition: opacity .3s ease-out .15s, transform .3s ease-out .15s, visibility 0s; }
		.progress { position: fixed; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem 1.5rem; text-align: center; background: radial-gradient(circle, var(--page) 9rem, transparent 18rem); opacity: 0; visibility: hidden; transition: opacity .2s ease-out, visibility 0s .2s; }
		.progress:focus { outline: 0; }
		[data-state="checking"] main, [data-state="installing"] main { opacity: 0; visibility: hidden; transform: scale(.97); transition: opacity .2s ease-out, transform .2s ease-out, visibility 0s .2s; }
		[data-state="checking"] .progress, [data-state="installing"] .progress { opacity: 1; visibility: visible; transition: opacity .3s ease-out .15s, visibility 0s; }
		.progress h2 { margin: 2rem 0 .5rem; font-size: 1.5rem; font-weight: 700; line-height: 1.2; letter-spacing: -.02em; text-wrap: balance; }
		.progress p { max-width: 24rem; margin: 0; color: var(--muted); text-wrap: balance; }
		.spinner { position: relative; width: 5.5rem; height: 5.5rem; color: var(--green); }
		.spinner svg { position: absolute; inset: 0; width: 100%; height: 100%; fill: none; stroke: currentColor; stroke-linecap: round; }
		.spinner .track { opacity: .15; }
		.spinner .outer { stroke-dasharray: 70 194; transform-origin: center; animation: spin 1.4s cubic-bezier(.5, .15, .5, .85) infinite; }
		.spinner .inner-ring { stroke-dasharray: 40 124; opacity: .55; transform-origin: center; animation: spin 2.2s linear infinite reverse; }
		.spinner .dot { fill: currentColor; stroke: none; transform-origin: center; animation: breathe 1.4s ease-in-out infinite alternate; }
		@keyframes spin { to { transform: rotate(360deg); } }
		@keyframes breathe { from { transform: scale(.7); opacity: .5; } }

		.window { position: relative; background: var(--card); border: 1px solid var(--edge); border-radius: 1rem; overflow: hidden; box-shadow: 0 1.25rem 2.5rem -1.25rem rgba(42, 61, 85, .35); }
		.bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem 1.75rem; font: .8125rem/1.5 var(--mono); color: var(--muted); background: var(--bar); border-bottom: 1px solid var(--line); }
		.host { min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
		.state { display: flex; align-items: center; gap: .5rem; white-space: nowrap; }
		.state::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: var(--live); }
		[data-state="checking"] .state::before, [data-state="installing"] .state::before { background: #e5a83b; animation: pulse .8s ease-in-out infinite alternate; }
		[data-state="error"] .state::before { background: #d9483b; }
		@keyframes pulse { to { opacity: .35; } }
		.inner { padding: 1.75rem; }

		h1 { font-size: 1.875rem; font-weight: 700; line-height: 1.15; letter-spacing: -.03em; margin: 0 0 .6rem; text-wrap: balance; }
		h1:focus { outline: 0; }
		p { margin: 0 0 1rem; }
		.lead { color: var(--muted); margin-bottom: 1.5rem; }
		.lead strong { color: var(--text); font-weight: 600; }
		.field { display: block; font-weight: 600; margin-bottom: 1.1rem; }
		.field small { font-size: .875rem; font-weight: 400; color: var(--muted); }
		.field input { display: block; width: 100%; margin-top: .35rem; padding: .7rem .9rem; font: inherit; font-weight: 400; color: inherit; background: var(--field); border: 1px solid var(--field-edge); border-radius: .625rem; }
		.show { display: flex; align-items: center; gap: .6rem; width: fit-content; color: var(--muted); cursor: pointer; }
		.show input { width: 1.1rem; height: 1.1rem; margin: 0; accent-color: var(--green); }
		.button { display: block; width: 100%; margin-top: 1.5rem; padding: .85rem 1.5rem; font: inherit; font-weight: 600; text-align: center; text-decoration: none; color: var(--button-text); background: var(--button); border: 1px solid var(--button); border-radius: 999px; cursor: pointer; }
		.button.second { margin-top: .75rem; color: var(--text); background: none; border-color: var(--field-edge); }
		.button:disabled { opacity: .55; cursor: progress; }
		a { color: inherit; }
		:focus-visible { outline: 3px solid var(--mint); outline-offset: 2px; }
		.field input:focus-visible { outline-offset: 0; border-color: var(--green); }
		.note { margin: 1.25rem 0; padding: .7rem .9rem; font-size: .875rem; line-height: 1.5; border-radius: .625rem; background: var(--bar); white-space: pre-line; overflow-wrap: anywhere; }
		.credit { margin: 1.5rem 0 0; font-size: .875rem; text-align: center; color: var(--muted); }
		.credit a { color: var(--text); font-weight: 600; text-underline-offset: .2em; }
		.note.bad { color: var(--bad); background: var(--bad-bg); }
		.inner > :last-child, #form > .note:last-child { margin-bottom: 0; }

		@media (max-width: 30rem) {
			main { padding-top: 1rem; }
			.inner { padding: 1.35rem 1.25rem; }
			.bar { padding-inline: 1.25rem; }
		}
		@media (prefers-reduced-motion: reduce) {
			.state::before { animation: none !important; }
			main { transform: none !important; }
			.spinner .outer, .spinner .inner-ring { animation: none; }
			.spinner .dot { animation-duration: 2.5s; }
		}
	</style>
</head>
<body data-state="<?php echo $problems ? 'error' : 'ready'; ?>">
<main>
<div class="window">
<div class="bar">
	<span class="host"><?php echo h(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''); ?></span>
	<span class="state" id="state"><?php echo $problems ? 'not ready' : 'ready to install'; ?></span>
</div>
<div class="inner">
<?php if($problems): ?>
	<h1>Your website can't be installed yet</h1>
	<p class="lead">Fix the following, then check again.</p>
<?php foreach($problems as $problem): ?>
	<p class="note bad"><?php echo h($problem); ?></p>
<?php endforeach; ?>
	<button class="button" type="button" onclick="location.reload()">Check again</button>
<?php else: ?>
	<h1 id="heading" tabindex="-1">Set up your website</h1>
	<form id="form">
		<p class="lead">Choose the password you will use to edit your website. Your user name is <strong><?php echo h($package['admin']); ?></strong>.</p>
<?php if(!$secure): ?>
		<p class="note bad">This connection is not encrypted, so your password can be intercepted. If your domain has an SSL certificate, <a id="https" href="">open this page with https</a> first.</p>
<?php endif; ?>
		<label class="field" id="code">Install code <small>from your web developer</small>
			<input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false">
		</label>
		<label class="field">Admin Password <small>at least <?php echo INSTALL_MIN_PASSWORD; ?> characters</small>
			<input name="password" type="password" required minlength="<?php echo INSTALL_MIN_PASSWORD; ?>" autocomplete="new-password">
		</label>
		<label class="field">Confirm Password
			<input name="repeat" type="password" required autocomplete="new-password">
		</label>
		<label class="show"><input type="checkbox" id="show"> Show passwords</label>
		<button class="button">Install website</button>
		<noscript><p class="note bad">Turn on JavaScript to use the installer.</p></noscript>
	</form>
	<p id="status" class="note" role="status" hidden></p>
	<div id="done" hidden>
		<p class="lead">Log in with the user name <strong id="user"></strong> and your new password. <span id="deleted">The installation files were deleted from the server.</span></p>
		<a class="button" id="home">Open website</a>
		<a class="button second" id="admin">Log in to the admin</a>
	</div>
<?php endif; ?>
</div>
</div>
<p class="credit">Website by <a href="https://kreativan.dev" target="_blank" rel="noopener">kreativan.dev</a></p>
</main>

<?php if(!$problems): ?>
<div class="progress" id="progress" role="status" tabindex="-1">
	<div class="spinner" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<circle class="track" cx="50" cy="50" r="42" stroke-width="5"/>
			<circle class="outer" cx="50" cy="50" r="42" stroke-width="5"/>
			<circle class="inner-ring" cx="50" cy="50" r="26" stroke-width="4"/>
			<circle class="dot" cx="50" cy="50" r="7"/>
		</svg>
	</div>
	<h2 id="progress-text"></h2>
	<p>This will take a few minutes. Please keep this page open.</p>
</div>
	<script>
		const form = document.getElementById('form');
		const button = form.querySelector('button');
		const statusBox = document.getElementById('status');
		const codeField = document.getElementById('code');

		// the link from package.sh has the code after the "#", so that nobody has to type it
		form.elements.code.value = decodeURIComponent(location.hash.slice(1));
		codeField.hidden = form.elements.code.value !== '';

		const https = document.getElementById('https');
		if(https) https.href = location.href.replace(/^http:/, 'https:');

		document.getElementById('show').addEventListener('change', event => {
			for(const name of ['password', 'repeat']) form.elements[name].type = event.target.checked ? 'text' : 'password';
		});

		function show(text, bad) {
			statusBox.textContent = text;
			statusBox.classList.toggle('bad', !!bad);
			statusBox.hidden = !text;
		}

		function setState(name, label) {
			document.body.dataset.state = name;
			document.getElementById('state').textContent = label;
			// the card is hidden: keep the keyboard and screen readers out of it at once
			document.querySelector('main').inert = ['checking', 'installing'].includes(name);
		}

		function showProgress(name, label, text) {
			setState(name, label);
			document.getElementById('progress-text').textContent = text;
		}

		async function post(action) {
			const data = new FormData(form);
			data.delete('repeat');
			data.set('action', action);
			const response = await fetch(location.pathname, { method: 'POST', body: data });
			const text = await response.text();
			let result;
			try {
				result = JSON.parse(text);
			} catch(e) {
				throw new Error('The server stopped the installation (status ' + response.status + '). Reload this page to see whether you can try again.');
			}
			if(result.error) throw new Error(result.error);
			return result;
		}

		async function get(url) {
			const response = await fetch(url, { cache: 'no-store' });
			return { status: response.status, ok: response.ok, text: await response.text() };
		}

		// does the server follow the rules in .htaccess?
		async function check() {
			const { url, token } = await post('check');
			const page = await get(url + 'some/page/');
			const database = await get(url + 'site/assets/database/check.sqlite');
			await post('cancel');
			if(database.text.includes(token)) {
				throw new Error('Nothing was installed: on this server anyone could download the database of the website, because the server ignores the .htaccess file. The website needs Apache or LiteSpeed with .htaccess (AllowOverride) turned on. Ask your hosting company.');
			}
			if(!page.text.includes(token + ':some/page/')) {
				throw new Error('Nothing was installed: this server does not support the page addresses of the website (status ' + page.status + '). The website needs Apache or LiteSpeed with mod_rewrite and .htaccess turned on. Ask your hosting company.');
			}
		}

		form.addEventListener('submit', async event => {
			event.preventDefault();
			if(form.elements.password.value !== form.elements.repeat.value) return show('The passwords are not the same.', true);
			button.disabled = true;
			try {
				show('');
				showProgress('checking', 'checking', 'Checking the server…');
				document.getElementById('progress').focus();
				await check();
				showProgress('installing', 'installing', 'Installing your website…');
				const site = await post('install');

				setState('done', 'installed');
				form.hidden = true;
				document.getElementById('home').href = site.home;
				document.getElementById('admin').href = site.admin;
				document.getElementById('user').textContent = site.user;
				document.getElementById('deleted').hidden = site.left.length > 0;
				document.getElementById('done').hidden = false;
				const heading = document.getElementById('heading');
				heading.textContent = 'Your website is installed';
				heading.focus();

				const notes = [];
				if(site.left.length) notes.push('Delete these files from the server yourself: ' + site.left.join(', '));
				if(site.htaccess) notes.push('The .htaccess that was here before is now called ' + site.htaccess + '.');
				for(const url of [site.home, site.admin]) {
					const result = await get(url);
					if(!result.ok) notes.push(url + ' does not load (status ' + result.status + '). Send this message to your web developer.');
				}
				if((await get(site.database)).ok) notes.push('Important: the database can be downloaded at ' + site.database + '. Take the website offline and contact your web developer.');
				show(notes.join('\n'), notes.length > 0);
			} catch(error) {
				setState('error', 'not installed');
				show(error.message, true);
				if(error.message.includes('install code')) codeField.hidden = false;
				button.disabled = false;
				button.focus();
			}
		});
	</script>
<?php endif; ?>
</body>
</html>
