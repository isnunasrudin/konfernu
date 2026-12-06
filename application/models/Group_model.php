<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Group_model extends CI_Model
{
	public function all()
	{
		return $this->db->select('groups.*, COUNT(participants.id) AS member_count')
			->from('groups')
			->join('participants', 'participants.group_id = groups.id AND participants.deleted_at IS NULL', 'left')
			->where('groups.is_system', 1)
			->group_by('groups.id')
			->order_by("FIELD(groups.kind, 'participant', 'guest', 'committee')", '', FALSE)
			->get()->result_array();
	}
}
