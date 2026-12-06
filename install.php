<?php

if (PHP_SAPI === 'cli' || is_file(__DIR__ . '/application/config/installation.php')) {
	http_response_code(404);
	exit;
}

define('KONFERNU_INSTALLER', TRUE);
$_SERVER['CI_ENV'] = 'production';
$routing = array('controller' => 'installer', 'function' => 'index');
require __DIR__ . '/index.php';
