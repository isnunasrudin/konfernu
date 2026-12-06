<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Akun extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Account_model');
	}

	public function index()
	{
		$search = trim((string) $this->input->get('q', TRUE));
		$this->render('accounts/index', array(
			'title' => 'Manajemen akun',
			'accounts' => $this->Account_model->all($search),
			'search' => $search
		));
	}

	public function tambah()
	{
		$this->form(0);
	}

	public function ubah($id)
	{
		if ((int) $id < 1) show_404();
		$this->form((int) $id);
	}

	public function status($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$id = (int) $id;
		$account = $this->Account_model->find($id);
		if ( ! $account) show_404();

		$action = $this->input->post('action');
		if ( ! in_array($action, array('activate', 'deactivate'), TRUE)) show_404();
		$active = $action === 'activate';
		$saved = $active
			? $this->Account_model->save($id, array('is_active' => 1))
			: $this->Account_model->deactivate($id, (int) $this->current_user['id']);
		$this->session->set_flashdata($saved ? 'success' : 'error',
			$saved ? 'Status akun diperbarui.' : 'Akun tidak dapat dinonaktifkan. Akun yang sedang digunakan harus tetap aktif.');
		redirect('akun');
	}

	private function form($id)
	{
		$account = $id ? $this->Account_model->find($id) : array('name' => '', 'email' => '', 'role' => 'admin');
		if ( ! $account) show_404();
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama', 'trim|required|max_length[150]');
			$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|max_length[190]');
			if ( ! $id) $this->form_validation->set_rules('role', 'Peran', 'required|in_list[admin,operator]');
			if ($this->form_validation->run()) {
				$email = strtolower(trim($this->input->post('email')));
				$password = $this->input->post('password') ?? '';
				$duplicate = $this->db->where('email', $email)->where('id !=', $id)->count_all_results('users');
				if ($duplicate) {
					$error = 'Email sudah dipakai oleh akun lain.';
				} elseif ((! $id || $password !== '') && (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || strpos($password, chr(0)) !== FALSE)) {
					$error = 'Kata sandi harus sepanjang 12–72 byte.';
				} else {
					$data = array('name' => trim($this->input->post('name')), 'email' => $email);
					if ( ! $id) $data['role'] = $this->input->post('role');
					if ($password !== '') $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
					if ($this->Account_model->save($id, $data)) {
						$this->session->set_flashdata('success', 'Akun berhasil disimpan.');
						redirect('akun');
					}
					$error = 'Akun tidak dapat disimpan. Periksa apakah email sudah dipakai.';
				}
			}
		}

		$this->render('accounts/form', array(
			'title' => $id ? 'Ubah akun' : 'Tambah akun',
			'account' => $account,
			'editing' => $id > 0,
			'error' => $error
		));
	}
}
