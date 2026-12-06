<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
	'dsn'      => '',
	'hostname' => getenv('KONFERNU_DB_HOST') ?: '127.0.0.1',
	'username' => getenv('KONFERNU_DB_USER') ?: 'anas',
	'password' => getenv('KONFERNU_DB_PASSWORD') ?: 'lalisandine',
	'database' => getenv('KONFERNU_DB_NAME') ?: 'konfernu',
	'dbdriver' => 'mysqli',
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => (ENVIRONMENT !== 'production'),
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8mb4',
	'dbcollat' => 'utf8mb4_unicode_ci',
	'swap_pre' => '',
	'encrypt' => FALSE,
	'compress' => FALSE,
	'stricton' => TRUE,
	'failover' => array(),
	'save_queries' => FALSE
);

$installation_file = __DIR__ . '/installation.php';
if (is_file($installation_file)) {
	$installation = require $installation_file;
	$db['default'] = array_replace($db['default'], $installation['database']);
}
