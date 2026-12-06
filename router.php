<?php
// Router for the local PHP development server.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$target = realpath(__DIR__ . $path);
$files = __DIR__ . DIRECTORY_SEPARATOR . 'files';
$node_modules = __DIR__ . DIRECTORY_SEPARATOR . 'node_modules';
$blocked_files = '~/(?:DESIGN\.md|INSTALL\.md|AGENTS\.md|plan\.md|version\.json|package(?:-lock)?\.json|tailwind\.input\.css)$~i';
if (preg_match('~(?:^|/)\.[^/]*|^/(?:files|node_modules)(?:/|$)~i', $path)
	|| preg_match($blocked_files, $path)
	|| ($target && (preg_match($blocked_files, $target) || $target === $files || $target === $node_modules
		|| strpos($target, $files . DIRECTORY_SEPARATOR) === 0 || strpos($target, $node_modules . DIRECTORY_SEPARATOR) === 0))) {
	http_response_code(403);
	return;
}
if ($target && is_file($target) && strpos($target, __DIR__ . DIRECTORY_SEPARATOR) === 0) return FALSE;
require __DIR__ . '/index.php';
