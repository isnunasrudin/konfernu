<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Delegasi extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Delegation_model');
	}

	public function index()
	{
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama delegasi', 'required|trim|max_length[190]');
			if ($this->form_validation->run()) {
				$name = trim((string) $this->input->post('name', TRUE));
				if ($this->Delegation_model->save($name)) {
					$this->session->set_flashdata('success', 'Delegasi berhasil ditambahkan.');
					redirect('delegasi');
				}
				$error = 'Delegasi tidak dapat disimpan.';
			}
		}
		$per_page = 15;
		$total = $this->Delegation_model->count_all();
		$page_count = max(1, (int) ceil($total / $per_page));
		$page = min($page_count, max(1, (int) $this->input->get('page')));
		$offset = ($page - 1) * $per_page;
		$this->render('delegations/index', array(
			'title' => 'Delegasi',
			'delegations' => $this->Delegation_model->page($per_page, $offset),
			'total' => $total,
			'page_count' => $page_count,
			'page' => $page,
			'offset' => $offset,
			'error' => $error
		));
	}

	public function tambah_peserta($id)
	{
		if ($this->input->method() === 'post') return $this->peserta($id);
		redirect('delegasi/peserta/' . (int) $id);
	}

	public function peserta($id)
	{
		$delegation = $this->Delegation_model->find((int) $id);
		if ( ! $delegation) show_404();

		$this->load->model('Participant_model');
		$groups = $this->db->order_by('is_system', 'DESC')->order_by('name')
			->get_where('groups', array('kind' => 'participant', 'is_system' => 1, 'is_active' => 1))->result_array();
		$groups_by_id = array_column($groups, NULL, 'id');
		$group_id = (int) ($this->input->post('group_id') ?? ($groups[0]['id'] ?? 0));
		$entries = array(array('name' => '', 'title' => ''));
		$errors = array();
		$positions = array('Rois Syuriah', 'Katib Syuriah', 'Ketua Tanfidziyah', 'Sekretaris Tanfidziyah');

		if ($this->input->method() === 'post') {
			$submitted = $this->input->post('participants');
			$rows = array();
			$entries = array();
			if ( ! isset($groups_by_id[$group_id])) $errors[] = 'Pilih klasifikasi NFC yang tersedia.';
			if (is_array($submitted) && count($submitted) > 100) $errors[] = 'Masukkan maksimal 100 peserta per batch.';
			foreach (array_slice(is_array($submitted) ? $submitted : array(), 0, 100) as $entry) {
				$name = isset($entry['name']) && is_string($entry['name']) ? trim($entry['name']) : '';
				$title = isset($entry['title']) && is_string($entry['title']) ? trim($entry['title']) : '';
				$entries[] = array('name' => $name, 'title' => $title);
				if ($name === '' || mb_strlen($name) > 190) {
					$errors[] = 'Nama pada baris ' . count($entries) . ' wajib diisi (maks. 190 karakter).';
				} elseif ($title !== '' && ! in_array($title, $positions, TRUE)) {
					$errors[] = 'Pilih jabatan yang tersedia pada baris ' . count($entries) . '.';
				} else {
					$rows[] = end($entries);
				}
			}
			if ( ! $entries) {
				$entries[] = array('name' => '', 'title' => '');
				$errors[] = 'Masukkan minimal satu peserta.';
			}

			if ( ! $errors) {
				if ($this->Participant_model->add_delegation_batch((int) $id, $group_id, $rows)) {
					$this->session->set_flashdata('success', count($rows) . ' peserta berhasil ditambahkan ke delegasi ' . $delegation['name'] . '.');
					redirect('delegasi/peserta/' . (int) $id);
				}
				$errors[] = 'Daftar peserta tidak dapat disimpan. Silakan coba lagi.';
			}
		}

		$this->render('delegations/participant_batch', array(
			'title' => 'Kelola peserta delegasi',
			'participants' => $this->Participant_model->for_delegation((int) $id),
			'delegation' => $delegation,
			'sk' => $this->Delegation_model->current_sk((int) $id),
			'groups' => $groups,
			'group_id' => $group_id,
			'positions' => $positions,
			'entries' => $entries,
			'errors' => $errors
		));
	}

	public function edit($id)
	{
		$id = (int) $id;
		$delegation = $this->Delegation_model->find($id);
		if ( ! $delegation) {
			show_404();
		}
		$error = NULL;
		if ($this->input->method() === 'post' && $this->input->post('action') === 'upload_sk') {
			$this->load->library('private_documents');
			$file = $this->private_documents->upload('document', 'delegation-sk');
			if (isset($file['error'])) {
				$error = $file['error'];
			} elseif ($this->Delegation_model->replace_sk($id, $file, $this->current_user['id'])) {
				$this->session->set_flashdata('success', 'Surat Keputusan berhasil disimpan.');
				redirect('delegasi/edit/' . $id);
			} else {
				$path = $this->private_documents->absolute_path($file['path']);
				if ($path) unlink($path);
				$error = 'Surat Keputusan tidak dapat disimpan.';
			}
		} elseif ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama delegasi', 'required|trim|max_length[190]');
			if ($this->form_validation->run()) {
				if ($this->Delegation_model->save(trim((string) $this->input->post('name', TRUE)), $id)) {
					$this->session->set_flashdata('success', 'Nama delegasi berhasil diperbarui.');
					redirect('delegasi');
				}
				$error = 'Nama delegasi tidak dapat diperbarui.';
			}
		}
		$this->render('delegations/edit', array(
			'title' => 'Ubah delegasi',
			'delegation' => $delegation,
			'sk' => $this->Delegation_model->current_sk($id),
			'error' => $error
		));
	}

	public function sk_file($id)
	{
		$this->load->library('private_documents');
		$row = $this->db->get_where('delegation_sks', array('id' => (int) $id))->row_array();
		$this->stream_file($row);
	}

	private function stream_file($row)
	{
		if ( ! $row) show_404();
		$path = $this->private_documents->absolute_path($row['file_path']);
		if ( ! $path) show_404();
		$mime = mime_content_type($path);
		if ( ! in_array($mime, array('application/pdf', 'image/jpeg', 'image/png'), TRUE)) show_404();
		$this->output->set_content_type($mime);
		$this->output->set_header('Content-Disposition: inline; filename="' . rawurlencode($row['original_name']) . '"');
		$this->output->set_header('X-Content-Type-Options: nosniff');
		$this->output->set_output(file_get_contents($path));
	}
}
