<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migrate extends CI_Controller
{
	public function latest()
	{
		if ( ! is_cli()) {
			show_404();
		}

		$this->load->library('migration');
		$result = $this->migration->latest();
		if ($result === FALSE) {
			fwrite(STDERR, "Migrasi gagal: " . $this->migration->error_string() . PHP_EOL);
			exit(1);
		}

		$version = $this->db->select('version')->get('migrations')->row_array();
		fwrite(STDOUT, "Migrasi selesai. Versi skema: " . ($version['version'] ?? '000') . PHP_EOL);
	}
}
