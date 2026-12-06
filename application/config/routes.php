<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'auth/login';
$route['login'] = 'auth/login';
$route['logout'] = 'auth/logout';
$route['admin'] = 'admin/index';
$route['operator'] = 'operator/index';
$route['display'] = 'display/index';
$route['p/(:any)'] = 'publik/index/$1';
$route['logo-konferensi/(:any)'] = 'publik/logo/$1';
$route['surat_sk'] = 'delegasi/index';
$route['surat_sk/file/(:num)'] = 'delegasi/sk_file/$1';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;
