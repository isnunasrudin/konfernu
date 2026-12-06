<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_web_nfc_uid extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('ALTER TABLE credentials ADD nfc_web_uid VARCHAR(20) NULL UNIQUE AFTER nfc_uid')) {
			throw new RuntimeException('Kolom serial NFC HP tidak dapat dibuat.');
		}
	}

	public function down()
	{
		$this->dbforge->drop_column('credentials', 'nfc_web_uid');
	}
}
