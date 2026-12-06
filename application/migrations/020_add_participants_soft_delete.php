<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_participants_soft_delete extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('ALTER TABLE participants ADD deleted_at DATETIME NULL, ADD INDEX idx_participants_deleted_at (deleted_at)')) {
			throw new RuntimeException('Kolom arsip partisipan tidak dapat dibuat.');
		}
	}

	public function down()
	{
		$this->dbforge->drop_column('participants', 'deleted_at');
	}
}
