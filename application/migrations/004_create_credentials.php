<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_credentials extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field(array(
			'id' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'participant_id' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'method' => array('type' => 'ENUM', 'constraint' => array('nfc', 'qr')),
			'nfc_uid' => array('type' => 'VARCHAR', 'constraint' => 64, 'null' => TRUE, 'unique' => TRUE),
			'qr_token_hash' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE, 'unique' => TRUE),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'issued_at' => array('type' => 'DATETIME'),
			'revoked_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'created_by' => array('type' => 'BIGINT', 'unsigned' => TRUE, 'null' => TRUE)
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('participant_id');
		$this->dbforge->create_table('credentials', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
		$this->db->query('ALTER TABLE `credentials` ADD CONSTRAINT `fk_credentials_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
		$this->db->query('ALTER TABLE `credentials` ADD CONSTRAINT `fk_credentials_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
		$this->db->query("INSERT IGNORE INTO `participant_groups` (`group_id`, `participant_id`, `created_at`) SELECT `groups`.`id`, `participants`.`id`, UTC_TIMESTAMP() FROM `participants` JOIN `groups` ON `groups`.`name` = IF(`participants`.`kind` = 'participant', 'Peserta', 'Tamu Undangan')");
	}

	public function down()
	{
		$this->dbforge->drop_table('credentials', TRUE);
	}
}
