<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_events_soft_delete extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('ALTER TABLE events ADD deleted_at DATETIME NULL, ADD INDEX idx_events_deleted_at (deleted_at)')) {
			throw new RuntimeException('Kolom arsip kegiatan tidak dapat dibuat.');
		}
	}

	public function down()
	{
		$this->dbforge->drop_column('events', 'deleted_at');
	}
}
