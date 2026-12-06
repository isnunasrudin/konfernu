<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Document_model extends CI_Model
{
	public function participant($id)
	{
		return $this->db->select('participants.*, delegations.name AS delegation_name')->from('participants')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('participants.id', (int) $id)->get()->row_array();
	}

	public function active_sk($delegation_id)
	{
		return $this->db->order_by('created_at', 'DESC')->get_where('delegation_sks', array('delegation_id' => (int) $delegation_id, 'is_active' => 1))->result_array();
	}

	public function mandates()
	{
		return $this->db->select('mandates.*, participants.name AS participant_name, delegations.name AS delegation_name')
			->from('mandates')->join('participants', 'participants.id = mandates.participant_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->order_by('mandates.created_at', 'DESC')->get()->result_array();
	}

	public function events($include_archived = FALSE)
	{
		if ( ! $include_archived) $this->db->where(array('is_active' => 1, 'deleted_at' => NULL));
		return $this->db->order_by('name')->get('events')->result_array();
	}

	public function mandate($id)
	{
		$mandate = $this->db->get_where('mandates', array('id' => (int) $id))->row_array();
		if ($mandate) {
			$mandate['event_ids'] = array_map('intval', array_column(
				$this->db->select('event_id')->get_where('mandate_events', array('mandate_id' => (int) $id))->result_array(),
				'event_id'
			));
		}
		return $mandate;
	}

	public function create_mandate($data, $event_ids)
	{
		$event_ids = array_values(array_unique(array_map('intval', $event_ids)));
		if ( ! $event_ids) return FALSE;
		$this->db->trans_begin();
		$events = $this->db->query('SELECT id FROM events WHERE id IN ? AND is_active = 1 AND deleted_at IS NULL ORDER BY id FOR UPDATE', array($event_ids));
		if ( ! $events || $events->num_rows() !== count($event_ids)) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$participant = $this->db->query('SELECT id FROM participants WHERE id = ? AND deleted_at IS NULL FOR UPDATE', array((int) $data['participant_id']));
		if ( ! $participant || ! $participant->num_rows()) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$data['created_at'] = gmdate('Y-m-d H:i:s');
		$this->db->insert('mandates', $data);
		$id = (int) $this->db->insert_id();
		$rows = array();
		foreach ($event_ids as $event_id) {
			$rows[] = array('mandate_id' => $id, 'event_id' => $event_id);
		}
		if ($rows) {
			$this->db->insert_batch('mandate_events', $rows);
		}
		return $this->db->trans_complete() ? $id : FALSE;
	}

	public function decide_mandate($id, $status, $sk_id, $admin_id, $note)
	{
		$this->db->trans_begin();
		$mandate = $this->db->query('SELECT * FROM `mandates` WHERE `id` = ? FOR UPDATE', array((int) $id))->row_array();
		if ( ! $mandate) {
			$this->db->trans_rollback();
			return FALSE;
		}
		if ($status === 'approved' && ! $this->db->query(
			'SELECT event_id FROM mandate_events WHERE mandate_id = ? LIMIT 1 FOR UPDATE', array((int) $id)
		)->row_array()) {
			$this->db->trans_rollback();
			return FALSE;
		}
		$update = array('status' => $status, 'verified_by' => $admin_id, 'verified_at' => gmdate('Y-m-d H:i:s'), 'verification_note' => $note ?: NULL);
		if ($status === 'approved') {
			$update['verified_sk_id'] = $sk_id;
		}
		$this->db->where('id', (int) $id)->update('mandates', $update);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
