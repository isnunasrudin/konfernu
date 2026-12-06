<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Participant_model extends CI_Model
{
	public function all($search = '', $group_id = 0, $archived = FALSE)
	{
		$this->db->select('participants.*, delegations.name AS delegation_name, groups.name AS group_name, card.id AS credential_id, card.nfc_uid, card.nfc_web_uid');
		$this->db->select('card.qr_token_ciphertext IS NOT NULL AS can_print_qr', FALSE);
		$this->db->from('participants');
		$this->db->where($archived ? 'participants.deleted_at IS NOT NULL' : 'participants.deleted_at IS NULL', NULL, FALSE);
		$this->db->join('groups', 'groups.id = participants.group_id');
		$this->db->join('credentials AS card', "card.participant_id = participants.id AND card.is_active = 1 AND card.method = IF(participants.kind = 'guest', 'qr', 'nfc')", 'left', FALSE);
		$this->db->join('delegations', 'delegations.id = participants.delegation_id', 'left');
		if ($search !== '') {
			$this->db->group_start()
				->like('participants.name', $search)
				->or_like('participants.title', $search)
				->or_like('participants.address', $search)
				->or_like('delegations.name', $search)
				->or_like('groups.name', $search)
				->or_like('card.nfc_uid', $search)
				->or_like('card.nfc_web_uid', $search)
				->group_end();
		}
		if ($group_id > 0) {
			$this->db->where('participants.group_id', $group_id);
		}
		return $this->db->order_by('participants.name', 'ASC')->get()->result_array();
	}

	public function for_delegation($id)
	{
		return $this->db->select('id, name, title, is_active')->order_by('name')->order_by('id')
			->get_where('participants', array('delegation_id' => $id, 'kind' => 'participant', 'deleted_at' => NULL))
			->result_array();
	}

	public function find($id)
	{
		return $this->db->get_where('participants', array('id' => (int) $id, 'deleted_at' => NULL))->row_array();
	}

	public function save($data, $id = 0)
	{
		$data['updated_at'] = gmdate('Y-m-d H:i:s');
		if ($id) {
			return $this->db->where('id', $id)->where('deleted_at', NULL)->update('participants', $data)
				&& ($this->db->affected_rows() > 0 || $this->find($id));
		}
		$data['created_at'] = $data['updated_at'];
		return $this->db->insert('participants', $data);
	}

	public function toggle_active($id)
	{
		return $this->db->where('id', (int) $id)->where('deleted_at', NULL)
			->set('is_active', '1 - is_active', FALSE)
			->update('participants', array('updated_at' => gmdate('Y-m-d H:i:s')))
			&& $this->db->affected_rows() === 1;
	}

	public function set_archived($id, $archived)
	{
		$now = gmdate('Y-m-d H:i:s');
		return $this->db->where('id', (int) $id)
			->where($archived ? 'deleted_at IS NULL' : 'deleted_at IS NOT NULL', NULL, FALSE)
			->update('participants', array('deleted_at' => $archived ? $now : NULL, 'is_active' => 0, 'updated_at' => $now))
			&& $this->db->affected_rows() === 1;
	}

	public function permanently_delete_archived($id)
	{
		if ( ! $this->db->trans_begin()) return FALSE;
		$query = $this->db->query('SELECT name, photo_path FROM participants WHERE id = ? AND deleted_at IS NOT NULL FOR UPDATE', array($id));
		if ( ! $query || ! ($participant = $query->row_array())) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$mandates = $this->db->select('file_path')->get_where('mandates', array('participant_id' => $id))->result_array();
		$participant['mandate_files'] = array_column($mandates, 'file_path');
		if ( ! $this->db->where('participant_id', $id)->delete('attendance')) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$participant['attendance_count'] = $this->db->affected_rows();
		foreach (array('event_participants', 'credentials', 'mandates', 'participant_group_migration_archive') as $table) {
			if ( ! $this->db->where('participant_id', $id)->delete($table)) {
				$this->db->trans_rollback();
				return FALSE;
			}
		}
		if ( ! $this->db->where('id', $id)->delete('participants') || $this->db->affected_rows() !== 1
			|| ! $this->db->trans_status() || ! $this->db->trans_commit()) {
			$this->db->trans_rollback();
			return FALSE;
		}
		return $participant;
	}

	public function create_guest_with_qr($data, $created_by)
	{
		$this->load->model('Credential_model');
		$this->db->trans_begin();
		try {
			if ($this->save($data) && $this->Credential_model->issue_qr($this->db->insert_id(), $created_by, TRUE)
				&& $this->db->trans_status() && $this->db->trans_commit()) {
				return TRUE;
			}
		} catch (RuntimeException $exception) {
			log_message('error', 'Penerbitan otomatis QR undangan gagal.');
		}
		$this->db->trans_rollback();
		return FALSE;
	}

	public function add_delegation_batch($delegation_id, $group_id, $people)
	{
		$now = gmdate('Y-m-d H:i:s');
		$rows = array();
		foreach ($people as $person) {
			$rows[] = array(
				'name' => $person['name'],
				'title' => $person['title'],
				'kind' => 'participant',
				'group_id' => $group_id,
				'delegation_id' => $delegation_id,
				'is_active' => 1,
				'created_at' => $now,
				'updated_at' => $now
			);
		}
		return $this->db->insert_batch('participants', $rows, NULL, count($rows)) === count($rows);
	}

	public function groups($include_ids = array())
	{
		$this->db->from('groups');
		$this->db->where('is_system', 1);
		if ($include_ids) {
			$this->db->group_start()->where('is_active', 1)->or_where_in('id', array_map('intval', $include_ids))->group_end();
		} else {
			$this->db->where('is_active', 1);
		}
		return $this->db->order_by("FIELD(kind, 'participant', 'guest', 'committee')", '', FALSE)->get()->result_array();
	}

	public function delegations()
	{
		return $this->db->order_by('name', 'ASC')->get('delegations')->result_array();
	}
}
