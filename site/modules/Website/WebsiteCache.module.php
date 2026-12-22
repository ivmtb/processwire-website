<?php namespace ProcessWire;

/**
 * WebsiteCache
 *
 * Saves pages as static HTML files that Apache serves without starting PHP (see
 * views/website-cache/htaccess.txt, the block for .htaccess). Optional: the Website module
 * works without it.
 *
 * Files are stored by URL, because that is all Apache knows, in /site/assets/WebsiteCache/:
 *
 * - pages/{http|https}/{host}/{path}_.html   the saved pages
 * - .ids/{page id}                           files of a page (languages, page numbers), one per line
 * - .cleared                                 time of the last clear
 * - .lock                                    saving and clearing wait for each other
 *
 * Only what a guest gets for a plain GET request is saved, see isCacheable(). There is no
 * expiry: saving a page clears it, see hookPageChanged().
 *
 * ~~~~~
 * $cache = $modules->get('WebsiteCache');
 * $cache->clearAll();
 * $cache->clearPage($page); // the page and its parents
 * ~~~~~
 *
 * Copyright 2026 by Ivan Milincic
 *
 * @property int|bool $enabled
 * @property array $excludeTemplates Names of templates that are never cached
 *
 * @method bool isCacheable(Page $page, string $html)
 *
 */
class WebsiteCache extends WireData implements Module, ConfigurableModule {

	/** Folder in /site/assets/, also used in .htaccess */
	const dirName = 'WebsiteCache';

	/** Name of the admin page Website → Cache (run by ProcessWebsite) */
	const adminPageName = 'cache';

	/** Changes that can show up on any page (menus, lists of pages), in all languages */
	const structuralChanges = '/^(title|name|status|parent|parent_id|template|sort|sortfield)\d*$/';

	public static function getModuleInfo(): array {
		return [
			'title' => 'Website Cache',
			'version' => 1,
			'summary' => 'Saves pages as static HTML files that are served without PHP',
			'author' => 'Ivan Milincic',
			'icon' => 'bolt',
			'singular' => true,
			'autoload' => true,
			'requires' => ['Website', 'ProcessWebsite'],
		];
	}

	public function __construct() {
		parent::__construct();
		$this->set('enabled', 0);
		$this->set('excludeTemplates', [Website::template_contact]);
	}

	public function init(): void {
		$events = ['savedPageOrField', 'added', 'moved', 'renamed', 'statusChanged', 'templateChanged', 'trashed', 'restored', 'deleted', 'sorted'];
		foreach ($events as $event) $this->addHookAfter("Pages::$event", $this, 'hookPageChanged');
		$this->addHookAfter('Modules::saveConfig', $this, 'hookConfigSaved');
		if ($this->isActive()) {
			// late, to get the output after other hooks changed it
			$this->addHookAfter('ProcessPageView::execute', $this, 'hookSavePage', ['priority' => 1000]);
		}
	}

	/**
	 * Are pages being saved? Not in debug mode: templates and styles change all the time then,
	 * and DartSass compiles styles when a page is requested
	 *
	 */
	public function isActive(): bool {
		return $this->enabled && !$this->wire()->config->debug;
	}

	// ─── Save ────────────────────────────────────────────────────────────

	protected function hookSavePage(HookEvent $event): void {
		$html = $event->return;
		$page = $this->wire()->page;
		if (!is_string($html) || !$page || !$page->id) return;
		$file = $this->requestFile();
		if ($file === '' || !$this->isCacheable($page, $html)) return;
		// ask the server again on every visit, otherwise browsers keep showing the old page
		if (!headers_sent()) header('Cache-Control: no-cache');
		$this->savePage($page, $file, $html);
	}

	/**
	 * May this response be saved and shown to every visitor?
	 *
	 * Hook after it to leave out more pages:
	 *
	 * ~~~~~
	 * $wire->addHookAfter('WebsiteCache::isCacheable', function(HookEvent $event) {
	 *   $page = $event->arguments(0);
	 *   if($page->template->name === 'search') $event->return = false;
	 * });
	 * ~~~~~
	 *
	 * @param Page $page
	 * @param string $html
	 * @return bool
	 *
	 */
	public function ___isCacheable(Page $page, string $html): bool {
		$input = $this->wire()->input;
		$config = $this->wire()->config;

		if (!$this->wire()->user->isGuest() || $config->admin || $config->ajax) return false;
		if (http_response_code() !== 200 || $page->id === $config->http404PageID) return false;
		if (in_array($page->template->name, $this->excludeTemplates, true)) return false;
		if (trim($html) === '') return false;

		// a page's own URL, not an action or URL hook that renders a page. URL segments could
		// be anything, so they could fill the disk
		if ($input->urlSegmentStr() !== '') return false;
		$path = (string) $_SERVER['REQUEST_URI'];
		if (rtrim($path, '/') !== rtrim($input->url(), '/')) return false;

		// HTML only
		foreach (headers_list() as $header) {
			if (preg_match('{^Content-Type:(?!\s*text/html)}i', $header)) return false;
			if (stripos($header, 'Location:') === 0) return false;
		}

		// a form with a CSRF token only works for the visitor it was made for
		return strpos($html, '_post_token') === false;
	}

	/**
	 * File for the current request relative to pages/, or '' when Apache would not look for one
	 *
	 * Must match the rules in views/website-cache/htaccess.txt
	 *
	 */
	protected function requestFile(): string {
		$config = $this->wire()->config;
		$path = (string) ($_SERVER['REQUEST_URI'] ?? '');
		$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
		$root = $config->urls->root;

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') return '';
		if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || !empty($_SERVER['HTTP_HX_REQUEST'])) return '';
		if ($host !== $config->httpHost || !preg_match('/^[a-z0-9][a-z0-9.-]*$/', $host)) return '';
		// no query string, encoded characters, dot files or empty names
		if (!preg_match('{^/[-_.a-zA-Z0-9/]*$}', $path) || preg_match('{//|/\.}', $path)) return '';
		if (strpos($path, $root) !== 0) return '';

		$https = strtolower((string) ($_SERVER['HTTPS'] ?? '')) === 'on'
			|| strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
		if ($https !== (bool) $config->https) return '';

		return ($https ? 'https' : 'http') . "/$host/" . substr($path, strlen($root)) . '_.html';
	}

	protected function savePage(Page $page, string $file, string $html): void {
		$files = $this->wire()->files;
		$path = $this->path();
		if (!is_dir($path) && !$files->mkdir($path, true)) return;
		if (!is_file($path . '.htaccess')) {
			$files->filePutContents($path . '.htaccess',
				"# Written by the WebsiteCache module: browsers ask for a new version on every visit\n" .
				"<IfModule mod_headers.c>\n" .
				"  Header set Cache-Control \"no-cache\"\n" .
				"  Header set X-Website-Cache \"hit\"\n" .
				"</IfModule>\n"
			);
		}

		$this->locked(function() use ($page, $file, $html, $files, $path) {
			// something changed while this page was rendered: it may show the old content
			$cleared = is_file($path . '.cleared') ? (float) file_get_contents($path . '.cleared') : 0.0;
			if ($cleared >= (float) $_SERVER['REQUEST_TIME_FLOAT']) return;

			$target = $path . 'pages/' . $file;
			$dir = dirname($target);
			if (!is_dir($dir) && !$files->mkdir($dir, true)) return;
			if (!is_dir($path . '.ids') && !$files->mkdir($path . '.ids', true)) return;

			// listed first: a file that isn't in the list would never be cleared with its page
			$ids = $path . '.ids/' . $page->id;
			$list = is_file($ids) ? file($ids, FILE_IGNORE_NEW_LINES) : [];
			if (!in_array($file, $list, true) && file_put_contents($ids, "$file\n", FILE_APPEND) === false) return;

			// renamed when complete, so that visitors never get half a page
			$temp = $target . '.tmp';
			if (file_put_contents($temp, $html) !== strlen($html)) {
				@unlink($temp);
				return;
			}
			$files->chmod($temp);
			rename($temp, $target);
		});
	}

	// ─── Clear ───────────────────────────────────────────────────────────

	/**
	 * A page changed: clear it and its parents, or everything when it can be shown anywhere
	 *
	 */
	protected function hookPageChanged(HookEvent $event): void {
		$page = $event->arguments(0);
		if (!$page instanceof Page || !$page->id) return;
		$method = $event->method;

		// repeater items and fieldsets are content of the page they are on
		$isItem = false;
		while ($page instanceof RepeaterPage) {
			$isItem = true;
			$page = $page->getForPage();
		}
		if (!$page->id || !$page->template) return;

		// users, permissions and other admin pages
		$adminId = $this->wire()->config->adminRootPageID;
		if ($page->id === $adminId || $page->parents()->has("id=$adminId")) return;
		if ($page->isTrash() && $method !== 'trashed') return;

		$changes = $method === 'savedPageOrField' ? (array) $event->arguments(1) : [];
		$structural = !$isItem && ($method !== 'savedPageOrField' || preg_grep(self::structuralChanges, $changes));

		// visitors don't see unpublished pages, unless it was unpublished just now
		$statusChanged = in_array($method, ['statusChanged', 'trashed'], true) || in_array('status', $changes, true);
		if ($page->isUnpublished() && !$statusChanged) return;

		// pages without a template file (settings, menus, records) are only shown on other pages
		if ($structural || !$page->template->filenameExists()) {
			$this->clearAll();
		} else {
			$this->clearPage($page);
		}
	}

	protected function hookConfigSaved(HookEvent $event): void {
		$module = $event->arguments(0);
		if (($module instanceof Module ? $module->className() : (string) $module) === $this->className()) $this->clearAll();
	}

	/**
	 * Clear a page and its parents, which often list their children
	 *
	 */
	public function clearPage(Page $page): void {
		$path = $this->path();
		if (!is_dir($path)) return;
		$this->locked(function() use ($page, $path) {
			$this->touchCleared();
			foreach (array_merge([$page->id], $page->parents()->explode('id')) as $id) {
				$ids = $path . '.ids/' . (int) $id;
				if (!is_file($ids)) continue;
				foreach (file($ids, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $file) {
					if (is_file($path . 'pages/' . $file)) unlink($path . 'pages/' . $file);
				}
				unlink($ids);
			}
		});
	}

	/**
	 * Clear all pages
	 *
	 */
	public function clearAll(): void {
		$path = $this->path();
		if (!is_dir($path)) return;
		$old = [];
		$this->locked(function() use ($path, &$old) {
			$this->touchCleared();
			// renaming is instant, so no visitor gets an old page while the files are deleted
			foreach (['pages', '.ids'] as $name) {
				$to = $path . '.old-' . uniqid('', true) . '-' . ltrim($name, '.');
				if (is_dir($path . $name) && rename($path . $name, $to)) $old[] = $to;
			}
		});
		foreach ($old as $dir) $this->wire()->files->rmdir($dir, true);
	}

	/** Pages whose rendering started before this moment are not saved */
	protected function touchCleared(): void {
		file_put_contents($this->path() . '.cleared', sprintf('%.6F', microtime(true)));
	}

	protected function locked(callable $callback): void {
		$lock = fopen($this->path() . '.lock', 'c');
		if (!$lock) return;
		if (flock($lock, LOCK_EX)) $callback();
		fclose($lock); // also unlocks
	}

	// ─── Information ─────────────────────────────────────────────────────

	/** Folder of the cache, with trailing slash */
	public function path(): string {
		return $this->wire()->config->paths->assets . self::dirName . '/';
	}

	/** Number of saved files (a page has one per language and page number) */
	public function count(): int {
		$path = $this->path() . 'pages/';
		if (!is_dir($path)) return 0;
		$count = 0;
		$files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
		foreach ($files as $file) {
			if (str_ends_with($file->getFilename(), '_.html')) $count++;
		}
		return $count;
	}

	/** The block to add to .htaccess */
	public function htaccessBlock(): string {
		return (string) file_get_contents(__DIR__ . '/views/website-cache/htaccess.txt');
	}

	/**
	 * State of the block in .htaccess
	 *
	 * @return string ok, missing, changed (differs from the module's version) or order (below ProcessWire's rule)
	 *
	 */
	public function htaccessStatus(): string {
		$file = $this->wire()->config->paths->root . '.htaccess';
		$clean = static fn(string $s): string => trim((string) preg_replace('/\s+/', ' ', $s));
		$htaccess = is_readable($file) ? $clean((string) file_get_contents($file)) : '';
		if (strpos($htaccess, 'START WEBSITE CACHE') === false) return 'missing';
		$block = strpos($htaccess, $clean($this->htaccessBlock()));
		if ($block === false) return 'changed';
		// without the comments, which mention the rule too
		$rule = strrpos($htaccess, ' RewriteRule ^(.*)$ index.php?it=$1 [L,QSA]');
		return $rule !== false && $rule < $block ? 'order' : 'ok';
	}

	/**
	 * What keeps the cache from working, as messages for the admin; empty when it works
	 *
	 */
	public function problems(): array {
		$problems = [];
		if (!$this->enabled) $problems[] = $this->_('The cache is turned off in the module settings.');
		if ($this->wire()->config->debug) $problems[] = $this->_('No pages are saved while debug mode is on.');
		$messages = [
			'missing' => $this->_('The block for .htaccess is missing: pages are saved, but not served.'),
			'changed' => $this->_('The block in .htaccess differs from the one of this module version.'),
			'order' => $this->_('The block in .htaccess must be above the ProcessWire rule that ends in index.php?it=$1.'),
		];
		$status = $this->htaccessStatus();
		if (isset($messages[$status])) $problems[] = $messages[$status];
		return $problems;
	}

	/** The admin page Website → Cache */
	public function adminPage(): Page {
		return $this->wire()->pages->get('template=admin, name=' . self::adminPageName . ', parent.name=website, include=all');
	}

	// ─── Module ──────────────────────────────────────────────────────────

	public function getModuleConfigInputfields(InputfieldWrapper $inputfields): InputfieldWrapper {
		$modules = $this->wire()->modules;
		$sanitizer = $this->wire()->sanitizer;

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'enabled');
		$f->label = $this->_('Save pages as static files');
		$f->description = $this->_('Never for logged-in users, form submissions, URLs with a query string or URL segments, and pages with a form that has a CSRF token.');
		$f->notes = $this->_('Saving these settings clears the cache. Clear it after changing template files or styles too.');
		if ($this->enabled) $f->attr('checked', 'checked');
		$inputfields->add($f);

		/** @var InputfieldAsmSelect $f */
		$f = $modules->get('InputfieldAsmSelect');
		$f->attr('name', 'excludeTemplates');
		$f->label = $this->_('Templates that are never saved');
		$f->description = $this->_('For pages that are different for each visitor.');
		foreach ($this->wire()->templates as $template) {
			if ($template->filenameExists() && $template->name !== 'admin') $f->addOption($template->name, $template->get('label|name'));
		}
		$f->attr('value', $this->excludeTemplates);
		$inputfields->add($f);

		$status = $this->htaccessStatus();
		/** @var InputfieldTextarea $f */
		$f = $modules->get('InputfieldTextarea');
		$f->attr('id+name', '_htaccess');
		$f->attr('value', $this->htaccessBlock());
		$f->attr('rows', 20);
		$f->attr('readonly', 'readonly');
		$f->attr('onclick', 'this.select()');
		$f->attr('style', 'font-family:monospace;white-space:pre;overflow-x:auto');
		$f->label = $status === 'ok' ? $this->_('Block for .htaccess (already added)') : $this->_('Block for .htaccess (to do)');
		$f->description = $this->_('Copy this into the .htaccess file in the root folder of the website, directly above the line "# PW-PAGENAME". It lets Apache serve the saved pages without starting PHP. To update it, replace everything from START to END WEBSITE CACHE.');
		$f->notes = $this->_('For Apache and LiteSpeed. Nginx does not read .htaccess and needs its own rules.');
		$f->collapsed = $status === 'ok' ? Inputfield::collapsedYes : Inputfield::collapsedNo;
		$inputfields->add($f);

		$page = $this->adminPage();
		/** @var InputfieldMarkup $f */
		$f = $modules->get('InputfieldMarkup');
		$f->label = $this->_('Status');
		$out = '';
		foreach ($this->problems() as $problem) $out .= '<li>' . $sanitizer->entities($problem) . '</li>';
		$out = $out === '' ? '<p>' . $this->_('The cache is working.') . '</p>' : "<ul>$out</ul>";
		if ($page->id) $out .= "<p><a href='$page->url'>" . $this->_('Clear the cache in Website → Cache') . '</a></p>';
		$f->value = $out;
		$inputfields->prepend($f);

		return $inputfields;
	}

	public function ___install(): void {
		$pages = $this->wire()->pages;
		if ($this->adminPage()->id) return;
		$parent = $pages->get('template=admin, name=website, parent=' . $this->wire()->config->adminRootPageID . ', include=all');
		if (!$parent->id) throw new WireException('The admin page "Website" does not exist');
		$page = $pages->newPage(['template' => 'admin', 'parent' => $parent, 'name' => self::adminPageName]);
		$page->title = 'Cache';
		$page->process = 'ProcessWebsite';
		$page->save();
	}

	public function ___uninstall(): void {
		$page = $this->adminPage();
		if ($page->id) $this->wire()->pages->delete($page);
		$path = $this->path();
		if (is_dir($path)) $this->wire()->files->rmdir($path, true);
	}
}
