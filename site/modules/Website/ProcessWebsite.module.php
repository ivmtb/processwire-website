<?php namespace ProcessWire;

/**
 * ProcessWebsite
 *
 * Admin menu "Website". The page itself and its "Settings" child page (both run this
 * process) open the system page in the page editor; "Menu Manager" is ProcessMenuManager.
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
	 * Website: opens the settings (system page editor)
	 *
	 */
	public function ___execute(): string {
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
}
