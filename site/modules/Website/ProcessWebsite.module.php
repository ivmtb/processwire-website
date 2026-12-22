<?php namespace ProcessWire;

/**
 * ProcessWebsite
 *
 * Admin menu "Website". The page itself and its "Settings" child page (both run this
 * process) open the system page in the page editor; "Menu Manager" is ProcessMenuManager.
 * The child page "Cache" also runs this process; it exists when WebsiteCache is installed.
 *
 * Copyright 2026 by Ivan Milincic
 *
 */
class ProcessWebsite extends Process implements Module {

	public static function getModuleInfo(): array {
		return [
			'title' => 'Website',
			'version' => 1,
			'summary' => 'Website admin menu: settings and site content that is not on the front end',
			'author' => 'Ivan Milincic',
			'icon' => 'globe',
			'requires' => ['Website'],
			// created by migrations/permissions/website-settings.php
			'permission' => 'website-settings',
			'page' => [
				'name' => 'website',
				'parent' => 'admin',
				'title' => 'Website',
			],
		];
	}

	/**
	 * Website: opens the settings (system page editor), or the cache screen on the page "Cache"
	 *
	 */
	public function ___execute(): string {
		$modules = $this->wire()->modules;
		if ($modules->isInstalled('WebsiteCache')) {
			/** @var WebsiteCache $cache */
			$cache = $modules->get('WebsiteCache');
			if ($this->wire()->page->id === $cache->adminPage()->id) return $this->renderCache($cache);
		}
		return $this->executeSettings();
	}

	/**
	 * Settings: redirect to the system page editor
	 *
	 */
	public function ___executeSettings(): string {
		$this->headline($this->_('Settings'));
		$page = $this->wire()->modules->get('Website')->systemPage();
		if (!$page->id) {
			$this->error($this->_('The system page does not exist. Run the migrations (Modules → Refresh).'));
			return '';
		}
		if (!$page->editable()) throw new WirePermissionException($this->_('You may not edit the system page.'));
		$this->wire()->session->location($page->editUrl());
		return '';
	}

	/**
	 * Cache: status and the button that clears it
	 *
	 */
	protected function renderCache(WebsiteCache $cache): string {
		$modules = $this->wire()->modules;
		$session = $this->wire()->session;
		$this->headline($this->_('Cache'));

		if ($this->wire()->input->post('clear_cache')) {
			if ($session->CSRF->hasValidToken()) {
				$cache->clearAll();
				$this->message($this->_('The cache is cleared.'));
			} else {
				$this->error($this->_('The page expired. Please try again.'));
			}
			$session->location($this->wire()->page->url);
		}

		foreach ($cache->problems() as $problem) $this->warning($problem);

		/** @var InputfieldForm $form */
		$form = $modules->get('InputfieldForm');
		$form->attr('method', 'post');
		$form->attr('action', './');

		/** @var InputfieldMarkup $f */
		$f = $modules->get('InputfieldMarkup');
		$f->label = $this->_('Saved pages');
		$f->value = '<p>' . sprintf($this->_('Saved pages: %d'), $cache->count()) . '</p><p>' .
			$this->_('Saving a page clears that page and its parents. Changes to titles, URLs, menus and settings clear everything. Clear the cache yourself when a page still shows old content.') .
			'</p>';
		$form->add($f);

		/** @var InputfieldSubmit $f */
		$f = $modules->get('InputfieldSubmit');
		$f->attr('name', 'clear_cache');
		$f->attr('value', $this->_('Clear cache'));
		$f->icon = 'trash-o';
		$form->add($f);

		if ($this->wire()->user->isSuperuser()) {
			/** @var InputfieldButton $f */
			$f = $modules->get('InputfieldButton');
			$f->href = $modules->getModuleEditUrl('WebsiteCache');
			$f->value = $this->_('Settings');
			$f->icon = 'cog';
			$f->setSecondary();
			$form->add($f);
		}

		return $form->render();
	}
}
