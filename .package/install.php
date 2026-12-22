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
		:root { color-scheme: light dark; --line: #8886; --accent: #1d5fd1; --bad: #b3261e; }
		@media (prefers-color-scheme: dark) { :root { --accent: #8ab4f8; --bad: #f2b8b5; } }
		* { box-sizing: border-box; }
		body { font: 1rem/1.5 system-ui, sans-serif; margin: 0; padding: 3rem 1.25rem; }
		main { max-width: 32rem; margin: auto; }
		h1 { font-size: 1.6rem; line-height: 1.25; margin: 0 0 1rem; }
		label { display: block; font-weight: 600; margin-top: 1.25rem; }
		input { display: block; width: 100%; font: inherit; padding: .6rem .7rem; margin-top: .3rem; border: 1px solid var(--line); border-radius: .4rem; }
		small { font-weight: 400; opacity: .75; }
		button { font: inherit; font-weight: 600; margin-top: 1.5rem; padding: .65rem 1.2rem; border: 0; border-radius: .4rem; background: var(--accent); color: Canvas; cursor: pointer; }
		button:disabled { opacity: .5; cursor: default; }
		a { color: var(--accent); }
		.note { border-left: 3px solid var(--line); padding-left: .9rem; margin: 1.25rem 0; white-space: pre-line; }
		.bad { border-color: var(--bad); color: var(--bad); }
		[hidden] { display: none; }
	</style>
</head>
<body>
<main>
	<h1>Install <?php echo h($package['name']); ?></h1>

<?php if($problems): ?>
	<p>The website can't be installed yet:</p>
<?php foreach($problems as $problem): ?>
	<p class="note bad"><?php echo h($problem); ?></p>
<?php endforeach; ?>
	<p><a href="">Check again</a></p>
<?php else: ?>
	<form id="form">
		<p>This server has what the website needs. Enter the install code you received and choose a password for the user "<?php echo h($package['admin']); ?>".</p>
<?php if(!$secure): ?>
		<p class="note bad">This connection is not encrypted, so your password can be intercepted. If the domain has an SSL certificate, open this page with https:// instead.</p>
<?php endif; ?>
		<label>Install code
			<input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false">
		</label>
		<label>New password <small>at least <?php echo INSTALL_MIN_PASSWORD; ?> characters</small>
			<input name="password" type="password" required minlength="<?php echo INSTALL_MIN_PASSWORD; ?>" autocomplete="new-password">
		</label>
		<label>Repeat password
			<input name="repeat" type="password" required autocomplete="new-password">
		</label>
		<button>Install</button>
		<noscript><p class="note bad">Turn on JavaScript to use the installer.</p></noscript>
	</form>
	<p id="status" class="note" role="status" hidden></p>
	<div id="done" hidden>
		<p>The website is installed. The installer and site.zip were deleted from the server.</p>
		<p><a id="home">Open the website</a></p>
		<p><a id="admin">Log in to the admin</a> with the user name "<span id="user"></span>" and your new password.</p>
	</div>

	<script>
		const form = document.getElementById('form');
		const button = form.querySelector('button');
		const statusBox = document.getElementById('status');

		function show(text, bad) {
			statusBox.textContent = text;
			statusBox.classList.toggle('bad', !!bad);
			statusBox.hidden = !text;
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
			if(form.password.value !== form.repeat.value) return show('The passwords are not the same.', true);
			button.disabled = true;
			try {
				show('Checking the server…');
				await check();
				show('Installing. This can take a few minutes, please keep this page open…');
				const site = await post('install');
				form.hidden = true;

				document.getElementById('home').href = site.home;
				document.getElementById('admin').href = site.admin;
				document.getElementById('user').textContent = site.user;
				document.getElementById('done').hidden = false;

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
				show(error.message, true);
				button.disabled = false;
			}
		});
	</script>
<?php endif; ?>
</main>
</body>
</html>
