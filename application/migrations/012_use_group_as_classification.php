<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Use_group_as_classification extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE groups ADD kind ENUM('participant','guest') NOT NULL DEFAULT 'participant'");
		$this->db->query("UPDATE groups SET kind = 'guest' WHERE is_system = 1 AND name = 'Tamu Undangan'");
		$this->db->query("UPDATE groups g JOIN (
			SELECT pg.group_id FROM participant_groups pg JOIN participants p ON p.id = pg.participant_id
			GROUP BY pg.group_id HAVING SUM(p.kind = 'participant') = 0
		) guests ON guests.group_id = g.id SET g.kind = 'guest' WHERE g.is_system = 0");
		$this->db->query('ALTER TABLE participants ADD group_id BIGINT UNSIGNED NULL');
		$this->db->query("UPDATE participants p
			JOIN groups builtin ON builtin.is_system = 1 AND builtin.kind = p.kind
			LEFT JOIN (
				SELECT pg.participant_id, MIN(g.id) AS group_id
				FROM participant_groups pg JOIN groups g ON g.id = pg.group_id
				WHERE g.is_system = 0 AND g.is_active = 1
				GROUP BY pg.participant_id HAVING COUNT(*) = 1
			) custom ON custom.participant_id = p.id
			LEFT JOIN groups compatible ON compatible.id = custom.group_id AND compatible.kind = p.kind
			SET p.group_id = COALESCE(compatible.id, builtin.id)");
		$this->db->query('ALTER TABLE participants MODIFY group_id BIGINT UNSIGNED NOT NULL, ADD CONSTRAINT fk_participant_classification FOREIGN KEY (group_id) REFERENCES groups(id)');
		$this->db->query('RENAME TABLE participant_groups TO participant_groups_legacy');
	}

	public function down()
	{
		$this->db->query('RENAME TABLE participant_groups_legacy TO participant_groups');
		$this->db->query('INSERT IGNORE INTO participant_groups (group_id, participant_id, created_at) SELECT group_id, id, UTC_TIMESTAMP() FROM participants');
		$this->db->query('ALTER TABLE participants DROP FOREIGN KEY fk_participant_classification, DROP COLUMN group_id');
		$this->db->query('ALTER TABLE groups DROP COLUMN kind');
	}
}
