<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Delegation_model extends CI_Model
{
	public function all()
	{
		return $this->db->select('delegations.*, COUNT(participants.id) AS participant_count')
			->from('delegations')
			->join('participants', 'participants.delegation_id = delegations.id AND participants.is_active = 1', 'left')
			->group_by('delegations.id')
			->order_by('delegations.name', 'ASC')
			->get()->result_array();
	}

	public function save($name, $id = 0)
	{
		$data = array('name' => $name, 'updated_at' => gmdate('Y-m-d H:i:s'));
		if ($id) {
			return $this->db->where('id', $id)->update('delegations', $data);
		}
		$data['created_at'] = gmdate('Y-m-d H:i:s');
		return $this->db->insert('delegations', $data);
	}

	public function find($id)
	{
		return $this->db->get_where('delegations', array('id' => $id))->row_array();
	}

	public function current_sk($id)
	{
		return $this->db->order_by('id', 'DESC')->get_where('delegation_sks', array(
			'delegation_id' => (int) $id, 'is_active' => 1
		), 1)->row_array();
	}

	public function replace_sk($id, $file, $user_id)
	{
		if ( ! $this->db->trans_begin()) return FALSE;
		$delegation = $this->db->query('SELECT id FROM delegations WHERE id = ? FOR UPDATE', array($id));
		if ( ! $delegation || ! $delegation->row_array()) {
			$this->db->trans_rollback();
			return FALSE;
		}

		$this->db->where('delegation_id', $id)->where('is_active', 1)
			->update('delegation_sks', array('is_active' => 0));
		$this->db->insert('delegation_sks', array(
			'delegation_id' => $id,
			'file_path' => $file['path'],
			'original_name' => $file['name'],
			'is_active' => 1,
			'uploaded_by' => $user_id,
			'created_at' => gmdate('Y-m-d H:i:s')
		));
		return $this->db->trans_complete();
	}
}
