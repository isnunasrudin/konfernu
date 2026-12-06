<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_status_model extends CI_Model
{
	public function status()
	{
		$current = (int) $this->db->select('version')->order_by('version', 'DESC')->limit(1)->get('migrations')->row()->version;
		$files = glob(APPPATH . 'migrations/[0-9]*_*.php') ?: array();
		$migrations = array();
		foreach ($files as $file) {
			$version = (int) substr(basename($file), 0, 3);
			$migrations[] = array('version' => $version, 'name' => basename($file), 'applied' => $version <= $current);
		}
		return array('current' => $current, 'migrations' => $migrations);
	}
}
