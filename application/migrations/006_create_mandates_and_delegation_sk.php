<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_mandates_and_delegation_sk extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'delegation_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'number' => array('type' => 'VARCHAR', 'constraint' => 100),
			'document_date' => array('type' => 'DATE'),
			'file_path' => array('type' => 'VARCHAR', 'constraint' => 255),
			'original_name' => array('type' => 'VARCHAR', 'constraint' => 190),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'uploaded_by' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('delegation_id');
		$this->dbforge->create_table('delegation_sks', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `delegation_sks` ADD CONSTRAINT `fk_delegation_sks_delegation` FOREIGN KEY (`delegation_id`) REFERENCES `delegations` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_delegation_sks_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');

		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'participant_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'representative_name' => array('type' => 'VARCHAR', 'constraint' => 190),
			'representative_title' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
			'number' => array('type' => 'VARCHAR', 'constraint' => 100),
			'mandate_date' => array('type' => 'DATE'),
			'file_path' => array('type' => 'VARCHAR', 'constraint' => 255),
			'original_name' => array('type' => 'VARCHAR', 'constraint' => 190),
			'status' => array('type' => 'ENUM', 'constraint' => array('pending', 'approved', 'revoked', 'archived'), 'default' => 'pending'),
			'verified_sk_id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'verified_by' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'verified_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'verification_note' => array('type' => 'TEXT', 'null' => TRUE),
			'created_by' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE),
			'created_at' => array('type' => 'DATETIME')
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('participant_id');
		$this->dbforge->add_key('status');
		$this->dbforge->create_table('mandates', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `mandates` ADD CONSTRAINT `fk_mandates_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_mandates_sk` FOREIGN KEY (`verified_sk_id`) REFERENCES `delegation_sks` (`id`) ON DELETE RESTRICT, ADD CONSTRAINT `fk_mandates_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL, ADD CONSTRAINT `fk_mandates_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');

		$this->dbforge->add_field(array(
			'mandate_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'event_id' => array('type' => 'BIGINT', 'unsigned' => TRUE)
		));
		$this->dbforge->add_key(array('mandate_id', 'event_id'), TRUE);
		$this->dbforge->create_table('mandate_events', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `mandate_events` ADD CONSTRAINT `fk_mandate_events_mandate` FOREIGN KEY (`mandate_id`) REFERENCES `mandates` (`id`) ON DELETE CASCADE, ADD CONSTRAINT `fk_mandate_events_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT');
	}

	public function down()
	{
		$this->dbforge->drop_table('mandate_events', TRUE);
		$this->dbforge->drop_table('mandates', TRUE);
		$this->dbforge->drop_table('delegation_sks', TRUE);
	}
}
