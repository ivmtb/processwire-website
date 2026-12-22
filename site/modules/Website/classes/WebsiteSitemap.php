<?php namespace ProcessWire;

/**
 * XML sitemap at /sitemap.xml, with one entry per page and language
 *
 * Lists the pages a guest can view, except hidden ones. When a page is available in two or
 * more languages, each entry also lists all its language versions (hreflang), with the same
 * URLs and codes as the hreflang tags of components/global/meta.php.
 *
 * To leave out more pages, e.g. in /site/ready.php:
 *
 * ~~~~~
 * $wire->addHookAfter('WebsiteSitemap::includesPage', function(HookEvent $event) {
 *   $page = $event->arguments(0);
 *   if($page->template->name === 'landing-page') $event->return = false;
 * });
 * ~~~~~
 *
 * Copyright 2026 by Ivan Milincic
 *
 * @method bool includesPage(Page $page)
 *
 */
class WebsiteSitemap extends Wire {

	/**
	 * Render the sitemap as a guest sees the site, whoever requests it
	 *
	 */
	public function render(): string {
		// languageCode()
		include_once($this->wire()->config->paths->templates . '_func.php');

		$users = $this->wire()->users;
		$user = $this->wire()->user;
		$users->setCurrentUser($users->getGuestUser());
		try {
			$entries = $this->renderEntries();
		} finally {
			$users->setCurrentUser($user);
		}

		return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
			'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n" .
			$entries .
			"</urlset>\n";
	}

	/**
	 * Is this page listed? Called for pages that a guest can view and that aren't hidden
	 *
	 */
	protected function ___includesPage(Page $page): bool {
		return $page->id !== (int) $this->wire()->config->http404PageID;
	}

	/**
	 * The <url> entries of all listed pages
	 *
	 */
	protected function renderEntries(): string {
		// only templates with a template file have pages on the front end
		$templates = [];
		foreach ($this->wire()->templates as $template) {
			if ($template->flags & Template::flagSystem || !$template->filenameExists()) continue;
			$templates[] = $template->name;
		}
		if (!$templates) return '';

		$out = '';
		$pages = $this->wire()->pages->findMany('template=' . implode('|', $templates) . ', sort=id');
		foreach ($pages as $page) {
			if (!$page->viewable() || !$this->includesPage($page)) continue;
			$out .= $this->renderPage($page);
		}
		return $out;
	}

	/**
	 * The <url> entries of a page, one per language it is available in
	 *
	 */
	protected function renderPage(Page $page): string {
		$urls = $this->pageUrls($page);
		$lastmod = $page->modified ? "\t\t<lastmod>" . date('c', $page->modified) . "</lastmod>\n" : '';

		$alternates = '';
		if (count($urls) > 1) {
			$default = $this->wire()->languages->getDefault();
			// x-default repeats the default language
			foreach ($urls + ['x-default' => $urls[languageCode($default)]] as $code => $url) {
				$alternates .= "\t\t<xhtml:link rel=\"alternate\" hreflang=\"{$this->escape($code)}\" href=\"{$this->escape($url)}\"/>\n";
			}
		}

		$out = '';
		foreach ($urls as $url) {
			$out .= "\t<url>\n\t\t<loc>{$this->escape($url)}</loc>\n$lastmod$alternates\t</url>\n";
		}
		return $out;
	}

	/**
	 * Absolute URLs of a page by language code, default language first
	 *
	 * @return array<string, string>
	 *
	 */
	protected function pageUrls(Page $page): array {
		$input = $this->wire()->input;
		$languages = $this->wire()->languages;
		$options = ['page' => $page, 'urlSegments' => false, 'pageNum' => false, 'queryString' => false];

		// without LanguageSupportPageNames all languages share one URL
		if (!$languages || !$this->wire()->modules->isInstalled('LanguageSupportPageNames')) {
			return [languageCode() => $input->canonicalUrl($options)];
		}

		$default = $languages->getDefault();
		$urls = [languageCode($default) => $input->canonicalUrl(['language' => $default] + $options)];
		if ($page->template->noLang) return $urls;

		foreach ($languages as $language) {
			if ($language->isDefault() || !$page->viewable($language)) continue;
			$url = $input->canonicalUrl(['language' => $language] + $options);
			// e.g. a homepage without a name in this language: not a URL of its own
			if (in_array($url, $urls, true)) continue;
			$urls[languageCode($language)] = $url;
		}
		return $urls;
	}

	protected function escape(string $value): string {
		return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}
}
