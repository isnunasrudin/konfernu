<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Delete_revoked_nfc_credentials extends CI_Migration
{
	public function up()
	{
		$constraint = $this->db->query("SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
			WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance'
			AND CONSTRAINT_NAME = 'fk_attendance_credential'");
		if ( ! $constraint) throw new RuntimeException('Relasi kartu presensi tidak dapat diperiksa.');

		// Keep attendance rows when the NFC credential they reference is removed.
		if ($constraint->num_rows() && ! $this->db->query('ALTER TABLE attendance
			DROP FOREIGN KEY fk_attendance_credential,
			MODIFY credential_id BIGINT UNSIGNED NULL,
			ADD CONSTRAINT fk_attendance_credential_nullable FOREIGN KEY (credential_id)
				REFERENCES credentials (id) ON DELETE SET NULL')) {
			throw new RuntimeException('Relasi kartu presensi tidak dapat diperbarui.');
		}

		if ( ! $this->db->delete('credentials', array('method' => 'nfc', 'is_active' => 0))) {
			throw new RuntimeException('Kartu NFC yang sudah dicabut tidak dapat dibersihkan.');
		}
	}

	public function down()
	{
		throw new RuntimeException('Kartu NFC yang sudah dihapus hanya dapat dipulihkan dari cadangan database.');
	}
}
