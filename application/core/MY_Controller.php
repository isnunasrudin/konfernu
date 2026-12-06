<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
	protected $current_user;

	public function __construct()
	{
		parent::__construct();
		$this->current_user = $this->session->userdata('user');
		if ($this->current_user) {
			$this->load->model('Auth_model');
			$user = $this->Auth_model->active_user((int) $this->current_user['id']);
			$stamp = $this->current_user['password_stamp'] ?? NULL;
			if ( ! $user || ($stamp !== NULL && ! hash_equals($user['password_stamp'], $stamp))) {
				$this->session->unset_userdata('user');
				$this->current_user = NULL;
			} else {
				$this->current_user = $user;
				$this->session->set_userdata('user', $user);
			}
		}
		$this->load->library('activity_audit');
		$this->activity_audit->remember_actor($this->current_user);
	}

	protected function require_role($roles)
	{
		if ( ! $this->current_user) {
			$this->activity_audit->reject('Sesi login diperlukan.');
			redirect('login');
		}

		if ( ! in_array($this->current_user['role'], (array) $roles, TRUE)) {
			$this->activity_audit->reject('Peran akun tidak memiliki akses.');
			show_error('Anda tidak memiliki akses ke halaman ini.', 403);
		}
	}

	protected function render($view, $data = array(), $layout = 'admin')
	{
		if ($this->input->method() === 'post' && ( ! empty($data['error']) || ! empty($data['errors'])
			|| $this->form_validation->error_array())) {
			$this->activity_audit->reject('Isian atau permintaan tidak dapat diproses.');
		}
		$this->load->model('Settings_model');
		$data['current_user'] = $this->current_user;
		$data['conference_name'] = $this->Settings_model->get('conference_name', KONFERNU_APP_NAME);
		$data['conference_logo'] = $this->Settings_model->get('conference_logo');
		$data['content_view'] = $view;
		$data['view_data'] = $data;
		$this->load->view('layouts/' . $layout, $data);
	}
}
