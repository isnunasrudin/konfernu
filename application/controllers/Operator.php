<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Operator extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('admin', 'operator'));
		$this->load->model('Attendance_model');
	}

	public function index()
	{
		$station = $this->Attendance_model->station();
		$events = $this->Attendance_model->open_events();
		$event_id = (int) $this->input->get('event_id');
		if ( ! $event_id && $events) $event_id = (int) $events[0]['id'];
		$selected = NULL;
		foreach ($events as $event) {
			if ((int) $event['id'] === $event_id) $selected = $event;
		}
		$this->render('operator/index', array(
			'title' => 'SIRKULASI',
			'events' => $events,
			'event' => $selected,
			'station' => $station
		), 'operator');
	}

	public function scan()
	{
		if ($this->input->method() !== 'post') show_404();
		$code = trim((string) $this->input->post('code', TRUE));
		$event_id = (int) $this->input->post('event_id');
		$manual_id = $this->input->post('participant_id');
		$confirm = $this->input->post('confirm_mandate') === '1';
		$station = $this->Attendance_model->station();
		$station_id = (int) $station['id'];
		$operator_id = (int) $this->current_user['id'];
		if ($manual_id === NULL) {
			$result = $this->Attendance_model->scan($code, $event_id, $station_id, $operator_id, $confirm);
		} elseif ($code === '' && is_string($manual_id) && ctype_digit($manual_id) && (int) $manual_id > 0) {
			$result = $this->Attendance_model->record_manual((int) $manual_id, $event_id, $station_id, $operator_id, $confirm);
		} else {
			$this->output->set_status_header(422);
			$result = array('status' => 'inactive', 'message' => 'Pilihan partisipan tidak valid.');
		}
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function search_participants()
	{
		if ($this->input->method() !== 'get') show_404();
		$value = $this->input->get('q');
		$query = is_string($value) ? trim($value) : '';
		$event_id = (int) $this->input->get('event_id');
		$this->output->set_content_type('application/json')->set_header('Cache-Control: private, no-store');

		if (mb_strlen($query) < 2 || mb_strlen($query) > 100) {
			$this->output->set_status_header(422)->set_output(json_encode(array('message' => 'Masukkan 2–100 karakter untuk mencari partisipan.')));
			return;
		}
		$this->load->model('Event_model');
		$event = $this->Event_model->find($event_id);
		if ( ! $event || ! $event['is_active']) {
			$this->output->set_status_header(404)->set_output(json_encode(array('message' => 'Kegiatan tidak tersedia. Muat ulang halaman.')));
			return;
		}
		$rows = $this->Attendance_model->search_participants($event_id, $query);
		$this->output->set_output(json_encode(array('participants' => array_slice($rows, 0, 25), 'more' => count($rows) > 25)));
	}
}
