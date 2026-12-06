<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$repo = trim((string) getenv('KONFERNU_UPDATE_REPO'));
$branch = trim((string) getenv('KONFERNU_UPDATE_BRANCH'));
$repo = $repo !== '' ? $repo : 'isnunasrudin/konfernu';
$branch = $branch !== '' ? $branch : 'main';
$config['update_enabled'] = preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo) === 1;
$config['update_repo'] = $repo;
$config['update_branch'] = $branch;
$config['update_max_zip'] = 40 * 1024 * 1024;
$config['update_max_files'] = 6000;
$config['update_max_extract'] = 160 * 1024 * 1024;
