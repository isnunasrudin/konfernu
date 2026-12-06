<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Rekap extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Report_model');
	}

	public function index()
	{
		$events = $this->Report_model->events();
		$event_id = (int) $this->input->get('kegiatan');
		if ( ! $event_id && $events) $event_id = (int) $events[0]['id'];
		$group_id = (int) $this->input->get('kelompok');
		$status = (string) $this->input->get('status', TRUE);
		$rows = $event_id ? $this->Report_model->for_event($event_id, $group_id) : array();
		$counts = array('total' => count($rows), 'direct' => 0, 'mandate' => 0, 'absent' => 0);
		foreach ($rows as $row) {
			if ( ! $row['attendance_id']) $counts['absent']++;
			elseif ($row['attendance_type'] === 'mandate') $counts['mandate']++;
			else $counts['direct']++;
		}
		if ($status === 'direct') $rows = array_values(array_filter($rows, function ($row) { return $row['attendance_id'] && $row['attendance_type'] === 'direct'; }));
		if ($status === 'mandate') $rows = array_values(array_filter($rows, function ($row) { return $row['attendance_id'] && $row['attendance_type'] === 'mandate'; }));
		if ($status === 'absent') $rows = array_values(array_filter($rows, function ($row) { return ! $row['attendance_id']; }));
		$this->render('reports/index', array(
			'title' => 'Rekap Presensi', 'events' => $events, 'groups' => $this->Report_model->groups(),
			'event_id' => $event_id, 'group_id' => $group_id, 'status' => $status,
			'rows' => $rows, 'counts' => $counts
		));
	}
}
