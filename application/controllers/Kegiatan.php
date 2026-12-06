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
		$archived = $this->input->get('arsip') === '1';
		$this->render('events/index', array(
			'title' => 'Kegiatan', 'events' => $this->Event_model->all($archived), 'archived' => $archived, 'error' => $error
		));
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
		$saved = $this->Event_model->toggle_open((int) $id);
		$this->session->set_flashdata($saved ? 'success' : 'error',
			$saved ? 'Status kegiatan berhasil diperbarui.' : 'Status tidak dapat diubah. Periksa apakah kegiatan sudah dihapus.');
		redirect('kegiatan');
	}

	public function hapus($id)
	{
		$this->change_archive((int) $id, TRUE);
	}

	public function pulihkan($id)
	{
		$this->change_archive((int) $id, FALSE);
	}

	public function hapus_permanen($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$id = (int) $id;
		if ($this->input->post('confirmation') !== 'HAPUS') {
			$this->session->set_flashdata('error', 'Ketik HAPUS untuk mengonfirmasi penghapusan permanen.');
			redirect('kegiatan?arsip=1');
		}
		$deleted = $this->Event_model->permanently_delete_archived($id);
		if ( ! $deleted) {
			$this->session->set_flashdata('error', 'Penghapusan permanen gagal. Pastikan kegiatan masih berada di arsip.');
			redirect('kegiatan?arsip=1');
		}
		$this->activity_audit->describe($deleted['name'] . ' · ' . (int) $deleted['attendance_count'] . ' catatan presensi dihapus.', $id);
		$this->session->set_flashdata('success', 'Kegiatan dan riwayat presensinya berhasil dihapus permanen.');
		redirect('kegiatan?arsip=1');
	}

	private function change_archive($id, $archived)
	{
		if ($this->input->method() !== 'post') show_404();
		$saved = $this->Event_model->set_archived($id, $archived);
		$message = $archived ? 'Kegiatan dipindahkan ke arsip.' : 'Kegiatan berhasil dipulihkan dengan presensi tertutup.';
		$this->session->set_flashdata($saved ? 'success' : 'error', $saved ? $message : 'Perubahan tidak dapat disimpan. Periksa status kegiatan.');
		redirect($archived ? 'kegiatan' : 'kegiatan?arsip=1');
	}
}
