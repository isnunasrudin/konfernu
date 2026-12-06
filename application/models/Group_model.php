<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Group_model extends CI_Model
{
	public function all()
	{
		return $this->db->select('groups.*, COUNT(participants.id) AS member_count')
			->from('groups')
			->join('participants', 'participants.group_id = groups.id', 'left')
			->group_by('groups.id')
			->order_by('groups.is_system', 'DESC')
			->order_by('groups.name', 'ASC')
			->get()->result_array();
	}

	public function create($name, $kind)
	{
		return $this->db->insert('groups', array(
			'name' => $name,
			'kind' => $kind,
			'is_system' => 0,
			'is_active' => 1,
			'created_at' => gmdate('Y-m-d H:i:s')
		));
	}
}
