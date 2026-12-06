<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Fix_conference_groups extends CI_Migration
{
	public function up()
	{
		$this->query("ALTER TABLE groups MODIFY kind ENUM('participant','guest','committee') NOT NULL DEFAULT 'participant'");
		$this->query("ALTER TABLE participants MODIFY kind ENUM('participant','guest','committee') NOT NULL");
		if ( ! $this->db->field_exists('photo_path', 'participants')) {
			$this->query('ALTER TABLE participants ADD photo_path VARCHAR(255) NULL');
		}
		$this->query('CREATE TABLE IF NOT EXISTS participant_group_migration_archive (
			participant_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
			group_id BIGINT UNSIGNED NOT NULL
		) ENGINE=InnoDB');

		$this->db->trans_begin();
		try {
			$this->query('INSERT IGNORE INTO participant_group_migration_archive (participant_id, group_id)
				SELECT p.id, g.id FROM participants p JOIN groups g ON g.id = p.group_id WHERE g.is_system = 0');
			$this->query("UPDATE groups SET name = CONCAT(name, ' (arsip ', id, '-', UUID(), ')')
				WHERE (name = 'Undangan' AND is_system = 0) OR (name = 'Panitia' AND kind = 'guest')");
			$this->query("UPDATE groups SET name = 'Undangan' WHERE is_system = 1 AND kind = 'guest'");
			$this->query("INSERT INTO groups (name, kind, is_system, is_active, created_at)
				VALUES ('Panitia', 'committee', 1, 1, UTC_TIMESTAMP())
				ON DUPLICATE KEY UPDATE kind = 'committee', is_system = 1, is_active = 1");
			$this->query("UPDATE participants p JOIN groups g ON g.id = p.group_id AND g.kind = 'committee' SET p.kind = 'committee'");
			$this->query("UPDATE participants p JOIN groups g ON g.id = p.group_id AND g.is_system = 0
				JOIN groups fixed ON fixed.kind = p.kind AND fixed.is_system = 1
				SET p.group_id = fixed.id");
			$this->query('UPDATE groups SET is_active = is_system');
			if ( ! $this->db->trans_commit()) throw new RuntimeException('Perubahan kelompok tidak dapat disimpan.');
		} catch (Throwable $exception) {
			$this->db->trans_rollback();
			throw $exception;
		}
	}

	public function down()
	{
		throw new RuntimeException('Pemulihan pengelompokan lama memerlukan cadangan database sebelum migrasi 013.');
	}

	private function query($sql)
	{
		if ($this->db->query($sql) === FALSE) throw new RuntimeException('Migrasi kelompok tetap gagal.');
	}
}
