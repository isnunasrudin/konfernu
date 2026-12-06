<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Participant_model extends CI_Model
{
	public function all($search = '', $group_id = 0)
	{
		$this->db->select('participants.*, delegations.name AS delegation_name, groups.name AS group_name, card.id AS credential_id, card.nfc_uid, card.nfc_web_uid');
		$this->db->select('card.qr_token_ciphertext IS NOT NULL AS can_print_qr', FALSE);
		$this->db->from('participants');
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

	public function find($id)
	{
		return $this->db->get_where('participants', array('id' => (int) $id))->row_array();
	}

	public function save($data, $id = 0)
	{
		$data['updated_at'] = gmdate('Y-m-d H:i:s');
		if ($id) return $this->db->where('id', $id)->update('participants', $data);
		$data['created_at'] = $data['updated_at'];
		return $this->db->insert('participants', $data);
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
