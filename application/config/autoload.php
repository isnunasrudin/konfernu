<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$autoload['packages'] = array();
$autoload['libraries'] = defined('KONFERNU_INSTALLER')
	? array('session', 'form_validation')
	: array('database', 'session', 'form_validation', 'migration');
$autoload['drivers'] = array();
$autoload['helper'] = array('url', 'form', 'security');
$autoload['config'] = array();
$autoload['language'] = array();
$autoload['model'] = array();
