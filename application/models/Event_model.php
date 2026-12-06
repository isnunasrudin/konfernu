<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Event_model extends CI_Model
{
	public function all($archived = FALSE)
	{
		return $this->db->select('events.*, COUNT(DISTINCT event_participants.participant_id) AS participant_count, COUNT(DISTINCT attendance.participant_id) AS attendance_count')
			->from('events')
			->join('event_participants', 'event_participants.event_id = events.id', 'left')
			->join('attendance', 'attendance.event_id = events.id', 'left')
			->where($archived ? 'events.deleted_at IS NOT NULL' : 'events.deleted_at IS NULL', NULL, FALSE)
			->group_by('events.id')->order_by('events.id', 'ASC')->get()->result_array();
	}

	public function public_enrollments($participant_id)
	{
		return $this->db->select('events.name')->from('event_participants')
			->join('events', 'events.id = event_participants.event_id')
			->where('event_participants.participant_id', $participant_id)
			->where('events.is_active', 1)->where('events.deleted_at', NULL)
			->order_by('events.id')->get()->result_array();
	}

	public function find($id)
	{
		return $this->db->get_where('events', array('id' => (int) $id, 'deleted_at' => NULL))->row_array();
	}

	public function toggle_open($id)
	{
		return $this->db->where('id', (int) $id)->where('deleted_at', NULL)
			->set('is_open', '1 - is_open', FALSE)
			->update('events', array('updated_at' => gmdate('Y-m-d H:i:s')))
			&& $this->db->affected_rows() === 1;
	}

	public function set_archived($id, $archived)
	{
		$now = gmdate('Y-m-d H:i:s');
		return $this->db->where('id', (int) $id)
			->where($archived ? 'deleted_at IS NULL' : 'deleted_at IS NOT NULL', NULL, FALSE)
			->update('events', array('deleted_at' => $archived ? $now : NULL, 'is_open' => 0, 'updated_at' => $now))
			&& $this->db->affected_rows() === 1;
	}

	public function permanently_delete_archived($id)
	{
		if ( ! $this->db->trans_begin()) return FALSE;
		$event = $this->db->query('SELECT name FROM events WHERE id = ? AND deleted_at IS NOT NULL FOR UPDATE', array($id));
		if ( ! $event || ! ($event = $event->row_array())) {
			$this->db->trans_rollback();
			return FALSE;
		}

		if ( ! $this->db->where('event_id', $id)->delete('attendance')) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$event['attendance_count'] = $this->db->affected_rows();
		// Event membership is removed by its foreign key when the event is deleted.
		if ( ! $this->db->where('event_id', $id)->delete('mandate_events')
			|| ! $this->db->where('id', $id)->delete('events')
			|| $this->db->affected_rows() !== 1 || ! $this->db->trans_status() || ! $this->db->trans_commit()) {
			$this->db->trans_rollback();
			return FALSE;
		}
		return $event;
	}

	public function create($name, $description)
	{
		return $this->db->insert('events', array(
			'name' => $name,
			'description' => $description ?: NULL,
			'is_open' => 0,
			'is_active' => 1,
			'created_at' => gmdate('Y-m-d H:i:s')
		));
	}

	public function participants($event_id)
	{
		$this->db->select('participants.id, participants.group_id, participants.name, participants.kind, participants.title, delegations.name AS delegation_name, event_participants.participant_id AS enrolled');
		$this->db->from('participants');
		$this->db->join('delegations', 'delegations.id = participants.delegation_id', 'left');
		$this->db->join('event_participants', 'event_participants.participant_id = participants.id AND event_participants.event_id = ' . (int) $event_id, 'left', FALSE);
		$this->db->where('participants.is_active', 1);
		$participants = $this->db->order_by('participants.name', 'ASC')->get()->result_array();
		foreach ($participants as &$participant) {
			$participant['group_ids'] = array((int) $participant['group_id']);
		}
		return $participants;
	}

	public function groups_with_members()
	{
		$groups = $this->db->get_where('groups', array('is_system' => 1, 'is_active' => 1))->result_array();
		foreach ($groups as &$group) {
			$group['participant_ids'] = array_map('intval', array_column(
				$this->db->select('id')->get_where('participants', array('group_id' => $group['id'], 'is_active' => 1))->result_array(),
				'id'
			));
		}
		return $groups;
	}

	public function sync_participants($event_id, $participant_ids)
	{
		$this->db->trans_begin();
		$event = $this->db->query('SELECT deleted_at FROM events WHERE id = ? FOR UPDATE', array((int) $event_id))->row_array();
		if ( ! $event || $event['deleted_at'] !== NULL) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$attending = array_map('intval', array_column(
			$this->db->select('participant_id')->get_where('attendance', array('event_id' => $event_id))->result_array(),
			'participant_id'
		));
		$valid = array_map('intval', array_column(
			$this->db->select('id')->get_where('participants', array('is_active' => 1))->result_array(),
			'id'
		));
		$participant_ids = array_values(array_unique(array_intersect(array_map('intval', $participant_ids), $valid)));
		$participant_ids = array_values(array_unique(array_merge($participant_ids, $attending)));
		$enrollment = $this->db->select('event_participants.participant_id, participants.deleted_at')
			->from('event_participants')->join('participants', 'participants.id = event_participants.participant_id')
			->where('event_participants.event_id', $event_id)->get()->result_array();
		$current = array_map('intval', array_column($enrollment, 'participant_id'));
		foreach ($enrollment as $row) {
			if ($row['deleted_at'] !== NULL) $participant_ids[] = (int) $row['participant_id'];
		}
		$remove = array_values(array_diff($current, $participant_ids));
		$add = array_values(array_diff($participant_ids, $current));
		if ($remove) {
			$this->db->where('event_id', $event_id)->where_in('participant_id', $remove)->delete('event_participants');
		}
		if ($add) {
			$rows = array();
			foreach ($add as $participant_id) {
				$rows[] = array('event_id' => $event_id, 'participant_id' => $participant_id, 'created_at' => gmdate('Y-m-d H:i:s'));
			}
			$this->db->insert_batch('event_participants', $rows);
		}
		return $this->db->trans_complete();
	}
}
