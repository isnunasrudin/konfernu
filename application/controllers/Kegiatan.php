<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kegiatan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Event_model');
	}

	public function index()
	{
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama kegiatan', 'required|trim|max_length[150]');
			$this->form_validation->set_rules('description', 'Keterangan', 'trim');
			if ($this->form_validation->run()) {
				if ($this->Event_model->create(trim((string) $this->input->post('name', TRUE)), trim((string) $this->input->post('description', TRUE)))) {
					$this->session->set_flashdata('success', 'Kegiatan berhasil ditambahkan.');
					redirect('kegiatan');
				}
				$error = 'Kegiatan tidak dapat disimpan.';
			}
		}
		$this->render('events/index', array('title' => 'Kegiatan', 'events' => $this->Event_model->all(), 'error' => $error));
	}

	public function detail($id)
	{
		$event = $this->Event_model->find((int) $id);
		if ( ! $event) {
			show_404();
		}
		$error = NULL;
		if ($this->input->method() === 'post') {
			$ids = $this->input->post('participant_ids');
			$ids = is_array($ids) ? $ids : array();
			if ($this->Event_model->sync_participants((int) $id, $ids)) {
				$this->session->set_flashdata('success', 'Daftar kepesertaan kegiatan berhasil diperbarui.');
				redirect('kegiatan/detail/' . (int) $id);
			}
			$error = 'Daftar kepesertaan tidak dapat disimpan.';
		}
		$this->render('events/detail', array(
			'title' => $event['name'],
			'event' => $event,
			'participants' => $this->Event_model->participants((int) $id),
			'groups' => $this->Event_model->groups_with_members(),
			'error' => $error
		));
	}

	public function status($id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$event = $this->Event_model->find((int) $id);
		if ( ! $event) {
			show_404();
		}
		$this->db->where('id', (int) $id)->update('events', array('is_open' => $event['is_open'] ? 0 : 1, 'updated_at' => gmdate('Y-m-d H:i:s')));
		$this->session->set_flashdata('success', 'Status kegiatan berhasil diperbarui.');
		redirect('kegiatan');
	}
}
