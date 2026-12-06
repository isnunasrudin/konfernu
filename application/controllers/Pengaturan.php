<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengaturan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Settings_model');
	}

	public function index()
	{
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('conference_name', 'Nama konferensi', 'required|trim|max_length[190]');
			$this->form_validation->set_rules('display_duration', 'Durasi display', 'required|integer|greater_than_equal_to[2]|less_than_equal_to[20]');
			$this->form_validation->set_rules('public_base_url', 'URL dasar publik', 'trim|callback_valid_public_url');
			if ($this->form_validation->run()) {
				try {
					$token = trim((string) $this->input->post('update_github_token'));
					if ($token !== '' && ! preg_match('/^[A-Za-z0-9_-]{20,255}$/', $token)) throw new RuntimeException('Format token GitHub tidak valid.');
					$this->db->trans_begin();
					$logo = $this->save_logo();
					$this->Settings_model->set('conference_name', trim((string) $this->input->post('conference_name', TRUE)));
					$this->Settings_model->set('display_duration', (string) (int) $this->input->post('display_duration'));
					$this->Settings_model->set('public_base_url', rtrim(trim((string) $this->input->post('public_base_url', TRUE)), '/'));
					$allowed = array('name', 'title', 'delegation');
					$fields = $this->input->post('public_profile_fields');
					$fields = is_array($fields) ? array_values(array_intersect($allowed, $fields)) : array();
					$this->Settings_model->set('public_profile_fields', json_encode($fields));
					if ($this->input->post('remove_github_token') === '1') {
						$this->Settings_model->set_secret('update_github_token', NULL);
					} elseif ($token !== '') {
						$this->Settings_model->set_secret('update_github_token', $token);
					}
					if ($logo !== NULL) $this->Settings_model->set('conference_logo', $logo);
					if ($this->db->trans_status() === FALSE) throw new RuntimeException('Pengaturan tidak dapat disimpan.');
					$this->db->trans_commit();
					$this->session->set_flashdata('success', 'Pengaturan berhasil disimpan.');
					redirect('pengaturan');
				} catch (Throwable $exception) {
					$this->db->trans_rollback();
					$error = $exception->getMessage();
				}
			}
		}
		$profile_fields = json_decode($this->Settings_model->get('public_profile_fields', '[]'), TRUE);
		$this->render('system/settings', array(
			'title' => 'Pengaturan', 'error' => $error,
			'profile_fields' => is_array($profile_fields) ? $profile_fields : array(),
			'token_set' => $this->Settings_model->secret_is_set('update_github_token')
		));
	}

	public function valid_public_url($value)
	{
		if ($value === '') return TRUE;
		$valid = filter_var($value, FILTER_VALIDATE_URL) && parse_url($value, PHP_URL_SCHEME) === 'https';
		if ( ! $valid) $this->form_validation->set_message('valid_public_url', 'Gunakan alamat HTTPS yang lengkap.');
		return $valid;
	}

	private function save_logo()
	{
		if (empty($_FILES['logo']['name'])) return NULL;
		$directory = FCPATH . 'assets/uploads';
		if ( ! is_dir($directory) && ! mkdir($directory, DIR_WRITE_MODE, TRUE) && ! is_dir($directory)) {
			throw new RuntimeException('Folder logo tidak dapat dibuat.');
		}
		$this->load->library('upload', array('upload_path' => $directory, 'allowed_types' => 'jpg|jpeg|png|webp', 'max_size' => 2048, 'encrypt_name' => TRUE, 'detect_mime' => TRUE), 'logo_upload');
		if ( ! $this->logo_upload->do_upload('logo')) throw new RuntimeException(strip_tags($this->logo_upload->display_errors('', '')));
		return 'assets/uploads/' . $this->logo_upload->data('file_name');
	}
}
