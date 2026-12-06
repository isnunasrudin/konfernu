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

	public function events()
	{
		return $this->db->order_by('name')->get_where('events', array('is_active' => 1))->result_array();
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
		$this->db->trans_start();
		$data['created_at'] = gmdate('Y-m-d H:i:s');
		$this->db->insert('mandates', $data);
		$id = (int) $this->db->insert_id();
		$rows = array();
		foreach (array_unique(array_map('intval', $event_ids)) as $event_id) {
			$rows[] = array('mandate_id' => $id, 'event_id' => $event_id);
		}
		if ($rows) {
			$this->db->insert_batch('mandate_events', $rows);
		}
		$this->db->trans_complete();
		return $this->db->trans_status() ? $id : FALSE;
	}

	public function decide_mandate($id, $status, $sk_id, $admin_id, $note)
	{
		$this->db->trans_begin();
		$mandate = $this->db->query('SELECT * FROM `mandates` WHERE `id` = ? FOR UPDATE', array((int) $id))->row_array();
		if ( ! $mandate) {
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
