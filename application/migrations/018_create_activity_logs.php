<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_activity_logs extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('CREATE TABLE IF NOT EXISTS activity_logs (
			id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			occurred_at DATETIME NOT NULL,
			actor_id BIGINT UNSIGNED NULL,
			actor_name VARCHAR(150) NULL,
			actor_role VARCHAR(24) NULL,
			module VARCHAR(48) NOT NULL,
			action_name VARCHAR(100) NOT NULL,
			request_method VARCHAR(8) NOT NULL,
			status_code SMALLINT UNSIGNED NOT NULL,
			outcome VARCHAR(12) NOT NULL,
			target_id BIGINT UNSIGNED NULL,
			detail VARCHAR(255) NULL,
			INDEX (occurred_at, id),
			INDEX (module, id),
			INDEX (outcome, id)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci')) {
			throw new RuntimeException('Tabel log aktivitas tidak dapat dibuat.');
		}
	}

	public function down()
	{
		// Keep the audit trail when rolling back application code.
	}
}
