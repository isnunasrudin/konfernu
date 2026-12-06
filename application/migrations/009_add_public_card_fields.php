<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_public_card_fields extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_column('credentials', array(
			'public_token_hash' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE, 'unique' => TRUE),
			'public_token_ciphertext' => array('type' => 'LONGTEXT', 'null' => TRUE),
			'public_enabled' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
			'ndef_written_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
	}

	public function down()
	{
		$this->dbforge->drop_column('credentials', 'ndef_written_at');
		$this->dbforge->drop_column('credentials', 'public_enabled');
		$this->dbforge->drop_column('credentials', 'public_token_ciphertext');
		$this->dbforge->drop_column('credentials', 'public_token_hash');
	}
}
