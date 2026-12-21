<?php namespace ProcessWire;

/**
 * DartSass
 *
 * Compiles SCSS with the Dart Sass standalone binary. The CSS is rebuilt on request when any
 * watched source file is newer than the output, then served as a static file. Meant for
 * development, where the binary is installed; commit the compiled CSS and production only
 * serves it. See API.md.
 *
 * API: `$sass` (or `wire('sass')`)
 *
 * ~~~~~
 * // paths relative to /site/templates/
 * <link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
 * ~~~~~
 *
 * Settings, all optional, in /site/config.php:
 *
 * ~~~~~
 * $config->dartSass = [
 *   'enabled' => true,          // compile when sources change (default: $config->debug)
 *   'binary' => 'sass',         // path to the Dart Sass executable (default: 'sass' on PATH)
 *   'style' => 'compressed',    // or 'expanded'
 *   'sourceMap' => false,       // write a .map file next to the output (best with 'expanded')
 *   'loadPaths' => ['lib'],     // relative to /site/templates/, or absolute
 *   'watch' => ['components'],  // more folders whose source files trigger a rebuild
 *   'prefix' => 'bs-',          // custom property prefix, '' to disable
 * ];
 * ~~~~~
 *
 * Copyright 2026 by Ivan Milincic
 *
 */
class DartSass extends WireData implements Module {

	/** Custom property names that already carry a prefix and are left alone */
	const prefixIgnore = ['bs-', 'bd-'];

	public static function getModuleInfo(): array {
		return [
			'title' => 'Dart Sass',
			'version' => 1,
			'summary' => 'Compiles SCSS with the Dart Sass binary when sources change',
			'author' => 'Ivan Milincic',
			'icon' => 'css3',
			'singular' => true,
			'autoload' => true,
			'requires' => ['ProcessWire>=3.0.200', 'PHP>=8.2'],
		];
	}

	public function __construct() {
		parent::__construct();
		$this->setArray([
			'enabled' => null,
			'binary' => 'sass',
			'style' => 'compressed',
			'sourceMap' => false,
			'loadPaths' => ['lib'],
			'watch' => [],
			'prefix' => 'bs-',
		]);
	}

	public function init(): void {
		$config = $this->wire()->config;
		$custom = $config->get('dartSass');
		if (is_array($custom)) $this->setArray($custom);
		if ($this->get('enabled') === null) $this->set('enabled', (bool) $config->debug);
		$this->wire('sass', $this);
	}

	/**
	 * Compile $input to $output when needed, and return the output URL with a version query
	 *
	 * @param string $input SCSS entry file, relative to /site/templates/ or absolute
	 * @param string $output CSS file to write, relative to /site/templates/ or absolute
	 * @return string URL of the CSS file, e.g. /site/templates/assets/css/main.css?v=1766321234
	 * @throws WireException when compiling fails in debug mode, or there is no output to serve
	 *
	 */
	public function compile(string $input, string $output): string {
		$input = $this->path($input);
		$output = $this->path($output);

		if ($this->get('enabled') && $this->needsCompile($input, $output)) {
			$this->run($input, $output);
		}

		if (!is_file($output)) {
			throw new WireException("DartSass: $output does not exist and compiling is disabled");
		}

		$config = $this->wire()->config;
		$url = $config->urls->root . substr($output, strlen($config->paths->root));
		return $url . '?v=' . filemtime($output);
	}

	/**
	 * Is the output missing or older than any watched source file?
	 *
	 * Watched: the entry file's folder, the load paths and the 'watch' folders, recursively.
	 * File times have one-second resolution, so a source saved in the same second as the
	 * build counts as newer: at worst one extra rebuild, never a missed edit.
	 *
	 * @param string $input Absolute path of the entry file
	 * @param string $output Absolute path of the CSS file
	 *
	 */
	public function needsCompile(string $input, string $output): bool {
		if (!is_file($output)) return true;
		$built = filemtime($output);
		if (filemtime($input) >= $built) return true;
		$dirs = array_merge([dirname($input)], (array) $this->get('loadPaths'), (array) $this->get('watch'));
		foreach (array_unique(array_map([$this, 'path'], $dirs)) as $dir) {
			if (!is_dir($dir)) continue;
			$files = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
			);
			foreach ($files as $file) {
				/** @var \SplFileInfo $file */
				if (!in_array($file->getExtension(), ['scss', 'sass', 'css'], true)) continue;
				if ($file->getPathname() === $output) continue;
				if ($file->getMTime() >= $built) return true;
			}
		}
		return false;
	}

	/**
	 * Add a prefix to custom property names, as postcss-prefix-custom-properties does
	 *
	 * Bootstrap 6's Sass emits unprefixed names (`--gutter-x`) and its build adds `bs-` with
	 * PostCSS; its JS reads the prefixed names. This prefixes declarations (`--x: …`), the first
	 * argument of `var()` and `@property` names, leaving names in self::prefixIgnore alone.
	 *
	 * @param string $css
	 * @param string $prefix e.g. 'bs-'; '' returns $css unchanged
	 *
	 */
	public function prefixCustomProperties(string $css, string $prefix): string {
		if ($prefix === '') return $css;
		$skip = '(?!' . implode('|', array_map(fn($p) => preg_quote($p, '/'), self::prefixIgnore)) . ')';
		return preg_replace([
			'/(?<=[{;\s])--' . $skip . '(?=[\w-]+\s*:)/',
			'/(var\(\s*)--' . $skip . '(?=[\w-])/',
			'/(@property\s+)--' . $skip . '(?=[\w-])/',
		], [
			'--' . $prefix,
			'$1--' . $prefix,
			'$1--' . $prefix,
		], $css);
	}

	/**
	 * Run Dart Sass into a temporary file, prefix custom properties, then move it into place
	 *
	 * @throws WireException
	 *
	 */
	protected function run(string $input, string $output): void {
		$binary = (string) $this->get('binary');
		$sourceMap = (bool) $this->get('sourceMap');
		$dir = dirname($output);
		if (!is_dir($dir)) $this->wire()->files->mkdir($dir, true);
		$tmp = $dir . '/.' . basename($output) . '.' . getmypid() . '.tmp';

		$cmd = [$binary, '--style=' . $this->get('style'), '--no-error-css', '--quiet-deps'];
		foreach ((array) $this->get('loadPaths') as $path) $cmd[] = '--load-path=' . $this->path($path);
		$cmd[] = $sourceMap ? '--source-map' : '--no-source-map';
		$cmd[] = $input;
		$cmd[] = $tmp;

		$pipes = [];
		$proc = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
		if (!is_resource($proc)) {
			$this->fail("could not run '$binary'", $output);
			return;
		}
		$stdout = stream_get_contents($pipes[1]);
		$stderr = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		$status = proc_close($proc);

		if ($status !== 0 || !is_file($tmp)) {
			$this->cleanup($tmp);
			// 127: no such executable (the command runs without a shell)
			$message = $status === 127 ? "'$binary' not found" : trim($stderr . "\n" . $stdout);
			$this->fail($message, $output);
			return;
		}
		if (trim($stderr) !== '') $this->wire()->log->save('dart-sass', trim($stderr));

		$css = (string) file_get_contents($tmp);
		$css = $this->prefixCustomProperties($css, (string) $this->get('prefix'));
		if ($sourceMap) {
			// Dart Sass points the map comment at the temporary name
			$css = str_replace('sourceMappingURL=' . basename($tmp) . '.map', 'sourceMappingURL=' . basename($output) . '.map', $css);
			if (is_file("$tmp.map")) rename("$tmp.map", "$output.map");
		} else if (is_file("$output.map")) {
			unlink("$output.map");
		}
		file_put_contents($tmp, $css);
		rename($tmp, $output);
	}

	/**
	 * Log a failure and throw, except outside debug mode when an older output can be served
	 *
	 * @throws WireException
	 *
	 */
	protected function fail(string $message, string $output): void {
		$this->wire()->log->save('dart-sass', $message);
		if (is_file($output) && !$this->wire()->config->debug) return;
		throw new WireException("DartSass: $message");
	}

	protected function cleanup(string $tmp): void {
		foreach ([$tmp, "$tmp.map"] as $file) if (is_file($file)) unlink($file);
	}

	/**
	 * Absolute path for a path relative to /site/templates/
	 *
	 */
	protected function path(string $path): string {
		if (str_starts_with($path, '/')) return rtrim($path, '/');
		return rtrim($this->wire()->config->paths->templates . $path, '/');
	}
}
