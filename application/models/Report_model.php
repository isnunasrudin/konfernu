<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Report_model extends CI_Model
{
	public function events()
	{
		return $this->db->order_by('deleted_at IS NOT NULL', 'ASC', FALSE)->order_by('id')->get('events')->result_array();
	}

	public function groups()
	{
		return $this->db->order_by('name')->get_where('groups', array('is_system' => 1))->result_array();
	}

	public function for_event($event_id, $group_id = 0)
	{
		$this->db->select('participants.id, participants.name, participants.kind, participants.title, participants.address, delegations.name AS delegation_name, attendance.id AS attendance_id, attendance.attendance_type, attendance.representative_name, attendance.attended_at');
		$this->db->from('event_participants');
		$this->db->join('participants', 'participants.id = event_participants.participant_id');
		$this->db->join('delegations', 'delegations.id = participants.delegation_id', 'left');
		$this->db->join('attendance', 'attendance.event_id = event_participants.event_id AND attendance.participant_id = participants.id', 'left');
		$this->db->where('event_participants.event_id', (int) $event_id);
		if ($group_id) {
			$this->db->where('participants.group_id', (int) $group_id);
		}
		return $this->db->order_by('participants.name')->get()->result_array();
	}
}
