<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Aktivitas extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Activity_log_model');
	}

	public function index()
	{
		$this->output->set_header('Cache-Control: private, no-store');
		$modules = $this->Activity_log_model->modules();
		$outcomes = array('berhasil' => 'Berhasil', 'ditolak' => 'Ditolak', 'gagal' => 'Gagal');
		$module = $this->input->get('module');
		$outcome = $this->input->get('outcome');
		$search = $this->input->get('q');
		$last_id = $this->Activity_log_model->last_id();
		$snapshot = (int) $this->input->get('snapshot');
		$filters = array(
			'module' => is_string($module) && isset($modules[$module]) ? $module : '',
			'outcome' => is_string($outcome) && isset($outcomes[$outcome]) ? $outcome : '',
			'q' => is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '',
			'snapshot' => $snapshot > 0 ? min($snapshot, $last_id) : $last_id
		);

		$per_page = 50;
		$total = $this->Activity_log_model->count($filters);
		$page_count = max(1, (int) ceil($total / $per_page));
		$page = min($page_count, max(1, (int) $this->input->get('page')));
		$offset = ($page - 1) * $per_page;
		$this->render('system/activity', array(
			'title' => 'Log aktivitas', 'logs' => $this->Activity_log_model->page($filters, $per_page, $offset),
			'modules' => $modules, 'outcomes' => $outcomes, 'filters' => $filters,
			'total' => $total, 'offset' => $offset, 'page' => $page, 'page_count' => $page_count
		));
	}
}
