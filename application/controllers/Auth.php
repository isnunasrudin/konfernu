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
				$this->session->sess_regenerate(TRUE);
				$this->session->set_userdata('user', $user);
				redirect($user['role'] === 'admin' ? 'admin' : 'operator');
			}

			$error = 'Email atau kata sandi salah, atau akun tidak aktif.';
		}

		$this->render('auth/login', array('error' => $error, 'title' => 'Masuk'), 'auth');
	}

	public function logout()
	{
		$this->session->unset_userdata('user');
		$this->session->sess_regenerate(TRUE);
		redirect('login');
	}
}
