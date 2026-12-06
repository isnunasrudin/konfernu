<?php
// Router for the local PHP development server.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$target = realpath(__DIR__ . $path);
$files = __DIR__ . DIRECTORY_SEPARATOR . 'files';
if (preg_match('~(?:^|/)\.[^/]*|^/files(?:/|$)|/(?:DESIGN\.md|INSTALL\.md|AGENTS\.md|plan\.md|version\.json)$~i', $path)
	|| ($target && ($target === $files || strpos($target, $files . DIRECTORY_SEPARATOR) === 0))) {
	http_response_code(403);
	return;
}
if ($target && is_file($target) && strpos($target, __DIR__ . DIRECTORY_SEPARATOR) === 0) return FALSE;
require __DIR__ . '/index.php';
