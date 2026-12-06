<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Partisipan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Participant_model');
	}

	public function index()
	{
		$search = trim((string) $this->input->get('q', TRUE));
		$group_id = (int) $this->input->get('group_id');
		$this->render('participants/index', array(
			'title' => 'Partisipan',
			'participants' => $this->Participant_model->all($search, $group_id),
			'search' => $search,
			'group_id' => $group_id,
			'groups' => $this->Participant_model->groups()
		));
	}

	public function create()
	{
		$this->form(0);
	}

	public function edit($id)
	{
		$this->form((int) $id);
	}

	private function form($id)
	{
		$record = $id ? $this->Participant_model->find($id) : array(
			'name' => '', 'group_id' => 0, 'kind' => 'participant', 'title' => '',
			'delegation_id' => '', 'address' => '', 'photo_path' => NULL, 'is_active' => 1
		);
		if ( ! $record) {
			show_404();
		}

		$groups = $this->Participant_model->groups($record['group_id'] ? array($record['group_id']) : array());
		$groups_by_id = array_column($groups, NULL, 'id');
		$selected = $groups_by_id[(int) $this->input->post('group_id')] ?? NULL;
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama', 'required|trim|max_length[190]');
			$this->form_validation->set_rules('group_id', 'Klasifikasi', 'required|integer');
			$this->form_validation->set_rules('title', 'Jabatan', 'trim|max_length[150]');
			$this->form_validation->set_rules('delegation_id', 'Delegasi', 'integer');
			$this->form_validation->set_rules('address', 'Alamat', 'trim');
			if ($this->form_validation->run()) {
				if ( ! $selected) {
					$error = 'Pilih klasifikasi yang tersedia.';
				} elseif ($id && $selected['kind'] !== $record['kind']) {
					$error = 'Kelompok partisipan yang sudah terdaftar tidak dapat diubah.';
				} elseif ($selected['kind'] === 'participant' && $this->input->post('delegation_id') && ! $this->valid_delegation($this->input->post('delegation_id'))) {
					$error = 'Pilih delegasi yang tersedia.';
				} else {
					$kind = $selected['kind'];
					$data = array(
						'name' => trim((string) $this->input->post('name', TRUE)),
						'kind' => $kind,
						'group_id' => $selected['id'],
						'title' => $kind !== 'guest' ? trim((string) $this->input->post('title', TRUE)) : NULL,
						'delegation_id' => $kind === 'participant' && $this->input->post('delegation_id') ? (int) $this->input->post('delegation_id') : NULL,
						'address' => $kind === 'guest' ? trim((string) $this->input->post('address', TRUE)) : NULL,
						'is_active' => $this->input->post('is_active') ? 1 : 0,
					);
					$photo = NULL;
					if ($kind === 'committee' && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
						$upload = $_FILES['photo'];
						$dimensions = $upload['error'] === UPLOAD_ERR_OK && is_uploaded_file($upload['tmp_name'])
							? @getimagesize($upload['tmp_name']) : FALSE;
						if ( ! $dimensions || $dimensions[0] * 4 !== $dimensions[1] * 3) {
							$error = 'Foto harus berupa gambar dengan rasio 3:4. Pilih kembali foto untuk memotongnya.';
						} else {
							$this->load->library('private_documents');
							$photo = $this->private_documents->upload('photo', 'committee-photos', 'jpg|jpeg|png|webp', 2048);
							if (isset($photo['error'])) $error = $photo['error'];
							else $data['photo_path'] = $photo['path'];
						}
					}
					if ($error === NULL) {
						$issues_qr = ! $id && $kind === 'guest';
						$saved = $issues_qr
							? $this->Participant_model->create_guest_with_qr($data, $this->current_user['id'])
							: $this->Participant_model->save($data, $id);
						if ($saved) {
							$this->session->set_flashdata('success', $issues_qr
								? 'Undangan berhasil ditambahkan dan QR sudah diterbitkan.'
								: 'Data partisipan berhasil disimpan.');
							redirect('partisipan');
						}
						if ($photo && ($path = $this->private_documents->absolute_path($photo['path']))) unlink($path);
						$error = 'Data partisipan tidak dapat disimpan. Periksa koneksi database dan coba lagi.';
					}
				}
			}
		}

		$this->render('participants/form', array(
			'title' => $id ? 'Ubah partisipan' : 'Tambah partisipan',
			'record' => $record,
			'groups' => $groups,
			'delegations' => $this->Participant_model->delegations(),
			'error' => $error
		));
	}

	public function foto($id)
	{
		$person = $this->Participant_model->find((int) $id);
		if ( ! $person || $person['kind'] !== 'committee' || empty($person['photo_path'])) show_404();
		$this->load->library('private_documents');
		$path = $this->private_documents->absolute_path($person['photo_path']);
		if ( ! $path) show_404();
		$mime = mime_content_type($path);
		if ( ! in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), TRUE)) show_404();
		$this->output->set_content_type($mime)->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store')->set_output(file_get_contents($path));
	}

	private function valid_delegation($value)
	{
		return $this->db->where('id', (int) $value)->count_all_results('delegations') > 0;
	}

	public function status($id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$record = $this->Participant_model->find((int) $id);
		if ( ! $record) {
			show_404();
		}
		$this->db->where('id', (int) $id)->update('participants', array(
			'is_active' => $record['is_active'] ? 0 : 1,
			'updated_at' => gmdate('Y-m-d H:i:s')
		));
		$this->session->set_flashdata('success', 'Status partisipan berhasil diperbarui.');
		redirect('partisipan');
	}
}
