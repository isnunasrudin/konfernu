<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_stations_and_attendance extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 120),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('stations', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `stations` ADD UNIQUE KEY `uq_stations_name` (`name`)');
		$this->db->insert('stations', array('name' => 'Monitor 1', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')));

		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'event_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'participant_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'credential_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'method' => array('type' => 'ENUM', 'constraint' => array('nfc', 'qr')),
			'attendance_type' => array('type' => 'ENUM', 'constraint' => array('direct', 'mandate'), 'default' => 'direct'),
			'mandate_id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'representative_name' => array('type' => 'VARCHAR', 'constraint' => 190, 'null' => TRUE),
			'verified_sk_id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'station_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'operator_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'attended_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key(array('event_id', 'participant_id'));
		$this->dbforge->add_key('station_id');
		$this->dbforge->add_key('attended_at');
		$this->dbforge->create_table('attendance', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `attendance` ADD UNIQUE KEY `uq_attendance_event_participant` (`event_id`, `participant_id`)');
		$this->db->query('ALTER TABLE `attendance` ADD CONSTRAINT `fk_attendance_event_participant` FOREIGN KEY (`event_id`, `participant_id`) REFERENCES `event_participants` (`event_id`, `participant_id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_attendance_credential` FOREIGN KEY (`credential_id`) REFERENCES `credentials` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_attendance_mandate` FOREIGN KEY (`mandate_id`) REFERENCES `mandates` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_attendance_sk` FOREIGN KEY (`verified_sk_id`) REFERENCES `delegation_sks` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_attendance_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_attendance_operator` FOREIGN KEY (`operator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
	}

	public function down()
	{
		$this->dbforge->drop_table('attendance', TRUE);
		$this->dbforge->drop_table('stations', TRUE);
	}
}
