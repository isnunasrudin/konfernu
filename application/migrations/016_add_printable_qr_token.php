<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_printable_qr_token extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('ALTER TABLE credentials ADD qr_token_ciphertext TEXT NULL AFTER qr_token_hash')) {
			throw new RuntimeException('Kolom QR cetak tidak dapat dibuat.');
		}
	}

	public function down()
	{
		$this->dbforge->drop_column('credentials', 'qr_token_ciphertext');
	}
}
