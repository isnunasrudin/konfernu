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
		return $this->db->get_where('participants', array('id' => (int) $id, 'deleted_at' => NULL))->row_array();
	}

	public function active_nfc($participant_id)
	{
		return $this->db->get_where('credentials', array('participant_id' => (int) $participant_id, 'method' => 'nfc', 'is_active' => 1))->row_array();
	}

	public function register_nfc($participant_id, $uid, $created_by, $web_uid = NULL)
	{
		if ($uid === NULL && $web_uid === NULL) return FALSE;
		return $this->replace($participant_id, 'nfc', array(
			'nfc_uid' => $uid,
			'nfc_web_uid' => $web_uid,
			'qr_token_hash' => NULL,
			'created_by' => $created_by
		));
	}

	public function issue_qr($participant_id, $created_by, $allow_inactive = FALSE)
	{
		$this->load->model('Settings_model');
		$token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
		return $this->replace($participant_id, 'qr', array(
			'nfc_uid' => NULL,
			'qr_token_hash' => hash('sha256', $token),
			'qr_token_ciphertext' => $this->Settings_model->encrypt_value($token),
			'created_by' => $created_by
		), $allow_inactive);
	}

	public function printable_qr($participant_id)
	{
		return $this->db->select('credentials.qr_token_ciphertext, participants.name, participants.kind')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->where('participants.id', (int) $participant_id)->where_in('participants.kind', array('guest', 'committee'))->where('participants.deleted_at', NULL)
			->where('participants.is_active', 1)->where('credentials.method', 'qr')->where('credentials.is_active', 1)
			->where('credentials.qr_token_ciphertext IS NOT NULL', NULL, FALSE)
			->get()->row_array();
	}

	public function nfc_serial_matches($uid, $web_uid)
	{
		if ($uid === NULL && $web_uid === NULL) return array();
		$this->db->select('credentials.*, participants.name AS participant_name, participants.is_active AS participant_active, participants.deleted_at AS participant_deleted_at')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->where('credentials.method', 'nfc')->group_start();
		if ($uid !== NULL) $this->db->or_where('credentials.nfc_uid', $uid);
		if ($web_uid !== NULL) $this->db->or_where('credentials.nfc_web_uid', $web_uid);
		return $this->db->group_end()->get()->result_array();
	}

	private function replace($participant_id, $method, $credential, $allow_inactive = FALSE)
	{
		$this->db->trans_begin();
		$participant = $this->db->query(
			'SELECT * FROM `participants` WHERE `id` = ? FOR UPDATE',
			array((int) $participant_id)
		)->row_array();
		$allowed_kinds = $method === 'nfc' ? array('participant') : array('guest', 'committee');
		if ( ! $participant || $participant['deleted_at'] !== NULL || ( ! $allow_inactive && ! $participant['is_active'])
			|| ! in_array($participant['kind'], $allowed_kinds, TRUE)) {
			$this->db->trans_rollback();
			return FALSE;
		}

		if ($method === 'nfc') {
			$matches = $this->nfc_serial_matches($credential['nfc_uid'], $credential['nfc_web_uid']);
			if ($matches) {
				$existing = $matches[0];
				if (count($matches) !== 1 || (int) $existing['participant_id'] !== (int) $participant_id || ! $existing['is_active']) {
					$this->db->trans_rollback();
					return FALSE;
				}
				$changes = array();
				foreach (array('nfc_uid', 'nfc_web_uid') as $column) {
					if ($credential[$column] === NULL || $existing[$column] === $credential[$column]) continue;
					if ($existing[$column] !== NULL) {
						$this->db->trans_rollback();
						return FALSE;
					}
					$changes[$column] = $credential[$column];
				}
				if ($changes && ! $this->db->where('id', $existing['id'])->where('is_active', 1)->update('credentials', $changes)) {
					$this->db->trans_rollback();
					return FALSE;
				}
				return $this->db->trans_commit();
			}
		}

		$now = gmdate('Y-m-d H:i:s');
		$this->db->where('participant_id', (int) $participant_id)
			->where('method', $method)
			->where('is_active', 1);
		if ($method === 'nfc') {
			$this->db->delete('credentials');
		} else {
			$this->db->update('credentials', array('is_active' => 0, 'revoked_at' => $now));
		}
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
		if ($this->db->trans_commit()) return TRUE;
		$this->db->trans_rollback();
		return FALSE;
	}

	public function revoke($id)
	{
		if ( ! $this->db->delete('credentials', array('id' => (int) $id, 'method' => 'nfc'))) return FALSE;
		if ($this->db->affected_rows() === 1) return TRUE;

		return $this->db->where('id', (int) $id)
			->where('method', 'qr')
			->where('is_active', 1)
			->update('credentials', array('is_active' => 0, 'public_enabled' => 0, 'revoked_at' => gmdate('Y-m-d H:i:s')))
			&& $this->db->affected_rows() === 1;
	}

	public function public_credential($id)
	{
		return $this->db->select('credentials.*, participants.name AS participant_name, participants.title, participants.delegation_id, delegations.name AS delegation_name')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('credentials.id', (int) $id)->where('credentials.method', 'nfc')->where('participants.kind', 'participant')
			->where('participants.deleted_at', NULL)->get()->row_array();
	}

	public function public_by_hash($hash)
	{
		return $this->db->select('credentials.id, credentials.participant_id, participants.name, participants.title, participants.kind, groups.name AS group_name, delegations.name AS delegation_name')
			->from('credentials')->join('participants', 'participants.id = credentials.participant_id')
			->join('groups', 'groups.id = participants.group_id', 'left')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('credentials.public_token_hash', $hash)->where('credentials.is_active', 1)->where('credentials.method', 'nfc')
			->where('credentials.public_enabled', 1)->where('participants.is_active', 1)->where('participants.kind', 'participant')
			->where('participants.deleted_at', NULL)->get()->row_array();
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
