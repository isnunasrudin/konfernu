<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_participants_and_groups extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 190),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME'),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('delegations', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 190),
			'kind' => array('type' => 'ENUM', 'constraint' => array('participant', 'guest')),
			'title' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
			'delegation_id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'address' => array('type' => 'TEXT', 'null' => TRUE),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME'),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('kind');
		$this->dbforge->add_key('delegation_id');
		$this->dbforge->create_table('participants', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `participants` ADD CONSTRAINT `fk_participants_delegation` FOREIGN KEY (`delegation_id`) REFERENCES `delegations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');

		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 120, 'unique' => TRUE),
			'is_system' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('groups', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_field(array(
			'group_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'participant_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key(array('group_id', 'participant_id'), TRUE);
		$this->dbforge->add_key('participant_id');
		$this->dbforge->create_table('participant_groups', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `participant_groups` ADD CONSTRAINT `fk_participant_groups_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE, ADD CONSTRAINT `fk_participant_groups_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE');

		$this->db->insert_batch('groups', array(
			array('name' => 'Peserta', 'is_system' => 1, 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')),
			array('name' => 'Tamu Undangan', 'is_system' => 1, 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'))
		));
	}

	public function down()
	{
		$this->dbforge->drop_table('participant_groups', TRUE);
		$this->dbforge->drop_table('participants', TRUE);
		$this->dbforge->drop_table('groups', TRUE);
		$this->dbforge->drop_table('delegations', TRUE);
	}
}
