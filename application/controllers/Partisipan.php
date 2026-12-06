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
		$archived = $this->input->get('arsip') === '1';
		$this->render('participants/index', array(
			'title' => 'Partisipan',
			'participants' => $this->Participant_model->all($search, $group_id, $archived),
			'archived' => $archived,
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

	public function import_preview()
	{
		if ($this->input->method() !== 'post') show_404();
		$group = $this->import_group((int) $this->input->post('group_id'));
		if ( ! $group) return $this->import_json(array('message' => 'Pilih kelompok yang tersedia.'), 422);

		$this->load->library('participant_spreadsheet');
		try {
			$rows = $this->participant_spreadsheet->rows($this->input->post('worksheet'), $group['kind']);
		} catch (InvalidArgumentException $exception) {
			return $this->import_json(array('message' => $exception->getMessage()), 422);
		}
		$delegations = $group['kind'] === 'participant' ? $this->Participant_model->delegations() : array();
		$names = array();
		foreach ($delegations as $delegation) {
			$names[mb_strtolower($delegation['name'], 'UTF-8')][] = (int) $delegation['id'];
		}
		foreach ($rows as &$row) {
			if (isset($row['delegasi'])) {
				$matches = $names[mb_strtolower($row['delegasi'], 'UTF-8')] ?? array();
				$row['delegation_id'] = count($matches) === 1 ? $matches[0] : '';
			}
		}
		unset($row);

		$token = bin2hex(random_bytes(24));
		$this->session->set_userdata('participant_import', array(
			'token' => $token, 'group_id' => (int) $group['id'], 'user_id' => $this->current_user['id'],
			'count' => count($rows), 'expires' => time() + 3600
		));
		$this->import_json(array('token' => $token, 'kind' => $group['kind'], 'group' => $group['name'],
			'rows' => $rows, 'delegations' => $delegations));
	}

	public function import_save()
	{
		if ($this->input->method() !== 'post') show_404();
		$draft = $this->session->userdata('participant_import');
		$token = $this->input->post('draft');
		if ( ! $draft || ! is_string($token) || ! hash_equals($draft['token'], $token)
			|| $draft['user_id'] !== $this->current_user['id'] || $draft['expires'] < time()) {
			return $this->import_json(array('message' => 'Pratinjau sudah kedaluwarsa. Pilih kembali file Excel.'), 409);
		}
		$group = $this->import_group($draft['group_id']);
		$input = $this->input->post('rows');
		$rows = is_string($input) ? json_decode($input, TRUE) : NULL;
		if ( ! $group || ! is_array($rows) || ! $rows || count($rows) > $draft['count']
			|| array_keys($rows) !== range(0, count($rows) - 1)) {
			return $this->import_json(array('message' => 'Data impor tidak valid. Periksa kembali pratinjau.'), 422);
		}
		$delegations = $group['kind'] === 'participant' ? array_column($this->Participant_model->delegations(), 'id') : array();
		$records = array();
		foreach ($rows as $index => $row) {
			try {
				$records[] = $this->import_record($row, $group, $delegations);
			} catch (InvalidArgumentException $exception) {
				return $this->import_json(array('message' => $exception->getMessage(), 'row' => $index), 422);
			}
		}

		$photo_count = count(array_filter(array_column($records, 'photo')));
		if ($photo_count > (int) ini_get('max_file_uploads')) {
			return $this->import_json(array('message' => 'Terlalu banyak foto untuk satu impor. Simpan sebagian foto melalui formulir partisipan.'), 422);
		}
		$uploaded = array();
		$this->db->trans_begin();
		try {
			foreach ($records as $index => $record) {
				$with_photo = $record['photo'];
				unset($record['photo']);
				if ($with_photo) {
					$photo = $this->upload_committee_photo('photo_' . $index);
					if (isset($photo['error'])) throw new InvalidArgumentException($photo['error']);
					$record['photo_path'] = $photo['path'];
					$uploaded[] = $photo['path'];
				}
				$saved = $group['kind'] !== 'participant'
					? $this->Participant_model->create_with_qr($record, $this->current_user['id'])
					: $this->Participant_model->save($record);
				if ( ! $saved) throw new RuntimeException('Partisipan gagal disimpan.');
			}
			if ( ! $this->db->trans_status() || ! $this->db->trans_commit()) throw new RuntimeException('Impor gagal disimpan.');
		} catch (Throwable $exception) {
			$this->db->trans_rollback();
			foreach ($uploaded as $relative) {
				$path = $this->private_documents->absolute_path($relative);
				if ($path) unlink($path);
			}
			return $this->import_json(array('message' => $exception instanceof InvalidArgumentException
				? $exception->getMessage() : 'Impor gagal disimpan. Silakan coba kembali.', 'row' => $index ?? 0), 422);
		}

		$this->session->unset_userdata('participant_import');
		$this->activity_audit->describe(count($records) . ' partisipan disimpan.', (int) $group['id']);
		$message = count($records) . ' partisipan ' . $group['name'] . ' berhasil diimpor.';
		if ($group['kind'] !== 'participant') $message .= ' QR sudah diterbitkan.';
		$this->session->set_flashdata('success', $message);
		$this->import_json(array('redirect' => site_url('partisipan?group_id=' . $group['id'])));
	}

	private function import_record($row, $group, $delegations)
	{
		if ( ! is_array($row)) throw new InvalidArgumentException('Data baris tidak valid.');
		$name = $this->import_text($row['nama'] ?? '', 'Nama', 190);
		if ($name === '') throw new InvalidArgumentException('Nama wajib diisi.');
		$kind = $group['kind'];
		$delegation = NULL;
		if ($kind === 'participant' && ($row['delegation_id'] ?? '') !== '') {
			$value = $row['delegation_id'];
			if ( ! is_scalar($value) || ! ctype_digit((string) $value) || ! in_array((int) $value, array_map('intval', $delegations), TRUE)) {
				throw new InvalidArgumentException('Pilih delegasi yang tersedia.');
			}
			$delegation = (int) $value;
		}
		return array(
			'name' => $name, 'kind' => $kind, 'group_id' => $group['id'], 'is_active' => 1,
			'title' => $kind === 'guest' ? NULL : $this->import_text($row['jabatan'] ?? '', 'Jabatan', 150),
			'address' => $kind === 'guest' ? $this->import_text($row['alamat'] ?? '', 'Alamat', 4000) : NULL,
			'delegation_id' => $delegation, 'photo' => $kind === 'committee' && ($row['photo'] ?? FALSE) === TRUE
		);
	}

	private function import_text($value, $label, $limit)
	{
		if ( ! is_string($value) || mb_strlen(trim($value), 'UTF-8') > $limit || strpos($value, chr(0)) !== FALSE) {
			throw new InvalidArgumentException($label . ' maksimal ' . $limit . ' karakter.');
		}
		return trim($value);
	}

	private function import_group($id)
	{
		foreach ($this->Participant_model->groups() as $group) {
			if ((int) $group['id'] === $id) return $group;
		}
		return NULL;
	}

	private function import_json($data, $status = 200)
	{
		$this->output->set_status_header($status)->set_content_type('application/json')
			->set_header('Cache-Control: no-store')->set_output(json_encode($data));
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

		$delegation_context = $this->delegation_context($record);
		$return_path = $delegation_context ? 'delegasi/peserta/' . $delegation_context : 'partisipan';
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
						$photo = $this->upload_committee_photo('photo');
						if (isset($photo['error'])) $error = $photo['error'];
						else $data['photo_path'] = $photo['path'];
					}
					if ($error === NULL) {
						$issues_qr = ! $id && $kind !== 'participant';
						$saved = $issues_qr
							? $this->Participant_model->create_with_qr($data, $this->current_user['id'])
							: $this->Participant_model->save($data, $id);
						if ($saved) {
							$this->session->set_flashdata('success', $issues_qr
								? 'Partisipan berhasil ditambahkan dan QR sudah diterbitkan.'
								: 'Data partisipan berhasil disimpan.');
							redirect($return_path);
						}
						if ($photo && ($path = $this->private_documents->absolute_path($photo['path']))) unlink($path);
						$error = 'Data partisipan tidak dapat disimpan. Periksa koneksi database dan coba lagi.';
					}
				}
			}
		}

		$this->render('participants/form', array(
			'title' => $id ? 'Ubah partisipan' : 'Tambah partisipan',
			'return_path' => $return_path,
			'form_url' => current_url() . ($delegation_context ? '?dari_delegasi=' . $delegation_context : ''),
			'record' => $record,
			'groups' => $groups,
			'delegations' => $this->Participant_model->delegations(),
			'error' => $error
		));
	}

	private function upload_committee_photo($field)
	{
		$upload = $_FILES[$field] ?? array();
		$dimensions = ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($upload['tmp_name'])
			? @getimagesize($upload['tmp_name']) : FALSE;
		if ( ! $dimensions || $dimensions[0] * 4 !== $dimensions[1] * 3) {
			return array('error' => 'Foto harus berupa gambar dengan rasio 3:4 dan ukuran maksimal 2 MB.');
		}
		$this->load->library('private_documents');
		return $this->private_documents->upload($field, 'committee-photos', 'jpg|jpeg|png|webp', 2048);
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
		$saved = $this->Participant_model->toggle_active((int) $id);
		$this->session->set_flashdata($saved ? 'success' : 'error', $saved ? 'Status partisipan berhasil diperbarui.' : 'Status tidak dapat diubah. Periksa status arsip partisipan.');
		redirect('partisipan');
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
			redirect('partisipan?arsip=1');
		}
		$deleted = $this->Participant_model->permanently_delete_archived($id);
		if ( ! $deleted) {
			$this->session->set_flashdata('error', 'Penghapusan permanen gagal. Pastikan partisipan masih berada di arsip.');
			redirect('partisipan?arsip=1');
		}

		$this->load->library('private_documents');
		$failed = FALSE;
		$files = array_merge(array($deleted['photo_path']), $deleted['mandate_files']);
		foreach (array_unique(array_filter($files)) as $file) {
			if ( ! preg_match('~\A(?:committee-photos|mandates)/[a-z0-9._-]+\z~i', $file)) continue;
			if (strpos($file, 'committee-photos/') === 0) {
				$shared = $this->db->where('photo_path', $file)->count_all_results('participants') > 0;
			} elseif (strpos($file, 'mandates/') === 0) {
				$shared = $this->db->where('file_path', $file)->count_all_results('mandates') > 0;
			} else {
				continue;
			}
			$path = $shared ? FALSE : $this->private_documents->absolute_path($file);
			if ($path && ! @unlink($path)) $failed = TRUE;
		}
		$detail = $deleted['name'] . ' · ' . (int) $deleted['attendance_count'] . ' catatan presensi dihapus.';
		if ($failed) {
			$detail .= ' Pembersihan file belum lengkap.';
			log_message('error', 'Pembersihan file partisipan setelah penghapusan gagal. ID ' . $id);
		}
		$this->activity_audit->describe($detail, $id);
		$this->session->set_flashdata('success', $failed
			? 'Partisipan sudah dihapus permanen. Sebagian file belum dapat dibersihkan.'
			: 'Partisipan dan data terkait berhasil dihapus permanen.');
		redirect('partisipan?arsip=1');
	}

	private function change_archive($id, $archived)
	{
		if ($this->input->method() !== 'post') show_404();
		$delegation_context = $archived && $this->input->get('dari_delegasi')
			? $this->delegation_context($this->Participant_model->find($id)) : 0;
		$saved = $this->Participant_model->set_archived($id, $archived);
		$success = $archived ? 'Partisipan dipindahkan ke arsip.' : 'Partisipan dipulihkan. Aktifkan kembali jika akan digunakan untuk presensi.';
		$this->session->set_flashdata($saved ? 'success' : 'error', $saved ? $success : 'Perubahan tidak dapat disimpan. Periksa status arsip partisipan.');
		if ($delegation_context) redirect('delegasi/peserta/' . $delegation_context);
		redirect($archived ? 'partisipan' : 'partisipan?arsip=1');
	}

	private function delegation_context($participant)
	{
		$id = (int) ($participant['delegation_id'] ?? 0);
		return $id > 0 && $id === (int) $this->input->get('dari_delegasi') ? $id : 0;
	}
}
