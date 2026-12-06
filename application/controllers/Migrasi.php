<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migrasi extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Migration_status_model');
	}

	public function index()
	{
		$message = NULL;
		if ($this->input->method() === 'post') {
			$this->load->library('migration');
			$result = $this->migration->latest();
			if ($result === FALSE) {
				$message = 'Migrasi gagal: ' . strip_tags($this->migration->error_string());
			} else {
				$this->session->set_flashdata('success', 'Migrasi selesai. Versi skema ' . $result . '.');
				redirect('migrasi');
			}
		}
		$this->render('system/migrations', array('title' => 'Migrasi', 'status' => $this->Migration_status_model->status(), 'error' => $message));
	}
}
