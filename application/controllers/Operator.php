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
			'title' => 'Monitor 1',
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
		$station = $this->Attendance_model->station();
		$result = $this->Attendance_model->scan(
			$code,
			$event_id,
			(int) $station['id'],
			(int) $this->current_user['id'],
			$this->input->post('confirm_mandate') === '1'
		);
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}
}
