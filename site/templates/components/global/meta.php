<?php

namespace ProcessWire;

/**
 * Component: meta
 *
 * Everything in <head> that describes the page: charset, viewport, title, description,
 * robots, canonical, hreflang, pagination, Open Graph and Twitter tags. Stylesheets and
 * scripts stay in the layout.
 *
 * Title, description and image come from the first of these that has a value: the prop, the
 * page's SEO tab (field seo), the page's own title, summary and image. Layouts pass on `$page->metaTags`, a runtime property that a template file can set:
 *
 * ~~~~~
 * // in a layout
 * <?= component('global/meta', is_array($page->metaTags) ? $page->metaTags : []) ?>
 *
 * // in a template file, before any output
 * $page->metaTags = ['title' => 'Search results', 'noindex' => true];
 * ~~~~~
 *
 * Props (all optional):
 * - title (string): Page title, without the site name (default: SEO title, then title field)
 * - description (string): Shortened to 160 characters (default: SEO description, then summary field)
 * - image (Pageimage|string|null): Share image, or its absolute URL (default: SEO image, then image field); null for none
 * - canonical (string): Absolute URL (default: this page, with URL segments and page number)
 * - noindex (bool): Keep the page out of search engines (default: true on the 404 page only)
 *
 * Prev and next links appear when the template file has rendered a pager (renderPager()).
 *
 * Hreflang tags appear once LanguageSupportPageNames is installed and the page is viewable
 * in two or more languages. Their codes come from languageCode() in _func.php.
 *
 */

/** @var Page $page */
/** @var Config $config */
/** @var Modules $modules */
/** @var Sanitizer $sanitizer */
/** @var WireInput $input */
/** @var Languages|null $languages */
/** @var Website $website */
/** @var array $props */

// Plain text from a field value or prop, whether or not it is already entity-encoded
$text = static function ($value) use ($sanitizer): string {
	$value = $sanitizer->unentities(strip_tags((string) $value));
	return trim(preg_replace('/\s+/u', ' ', $value));
};

// SEO tab of the page editor, on templates that have the field
$seo = $page->template->hasField(Website::field_seo) ? $page->get(Website::field_seo) : null;

$siteName = $text($website->setting(Website::field_site_name));
$title = $text($props['title'] ?? ($seo?->title ?: $page->title));
$fullTitle = $siteName === '' || $siteName === $title ? $title : trim("$title | $siteName", ' |');

$description = $text($props['description'] ?? ($seo?->summary ?: $page->get('summary')));
if (mb_strlen($description) > 160) $description = $sanitizer->truncate($description, 160);

$is404 = $page->id === (int) $config->http404PageID;
$noindex = (bool) ($props['noindex'] ?? $is404);

// The 404 page is output at any URL, so it has no canonical URL of its own
$canonical = $props['canonical'] ?? ($is404 ? '' : $input->canonicalUrl(['queryString' => false]));

$hreflangs = [];
if (!$noindex && $languages && $modules->isInstalled('LanguageSupportPageNames')) {
	foreach ($languages as $language) {
		if (!$page->viewable($language)) continue;
		$url = $input->canonicalUrl(['language' => $language, 'queryString' => false]);
		$hreflangs[languageCode($language)] = $url;
		if ($language->isDefault()) $hreflangs['x-default'] = $url;
	}
	// x-default repeats the default language, so it doesn't count as a language
	if (count(array_diff_key($hreflangs, ['x-default' => ''])) < 2) $hreflangs = [];
}

$image = array_key_exists('image', $props) ? $props['image'] : (($seo ? pageImage($seo) : null) ?? pageImage($page));
$imageUrl = is_string($image) ? $image : '';
$imageAlt = '';
$imageSize = null;
// Social networks don't show SVG images
if ($image instanceof Pageimage && $image->ext !== 'svg') {
	$imageAlt = $text($image->description);
	$imageSize = $image->size(1200, 630);
	$imageUrl = $imageSize->httpUrl();
}

// name => content, empty values are left out
$names = [
	'description' => $description,
	'robots' => $noindex ? 'noindex, follow' : '',
	'twitter:card' => $imageUrl !== '' ? 'summary_large_image' : 'summary',
];

// property => content, empty values are left out
$properties = [
	'og:type' => 'website',
	'og:site_name' => $siteName,
	'og:title' => $title,
	'og:description' => $description,
	'og:url' => $canonical,
	'og:image' => $imageUrl,
	'og:image:width' => $imageSize ? $imageSize->width() : '',
	'og:image:height' => $imageSize ? $imageSize->height() : '',
	'og:image:alt' => $imageAlt,
];

?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title><?= $sanitizer->entities($fullTitle) ?></title>
<?php foreach ($names as $name => $content): if ((string) $content === '') continue; ?>
<meta name="<?= $name ?>" content="<?= $sanitizer->entities($content) ?>">
<?php endforeach; ?>
<?php if ($canonical): ?>
<link rel="canonical" href="<?= $sanitizer->entities($canonical) ?>">
<?php endif; ?>
<?= $config->pagerHeadTags /* prev and next links, set by MarkupPagerNav */ ?>

<?php foreach ($hreflangs as $code => $url): ?>
<link rel="alternate" hreflang="<?= $sanitizer->entities($code) ?>" href="<?= $sanitizer->entities($url) ?>">
<?php endforeach; ?>
<?php foreach ($properties as $property => $content): if ((string) $content === '') continue; ?>
<meta property="<?= $property ?>" content="<?= $sanitizer->entities((string) $content) ?>">
<?php endforeach; ?>
