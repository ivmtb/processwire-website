/**
 * Menu Manager (ProcessMenuManager): htmx + SortableJS + UIkit, vanilla JS
 *
 * - htmx requests are marked as ajax, so ProcessWire returns only the fragment.
 * - Nested drag and drop with SortableJS; on drop the menu's tree is posted to save/
 *   and htmx swaps in the re-rendered menu.
 * - One UIkit modal: htmx loads a form into #MenuManagerModalDialog, this opens it;
 *   the server's "mmClose" trigger closes it.
 * - Items with sub items are collapsed by default; expanded ones are kept per menu in
 *   localStorage.
 * - Server messages arrive as HX-Trigger "mmNotify" and show as UIkit notifications.
 * - htmx confirmations use UIkit's confirm dialog.
 *
 * Copyright 2026 by Ivan Milincic
 */
(function() {
	'use strict';

	var modalSelector = '#MenuManagerModal';

	// ProcessWire detects ajax by X-Requested-With
	document.addEventListener('htmx:configRequest', function(e) {
		e.detail.headers['X-Requested-With'] = 'XMLHttpRequest';
	});

	// ─── Collapsible items: collapsed by default, expanded ids per menu in localStorage ──

	function storageKey(region) {
		return 'MenuManager.expanded.' + region.dataset.menu;
	}

	function getExpanded(region) {
		try { return JSON.parse(localStorage.getItem(storageKey(region)) || '[]'); } catch (err) { return []; }
	}

	function saveCollapsed(region) {
		var ids = [];
		region.querySelectorAll('li.MenuManagerItem').forEach(function(li) {
			if (li.querySelector(':scope > .MenuManagerRow > button.MenuManagerToggle') && !li.classList.contains('is-collapsed')) {
				ids.push(li.dataset.id);
			}
		});
		try { localStorage.setItem(storageKey(region), JSON.stringify(ids)); } catch (err) {}
	}

	function setCollapsed(li, collapsed) {
		var toggle = li.querySelector(':scope > .MenuManagerRow > button.MenuManagerToggle');
		if (!toggle) return; // no sub items
		li.classList.toggle('is-collapsed', collapsed);
		toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
	}

	function applyCollapsed(region) {
		var ids = getExpanded(region);
		region.querySelectorAll('li.MenuManagerItem').forEach(function(li) {
			setCollapsed(li, ids.indexOf(li.dataset.id) === -1);
		});
	}

	document.addEventListener('click', function(e) {
		var toggle = e.target.closest && e.target.closest('#MenuManager button.MenuManagerToggle');
		var all = e.target.closest && e.target.closest('#MenuManager [data-mm="expand-all"], #MenuManager [data-mm="collapse-all"]');
		if (!toggle && !all) return;
		var region = (toggle || all).closest('.MenuManagerMenu');
		if (toggle) {
			var li = toggle.closest('li.MenuManagerItem');
			setCollapsed(li, !li.classList.contains('is-collapsed'));
		} else {
			var collapse = all.dataset.mm === 'collapse-all';
			region.querySelectorAll('li.MenuManagerItem').forEach(function(li) { setCollapsed(li, collapse); });
		}
		saveCollapsed(region);
	});

	// ─── Drag and drop (SortableJS, nested lists) ─────────────────────

	function serialize(ul) {
		if (!ul) return [];
		return Array.prototype.map.call(ul.querySelectorAll(':scope > li.MenuManagerItem'), function(li) {
			return { id: parseInt(li.dataset.id, 10), children: serialize(li.querySelector(':scope > ul.MenuManagerList')) };
		});
	}

	function saveOrder(region) {
		var root = region.querySelector('.MenuManagerTree > ul.MenuManagerList');
		htmx.ajax('POST', region.dataset.saveUrl, {
			source: region,
			target: region,
			swap: 'outerHTML',
			values: { action: 'sort', tree: JSON.stringify(serialize(root)) }
		});
	}

	// while dragging, hovering a collapsed item opens it after a moment so items can be nested
	var openTimer = null;
	var openTarget = null;

	function cancelOpen() {
		clearTimeout(openTimer);
		openTimer = null;
		openTarget = null;
	}

	function initSortable(scope) {
		if (!window.Sortable) return;
		var lists = scope.matches && scope.matches('ul.MenuManagerList') ? [scope] : [];
		lists = lists.concat(Array.prototype.slice.call(scope.querySelectorAll('ul.MenuManagerList')));
		lists.forEach(function(ul) {
			if (ul._mmSortable) return;
			var region = ul.closest('.MenuManagerMenu');
			if (!region) return;
			ul._mmSortable = Sortable.create(ul, {
				group: 'menu-' + region.dataset.menu, // no moving between menus
				handle: '.MenuManagerHandle',
				animation: 150,
				fallbackOnBody: true,
				swapThreshold: 0.65,
				emptyInsertThreshold: 16,
				ghostClass: 'is-ghost',
				chosenClass: 'is-chosen',
				dragClass: 'is-drag',
				onStart: function() { region.classList.add('is-sorting'); },
				onMove: function(evt) {
					var li = evt.related && evt.related.closest('li.MenuManagerItem.is-collapsed');
					if (li === openTarget) return;
					cancelOpen();
					if (!li) return;
					openTarget = li;
					openTimer = setTimeout(function() {
						setCollapsed(li, false);
						saveCollapsed(region);
						cancelOpen();
					}, 600);
				},
				onEnd: function(evt) {
					cancelOpen();
					region.classList.remove('is-sorting');
					if (evt.from === evt.to && evt.oldIndex === evt.newIndex) return;
					saveOrder(region);
				}
			});
		});
	}

	// runs for the initial page and for every fragment htmx swaps in
	htmx.onLoad(function(el) {
		var regions = el.matches && el.matches('.MenuManagerMenu') ? [el] : Array.prototype.slice.call(el.querySelectorAll('.MenuManagerMenu'));
		regions.forEach(applyCollapsed);
		initSortable(el);
	});

	// ─── Modal ────────────────────────────────────────────────────────

	document.addEventListener('htmx:afterSwap', function(e) {
		if (!e.detail.target || e.detail.target.id !== 'MenuManagerModalDialog') return;
		var modal = UIkit.modal(modalSelector);
		if (!modal.isToggled()) modal.show();
		var focus = e.detail.target.querySelector('[autofocus]');
		if (focus) setTimeout(function() { focus.focus(); focus.select && focus.select(); }, 50);
	});

	// server says: show a notification (HX-Trigger: {"mmNotify": {message, status}})
	document.addEventListener('mmNotify', function(e) {
		var d = e.detail || {};
		if (!d.message) return;
		var icon = d.status === 'danger' ? 'warning' : 'check';
		var text = document.createElement('span');
		text.textContent = d.message; // plain text, escaped
		UIkit.notification({
			message: '<span uk-icon="icon: ' + icon + '"></span> ' + text.innerHTML,
			status: d.status || 'success',
			pos: 'top-right',
			timeout: d.status === 'danger' ? 6000 : 2500
		});
	});

	// server says: saved, close the modal (HX-Trigger: mmClose)
	document.addEventListener('mmClose', function() {
		UIkit.modal(modalSelector).hide();
	});

	// item form: show the page select or the URL input for the chosen link type
	document.addEventListener('change', function(e) {
		if (!e.target.matches('.MenuManagerItemForm input[name="link_type"]')) return;
		var form = e.target.form;
		var key = e.target.dataset.key;
		form.querySelectorAll('[data-link]').forEach(function(el) {
			el.hidden = el.dataset.link !== key;
		});
	});

	// ─── Confirmations: UIkit dialog instead of window.confirm ────────

	document.addEventListener('htmx:confirm', function(e) {
		if (!e.detail.question) return;
		e.preventDefault();
		UIkit.modal.confirm(e.detail.question, { stack: true }).then(function() {
			e.detail.issueRequest(true);
		}, function() {});
	});
})();
