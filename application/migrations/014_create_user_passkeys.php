<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_user_passkeys extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query('CREATE TABLE IF NOT EXISTS user_passkeys (
			credential_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
			credential_id VARBINARY(1023) NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			rp_id VARCHAR(253) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
			public_key TEXT NOT NULL,
			sign_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
			password_stamp CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
			created_at DATETIME NOT NULL,
			last_used_at DATETIME NULL,
			INDEX (user_id),
			CONSTRAINT fk_user_passkeys_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) {
			throw new RuntimeException('Tabel passkey tidak dapat dibuat.');
		}
	}

	public function down()
	{
		$this->dbforge->drop_table('user_passkeys', TRUE);
	}
}
