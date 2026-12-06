<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Display extends MY_Controller
{
	public function index()
	{
		$this->require_role(array('admin', 'operator'));
		$this->load->model('Attendance_model');
		$this->load->model('Settings_model');
		$station = $this->Attendance_model->station();
		$duration = (int) $this->Settings_model->get('display_duration', '5');
		$this->render('display/index', array('title' => 'Display Konfernu', 'station' => $station, 'duration_ms' => max(2, min(20, $duration)) * 1000), 'display');
	}
}
