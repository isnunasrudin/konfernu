<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Account_model extends CI_Model
{
	public function all($search)
	{
		$this->db->select('id, name, email, role, is_active')->from('users');
		if ($search !== '') $this->db->group_start()->like('name', $search)->or_like('email', $search)->group_end();
		return $this->db->order_by('name')->order_by('id')->get()->result_array();
	}

	public function find($id)
	{
		return $this->db->select('id, name, email, role, is_active')->get_where('users', array('id' => $id))->row_array();
	}

	public function save($id, $data)
	{
		if ($id) return $this->db->where('id', $id)->update('users', $data + array('updated_at' => gmdate('Y-m-d H:i:s')));
		return $this->db->insert('users', $data + array('is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')));
	}

	public function deactivate($id, $actor_id)
	{
		if ($id === $actor_id || ! $this->db->trans_begin()) return FALSE;
		$admins = $this->db->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id FOR UPDATE");
		if ( ! $admins) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$active_ids = array_map('intval', array_column($admins->result_array(), 'id'));
		if ( ! in_array($actor_id, $active_ids, TRUE) || (count($active_ids) === 1 && in_array($id, $active_ids, TRUE))) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$this->db->where('id', $id)->update('users', array('is_active' => 0, 'updated_at' => gmdate('Y-m-d H:i:s')));
		return $this->db->trans_complete();
	}
}
