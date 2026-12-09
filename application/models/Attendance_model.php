<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Attendance_model extends CI_Model
{
	public function open_events()
	{
		return $this->db->order_by('id')->get_where('events', array('is_active' => 1, 'deleted_at' => NULL))->result_array();
	}

	public function station()
	{
		$station = $this->db->order_by('id')->get_where('stations', array('is_active' => 1))->row_array();
		return $station ?: array('id' => 0, 'name' => 'Monitor 1');
	}

	public function search_participants($event_id, $query)
	{
		$event_id = (int) $event_id;
		return $this->db->select('participants.id, participants.name, participants.title, groups.name AS group_name, delegations.name AS delegation_name')
			->select('enrollment.participant_id IS NOT NULL AS enrolled, presence.id IS NOT NULL AS attended', FALSE)
			->from('participants')
			->join('groups', 'groups.id = participants.group_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->join('event_participants AS enrollment', 'enrollment.participant_id = participants.id AND enrollment.event_id = ' . $event_id, 'left')
			->join('attendance AS presence', 'presence.participant_id = participants.id AND presence.event_id = ' . $event_id, 'left')
			->where('participants.is_active', 1)->where('participants.deleted_at', NULL)
			->group_start()->like('participants.name', $query)->or_like('delegations.name', $query)->group_end()
			->order_by('participants.name')->order_by('participants.id')->limit(26)->get()->result_array();
	}

	public function scan($code, $event_id, $station_id, $operator_id, $confirm_mandate = FALSE)
	{
		return $this->record($code, NULL, $event_id, $station_id, $operator_id, $confirm_mandate);
	}

	public function record_manual($participant_id, $event_id, $station_id, $operator_id, $confirm_mandate = FALSE)
	{
		return $this->record('', $participant_id, $event_id, $station_id, $operator_id, $confirm_mandate);
	}

	private function record($code, $manual_participant_id, $event_id, $station_id, $operator_id, $confirm_mandate)
	{
		$this->db->trans_begin();
		$event = $this->db->query('SELECT * FROM `events` WHERE `id` = ? FOR UPDATE', array((int) $event_id))->row_array();
		if ( ! $event || $event['deleted_at'] !== NULL || ! $event['is_active'] || ! $event['is_open']) {
			$this->db->trans_rollback();
			return array('status' => 'event_closed', 'message' => 'Kegiatan ini sedang ditutup.');
		}

		$manual = $manual_participant_id !== NULL;
		$credential = $manual ? NULL : $this->credential($code);
		if ( ! $manual && ! $credential) {
			$this->db->trans_rollback();
			return array('status' => 'unknown', 'message' => strpos($code, 'NFC:') === 0
				? 'Serial NFC HP belum terdaftar atau kartunya sudah dicabut. Daftarkan serialnya dari menu Partisipan.'
				: 'Kartu atau QR tidak dikenal, sudah dicabut, atau tidak valid.');
		}
		$participant = $this->db->query('SELECT * FROM participants WHERE id = ? AND is_active = 1 AND deleted_at IS NULL FOR UPDATE',
			array($manual ? $manual_participant_id : $credential['participant_id']))->row_array();
		if ( ! $participant) {
			$this->db->trans_rollback();
			return array('status' => 'inactive', 'message' => 'Partisipan ini tidak aktif.');
		}
		if ( ! $manual && $credential['method'] !== ($participant['kind'] === 'participant' ? 'nfc' : 'qr')) {
			$this->db->trans_rollback();
			return array('status' => 'unknown', 'message' => 'Gunakan kode QR untuk panitia dan undangan, atau kartu NFC untuk peserta.');
		}
		$enrolled = $this->db->where('event_id', $event_id)->where('participant_id', $participant['id'])->count_all_results('event_participants') > 0;
		if ( ! $enrolled) {
			$this->db->trans_rollback();
			return array('status' => 'not_enrolled', 'message' => 'Partisipan belum terdaftar pada kegiatan ini.');
		}

		$existing = $this->db->get_where('attendance', array('event_id' => $event_id, 'participant_id' => $participant['id']))->row_array();
		if ($existing) {
			$this->db->trans_rollback();
			return $this->scan_result($event, $participant, $existing, 'already');
		}

		$mandate = $this->mandate_for_event($participant['id'], $event_id);
		if ($mandate && $mandate['status'] === 'pending') {
			$this->db->trans_rollback();
			return array('status' => 'mandate_pending', 'message' => 'Surat mandat peserta ini masih menunggu verifikasi.', 'participant_name' => $participant['name']);
		}
		if ($mandate && $mandate['status'] === 'approved' && ! $confirm_mandate) {
			$this->db->trans_rollback();
			return array(
				'status' => 'mandate_required',
				'message' => 'Partisipan ini terdaftar dengan surat mandat untuk kegiatan ini.',
				'participant_id' => (int) $participant['id'],
				'participant_name' => $participant['name'],
				'representative_name' => $mandate['representative_name'],
				'representative_title' => $mandate['representative_title'],
				'mandate_id' => (int) $mandate['id'],
				'event_id' => (int) $event_id,
				'code' => $code
			);
		}
		if ($confirm_mandate && ( ! $mandate || $mandate['status'] !== 'approved')) {
			$this->db->trans_rollback();
			return array('status' => 'mandate_invalid', 'message' => 'Mandat tidak lagi berlaku untuk kegiatan ini.');
		}

		$attendance_type = $mandate && $mandate['status'] === 'approved' ? 'mandate' : 'direct';
		$this->db->query('INSERT INTO `attendance` (`event_id`, `participant_id`, `credential_id`, `method`, `attendance_type`, `mandate_id`, `representative_name`, `verified_sk_id`, `station_id`, `operator_id`, `attended_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', array(
			$event_id,
			$participant['id'],
			$credential['id'] ?? NULL,
			$manual ? 'manual' : $credential['method'],
			$attendance_type,
			$attendance_type === 'mandate' ? $mandate['id'] : NULL,
			$attendance_type === 'mandate' ? $mandate['representative_name'] : NULL,
			$attendance_type === 'mandate' ? $mandate['verified_sk_id'] : NULL,
			$station_id,
			$operator_id
		));
		$attendance_id = (int) $this->db->insert_id();
		if ($this->db->trans_status() === FALSE || $attendance_id <= 0 || ! $this->db->trans_commit()) {
			$this->db->trans_rollback();
			return array('status' => 'error', 'message' => 'Presensi gagal disimpan.');
		}
		return $this->scan_result($event, $participant, array(
			'id' => $attendance_id,
			'attendance_type' => $attendance_type,
			'representative_name' => $attendance_type === 'mandate' ? $mandate['representative_name'] : NULL
		), 'success');
	}

	private function scan_result($event, $participant, $attendance, $status)
	{
		$result = array(
			'status' => $status,
			'attendance_id' => (int) $attendance['id'],
			'event_id' => (int) $event['id'],
			'event_name' => $event['name'],
			'participant_id' => (int) $participant['id'],
			'name' => $participant['name'],
			'kind' => $participant['kind'],
			'title' => $participant['title'],
			'delegation_name' => $this->delegation_name($participant['delegation_id']),
			'attendance_type' => $attendance['attendance_type'],
			'representative_name' => $attendance['representative_name'],
			'message' => $status === 'already' ? 'Partisipan sudah tercatat hadir.' :
				($attendance['attendance_type'] === 'mandate' ? 'Hadir melalui mandat berhasil dicatat.' : 'Presensi berhasil dicatat.')
		);
		if (isset($attendance['attended_at'])) $result['attended_at'] = $attendance['attended_at'];
		return $result;
	}

	private function credential($code)
	{
		if (strpos($code, 'KNU-GUEST-') === 0) {
			return $this->db->get_where('credentials', array('qr_token_hash' => hash('sha256', substr($code, 10)), 'method' => 'qr', 'is_active' => 1))->row_array();
		}
		if (strpos($code, 'NFC:') === 0) {
			$this->load->helper('nfc');
			$uid = nfc_web_uid(substr($code, 4));
			return $uid ? $this->db->get_where('credentials', array('nfc_web_uid' => $uid, 'method' => 'nfc', 'is_active' => 1))->row_array() : FALSE;
		}
		if ( ! preg_match('/^[0-9]{1,64}$/D', $code)) return FALSE;
		return $this->db->get_where('credentials', array('nfc_uid' => $code, 'method' => 'nfc', 'is_active' => 1))->row_array();
	}

	private function mandate_for_event($participant_id, $event_id)
	{
		return $this->db->select('mandates.*')->from('mandates')
			->join('mandate_events', 'mandate_events.mandate_id = mandates.id')
			->where('mandates.participant_id', (int) $participant_id)
			->where('mandate_events.event_id', (int) $event_id)
			->where_in('mandates.status', array('pending', 'approved'))
			->order_by('mandates.id', 'DESC')->limit(1)->get()->row_array();
	}

	private function delegation_name($id)
	{
		$row = $id ? $this->db->select('name')->get_where('delegations', array('id' => $id))->row_array() : NULL;
		return $row ? $row['name'] : NULL;
	}
}
