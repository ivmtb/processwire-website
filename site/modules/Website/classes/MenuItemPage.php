<?php namespace ProcessWire;

/**
 * Page class of template "menu-item"
 *
 * ~~~~~
 * foreach($website->menu('main')->children() as $item) {
 *   echo "<a href='{$item->href()}'{$item->targetAttr()}>{$item->label()}</a>";
 * }
 * ~~~~~
 *
 * @property string $title
 * @property Page|NullPage $link_type Record under /system/options/link-type/ (key: page|external)
 * @property Page|NullPage $link_page
 * @property string $link_url
 * @property int $new_tab
 *
 * Copyright 2026 by Ivan Milincic
 *
 */
class MenuItemPage extends Page {

	/**
	 * Link type key: Website::linkPage ('page') or Website::linkExternal ('external')
	 *
	 */
	public function linkType(): string {
		$type = $this->getUnformatted('link_type');
		if ($type instanceof Page && $type->id) return (string) $type->getUnformatted('key');
		return Website::linkPage;
	}

	/**
	 * Link URL for the link type, or '' (no page selected, or the page is not viewable)
	 *
	 */
	public function href(): string {
		if ($this->linkType() === Website::linkExternal) return (string) $this->get('link_url');
		$page = $this->getUnformatted('link_page');
		return $page instanceof Page && $page->id && $page->viewable() ? $page->url : '';
	}

	/**
	 * Label for output (entity-encoded)
	 *
	 */
	public function label(): string {
		return (string) $this->getFormatted('title');
	}

	/**
	 * ` target='_blank' rel='noopener'` when new_tab is checked, else ''
	 *
	 */
	public function targetAttr(): string {
		return $this->get('new_tab') ? " target='_blank' rel='noopener'" : '';
	}

	/**
	 * Does this item (or one of its descendants) link to the given page or one of its parents?
	 *
	 */
	public function isActive(Page $current): bool {
		$page = $this->linkType() === Website::linkPage ? $this->getUnformatted('link_page') : null;
		if ($page instanceof Page && $page->id) {
			if ($page->id === $current->id) return true;
			if ($page->id !== 1 && $current->parents()->has($page)) return true;
		}
		foreach ($this->children() as $child) {
			if ($child instanceof MenuItemPage && $child->isActive($current)) return true;
		}
		return false;
	}
}
