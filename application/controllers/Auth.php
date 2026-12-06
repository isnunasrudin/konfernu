<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
	public function login()
	{
		if ($this->current_user) {
			redirect($this->current_user['role'] === 'admin' ? 'admin' : 'operator');
		}

		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->load->model('Auth_model');
			$user = $this->Auth_model->authenticate(
				(string) $this->input->post('email', TRUE),
				(string) $this->input->post('password')
			);

			if ($user) {
				$this->Auth_model->start_session($user);
				redirect($user['role'] === 'admin' ? 'admin' : 'operator');
			}

			$error = 'Email atau kata sandi salah, atau akun tidak aktif.';
		}

		$this->load->library('passkey_service');
		$this->render('auth/login', array('error' => $error, 'title' => 'Masuk',
			'passkey_available' => $this->passkey_service->available()), 'auth');
	}

	public function logout()
	{
		$this->session->unset_userdata(array('user', 'passkey_challenge'));
		$this->session->sess_regenerate(TRUE);
		redirect('login');
	}
}
