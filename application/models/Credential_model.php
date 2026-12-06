<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Credential_model extends CI_Model
{
	public function all()
	{
		return $this->db->select('credentials.*, participants.name AS participant_name, participants.kind')
			->from('credentials')
			->join('participants', 'participants.id = credentials.participant_id')
			->order_by('credentials.issued_at', 'DESC')
			->get()->result_array();
	}

	public function participant($id)
	{
		return $this->db->get_where('participants', array('id' => (int) $id))->row_array();
	}

	public function register_nfc($participant_id, $uid, $created_by)
	{
		return $this->replace($participant_id, 'nfc', array(
			'nfc_uid' => $uid,
			'qr_token_hash' => NULL,
			'created_by' => $created_by
		));
	}

	public function issue_qr($participant_id, $token_hash, $created_by)
	{
		return $this->replace($participant_id, 'qr', array(
			'nfc_uid' => NULL,
			'qr_token_hash' => $token_hash,
			'created_by' => $created_by
		));
	}

	private function replace($participant_id, $method, $credential)
	{
		$this->db->trans_begin();
		$participant = $this->db->query(
			'SELECT * FROM `participants` WHERE `id` = ? AND `is_active` = 1 FOR UPDATE',
			array((int) $participant_id)
		)->row_array();
		$allowed_kinds = $method === 'nfc' ? array('participant', 'committee') : array('guest');
		if ( ! $participant || ! in_array($participant['kind'], $allowed_kinds, TRUE)) {
			$this->db->trans_rollback();
			return FALSE;
		}

		if ($method === 'nfc') {
			$existing = $this->db->get_where('credentials', array('nfc_uid' => $credential['nfc_uid']))->row_array();
			if ($existing) {
				$this->db->trans_rollback();
				return (int) $existing['participant_id'] === (int) $participant_id && (int) $existing['is_active'] === 1;
			}
		}

		$now = gmdate('Y-m-d H:i:s');
		$this->db->where('participant_id', (int) $participant_id)
			->where('method', $method)
			->where('is_active', 1)
			->update('credentials', array('is_active' => 0, 'revoked_at' => $now));
		$this->db->insert('credentials', $credential + array(
			'participant_id' => (int) $participant_id,
			'method' => $method,
			'is_active' => 1,
			'issued_at' => $now,
			'revoked_at' => NULL
		));

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$this->db->trans_commit();
		return TRUE;
	}

	public function revoke($id)
	{
		return $this->db->where('id', (int) $id)
			->where('is_active', 1)
			->update('credentials', array('is_active' => 0, 'public_enabled' => 0, 'revoked_at' => gmdate('Y-m-d H:i:s')));
	}

	public function public_credential($id)
	{
		return $this->db->select('credentials.*, participants.name AS participant_name, participants.title, participants.delegation_id, delegations.name AS delegation_name')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('credentials.id', (int) $id)->where('credentials.method', 'nfc')->get()->row_array();
	}

	public function public_by_hash($hash)
	{
		return $this->db->select('credentials.id, participants.name, participants.title, participants.kind, delegations.name AS delegation_name')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('credentials.public_token_hash', $hash)->where('credentials.is_active', 1)
			->where('credentials.public_enabled', 1)->where('participants.is_active', 1)->get()->row_array();
	}

	public function set_public_link($id, $hash, $ciphertext)
	{
		return $this->db->where('id', (int) $id)->where('method', 'nfc')->where('is_active', 1)->update('credentials', array(
			'public_token_hash' => $hash,
			'public_token_ciphertext' => $ciphertext,
			'public_enabled' => 1
		));
	}

	public function set_public_enabled($id, $enabled)
	{
		return $this->db->where('id', (int) $id)->where('method', 'nfc')->where('is_active', 1)->update('credentials', array('public_enabled' => $enabled ? 1 : 0));
	}

	public function mark_ndef_written($id)
	{
		return $this->db->where('id', (int) $id)->where('method', 'nfc')->where('is_active', 1)->update('credentials', array('ndef_written_at' => gmdate('Y-m-d H:i:s')));
	}
}
