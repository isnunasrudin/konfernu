<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_settings extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'setting_key' => array('type' => 'VARCHAR', 'constraint' => 100),
			'setting_value' => array('type' => 'LONGTEXT', 'null' => TRUE),
			'is_secret' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
			'updated_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('setting_key', TRUE);
		$this->dbforge->create_table('settings', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->insert_batch('settings', array(
			array('setting_key' => 'conference_name', 'setting_value' => 'Konferensi Cabang PCNU Trenggalek', 'is_secret' => 0, 'updated_at' => gmdate('Y-m-d H:i:s')),
			array('setting_key' => 'display_duration', 'setting_value' => '5', 'is_secret' => 0, 'updated_at' => gmdate('Y-m-d H:i:s')),
			array('setting_key' => 'public_profile_fields', 'setting_value' => '[]', 'is_secret' => 0, 'updated_at' => gmdate('Y-m-d H:i:s'))
		));
	}

	public function down()
	{
		$this->dbforge->drop_table('settings', TRUE);
	}
}
