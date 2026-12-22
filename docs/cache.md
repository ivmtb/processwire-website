# Page cache

The optional module `WebsiteCache` (`site/modules/Website/WebsiteCache.module.php`) saves pages as static HTML files. Apache serves them without starting PHP or opening the database.

The first visitor of a page gets it from ProcessWire, and the result is saved in `site/assets/WebsiteCache/`. Everyone after that gets the file, until the page is cleared.

## Turning it on

`site/migrate.php` installs the module, turned off.

1. Go to **Modules → Configure → Website Cache** and check **Save pages as static files**.
2. Make sure the rules are in `.htaccess`: the section between `START WEBSITE CACHE` and `END WEBSITE CACHE`. This project has them. For another site, copy the block from the module settings, which also show whether it is missing or outdated.
3. Turn off `$config->debug`. In debug mode no pages are saved, so the cache doesn't get in the way during development.

To check it, open a page twice in a private window. The second response has the header `X-Website-Cache: hit`.

Nginx doesn't read `.htaccess` and needs its own rules.

## What is never cached

- Requests of logged-in users, form submissions, AJAX and htmx requests
- URLs with a query string or URL segments
- Anything other than an HTML page with status 200, and everything under `/actions/`
- Templates excluded in the module settings (by default `contact`)
- Pages with a CSRF token, because the token belongs to one visitor

Other output that differs per visitor isn't detected. Exclude its template, load that part with htmx, or use the hook:

```php
$wire->addHookAfter('WebsiteCache::isCacheable', function(HookEvent $event) {
	$page = $event->arguments(0);
	if($page->template->name === 'search') $event->return = false;
});
```

## What clears it

| Change | Clears |
| --- | --- |
| Content of a page | The page and its parents |
| Title, name, status, parent, template or order; a page added or deleted | Everything |
| Menus, settings and other pages without a template file | Everything |
| The module settings | Everything |
| **Clear cache** in **Website → Cache** or in the Menu Manager | Everything |

There is no expiry. Clear the cache yourself:

- after deploying changed template files, components or styles
- when a page shows content of a page that isn't below it, such as related pages
- when output depends on the date

From code:

```php
$cache = $modules->get('WebsiteCache');
$cache->clearPage($page); // the page and its parents
$cache->clearAll();
```
