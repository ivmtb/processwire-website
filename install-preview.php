<?php

/**
 * Preview of the page of .package/install.php, to work on its design
 *
 * Open /install-preview.php on the DDEV site. All answers of the server are simulated: nothing gets
 * installed, changed or deleted. Only works in DDEV, and package.sh leaves it out of the package.
 *
 */

if(getenv('IS_DDEV_PROJECT') !== 'true') {
	http_response_code(404);
	exit;
}

$scenarios = [
	'ok' => 'Install works',
	'field' => 'Link without code',
	'http' => 'No https',
	'problems' => 'Requirements missing',
	'code' => 'Wrong code',
	'server' => 'Server not suitable',
	'notes' => 'Installed with warnings',
];
$scenario = isset($_GET['scenario'], $scenarios[$_GET['scenario']]) ? $_GET['scenario'] : 'ok';

// what the page needs from the first part of install.php
define('INSTALL_MIN_PASSWORD', 10);
$package = ['name' => getenv('DDEV_PROJECT') ?: 'Website', 'admin' => 'admin'];
$secure = $scenario !== 'http';
$problems = $scenario !== 'problems' ? [] : [
	'PHP 7.4.33 is too old. Choose PHP 8.1 or newer in the control panel of your hosting.',
	'These PHP extensions are missing: gd, zip. They can often be turned on in the control panel of your hosting.',
	'site.zip is missing. Upload it to the same folder as install.php.',
];

function h($text) {
	return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$source = (string) file_get_contents(__DIR__ . '/.package/install.php');
$start = strpos($source, '<!DOCTYPE html>');
if($start === false) exit('Could not find the page in .package/install.php.');

ob_start();
eval('?>' . substr($source, $start));
$page = ob_get_clean();

// replaces fetch(), so that no request leaves the page
$mock = <<<'HTML'
<script>
	if(SCENARIO !== 'field') history.replaceState(null, '', '#ABCDE-FGHJK-LMNPQ-RSTUV');
	window.fetch = async (url, options = {}) => {
		const scenario = SCENARIO;
		const action = options.body ? options.body.get('action') : '';
		const wait = { check: 1200, install: 5000 }[action] || 100;
		await new Promise(resolve => setTimeout(resolve, wait));
		const json = data => new Response(JSON.stringify(data));
		if(action === 'check' && scenario === 'code') return json({ error: 'The install code is wrong.' });
		if(action === 'check') return json({ url: '/preview/', token: 'token' });
		if(action === 'cancel') return json([]);
		if(action === 'install') return json({
			home: '/', admin: '/admin/', database: '/database.sqlite', user: 'admin',
			left: scenario === 'notes' ? ['site.zip', 'install.php'] : [],
			htaccess: scenario === 'notes' ? '.htaccess.before-install' : '',
		});
		if(url.endsWith('/some/page/')) return new Response('token:some/page/');
		if(url.endsWith('/check.sqlite')) return scenario === 'server' ? new Response('token') : new Response('', { status: 403 });
		if(url.endsWith('.sqlite')) return new Response('', { status: 403 });
		return new Response('', { status: scenario === 'notes' && url === '/admin/' ? 500 : 200 });
	};
	addEventListener('DOMContentLoaded', () => {
		const form = document.getElementById('form');
		if(!form) return;
		form.elements.password.value = form.elements.repeat.value = 'preview-password';
	});
</script>
HTML;

$links = '';
foreach($scenarios as $name => $label) {
	$current = $name === $scenario ? ' aria-current="page" style="font-weight:700;text-decoration:none"' : '';
	$links .= "<a href=\"?scenario=$name\"$current>" . h($label) . '</a>';
}
$nav = '<nav aria-label="Preview" style="position:relative;z-index:2;background:Canvas;display:flex;flex-wrap:wrap;gap:.25rem 1rem;'
	. 'padding:.6rem 1.25rem;border-top:1px solid #8886;font-size:.875rem">'
	. "<span>Preview, nothing gets installed:</span>$links</nav>";

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
echo str_replace(
	['</head>', '</body>'],
	[str_replace('SCENARIO', json_encode($scenario), $mock) . "\n</head>", "$nav\n</body>"],
	$page
);
