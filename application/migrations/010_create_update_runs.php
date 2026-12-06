<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_update_runs extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'from_version' => array('type' => 'VARCHAR', 'constraint' => 40),
			'to_version' => array('type' => 'VARCHAR', 'constraint' => 40),
			'status' => array('type' => 'ENUM', 'constraint' => array('success', 'failed', 'rolled_back')),
			'message' => array('type' => 'TEXT', 'null' => TRUE),
			'backup_path' => array('type' => 'VARCHAR', 'constraint' => 255, 'null' => TRUE),
			'started_at' => array('type' => 'DATETIME'),
			'finished_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('started_at');
		$this->dbforge->create_table('update_runs', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
	}

	public function down()
	{
		$this->dbforge->drop_table('update_runs', TRUE);
	}
}
