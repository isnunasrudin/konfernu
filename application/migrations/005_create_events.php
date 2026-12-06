<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_events extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 150),
			'description' => array('type' => 'TEXT', 'null' => TRUE),
			'is_open' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME'),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('events', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_field(array(
			'event_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'participant_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key(array('event_id', 'participant_id'), TRUE);
		$this->dbforge->add_key('participant_id');
		$this->dbforge->create_table('event_participants', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `event_participants` ADD CONSTRAINT `fk_event_participants_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE, ADD CONSTRAINT `fk_event_participants_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT');
		$this->db->insert_batch('events', array_map(function ($name) {
			return array('name' => $name, 'is_open' => 0, 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'));
		}, array('Check In', 'Komisi A', 'Komisi B', 'Komisi C')));
	}

	public function down()
	{
		$this->dbforge->drop_table('event_participants', TRUE);
		$this->dbforge->drop_table('events', TRUE);
	}
}
