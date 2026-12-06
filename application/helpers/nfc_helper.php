<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function nfc_web_uid($serial)
{
	if ( ! is_string($serial)) return NULL;
	$serial = trim($serial);
	if ( ! preg_match('/\A(?:[0-9a-f]{2}[:-])*[0-9a-f]{2}\z/i', $serial)) {
		if ( ! preg_match('/\A[0-9a-f]+\z/i', $serial)) return NULL;
	}
	$uid = strtoupper(str_replace(array(':', '-'), '', $serial));
	return in_array(strlen($uid), array(8, 14, 16, 20), TRUE) ? $uid : NULL;
}
