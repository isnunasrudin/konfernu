<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Use_qr_for_committee extends CI_Migration
{
	public function up()
	{
		$this->load->model('Credential_model');
		if ( ! $this->db->trans_begin()) throw new RuntimeException('Migrasi QR panitia tidak dapat dimulai.');

		try {
			$committee = $this->db->query("SELECT p.id FROM participants p
				WHERE p.kind = 'committee' AND p.deleted_at IS NULL AND NOT EXISTS (
					SELECT 1 FROM credentials c WHERE c.participant_id = p.id
					AND c.method = 'qr' AND c.is_active = 1 AND c.qr_token_ciphertext IS NOT NULL
				) ORDER BY p.id");
			if ( ! $committee) throw new RuntimeException('Daftar panitia tidak dapat dimuat.');
			foreach ($committee->result_array() as $person) {
				if ( ! $this->Credential_model->issue_qr((int) $person['id'], NULL, TRUE)) {
					throw new RuntimeException('QR panitia tidak dapat diterbitkan untuk ID ' . (int) $person['id'] . '.');
				}
			}

			if ( ! $this->db->query("DELETE c FROM credentials c
				JOIN participants p ON p.id = c.participant_id
				WHERE p.kind = 'committee' AND c.method = 'nfc'")
				|| ! $this->db->trans_status() || ! $this->db->trans_commit()) {
				throw new RuntimeException('Perubahan kartu panitia tidak dapat disimpan.');
			}
		} catch (Throwable $exception) {
			$this->db->trans_rollback();
			throw $exception;
		}
	}

	public function down()
	{
		throw new RuntimeException('Pemulihan kartu NFC panitia memerlukan cadangan database sebelum migrasi 022.');
	}
}
