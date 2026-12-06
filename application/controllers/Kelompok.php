<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelompok extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Group_model');
	}

	public function index()
	{
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama kelompok', 'required|trim|max_length[120]|is_unique[groups.name]');
			$this->form_validation->set_rules('kind', 'Metode presensi', 'required|in_list[participant,guest]');
			if ($this->form_validation->run()) {
				if ($this->Group_model->create(trim((string) $this->input->post('name', TRUE)), $this->input->post('kind'))) {
					$this->session->set_flashdata('success', 'Kelompok berhasil dibuat.');
					redirect('kelompok');
				}
				$error = 'Kelompok tidak dapat disimpan.';
			}
		}
		$this->render('groups/index', array(
			'title' => 'Kelompok',
			'groups' => $this->Group_model->all(),
			'error' => $error
		));
	}

	public function status($id)
	{
		$this->require_post();
		$group = $this->db->get_where('groups', array('id' => (int) $id))->row_array();
		if ( ! $group || $group['is_system']) {
			show_404();
		}
		$this->db->where('id', (int) $id)->update('groups', array('is_active' => $group['is_active'] ? 0 : 1));
		$this->session->set_flashdata('success', 'Status kelompok berhasil diperbarui.');
		redirect('kelompok');
	}

	private function require_post()
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
	}
}
