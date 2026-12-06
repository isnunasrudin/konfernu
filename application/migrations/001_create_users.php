<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_users extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 150),
			'email' => array('type' => 'VARCHAR', 'constraint' => 190, 'unique' => TRUE),
			'password_hash' => array('type' => 'VARCHAR', 'constraint' => 255),
			'role' => array('type' => 'ENUM', 'constraint' => array('admin', 'operator')),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME'),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('users', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
	}

	public function down()
	{
		$this->dbforge->drop_table('users', TRUE);
	}
}
